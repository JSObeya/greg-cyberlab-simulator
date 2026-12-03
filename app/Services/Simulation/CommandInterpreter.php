<?php

namespace App\Services\Simulation;

use App\Models\CommandHistory;
use App\Models\LabSession;

class CommandInterpreter
{
    public function __construct(
        public TopologyEngine $topologyEngine,
        public FirewallEngine $firewallEngine
    ) {}

    /**
     * Execute a strictly simulated educational command against the current workspace state.
     * NEVER invokes any host operating system shell.
     *
     * @return array{output: string, exit_code: int, tool_name: string, history_id: int}
     */
    public function execute(LabSession $session, string $rawCommand): array
    {
        $command = trim($rawCommand);
        $state = $session->latestState()->first();
        $scenario = $session->labVersion->scenario;
        $nodes = $state?->nodes_json ?? [];
        $edges = $state?->edges_json ?? [];
        $rules = $state?->firewall_rules_json ?? [];
        $simData = $scenario?->simulated_data_json ?? [];

        // Reject shell injection metacharacters immediately
        if (preg_match('/[;&|`$<>]/', $command)) {
            $output = "[ETHICAL GUARDRAIL] Shell chaining or redirection metacharacters (;, &, |, `, $, <, >) are blocked in the isolated simulator.\nRun one educational command at a time.";

            return $this->record($session, $command, $output, 126);
        }

        $tokens = preg_split('/\s+/', $command) ?: [];
        $binary = strtolower($tokens[0] ?? '');
        $args = array_slice($tokens, 1);

        $result = match ($binary) {
            '', 'clear' => ['output' => '', 'exit_code' => 0],
            'help' => $this->handleHelp(),
            'whoami' => ['output' => 'trainee (Greg & Co. Simulated Kali Sandbox — UID 1000)', 'exit_code' => 0],
            'pwd' => ['output' => '/home/trainee', 'exit_code' => 0],
            'hostname' => ['output' => 'kali-greg-cyberlab', 'exit_code' => 0],
            'uname' => ['output' => 'Linux kali-greg-cyberlab 6.8.11-sim-amd64 #1 SMP PREEMPT_DYNAMIC (Isolated Virtual Kernel)', 'exit_code' => 0],
            'date' => ['output' => now()->toRfc2822String(), 'exit_code' => 0],
            'ip', 'ifconfig' => $this->handleIpConfig($nodes),
            'route' => $this->handleRoute($nodes),
            'arp' => $this->handleArp($nodes, $edges),
            'ping' => $this->handlePing($args, $nodes, $edges, $rules),
            'nmap' => $this->handleNmap($args, $session, $nodes, $edges, $rules),
            'dig', 'nslookup' => $this->handleDns($args, $simData),
            'whois' => $this->handleWhois($args, $simData),
            'curl', 'nc' => $this->handleProbe($binary, $args, $nodes, $edges, $rules),
            'ls' => $this->handleLs($simData),
            'cat' => $this->handleCat($args, $simData),
            'grep' => $this->handleGrep($args, $simData),
            'sha256sum' => $this->handleSha256($args, $simData),
            'ufw', 'iptables' => $this->handleFirewallView($rules),
            'tcpdump' => $this->handleTcpdump($simData),
            'chmod' => ['output' => '[SIMULATED] File permissions updated inside virtual sandbox filesystem.', 'exit_code' => 0],
            'ssh' => ['output' => '[SIMULATED] Interactive SSH requires an authorized keypair in this laboratory. Use nmap/ping/curl/ufw diagnostics.', 'exit_code' => 0],
            default => [
                'output' => "bash: {$binary}: command not permitted in restricted educational interpreter.\nType 'help' to see approved Greg & Co. CyberLab commands.",
                'exit_code' => 127,
            ],
        };

        return $this->record($session, $command, $result['output'], $result['exit_code']);
    }

