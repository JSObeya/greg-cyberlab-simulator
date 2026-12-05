<?php

namespace App\Services\Simulation\Handlers;

class NetworkIntelLabHandler
{
    /**
     * LAB-40: VPN and Secure Remote Access (Strictly simulated — NEVER establishes real VPN connections).
     *
     * @param  array<string, mixed>  $params
     * @param  array<string, mixed>  $simData
     * @return array<string, mixed>
     */
    public function handleVpnRemoteAccessLab(array $params, array $simData, mixed $state): array
    {
        $flags = $state?->simulation_flags_json ?? [];
        $cfg = $flags['vpn_remote_lab'] ?? ($simData['initial_simulation_flags']['vpn_remote_lab'] ?? [
            'encryption_hardened' => false,
            'mfa_enforced' => false,
            'least_priv_routes' => false,
            'failed_events_blocked' => false,
            'tunnel_verified' => false,
        ]);

        $action = (string) ($params['action'] ?? 'inspect');
        $summary = 'Inspected simulated VPN Gateway profiles, routing table, and authentication logs.';

        if ($action === 'update_vpn_policy') {
            $setting = (string) ($params['setting'] ?? '');
            $enabled = (bool) ($params['enabled'] ?? true);
            $labels = [
                'encryption_hardened' => 'Hardened VPN Cipher Suite (WireGuard / IKEv2 AES-256-GCM, disabled legacy PPTP)',
                'mfa_enforced' => 'Mandatory MFA (Certificate + TOTP) on VPN Gateway',
                'least_priv_routes' => 'Restricted Internal Routing (Allow Portal 198.51.100.20:443 only; Deny Admin DB 198.51.100.30:3306)',
                'failed_events_blocked' => 'Lockout & Geo-Block on Repeated Failed VPN Auth Attempts (203.0.113.99)',
            ];
            if (isset($labels[$setting])) {
                $cfg[$setting] = $enabled;
                $summary = ($enabled ? 'Enabled ' : 'Disabled ').$labels[$setting].'.';
            }
        }

        $allPolicies = ! empty($cfg['encryption_hardened'])
            && ! empty($cfg['mfa_enforced'])
            && ! empty($cfg['least_priv_routes'])
            && ! empty($cfg['failed_events_blocked']);

        if ($action === 'test_tunnel') {
            $cfg['tunnel_verified'] = $allPolicies;
            $summary = $allPolicies
                ? 'Encrypted VPN tunnel UP (AES-256-GCM + MFA): Authorized Portal access ALLOWED; Unauthorized DB & unauthenticated attempts BLOCKED.'
                : 'VPN simulation detected remaining weaknesses — enable Cipher Hardening, MFA, Least-Privilege Routes, and Failed-Auth Lockout first.';
        }

        if ($state !== null) {
            $flags['vpn_remote_lab'] = $cfg;
            $state->update(['simulation_flags_json' => $flags]);
        }

        $connections = [
            [
                'connection' => 'Remote Staff -> Internal Portal (198.51.100.20:443)',
                'auth' => ! empty($cfg['mfa_enforced']) ? 'Device Cert + TOTP MFA' : 'Password Only (Weak)',
                'tunnel' => ! empty($cfg['encryption_hardened']) ? 'ENCRYPTED (IKEv2/AES-256-GCM)' : 'LEGACY (PPTP Weak Cipher)',
                'result' => ($cfg['encryption_hardened'] && $cfg['mfa_enforced']) ? 'ALLOWED (Encrypted Tunnel Active)' : 'INSECURE_SESSION',
                'ok' => ! empty($cfg['encryption_hardened']) && ! empty($cfg['mfa_enforced']),
            ],
            [
                'connection' => 'Remote Staff -> Payroll Database (198.51.100.30:3306)',
                'auth' => 'Remote Employee VPN Role',
                'tunnel' => 'Internal Firewall & VPN Split-ACL',
                'result' => ! empty($cfg['least_priv_routes']) ? 'BLOCKED (Least-Privilege Policy Enforced)' : 'ALLOWED (CRITICAL: Full Internal Subnet Exposed!)',
                'ok' => ! empty($cfg['least_priv_routes']),
            ],
            [
                'connection' => 'Unknown IP 203.0.113.99 -> VPN Gateway (18 Failed Logins)',
                'auth' => 'Invalid Password Spray (No MFA)',
                'tunnel' => 'Pre-Auth Perimeter',
                'result' => ! empty($cfg['failed_events_blocked']) ? 'BLOCKED & ALERTED (IP Throttled)' : 'UNTHROTTLED (Ongoing Brute-Force!)',
                'ok' => ! empty($cfg['failed_events_blocked']),
            ],
        ];

        $passed = count(array_filter($cfg));

        return [
            'vpn_remote_lab' => $cfg,
            'tunnel_animated' => $allPolicies,
            'connections' => $connections,
            'score_percent' => (int) round(($passed / 5) * 100),
            'all_verified' => $passed === 5,
            'summary' => $summary,
        ];
    }

