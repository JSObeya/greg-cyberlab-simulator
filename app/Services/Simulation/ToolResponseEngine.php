<?php

namespace App\Services\Simulation;

use App\Models\CommandHistory;
use App\Models\LabSession;
use App\Services\Simulation\Handlers\AccessControlLabHandler;
use App\Services\Simulation\Handlers\CloudContainerAiGrcLabHandler;
use App\Services\Simulation\Handlers\ForensicsLabHandler;
use App\Services\Simulation\Handlers\NetworkIntelLabHandler;
use App\Services\Simulation\Handlers\OsDirectoryPkiLabHandler;
use App\Services\Simulation\Handlers\WebDefenseLabHandler;

class ToolResponseEngine
{
    public function __construct(
        public TopologyEngine $topologyEngine,
        public FirewallEngine $firewallEngine,
        public CommandInterpreter $commandInterpreter,
        public WebDefenseLabHandler $webDefenseHandler,
        public AccessControlLabHandler $accessControlHandler,
        public OsDirectoryPkiLabHandler $osDirectoryPkiHandler,
        public NetworkIntelLabHandler $networkIntelHandler,
        public ForensicsLabHandler $forensicsHandler,
        public CloudContainerAiGrcLabHandler $cloudContainerAiGrcHandler
    ) {}

    /**
     * Run a simulated bottom-dock utility and log its execution cleanly into session history.
     *
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    public function runTool(LabSession $session, string $toolName, array $params): array
    {
        $scenario = $session->labVersion->scenario;
        $simData = $scenario?->simulated_data_json ?? [];
        $state = $session->latestState()->first();

        $result = match ($toolName) {
            'nmap' => $this->runNmapTool($session, $params),
            'dns_lookup' => $this->runDnsTool($params, $simData, $state),
            'dns_config' => $this->runDnsConfigAction($params, $simData, $state),
            'dns_packet_viewer' => $this->runDnsPacketViewer($params, $simData, $state),
            'whois_lookup' => $this->runWhoisTool($params, $simData),
            'email_header_analyzer' => $this->runEmailHeaderAnalyzer($params, $simData),
            'url_inspector' => $this->runUrlInspector($params),
            'password_analyzer' => $this->runPasswordAnalyzer($params),
            'hash_generator' => $this->runHashGenerator($params),
            'auth_simulator' => $this->runAuthSimulator($session, $params, $state),
            'siem_dashboard' => $this->runSiemAction($session, $params, $state, $simData),
            'arp_table_viewer' => $this->runArpTableViewer($params, $simData, $state),
            'arp_switch_control' => $this->runArpSwitchControl($params, $simData, $state),
            'dhcp_simulator' => $this->runDhcpSimulator($params, $simData, $state),
            'dhcp_snooping_control' => $this->runDhcpSnoopingControl($params, $simData, $state),
            'tcpip_flow_analyzer' => $this->runTcpipFlowAnalyzer($params, $simData, $state),
            'webapp_security_inspector' => $this->runWebAppSecurityInspector($params, $simData, $state),
            'webapp_control_apply' => $this->runWebAppControlApply($params, $simData, $state),
            'sqli_code_lab' => $this->webDefenseHandler->handleSqliLab($params, $simData, $state),
            'xss_defense_lab' => $this->webDefenseHandler->handleXssLab($params, $simData, $state),
            'session_cookie_lab' => $this->webDefenseHandler->handleSessionCookieLab($params, $simData, $state),
            'api_security_lab' => $this->accessControlHandler->handleApiSecurityLab($params, $simData, $state),
            'rbac_matrix_lab' => $this->accessControlHandler->handleRbacLab($params, $simData, $state),
            'linux_perms_lab' => $this->osDirectoryPkiHandler->handleLinuxPermsLab($params, $simData, $state),
            'windows_gpo_lab' => $this->osDirectoryPkiHandler->handleWindowsGpoLab($params, $simData, $state),
            'ad_sec_lab' => $this->osDirectoryPkiHandler->handleAdSecurityLab($params, $simData, $state),
            'pki_cert_lab' => $this->osDirectoryPkiHandler->handlePkiCertLab($params, $simData, $state),
            'vpn_remote_lab' => $this->networkIntelHandler->handleVpnRemoteAccessLab($params, $simData, $state),
            'email_auth_lab' => $this->networkIntelHandler->handleEmailAuthLab($params, $simData, $state),
            'threat_intel_lab' => $this->networkIntelHandler->handleThreatIntelLab($params, $simData, $state),
            'mitre_attack_lab' => $this->networkIntelHandler->handleMitreAttackLab($params, $simData, $state),
            'memory_forensics_lab' => $this->forensicsHandler->handleMemoryForensicsLab($params, $simData, $state),
            'metadata_forensics_lab' => $this->forensicsHandler->handleMetadataForensicsLab($params, $simData, $state),
            'stego_forensics_lab' => $this->forensicsHandler->handleStegoForensicsLab($params, $simData, $state),
            'cloud_sec_lab' => $this->cloudContainerAiGrcHandler->handleCloudSecurityLab($params, $simData, $state),
            'container_sec_lab' => $this->cloudContainerAiGrcHandler->handleContainerSecurityLab($params, $simData, $state),
            'ai_sec_lab' => $this->cloudContainerAiGrcHandler->handleAiSecurityLab($params, $simData, $state),
            'grc_audit_lab' => $this->cloudContainerAiGrcHandler->handleGrcAuditLab($params, $simData, $state),
            'wireshark' => $this->runWiresharkViewer($simData, $state),
            default => ['summary' => "Tool {$toolName} executed.", 'data' => $params],
        };

        CommandHistory::create([
            'lab_session_id' => $session->id,
            'tool_name' => $toolName,
            'command_text' => json_encode($params, JSON_UNESCAPED_SLASHES) ?: $toolName,
            'output_text' => is_string($result['summary'] ?? null) ? $result['summary'] : json_encode($result),
            'exit_code' => 0,
            'executed_at' => now(),
        ]);

        return $result;
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    private function runNmapTool(LabSession $session, array $params): array
    {
        $target = trim((string) ($params['target'] ?? '198.51.100.20'));
        $profile = trim((string) ($params['profile'] ?? '-sV'));
        $cmd = trim("nmap {$profile} {$target}");
        $res = $this->commandInterpreter->execute($session, $cmd);

        return [
            'command' => $cmd,
            'output' => $res['output'],
            'summary' => "Nmap scan against {$target} completed.",
        ];
    }

    /**
     * Local scenario DNS lookup supporting A, AAAA, CNAME, MX, TXT, NS and resolver selection.
     * NEVER performs live external DNS requests.
     *
     * @param  array<string, mixed>  $params
     * @param  array<string, mixed>  $simData
     * @return array<string, mixed>
     */
    private function runDnsTool(array $params, array $simData, mixed $state = null): array
    {
        $domain = strtolower(trim((string) ($params['domain'] ?? 'greg-corp.example')));
        $recordType = strtoupper(trim((string) ($params['record_type'] ?? 'ALL')));
        $requestedServer = trim((string) ($params['server'] ?? 'auto'));

        if (! $this->topologyEngine->isSafeSimulationDomain($domain)) {
            return [
                'blocked' => true,
                'summary' => "Ethical Guardrail: '{$domain}' is an external domain. Only fictional .example, .test, .invalid or .local domains are allowed.",
                'records' => [],
            ];
        }

        $flags = $state?->simulation_flags_json ?? [];
        $dnsConfig = $flags['dns_config'] ?? [];
        $activeServer = ($requestedServer !== '' && strtolower($requestedServer) !== 'auto')
            ? $requestedServer
            : (string) ($dnsConfig['client_resolver'] ?? ($simData['default_dns_server'] ?? '192.0.2.53'));
        $rogueIp = (string) ($simData['rogue_dns_ip'] ?? '198.51.100.253');

        if ($activeServer === $rogueIp && ! empty($dnsConfig['rogue_isolated'])) {
            return [
                'domain' => $domain,
                'record_type' => $recordType,
                'server' => $activeServer,
                'source_label' => 'Isolated Rogue Resolver',
                'records' => [],
                'summary' => "Query to unauthorized DNS server {$rogueIp} timed out (blocked/isolated).",
            ];
        }

        $sourceLabel = 'Authoritative Legitimate DNS';
        $cacheHit = false;
        if ($activeServer === $rogueIp && ! empty($simData['rogue_dns_records'])) {
            $records = $simData['rogue_dns_records'][$domain] ?? [];
            $sourceLabel = 'UNAUTHORIZED ROGUE DNS SERVER';
        } else {
            $zoneRecords = $dnsConfig['zone_records'] ?? ($simData['dns_records'] ?? []);
            $records = $zoneRecords[$domain] ?? [];
            if (strtolower($requestedServer) === 'auto' && empty($dnsConfig['cache_flushed']) && ! empty($dnsConfig['cache_entries'])) {
                foreach ($dnsConfig['cache_entries'] as $entry) {
                    if (strtolower((string) ($entry['domain'] ?? '')) === $domain) {
                        $records[strtoupper((string) ($entry['type'] ?? 'A'))] = (string) ($entry['value'] ?? '');
                        $sourceLabel = 'LOCAL DNS CACHE (POISONED)';
                        $cacheHit = true;
                    }
                }
            }
        }

        if ($records === [] && empty($simData['dns_records'])) {
            $records = [
                'A' => '198.51.100.20',
                'TXT' => 'v=spf1 ip4:198.51.100.25 -all',
            ];
        }

        if ($recordType !== 'ALL' && $recordType !== 'ANY') {
            $records = isset($records[$recordType]) ? [$recordType => $records[$recordType]] : [];
        }

        return [
            'domain' => $domain,
            'record_type' => $recordType,
            'server' => $activeServer,
            'source_label' => $sourceLabel,
            'cache_hit' => $cacheHit,
            'records' => $records,
            'summary' => "Local DNS ({$activeServer} — {$sourceLabel}) returned ".count($records)." {$recordType} record(s) for {$domain}.",
        ];
    }

