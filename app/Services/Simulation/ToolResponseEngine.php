<?php

namespace App\Services\Simulation;

use App\Models\CommandHistory;
use App\Models\LabSession;

class ToolResponseEngine
{
    public function __construct(
        public TopologyEngine $topologyEngine,
        public FirewallEngine $firewallEngine,
        public CommandInterpreter $commandInterpreter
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
            'dns_lookup' => $this->runDnsTool($params, $simData),
            'whois_lookup' => $this->runWhoisTool($params, $simData),
            'email_header_analyzer' => $this->runEmailHeaderAnalyzer($params, $simData),
            'url_inspector' => $this->runUrlInspector($params),
            'password_analyzer' => $this->runPasswordAnalyzer($params),
            'hash_generator' => $this->runHashGenerator($params),
            'auth_simulator' => $this->runAuthSimulator($session, $params, $state),
            'siem_dashboard' => $this->runSiemAction($session, $params, $state, $simData),
            'wireshark' => [
                'summary' => 'Packet capture inspected ('.count($simData['packets'] ?? []).' frames)',
                'packets' => $simData['packets'] ?? [],
            ],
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
     * @param  array<string, mixed>  $params
     * @param  array<string, mixed>  $simData
     * @return array<string, mixed>
     */
    private function runDnsTool(array $params, array $simData): array
    {
        $domain = strtolower(trim((string) ($params['domain'] ?? 'greg-corp.example')));
        if (! $this->topologyEngine->isSafeSimulationDomain($domain)) {
            return [
                'blocked' => true,
                'summary' => "Ethical Guardrail: '{$domain}' is an external domain. Only fictional .example, .test, .invalid or .local domains are allowed.",
                'records' => [],
            ];
        }

        $records = $simData['dns_records'][$domain] ?? [
            'A' => '198.51.100.20',
            'TXT' => 'v=spf1 ip4:198.51.100.25 -all',
        ];

        return [
            'domain' => $domain,
            'records' => $records,
            'summary' => "DNS records resolved for {$domain} via simulated resolver 192.0.2.53.",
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
}