    /**
     * @return array{output: string, exit_code: int}
     */
    private function handleHelp(): array
    {
        return [
            'output' => implode("\n", [
                'GREG & CO. CYBERLAB — RESTRICTED EDUCATIONAL COMMAND INTERPRETER',
                '================================================================',
                'Network Diagnostics : ip addr | ifconfig | route | arp | ping <ip>',
                'Discovery & Recon   : nmap [-sV] <target-ip|subnet> | dig <domain> | nslookup <domain> | whois <domain>',
                'Service & Firewall  : curl <http://ip:port> | nc -zv <ip> <port> | ufw status | iptables -L | tcpdump',
                'Forensic Filesystem : ls | cat <file> | grep <term> <file> | sha256sum <file> | chmod <mode> <file>',
                'Session Utilities   : whoami | hostname | pwd | uname -a | date | clear | help',
                'Safety Guardrail    : Strictly restricted to fictional RFC 5737/1918 IPs & .example/.test/.invalid domains.',
            ]),
            'exit_code' => 0,
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $nodes
     * @return array{output: string, exit_code: int}
     */
    private function handleIpConfig(array $nodes): array
    {
        $kali = $this->topologyEngine->findPrimaryWorkstation($nodes);
        $cfg = $kali['data']['config'] ?? [];
        $ip = $cfg['ip_address'] ?? '192.0.2.10';
        $mask = $cfg['subnet_mask'] ?? '255.255.255.0';
        $gw = $cfg['gateway'] ?? '192.0.2.1';

        return [
            'output' => implode("\n", [
                '1: lo: <LOOPBACK,UP,LOWER_UP> mtu 65536 state UNKNOWN',
                '    inet 127.0.0.1/8 scope host lo',
                '2: eth0: <BROADCAST,MULTICAST,UP,LOWER_UP> mtu 1500 state UP',
                '    link/ether 02:42:ac:11:00:10 brd ff:ff:ff:ff:ff:ff',
                "    inet {$ip}/24 mask {$mask} gateway {$gw} scope global eth0",
            ]),
            'exit_code' => 0,
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $nodes
     * @return array{output: string, exit_code: int}
     */
    private function handleRoute(array $nodes): array
    {
        $kali = $this->topologyEngine->findPrimaryWorkstation($nodes);
        $gw = $kali['data']['config']['gateway'] ?? '192.0.2.1';

        return [
            'output' => implode("\n", [
                'Kernel IP routing table (Simulated)',
                'Destination     Gateway         Genmask         Flags Metric Iface',
                "default         {$gw}       0.0.0.0         UG    100    eth0",
                '192.0.2.0       0.0.0.0         255.255.255.0   U     100    eth0',
                '198.51.100.0    '.$gw.'       255.255.255.0   UG    100    eth0',
            ]),
            'exit_code' => 0,
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $nodes
     * @param  array<int, array<string, mixed>>  $edges
     * @return array{output: string, exit_code: int}
     */
    private function handleArp(array $nodes, array $edges): array
    {
        $eval = $this->topologyEngine->evaluateTopology($nodes, $edges);
        $lines = ['Address                  HWtype  HWaddress           Iface'];

        foreach ($nodes as $idx => $node) {
            $ip = trim((string) ($node['data']['config']['ip_address'] ?? ''));
            if ($ip !== '' && in_array($ip, $eval['reachable_ips'], true)) {
                $mac = sprintf('02:00:5e:00:53:%02x', $idx + 10);
                $lines[] = sprintf('%-24s ether   %s   eth0', $ip, $mac);
            }
        }

        if (count($lines) === 1) {
            $lines[] = '(No reachable Layer-2 neighbours found. Verify switch links and subnet configuration.)';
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
    private function handlePing(array $args, array $nodes, array $edges, array $rules): array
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

        $source = $this->topologyEngine->findPrimaryWorkstation($nodes);
        $targetNode = $this->topologyEngine->findNodeByIp($nodes, $target);

        if ($targetNode === null) {
            return ['output' => "PING {$target} ({$target}) 56(84) bytes of data.\nFrom 192.0.2.1 icmp_seq=1 Destination Host Unreachable\n--- {$target} ping statistics ---\n3 packets transmitted, 0 received, 100% packet loss (No device configured with IP {$target}).", 'exit_code' => 1];
        }

        $nodeMap = [];
        foreach ($nodes as $n) {
            $nodeMap[(string) $n['id']] = $n;
        }
        $adj = $this->topologyEngine->buildAdjacency($nodes, $edges);
        $reachable = $source !== null && $this->topologyEngine->canReach($source, $targetNode, $nodeMap, $adj);

        if (! $reachable) {
            return ['output' => "PING {$target} ({$target}) 56(84) bytes of data.\nRequest timeout for icmp_seq 1\nRequest timeout for icmp_seq 2\n--- {$target} ping statistics ---\n3 packets transmitted, 0 received, 100% packet loss (Verify cable link, online status, and matching subnet/gateway).", 'exit_code' => 1];
        }

        $srcIp = (string) ($source['data']['config']['ip_address'] ?? '192.0.2.10');
        $fwCheck = $this->firewallEngine->evaluate($rules, $srcIp, $target, 'ICMP', 'any');

        if (! $fwCheck['allowed']) {
            return ['output' => "PING {$target} ({$target}) 56(84) bytes of data.\nPacket filtered by Perimeter Firewall ({$fwCheck['reason']}).\n--- {$target} ping statistics ---\n3 packets transmitted, 0 received, 100% packet loss.", 'exit_code' => 1];
        }

        return [
            'output' => implode("\n", [
                "PING {$target} ({$target}) 56(84) bytes of data.",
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
     * @return array{output: string, exit_code: int}
     */
    private function handleNmap(array $args, LabSession $session, array $nodes, array $edges, array $rules): array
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

        $source = $this->topologyEngine->findPrimaryWorkstation($nodes);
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
     * @param  array<int, string>  $args
     * @param  array<string, mixed>  $simData
     * @return array{output: string, exit_code: int}
     */
    private function handleDns(array $args, array $simData): array
    {
        $domain = strtolower(trim((string) ($args[0] ?? '')));
        if ($domain === '') {
            return ['output' => 'Usage: dig <fictional-domain.example> | nslookup <fictional-domain.example>', 'exit_code' => 1];
        }

        if (! $this->topologyEngine->isSafeSimulationDomain($domain)) {
            return ['output' => "[ETHICAL GUARDRAIL] Real external domain '{$domain}' blocked. Query only fictional .example, .test, .invalid, or .local domains.", 'exit_code' => 1];
        }

        $records = $simData['dns_records'][$domain] ?? null;
        if ($records === null) {
            return ['output' => ";; Simulated DNS Resolver (192.0.2.53)\n;; status: NXDOMAIN for {$domain}", 'exit_code' => 0];
        }

        $lines = [";; Simulated DNS Query Result for {$domain} via 192.0.2.53", ';; ANSWER SECTION:'];
        foreach ($records as $type => $val) {
            $lines[] = sprintf('%-32s 300 IN %-5s %s', $domain.'.', $type, $val);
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
    private function handleProbe(string $binary, array $args, array $nodes, array $edges, array $rules): array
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

            $source = $this->topologyEngine->findPrimaryWorkstation($nodes);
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
     * @param  array<string, mixed>  $simData
     * @return array{output: string, exit_code: int}
     */
    private function handleTcpdump(array $simData): array
    {
        $packets = $simData['packets'] ?? [];
        if ($packets === []) {
            return ['output' => "tcpdump: listening on eth0 (simulated)\n00:00:00.001 IP 192.0.2.10 > 192.0.2.1: ICMP echo request", 'exit_code' => 0];
        }

        $lines = ['tcpdump: synthetic laboratory capture (use Wireshark tab for full packet decoding)'];
        foreach ($packets as $p) {
            $lines[] = "{$p['time']} {$p['proto']} {$p['src']} > {$p['dst']}: {$p['info']}";
        }

        return ['output' => implode("\n", $lines), 'exit_code' => 0];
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