    /**
     * Persist simulated DNS configuration changes (client resolver, cache flush, zone record edits, rogue isolation).
     *
     * @param  array<string, mixed>  $params
     * @param  array<string, mixed>  $simData
     * @return array<string, mixed>
     */
    private function runDnsConfigAction(array $params, array $simData, mixed $state): array
    {
        $flags = $state?->simulation_flags_json ?? [];
        $dnsConfig = $flags['dns_config'] ?? ($simData['initial_simulation_flags']['dns_config'] ?? [
            'client_resolver' => '192.0.2.53',
            'cache_flushed' => false,
            'cache_entries' => [],
            'rogue_isolated' => false,
            'zone_records' => $simData['dns_records'] ?? [],
        ]);

        $action = (string) ($params['action'] ?? 'inspect');
        $summary = 'Inspected simulated DNS configuration.';

        if ($action === 'set_resolver') {
            $ip = trim((string) ($params['client_resolver'] ?? ''));
            if (! $this->topologyEngine->isSafeSimulationIp($ip)) {
                return ['error' => true, 'summary' => "Invalid or external resolver IP '{$ip}' blocked.", 'dns_config' => $dnsConfig];
            }
            $dnsConfig['client_resolver'] = $ip;
            $summary = "Updated client primary DNS resolver to {$ip}.";
        } elseif ($action === 'flush_cache') {
            $dnsConfig['cache_entries'] = [];
            $dnsConfig['cache_flushed'] = true;
            $summary = 'Flushed local DNS resolver cache; poisoned/stale entries cleared.';
        } elseif ($action === 'update_record') {
            $domain = strtolower(trim((string) ($params['domain'] ?? '')));
            $type = strtoupper(trim((string) ($params['record_type'] ?? 'A')));
            $value = trim((string) ($params['value'] ?? ''));
            if (! $this->topologyEngine->isSafeSimulationDomain($domain)) {
                return ['error' => true, 'summary' => "Domain '{$domain}' is outside authorized fictional domains.", 'dns_config' => $dnsConfig];
            }
            if (! in_array($type, ['A', 'AAAA', 'CNAME', 'MX', 'TXT', 'NS'], true) || $value === '') {
                return ['error' => true, 'summary' => 'Valid record type (A/AAAA/CNAME/MX/TXT/NS) and non-empty value are required.', 'dns_config' => $dnsConfig];
            }
            $dnsConfig['zone_records'][$domain][$type] = $value;
            $summary = "Updated authoritative DNS zone record: {$domain} {$type} -> {$value}.";
        } elseif ($action === 'toggle_rogue_isolation') {
            $dnsConfig['rogue_isolated'] = (bool) ($params['rogue_isolated'] ?? true);
            $summary = $dnsConfig['rogue_isolated']
                ? 'Isolated unauthorized simulated DNS server (UDP/TCP 53 blocked).'
                : 'Re-enabled unauthorized simulated DNS server connectivity.';
        }

        if ($state !== null) {
            $flags['dns_config'] = $dnsConfig;
            $state->update(['simulation_flags_json' => $flags]);
        }

        return [
            'dns_config' => $dnsConfig,
            'summary' => $summary,
        ];
    }

    /**
     * Return synthetic DNS UDP/53 packet telemetry reflecting current remediation state.
     *
     * @param  array<string, mixed>  $params
     * @param  array<string, mixed>  $simData
     * @return array<string, mixed>
     */
    private function runDnsPacketViewer(array $params, array $simData, mixed $state): array
    {
        $flags = $state?->simulation_flags_json ?? [];
        $dnsConfig = $flags['dns_config'] ?? [];
        $packets = $simData['dns_packets'] ?? [];

        $remediated = ($dnsConfig['client_resolver'] ?? '') === '192.0.2.53'
            && ! empty($dnsConfig['cache_flushed']);

        if ($remediated && ! empty($simData['dns_packets_verified'])) {
            $packets = array_merge($packets, $simData['dns_packets_verified']);
        }

        return [
            'packets' => $packets,
            'remediated' => $remediated,
            'summary' => 'Inspected '.count($packets).' synthetic DNS UDP/53 packets'.($remediated ? ' (includes post-remediation verified responses).' : ' (active DNS anomalies detected).'),
        ];
    }

