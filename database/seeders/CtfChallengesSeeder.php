<?php

namespace Database\Seeders;

use App\Models\Cohort;
use App\Models\Ctf\CtfChallenge;
use App\Models\Ctf\CtfEvent;
use App\Models\Lms\LmsCompetency;
use App\Models\User;
use App\Services\Ctf\CtfChallengeService;
use Illuminate\Database\Seeder;

class CtfChallengesSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::whereHas('role', fn ($q) => $q->whereIn('slug', ['super_admin', 'training_admin']))->first()
            ?? User::first();
        $cohort = Cohort::first();
        $competency = LmsCompetency::first();
        $ctfService = app(CtfChallengeService::class);

        $practiceEvent = CtfEvent::updateOrCreate(
            ['event_code' => 'CTF-PRAC-2026'],
            [
                'title' => 'Greg & Co. Defensive Skills Practice Arena',
                'description' => 'Self-paced harmless cybersecurity drills spanning all 10 defensive challenge categories. Practice points are strictly separate from formal examinations.',
                'mode' => 'individual',
                'cohort_id' => $cohort?->id,
                'starts_at' => now()->subDay(),
                'ends_at' => now()->addYear(),
                'show_public_leaderboard' => true,
                'is_published' => true,
                'created_by' => $admin?->id,
            ]
        );

        $teamEvent = CtfEvent::updateOrCreate(
            ['event_code' => 'CTF-COHORT-2026'],
            [
                'title' => 'Blue Team Cohort Challenge Cup (Individual & Team)',
                'description' => 'Controlled cohort-specific defensive CTF competition supporting alias privacy and optional team play.',
                'mode' => 'hybrid',
                'cohort_id' => $cohort?->id,
                'starts_at' => now()->subDay(),
                'ends_at' => now()->addMonths(6),
                'show_public_leaderboard' => true,
                'is_published' => true,
                'created_by' => $admin?->id,
            ]
        );

        $challenges = [
            [
                'code' => 'CTF-01',
                'event' => $practiceEvent,
                'title' => 'Caesar & ROT13 Audit Note Recovery',
                'category' => 'cryptography',
                'difficulty' => 'Foundation',
                'points' => 100,
                'workspace' => 'cyberchef',
                'scenario' => 'An analyst left a rotated audit verification token inside a harmless configuration note. Apply ROT13 to recover the training flag without modifying any host system.',
                'desc' => 'Download the approved note file and decode the ROT13 token using CyberChef.',
                'objective' => 'Recognize classical substitution ciphers and explain why they do not provide modern confidentiality.',
                'tools' => ['CyberChef', 'ROT13'],
                'flag' => 'GREG{ROT13_IS_NOT_ENCRYPTION}',
                'files' => [
                    ['key' => 'note', 'filename' => 'audit_note_rot13.txt', 'description' => 'Harmless ROT13 encoded audit token', 'content' => "Fictional Audit Note (Greg & Co. Lab)\nEncoded Token: TERT{EBG13_VF_ABG_RAPELCGVBA}\n"],
                ],
                'hints' => [
                    ['key' => 'H1', 'text' => 'Use the ROT13 operation in the offline CyberChef workspace.', 'penalty' => 15],
                ],
            ],
            [
                'code' => 'CTF-02',
                'event' => $teamEvent,
                'title' => 'Two-Stage CyberChef Encoding Pipeline',
                'category' => 'cyberchef',
                'difficulty' => 'Foundation',
                'points' => 100,
                'workspace' => 'cyberchef',
                'scenario' => 'A fictional telemetry collector encoded a diagnostic token in Hexadecimal and then wrapped it in Base64.',
                'desc' => 'Construct a two-step CyberChef recipe (From Base64 -> From Hex) on the approved sample file to reveal the training flag.',
                'objective' => 'Chain multi-step CyberChef data transformations deterministically.',
                'tools' => ['CyberChef'],
                'flag' => 'GREG{CHAINED_CHEF_2026}',
                'files' => [
                    ['key' => 'payload', 'filename' => 'telemetry_token.b64', 'description' => 'Base64(Hex(flag)) harmless string', 'content' => base64_encode(bin2hex('GREG{CHAINED_CHEF_2026}'))],
                ],
                'hints' => [
                    ['key' => 'H1', 'text' => 'Decode Base64 first, then apply From Hex.', 'penalty' => 20],
                ],
            ],
            [
                'code' => 'CTF-03',
                'event' => $practiceEvent,
                'title' => 'SHA-256 Software Release Integrity Audit',
                'category' => 'file_integrity',
                'difficulty' => 'Foundation',
                'points' => 100,
                'workspace' => 'cyberchef',
                'scenario' => 'Four harmless synthetic build manifests were delivered to the internal deployment server. Only one manifest mismatches its published SHA-256 checksum.',
                'desc' => 'Inspect the checksum manifest file and identify the tampered package filename formatted as GREG{<filename>}.',
                'objective' => 'Verify cryptographic SHA-256 digests to detect unauthorized file modification.',
                'tools' => ['CyberChef', 'SHA-256'],
                'flag' => 'GREG{billing-worker-v2.1.tar}',
                'files' => [
                    ['key' => 'manifest', 'filename' => 'release_checksums.txt', 'description' => 'Synthetic SHA-256 manifest comparison table', 'content' => "PACKAGE | EXPECTED_SHA256 | OBSERVED_SHA256\nauth-api-v1.4.tar | a1b2c3d4 | a1b2c3d4\nbilling-worker-v2.1.tar | 99887766 | 11223344 [MISMATCH]\nportal-ui-v3.0.tar | 55667788 | 55667788\n"],
                ],
                'hints' => [
                    ['key' => 'H1', 'text' => 'Wrap the mismatched package filename inside GREG{...}.', 'penalty' => 15],
                ],
            ],
            [
                'code' => 'CTF-04',
                'event' => $teamEvent,
                'title' => 'Digital Forensics Metadata & Magic-Byte Triage',
                'category' => 'digital_forensics',
                'difficulty' => 'Intermediate',
                'points' => 150,
                'workspace' => 'simulator',
                'scenario' => 'A fictional HR upload claims to be a benign JPEG photograph, but forensic header inspection reveals an embedded training verification comment.',
                'desc' => 'Inspect the synthetic forensic artifact dump to extract the hidden GREG{...} verification string.',
                'objective' => 'Analyze file headers and metadata fields during non-destructive forensic triage.',
                'tools' => ['Forensics Inspector', 'CyberChef'],
                'flag' => 'GREG{MAGIC_BYTES_VERIFIED}',
                'files' => [
                    ['key' => 'meta', 'filename' => 'forensic_header_dump.txt', 'description' => 'Harmless EXIF/header text dump', 'content' => "File: photo_receipt.jpg\nMagic Bytes: 89 50 4E 47 (PNG mismatch)\nSoftware: GregSimEditor 2.0\nComment: GREG{MAGIC_BYTES_VERIFIED}\n"],
                ],
                'hints' => [
                    ['key' => 'H1', 'text' => 'Read the Comment metadata field inside forensic_header_dump.txt.', 'penalty' => 20],
                ],
            ],
            [
                'code' => 'CTF-05',
                'event' => $teamEvent,
                'title' => 'Synthetic DNS Packet Beacon Analysis',
                'category' => 'packet_analysis',
                'difficulty' => 'Intermediate',
                'points' => 150,
                'workspace' => 'simulator',
                'scenario' => 'A synthetic packet summary captured on VLAN 10 shows repetitive DNS TXT queries to a fictional .invalid domain containing an ASCII-encoded flag.',
                'desc' => 'Inspect the synthetic packet capture text log and locate the anomalous DNS TXT query payload.',
                'objective' => 'Detect covert DNS TXT exfiltration/beaconing patterns in packet logs.',
                'tools' => ['Packet Viewer', 'CyberChef'],
                'flag' => 'GREG{DNS_TXT_BEACON_CAUGHT}',
                'files' => [
                    ['key' => 'pcap_txt', 'filename' => 'synthetic_dns_capture.log', 'description' => 'Harmless synthetic DNS packet summary', 'content' => "10:01:02 10.20.10.14 -> 192.0.2.53 DNS A intranet.example\n10:01:15 10.20.2.21 -> 192.0.2.53 DNS TXT payload.sync-beacon.invalid TXT=\"GREG{DNS_TXT_BEACON_CAUGHT}\"\n"],
                ],
                'hints' => [
                    ['key' => 'H1', 'text' => 'Look for the DNS TXT query targeting sync-beacon.invalid.', 'penalty' => 20],
                ],
            ],
            [
                'code' => 'CTF-06',
                'event' => $practiceEvent,
                'title' => 'Web Gateway Access Log Investigation',
                'category' => 'log_investigation',
                'difficulty' => 'Intermediate',
                'points' => 150,
                'workspace' => 'soc',
                'scenario' => 'Synthetic Nginx gateway logs show automated credential stuffing from one RFC 5737 TEST-NET-3 address.',
                'desc' => 'Review the synthetic access log and submit the offending RFC 5737 IP address wrapped as GREG{<ip>}.',
                'objective' => 'Identify high-frequency HTTP 401 authentication failure sources in server logs.',
                'tools' => ['Virtual SOC SIEM', 'Log Analyzer'],
                'flag' => 'GREG{203.0.113.88}',
                'files' => [
                    ['key' => 'access', 'filename' => 'synthetic_nginx_access.log', 'description' => 'Harmless synthetic HTTP access log', 'content' => "192.0.2.15 - POST /login 200\n203.0.113.88 - POST /login 401\n203.0.113.88 - POST /login 401\n203.0.113.88 - POST /login 401\n203.0.113.88 - POST /login 401\n"],
                ],
                'hints' => [
                    ['key' => 'H1', 'text' => 'Submit the repeated 401 source IP inside GREG{...}.', 'penalty' => 20],
                ],
            ],
            [
                'code' => 'CTF-07',
                'event' => $practiceEvent,
                'title' => 'Linux Octal Permissions Hardening Audit',
                'category' => 'linux_permissions',
                'difficulty' => 'Foundation',
                'points' => 100,
                'workspace' => 'simulator',
                'scenario' => 'A fictional private TLS key file /etc/ssl/private/app.key was mistakenly deployed with world-readable permissions (0644).',
                'desc' => 'Determine the standard least-privilege octal permission mode allowing owner read/write only (no group or world access) formatted as GREG{<mode>}.',
                'objective' => 'Apply principle of least privilege to sensitive Linux private keys.',
                'tools' => ['Linux VFS Simulator'],
                'flag' => 'GREG{0600}',
                'files' => [
                    ['key' => 'perm', 'filename' => 'linux_ls_output.txt', 'description' => 'Synthetic ls -l listing', 'content' => "-rw-r--r-- 1 root ssl-cert 1704 Dec 05 09:00 /etc/ssl/private/app.key\nTarget policy: Owner read+write ONLY (4-digit octal).\n"],
                ],
                'hints' => [
                    ['key' => 'H1', 'text' => 'Owner rw- (6), group --- (0), other --- (0) -> 0600.', 'penalty' => 15],
                ],
            ],
            [
                'code' => 'CTF-08',
                'event' => $teamEvent,
                'title' => 'Secure Cloud & Cookie Configuration Review',
                'category' => 'secure_configuration',
                'difficulty' => 'Intermediate',
                'points' => 150,
                'workspace' => 'simulator',
                'scenario' => 'A fictional banking web portal sets session cookies without HttpOnly or Secure attributes and leaves its S3 archive bucket ACL set to public-read.',
                'desc' => 'Inspect the synthetic configuration audit checklist to retrieve the verified remediation flag.',
                'objective' => 'Identify insecure cookie and cloud storage ACL settings and specify secure defaults.',
                'tools' => ['Configuration Auditor'],
                'flag' => 'GREG{HTTPONLY_SECURE_PRIVATE_ACL}',
                'files' => [
                    ['key' => 'cfg', 'filename' => 'config_audit_extract.json', 'description' => 'Synthetic application & cloud configuration JSON', 'content' => json_encode([
                        'cookie_policy_required' => 'HttpOnly + Secure',
                        'bucket_acl_required' => 'private',
                        'expected_flag_format' => 'GREG{HTTPONLY_SECURE_PRIVATE_ACL}',
                    ], JSON_PRETTY_PRINT)],
                ],
                'hints' => [
                    ['key' => 'H1', 'text' => 'Review config_audit_extract.json for the combined remediation control token.', 'penalty' => 20],
                ],
            ],
            [
                'code' => 'CTF-09',
                'event' => $teamEvent,
                'title' => 'Offline Threat Intelligence Confidence Triage',
                'category' => 'threat_intelligence',
                'difficulty' => 'Intermediate',
                'points' => 150,
                'workspace' => 'soc',
                'scenario' => 'Three synthetic IOCs arrived in the local Threat Intelligence catalog. Two are low-reliability rumors (D5), while one is confirmed (A1) C2 telemetry.',
                'desc' => 'Identify the confirmed A1 domain indicator from the approved TI snippet and submit it as GREG{<domain>}.',
                'objective' => 'Evaluate Admiralty source reliability and exclude low-confidence false positives.',
                'tools' => ['Virtual SOC Threat Intel'],
                'flag' => 'GREG{sync-beacon.invalid}',
                'files' => [
                    ['key' => 'ti', 'filename' => 'local_ti_feed.csv', 'description' => 'Harmless offline Threat Intelligence CSV', 'content' => "uid,indicator,reliability,confidence\nTI-1,portal-ok.example,D5,low\nTI-2,sync-beacon.invalid,A1,confirmed\nTI-3,hr-update.example,D5,low\n"],
                ],
                'hints' => [
                    ['key' => 'H1', 'text' => 'Pick the A1 confirmed domain from local_ti_feed.csv.', 'penalty' => 20],
                ],
            ],
            [
                'code' => 'CTF-10',
                'event' => $teamEvent,
                'title' => 'Incident Response Containment & MITRE Classification',
                'category' => 'incident_response',
                'difficulty' => 'Advanced',
                'points' => 200,
                'workspace' => 'soc',
                'scenario' => 'During a simulated ransomware recovery drill on WS-FIN-14, the EDR logged EventID mass file renaming alongside harmless marker README_RESTORE_SIM.txt.',
                'desc' => 'Determine the MITRE ATT&CK Enterprise v16 technique ID for Data Encrypted for Impact and submit it as GREG{<TECHNIQUE_ID>}.',
                'objective' => 'Map incident telemetry to MITRE ATT&CK and prioritize immutable backup verification.',
                'tools' => ['Virtual SOC', 'MITRE ATT&CK Mapping'],
                'flag' => 'GREG{T1486}',
                'files' => [
                    ['key' => 'ir', 'filename' => 'ir_drill_summary.txt', 'description' => 'Harmless simulated IR timeline extract', 'content' => "Incident: DRILL-2026-10\nAsset: WS-FIN-14\nBehavior: Data Encrypted for Impact (README_RESTORE_SIM.txt)\nTask: Map to MITRE ATT&CK Impact technique ID.\n"],
                ],
                'hints' => [
                    ['key' => 'H1', 'text' => 'Check the Virtual SOC MITRE ATT&CK Mapping tab under the Impact tactic.', 'penalty' => 25],
                ],
            ],
        ];

        foreach ($challenges as $idx => $c) {
            CtfChallenge::updateOrCreate(
                ['challenge_code' => $c['code']],
                [
                    'ctf_event_id' => $c['event']->id,
                    'title' => $c['title'],
                    'description' => $c['desc'],
                    'category' => $c['category'],
                    'difficulty' => $c['difficulty'],
                    'fictional_scenario' => $c['scenario'],
                    'approved_files_json' => $c['files'],
                    'required_tools_json' => $c['tools'],
                    'hints_json' => $c['hints'],
                    'max_points' => $c['points'],
                    'flag_hash' => $ctfService->hashFlag($c['flag'], false),
                    'flag_encrypted' => $ctfService->encryptFlag($c['flag']),
                    'case_sensitive' => false,
                    'rate_limit_per_minute' => 5,
                    'time_limit_minutes' => 45,
                    'learning_objective' => $c['objective'],
                    'competency_id' => $competency?->id,
                    'workspace_type' => $c['workspace'],
                    'is_published' => true,
                    'sort_order' => $idx + 1,
                    'created_by' => $admin?->id,
                ]
            );
        }
    }
}