    /**
     * LAB-41: Secure Email Configuration — SPF, DKIM and DMARC (Zero real emails or DNS changes).
     *
     * @param  array<string, mixed>  $params
     * @param  array<string, mixed>  $simData
     * @return array<string, mixed>
     */
    public function handleEmailAuthLab(array $params, array $simData, mixed $state): array
    {
        $flags = $state?->simulation_flags_json ?? [];
        $cfg = $flags['email_auth_lab'] ?? ($simData['initial_simulation_flags']['email_auth_lab'] ?? [
            'spf_record' => 'v=spf1 +all',
            'dkim_enabled' => false,
            'dkim_selector' => 'missing',
            'dmarc_record' => '',
            'spf_valid' => false,
            'dkim_valid' => false,
            'dmarc_valid' => false,
            'alignment_verified' => false,
        ]);

        $action = (string) ($params['action'] ?? 'inspect');
        $summary = 'Inspected virtual DNS SPF/DKIM/DMARC records and simulated DMARC aggregate report.';

        if ($action === 'save_dns_records') {
            if (array_key_exists('spf_record', $params)) {
                $cfg['spf_record'] = trim((string) $params['spf_record']);
            }
            if (array_key_exists('dkim_enabled', $params)) {
                $cfg['dkim_enabled'] = (bool) $params['dkim_enabled'];
                $cfg['dkim_selector'] = $cfg['dkim_enabled'] ? 'greg2026._domainkey.greg-corp.example (2048-bit RSA)' : 'missing';
            }
            if (array_key_exists('dmarc_record', $params)) {
                $cfg['dmarc_record'] = trim((string) $params['dmarc_record']);
            }
            $summary = 'Updated virtual DNS records for greg-corp.example and re-evaluated synthetic mail authentication.';
        }

        $spfLower = strtolower((string) ($cfg['spf_record'] ?? ''));
        $dmarcLower = strtolower((string) ($cfg['dmarc_record'] ?? ''));

        $cfg['spf_valid'] = str_contains($spfLower, 'v=spf1')
            && str_contains($spfLower, '198.51.100.25')
            && ! str_contains($spfLower, '+all')
            && (str_contains($spfLower, '-all') || str_contains($spfLower, '~all'));

        $cfg['dkim_valid'] = ! empty($cfg['dkim_enabled']);

        $cfg['dmarc_valid'] = str_contains($dmarcLower, 'v=dmarc1')
            && (str_contains($dmarcLower, 'p=reject') || str_contains($dmarcLower, 'p=quarantine'))
            && str_contains($dmarcLower, 'rua=');

        $cfg['alignment_verified'] = $cfg['spf_valid'] && $cfg['dkim_valid'] && $cfg['dmarc_valid'];

        if ($state !== null) {
            $flags['email_auth_lab'] = $cfg;
            $state->update(['simulation_flags_json' => $flags]);
        }

        $deliveryOutcomes = [
            [
                'scenario' => 'Legitimate Mail from Authorized MTA (198.51.100.25, From: hr@greg-corp.example)',
                'spf' => $cfg['spf_valid'] ? 'PASS (Aligned)' : 'SOFT/PERMISSIVE (+all insecure)',
                'dkim' => $cfg['dkim_valid'] ? 'PASS (Signature Valid, d=greg-corp.example)' : 'FAIL (No DKIM TXT Record)',
                'dmarc' => $cfg['alignment_verified'] ? 'PASS (Delivered to Inbox)' : 'FAIL / NONE',
            ],
            [
                'scenario' => 'Spoofed Mail from Unauthorized IP (203.0.113.88, From: ceo@greg-corp.example)',
                'spf' => $cfg['spf_valid'] ? 'FAIL (IP Not Authorized)' : 'PASS (DANGER: +all allows any spoofing IP!)',
                'dkim' => 'FAIL (No Valid Signature)',
                'dmarc' => $cfg['dmarc_valid'] ? 'REJECTED / QUARANTINED (Spoof Blocked)' : 'DELIVERED TO INBOX (Missing/Weak DMARC!)',
            ],
        ];

        $aggregateReport = [
            'org' => 'partner-mail.example',
            'domain' => 'greg-corp.example',
            'policy_published' => $cfg['dmarc_record'] ?: '(none)',
            'rows' => [
                ['source_ip' => '198.51.100.25', 'count' => 142, 'spf' => $cfg['spf_valid'] ? 'pass' : 'permissive', 'dkim' => $cfg['dkim_valid'] ? 'pass' : 'fail', 'disposition' => 'none'],
                ['source_ip' => '203.0.113.88 (Spoofer)', 'count' => 37, 'spf' => $cfg['spf_valid'] ? 'fail' : 'pass', 'dkim' => 'fail', 'disposition' => $cfg['dmarc_valid'] ? 'reject' : 'none (SPOOF DELIVERED!)'],
            ],
            'security_note' => 'IMPORTANT: Passing SPF, DKIM, and DMARC verifies sender domain authenticity ONLY — authenticated email from a compromised account or lookalike domain can still contain phishing links or social engineering.',
        ];

        $passed = (int) $cfg['spf_valid'] + (int) $cfg['dkim_valid'] + (int) $cfg['dmarc_valid'] + (int) $cfg['alignment_verified'];

        return [
            'email_auth_lab' => $cfg,
            'delivery_outcomes' => $deliveryOutcomes,
            'dmarc_aggregate_report' => $aggregateReport,
            'score_percent' => (int) round(($passed / 4) * 100),
            'all_valid' => $passed === 4,
            'summary' => $summary,
        ];
    }