    /**
     * @param  array<string, mixed>  $params
     * @param  array<string, mixed>  $simData
     * @return array<string, mixed>
     */
    private function runWhoisTool(array $params, array $simData): array
    {
        $domain = strtolower(trim((string) ($params['domain'] ?? 'greg-corp.example')));
        if (! $this->topologyEngine->isSafeSimulationDomain($domain)) {
            return [
                'blocked' => true,
                'summary' => "Ethical Guardrail: External WHOIS query for '{$domain}' blocked.",
                'record' => null,
            ];
        }

        $record = $simData['whois_records'][$domain] ?? [
            'domain' => $domain,
            'registrar' => 'Simulated RFC-2606 Registry',
            'registrant_org' => 'Greg & Co. Fictional Lab Entity',
            'created' => '2024-01-10',
            'expires' => '2028-01-10',
            'status' => 'Simulated Lab Domain',
        ];

        return [
            'domain' => $domain,
            'record' => $record,
            'summary' => "WHOIS record retrieved for {$domain}.",
        ];
    }

    /**
     * @param  array<string, mixed>  $params
     * @param  array<string, mixed>  $simData
     * @return array<string, mixed>
     */
    private function runEmailHeaderAnalyzer(array $params, array $simData): array
    {
        $raw = trim((string) ($params['headers'] ?? ($simData['sample_email_headers'] ?? '')));
        $findings = [];
        $risk = 'LOW';

        if (stripos($raw, 'spf=fail') !== false) {
            $findings[] = ['severity' => 'HIGH', 'title' => 'SPF Verification Failed', 'detail' => 'Originating IP is not authorized in sender domain SPF record.'];
            $risk = 'CRITICAL';
        }
        if (stripos($raw, 'dkim=fail') !== false) {
            $findings[] = ['severity' => 'HIGH', 'title' => 'DKIM Signature Missing/Failed', 'detail' => 'Cryptographic message authenticity could not be verified.'];
            $risk = 'CRITICAL';
        }
        if (stripos($raw, 'dmarc=fail') !== false) {
            $findings[] = ['severity' => 'HIGH', 'title' => 'DMARC Alignment Failed', 'detail' => 'Domain policy alignment failed; p=none allowed delivery instead of quarantine/reject.'];
            $risk = 'CRITICAL';
        }

        preg_match('/From:.*@([a-zA-Z0-9.\-]+)/i', $raw, $fromMatch);
        preg_match('/Return-Path:.*@([a-zA-Z0-9.\-]+)/i', $raw, $rpMatch);
        if (! empty($fromMatch[1]) && ! empty($rpMatch[1]) && strtolower($fromMatch[1]) !== strtolower($rpMatch[1])) {
            $findings[] = [
                'severity' => 'CRITICAL',
                'title' => 'From / Return-Path Spoofing Mismatch',
                'detail' => "Display From domain ({$fromMatch[1]}) does not match Return-Path ({$rpMatch[1]}).",
            ];
            $risk = 'CRITICAL';
        }

        return [
            'risk_level' => $risk,
            'findings' => $findings,
            'summary' => "Email Header Analysis complete — Risk Level: {$risk} (".count($findings).' anomalies found).',
        ];
    }

    /**
     * Static offline URL analyzer — NEVER performs any outbound HTTP requests.
     *
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    private function runUrlInspector(array $params): array
    {
        $url = trim((string) ($params['url'] ?? ''));
        $parsed = parse_url($url);
        $scheme = strtolower((string) ($parsed['scheme'] ?? ''));
        $host = strtolower((string) ($parsed['host'] ?? ''));
        $path = (string) ($parsed['path'] ?? '/');
        $flags = [];
        $score = 0;

        if ($scheme === 'http') {
            $flags[] = 'Unencrypted HTTP scheme (missing TLS/HTTPS encryption).';
            $score += 30;
        }
        if (preg_match('/0|1|verify|secure-login|update-bank/i', $host)) {
            $flags[] = "Possible typosquatting / lookalike impersonation detected in host '{$host}'.";
            $score += 45;
        }
        if (preg_match('/login|verify|payroll|account|password/i', $path)) {
            $flags[] = "Credential-harvesting lure path detected ('{$path}').";
            $score += 25;
        }

        $verdict = $score >= 60 ? 'MALICIOUS / PHISHING' : ($score >= 30 ? 'SUSPICIOUS' : 'LOW RISK');
        $defanged = str_replace(['http://', 'https://', '.'], ['hxxp://', 'hxxps://', '[.]'], $url);

        return [
            'url' => $url,
            'defanged' => $defanged,
            'scheme' => $scheme ?: 'unknown',
            'host' => $host ?: 'unknown',
            'path' => $path,
            'risk_score' => min(100, $score),
            'verdict' => $verdict,
            'flags' => $flags,
            'summary' => "Static URL inspection verdict: {$verdict} (Score {$score}/100) — {$defanged}",
        ];
    }

    /**
     * Evaluate synthetic test passwords locally without storing raw secrets.
     *
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    private function runPasswordAnalyzer(array $params): array
    {
        $sample = (string) ($params['sample'] ?? '');
        $len = strlen($sample);
        $pool = 0;
        if (preg_match('/[a-z]/', $sample)) {
            $pool += 26;
        }
        if (preg_match('/[A-Z]/', $sample)) {
            $pool += 26;
        }
        if (preg_match('/[0-9]/', $sample)) {
            $pool += 10;
        }
        if (preg_match('/[^a-zA-Z0-9]/', $sample)) {
            $pool += 32;
        }

        $entropy = $pool > 0 ? round($len * log($pool, 2), 1) : 0.0;
        $commonWeak = preg_match('/^(admin|password|123456|qwerty|letmein)/i', $sample) === 1;
        $rating = ($commonWeak || $entropy < 45) ? 'WEAK' : ($entropy < 70 ? 'MODERATE' : 'STRONG');

        return [
            'length' => $len,
            'entropy_bits' => $entropy,
            'rating' => $rating,
            'common_pattern_detected' => $commonWeak,
            'summary' => "Synthetic password audit: Length={$len}, Entropy={$entropy} bits, Rating={$rating}.",
        ];
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    private function runHashGenerator(array $params): array
    {
        $text = (string) ($params['text'] ?? '');
        $expected = trim((string) ($params['expected_hash'] ?? ''));

        $hashes = [
            'md5' => hash('md5', $text),
            'sha1' => hash('sha1', $text),
            'sha256' => hash('sha256', $text),
            'sha512' => hash('sha512', $text),
        ];

        $matches = $expected !== '' ? in_array(strtolower($expected), array_values($hashes), true) : null;

        return [
            'hashes' => $hashes,
            'integrity_match' => $matches,
            'summary' => 'SHA-256 Digest: '.$hashes['sha256'].($matches === true ? ' [INTEGRITY VERIFIED]' : ''),
        ];
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    private function runAuthSimulator(LabSession $session, array $params, mixed $state): array
    {
        $mfaEnabled = (bool) ($params['mfa_enabled'] ?? false);
        $lockoutEnabled = (bool) ($params['lockout_enabled'] ?? false);
        $maxAttempts = max(1, (int) ($params['max_attempts'] ?? 5));
        $attackAttempts = max(1, (int) ($params['simulated_attempts'] ?? 15));

        $blocked = $mfaEnabled && $lockoutEnabled && $maxAttempts <= 5;
        if ($state !== null && $blocked) {
            $flags = $state->simulation_flags_json ?? [];
            $flags['mfa_hardened'] = true;
            $state->update(['simulation_flags_json' => $flags]);
        }

        return [
            'mfa_enabled' => $mfaEnabled,
            'lockout_enabled' => $lockoutEnabled,
            'max_attempts' => $maxAttempts,
            'attack_blocked' => $blocked,
            'summary' => $blocked
                ? "HARDENED: Simulated credential-stuffing ({$attackAttempts} attempts) neutralized at attempt #{$maxAttempts} with Lockout + MFA."
                : 'VULNERABLE: Simulated credential-stuffing succeeded or remained unthrottled. Enable MFA and Lockout (<=5 attempts).',
        ];
    }

    /**
     * @param  array<string, mixed>  $params
     * @param  array<string, mixed>  $simData
     * @return array<string, mixed>
     */
    private function runSiemAction(LabSession $session, array $params, mixed $state, array $simData): array
    {
        $alertId = (string) ($params['alert_id'] ?? 'SIEM-2026-4401');
        $action = (string) ($params['action'] ?? 'acknowledge');

        if ($state !== null) {
            $flags = $state->simulation_flags_json ?? [];
            $triaged = $flags['triaged_alerts'] ?? [];
            $triaged[$alertId] = $action;
            $flags['triaged_alerts'] = $triaged;
            $state->update(['simulation_flags_json' => $flags]);
        }

        return [
            'alert_id' => $alertId,
            'action' => $action,
            'alerts' => $simData['siem_alerts'] ?? [],
            'summary' => "SIEM Alert {$alertId} updated to status '{$action}'.",
        ];
    }

