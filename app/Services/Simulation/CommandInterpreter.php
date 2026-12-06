<?php

namespace App\Services\Simulation;

use App\Models\CommandHistory;
use App\Models\LabSession;
use App\Services\Simulation\Handlers\CloudContainerAiGrcLabHandler;
use App\Services\Simulation\Handlers\OsDirectoryPkiLabHandler;

class CommandInterpreter
{
    public function __construct(
        public TopologyEngine $topologyEngine,
        public FirewallEngine $firewallEngine,
        public OsDirectoryPkiLabHandler $osDirectoryPkiHandler,
        public CloudContainerAiGrcLabHandler $cloudContainerAiGrcHandler
    ) {}

    /**
     * Execute a strictly simulated educational command against the current workspace state.
     * NEVER invokes any host operating system shell.
     *
     * @return array{output: string, exit_code: int, tool_name: string, history_id: int}
     */
    public function execute(LabSession $session, string $rawCommand, ?string $sourceNodeId = null): array
    {
        $command = trim($rawCommand);
        $state = $session->latestState()->first();
        $scenario = $session->labVersion->scenario;
        $nodes = $state?->nodes_json ?? [];
        $edges = $state?->edges_json ?? [];
        $rules = $state?->firewall_rules_json ?? [];
        $flags = $state?->simulation_flags_json ?? [];
        $simData = $scenario?->simulated_data_json ?? [];
        $source = $this->resolveSourceNode($nodes, $sourceNodeId);
        $isWindowsHost = ($source['data']['component_key'] ?? '') === 'windows_workstation';
        $hostSlug = $this->formatHostname($source);

        // Reject shell injection metacharacters immediately
        if (preg_match('/[;&|`$<>]/', $command)) {
            $output = "[ETHICAL GUARDRAIL] Shell chaining or redirection metacharacters (;, &, |, `, $, <, >) are blocked in the isolated simulator.\nRun one educational command at a time.";

            return $this->record($session, $command, $output, 126);
        }

        $tokens = preg_split('/\s+/', $command) ?: [];
        $binary = strtolower($tokens[0] ?? '');
        $args = array_slice($tokens, 1);

        $result = match ($binary) {
            '', 'clear', 'cls' => ['output' => '', 'exit_code' => 0],
            'help' => $this->handleHelp($isWindowsHost, $source),
            'whoami' => [
                'output' => $isWindowsHost
                    ? "{$hostSlug}\\trainee (Greg & Co. Simulated Windows Command Prompt)"
                    : "trainee@{$hostSlug} (Greg & Co. Simulated Sandbox — UID 1000)",
                'exit_code' => 0,
            ],
            'pwd' => ['output' => $isWindowsHost ? 'C:\Users\Trainee' : '/home/trainee', 'exit_code' => 0],
            'hostname' => ['output' => $hostSlug, 'exit_code' => 0],
            'uname' => [
                'output' => $isWindowsHost
                    ? "Microsoft Windows 11 Pro [Simulated Host {$hostSlug}]"
                    : "Linux {$hostSlug} 6.8.11-sim-amd64 #1 SMP PREEMPT_DYNAMIC (Isolated Virtual Kernel)",
                'exit_code' => 0,
            ],
            'date' => ['output' => now()->toRfc2822String(), 'exit_code' => 0],
            'ip', 'ifconfig', 'ipconfig' => $this->handleIpCommand($binary, $args, $nodes, $edges, $simData, $flags, $source),
            'route' => $this->handleRoute($nodes, $source),
            'arp' => $this->handleArp($nodes, $edges, $simData, $flags, $source),
            'ping' => $this->handlePing($args, $nodes, $edges, $rules, $source),
            'traceroute', 'tracert' => $this->handleTraceroute($args, $nodes, $edges, $rules, $source),
            'ss', 'netstat' => $this->handleSs($nodes, $simData, $flags),
            'nmap' => $this->handleNmap($args, $session, $nodes, $edges, $rules, $source),
            'dig', 'nslookup', 'host' => $this->handleDns($binary, $args, $simData, $flags),
            'whois' => $this->handleWhois($args, $simData),
            'curl', 'nc' => $this->handleProbe($binary, $args, $nodes, $edges, $rules, $source),
            'ls', 'dir' => $this->handleLsCommand($args, $simData, $flags),
            'id' => $this->handleIdCommand($args, $simData, $flags),
            'groups' => $this->handleGroupsCommand($args, $simData, $flags),
            'stat' => $this->handleStatCommand($args, $simData, $flags),
            'cat', 'type' => $this->handleCat($args, $simData),
            'grep' => $this->handleGrep($args, $simData),
            'sha256sum' => $this->handleSha256($args, $simData),
            'ufw', 'iptables' => $this->handleFirewallView($rules),
            'tcpdump' => $this->handleTcpdump($simData, $nodes, $rules, $flags),
            'dhclient' => $this->handleDhclient($simData, $flags),
            'chmod' => $this->handleChmodCommand($args, $simData, $state),
            'chown' => $this->handleChownCommand($args, $simData, $state),
            'openssl' => $this->handleOpensslCommand($args, $simData, $state),
            'docker' => $this->handleDockerCommand($args, $simData, $state),
            'ssh' => ['output' => '[SIMULATED] Interactive SSH requires an authorized keypair in this laboratory. Use nmap/ping/curl/ufw diagnostics.', 'exit_code' => 0],
            default => [
                'output' => $isWindowsHost
                    ? "'{$binary}' is not recognized as an approved simulated command.\nType 'help' to see approved Greg & Co. CyberLab commands."
                    : "bash: {$binary}: command not permitted in restricted educational interpreter.\nType 'help' to see approved Greg & Co. CyberLab commands.",
                'exit_code' => 127,
            ],
        };

        $recorded = $this->record($session, $command, $result['output'], $result['exit_code']);
        $recorded['source_node_id'] = $source['id'] ?? null;
        $recorded['source_hostname'] = $hostSlug;

        return $recorded;
    }

    /**
     * Resolve the active source workstation/server node for command execution.
     *
     * @param  array<int, array<string, mixed>>  $nodes
     * @return array<string, mixed>|null
     */
    private function resolveSourceNode(array $nodes, ?string $sourceNodeId): ?array
    {
        if ($sourceNodeId !== null && trim($sourceNodeId) !== '') {
            foreach ($nodes as $n) {
                if ((string) ($n['id'] ?? '') === trim($sourceNodeId)) {
                    return $n;
                }
            }
        }

        return $this->topologyEngine->findPrimaryWorkstation($nodes);
    }

    /**
     * @param  array<string, mixed>|null  $source
     */
    private function formatHostname(?array $source): string
    {
        if ($source === null || ($source['data']['component_key'] ?? '') === 'kali_workstation') {
            return 'kali-greg-cyberlab';
        }

        $raw = (string) ($source['data']['label'] ?? $source['id'] ?? 'host');
        $clean = strtolower(trim((string) preg_replace('/[^a-zA-Z0-9]+/', '-', $raw), '-'));

        return $clean !== '' ? $clean : 'sim-host';
    }