    /**
     * LAB-42: Threat Intelligence and Indicators of Compromise (Fictional internal TIP only — zero external submissions).
     *
     * @param  array<string, mixed>  $params
     * @param  array<string, mixed>  $simData
     * @return array<string, mixed>
     */
    public function handleThreatIntelLab(array $params, array $simData, mixed $state): array
    {
        $flags = $state?->simulation_flags_json ?? [];
        $cfg = $flags['threat_intel_lab'] ?? ($simData['initial_simulation_flags']['threat_intel_lab'] ?? [
            'linked_iocs' => [],
            'ioc_hash_correlated' => false,
            'ioc_ip_correlated' => false,
            'ioc_domain_correlated' => false,
            'ioc_url_correlated' => false,
            'false_positive_excluded' => true,
        ]);

        $action = (string) ($params['action'] ?? 'search');
        $query = strtolower(trim((string) ($params['query'] ?? '')));
        $summary = 'Queried offline Fictional Threat Intelligence Platform.';

        $catalog = [
            ['id' => 'IOC-HASH-01', 'value' => 'e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855', 'type' => 'SHA-256 Hash', 'source' => 'GregSec Internal Sandbox (A1)', 'confidence' => 'High (95%)', 'asset' => 'WS-FIN-14', 'confirmed' => true, 'incident' => 'INC-2026-4201', 'note' => 'Matched synthetic dropper payload on WS-FIN-14'],
            ['id' => 'IOC-IP-02', 'value' => '203.0.113.77', 'type' => 'IPv4 Address', 'source' => 'Perimeter Firewall & ISAC Feed (A2)', 'confidence' => 'High (90%)', 'asset' => 'WS-FIN-14 & FW-01', 'confirmed' => true, 'incident' => 'INC-2026-4201', 'note' => 'Observed outbound C2 beacon attempts in firewall logs'],
            ['id' => 'IOC-DOM-03', 'value' => 'update-sync-cdn.invalid', 'type' => 'Domain', 'source' => 'DNS Telemetry & Threat Feed (B2)', 'confidence' => 'Medium-High (85%)', 'asset' => 'DNS-01 & WS-FIN-14', 'confirmed' => true, 'incident' => 'INC-2026-4201', 'note' => 'Resolved exclusively by infected WS-FIN-14 prior to beacon'],
            ['id' => 'IOC-URL-04', 'value' => 'https://update-sync-cdn.invalid/stage2/manifest.txt', 'type' => 'URL (Defanged Only)', 'source' => 'Proxy Alert Log (A2)', 'confidence' => 'High (92%)', 'asset' => 'Proxy-01', 'confirmed' => true, 'incident' => 'INC-2026-4201', 'note' => 'Blocked HTTP GET in proxy telemetry (Base64 tag: R1JFRy1JT0MtNDItT0s=)'],
            ['id' => 'IOC-FP-05', 'value' => '198.51.100.20', 'type' => 'IPv4 Address (Benign Internal)', 'source' => 'Unverified Forum Rumor (D5)', 'confidence' => 'Low (15% — False Positive)', 'asset' => 'Legitimate Portal Web Server', 'confirmed' => false, 'incident' => 'NONE (Benign)', 'note' => 'UNCONFIRMED ASSUMPTION: Legitimate corporate portal server — do NOT block or link as malicious IOC!'],
        ];

        if ($action === 'link_ioc') {
            $iocId = (string) ($params['ioc_id'] ?? '');
            $attach = (bool) ($params['attach'] ?? true);
            $list = $cfg['linked_iocs'] ?? [];
            if ($attach && ! in_array($iocId, $list, true)) {
                $list[] = $iocId;
            } elseif (! $attach) {
                $list = array_values(array_filter($list, fn ($x) => $x !== $iocId));
            }
            $cfg['linked_iocs'] = $list;
            $summary = ($attach ? 'Linked ' : 'Removed ')."{$iocId} on Incident Card INC-2026-4201.";
        }

        $linked = $cfg['linked_iocs'] ?? [];
        $cfg['ioc_hash_correlated'] = in_array('IOC-HASH-01', $linked, true);
        $cfg['ioc_ip_correlated'] = in_array('IOC-IP-02', $linked, true);
        $cfg['ioc_domain_correlated'] = in_array('IOC-DOM-03', $linked, true);
        $cfg['ioc_url_correlated'] = in_array('IOC-URL-04', $linked, true);
        $cfg['false_positive_excluded'] = ! in_array('IOC-FP-05', $linked, true);

        if ($state !== null) {
            $flags['threat_intel_lab'] = $cfg;
            $state->update(['simulation_flags_json' => $flags]);
        }

        $filtered = $query === ''
            ? $catalog
            : array_values(array_filter($catalog, fn ($i) => str_contains(strtolower($i['id'].' '.$i['value'].' '.$i['type'].' '.$i['note']), $query)));

        $passed = (int) $cfg['ioc_hash_correlated']
            + (int) $cfg['ioc_ip_correlated']
            + (int) $cfg['ioc_domain_correlated']
            + (int) $cfg['ioc_url_correlated']
            + (int) $cfg['false_positive_excluded'];

        return [
            'threat_intel_lab' => $cfg,
            'iocs' => $filtered,
            'score_percent' => (int) round(($passed / 5) * 100),
            'all_correlated' => $passed === 5,
            'summary' => $summary,
        ];
    }