    /**
     * Return synthetic Wireshark packets including post-remediation switch DAI/Port-Security events.
     *
     * @param  array<string, mixed>  $simData
     * @return array<string, mixed>
     */
    private function runWiresharkViewer(array $simData, mixed $state): array
    {
        $flags = $state?->simulation_flags_json ?? [];
        $arpCfg = $flags['arp_security'] ?? [];
        $dhcpCfg = $flags['dhcp_security'] ?? [];
        $packets = $simData['packets'] ?? [];

        $arpRemediated = ! empty($arpCfg['dai_enabled'])
            && ! empty($arpCfg['port_security_enabled'])
            && ! empty($arpCfg['rogue_port_shutdown']);

        $dhcpRemediated = ! empty($dhcpCfg['snooping_enabled'])
            && ! empty($dhcpCfg['trusted_port_configured'])
            && ! empty($dhcpCfg['untrusted_ports_blocked']);

        $tcpipCfg = $flags['tcpip_services'] ?? [];
        $tcpipRules = $state?->firewall_rules_json ?? [];
        $tcpipRemediated = ! empty($tcpipCfg['https_443_running'])
            && $this->firewallEngine->evaluate($tcpipRules, '192.0.2.10', '198.51.100.20', 'TCP', '443')['allowed'];

        $remediated = $arpRemediated || $dhcpRemediated || $tcpipRemediated;

        if ($remediated && ! empty($simData['packets_remediated'])) {
            $packets = array_merge($packets, $simData['packets_remediated']);
        }

        return [
            'summary' => 'Packet capture inspected ('.count($packets).' synthetic frames'.($remediated ? ', includes switch security enforcement events' : '').').',
            'packets' => $packets,
            'remediated' => $remediated,
        ];
    }

    /**
     * Return current synthetic ARP Table & switch security state.
     *
     * @param  array<string, mixed>  $params
     * @param  array<string, mixed>  $simData
     * @return array<string, mixed>
     */
    private function runArpTableViewer(array $params, array $simData, mixed $state): array
    {
        $flags = $state?->simulation_flags_json ?? [];
        $arpCfg = $flags['arp_security'] ?? ($simData['initial_simulation_flags']['arp_security'] ?? [
            'dai_enabled' => false,
            'port_security_enabled' => false,
            'dhcp_snooping_enabled' => false,
            'rogue_port_shutdown' => false,
            'arp_cache_cleared' => false,
            'entries' => $simData['arp_entries_initial'] ?? [],
        ]);

        $remediated = ! empty($arpCfg['dai_enabled'])
            && ! empty($arpCfg['port_security_enabled'])
            && ! empty($arpCfg['rogue_port_shutdown']);

        $entries = ($remediated && ! empty($simData['arp_entries_remediated']))
            ? $simData['arp_entries_remediated']
            : ($arpCfg['entries'] ?? ($simData['arp_entries_initial'] ?? []));

        $anomalies = count(array_filter($entries, fn (array $e): bool => ! empty($e['anomaly'])));

        return [
            'arp_security' => $arpCfg,
            'entries' => $entries,
            'remediated' => $remediated,
            'summary' => 'ARP Table Viewer inspected ('.count($entries).' entries, '.$anomalies.' anomaly/anomalies).',
        ];
    }

    /**
     * Toggle virtual managed-switch security controls (DAI, Port Security, DHCP Snooping, Port Shutdown + Cache Flush).
     * Strictly simulated — NEVER interacts with physical network interfaces.
     *
     * @param  array<string, mixed>  $params
     * @param  array<string, mixed>  $simData
     * @return array<string, mixed>
     */
    private function runArpSwitchControl(array $params, array $simData, mixed $state): array
    {
        $flags = $state?->simulation_flags_json ?? [];
        $arpCfg = $flags['arp_security'] ?? ($simData['initial_simulation_flags']['arp_security'] ?? [
            'dai_enabled' => false,
            'port_security_enabled' => false,
            'dhcp_snooping_enabled' => false,
            'rogue_port_shutdown' => false,
            'arp_cache_cleared' => false,
            'entries' => $simData['arp_entries_initial'] ?? [],
        ]);

        $control = (string) ($params['control'] ?? '');
        $enabled = (bool) ($params['enabled'] ?? true);
        $summary = 'Updated virtual managed switch security controls.';

        if ($control === 'dai') {
            $arpCfg['dai_enabled'] = $enabled;
            $summary = $enabled
                ? 'Enabled Dynamic ARP Inspection (DAI) on untrusted access ports; invalid ARP replies will be dropped.'
                : 'Disabled Dynamic ARP Inspection (DAI).';
        } elseif ($control === 'port_security') {
            $arpCfg['port_security_enabled'] = $enabled;
            $summary = $enabled
                ? 'Enabled Switch Port Security (max MAC = 1, violation = shutdown) on employee access ports.'
                : 'Disabled Switch Port Security.';
        } elseif ($control === 'dhcp_snooping') {
            $arpCfg['dhcp_snooping_enabled'] = $enabled;
            $summary = $enabled
                ? 'Enabled DHCP Snooping binding database (trusted uplink port gi0/1 only).'
                : 'Disabled DHCP Snooping.';
        } elseif ($control === 'shutdown_rogue_port') {
            $arpCfg['rogue_port_shutdown'] = $enabled;
            $arpCfg['arp_cache_cleared'] = $enabled;
            $summary = $enabled
                ? 'Shut down unauthorized switch port fa0/4 (192.0.2.99 / 02:DE:AD:00:99:99) and flushed poisoned ARP cache.'
                : 'Re-enabled switch port fa0/4.';
        }

        $remediated = ! empty($arpCfg['dai_enabled'])
            && ! empty($arpCfg['port_security_enabled'])
            && ! empty($arpCfg['rogue_port_shutdown']);

        $arpCfg['entries'] = ($remediated && ! empty($simData['arp_entries_remediated']))
            ? $simData['arp_entries_remediated']
            : ($simData['arp_entries_initial'] ?? ($arpCfg['entries'] ?? []));

        if ($state !== null) {
            $flags['arp_security'] = $arpCfg;
            $state->update(['simulation_flags_json' => $flags]);
        }

        $packets = $simData['packets'] ?? [];
        if ($remediated && ! empty($simData['packets_remediated'])) {
            $packets = array_merge($packets, $simData['packets_remediated']);
        }

        return [
            'arp_security' => $arpCfg,
            'entries' => $arpCfg['entries'],
            'packets' => $packets,
            'remediated' => $remediated,
            'summary' => $summary,
        ];
    }

