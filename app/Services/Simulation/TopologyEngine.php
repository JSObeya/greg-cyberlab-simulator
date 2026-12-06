<?php

namespace App\Services\Simulation;

class TopologyEngine
{
    /**
     * Validate that an IPv4 address belongs strictly to safe documentation/private simulation ranges.
     */
    public function isSafeSimulationIp(string $ip): bool
    {
        if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            return false;
        }

        $safeCidrs = [
            '192.0.2.0/24',     // RFC 5737 TEST-NET-1
            '198.51.100.0/24',  // RFC 5737 TEST-NET-2
            '203.0.113.0/24',   // RFC 5737 TEST-NET-3
            '10.0.0.0/8',       // RFC 1918
            '172.16.0.0/12',    // RFC 1918
            '192.168.0.0/16',   // RFC 1918
            '169.254.0.0/16',   // APIPA (for troubleshooting scenarios)
            '127.0.0.0/8',      // Loopback
        ];

        foreach ($safeCidrs as $cidr) {
            if ($this->ipInCidr($ip, $cidr)) {
                return true;
            }
        }

        return false;
    }

    public function isSafeSimulationDomain(string $domain): bool
    {
        $domain = strtolower(trim($domain));

        return str_ends_with($domain, '.example')
            || str_ends_with($domain, '.test')
            || str_ends_with($domain, '.invalid')
            || str_ends_with($domain, '.local')
            || $domain === 'localhost';
    }

    /**
     * Evaluate the workspace topology for connectivity, IP validity, and link health.
     *
     * @param  array<int, array<string, mixed>>  $nodes
     * @param  array<int, array<string, mixed>>  $edges
     * @return array<string, mixed>
     */
    public function evaluateTopology(array $nodes, array $edges): array
    {
        $nodeMap = [];
        $warnings = [];
        $ipOwners = [];

        foreach ($nodes as $node) {
            $uid = (string) ($node['id'] ?? '');
            $nodeMap[$uid] = $node;
            $config = $node['data']['config'] ?? [];
            $ip = trim((string) ($config['ip_address'] ?? ''));

            if ($ip !== '') {
                if (! $this->isSafeSimulationIp($ip)) {
                    $warnings[] = "Node '{$node['data']['label']}' uses disallowed external IP '{$ip}'. Use RFC 5737/1918 laboratory ranges only.";
                } elseif (str_starts_with($ip, '169.254.')) {
                    $warnings[] = "Node '{$node['data']['label']}' has fallback APIPA IP ({$ip}). Assign a valid static subnet address.";
                }

                if (isset($ipOwners[$ip])) {
                    $warnings[] = "IP conflict detected: {$ip} is assigned to both '{$ipOwners[$ip]}' and '{$node['data']['label']}'.";
                } else {
                    $ipOwners[$ip] = $node['data']['label'] ?? $uid;
                }
            }
        }

        $adjacency = $this->buildAdjacency($nodes, $edges);

        // Evaluate physical port utilization and capacity enforcement on network switches
        $switchPorts = [];
        foreach ($nodes as $node) {
            if (($node['data']['component_key'] ?? '') !== 'network_switch') {
                continue;
            }
            $uid = (string) ($node['id'] ?? '');
            $cfg = $node['data']['config'] ?? [];
            $capacity = array_key_exists('port_capacity', $cfg) ? (int) $cfg['port_capacity'] : 8;
            $enforced = array_key_exists('enforce_port_limit', $cfg) ? (bool) $cfg['enforce_port_limit'] : true;
            $used = 0;
            foreach ($edges as $edge) {
                if ((string) ($edge['source'] ?? '') === $uid || (string) ($edge['target'] ?? '') === $uid) {
                    $used++;
                }
            }
            $overCapacity = $enforced && $capacity > 0 && $used > $capacity;
            $switchPorts[$uid] = [
                'used' => $used,
                'capacity' => $capacity,
                'enforced' => $enforced,
                'over_capacity' => $overCapacity,
            ];
            if ($overCapacity) {
                $label = (string) ($node['data']['label'] ?? $uid);
                $warnings[] = "Switch '{$label}' exceeds its configured port capacity ({$used}/{$capacity} ports used). Increase port capacity (16/24/48) or cascade an additional switch.";
            }
        }

        $sourceNode = $this->findPrimaryWorkstation($nodes);
        $reachableUids = [];
        $reachableIps = [];

        if ($sourceNode !== null) {
            $sourceUid = (string) $sourceNode['id'];
            foreach ($nodes as $targetNode) {
                $targetUid = (string) $targetNode['id'];
                if ($targetUid === $sourceUid) {
                    $reachableUids[] = $targetUid;

                    continue;
                }

                if ($this->canReach($sourceNode, $targetNode, $nodeMap, $adjacency)) {
                    $reachableUids[] = $targetUid;
                    $targetIp = trim((string) ($targetNode['data']['config']['ip_address'] ?? ''));
                    if ($targetIp !== '') {
                        $reachableIps[] = $targetIp;
                    }
                }
            }
        }

        return [
            'valid' => count($warnings) === 0,
            'warnings' => $warnings,
            'node_count' => count($nodes),
            'edge_count' => count($edges),
            'reachable_node_ids' => $reachableUids,
            'reachable_ips' => array_values(array_unique($reachableIps)),
            'switch_ports' => $switchPorts,
        ];
    }

    /**
     * Check Layer-2/Layer-3 reachability between two topology nodes.
     *
     * @param  array<string, mixed>  $sourceNode
     * @param  array<string, mixed>  $targetNode
     * @param  array<string, array<string, mixed>>  $nodeMap
     * @param  array<string, array<int, string>>  $adjacency
     */
    public function canReach(array $sourceNode, array $targetNode, array $nodeMap, array $adjacency): bool
    {
        $sourceCfg = $sourceNode['data']['config'] ?? [];
        $targetCfg = $targetNode['data']['config'] ?? [];

        if (($sourceCfg['status'] ?? 'online') === 'offline' || ($targetCfg['status'] ?? 'online') === 'offline') {
            return false;
        }

        $sourceId = (string) $sourceNode['id'];
        $targetId = (string) $targetNode['id'];

        $path = $this->findShortestPath($sourceId, $targetId, $adjacency);
        if ($path === null) {
            return false;
        }

        $srcIp = trim((string) ($sourceCfg['ip_address'] ?? ''));
        $dstIp = trim((string) ($targetCfg['ip_address'] ?? ''));
        $srcMask = trim((string) ($sourceCfg['subnet_mask'] ?? '255.255.255.0')) ?: '255.255.255.0';

        if ($srcIp === '' || $dstIp === '') {
            return true;
        }

        if (str_starts_with($srcIp, '169.254.') || str_starts_with($dstIp, '169.254.')) {
            return false;
        }

        if ($this->sameSubnet($srcIp, $dstIp, $srcMask)) {
            return true;
        }

        // Cross-subnet traffic requires a router or firewall along the path
        foreach ($path as $hopId) {
            $hopType = $nodeMap[$hopId]['data']['component_key'] ?? '';
            if (in_array($hopType, ['router', 'firewall'], true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Find node by IP address in the current workspace.
     *
     * @param  array<int, array<string, mixed>>  $nodes
     * @return array<string, mixed>|null
     */
    public function findNodeByIp(array $nodes, string $ip): ?array
    {
        foreach ($nodes as $node) {
            if (trim((string) ($node['data']['config']['ip_address'] ?? '')) === trim($ip)) {
                return $node;
            }
        }

        return null;
    }

    /**
     * @param  array<int, array<string, mixed>>  $nodes
     * @return array<string, mixed>|null
     */
    public function findPrimaryWorkstation(array $nodes): ?array
    {
        foreach ($nodes as $node) {
            if (($node['data']['component_key'] ?? '') === 'kali_workstation') {
                return $node;
            }
        }

        return $nodes[0] ?? null;
    }

    /**
     * @param  array<int, array<string, mixed>>  $nodes
     * @param  array<int, array<string, mixed>>  $edges
     * @return array<string, array<int, string>>
     */
    public function buildAdjacency(array $nodes, array $edges): array
    {
        $adj = [];
        foreach ($nodes as $node) {
            $adj[(string) ($node['id'] ?? '')] = [];
        }

        foreach ($edges as $edge) {
            $s = (string) ($edge['source'] ?? '');
            $t = (string) ($edge['target'] ?? '');
            if ($s !== '' && $t !== '') {
                $adj[$s][] = $t;
                $adj[$t][] = $s;
            }
        }

        return $adj;
    }

    /**
     * @param  array<string, array<int, string>>  $adjacency
     * @return array<int, string>|null
     */
    public function findShortestPath(string $start, string $goal, array $adjacency): ?array
    {
        if ($start === $goal) {
            return [$start];
        }

        $queue = [[$start]];
        $visited = [$start => true];

        while ($queue !== []) {
            $path = array_shift($queue);
            $node = end($path);

            foreach ($adjacency[$node] ?? [] as $neighbor) {
                if ($neighbor === $goal) {
                    $path[] = $neighbor;

                    return $path;
                }

                if (! isset($visited[$neighbor])) {
                    $visited[$neighbor] = true;
                    $nextPath = $path;
                    $nextPath[] = $neighbor;
                    $queue[] = $nextPath;
                }
            }
        }

        return null;
    }

    public function sameSubnet(string $ipA, string $ipB, string $mask = '255.255.255.0'): bool
    {
        $a = ip2long($ipA);
        $b = ip2long($ipB);
        $m = ip2long($mask);

        if ($a === false || $b === false || $m === false) {
            return false;
        }

        return ($a & $m) === ($b & $m);
    }

    public function ipInCidr(string $ip, string $cidr): bool
    {
        if ($cidr === '0.0.0.0/0' || strtolower($cidr) === 'any') {
            return true;
        }

        if (! str_contains($cidr, '/')) {
            return trim($ip) === trim($cidr);
        }

        [$subnet, $bits] = explode('/', $cidr, 2);
        $ipLong = ip2long($ip);
        $subLong = ip2long($subnet);
        $bitsInt = (int) $bits;

        if ($ipLong === false || $subLong === false || $bitsInt < 0 || $bitsInt > 32) {
            return false;
        }

        $mask = $bitsInt === 0 ? 0 : (~0 << (32 - $bitsInt));

        return ($ipLong & $mask) === ($subLong & $mask);
    }
}