    /**
     * LAB-43: MITRE ATT&CK Defensive Mapping (Local versioned v16 subset with MITRE attribution; ZERO executable attacks).
     *
     * @param  array<string, mixed>  $params
     * @param  array<string, mixed>  $simData
     * @return array<string, mixed>
     */
    public function handleMitreAttackLab(array $params, array $simData, mixed $state): array
    {
        $flags = $state?->simulation_flags_json ?? [];
        $cfg = $flags['mitre_attack_lab'] ?? ($simData['initial_simulation_flags']['mitre_attack_lab'] ?? [
            'mappings' => [],
            'controls_selected' => [],
            'ev1_mapped' => false,
            'ev2_mapped' => false,
            'ev3_mapped' => false,
            'ev4_mapped' => false,
            'gaps_addressed' => false,
        ]);

        $expectedMap = [
            'EVT-1' => ['technique' => 'T1566.001', 'tactic' => 'Initial Access', 'flag' => 'ev1_mapped', 'label' => 'Phishing: Spearphishing Attachment'],
            'EVT-2' => ['technique' => 'T1059.001', 'tactic' => 'Execution', 'flag' => 'ev2_mapped', 'label' => 'Command and Scripting Interpreter: PowerShell'],
            'EVT-3' => ['technique' => 'T1547.001', 'tactic' => 'Persistence', 'flag' => 'ev3_mapped', 'label' => 'Boot or Logon Autostart Execution: Registry Run Keys'],
            'EVT-4' => ['technique' => 'T1071.004', 'tactic' => 'Command and Control', 'flag' => 'ev4_mapped', 'label' => 'Application Layer Protocol: DNS'],
        ];

        $action = (string) ($params['action'] ?? 'inspect');
        $summary = 'Loaded locally versioned MITRE ATT&CK v16 defensive subset & coverage heatmap.';

        if ($action === 'map_technique') {
            $evtId = (string) ($params['event_id'] ?? '');
            $tech = strtoupper(trim((string) ($params['technique_id'] ?? '')));
            if (! isset($expectedMap[$evtId])) {
                return ['error' => true, 'summary' => "Unknown timeline event '{$evtId}'.", 'mitre_attack_lab' => $cfg];
            }
            if ($tech !== $expectedMap[$evtId]['technique']) {
                return [
                    'error' => true,
                    'mismatch' => true,
                    'summary' => "Technique '{$tech}' does not match evidence for {$evtId}. Review the event log and map the evidence-supported technique.",
                    'mitre_attack_lab' => $cfg,
                ];
            }
            $cfg['mappings'][$evtId] = $tech;
            $cfg[$expectedMap[$evtId]['flag']] = true;
            $summary = "Mapped {$evtId} -> {$tech} ({$expectedMap[$evtId]['tactic']}: {$expectedMap[$evtId]['label']}).";
        } elseif ($action === 'toggle_control') {
            $ctrl = (string) ($params['control_id'] ?? '');
            $enabled = (bool) ($params['enabled'] ?? true);
            $list = $cfg['controls_selected'] ?? [];
            if ($enabled && ! in_array($ctrl, $list, true)) {
                $list[] = $ctrl;
            } elseif (! $enabled) {
                $list = array_values(array_filter($list, fn ($c) => $c !== $ctrl));
            }
            $cfg['controls_selected'] = $list;
            $cfg['gaps_addressed'] = count(array_intersect(['M1049_Email_Auth', 'M1042_PS_ScriptBlockLog', 'M1024_Registry_Monitor', 'M1031_DNS_Monitoring'], $list)) >= 3;
            $summary = 'Updated MITRE ATT&CK defensive coverage controls.';
        }

        if ($state !== null) {
            $flags['mitre_attack_lab'] = $cfg;
            $state->update(['simulation_flags_json' => $flags]);
        }

        $heatmap = [
            ['tactic' => 'Initial Access', 'technique' => 'T1566.001', 'name' => 'Spearphishing Attachment', 'covered' => in_array('M1049_Email_Auth', $cfg['controls_selected'] ?? [], true)],
            ['tactic' => 'Execution', 'technique' => 'T1059.001', 'name' => 'PowerShell', 'covered' => in_array('M1042_PS_ScriptBlockLog', $cfg['controls_selected'] ?? [], true)],
            ['tactic' => 'Persistence', 'technique' => 'T1547.001', 'name' => 'Registry Run Keys', 'covered' => in_array('M1024_Registry_Monitor', $cfg['controls_selected'] ?? [], true)],
            ['tactic' => 'Command and Control', 'technique' => 'T1071.004', 'name' => 'DNS Protocol', 'covered' => in_array('M1031_DNS_Monitoring', $cfg['controls_selected'] ?? [], true)],
        ];

        $passed = (int) ! empty($cfg['ev1_mapped']) + (int) ! empty($cfg['ev2_mapped']) + (int) ! empty($cfg['ev3_mapped']) + (int) ! empty($cfg['ev4_mapped']) + (int) ! empty($cfg['gaps_addressed']);

        return [
            'mitre_attack_lab' => $cfg,
            'attribution' => 'MITRE ATT&CK® Enterprise v16 (Local Defensive Subset) — © The MITRE Corporation (Apache 2.0 / ATT&CK Terms of Use). Educational defensive mapping only; zero executable procedures.',
            'heatmap' => $heatmap,
            'score_percent' => (int) round(($passed / 5) * 100),
            'all_mapped' => $passed === 5,
            'summary' => $summary,
        ];
    }
}