    /**
     * Run a strictly synthetic DORA (Discover, Offer, Request, Acknowledge) transaction
     * and return lease offers & client lease state. Zero packets touch any real network.
     *
     * @param  array<string, mixed>  $params
     * @param  array<string, mixed>  $simData
     * @return array<string, mixed>
     */
    private function runDhcpSimulator(array $params, array $simData, mixed $state): array
    {
        $flags = $state?->simulation_flags_json ?? [];
        $dhcpCfg = $flags['dhcp_security'] ?? ($simData['initial_simulation_flags']['dhcp_security'] ?? [
            'snooping_enabled' => false,
            'trusted_port_configured' => false,
            'untrusted_ports_blocked' => false,
            'leases_renewed_clean' => false,
            'offers' => $simData['dhcp_offers_initial'] ?? [],
            'leases' => $simData['dhcp_leases_initial'] ?? [],
        ]);

        $client = (string) ($params['client'] ?? 'Client PC-01');
        $remediated = ! empty($dhcpCfg['snooping_enabled'])
            && ! empty($dhcpCfg['trusted_port_configured'])
            && ! empty($dhcpCfg['untrusted_ports_blocked']);

        $doraSteps = $remediated
            ? [
                ['stage' => 'DISCOVER', 'from' => $client, 'to' => 'Broadcast (255.255.255.255:67)', 'detail' => "{$client} broadcasts synthetic DHCPDISCOVER on VLAN 10.", 'status' => 'ok'],
                ['stage' => 'OFFER', 'from' => '192.0.2.5 (Trusted gi0/2)', 'to' => $client, 'detail' => 'Authorized DHCP Server offers 192.0.2.101 (GW 192.0.2.1, DNS 192.0.2.53). Rogue offer from 192.0.2.250 DROPPED by DHCP Snooping on untrusted fa0/4!', 'status' => 'ok'],
                ['stage' => 'REQUEST', 'from' => $client, 'to' => '192.0.2.5', 'detail' => "{$client} sends DHCPREQUEST accepting authorized lease 192.0.2.101.", 'status' => 'ok'],
                ['stage' => 'ACKNOWLEDGE', 'from' => '192.0.2.5', 'to' => $client, 'detail' => "DHCPACK confirmed! {$client} bound to 192.0.2.101 | Gateway 192.0.2.1 | DNS 192.0.2.53 (Lease 3600s).", 'status' => 'ok'],
            ]
            : [
                ['stage' => 'DISCOVER', 'from' => $client, 'to' => 'Broadcast (255.255.255.255:67)', 'detail' => "{$client} broadcasts synthetic DHCPDISCOVER on VLAN 10.", 'status' => 'ok'],
                ['stage' => 'OFFER', 'from' => '192.0.2.250 (ROGUE fa0/4) & 192.0.2.5', 'to' => $client, 'detail' => 'RACE CONDITION: Unauthorized DHCP 192.0.2.250 responds first offering 192.0.2.211 with ROGUE GW 192.0.2.250 & ROGUE DNS 198.51.100.253!', 'status' => 'alert'],
                ['stage' => 'REQUEST', 'from' => $client, 'to' => '192.0.2.250 (UNAUTHORIZED)', 'detail' => "{$client} unknowingly requests rogue lease 192.0.2.211 because DHCP Snooping is disabled.", 'status' => 'alert'],
                ['stage' => 'ACKNOWLEDGE', 'from' => '192.0.2.250 (UNAUTHORIZED)', 'to' => $client, 'detail' => "COMPROMISED LEASE: {$client} assigned 192.0.2.211 | ROGUE GW 192.0.2.250 | ROGUE DNS 198.51.100.253.", 'status' => 'alert'],
            ];

        if ($remediated) {
            $dhcpCfg['leases_renewed_clean'] = true;
            $dhcpCfg['offers'] = $simData['dhcp_offers_remediated'] ?? $dhcpCfg['offers'];
            $dhcpCfg['leases'] = $simData['dhcp_leases_remediated'] ?? $dhcpCfg['leases'];
            if ($state !== null) {
                $flags['dhcp_security'] = $dhcpCfg;
                $state->update(['simulation_flags_json' => $flags]);
            }
        }

        $packets = $simData['packets'] ?? [];
        if ($remediated && ! empty($simData['packets_remediated'])) {
            $packets = array_merge($packets, $simData['packets_remediated']);
        }

        return [
            'client' => $client,
            'remediated' => $remediated,
            'dora_steps' => $doraSteps,
            'dhcp_security' => $dhcpCfg,
            'packets' => $packets,
            'summary' => $remediated
                ? "Synthetic DORA completed cleanly for {$client}: Rogue offer dropped by DHCP Snooping; authorized lease (GW 192.0.2.1, DNS 192.0.2.53) bound."
                : "Synthetic DORA anomaly for {$client}: Unauthorized DHCP server 192.0.2.250 hijacked lease with incorrect GW 192.0.2.250 & DNS 198.51.100.253.",
        ];
    }