    /**
     * @param  array<string, mixed>|null  $source
     * @return array{output: string, exit_code: int}
     */
    private function handleHelp(bool $isWindowsHost = false, ?array $source = null): array
    {
        $hostLabel = (string) ($source['data']['label'] ?? 'Primary Workstation');
        $hostIp = (string) ($source['data']['config']['ip_address'] ?? 'unassigned');

        return [
            'output' => implode("\n", [
                'GREG & CO. CYBERLAB — RESTRICTED EDUCATIONAL COMMAND INTERPRETER',
                "Active Device       : {$hostLabel} ({$hostIp}) [".($isWindowsHost ? 'Windows CMD Mode' : 'Linux/Kali Shell Mode').']',
                '================================================================',
                'Network Diagnostics : ipconfig | ip addr | ip route | ip neigh | ifconfig | route | arp -a | dhclient -v | ping <ip> | tracert/traceroute <ip> | netstat -tuln | ss -tuln',
                'Discovery & Recon   : nmap [-sV|-sn|-sT] <target-ip|subnet> | nslookup <domain> | dig [@server] <domain> [type] | host <domain> | whois <domain>',
                'Service & Firewall  : curl <http://ip:port> | nc -zv <ip> <port> | ufw status | iptables -L | tcpdump',
                'Forensic Filesystem : ls / dir | id [user] | groups [user] | stat <file> | cat / type <file> | grep <term> <file> | sha256sum <file> | chmod | chown',
                'PKI / Certificates  : openssl x509 -in <cert> -text | openssl verify <cert>',
                'Containers (Sim)    : docker ps | docker images | docker inspect <container>',
                'Session Utilities   : whoami | hostname | pwd | uname -a | date | clear / cls | help',
                'Safety Guardrail    : Strictly restricted to fictional RFC 5737/1918 IPs & .example/.test/.invalid domains.',
            ]),
            'exit_code' => 0,
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $nodes
     * @param  array<string, mixed>|null  $source
     * @return array{output: string, exit_code: int}
     */
    private function handleIpConfig(array $nodes, ?array $source = null, string $binary = 'ip'): array
    {
        $host = $source ?? $this->topologyEngine->findPrimaryWorkstation($nodes);
        $cfg = $host['data']['config'] ?? [];
        $label = (string) ($host['data']['label'] ?? 'Workstation');
        $compKey = (string) ($host['data']['component_key'] ?? 'kali_workstation');
        $ip = trim((string) ($cfg['ip_address'] ?? '')) ?: 'unassigned';
        $mask = trim((string) ($cfg['subnet_mask'] ?? '')) ?: '255.255.255.0';
        $gw = trim((string) ($cfg['gateway'] ?? ''));
        $status = strtoupper((string) ($cfg['status'] ?? 'online'));
        $macHash = substr(md5((string) ($host['id'] ?? 'eth0')), 0, 6);
        $mac = sprintf('02:42:ac:%s:%s:%s', substr($macHash, 0, 2), substr($macHash, 2, 2), substr($macHash, 4, 2));

        if ($compKey === 'windows_workstation' || $binary === 'ipconfig') {
            $lines = [
                "Windows IP Configuration — {$label}",
                '',
                'Ethernet adapter Ethernet0:',
                '   Media State . . . . . . . . . . . : '.($status === 'OFFLINE' ? 'Media disconnected (DOWN)' : 'Connected (UP)'),
                '   Physical Address. . . . . . . . . : '.strtoupper(str_replace(':', '-', $mac)),
                "   IPv4 Address. . . . . . . . . . . : {$ip} (inet {$ip})",
                "   Subnet Mask . . . . . . . . . . . : {$mask}",
                '   Default Gateway . . . . . . . . . : '.($gw !== '' ? $gw : '(None configured)'),
            ];
            if (str_starts_with($ip, '169.254.')) {
                $lines[] = '   [NOTICE] APIPA autoconfiguration address detected — verify DHCP or configure a valid static IPv4 address.';
            }
            if ($compKey === 'kali_workstation') {
                foreach ($nodes as $n) {
                    if (($n['data']['component_key'] ?? '') === 'windows_workstation') {
                        $c = $n['data']['config'] ?? [];
                        $wIp = (string) ($c['ip_address'] ?? '');
                        $wMask = (string) ($c['subnet_mask'] ?? '255.255.255.0');
                        $wGw = (string) ($c['gateway'] ?? '');
                        $wLabel = (string) ($n['data']['label'] ?? $n['id']);
                        if ($wIp !== '') {
                            $lines[] = "# Remote Inventory ({$wLabel}): inet {$wIp} mask {$wMask} gw ".($wGw ?: 'NONE');
                        }
                    }
                }
            }

            return ['output' => implode("\n", $lines), 'exit_code' => 0];
        }

        $lines = [
            "# Host Interface Summary: {$label}",
            '1: lo: <LOOPBACK,UP,LOWER_UP> mtu 65536 state UNKNOWN',
            '    inet 127.0.0.1/8 scope host lo',
            '2: eth0: <BROADCAST,MULTICAST,'.($status === 'OFFLINE' ? 'DOWN' : 'UP,LOWER_UP').'> mtu 1500 state '.($status === 'OFFLINE' ? 'DOWN' : 'UP'),
            "    link/ether {$mac} brd ff:ff:ff:ff:ff:ff",
            "    inet {$ip}/24 mask {$mask} gateway ".($gw !== '' ? $gw : 'NONE').' scope global eth0',
        ];

        // Surface any misconfigured workstation interfaces on the canvas when inspecting from Kali Admin Station
        if ($compKey === 'kali_workstation') {
            foreach ($nodes as $n) {
                if (($n['data']['component_key'] ?? '') === 'windows_workstation') {
                    $c = $n['data']['config'] ?? [];
                    $wIp = (string) ($c['ip_address'] ?? '');
                    $wMask = (string) ($c['subnet_mask'] ?? '255.255.255.0');
                    $wGw = (string) ($c['gateway'] ?? '');
                    $wLabel = (string) ($n['data']['label'] ?? $n['id']);
                    if ($wIp !== '') {
                        $lines[] = "# Remote Inventory ({$wLabel}): inet {$wIp} mask {$wMask} gw ".($wGw ?: 'NONE');
                    }
                }
            }
        }

        return [
            'output' => implode("\n", $lines),
            'exit_code' => 0,
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $nodes
     * @param  array<string, mixed>|null  $source
     * @return array{output: string, exit_code: int}
     */
    private function handleRoute(array $nodes, ?array $source = null): array
    {
        $host = $source ?? $this->topologyEngine->findPrimaryWorkstation($nodes);
        $ip = trim((string) ($host['data']['config']['ip_address'] ?? '192.0.2.10'));
        $gw = trim((string) ($host['data']['config']['gateway'] ?? ''));
        $parts = explode('.', $ip);
        $localNet = count($parts) === 4 ? "{$parts[0]}.{$parts[1]}.{$parts[2]}.0" : '192.0.2.0';
        $label = (string) ($host['data']['label'] ?? 'Workstation');

        $lines = [
            "Kernel IP routing table — {$label} (Simulated)",
            'Destination     Gateway         Genmask         Flags Metric Iface',
        ];
        if ($gw !== '') {
            $lines[] = sprintf('%-15s %-15s 0.0.0.0         UG    100    eth0', 'default', $gw);
        } else {
            $lines[] = '# [WARNING] No default gateway configured — traffic cannot leave local subnet.';
        }
        $lines[] = sprintf('%-15s 0.0.0.0         255.255.255.0   U     100    eth0', $localNet);
        if ($gw !== '' && $localNet !== '198.51.100.0') {
            $lines[] = sprintf('198.51.100.0    %-15s 255.255.255.0   UG    100    eth0', $gw);
        }

        return [
            'output' => implode("\n", $lines),
            'exit_code' => 0,
        ];
    }

    /**
     * Dispatch `ip neigh` vs `ip addr` / `ifconfig` safely offline.
     *
     * @param  array<int, string>  $args
     * @param  array<int, array<string, mixed>>  $nodes
     * @param  array<int, array<string, mixed>>  $edges
     * @param  array<string, mixed>  $simData
     * @param  array<string, mixed>  $flags
     * @param  array<string, mixed>|null  $source
     * @return array{output: string, exit_code: int}
     */
    private function handleIpCommand(string $binary, array $args, array $nodes, array $edges, array $simData, array $flags, ?array $source = null): array
    {
        $sub = strtolower(trim((string) ($args[0] ?? '')));
        if ($binary === 'ip' && in_array($sub, ['n', 'neigh', 'neighbor', 'neighbour'], true)) {
            return $this->handleIpNeigh($nodes, $edges, $simData, $flags, $source);
        }
        if ($binary === 'ip' && in_array($sub, ['r', 'route'], true)) {
            return $this->handleRoute($nodes, $source);
        }

        return $this->handleIpConfig($nodes, $source, $binary);
    }

    /**
     * Render simulated `ip neigh` neighbor table reflecting active switch security remediation.
     *
     * @param  array<int, array<string, mixed>>  $nodes
     * @param  array<int, array<string, mixed>>  $edges
     * @param  array<string, mixed>  $simData
     * @param  array<string, mixed>  $flags
     * @return array{output: string, exit_code: int}
     */
    private function handleIpNeigh(array $nodes, array $edges, array $simData, array $flags, ?array $source = null): array
    {
        $entries = $this->resolveActiveArpEntries($simData, $flags);
        if ($entries !== []) {
            $lines = ['# Simulated Linux Neighbor Cache (ip neigh — local lab scenario only)'];
            foreach ($entries as $e) {
                $ip = (string) ($e['ip'] ?? '');
                $mac = (string) ($e['observed_mac'] ?? '');
                $state = strtoupper((string) ($e['state'] ?? 'REACHABLE'));
                $port = (string) ($e['port'] ?? 'eth0');
                $flagNote = ! empty($e['anomaly']) ? '  # [ANOMALY: '.$e['anomaly_note'].']' : '';
                if ($state === 'FAILED') {
                    $lines[] = sprintf('%-15s dev eth0  FAILED  (switch port %s err-disabled)', $ip, $port);
                } else {
                    $lines[] = sprintf('%-15s dev eth0 lladdr %s %s%s', $ip, strtolower($mac), $state, $flagNote);
                }
            }

            return ['output' => implode("\n", $lines), 'exit_code' => 0];
        }

        $host = $source ?? $this->topologyEngine->findPrimaryWorkstation($nodes);
        $nodeMap = [];
        foreach ($nodes as $n) {
            $nodeMap[(string) $n['id']] = $n;
        }
        $adj = $this->topologyEngine->buildAdjacency($nodes, $edges);
        $lines = [];
        foreach ($nodes as $idx => $node) {
            $ip = trim((string) ($node['data']['config']['ip_address'] ?? ''));
            if ($ip !== '' && $host !== null && $node['id'] !== $host['id'] && $this->topologyEngine->canReach($host, $node, $nodeMap, $adj)) {
                $mac = sprintf('02:00:5e:00:53:%02x', $idx + 10);
                $lines[] = sprintf('%-15s dev eth0 lladdr %s REACHABLE', $ip, $mac);
            }
        }

        return ['output' => $lines !== [] ? implode("\n", $lines) : '(No IPv4 neighbors reachable from this host. Check cable link and IPv4 subnet.)', 'exit_code' => 0];
    }

    /**
     * @param  array<int, array<string, mixed>>  $nodes
     * @param  array<int, array<string, mixed>>  $edges
     * @param  array<string, mixed>  $simData
     * @param  array<string, mixed>  $flags
     * @param  array<string, mixed>|null  $source
     * @return array{output: string, exit_code: int}
     */
    private function handleArp(array $nodes, array $edges, array $simData = [], array $flags = [], ?array $source = null): array
    {
        $entries = $this->resolveActiveArpEntries($simData, $flags);
        if ($entries !== []) {
            $lines = ['# Simulated ARP Table (arp -a — strictly isolated virtual LAN)'];
            foreach ($entries as $e) {
                $host = (string) ($e['device'] ?? '?');
                $ip = (string) ($e['ip'] ?? '');
                $mac = strtolower((string) ($e['observed_mac'] ?? ''));
                $state = strtoupper((string) ($e['state'] ?? 'REACHABLE'));
                $warn = ! empty($e['anomaly']) ? '  [WARNING: '.$e['anomaly_note'].']' : '';
                if ($state === 'FAILED') {
                    $lines[] = "{$host} ({$ip}) at <incomplete> on eth0 [PORT SHUTDOWN]";
                } else {
                    $lines[] = "{$host} ({$ip}) at {$mac} [ether] on eth0{$warn}";
                }
            }

            return ['output' => implode("\n", $lines), 'exit_code' => 0];
        }

        $host = $source ?? $this->topologyEngine->findPrimaryWorkstation($nodes);
        $hostLabel = (string) ($host['data']['label'] ?? 'Workstation');
        $nodeMap = [];
        foreach ($nodes as $n) {
            $nodeMap[(string) $n['id']] = $n;
        }
        $adj = $this->topologyEngine->buildAdjacency($nodes, $edges);
        $lines = ["# ARP Cache on {$hostLabel}", 'Address                  HWtype  HWaddress           Iface'];

        foreach ($nodes as $idx => $node) {
            $ip = trim((string) ($node['data']['config']['ip_address'] ?? ''));
            if ($ip !== '' && $host !== null && $node['id'] !== $host['id'] && $this->topologyEngine->canReach($host, $node, $nodeMap, $adj)) {
                $mac = sprintf('02:00:5e:00:53:%02x', $idx + 10);
                $lines[] = sprintf('%-24s ether   %s   eth0', $ip, $mac);
            }
        }

        if (count($lines) === 2) {
            $lines[] = '(No reachable Layer-2 neighbours found from this host. Verify switch links and subnet configuration.)';
        }

        return ['output' => implode("\n", $lines), 'exit_code' => 0];
    }

    /**
     * Resolve current synthetic ARP table entries reflecting switch DAI/Port-Security remediation state.
     *
     * @param  array<string, mixed>  $simData
     * @param  array<string, mixed>  $flags
     * @return array<int, array<string, mixed>>
     */
    private function resolveActiveArpEntries(array $simData, array $flags): array
    {
        $arpCfg = $flags['arp_security'] ?? ($simData['initial_simulation_flags']['arp_security'] ?? null);
        if (! is_array($arpCfg)) {
            return [];
        }

        $remediated = ! empty($arpCfg['dai_enabled'])
            && ! empty($arpCfg['port_security_enabled'])
            && ! empty($arpCfg['rogue_port_shutdown']);

        if ($remediated && ! empty($simData['arp_entries_remediated'])) {
            return $simData['arp_entries_remediated'];
        }

        return $arpCfg['entries'] ?? ($simData['arp_entries_initial'] ?? []);
    }

    /**
     * @param  array<int, string>  $args
     * @param  array<int, array<string, mixed>>  $nodes
     * @param  array<int, array<string, mixed>>  $edges
     * @param  array<int, array<string, mixed>>  $rules
     * @return array{output: string, exit_code: int}
     */
    private function handlePing(array $args, array $nodes, array $edges, array $rules, ?array $sourceNode = null): array
    {
        $target = '';
        foreach ($args as $a) {
            if (! str_starts_with($a, '-')) {
                $target = $a;
            }
        }

        if ($target === '') {
            return ['output' => 'Usage: ping <simulated-ip-address> (e.g., ping 192.0.2.20)', 'exit_code' => 1];
        }

        if (! $this->topologyEngine->isSafeSimulationIp($target)) {
            return ['output' => "[ETHICAL GUARDRAIL] Target '{$target}' is outside permitted fictional laboratory ranges (192.0.2.0/24, 198.51.100.0/24, 203.0.113.0/24, RFC 1918).", 'exit_code' => 1];
        }

        $source = $sourceNode ?? $this->topologyEngine->findPrimaryWorkstation($nodes);
        $srcIp = trim((string) ($source['data']['config']['ip_address'] ?? '192.0.2.10'));
        $srcLabel = (string) ($source['data']['label'] ?? 'Workstation');
        $targetNode = $this->topologyEngine->findNodeByIp($nodes, $target);

        if ($targetNode === null) {
            return ['output' => "PING {$target} ({$target}) from {$srcLabel} ({$srcIp}) 56(84) bytes of data.\nFrom {$srcIp} icmp_seq=1 Destination Host Unreachable\n--- {$target} ping statistics ---\n3 packets transmitted, 0 received, 100% packet loss (No device configured with IP {$target}).", 'exit_code' => 1];
        }

        if ($source !== null && $source['id'] === $targetNode['id']) {
            return [
                'output' => implode("\n", [
                    "PING {$target} ({$target}) from {$srcLabel} ({$srcIp}) 56(84) bytes of data.",
                    "64 bytes from {$target}: icmp_seq=1 ttl=64 time=0.04 ms (local interface)",
                    "64 bytes from {$target}: icmp_seq=2 ttl=64 time=0.03 ms (local interface)",
                    "64 bytes from {$target}: icmp_seq=3 ttl=64 time=0.03 ms (local interface)",
                    "--- {$target} ping statistics ---",
                    '3 packets transmitted, 3 received, 0% packet loss, time 2ms',
                ]),
                'exit_code' => 0,
            ];
        }

        $nodeMap = [];
        foreach ($nodes as $n) {
            $nodeMap[(string) $n['id']] = $n;
        }
        $adj = $this->topologyEngine->buildAdjacency($nodes, $edges);
        $reachable = $source !== null && $this->topologyEngine->canReach($source, $targetNode, $nodeMap, $adj);

        if (! $reachable) {
            return ['output' => "PING {$target} ({$target}) from {$srcLabel} ({$srcIp}) 56(84) bytes of data.\nRequest timeout for icmp_seq 1\nRequest timeout for icmp_seq 2\n--- {$target} ping statistics ---\n3 packets transmitted, 0 received, 100% packet loss (Verify cable link, online status, and matching subnet/gateway on {$srcLabel}).", 'exit_code' => 1];
        }

        $fwCheck = $this->firewallEngine->evaluate($rules, $srcIp, $target, 'ICMP', 'any');

        if (! $fwCheck['allowed']) {
            return ['output' => "PING {$target} ({$target}) from {$srcLabel} ({$srcIp}) 56(84) bytes of data.\nPacket filtered by Perimeter Firewall ({$fwCheck['reason']}).\n--- {$target} ping statistics ---\n3 packets transmitted, 0 received, 100% packet loss.", 'exit_code' => 1];
        }

        return [
            'output' => implode("\n", [
                "PING {$target} ({$target}) from {$srcLabel} ({$srcIp}) 56(84) bytes of data.",
                "64 bytes from {$target}: icmp_seq=1 ttl=64 time=0.84 ms",
                "64 bytes from {$target}: icmp_seq=2 ttl=64 time=0.79 ms",
                "64 bytes from {$target}: icmp_seq=3 ttl=64 time=0.81 ms",
                "--- {$target} ping statistics ---",
                '3 packets transmitted, 3 received, 0% packet loss, time 2004ms',
            ]),
            'exit_code' => 0,
        ];
    }

    /**
     * @param  array<int, string>  $args
     * @param  array<int, array<string, mixed>>  $nodes
     * @param  array<int, array<string, mixed>>  $edges
     * @param  array<int, array<string, mixed>>  $rules
     * @param  array<string, mixed>|null  $sourceNode
     * @return array{output: string, exit_code: int}
     */
    private function handleNmap(array $args, LabSession $session, array $nodes, array $edges, array $rules, ?array $sourceNode = null): array
    {
        $target = '';
        foreach ($args as $a) {
            if (! str_starts_with($a, '-')) {
                $target = $a;
            }
        }

        if ($target === '') {
            return ['output' => 'Usage: nmap [-sV] <target-ip|subnet> (e.g., nmap -sV 198.51.100.20)', 'exit_code' => 1];
        }

        $checkIp = str_contains($target, '/') ? explode('/', $target)[0] : $target;
        if (! $this->topologyEngine->isSafeSimulationIp($checkIp)) {
            return ['output' => "[ETHICAL GUARDRAIL] Scanning external IP '{$target}' is strictly prohibited. Only scan authorized virtual lab subnets.", 'exit_code' => 1];
        }

        $source = $sourceNode ?? $this->topologyEngine->findPrimaryWorkstation($nodes);
        $srcIp = (string) ($source['data']['config']['ip_address'] ?? '192.0.2.10');
        $nodeMap = [];
        foreach ($nodes as $n) {
            $nodeMap[(string) $n['id']] = $n;
        }
        $adj = $this->topologyEngine->buildAdjacency($nodes, $edges);
        $scenarioDevices = $session->labVersion->scenario?->simulatedDevices()->with('services')->get()->keyBy('ip_address') ?? collect();

        $targets = [];
        foreach ($nodes as $node) {
            $nodeIp = trim((string) ($node['data']['config']['ip_address'] ?? ''));
            if ($nodeIp === '') {
                continue;
            }

            if ($nodeIp === $target || (str_contains($target, '/') && $this->topologyEngine->ipInCidr($nodeIp, $target))) {
                $targets[] = $node;
            }
        }

        if ($targets === []) {
            return ['output' => 'Starting Simulated Nmap 7.95 at '.now()->toDateTimeString()."\nNote: Host {$target} seems down or not deployed on the workspace.\nNmap done: 1 IP address (0 hosts up) scanned in 0.14 seconds", 'exit_code' => 0];
        }

        $lines = ['Starting Simulated Nmap 7.95 (Greg & Co. Isolated Engine) at '.now()->toDateTimeString()];

        foreach ($targets as $tNode) {
            $tIp = (string) $tNode['data']['config']['ip_address'];
            $label = (string) ($tNode['data']['label'] ?? $tIp);
            $reachable = $source !== null && ($source['id'] === $tNode['id'] || $this->topologyEngine->canReach($source, $tNode, $nodeMap, $adj));

            $lines[] = '';
            $lines[] = "Nmap scan report for {$label} ({$tIp})";

            if (! $reachable) {
                $lines[] = 'Host is unreachable (no valid Layer-2/Layer-3 path from workstation).';

                continue;
            }

            $lines[] = 'Host is up (0.0012s latency).';
            $lines[] = 'PORT      STATE     SERVICE       VERSION';

            $services = $tNode['data']['config']['services'] ?? [];
            $dbDevice = $scenarioDevices->get($tIp);
            if ($dbDevice !== null && $dbDevice->services->isNotEmpty()) {
                $services = $dbDevice->services->map(fn ($s) => [
                    'port' => $s->port,
                    'protocol' => $s->protocol,
                    'name' => $s->service_name,
                    'banner' => $s->banner,
                    'state' => $s->state,
                ])->all();
            }

            if ($services === []) {
                $lines[] = 'All 1000 scanned simulated ports are closed.';

                continue;
            }

            foreach ($services as $svc) {
                $port = $svc['port'];
                $proto = strtolower((string) ($svc['protocol'] ?? 'tcp'));
                $name = (string) ($svc['name'] ?? 'unknown');
                $banner = (string) ($svc['banner'] ?? 'Simulated Service');

                $fw = $this->firewallEngine->evaluate($rules, $srcIp, $tIp, $proto, $port);
                $stateStr = $fw['allowed'] ? ($svc['state'] ?? 'open') : 'filtered';
                $lines[] = sprintf('%-9s %-9s %-13s %s', "{$port}/{$proto}", $stateStr, $name, $stateStr === 'filtered' ? '[Blocked by Firewall]' : $banner);
            }
        }

        $lines[] = '';
        $lines[] = 'Nmap done: '.count($targets).' simulated host(s) scanned in 0.21 seconds';

        return ['output' => implode("\n", $lines), 'exit_code' => 0];
    }

    /**
     * Resolve local scenario DNS records strictly offline (ZERO external DNS lookups).
     * Supports dig, nslookup, and host across A, AAAA, CNAME, MX, TXT, and NS record types,
     * honoring live session DNS resolver selection, DNS cache state, and authoritative zone edits.
     *
     * @param  array<int, string>  $args
     * @param  array<string, mixed>  $simData
     * @param  array<string, mixed>  $flags
     * @return array{output: string, exit_code: int}
     */
    private function handleDns(string $binary, array $args, array $simData, array $flags = []): array
    {
        $domain = '';
        $recordType = 'ALL';
        $explicitServer = null;
        $validTypes = ['A', 'AAAA', 'CNAME', 'MX', 'TXT', 'NS', 'ANY'];

        $count = count($args);
        for ($i = 0; $i < $count; $i++) {
            $tok = trim($args[$i]);
            if ($tok === '') {
                continue;
            }
            if (str_starts_with($tok, '@')) {
                $explicitServer = substr($tok, 1);

                continue;
            }
            if (preg_match('/^-(?:type|q|querytype)=([a-zA-Z]+)$/i', $tok, $m)) {
                $t = strtoupper($m[1]);
                if (in_array($t, $validTypes, true)) {
                    $recordType = $t === 'ANY' ? 'ALL' : $t;
                }

                continue;
            }
            if (($tok === '-t' || $tok === '-type') && isset($args[$i + 1])) {
                $t = strtoupper(trim($args[++$i]));
                if (in_array($t, $validTypes, true)) {
                    $recordType = $t === 'ANY' ? 'ALL' : $t;
                }

                continue;
            }
            if (str_starts_with($tok, '+')) {
                continue;
            }
            if (in_array(strtoupper($tok), $validTypes, true) && $domain !== '') {
                $t = strtoupper($tok);
                $recordType = $t === 'ANY' ? 'ALL' : $t;

                continue;
            }
            if (filter_var($tok, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
                $explicitServer = $tok;

                continue;
            }
            if ($domain === '') {
                $domain = strtolower(rtrim($tok, '.'));
            }
        }

        if ($domain === '') {
            return [
                'output' => "Usage: {$binary} [@server] <fictional-domain.example> [A|AAAA|CNAME|MX|TXT|NS]\nExamples: dig portal.greg-corp.example A | nslookup -type=MX greg-corp.example | host -t TXT greg-corp.example",
                'exit_code' => 1,
            ];
        }

        if (! $this->topologyEngine->isSafeSimulationDomain($domain)) {
            return [
                'output' => "[ETHICAL GUARDRAIL] Live external DNS resolution for '{$domain}' is blocked. Query only local fictional .example, .test, .invalid, or .local domains.",
                'exit_code' => 1,
            ];
        }

        $dnsConfig = $flags['dns_config'] ?? [];
        $activeServer = $explicitServer
            ?: (string) ($dnsConfig['client_resolver'] ?? ($simData['default_dns_server'] ?? '192.0.2.53'));
        $rogueIp = (string) ($simData['rogue_dns_ip'] ?? '198.51.100.253');
        $rogueIsolated = (bool) ($dnsConfig['rogue_isolated'] ?? false);

        if ($activeServer === $rogueIp && $rogueIsolated) {
            return [
                'output' => ";; connection timed out; no servers could be reached ({$rogueIp} is isolated/blocked by firewall).",
                'exit_code' => 1,
            ];
        }

        $sourceLabel = 'Authoritative Legitimate DNS';
        if ($activeServer === $rogueIp && ! empty($simData['rogue_dns_records'])) {
            $records = $simData['rogue_dns_records'][$domain] ?? null;
            $sourceLabel = 'UNAUTHORIZED ROGUE DNS RESOLVER';
        } else {
            $zoneRecords = $dnsConfig['zone_records'] ?? ($simData['dns_records'] ?? []);
            $records = $zoneRecords[$domain] ?? null;

            // Apply poisoned/cached override if DNS cache has not been flushed and explicit server wasn't forced
            if ($explicitServer === null && empty($dnsConfig['cache_flushed']) && ! empty($dnsConfig['cache_entries'])) {
                foreach ($dnsConfig['cache_entries'] as $entry) {
                    if (strtolower((string) ($entry['domain'] ?? '')) === $domain) {
                        $cType = strtoupper((string) ($entry['type'] ?? 'A'));
                        $records = is_array($records) ? $records : [];
                        $records[$cType] = (string) ($entry['value'] ?? '');
                        $sourceLabel = 'LOCAL DNS CACHE (POISONED/STALE ENTRY)';
                    }
                }
            }
        }

        if (! is_array($records) || $records === []) {
            return [
                'output' => ";; Simulated DNS Resolver ({$activeServer})\n;; status: NXDOMAIN for {$domain} (local scenario data only)",
                'exit_code' => 0,
            ];
        }

        if ($recordType !== 'ALL') {
            $filtered = isset($records[$recordType]) ? [$recordType => $records[$recordType]] : [];
        } else {
            $filtered = $records;
        }

        if ($filtered === []) {
            return [
                'output' => ";; Simulated DNS Resolver ({$activeServer})\n;; status: NOERROR (0 {$recordType} records found for {$domain})",
                'exit_code' => 0,
            ];
        }

        if ($binary === 'nslookup') {
            $lines = [
                "Server:         {$activeServer} ({$sourceLabel})",
                "Address:        {$activeServer}#53",
                '',
                'Non-authoritative answer (Local Simulation):',
            ];
            foreach ($filtered as $type => $val) {
                $lines[] = sprintf('%-30s %-6s = %s', $domain, $type, $val);
            }

            return ['output' => implode("\n", $lines), 'exit_code' => 0];
        }

        if ($binary === 'host') {
            $lines = [";; Using simulated resolver {$activeServer} ({$sourceLabel})"];
            foreach ($filtered as $type => $val) {
                $verb = match ($type) {
                    'A' => 'has address',
                    'AAAA' => 'has IPv6 address',
                    'CNAME' => 'is an alias for',
                    'MX' => 'mail is handled by',
                    'TXT' => 'descriptive text',
                    'NS' => 'name server',
                    default => "record {$type}",
                };
                $lines[] = "{$domain} {$verb} {$val}";
            }

            return ['output' => implode("\n", $lines), 'exit_code' => 0];
        }

        // Default: dig format
        $lines = [
            "; <<>> Simulated DiG 9.18 <<>> @{$activeServer} {$domain} {$recordType}",
            ";; SERVER: {$activeServer}#53 ({$sourceLabel})",
            ';; status: NOERROR, QUERY: 1, ANSWER: '.count($filtered),
            ';; ANSWER SECTION:',
        ];
        foreach ($filtered as $type => $val) {
            $lines[] = sprintf('%-32s 300 IN %-6s %s', $domain.'.', $type, $val);
        }

        return ['output' => implode("\n", $lines), 'exit_code' => 0];
    }

    /**
     * @param  array<int, string>  $args
     * @param  array<string, mixed>  $simData
     * @return array{output: string, exit_code: int}
     */
    private function handleWhois(array $args, array $simData): array
    {
        $domain = strtolower(trim((string) ($args[0] ?? '')));
        if ($domain === '') {
            return ['output' => 'Usage: whois <fictional-domain.example>', 'exit_code' => 1];
        }

        if (! $this->topologyEngine->isSafeSimulationDomain($domain)) {
            return ['output' => "[ETHICAL GUARDRAIL] Live external WHOIS lookup for '{$domain}' is disabled. Query fictional scenario domains only.", 'exit_code' => 1];
        }

        $rec = $simData['whois_records'][$domain] ?? null;
        if ($rec === null) {
            return ['output' => "No fictional WHOIS registry record found for {$domain}.", 'exit_code' => 0];
        }

        $lines = ["[SIMULATED WHOIS RECORD — {$domain}]"];
        foreach ($rec as $k => $v) {
            $val = is_array($v) ? implode(', ', $v) : (string) $v;
            $lines[] = sprintf('%-18s: %s', ucfirst(str_replace('_', ' ', $k)), $val);
        }

        return ['output' => implode("\n", $lines), 'exit_code' => 0];
    }

    /**
     * @param  array<int, string>  $args
     * @param  array<int, array<string, mixed>>  $nodes
     * @param  array<int, array<string, mixed>>  $edges
     * @param  array<int, array<string, mixed>>  $rules
     * @return array{output: string, exit_code: int}
     */
    private function handleProbe(string $binary, array $args, array $nodes, array $edges, array $rules, ?array $sourceNode = null): array
    {
        $joined = implode(' ', $args);
        if (preg_match('/(\d{1,3}(?:\.\d{1,3}){3})(?::(\d+))?/', $joined, $m)) {
            $ip = $m[1];
            $port = $m[2] ?? ($args[count($args) - 1] ?? '80');
            if (! is_numeric($port)) {
                $port = '80';
            }

            if (! $this->topologyEngine->isSafeSimulationIp($ip)) {
                return ['output' => "[ETHICAL GUARDRAIL] External host {$ip} blocked.", 'exit_code' => 1];
            }

            $source = $sourceNode ?? $this->topologyEngine->findPrimaryWorkstation($nodes);
            $srcIp = (string) ($source['data']['config']['ip_address'] ?? '192.0.2.10');
            $fw = $this->firewallEngine->evaluate($rules, $srcIp, $ip, 'TCP', $port);

            if (! $fw['allowed']) {
                return ['output' => "[{$binary}] Connection to {$ip}:{$port} timed out — BLOCKED by Firewall ({$fw['reason']}).", 'exit_code' => 1];
            }

            return ['output' => "[{$binary}] Connected to simulated service {$ip}:{$port} — HTTP/1.1 200 OK (Greg & Co. Sandbox Target)", 'exit_code' => 0];
        }

        return ['output' => "Usage: {$binary} <simulated-ip> [port]", 'exit_code' => 1];
    }

    /**
     * @param  array<string, mixed>  $simData
     * @return array{output: string, exit_code: int}
     */
    private function handleLs(array $simData): array
    {
        $files = $simData['files'] ?? [];
        if ($files === []) {
            return ['output' => 'README_LAB_SANDBOX.txt', 'exit_code' => 0];
        }

        $lines = [];
        foreach ($files as $f) {
            $lines[] = sprintf('%s  1 trainee trainee %8s  %s', $f['permissions'] ?? '-rw-r--r--', $f['size'] ?? '128 B', $f['path']);
        }

        return ['output' => implode("\n", $lines), 'exit_code' => 0];
    }

    /**
     * @param  array<int, string>  $args
     * @param  array<string, mixed>  $simData
     * @return array{output: string, exit_code: int}
     */
    private function handleCat(array $args, array $simData): array
    {
        $target = trim((string) ($args[0] ?? ''));
        foreach ($simData['files'] ?? [] as $f) {
            if ($f['path'] === $target || basename($f['path']) === basename($target)) {
                return ['output' => (string) ($f['content'] ?? ''), 'exit_code' => 0];
            }
        }

        return ['output' => "cat: {$target}: No such simulated file in laboratory workspace.", 'exit_code' => 1];
    }

    /**
     * @param  array<int, string>  $args
     * @param  array<string, mixed>  $simData
     * @return array{output: string, exit_code: int}
     */
    private function handleGrep(array $args, array $simData): array
    {
        $term = $args[0] ?? '';
        $file = $args[1] ?? '';
        if ($term === '') {
            return ['output' => 'Usage: grep <pattern> [file]', 'exit_code' => 1];
        }

        $matches = [];
        foreach ($simData['files'] ?? [] as $f) {
            if ($file !== '' && basename($f['path']) !== basename($file) && $f['path'] !== $file) {
                continue;
            }
            foreach (explode("\n", (string) ($f['content'] ?? '')) as $line) {
                if (stripos($line, $term) !== false) {
                    $matches[] = "{$f['path']}: {$line}";
                }
            }
        }

        return ['output' => $matches !== [] ? implode("\n", $matches) : "(No matches for '{$term}')", 'exit_code' => 0];
    }

    /**
     * @param  array<int, string>  $args
     * @param  array<string, mixed>  $simData
     * @return array{output: string, exit_code: int}
     */
    private function handleSha256(array $args, array $simData): array
    {
        $target = trim((string) ($args[0] ?? ''));
        foreach ($simData['files'] ?? [] as $f) {
            if ($f['path'] === $target || basename($f['path']) === basename($target)) {
                $hash = hash('sha256', (string) ($f['content'] ?? ''));

                return ['output' => "{$hash}  {$f['path']}", 'exit_code' => 0];
            }
        }

        return ['output' => "sha256sum: {$target}: No such simulated file.", 'exit_code' => 1];
    }

    /**
     * @param  array<int, array<string, mixed>>  $rules
     * @return array{output: string, exit_code: int}
     */
    private function handleFirewallView(array $rules): array
    {
        $lines = ['Status: active (Greg & Co. Simulated Stateful Firewall)', 'PRIO  ACTION  PROTO  SRC              DST              PORT   ENABLED'];
        foreach ($rules as $r) {
            $lines[] = sprintf(
                '%-5s %-7s %-6s %-16s %-16s %-6s %s',
                $r['priority'] ?? 100,
                $r['action'] ?? 'ALLOW',
                $r['protocol'] ?? 'ANY',
                $r['source'] ?? '0.0.0.0/0',
                $r['destination'] ?? '0.0.0.0/0',
                $r['port'] ?? 'any',
                ($r['enabled'] ?? true) ? 'YES' : 'NO'
            );
        }

        return ['output' => implode("\n", $lines), 'exit_code' => 0];
    }

    /**
     * Simulate hop-by-hop Layer-3 traceroute strictly against virtual topology nodes.
     *
     * @param  array<int, string>  $args
     * @param  array<int, array<string, mixed>>  $nodes
     * @param  array<int, array<string, mixed>>  $edges
     * @param  array<int, array<string, mixed>>  $rules
     * @return array{output: string, exit_code: int}
     */
    private function handleTraceroute(array $args, array $nodes, array $edges, array $rules, ?array $sourceNode = null): array
    {
        $target = '';
        foreach ($args as $a) {
            if (! str_starts_with($a, '-')) {
                $target = $a;
            }
        }

        if ($target === '') {
            return ['output' => 'Usage: traceroute <simulated-ip> (e.g., traceroute 198.51.100.20)', 'exit_code' => 1];
        }

        if (! $this->topologyEngine->isSafeSimulationIp($target)) {
            return ['output' => "[ETHICAL GUARDRAIL] Traceroute to external IP '{$target}' is blocked. Trace only authorized virtual lab subnets.", 'exit_code' => 1];
        }

        $source = $sourceNode ?? $this->topologyEngine->findPrimaryWorkstation($nodes);
        $targetNode = $this->topologyEngine->findNodeByIp($nodes, $target);
        if ($source === null || $targetNode === null) {
            return ['output' => "traceroute to {$target}, 30 hops max\n 1  * * * (Host {$target} not deployed on virtual topology)", 'exit_code' => 1];
        }

        $nodeMap = [];
        foreach ($nodes as $n) {
            $nodeMap[(string) $n['id']] = $n;
        }
        $adj = $this->topologyEngine->buildAdjacency($nodes, $edges);
        $path = $this->topologyEngine->findShortestPath((string) $source['id'], (string) $targetNode['id'], $adj);

        if ($path === null) {
            return ['output' => "traceroute to {$target}, 30 hops max\n 1  * * * (No Layer-2/Layer-3 path — verify switch/router cable links)", 'exit_code' => 1];
        }

        $srcIp = (string) ($source['data']['config']['ip_address'] ?? '192.0.2.10');
        $lines = ["traceroute to {$target} ({$target}), 30 hops max, 60 byte packets (Simulated)"];
        $hopNum = 1;

        foreach (array_slice($path, 1) as $hopId) {
            $hopNode = $nodeMap[$hopId] ?? null;
            if ($hopNode === null) {
                continue;
            }
            $compKey = (string) ($hopNode['data']['component_key'] ?? '');
            if ($compKey === 'network_switch') {
                continue; // Layer-2 switches do not decrement TTL
            }

            $hopIp = (string) ($hopNode['data']['config']['ip_address'] ?? 'unknown');
            $hopLabel = (string) ($hopNode['data']['label'] ?? $hopId);

            if ($compKey === 'firewall') {
                $fw443 = $this->firewallEngine->evaluate($rules, $srcIp, $target, 'TCP', '443');
                $fwIcmp = $this->firewallEngine->evaluate($rules, $srcIp, $target, 'ICMP', 'any');
                if (! $fwIcmp['allowed'] || ! $fw443['allowed']) {
                    $lines[] = sprintf(' %d  %s (%s)  1.12 ms  [NOTE: Firewall filtering TCP/443 — %s]', $hopNum++, $hopLabel, $hopIp, $fw443['reason']);

                    continue;
                }
            }

            $ms = number_format(0.45 * $hopNum, 2);
            $lines[] = sprintf(' %d  %s (%s)  %s ms  %s ms  %s ms', $hopNum++, $hopLabel, $hopIp, $ms, $ms, $ms);
        }

        return ['output' => implode("\n", $lines), 'exit_code' => 0];
    }

    /**
     * Simulate `ss -tuln` listening socket inspection reflecting live server service states.
     *
     * @param  array<int, array<string, mixed>>  $nodes
     * @param  array<string, mixed>  $simData
     * @param  array<string, mixed>  $flags
     * @return array{output: string, exit_code: int}
     */
    private function handleSs(array $nodes, array $simData, array $flags): array
    {
        $svcFlags = $flags['tcpip_services'] ?? ($simData['initial_simulation_flags']['tcpip_services'] ?? []);
        $lines = [
            'Netid  State      Recv-Q Send-Q Local Address:Port      Peer Address:Port  Process (Simulated)',
        ];

        $foundAny = false;
        foreach ($nodes as $n) {
            $cfg = $n['data']['config'] ?? [];
            $ip = (string) ($cfg['ip_address'] ?? '');
            $services = $cfg['services'] ?? [];
            foreach ($services as $svc) {
                $port = (int) ($svc['port'] ?? 0);
                $proto = strtolower((string) ($svc['protocol'] ?? 'tcp'));
                $name = (string) ($svc['name'] ?? 'service');
                $state = (string) ($svc['state'] ?? 'open');

                if ($port === 443 && array_key_exists('https_443_running', $svcFlags)) {
                    $state = ! empty($svcFlags['https_443_running']) ? 'open' : 'closed';
                }

                $foundAny = true;
                if ($state === 'open') {
                    $lines[] = sprintf('%-6s %-10s 0      128    %-23s 0.0.0.0:*          users:(("%s"))', $proto, 'LISTEN', "{$ip}:{$port}", $name);
                } else {
                    $lines[] = sprintf('# %-4s %-10s —      —      %-23s [SERVICE STOPPED: %s disabled]', $proto, 'CLOSED', "{$ip}:{$port}", $name);
                }
            }
        }

        if (! $foundAny) {
            $lines[] = 'tcp    LISTEN     0      128    127.0.0.1:22            0.0.0.0:*          users:(("sshd"))';
        }

        return ['output' => implode("\n", $lines), 'exit_code' => 0];
    }

    /**
     * @param  array<string, mixed>  $simData
     * @param  array<int, array<string, mixed>>  $nodes
     * @param  array<int, array<string, mixed>>  $rules
     * @param  array<string, mixed>  $flags
     * @return array{output: string, exit_code: int}
     */
    private function handleTcpdump(array $simData, array $nodes = [], array $rules = [], array $flags = []): array
    {
        $packets = $simData['packets'] ?? [];
        $svcFlags = $flags['tcpip_services'] ?? [];
        if (array_key_exists('https_443_running', $svcFlags)) {
            $fw443 = $this->firewallEngine->evaluate($rules, '192.0.2.10', '198.51.100.20', 'TCP', '443');
            if ($fw443['allowed'] && ! empty($svcFlags['https_443_running']) && ! empty($simData['packets_remediated'])) {
                $packets = array_merge($packets, $simData['packets_remediated']);
            }
        }

        if ($packets === []) {
            return ['output' => "tcpdump: listening on eth0 (simulated)\n00:00:00.001 IP 192.0.2.10 > 192.0.2.1: ICMP echo request", 'exit_code' => 0];
        }

        $lines = ['tcpdump: synthetic laboratory capture (use Wireshark / TCP/IP Flow tabs for full decoding)'];
        foreach ($packets as $p) {
            $lines[] = "{$p['time']} {$p['proto']} {$p['src']} > {$p['dst']}: {$p['info']}";
        }

        return ['output' => implode("\n", $lines), 'exit_code' => 0];
    }

    /**
     * Simulate a strictly local synthetic DHCP lease inspection / renewal output (zero real LAN packets).
     *
     * @param  array<string, mixed>  $simData
     * @param  array<string, mixed>  $flags
     * @return array{output: string, exit_code: int}
     */
    private function handleDhclient(array $simData, array $flags): array
    {
        $dhcpCfg = $flags['dhcp_security'] ?? ($simData['initial_simulation_flags']['dhcp_security'] ?? null);
        if (! is_array($dhcpCfg)) {
            return ['output' => '[SIMULATED dhclient] Bound to static lab address 192.0.2.10 (no dynamic DHCP scope active in this lab).', 'exit_code' => 0];
        }

        $remediated = ! empty($dhcpCfg['snooping_enabled'])
            && ! empty($dhcpCfg['trusted_port_configured'])
            && ! empty($dhcpCfg['untrusted_ports_blocked']);

        if ($remediated) {
            return [
                'output' => implode("\n", [
                    '[SIMULATED dhclient — Strictly Local Synthetic DORA, Zero Real Network Traffic]',
                    'DHCPDISCOVER on eth0 to 255.255.255.255 port 67 (synthetic)',
                    'Switch DHCP Snooping: DROPPED unauthorized DHCPOFFER from 192.0.2.250 on untrusted port fa0/4',
                    'DHCPOFFER of 192.0.2.101 from 192.0.2.5 (Trusted port gi0/2 — AUTHORIZED)',
                    'DHCPREQUEST for 192.0.2.101 on eth0 to 192.0.2.5 port 67',
                    'DHCPACK of 192.0.2.101 from 192.0.2.5 | Gateway: 192.0.2.1 | DNS: 192.0.2.53 | Lease: 3600s',
                ]),
                'exit_code' => 0,
            ];
        }

        return [
            'output' => implode("\n", [
                '[SIMULATED dhclient — Strictly Local Synthetic DORA, Zero Real Network Traffic]',
                'DHCPDISCOVER on eth0 to 255.255.255.255 port 67 (synthetic)',
                'DHCPOFFER of 192.0.2.211 from 192.0.2.250 (WARNING: UNAUTHORIZED ROGUE SERVER on fa0/4!)',
                'DHCPOFFER of 192.0.2.101 from 192.0.2.5 (Authorized DHCP Server)',
                'DHCPREQUEST for 192.0.2.211 accepted first from 192.0.2.250',
                'DHCPACK of 192.0.2.211 from 192.0.2.250 | ROGUE Gateway: 192.0.2.250 | ROGUE DNS: 198.51.100.253',
            ]),
            'exit_code' => 0,
        ];
    }

    /**
     * Synchronized virtual `ls` / `ls -l` supporting both standard lab files and LAB-36 virtual Linux filesystem.
     *
     * @param  array<int, string>  $args
     * @param  array<string, mixed>  $simData
     * @param  array<string, mixed>  $flags
     * @return array{output: string, exit_code: int}
     */
    private function handleLsCommand(array $args, array $simData, array $flags): array
    {
        $vfs = $flags['linux_vfs_lab'] ?? ($simData['initial_simulation_flags']['linux_vfs_lab'] ?? null);
        if (! is_array($vfs) || empty($vfs['files'])) {
            return $this->handleLs($simData);
        }

        $target = '';
        foreach ($args as $a) {
            if (! str_starts_with($a, '-')) {
                $target = $a;
                break;
            }
        }

        $lines = ['total '.count($vfs['files']).' (Virtual Kali Linux Sandbox Filesystem — Host Files Untouched)'];
        foreach ($vfs['files'] as $path => $meta) {
            if ($target !== '' && ! str_contains($path, $target)) {
                continue;
            }
            $sym = $this->osDirectoryPkiHandler->octalToSymbolic((string) $meta['mode'], (string) ($meta['type'] ?? 'f'));
            $lines[] = sprintf('%s 1 %-8s %-8s %5d Dec 04 15:10 %s (%s)', $sym, $meta['owner'], $meta['group'], (int) ($meta['size'] ?? 0), $path, $meta['mode']);
        }

        return ['output' => implode("\n", $lines), 'exit_code' => 0];
    }

    /**
     * @param  array<int, string>  $args
     * @param  array<string, mixed>  $simData
     * @param  array<string, mixed>  $flags
     * @return array{output: string, exit_code: int}
     */
    private function handleIdCommand(array $args, array $simData, array $flags): array
    {
        $vfs = $flags['linux_vfs_lab'] ?? ($simData['initial_simulation_flags']['linux_vfs_lab'] ?? $this->osDirectoryPkiHandler->defaultLinuxVfs());
        $user = trim((string) ($args[0] ?? 'secops'));
        $u = $vfs['users'][$user] ?? null;
        if ($u === null) {
            return ['output' => "id: '{$user}': no such fictional user (available: root, secops, www-data, intern)", 'exit_code' => 1];
        }
        $grpStr = implode(',', array_map(fn ($g, $i) => (1000 + $i)."({$g})", $u['groups'], array_keys($u['groups'])));

        return ['output' => "uid={$u['uid']}({$user}) gid={$u['gid']}({$user}) groups={$grpStr}", 'exit_code' => 0];
    }

    /**
     * @param  array<int, string>  $args
     * @param  array<string, mixed>  $simData
     * @param  array<string, mixed>  $flags
     * @return array{output: string, exit_code: int}
     */
    private function handleGroupsCommand(array $args, array $simData, array $flags): array
    {
        $vfs = $flags['linux_vfs_lab'] ?? ($simData['initial_simulation_flags']['linux_vfs_lab'] ?? $this->osDirectoryPkiHandler->defaultLinuxVfs());
        $user = trim((string) ($args[0] ?? 'secops'));
        $u = $vfs['users'][$user] ?? null;
        if ($u === null) {
            return ['output' => "groups: '{$user}': no such fictional user", 'exit_code' => 1];
        }

        return ['output' => "{$user} : ".implode(' ', $u['groups']), 'exit_code' => 0];
    }

    /**
     * @param  array<int, string>  $args
     * @param  array<string, mixed>  $simData
     * @param  array<string, mixed>  $flags
     * @return array{output: string, exit_code: int}
     */
    private function handleStatCommand(array $args, array $simData, array $flags): array
    {
        $vfs = $flags['linux_vfs_lab'] ?? ($simData['initial_simulation_flags']['linux_vfs_lab'] ?? $this->osDirectoryPkiHandler->defaultLinuxVfs());
        $path = trim((string) ($args[0] ?? ''));
        $meta = $vfs['files'][$path] ?? null;
        if ($meta === null) {
            return ['output' => "stat: cannot stat '{$path}': No such virtual file (try ls -l)", 'exit_code' => 1];
        }
        $sym = $this->osDirectoryPkiHandler->octalToSymbolic((string) $meta['mode'], (string) ($meta['type'] ?? 'f'));

        return [
            'output' => implode("\n", [
                "  File: {$path} (Virtual Sandbox Only)",
                "  Size: {$meta['size']}     Type: ".(($meta['type'] ?? 'f') === 'd' ? 'directory' : 'regular file'),
                "Access: ({$meta['mode']}/{$sym})  Uid: ({$meta['owner']})  Gid: ({$meta['group']})",
                '  Note: '.($meta['desc'] ?? 'Fictional training artifact'),
            ]),
            'exit_code' => 0,
        ];
    }

    /**
     * Strictly virtual `chmod` synchronized with LAB-36 Graphical File Manager (NEVER modifies host files).
     *
     * @param  array<int, string>  $args
     * @param  array<string, mixed>  $simData
     * @return array{output: string, exit_code: int}
     */
    private function handleChmodCommand(array $args, array $simData, mixed $state): array
    {
        $mode = trim((string) ($args[0] ?? ''));
        $path = trim((string) ($args[1] ?? ''));
        if ($mode === '' || $path === '') {
            return ['output' => 'Usage: chmod <octal|symbolic> <virtual-file-path> (e.g. chmod 640 /etc/greg/db_credentials.conf)', 'exit_code' => 1];
        }

        $res = $this->osDirectoryPkiHandler->handleLinuxPermsLab([
            'action' => 'chmod',
            'mode' => $mode,
            'path' => $path,
        ], $simData, $state);

        if (! empty($res['error'])) {
            return ['output' => '[SIMULATED chmod] '.$res['summary'], 'exit_code' => 1];
        }

        return ['output' => '[SIMULATED chmod — Synchronized with Graphical File Manager] '.$res['summary'], 'exit_code' => 0];
    }

    /**
     * Strictly virtual `chown` synchronized with LAB-36 Graphical File Manager (NEVER modifies host files).
     *
     * @param  array<int, string>  $args
     * @param  array<string, mixed>  $simData
     * @return array{output: string, exit_code: int}
     */
    private function handleChownCommand(array $args, array $simData, mixed $state): array
    {
        $spec = trim((string) ($args[0] ?? ''));
        $path = trim((string) ($args[1] ?? ''));
        if ($spec === '' || $path === '') {
            return ['output' => 'Usage: chown <owner[:group]> <virtual-file-path> (e.g. chown root:secops /etc/greg/db_credentials.conf)', 'exit_code' => 1];
        }

        $parts = explode(':', $spec, 2);
        $res = $this->osDirectoryPkiHandler->handleLinuxPermsLab([
            'action' => 'chown',
            'owner' => $parts[0] ?? '',
            'group' => $parts[1] ?? '',
            'path' => $path,
        ], $simData, $state);

        if (! empty($res['error'])) {
            return ['output' => '[SIMULATED chown] '.$res['summary'], 'exit_code' => 1];
        }

        return ['output' => '[SIMULATED chown — Synchronized with Graphical File Manager] '.$res['summary'], 'exit_code' => 0];
    }

    /**
     * Strictly simulated OpenSSL X.509 certificate inspection for LAB-39 (NEVER touches host trust store).
     *
     * @param  array<int, string>  $args
     * @param  array<string, mixed>  $simData
     * @return array{output: string, exit_code: int}
     */
    private function handleOpensslCommand(array $args, array $simData, mixed $state): array
    {
        $joined = implode(' ', $args);
        $certId = 'portal.greg-corp.example';
        foreach (['legacy.greg-corp.example', 'vpn.greg-corp.example', 'mail.greg-corp.example', 'portal.greg-corp.example'] as $candidate) {
            if (str_contains($joined, $candidate) || str_contains($joined, explode('.', $candidate)[0])) {
                $certId = $candidate;
                break;
            }
        }

        $res = $this->osDirectoryPkiHandler->handlePkiCertLab([
            'action' => 'inspect',
            'cert_id' => $certId,
        ], $simData, $state);

        return ['output' => (string) ($res['openssl_output'] ?? 'Simulated OpenSSL inspection complete.'), 'exit_code' => 0];
    }

    /**
     * Strictly simulated Docker educational CLI (`docker ps`, `docker images`, `docker inspect`).
     * NEVER touches any real Docker daemon or socket.
     *
     * @param  array<int, string>  $args
     * @param  array<string, mixed>  $simData
     * @return array{output: string, exit_code: int}
     */
    private function handleDockerCommand(array $args, array $simData, mixed $state): array
    {
        $sub = strtolower(trim((string) ($args[0] ?? 'ps')));
        $res = $this->cloudContainerAiGrcHandler->handleContainerSecurityLab(['action' => 'inspect'], $simData, $state);
        $containers = $res['containers'] ?? [];

        if ($sub === 'ps') {
            $lines = ['CONTAINER ID   NAME              IMAGE                                         PORTS'];
            foreach ($containers as $idx => $c) {
                $lines[] = sprintf('sim0000000%d    %-17s %-45s %s', $idx + 1, $c['name'], $c['image'], $c['ports']);
            }

            return ['output' => implode("\n", $lines), 'exit_code' => 0];
        }

        if ($sub === 'images') {
            $lines = ['REPOSITORY                   TAG                    SECURITY STATUS'];
            foreach ($containers as $c) {
                $lines[] = sprintf('%-28s %-22s %s', 'greg-registry.local', $c['image'], str_contains($c['image'], 'eol') ? 'OUTDATED (14 CVEs)' : 'PATCHED (0 Critical)');
            }

            return ['output' => implode("\n", $lines), 'exit_code' => 0];
        }

        if ($sub === 'inspect') {
            $target = (string) ($args[1] ?? 'greg-portal-web');
            $found = collect($containers)->firstWhere('name', $target) ?? ($containers[0] ?? []);

            return ['output' => json_encode($found, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) ?: '{}', 'exit_code' => 0];
        }

        return ['output' => '[SIMULATED docker] Restricted educational commands only: docker ps | docker images | docker inspect <name>', 'exit_code' => 1];
    }

    /**
     * @return array{output: string, exit_code: int, tool_name: string, history_id: int}
     */
    private function record(LabSession $session, string $command, string $output, int $exitCode): array
    {
        $history = CommandHistory::create([
            'lab_session_id' => $session->id,
            'tool_name' => 'kali_terminal',
            'command_text' => $command,
            'output_text' => $output,
            'exit_code' => $exitCode,
            'executed_at' => now(),
        ]);

        return [
            'output' => $output,
            'exit_code' => $exitCode,
            'tool_name' => 'kali_terminal',
            'history_id' => $history->id,
        ];
    }
}
