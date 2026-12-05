<?php

namespace Database\Seeders\CyberChef;

use App\Enums\AssessmentCategory;
use App\Services\CyberChef\CyberChefEngine;

class CyberChefExercisesPartTwo
{
    /**
     * @param  array<string, array<string, mixed>>  $samples
     * @return array<int, array<string, mixed>>
     */
    public static function definitions(array $samples, CyberChefEngine $engine): array
    {
        $stdRubric = CyberChefExercisesPartOne::standardRubric();

        // CC-09 deterministic XOR hex payload
        $cc09Plain = 'XOR_REVERSIBILITY_DEMO: A ^ K ^ K = A';
        $cc09Key = 'GCH26';
        $cc09XorHex = $engine->execute($cc09Plain, [
            ['op' => 'xor', 'enabled' => true, 'params' => ['key' => $cc09Key, 'key_encoding' => 'utf8']],
            ['op' => 'to_hex', 'enabled' => true, 'params' => ['delimiter' => 'space', 'uppercase' => true]],
        ])['output'];

        // CC-10 synthetic security log with deliberate distractors to test regex precision
        $cc10Hash1 = hash('sha256', 'synthetic-artifact-alpha-2026');
        $cc10Hash2 = hash('sha256', 'synthetic-artifact-beta-2026');
        $cc10Log = implode("\n", [
            '2026-12-01T08:11:04Z EVT-2026-1001 INFO src=192.0.2.15 user=analyst.ada@greg-corp.example action=LOGIN_OK note=version_999.999.999.999_invalid_ip',
            "2026-12-01T08:14:22Z EVT-2026-1002 WARN src=198.51.100.44 user=ops.tunde@greg-corp.example sha256={$cc10Hash1} action=HASH_ALERT",
            "2026-12-01T08:19:51Z EVT-2026-1003 ALERT src=203.0.113.77 user=audit.amina@partner-lab.test sha256={$cc10Hash2} action=POLICY_CHECK",
            '2026-12-01T08:21:10Z NOISE-0000 DEBUG src=192.0.2.15 comment=fake_email_not_an_email_at_local short_hex=deadbeef1234',
        ]);

        // CC-11 mixed Unix epoch + timezone log events (deliberately out of chronological order)
        $cc11RawLog = implode("\n", [
            '2026-12-02T11:30:00+01:00 | host=web-dmz | EVENT-3: WAF alert triggered on /admin probe',
            '1796205900 | host=gw-edge | EVENT-1: Initial unauthorized port sweep detected from 203.0.113.88',
            '2026-12-02T05:15:00-05:00 | host=auth-01 | EVENT-2: 14 failed SSH attempts against service account',
            '2026-12-02T10:45:00Z | host=fw-core | EVENT-4: Automated perimeter block rule applied for 203.0.113.88',
        ]);
        // Note: 1796205900 = 2026-12-02T10:05:00Z; 05:15-05:00 = 10:15:00Z; 11:30+01:00 = 10:30:00Z; 10:45Z = 10:45:00Z
        $cc11ExpectedTimeline = $engine->execute($cc11RawLog, [
            ['op' => 'normalize_timestamps', 'enabled' => true, 'params' => ['sort_chronological' => true]],
        ])['output'];

        // CC-13 synthetic email headers with MIME Base64 Subject & Quoted-Printable body
        $cc13EncodedSubj = '=?UTF-8?B?'.base64_encode('URGENT: Payroll Audit Verification Required').'?=';
        $cc13Email = implode("\n", [
            'Return-Path: <bounce-99@mail-relay-alert.invalid>',
            'Received: from relay.mail-relay-alert.invalid (203.0.113.91) by mx1.greg-corp.example; Wed, 02 Dec 2026 09:42:10 +0000',
            'From: "Greg & Co. HR Desk" <hr-desk@greg-corp.example>',
            'To: staff@greg-corp.example',
            "Subject: {$cc13EncodedSubj}",
            'Message-ID: <202612020942.9918@mail-relay-alert.invalid>',
            'Authentication-Results: mx1.greg-corp.example; spf=fail smtp.mailfrom=mail-relay-alert.invalid; dkim=fail; dmarc=fail (p=reject)',
            'Content-Transfer-Encoding: quoted-printable',
            '',
            'Dear Staff,=0D=0APlease verify your account at hxxp://login-check[.]greg-corp-verify[.]invalid/portal=0D=0AReference: PHISH-SIM-2026-13',
        ]);
        $cc13BodyQp = 'Dear Staff,=0D=0APlease verify your account at hxxp://login-check[.]greg-corp-verify[.]invalid/portal=0D=0AReference: PHISH-SIM-2026-13';

        // CC-14 multistage transformation: Plain -> XOR('STAGE14') -> Gzip -> Base64 -> Hex
        $cc14Plain = 'MULTISTAGE_SUCCESS_2026: IOC=203.0.113.140 | Domain=beacon.training-soc.example | Verdict=CONTAINED';
        $cc14Key = 'STAGE14';
        $cc14Encoded = $engine->execute($cc14Plain, [
            ['op' => 'xor', 'enabled' => true, 'params' => ['key' => $cc14Key, 'key_encoding' => 'utf8']],
            ['op' => 'gzip', 'enabled' => true, 'params' => []],
            ['op' => 'to_base64', 'enabled' => true, 'params' => ['alphabet' => 'standard']],
            ['op' => 'to_hex', 'enabled' => true, 'params' => ['delimiter' => 'none', 'uppercase' => true]],
        ])['output'];

        // CC-15 integrated forensic assessment bundle
        $cc15SecretNote = 'INCIDENT_CC15_FINDING: Unauthorized config edit on srv-audit.greg-corp.example (port 443 -> 8443) initiated from 203.0.113.215 at 2026-12-03T14:20:00Z.';
        $cc15EncodedNote = base64_encode(gzencode($cc15SecretNote));
        $cc15IncidentLog = implode("\n", [
            '2026-12-03T15:25:00+01:00 | EVT-2026-9002 | host=srv-audit.greg-corp.example | src=203.0.113.215 | action=CONFIG_MODIFIED | file=cc15_config_recovered.txt',
            '1796307600 | EVT-2026-9001 | host=gw-dmz.greg-corp.example | src=203.0.113.215 | user=svc.deploy@greg-corp.example | action=REMOTE_SESSION_OPENED',
            '2026-12-03T09:30:00-05:00 | EVT-2026-9003 | host=siem-core.greg-corp.example | src=198.51.100.10 | action=INTEGRITY_MISMATCH_ALERT',
        ]);

        // Exercise-specific forensic rubric for CC-15 (10 / 15 / 20 / 30 / 25 = 100)
        $cc15CustomRubric = [
            'mode' => 'exercise_specific',
            'total_marks' => 100,
            'rationale' => 'Capstone forensic investigation weights Output Accuracy (30%) and Forensic Reporting/Interpretation (25%) higher than introductory labs.',
            'categories' => [
                'input_identification' => ['label' => 'Multi-Source Evidence Input Selection', 'max_marks' => 10],
                'operation_selection' => ['label' => 'Forensic Tool & Operation Selection', 'max_marks' => 15],
                'recipe_construction' => ['label' => 'Multi-Stage Recipe Construction & Parameters', 'max_marks' => 20],
                'output_accuracy' => ['label' => 'Deterministic Decoding, Hashing & Timeline Accuracy', 'max_marks' => 30],
                'interpretation_worksheet' => ['label' => 'Forensic Investigation Report & Recommendations', 'max_marks' => 25],
            ],
        ];

        return [
            // CC-09
            [
                'exercise_code' => 'CC-09',
                'title' => 'XOR Concepts & Reversibility',
                'slug' => 'cc-09-xor-concepts',
                'category' => 'Cryptography & Integrity',
                'difficulty' => 'Intermediate',
                'estimated_minutes' => 35,
                'summary' => 'Explore bitwise XOR reversibility using instructor-supplied demonstration keys and distinguish simple XOR obfuscation from secure modern encryption.',
                'brief' => "Bitwise XOR (`⊕`) is widely used in both basic obfuscation and as an internal building block inside modern stream ciphers—yet **repeating-key XOR by itself is NOT secure encryption**.\n\n- **Instructor Demonstration Key (UTF-8):** `{$cc09Key}`\n\n1. Select **XOR-Obfuscated Hex Payload** (`cc09_xor_hex`).\n2. Build a 2-step recipe: **From Hex** -> **XOR** (Key: `{$cc09Key}`, UTF-8) to recover the original message; capture Evidence.\n3. Verify reversibility: append **XOR** (`{$cc09Key}`) + **To Hex** (Space) to confirm `(A ⊕ K) ⊕ K = A`, then explain why short repeating-key XOR is easily broken compared to AES-256-GCM.",
                'objectives' => [
                    'Decode hexadecimal XOR-obfuscated payloads with an instructor-supplied key.',
                    'Demonstrate mathematical self-inversion (reversibility) of bitwise XOR.',
                    'Distinguish simple repeating-key XOR obfuscation from authenticated modern encryption.',
                ],
                'required_operations' => ['from_hex', 'xor'],
                'recommended_operations' => ['from_hex', 'xor', 'to_hex'],
                'approved_datasets' => [
                    [
                        'key' => 'cc09_xor_hex',
                        'label' => 'XOR-Obfuscated Hex Payload',
                        'encoding' => 'utf8',
                        'description' => 'Harmless message XOR-masked with training key GCH26 and represented in Hex.',
                        'content' => $cc09XorHex,
                    ],
                ],
                'default_recipe' => [],
                'artifacts' => [],
                'expected_outputs' => [
                    'required_dataset_keys' => ['cc09_xor_hex'],
                    'required_order' => ['from_hex', 'xor'],
                    'required_params' => [
                        ['op' => 'xor', 'param' => 'key', 'equals' => $cc09Key],
                    ],
                    'deterministic_checks' => [
                        ['dataset_key' => 'cc09_xor_hex', 'exact' => $cc09Plain],
                    ],
                ],
                'rubric_config' => $stdRubric,
                'hints' => [
                    'Hint 1: Because XOR output often contains non-printable bytes, it is transported in Hex. Always place "From Hex" BEFORE "XOR".',
                    'Hint 2: Set XOR Key = "GCH26" and Key Format = "UTF-8".',
                    'Hint 3: Repeating-key XOR leaks key length via frequency/crib-dragging analysis and provides zero authentication.',
                ],
                'instructor_reference_solution' => [
                    'dataset_key' => 'cc09_xor_hex',
                    'recipe' => [
                        ['op' => 'from_hex', 'enabled' => true, 'params' => ['delimiter' => 'auto']],
                        ['op' => 'xor', 'enabled' => true, 'params' => ['key' => $cc09Key, 'key_encoding' => 'utf8']],
                    ],
                    'expected_output' => $cc09Plain,
                    'teaching_notes' => 'Clarify that only a truly random, never-reused One-Time Pad equal in length to the message is information-theoretically secure; short repeating XOR is merely obfuscation.',
                ],
                'questions' => [
                    [
                        'section_key' => 'observations',
                        'question_type' => 'short_text',
                        'prompt' => 'What mathematical identity appeared at the end of the decoded XOR message?',
                        'config' => ['placeholder' => 'e.g., A ^ K ^ K = A'],
                        'answer_key' => ['contains' => 'A ^ K ^ K = A'],
                        'max_marks' => 5,
                        'assessment_category' => AssessmentCategory::WORKSHEET->value,
                    ],
                    [
                        'section_key' => 'analysis',
                        'question_type' => 'mcq',
                        'prompt' => 'Why is repeating-key XOR unsuitable as a replacement for AES-256-GCM?',
                        'config' => ['options' => [
                            'Short repeating keys leak statistical patterns (vulnerable to frequency & known-plaintext attacks) and offer no integrity protection.',
                            'XOR cannot operate on binary bytes.',
                            'XOR is one-way and cannot be reversed even with the key.',
                            'XOR doubles the size of every byte automatically.',
                        ]],
                        'answer_key' => ['correct' => 'Short repeating keys leak statistical patterns (vulnerable to frequency & known-plaintext attacks) and offer no integrity protection.'],
                        'max_marks' => 5,
                        'assessment_category' => AssessmentCategory::WORKSHEET->value,
                    ],
                    [
                        'section_key' => 'evidence',
                        'question_type' => 'evidence_drop',
                        'prompt' => 'Attach the Evidence Card displaying the recovered XOR plaintext.',
                        'config' => ['min_items' => 1],
                        'answer_key' => ['min_items' => 1],
                        'max_marks' => 5,
                        'assessment_category' => AssessmentCategory::EVIDENCE->value,
                    ],
                    [
                        'section_key' => 'interpretation',
                        'question_type' => 'long_text',
                        'prompt' => 'Explain why reversing the order (running XOR before From Hex) fails to recover the plaintext.',
                        'config' => ['min_words' => 10, 'placeholder' => 'Explain operating on ASCII hex characters vs underlying raw bytes...'],
                        'answer_key' => ['keywords' => ['hex', 'byte', 'order', 'ascii', 'raw', 'character', 'decode']],
                        'max_marks' => 5,
                        'assessment_category' => AssessmentCategory::RECOMMENDATIONS->value,
                    ],
                ],
            ],

            // CC-10
            [
                'exercise_code' => 'CC-10',
                'title' => 'Regular Expressions and Data Extraction',
                'slug' => 'cc-10-regular-expressions-and-data-extraction',
                'category' => 'Log & IOC Analysis',
                'difficulty' => 'Intermediate',
                'estimated_minutes' => 40,
                'summary' => 'Extract fictional IPv4 addresses, email addresses, SHA-256 hashes, and event IDs from synthetic security logs while avoiding false-positive matches.',
                'brief' => "Security logs frequently contain noise and malformed strings (`999.999.999.999`, `NOISE-0000`, `deadbeef1234`). Overly broad regular expressions pollute threat intelligence feeds with false positives.\n\nUsing **Synthetic Security Audit Log** (`cc10_security_log`), use **Regular Expression** (presets or custom PCRE patterns) to cleanly extract and capture Evidence Cards for:\n1. Valid **IPv4 addresses** (`192.0.2.15`, `198.51.100.44`, `203.0.113.77` — MUST exclude `999.999.999.999`!).\n2. Valid **Email addresses** (`analyst.ada@greg-corp.example`, `ops.tunde@greg-corp.example`, `audit.amina@partner-lab.test`).\n3. Valid **SHA-256 hashes** (64 hex characters — MUST exclude `deadbeef1234`).\n4. Valid **Event IDs** (`EVT-2026-1001`, `EVT-2026-1002`, `EVT-2026-1003` — MUST exclude `NOISE-0000`).",
                'objectives' => [
                    'Construct precise regular expressions to extract IPs, emails, SHA-256 hashes, and structured event IDs.',
                    'Eliminate false positives and unnecessary noisy matches from security logs.',
                    'Deduplicate extracted indicators cleanly for SIEM ingestion.',
                ],
                'required_operations' => ['regular_expression'],
                'recommended_operations' => ['regular_expression', 'extract_ips', 'extract_emails', 'unique_lines'],
                'approved_datasets' => [
                    [
                        'key' => 'cc10_security_log',
                        'label' => 'Synthetic Security Audit Log',
                        'encoding' => 'utf8',
                        'description' => 'Synthetic SIEM events containing valid RFC 5737 IPs, .example emails, SHA-256 hashes, event IDs, and deliberate distractors.',
                        'content' => $cc10Log,
                    ],
                ],
                'default_recipe' => [],
                'artifacts' => [],
                'expected_outputs' => [
                    'required_dataset_keys' => ['cc10_security_log'],
                    'required_order' => ['regular_expression'],
                    'required_params' => [],
                    'deterministic_checks' => [
                        [
                            'dataset_key' => 'cc10_security_log',
                            'contains_all' => ['192.0.2.15', '198.51.100.44', '203.0.113.77'],
                            'forbidden_substrings' => ['999.999.999.999'],
                            'max_lines' => 4,
                        ],
                        [
                            'dataset_key' => 'cc10_security_log',
                            'contains_all' => ['analyst.ada@greg-corp.example', 'ops.tunde@greg-corp.example', 'audit.amina@partner-lab.test'],
                            'forbidden_substrings' => ['fake_email'],
                            'max_lines' => 4,
                        ],
                        [
                            'dataset_key' => 'cc10_security_log',
                            'contains_all' => [$cc10Hash1, $cc10Hash2],
                            'forbidden_substrings' => ['deadbeef1234'],
                            'max_lines' => 3,
                        ],
                        [
                            'dataset_key' => 'cc10_security_log',
                            'contains_all' => ['EVT-2026-1001', 'EVT-2026-1002', 'EVT-2026-1003'],
                            'forbidden_substrings' => ['NOISE-0000'],
                            'max_lines' => 4,
                        ],
                    ],
                ],
                'rubric_config' => $stdRubric,
                'hints' => [
                    'Hint 1: Drag "Regular Expression" into the recipe and run 4 separate extractions (IPv4, Email, SHA-256, Event ID), clicking "Capture Evidence" after each clean extraction!',
                    'Hint 2: Keep "Deduplicate Matches" checked so duplicate IP 192.0.2.15 appears only once.',
                    'Hint 3: Verify that 999.999.999.999, deadbeef1234, and NOISE-0000 do NOT appear in your extracted outputs.',
                ],
                'instructor_reference_solution' => [
                    'dataset_key' => 'cc10_security_log',
                    'recipe' => [
                        ['op' => 'regular_expression', 'enabled' => true, 'params' => ['preset' => 'ipv4', 'pattern' => '', 'case_insensitive' => true, 'unique' => true]],
                    ],
                    'expected_extractions' => [
                        'ips' => ['192.0.2.15', '198.51.100.44', '203.0.113.77'],
                        'emails' => ['analyst.ada@greg-corp.example', 'ops.tunde@greg-corp.example', 'audit.amina@partner-lab.test'],
                        'hashes' => [$cc10Hash1, $cc10Hash2],
                        'event_ids' => ['EVT-2026-1001', 'EVT-2026-1002', 'EVT-2026-1003'],
                    ],
                    'teaching_notes' => 'Assessment engine explicitly deducts marks if noisy distractors (999.999.999.999, NOISE-0000, deadbeef1234) leak into output.',
                ],
                'questions' => [
                    [
                        'section_key' => 'observations',
                        'question_type' => 'table',
                        'prompt' => 'Record the count of valid unique indicators extracted from the log (excluding distractors).',
                        'config' => [
                            'columns' => ['Indicator Type', 'Valid Unique Count', 'Excluded Distractor'],
                            'rows' => [
                                ['Valid IPv4 Addresses', '', '999.999.999.999'],
                                ['Valid Email Addresses', '', 'fake_email_not_an_email_at_local'],
                                ['SHA-256 Hashes', '', 'deadbeef1234'],
                                ['Event IDs', '', 'NOISE-0000'],
                            ],
                        ],
                        'answer_key' => ['expected_values' => ['3', '2']],
                        'max_marks' => 5,
                        'assessment_category' => AssessmentCategory::WORKSHEET->value,
                    ],
                    [
                        'section_key' => 'analysis',
                        'question_type' => 'mcq',
                        'prompt' => 'Why does a naive regex like `\d+\.\d+\.\d+\.\d+` produce false positives when extracting IPv4 addresses?',
                        'config' => ['options' => [
                            'It matches invalid octets greater than 255 (like 999.999.999.999) and software version numbers.',
                            'It only matches IPv6 addresses.',
                            'It strips dots from domain names.',
                            'It cannot match digits starting with 1 or 2.',
                        ]],
                        'answer_key' => ['correct' => 'It matches invalid octets greater than 255 (like 999.999.999.999) and software version numbers.'],
                        'max_marks' => 5,
                        'assessment_category' => AssessmentCategory::WORKSHEET->value,
                    ],
                    [
                        'section_key' => 'evidence',
                        'question_type' => 'evidence_drop',
                        'prompt' => 'Attach Evidence Cards for all 4 clean regex extractions (IPs, Emails, SHA-256 Hashes, Event IDs).',
                        'config' => ['min_items' => 3],
                        'answer_key' => ['min_items' => 3],
                        'max_marks' => 5,
                        'assessment_category' => AssessmentCategory::EVIDENCE->value,
                    ],
                    [
                        'section_key' => 'interpretation',
                        'question_type' => 'long_text',
                        'prompt' => 'Explain the operational risk of feeding unvalidated, noisy regex matches directly into an automated firewall blocklist.',
                        'config' => ['min_words' => 10, 'placeholder' => 'Discuss false positives, accidental blocking of legitimate hosts, service outage...'],
                        'answer_key' => ['keywords' => ['false', 'block', 'legitimate', 'outage', 'validate', 'noise', 'accurate']],
                        'max_marks' => 5,
                        'assessment_category' => AssessmentCategory::RECOMMENDATIONS->value,
                    ],
                ],
            ],

            // CC-11
            [
                'exercise_code' => 'CC-11',
                'title' => 'Timestamp and Log Analysis',
                'slug' => 'cc-11-timestamp-and-log-analysis',
                'category' => 'Log & IOC Analysis',
                'difficulty' => 'Intermediate',
                'estimated_minutes' => 35,
                'summary' => 'Normalize mixed Unix epoch and multi-timezone security logs into UTC ISO-8601 format and reconstruct the exact chronological incident timeline.',
                'brief' => "During cross-region incident response, logs arrive from gateways using **Unix epoch seconds**, authentication servers in **EST (`-05:00`)**, web servers in **WAT (`+01:00`)**, and firewalls in **UTC (`Z`)**.\n\n1. Select **Multi-Timezone Incident Log** (`cc11_mixed_logs`).\n2. Use **Normalize Timestamps to UTC** (with Chronological Sort enabled) to convert every entry to unified `YYYY-MM-DDTHH:MM:SSZ` UTC format and order the attack sequence accurately.\n3. Capture the normalized timeline as Evidence and reconstruct the 4-stage incident narrative in your worksheet.",
                'objectives' => [
                    'Convert Unix epoch timestamps and regional timezone offsets into UTC ISO-8601.',
                    'Sort multi-source security logs chronologically to prevent false causality.',
                    'Reconstruct a defensible incident response timeline.',
                ],
                'required_operations' => ['normalize_timestamps'],
                'recommended_operations' => ['normalize_timestamps', 'from_unix_timestamp', 'sort_lines'],
                'approved_datasets' => [
                    [
                        'key' => 'cc11_mixed_logs',
                        'label' => 'Multi-Timezone Incident Log',
                        'encoding' => 'utf8',
                        'description' => 'Four unordered log events spanning Unix epoch, -05:00, +01:00, and UTC.',
                        'content' => $cc11RawLog,
                    ],
                ],
                'default_recipe' => [],
                'artifacts' => [],
                'expected_outputs' => [
                    'required_dataset_keys' => ['cc11_mixed_logs'],
                    'required_order' => ['normalize_timestamps'],
                    'required_params' => [
                        ['op' => 'normalize_timestamps', 'param' => 'sort_chronological', 'equals' => '1'],
                    ],
                    'deterministic_checks' => [
                        ['dataset_key' => 'cc11_mixed_logs', 'exact' => $cc11ExpectedTimeline],
                    ],
                ],
                'rubric_config' => $stdRubric,
                'hints' => [
                    'Hint 1: Load "Multi-Timezone Incident Log" and drag "Normalize Timestamps to UTC" into the recipe.',
                    'Hint 2: Ensure "Sort Timeline Chronologically" is checked so EVENT-1 (10:05Z), EVENT-2 (10:15Z), EVENT-3 (10:30Z), and EVENT-4 (10:45Z) align in true order.',
                    'Hint 3: Notice why 11:30+01:00 happened BEFORE 10:45Z (11:30+01:00 equals 10:30Z).',
                ],
                'instructor_reference_solution' => [
                    'dataset_key' => 'cc11_mixed_logs',
                    'recipe' => [
                        ['op' => 'normalize_timestamps', 'enabled' => true, 'params' => ['sort_chronological' => true]],
                    ],
                    'expected_output' => $cc11ExpectedTimeline,
                    'teaching_notes' => 'Verify trainee explains why UTC normalization prevents misordering events across +01:00 / -05:00 / Unix epoch sources.',
                ],
                'questions' => [
                    [
                        'section_key' => 'observations',
                        'question_type' => 'short_text',
                        'prompt' => 'What exact UTC timestamp (ISO-8601) corresponds to Unix epoch 1796205900 (EVENT-1)?',
                        'config' => ['placeholder' => 'YYYY-MM-DDTHH:MM:SSZ'],
                        'answer_key' => ['contains' => '2026-12-02T10:05:00Z'],
                        'max_marks' => 5,
                        'assessment_category' => AssessmentCategory::WORKSHEET->value,
                    ],
                    [
                        'section_key' => 'analysis',
                        'question_type' => 'dropdown',
                        'prompt' => 'Which host logged the THIRD chronological event once normalized to UTC?',
                        'config' => ['options' => ['gw-edge (EVENT-1)', 'auth-01 (EVENT-2)', 'web-dmz (EVENT-3)', 'fw-core (EVENT-4)']],
                        'answer_key' => ['correct' => 'web-dmz (EVENT-3)'],
                        'max_marks' => 5,
                        'assessment_category' => AssessmentCategory::WORKSHEET->value,
                    ],
                    [
                        'section_key' => 'evidence',
                        'question_type' => 'evidence_drop',
                        'prompt' => 'Attach the Evidence Card containing the normalized UTC chronological timeline.',
                        'config' => ['min_items' => 1],
                        'answer_key' => ['min_items' => 1],
                        'max_marks' => 5,
                        'assessment_category' => AssessmentCategory::EVIDENCE->value,
                    ],
                    [
                        'section_key' => 'interpretation',
                        'question_type' => 'long_text',
                        'prompt' => 'Explain why incident response teams standardize all SIEM logs to UTC and NTP-synchronized clocks.',
                        'config' => ['min_words' => 10, 'placeholder' => 'Discuss timezone confusion, daylight saving, accurate causality, forensic admissibility...'],
                        'answer_key' => ['keywords' => ['utc', 'timezone', 'order', 'ntp', 'timeline', 'sync', 'accurate']],
                        'max_marks' => 5,
                        'assessment_category' => AssessmentCategory::RECOMMENDATIONS->value,
                    ],
                ],
            ],

            // CC-12
            [
                'exercise_code' => 'CC-12',
                'title' => 'File Signatures and Data Inspection',
                'slug' => 'cc-12-file-signatures-and-data-inspection',
                'category' => 'Digital Forensics',
                'difficulty' => 'Intermediate',
                'estimated_minutes' => 40,
                'summary' => 'Inspect hexadecimal file dumps and magic byte signatures across harmless local image, text, and document samples to uncover disguised/mismatched file extensions.',
                'brief' => "File extensions (`.jpg`, `.txt`, `.pdf`) can be renamed effortlessly. Digital forensic investigators always inspect **leading hexadecimal magic bytes** to determine true file type.\n\nInspect the harmless local files provided in the Approved Datasets (including `cc12_diagram_icon.png`, `cc12_badge_photo.jpg`, `cc12_policy_brief.pdf`, `cc12_readme_notes.txt`, and the two suspect files **`cc12_suspect_scan.jpg`** and **`cc12_archive_log.txt`**):\n1. Use **To Hexdump** to examine the leading magic bytes.\n2. Use **Detect File Type (Magic Bytes)** (entering the declared filename in the parameter box!) to verify true format and flag mismatched extensions.\n3. Capture Evidence Cards for the disguised files and document your forensic findings.",
                'objectives' => [
                    'Inspect raw binary file headers using canonical hexadecimal dumps.',
                    'Recognize standard PNG (89 50 4E 47), JPEG (FF D8 FF), PDF (25 50 44 46 2D), and ZIP (50 4B 03 04) magic bytes.',
                    'Detect and document file extension spoofing/mismatches safely.',
                ],
                'required_operations' => ['to_hexdump', 'detect_file_type'],
                'recommended_operations' => ['to_hexdump', 'detect_file_type', 'strings'],
                'approved_datasets' => [
                    [
                        'key' => 'cc12_mismatched_jpg',
                        'label' => $samples['cc12_mismatched_jpg']['label'],
                        'encoding' => 'base64',
                        'artifact_key' => 'cc12_mismatched_jpg',
                        'description' => 'Harmless local file named cc12_suspect_scan.jpg — verify its true magic bytes!',
                        'content' => $samples['cc12_mismatched_jpg']['content_base64'],
                    ],
                    [
                        'key' => 'cc12_mismatched_txt',
                        'label' => $samples['cc12_mismatched_txt']['label'],
                        'encoding' => 'base64',
                        'artifact_key' => 'cc12_mismatched_txt',
                        'description' => 'Harmless local file named cc12_archive_log.txt — verify its true magic bytes!',
                        'content' => $samples['cc12_mismatched_txt']['content_base64'],
                    ],
                    [
                        'key' => 'cc12_sample_png',
                        'label' => $samples['cc12_sample_png']['label'],
                        'encoding' => 'base64',
                        'artifact_key' => 'cc12_sample_png',
                        'description' => 'Control PNG image sample.',
                        'content' => $samples['cc12_sample_png']['content_base64'],
                    ],
                    [
                        'key' => 'cc12_sample_jpeg',
                        'label' => $samples['cc12_sample_jpeg']['label'],
                        'encoding' => 'base64',
                        'artifact_key' => 'cc12_sample_jpeg',
                        'description' => 'Control JPEG image sample.',
                        'content' => $samples['cc12_sample_jpeg']['content_base64'],
                    ],
                    [
                        'key' => 'cc12_sample_pdf',
                        'label' => $samples['cc12_sample_pdf']['label'],
                        'encoding' => 'base64',
                        'artifact_key' => 'cc12_sample_pdf',
                        'description' => 'Control PDF document sample.',
                        'content' => $samples['cc12_sample_pdf']['content_base64'],
                    ],
                    [
                        'key' => 'cc12_sample_text',
                        'label' => $samples['cc12_sample_text']['label'],
                        'encoding' => 'utf8',
                        'artifact_key' => 'cc12_sample_text',
                        'description' => 'Control plain text sample.',
                        'content' => $samples['cc12_sample_text']['content_utf8'],
                    ],
                ],
                'default_recipe' => [],
                'artifacts' => [
                    ['key' => 'cc12_mismatched_jpg', 'filename' => $samples['cc12_mismatched_jpg']['filename'], 'size_bytes' => $samples['cc12_mismatched_jpg']['size_bytes']],
                    ['key' => 'cc12_mismatched_txt', 'filename' => $samples['cc12_mismatched_txt']['filename'], 'size_bytes' => $samples['cc12_mismatched_txt']['size_bytes']],
                    ['key' => 'cc12_sample_png', 'filename' => $samples['cc12_sample_png']['filename'], 'size_bytes' => $samples['cc12_sample_png']['size_bytes']],
                    ['key' => 'cc12_sample_jpeg', 'filename' => $samples['cc12_sample_jpeg']['filename'], 'size_bytes' => $samples['cc12_sample_jpeg']['size_bytes']],
                    ['key' => 'cc12_sample_pdf', 'filename' => $samples['cc12_sample_pdf']['filename'], 'size_bytes' => $samples['cc12_sample_pdf']['size_bytes']],
                    ['key' => 'cc12_sample_text', 'filename' => $samples['cc12_sample_text']['filename'], 'size_bytes' => $samples['cc12_sample_text']['size_bytes']],
                ],
                'expected_outputs' => [
                    'required_dataset_keys' => ['cc12_mismatched_jpg', 'cc12_mismatched_txt'],
                    'required_order' => [],
                    'required_params' => [],
                    'deterministic_checks' => [
                        ['dataset_key' => 'cc12_mismatched_jpg', 'contains_all' => ['25 50 44 46']],
                        ['dataset_key' => 'cc12_mismatched_jpg', 'contains_all' => ['PDF Document', 'MISMATCH DETECTED']],
                        ['dataset_key' => 'cc12_mismatched_txt', 'contains_all' => ['ZIP Archive', 'MISMATCH DETECTED']],
                    ],
                ],
                'rubric_config' => $stdRubric,
                'hints' => [
                    'Hint 1: On "cc12_suspect_scan.jpg", run "To Hexdump" (Capture Evidence) to observe "25 50 44 46 2D" (%PDF-).',
                    'Hint 2: Next run "Detect File Type (Magic Bytes)" with Declared Filename = "cc12_suspect_scan.jpg" -> flags MISMATCH DETECTED (actually a PDF).',
                    'Hint 3: Repeat "Detect File Type" on "cc12_archive_log.txt" with Declared Filename = "cc12_archive_log.txt" -> reveals PK.. (50 4B 03 04) ZIP Archive!',
                ],
                'instructor_reference_solution' => [
                    'dataset_key' => 'cc12_mismatched_jpg',
                    'recipe' => [
                        ['op' => 'detect_file_type', 'enabled' => true, 'params' => ['declared_filename' => 'cc12_suspect_scan.jpg']],
                    ],
                    'expected_findings' => [
                        'cc12_suspect_scan.jpg' => 'True type: PDF Document (25 50 44 46 2D)',
                        'cc12_archive_log.txt' => 'True type: ZIP Archive (50 4B 03 04)',
                    ],
                    'teaching_notes' => 'Highlight why content-inspection gateways inspect magic bytes rather than trusting user-supplied filenames.',
                ],
                'questions' => [
                    [
                        'section_key' => 'observations',
                        'question_type' => 'table',
                        'prompt' => 'Document the true file types and leading magic hex bytes for the two disguised files.',
                        'config' => [
                            'columns' => ['Declared Filename', 'Leading Hex Bytes', 'True File Format'],
                            'rows' => [
                                ['cc12_suspect_scan.jpg', '', ''],
                                ['cc12_archive_log.txt', '', ''],
                            ],
                        ],
                        'answer_key' => ['expected_values' => ['25 50 44 46', 'pdf', '50 4b 03 04', 'zip']],
                        'max_marks' => 6,
                        'assessment_category' => AssessmentCategory::WORKSHEET->value,
                    ],
                    [
                        'section_key' => 'analysis',
                        'question_type' => 'matching',
                        'prompt' => 'Match each file format with its hexadecimal magic header.',
                        'config' => [
                            'pairs' => [
                                ['left' => 'PNG Image', 'options' => ['89 50 4E 47', 'FF D8 FF', '25 50 44 46', '50 4B 03 04']],
                                ['left' => 'JPEG Image', 'options' => ['89 50 4E 47', 'FF D8 FF', '25 50 44 46', '50 4B 03 04']],
                                ['left' => 'PDF Document', 'options' => ['89 50 4E 47', 'FF D8 FF', '25 50 44 46', '50 4B 03 04']],
                                ['left' => 'ZIP Archive', 'options' => ['89 50 4E 47', 'FF D8 FF', '25 50 44 46', '50 4B 03 04']],
                            ],
                        ],
                        'answer_key' => [
                            'PNG Image' => '89 50 4E 47',
                            'JPEG Image' => 'FF D8 FF',
                            'PDF Document' => '25 50 44 46',
                            'ZIP Archive' => '50 4B 03 04',
                        ],
                        'max_marks' => 4,
                        'assessment_category' => AssessmentCategory::WORKSHEET->value,
                    ],
                    [
                        'section_key' => 'evidence',
                        'question_type' => 'evidence_drop',
                        'prompt' => 'Attach Evidence Cards showing Hexdump and Magic-Byte mismatch findings.',
                        'config' => ['min_items' => 2],
                        'answer_key' => ['min_items' => 2],
                        'max_marks' => 5,
                        'assessment_category' => AssessmentCategory::EVIDENCE->value,
                    ],
                    [
                        'section_key' => 'interpretation',
                        'question_type' => 'long_text',
                        'prompt' => 'Explain why attackers disguise file extensions and how security controls should validate uploaded or emailed files.',
                        'config' => ['min_words' => 10, 'placeholder' => 'Discuss bypassing naive extension filters, magic byte validation, sandboxing...'],
                        'answer_key' => ['keywords' => ['magic', 'extension', 'filter', 'bypass', 'signature', 'validate', 'content']],
                        'max_marks' => 5,
                        'assessment_category' => AssessmentCategory::RECOMMENDATIONS->value,
                    ],
                ],
            ],

            // CC-13
            [
                'exercise_code' => 'CC-13',
                'title' => 'Email and Header Analysis',
                'slug' => 'cc-13-email-and-header-analysis',
                'category' => 'Email & Threat Intel',
                'difficulty' => 'Intermediate',
                'estimated_minutes' => 40,
                'summary' => 'Analyze synthetic SMTP headers, decode MIME Base64 subjects and Quoted-Printable bodies, extract sending domains/IPs, and identify spoofing indicators.',
                'brief' => "A staff member forwarded a suspicious synthetic email to the Greg & Co. SOC. Your goal is to inspect its raw SMTP headers and encoded MIME components offline.\n\n1. Select **Synthetic Raw Email Headers** (`cc13_raw_email`) and run **Parse Email Headers & MIME** (with MIME decoding enabled) to decode the `=?UTF-8?B?...?=` Subject, verify `From` vs `Return-Path`, inspect SPF/DKIM/DMARC results, and list all domains and relay IPs; capture Evidence.\n2. Select **Quoted-Printable Message Body** (`cc13_qp_body`) and run **From Quoted Printable** to cleanly inspect the embedded lure and reference code; capture Evidence.",
                'objectives' => [
                    'Decode MIME encoded-word headers and Quoted-Printable email content.',
                    'Identify SPF, DKIM, DMARC failures and From/Return-Path domain mismatches.',
                    'Extract fictional relay IPs and spoofed domains for incident response.',
                ],
                'required_operations' => ['parse_email_headers', 'from_quoted_printable'],
                'recommended_operations' => ['parse_email_headers', 'from_quoted_printable', 'extract_domains', 'extract_ips'],
                'approved_datasets' => [
                    [
                        'key' => 'cc13_raw_email',
                        'label' => 'Synthetic Raw Email Headers',
                        'encoding' => 'utf8',
                        'description' => 'Harmless RFC 2606 synthetic phishing email with MIME Base64 subject and failed SPF/DKIM/DMARC.',
                        'content' => $cc13Email,
                    ],
                    [
                        'key' => 'cc13_qp_body',
                        'label' => 'Quoted-Printable Message Body',
                        'encoding' => 'utf8',
                        'description' => 'MIME Quoted-Printable body fragment from the synthetic email.',
                        'content' => $cc13BodyQp,
                    ],
                ],
                'default_recipe' => [],
                'artifacts' => [],
                'expected_outputs' => [
                    'required_dataset_keys' => ['cc13_raw_email', 'cc13_qp_body'],
                    'required_order' => [],
                    'required_params' => [
                        ['op' => 'parse_email_headers', 'param' => 'decode_mime_words', 'equals' => '1'],
                    ],
                    'deterministic_checks' => [
                        ['dataset_key' => 'cc13_raw_email', 'contains_all' => ['URGENT: Payroll Audit Verification Required', 'MISMATCH', 'mail-relay-alert.invalid', '203.0.113.91']],
                        ['dataset_key' => 'cc13_qp_body', 'contains_all' => ['PHISH-SIM-2026-13', 'greg-corp-verify[.]invalid']],
                    ],
                ],
                'rubric_config' => $stdRubric,
                'hints' => [
                    'Hint 1: On "Synthetic Raw Email Headers", apply "Parse Email Headers & MIME" with "Decode MIME" checked and Capture Evidence.',
                    'Hint 2: On "Quoted-Printable Message Body", apply "From Quoted Printable" and Capture Evidence.',
                    'Hint 3: Notice Return-Path uses mail-relay-alert.invalid while Display From pretends to be greg-corp.example.',
                ],
                'instructor_reference_solution' => [
                    'dataset_key' => 'cc13_raw_email',
                    'recipe' => [
                        ['op' => 'parse_email_headers', 'enabled' => true, 'params' => ['decode_mime_words' => true]],
                    ],
                    'secondary_recipe' => [
                        'dataset_key' => 'cc13_qp_body',
                        'recipe' => [
                            ['op' => 'from_quoted_printable', 'enabled' => true, 'params' => []],
                        ],
                    ],
                    'expected_subject' => 'URGENT: Payroll Audit Verification Required',
                    'teaching_notes' => 'Emphasize checking Return-Path, originating Received IP, and SPF/DKIM/DMARC alignment rather than trusting the display From header.',
                ],
                'questions' => [
                    [
                        'section_key' => 'observations',
                        'question_type' => 'short_text',
                        'prompt' => 'What is the decoded Subject line of the synthetic email?',
                        'config' => ['placeholder' => 'Enter decoded MIME subject...'],
                        'answer_key' => ['contains' => 'Payroll Audit Verification Required'],
                        'max_marks' => 5,
                        'assessment_category' => AssessmentCategory::WORKSHEET->value,
                    ],
                    [
                        'section_key' => 'analysis',
                        'question_type' => 'short_text',
                        'prompt' => 'What originating external relay IP and Return-Path domain actually sent the message?',
                        'config' => ['placeholder' => 'e.g., 203.0.113.91 / mail-relay-alert.invalid'],
                        'answer_key' => ['contains' => '203.0.113.91'],
                        'max_marks' => 5,
                        'assessment_category' => AssessmentCategory::WORKSHEET->value,
                    ],
                    [
                        'section_key' => 'evidence',
                        'question_type' => 'evidence_drop',
                        'prompt' => 'Attach Evidence Cards for both Header Analysis and Quoted-Printable body decoding.',
                        'config' => ['min_items' => 2],
                        'answer_key' => ['min_items' => 2],
                        'max_marks' => 5,
                        'assessment_category' => AssessmentCategory::EVIDENCE->value,
                    ],
                    [
                        'section_key' => 'interpretation',
                        'question_type' => 'long_text',
                        'prompt' => 'Summarize the concrete forensic indicators proving this message is spoofed and recommend email gateway mitigations.',
                        'config' => ['min_words' => 12, 'placeholder' => 'Mention SPF/DKIM/DMARC fail, Return-Path mismatch, reject policy, defanged URL...'],
                        'answer_key' => ['keywords' => ['spf', 'dkim', 'dmarc', 'return-path', 'spoof', 'mismatch', 'reject']],
                        'max_marks' => 5,
                        'assessment_category' => AssessmentCategory::RECOMMENDATIONS->value,
                    ],
                ],
            ],

            // CC-14
            [
                'exercise_code' => 'CC-14',
                'title' => 'Multistage Data Transformation',
                'slug' => 'cc-14-multistage-data-transformation',
                'category' => 'Advanced Pipelines',
                'difficulty' => 'Advanced',
                'estimated_minutes' => 45,
                'summary' => 'Unwrap a 4-layer encoded, compressed, and XOR-masked fictional payload by constructing the exact reverse transformation pipeline and documenting each stage.',
                'brief' => "Real-world investigations frequently uncover multi-layered artifacts wrapped in sequential transformations. You have been given a harmless 4-stage synthetic blob (`cc14_multistage_blob`) created using:\n\n1. Inner XOR mask with UTF-8 key `{$cc14Key}`\n2. Gzip compression\n3. Base64 encoding\n4. Outer Hexadecimal encoding\n\nConstruct the **exact reverse 4-operation CyberChef pipeline** in the right sequence (`From Hex` -> `From Base64` -> `Gunzip` -> `XOR`), verify every intermediate step in the Step Trace panel, capture Evidence, and explain the role of each stage.",
                'objectives' => [
                    'Determine the exact inverse operation sequence for a 4-stage encoded/compressed payload.',
                    'Inspect intermediate step outputs to validate each layer before proceeding.',
                    'Explain how order sensitivity impacts multistage decoding pipelines.',
                ],
                'required_operations' => ['from_hex', 'from_base64', 'gunzip', 'xor'],
                'recommended_operations' => ['from_hex', 'from_base64', 'gunzip', 'xor'],
                'approved_datasets' => [
                    [
                        'key' => 'cc14_multistage_blob',
                        'label' => '4-Stage Wrapped Synthetic Payload',
                        'encoding' => 'utf8',
                        'description' => 'Harmless payload wrapped via XOR(STAGE14) -> Gzip -> Base64 -> Hex.',
                        'content' => $cc14Encoded,
                    ],
                ],
                'default_recipe' => [],
                'artifacts' => [],
                'expected_outputs' => [
                    'required_dataset_keys' => ['cc14_multistage_blob'],
                    'required_order' => ['from_hex', 'from_base64', 'gunzip', 'xor'],
                    'required_params' => [
                        ['op' => 'xor', 'param' => 'key', 'equals' => $cc14Key],
                    ],
                    'deterministic_checks' => [
                        ['dataset_key' => 'cc14_multistage_blob', 'exact' => $cc14Plain],
                    ],
                ],
                'rubric_config' => $stdRubric,
                'hints' => [
                    'Hint 1: Always peel layers from OUTSIDE to INSIDE (LIFO — Last-In, First-Out).',
                    'Hint 2: Outer layer is Hex -> start with "From Hex", followed by "From Base64", then "Gunzip".',
                    'Hint 3: Final step is "XOR" with UTF-8 Key = "STAGE14". Look for MULTISTAGE_SUCCESS_2026 in the output!',
                ],
                'instructor_reference_solution' => [
                    'dataset_key' => 'cc14_multistage_blob',
                    'recipe' => [
                        ['op' => 'from_hex', 'enabled' => true, 'params' => ['delimiter' => 'auto']],
                        ['op' => 'from_base64', 'enabled' => true, 'params' => ['alphabet' => 'standard', 'strict' => false]],
                        ['op' => 'gunzip', 'enabled' => true, 'params' => []],
                        ['op' => 'xor', 'enabled' => true, 'params' => ['key' => $cc14Key, 'key_encoding' => 'utf8']],
                    ],
                    'expected_output' => $cc14Plain,
                    'teaching_notes' => 'Have trainees inspect step 2 (Gzip magic bytes 1F 8B 08 after From Base64) to see how magic bytes guide the next operation choice.',
                ],
                'questions' => [
                    [
                        'section_key' => 'observations',
                        'question_type' => 'short_text',
                        'prompt' => 'What fictional IOC IP address and domain were revealed inside the final unwrapped payload?',
                        'config' => ['placeholder' => 'e.g., 203.0.113.140 / beacon.training-soc.example'],
                        'answer_key' => ['contains' => '203.0.113.140'],
                        'max_marks' => 5,
                        'assessment_category' => AssessmentCategory::WORKSHEET->value,
                    ],
                    [
                        'section_key' => 'analysis',
                        'question_type' => 'mcq',
                        'prompt' => 'After applying From Hex and From Base64, which leading magic bytes confirm that the next required step is Gunzip?',
                        'config' => ['options' => [
                            '1F 8B 08 (GZIP header)',
                            '89 50 4E 47 (PNG header)',
                            '25 50 44 46 (PDF header)',
                            'FF D8 FF (JPEG header)',
                        ]],
                        'answer_key' => ['correct' => '1F 8B 08 (GZIP header)'],
                        'max_marks' => 5,
                        'assessment_category' => AssessmentCategory::WORKSHEET->value,
                    ],
                    [
                        'section_key' => 'evidence',
                        'question_type' => 'evidence_drop',
                        'prompt' => 'Attach the Evidence Card showing the completed 4-stage pipeline and recovered plaintext.',
                        'config' => ['min_items' => 1],
                        'answer_key' => ['min_items' => 1],
                        'max_marks' => 5,
                        'assessment_category' => AssessmentCategory::EVIDENCE->value,
                    ],
                    [
                        'section_key' => 'interpretation',
                        'question_type' => 'long_text',
                        'prompt' => 'Explain the purpose of each of the 4 stages in your reverse pipeline and why reversing them in LIFO order is mandatory.',
                        'config' => ['min_words' => 15, 'placeholder' => 'Explain Stage 1 From Hex, Stage 2 From Base64, Stage 3 Gunzip, Stage 4 XOR...'],
                        'answer_key' => ['keywords' => ['hex', 'base64', 'gunzip', 'xor', 'order', 'reverse', 'layer']],
                        'max_marks' => 5,
                        'assessment_category' => AssessmentCategory::RECOMMENDATIONS->value,
                    ],
                ],
            ],

            // CC-15
            [
                'exercise_code' => 'CC-15',
                'title' => 'Integrated CyberChef Forensic Assessment',
                'slug' => 'cc-15-integrated-cyberchef-forensic-assessment',
                'category' => 'Capstone Assessment',
                'difficulty' => 'Advanced',
                'estimated_minutes' => 60,
                'summary' => 'Comprehensive forensic capstone combining multi-stage decoding, file integrity verification, timezone log normalization, and disguised file signature inspection into a formal investigation report.',
                'brief' => "### INCIDENT BRIEF — CASE `GCH-IR-2026-CC15`\nAn integrity monitor flagged an unauthorized configuration change on `srv-audit.greg-corp.example`. Four harmless synthetic artifacts have been placed into your Approved Datasets:\n\n1. **Encoded Analyst Finding (`cc15_encoded_note`):** Base64 + Gzip encoded triage note — decode via `From Base64` -> `Gunzip`.\n2. **Multi-Timezone Incident Logs (`cc15_incident_logs`):** Mixed Unix epoch, `+01:00`, and `-05:00` events — normalize via `Normalize Timestamps to UTC`.\n3. **Configuration Integrity Files (`cc15_config_recovered` vs trusted baseline SHA-256 `{$samples['cc15_config_baseline']['sha256']}`):** Verify integrity via `SHA2 (SHA-256)` -> `Compare Checksum`.\n4. **Suspect Attachment (`cc15_invoice_preview.txt`):** Inspect true magic bytes via `Detect File Type (Magic Bytes)` with declared filename `cc15_invoice_preview.txt`.\n\n**Note:** This capstone uses an **exercise-specific forensic rubric** (10 Input / 15 Operations / 20 Recipe Construction / 30 Output Accuracy / 25 Forensic Report). Capture Evidence Cards for EVERY artifact and complete your formal investigation report.",
                'objectives' => [
                    'Decode compressed/encoded incident notes accurately in a multi-stage pipeline.',
                    'Normalize multi-timezone logs to UTC to establish exact incident chronology.',
                    'Verify configuration file integrity against trusted SHA-256 references.',
                    'Detect disguised file extensions via magic bytes and produce a cohesive forensic report.',
                ],
                'required_operations' => ['from_base64', 'gunzip', 'normalize_timestamps', 'sha256', 'hash_compare', 'detect_file_type'],
                'recommended_operations' => ['from_base64', 'gunzip', 'normalize_timestamps', 'sha256', 'hash_compare', 'detect_file_type', 'to_hexdump'],
                'approved_datasets' => [
                    [
                        'key' => 'cc15_encoded_note',
                        'label' => '1. Encoded Triage Note (Base64+Gzip)',
                        'encoding' => 'utf8',
                        'description' => 'Encoded incident summary recovered from triage archive.',
                        'content' => $cc15EncodedNote,
                    ],
                    [
                        'key' => 'cc15_incident_logs',
                        'label' => '2. Multi-Timezone Incident Logs',
                        'encoding' => 'utf8',
                        'description' => 'Three unordered multi-timezone logs for timeline reconstruction.',
                        'content' => $cc15IncidentLog,
                    ],
                    [
                        'key' => 'cc15_config_recovered',
                        'label' => '3. '.$samples['cc15_config_recovered']['label'],
                        'encoding' => 'utf8',
                        'artifact_key' => 'cc15_config_recovered',
                        'description' => 'Recovered server configuration — compare against trusted baseline SHA-256.',
                        'content' => $samples['cc15_config_recovered']['content_utf8'],
                    ],
                    [
                        'key' => 'cc15_benign_attachment',
                        'label' => '4. '.$samples['cc15_benign_attachment']['label'],
                        'encoding' => 'base64',
                        'artifact_key' => 'cc15_benign_attachment',
                        'description' => 'Benign suspect file declared as .txt — verify magic bytes!',
                        'content' => $samples['cc15_benign_attachment']['content_base64'],
                    ],
                ],
                'default_recipe' => [],
                'artifacts' => [
                    ['key' => 'cc15_config_baseline', 'filename' => $samples['cc15_config_baseline']['filename'], 'size_bytes' => $samples['cc15_config_baseline']['size_bytes']],
                    ['key' => 'cc15_config_recovered', 'filename' => $samples['cc15_config_recovered']['filename'], 'size_bytes' => $samples['cc15_config_recovered']['size_bytes']],
                    ['key' => 'cc15_benign_attachment', 'filename' => $samples['cc15_benign_attachment']['filename'], 'size_bytes' => $samples['cc15_benign_attachment']['size_bytes']],
                ],
                'expected_outputs' => [
                    'required_dataset_keys' => ['cc15_encoded_note', 'cc15_incident_logs', 'cc15_config_recovered', 'cc15_benign_attachment'],
                    'required_order' => ['from_base64', 'gunzip'],
                    'required_params' => [
                        ['op' => 'hash_compare', 'param' => 'expected_hash', 'equals' => $samples['cc15_config_baseline']['sha256']],
                    ],
                    'deterministic_checks' => [
                        ['dataset_key' => 'cc15_encoded_note', 'contains_all' => ['INCIDENT_CC15_FINDING', '203.0.113.215', '8443']],
                        ['dataset_key' => 'cc15_incident_logs', 'contains_all' => ['2026-12-03T14:20:00Z', 'EVT-2026-9001', 'EVT-2026-9002', 'EVT-2026-9003']],
                        ['dataset_key' => 'cc15_config_recovered', 'contains_all' => ['MISMATCH — FILE ALTERED']],
                        ['dataset_key' => 'cc15_benign_attachment', 'contains_all' => ['PNG Image', 'MISMATCH DETECTED']],
                    ],
                ],
                'rubric_config' => $cc15CustomRubric,
                'hints' => [
                    'Hint 1: Work through all 4 datasets in order and click "Capture Evidence" after each verified recipe so all 4 checks are recorded!',
                    'Hint 2: Dataset 1 -> From Base64 + Gunzip. Dataset 2 -> Normalize Timestamps to UTC (chronological).',
                    'Hint 3: Dataset 3 -> SHA2 (SHA-256) + Compare Checksum (trusted baseline hash from scenario). Dataset 4 -> Detect File Type with Declared Filename = cc15_invoice_preview.txt.',
                ],
                'instructor_reference_solution' => [
                    'dataset_key' => 'cc15_encoded_note',
                    'recipe' => [
                        ['op' => 'from_base64', 'enabled' => true, 'params' => ['alphabet' => 'standard']],
                        ['op' => 'gunzip', 'enabled' => true, 'params' => []],
                    ],
                    'full_forensic_findings' => [
                        'decoded_note' => $cc15SecretNote,
                        'baseline_sha256' => $samples['cc15_config_baseline']['sha256'],
                        'recovered_sha256' => $samples['cc15_config_recovered']['sha256'],
                        'config_change' => 'Approved-Port altered from 443 to 8443',
                        'timeline_utc' => '14:20:00Z EVT-2026-9001 -> 14:25:00Z EVT-2026-9002 -> 14:30:00Z EVT-2026-9003',
                        'disguised_file' => 'cc15_invoice_preview.txt is actually a PNG Image (89 50 4E 47)',
                    ],
                    'teaching_notes' => 'Evaluate completeness across all 4 evidence artifacts and clarity of executive containment recommendations.',
                ],
                'questions' => [
                    [
                        'section_key' => 'observations',
                        'question_type' => 'table',
                        'prompt' => 'Complete the Forensic Evidence Matrix for Incident GCH-IR-2026-CC15.',
                        'config' => [
                            'columns' => ['Artifact', 'Key Finding / Verdict'],
                            'rows' => [
                                ['Source Attacker IP', ''],
                                ['Unauthorized Port Change', ''],
                                ['Initial Access UTC Time (EVT-2026-9001)', ''],
                                ['True Format of cc15_invoice_preview.txt', ''],
                            ],
                        ],
                        'answer_key' => ['expected_values' => ['203.0.113.215', '8443', '14:20:00Z', 'png']],
                        'max_marks' => 8,
                        'assessment_category' => AssessmentCategory::WORKSHEET->value,
                    ],
                    [
                        'section_key' => 'analysis',
                        'question_type' => 'mcq',
                        'prompt' => 'What was the exact chronological sequence of events in UTC?',
                        'config' => ['options' => [
                            'EVT-2026-9001 (14:20Z) -> EVT-2026-9002 (14:25Z) -> EVT-2026-9003 (14:30Z)',
                            'EVT-2026-9003 (09:30) -> EVT-2026-9002 (15:25) -> EVT-2026-9001 (Epoch)',
                            'EVT-2026-9002 -> EVT-2026-9001 -> EVT-2026-9003',
                            'All three events occurred at the same second.',
                        ]],
                        'answer_key' => ['correct' => 'EVT-2026-9001 (14:20Z) -> EVT-2026-9002 (14:25Z) -> EVT-2026-9003 (14:30Z)'],
                        'max_marks' => 4,
                        'assessment_category' => AssessmentCategory::WORKSHEET->value,
                    ],
                    [
                        'section_key' => 'evidence',
                        'question_type' => 'evidence_drop',
                        'prompt' => 'Attach all 4 verified CyberChef Evidence Cards (Decoded Note, UTC Timeline, SHA-256 Mismatch, and PNG Magic-Byte Mismatch).',
                        'config' => ['min_items' => 4],
                        'answer_key' => ['min_items' => 4],
                        'max_marks' => 6,
                        'assessment_category' => AssessmentCategory::EVIDENCE->value,
                    ],
                    [
                        'section_key' => 'interpretation',
                        'question_type' => 'long_text',
                        'prompt' => 'Produce your Incident Investigation Report summarizing root cause, compromised integrity, timeline chronology, and prioritized containment/remediation actions.',
                        'config' => ['min_words' => 20, 'placeholder' => 'Summarize source IP 203.0.113.215, unauthorized port 8443 edit, hash mismatch, disguised PNG, firewall block & credential rotation...'],
                        'answer_key' => ['keywords' => ['203.0.113.215', '8443', 'hash', 'png', 'block', 'restore', 'utc', 'rotate']],
                        'max_marks' => 7,
                        'assessment_category' => AssessmentCategory::RECOMMENDATIONS->value,
                    ],
                ],
            ],
        ];
    }
}