    /**
     * Toggle simulated switch DHCP Snooping controls (VLAN 10 snooping, trusted port gi0/2, untrusted port blocking).
     *
     * @param  array<string, mixed>  $params
     * @param  array<string, mixed>  $simData
     * @return array<string, mixed>
     */
    private function runDhcpSnoopingControl(array $params, array $simData, mixed $state): array
    {
        $flags = $state?->simulation_flags_json ?? [];
        $dhcpCfg = $flags['dhcp_security'] ?? ($simData['initial_simulation_flags']['dhcp_security'] ?? [
            'snooping_enabled' => false,
            'trusted_port_configured' => false,
            'untrusted_ports_blocked' => false,
            'leases_renewed_clean' => false,
            'offers' => $simData['dhcp_offers_initial'] ?? [],
            'leases' => $simData['dhcp_leases_initial'] ?? [],
        ]);

        $control = (string) ($params['control'] ?? '');
        $enabled = (bool) ($params['enabled'] ?? true);
        $summary = 'Updated simulated switch DHCP Snooping policy.';

        if ($control === 'snooping') {
            $dhcpCfg['snooping_enabled'] = $enabled;
            $summary = $enabled ? 'Enabled DHCP Snooping globally on VLAN 10 (sw-dhcp-28).' : 'Disabled DHCP Snooping on VLAN 10.';
        } elseif ($control === 'trusted_port') {
            $dhcpCfg['trusted_port_configured'] = $enabled;
            $summary = $enabled ? 'Configured port gi0/2 (Authorized DHCP Server 192.0.2.5) as DHCP Snooping TRUSTED.' : 'Removed TRUSTED flag on gi0/2.';
        } elseif ($control === 'block_untrusted') {
            $dhcpCfg['untrusted_ports_blocked'] = $enabled;
            $summary = $enabled ? 'Enforced untrusted port drop policy & rate-limit (15 pps) blocking rogue DHCPOFFER/ACK on fa0/4.' : 'Removed untrusted port drop policy.';
        } elseif ($control === 'renew_leases') {
            $remediatedNow = ! empty($dhcpCfg['snooping_enabled'])
                && ! empty($dhcpCfg['trusted_port_configured'])
                && ! empty($dhcpCfg['untrusted_ports_blocked']);
            if ($remediatedNow) {
                $dhcpCfg['leases_renewed_clean'] = true;
                $dhcpCfg['offers'] = $simData['dhcp_offers_remediated'] ?? $dhcpCfg['offers'];
                $dhcpCfg['leases'] = $simData['dhcp_leases_remediated'] ?? $dhcpCfg['leases'];
                $summary = 'Renewed client DHCP leases cleanly via Authorized DHCP Server 192.0.2.5 (GW 192.0.2.1, DNS 192.0.2.53).';
            } else {
                $summary = 'Lease renewal still hijacked by rogue 192.0.2.250 — enable DHCP Snooping, Trusted Port gi0/2, and Untrusted Port Drop first!';
            }
        }

        $remediated = ! empty($dhcpCfg['snooping_enabled'])
            && ! empty($dhcpCfg['trusted_port_configured'])
            && ! empty($dhcpCfg['untrusted_ports_blocked']);

        if (! $remediated) {
            $dhcpCfg['leases_renewed_clean'] = false;
            $dhcpCfg['offers'] = $simData['dhcp_offers_initial'] ?? $dhcpCfg['offers'];
            $dhcpCfg['leases'] = $simData['dhcp_leases_initial'] ?? $dhcpCfg['leases'];
        }

        if ($state !== null) {
            $flags['dhcp_security'] = $dhcpCfg;
            $state->update(['simulation_flags_json' => $flags]);
        }

        $packets = $simData['packets'] ?? [];
        if ($remediated && ! empty($simData['packets_remediated'])) {
            $packets = array_merge($packets, $simData['packets_remediated']);
        }

        return [
            'dhcp_security' => $dhcpCfg,
            'remediated' => $remediated,
            'packets' => $packets,
            'summary' => $summary,
        ];
    }

    /**
     * Evaluate live TCP/IP packet flow (establishment, termination, retransmissions, failures)
     * and allow starting/stopping simulated server daemons (e.g. HTTPS/443).
     *
     * @param  array<string, mixed>  $params
     * @param  array<string, mixed>  $simData
     * @return array<string, mixed>
     */
    private function runTcpipFlowAnalyzer(array $params, array $simData, mixed $state): array
    {
        $flags = $state?->simulation_flags_json ?? [];
        $svcFlags = $flags['tcpip_services'] ?? ($simData['initial_simulation_flags']['tcpip_services'] ?? [
            'https_443_running' => false,
        ]);

        $action = (string) ($params['action'] ?? 'probe');
        if ($action === 'toggle_https') {
            $svcFlags['https_443_running'] = (bool) ($params['enabled'] ?? true);
            if ($state !== null) {
                $flags['tcpip_services'] = $svcFlags;
                $state->update(['simulation_flags_json' => $flags]);
            }
        }

        $nodes = $state?->nodes_json ?? [];
        $rules = $state?->firewall_rules_json ?? [];

        // Check Operations Workstation subnet mask & gateway configuration
        $wsFixed = true;
        foreach ($nodes as $n) {
            if (($n['id'] ?? '') === 'ws-ops-29') {
                $c = $n['data']['config'] ?? [];
                $wsFixed = trim((string) ($c['subnet_mask'] ?? '')) === '255.255.255.0'
                    && trim((string) ($c['gateway'] ?? '')) === '192.0.2.1';
            }
        }

        $fwCheck = $this->firewallEngine->evaluate($rules, '192.0.2.10', '198.51.100.20', 'TCP', '443');
        $fwAllowed = (bool) $fwCheck['allowed'];
        $httpsRunning = ! empty($svcFlags['https_443_running']);

        if (! $fwAllowed) {
            $flowState = 'RETRANSMISSION_TIMEOUT';
            $flowSteps = [
                ['phase' => 'ESTABLISHMENT', 'label' => '1. TCP SYN', 'detail' => '192.0.2.10:51240 -> 198.51.100.20:443 [SYN] Seq=0', 'status' => 'warn'],
                ['phase' => 'RETRANSMISSION', 'label' => '2. TCP Retransmission', 'detail' => '[TCP Retransmission] 192.0.2.10 -> 198.51.100.20:443 [SYN] (dropped silently by Firewall fw-dmz-29!)', 'status' => 'alert'],
                ['phase' => 'FAILURE', 'label' => '3. Connection Timeout', 'detail' => 'ETIMEDOUT — Perimeter Firewall rule blocks TCP/443 to DMZ Web Server.', 'status' => 'alert'],
            ];
            $summary = 'TCP Probe FAILED (SYN Retransmissions & Timeout): Perimeter Firewall blocks TCP/443.';
        } elseif (! $httpsRunning) {
            $flowState = 'CONNECTION_REFUSED';
            $flowSteps = [
                ['phase' => 'ESTABLISHMENT', 'label' => '1. TCP SYN', 'detail' => '192.0.2.10:51244 -> 198.51.100.20:443 [SYN] Seq=0 (Passed Firewall)', 'status' => 'ok'],
                ['phase' => 'FAILURE', 'label' => '2. TCP RST, ACK', 'detail' => '198.51.100.20:443 -> 192.0.2.10:51244 [RST, ACK] (Port 443 CLOSED — nginx/https daemon stopped!)', 'status' => 'alert'],
                ['phase' => 'FAILURE', 'label' => '3. Connection Refused', 'detail' => 'ECONNREFUSED — Start the HTTPS/443 service on 198.51.100.20 and verify with `ss -tuln`.', 'status' => 'alert'],
            ];
            $summary = 'TCP Probe FAILED (RST/ACK Connection Refused): Firewall allows 443, but HTTPS daemon on 198.51.100.20 is stopped.';
        } else {
            $flowState = 'CONNECTED_AND_TERMINATED';
            $flowSteps = [
                ['phase' => 'ESTABLISHMENT', 'label' => '1. 3-Way Handshake', 'detail' => 'SYN -> SYN, ACK -> ACK established cleanly between 192.0.2.10 and 198.51.100.20:443.', 'status' => 'ok'],
                ['phase' => 'DATA', 'label' => '2. TLSv1.3 / HTTP 200', 'detail' => 'Encrypted application data exchanged with 0 retransmissions (RTT 1.4ms).', 'status' => 'ok'],
                ['phase' => 'TERMINATION', 'label' => '3. 4-Way Teardown', 'detail' => 'FIN, ACK -> ACK -> FIN, ACK -> ACK graceful TCP connection termination verified.', 'status' => 'ok'],
            ];
            $summary = $wsFixed
                ? 'ALL TCP/IP CHECKS RESTORED: Workstation IP/Mask/GW valid, Firewall TCP/443 open, HTTPS running, 3-Way Handshake & 4-Way FIN verified!'
                : 'DMZ TCP/443 Handshake RESTORED (3-way SYN/SYN-ACK/ACK + 4-way FIN verified), but ws-ops-29 subnet mask/gateway still needs correction on canvas!';
        }

        $packets = $simData['packets'] ?? [];
        if ($fwAllowed && $httpsRunning && ! empty($simData['packets_remediated'])) {
            $packets = array_merge($packets, $simData['packets_remediated']);
        }

        return [
            'flow_state' => $flowState,
            'ws_fixed' => $wsFixed,
            'fw_allowed' => $fwAllowed,
            'https_running' => $httpsRunning,
            'tcpip_services' => $svcFlags,
            'flow_steps' => $flowSteps,
            'packets' => $packets,
            'summary' => $summary,
        ];
    }

    /**
     * Strictly synthetic HTTP Request/Response Inspector & Before/After Security Posture Simulator.
     * NEVER connects to external web targets or exposes real vulnerable endpoints.
     *
     * @param  array<string, mixed>  $params
     * @param  array<string, mixed>  $simData
     * @return array<string, mixed>
     */
    private function runWebAppSecurityInspector(array $params, array $simData, mixed $state): array
    {
        $webCfg = $this->resolveWebAppSecurityConfig($simData, $state);
        $scenarioKey = (string) ($params['scenario'] ?? 'idor_record');

        $exchange = $this->buildSyntheticHttpExchange($scenarioKey, $webCfg);
        $posture = $this->evaluateWebAppPosture($webCfg);

        return [
            'scenario' => $scenarioKey,
            'request' => $exchange['request'],
            'response' => $exchange['response'],
            'owasp_ref' => $exchange['owasp_ref'],
            'verdict' => $exchange['verdict'],
            'webapp_security' => $webCfg,
            'posture' => $posture,
            'summary' => "Synthetic HTTP Inspector ({$scenarioKey}): {$exchange['response']['status']} — {$exchange['verdict']} (Posture {$posture['score_percent']}%).",
        ];
    }

    /**
     * Apply or toggle an OWASP defensive security control onto an affected application layer.
     *
     * @param  array<string, mixed>  $params
     * @param  array<string, mixed>  $simData
     * @return array<string, mixed>
     */
    private function runWebAppControlApply(array $params, array $simData, mixed $state): array
    {
        $flags = $state?->simulation_flags_json ?? [];
        $webCfg = $this->resolveWebAppSecurityConfig($simData, $state);

        $controlKey = (string) ($params['control_key'] ?? '');
        $layer = (string) ($params['layer'] ?? '');
        $enabled = (bool) ($params['enabled'] ?? true);

        $validControls = [
            'access_control_enforced' => ['layer' => 'application_server', 'label' => 'Server-Side RBAC & Ownership Check (OWASP A01)'],
            'secure_config_hardened' => ['layer' => 'web_server', 'label' => 'Hardened Security Headers, Cookies & APP_DEBUG=false (OWASP A05)'],
            'input_validation_enabled' => ['layer' => 'database_layer', 'label' => 'Strict Input Validation, Parameterized Queries & Output Encoding (OWASP A03)'],
            'dependencies_patched' => ['layer' => 'application_server', 'label' => 'Patched Outdated Dependencies & Locked SBOM (OWASP A06)'],
            'security_controls_enabled' => ['layer' => 'security_gateway', 'label' => 'WAF Rate Limiting & Centralized Audit Logging (OWASP A07/A09)'],
        ];

        if (! isset($validControls[$controlKey])) {
            return [
                'error' => true,
                'summary' => "Unknown web security control '{$controlKey}'.",
                'webapp_security' => $webCfg,
                'posture' => $this->evaluateWebAppPosture($webCfg),
            ];
        }

        $expectedLayer = $validControls[$controlKey]['layer'];
        if ($layer !== '' && $layer !== $expectedLayer) {
            return [
                'error' => true,
                'mismatch' => true,
                'summary' => "Control '{$validControls[$controlKey]['label']}' belongs on the '{$expectedLayer}' layer (not '{$layer}'). Drag it onto the matching application layer!",
                'webapp_security' => $webCfg,
                'posture' => $this->evaluateWebAppPosture($webCfg),
            ];
        }

        $webCfg[$controlKey] = $enabled;
        if ($state !== null) {
            $flags['webapp_security'] = $webCfg;
            $state->update(['simulation_flags_json' => $flags]);
        }

        $posture = $this->evaluateWebAppPosture($webCfg);

        return [
            'control_key' => $controlKey,
            'enabled' => $enabled,
            'webapp_security' => $webCfg,
            'posture' => $posture,
            'summary' => ($enabled ? 'Applied ' : 'Removed ').$validControls[$controlKey]['label']." — Security Posture: {$posture['score_percent']}% ({$posture['grade']}).",
        ];
    }

    /**
     * @param  array<string, mixed>  $simData
     * @return array<string, bool>
     */
    private function resolveWebAppSecurityConfig(array $simData, mixed $state): array
    {
        $flags = $state?->simulation_flags_json ?? [];
        $cfg = $flags['webapp_security'] ?? ($simData['initial_simulation_flags']['webapp_security'] ?? []);

        return [
            'access_control_enforced' => ! empty($cfg['access_control_enforced']),
            'secure_config_hardened' => ! empty($cfg['secure_config_hardened']),
            'input_validation_enabled' => ! empty($cfg['input_validation_enabled']),
            'dependencies_patched' => ! empty($cfg['dependencies_patched']),
            'security_controls_enabled' => ! empty($cfg['security_controls_enabled']),
        ];
    }

    /**
     * @param  array<string, bool>  $webCfg
     * @return array<string, mixed>
     */
    private function buildSyntheticHttpExchange(string $scenarioKey, array $webCfg): array
    {
        $baseSecHeaders = $webCfg['secure_config_hardened']
            ? [
                'Strict-Transport-Security' => 'max-age=31536000; includeSubDomains',
                'Content-Security-Policy' => "default-src 'self'; frame-ancestors 'none'",
                'X-Content-Type-Options' => 'nosniff',
                'Set-Cookie' => 'session=opaque; HttpOnly; Secure; SameSite=Lax',
            ]
            : [
                'Server' => 'Nginx/1.18 (Verbose Banner Exposed)',
                'X-Powered-By' => 'PHP/8.0-dev-debug',
                'Set-Cookie' => 'session=plain123 (Missing HttpOnly, Secure, SameSite)',
            ];

        return match ($scenarioKey) {
            'insecure_config' => [
                'owasp_ref' => 'OWASP A05: Security Misconfiguration',
                'request' => [
                    'method' => 'GET',
                    'url' => 'https://portal.greg-corp.example/admin/diagnostics',
                    'headers' => ['Host' => 'portal.greg-corp.example', 'Role' => 'trainee'],
                ],
                'response' => [
                    'status' => $webCfg['secure_config_hardened'] ? '404 Not Found (Safe Generic Error)' : '500 Internal Server Error (DEBUG STACK TRACE LEAKED)',
                    'headers' => $baseSecHeaders,
                    'body' => $webCfg['secure_config_hardened']
                        ? '{"error":"Resource unavailable","reference":"ERR-9012"}'
                        : 'APP_DEBUG=true | Stack Trace: /var/www/portal/config/database.php line 42 | DB_HOST=198.51.100.30 | Missing CSP/HSTS headers!',
                ],
                'verdict' => $webCfg['secure_config_hardened'] ? 'MITIGATED — Hardened headers, secure cookies & generic error page active' : 'VULNERABLE — Verbose debug leak & missing HTTP security headers',
            ],
            'input_validation' => [
                'owasp_ref' => 'OWASP A03: Injection / Inadequate Validation',
                'request' => [
                    'method' => 'GET',
                    'url' => "https://portal.greg-corp.example/api/directory?q=test' OR '1'='1",
                    'headers' => ['Host' => 'portal.greg-corp.example', 'Role' => 'employee'],
                ],
                'response' => [
                    'status' => $webCfg['input_validation_enabled'] ? '422 Unprocessable Content (Rejected Safely)' : '200 OK (UNSAFE QUERY CONCATENATION)',
                    'headers' => $baseSecHeaders,
                    'body' => $webCfg['input_validation_enabled']
                        ? '{"error":"Invalid search characters rejected by allow-list schema; query strictly parameterized."}'
                        : '{"warning":"Synthetic simulation: unparameterized query returned 482 internal rows instead of 1 filtered match!"}',
                ],
                'verdict' => $webCfg['input_validation_enabled'] ? 'MITIGATED — Strict allow-list validation & parameterized query enforced' : 'VULNERABLE — Unvalidated input alters backend database query logic',
            ],
            'outdated_deps' => [
                'owasp_ref' => 'OWASP A06: Vulnerable & Outdated Components',
                'request' => [
                    'method' => 'GET',
                    'url' => 'https://portal.greg-corp.example/internal/dependency-audit',
                    'headers' => ['Host' => 'portal.greg-corp.example', 'Role' => 'auditor'],
                ],
                'response' => [
                    'status' => '200 OK',
                    'headers' => $baseSecHeaders,
                    'body' => $webCfg['dependencies_patched']
                        ? '{"sbom_status":"COMPLIANT","packages":{"pdf-parser":"3.4.2 (Patched)","auth-helper":"2.1.0 (Patched)"},"known_cves":0}'
                        : '{"sbom_status":"CRITICAL_OUTDATED","packages":{"legacy-pdf-parser":"1.2.0 (SIM-CVE-2026-3004 CVSS 8.8)","old-auth-helper":"0.9.4 (EOL)"},"known_cves":2}',
                ],
                'verdict' => $webCfg['dependencies_patched'] ? 'MITIGATED — All application dependencies patched & SBOM verified' : 'VULNERABLE — Outdated library with critical synthetic CVE detected',
            ],
            'missing_controls' => [
                'owasp_ref' => 'OWASP A07/A09: Missing Rate Limiting & Logging',
                'request' => [
                    'method' => 'POST',
                    'url' => 'https://portal.greg-corp.example/login (Attempt #25 in 10s)',
                    'headers' => ['Host' => 'portal.greg-corp.example', 'X-Forwarded-For' => '203.0.113.77'],
                ],
                'response' => [
                    'status' => $webCfg['security_controls_enabled'] ? '429 Too Many Requests (WAF Throttled & Logged)' : '401 Unauthorized (UNTHROTTLED — NO AUDIT LOG)',
                    'headers' => array_merge($baseSecHeaders, $webCfg['security_controls_enabled'] ? ['Retry-After' => '60', 'X-WAF-Policy' => 'RateLimit-Enforced'] : []),
                    'body' => $webCfg['security_controls_enabled']
                        ? '{"error":"Too many authentication attempts. Request throttled by Security Gateway and logged to SIEM."}'
                        : '{"error":"Invalid credentials (unlimited brute-force attempts accepted; 0 security audit logs generated)."}',
                ],
                'verdict' => $webCfg['security_controls_enabled'] ? 'MITIGATED — Gateway rate limiting & SIEM audit logging active' : 'VULNERABLE — Unlimited brute-force attempts permitted without alerts',
            ],
            default => [
                'owasp_ref' => 'OWASP A01: Broken Access Control (IDOR)',
                'request' => [
                    'method' => 'GET',
                    'url' => 'https://portal.greg-corp.example/api/records/1042 (Owned by User #1042)',
                    'headers' => ['Host' => 'portal.greg-corp.example', 'Authenticated-User' => 'employee_1005'],
                ],
                'response' => [
                    'status' => $webCfg['access_control_enforced'] ? '403 Forbidden (Ownership Policy Enforced)' : '200 OK (UNAUTHORIZED CROSS-USER DATA EXPOSURE)',
                    'headers' => $baseSecHeaders,
                    'body' => $webCfg['access_control_enforced']
                        ? '{"error":"Forbidden: You are not authorized to access record #1042."}'
                        : '{"record_id":1042,"owner":"director_1042","salary_band":"FICTIONAL_CONFIDENTIAL","note":"Missing server-side ownership verification!"}',
                ],
                'verdict' => $webCfg['access_control_enforced'] ? 'MITIGATED — Server-side RBAC & resource ownership strictly enforced' : 'VULNERABLE — Broken Access Control allows horizontal privilege escalation',
            ],
        };
    }

    /**
     * Compute Before/After Security Posture + Functional Regression Results.
     *
     * @param  array<string, bool>  $webCfg
     * @return array<string, mixed>
     */
    private function evaluateWebAppPosture(array $webCfg): array
    {
        $passedCount = count(array_filter($webCfg));
        $scorePercent = (int) round(($passedCount / 5) * 100);
        $grade = $scorePercent === 100 ? 'HARDENED' : ($scorePercent >= 60 ? 'PARTIALLY HARDENED' : 'VULNERABLE');

        return [
            'before_score_percent' => 0,
            'score_percent' => $scorePercent,
            'controls_active' => $passedCount,
            'controls_total' => 5,
            'grade' => $grade,
            'security_tests' => [
                ['test' => 'OWASP A01: Cross-User Record #1042 Denied (403)', 'passed' => $webCfg['access_control_enforced']],
                ['test' => 'OWASP A05: APP_DEBUG=false & CSP/HSTS Headers Present', 'passed' => $webCfg['secure_config_hardened']],
                ['test' => 'OWASP A03: Parameterized Query & Input Allow-List Active', 'passed' => $webCfg['input_validation_enabled']],
                ['test' => 'OWASP A06: Zero Critical Vulnerable Dependencies in SBOM', 'passed' => $webCfg['dependencies_patched']],
                ['test' => 'OWASP A07/A09: Gateway Rate Limiting (429) & Audit Logs Active', 'passed' => $webCfg['security_controls_enabled']],
            ],
            'functional_tests' => [
                ['test' => 'Authorized User #1005 Views Own Record #1005 (200 OK)', 'passed' => true],
                ['test' => 'Valid Directory Search Returns Clean JSON Results (200 OK)', 'passed' => true],
                ['test' => 'Legitimate Single Login Succeeds Over TLSv1.3 (200 OK)', 'passed' => true],
            ],
        ];
    }
}
