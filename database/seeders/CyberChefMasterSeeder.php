<?php

namespace Database\Seeders;

use App\Models\Cohort;
use App\Models\Course;
use App\Models\CyberChef\CyberChefDataset;
use App\Models\CyberChef\CyberChefExerciseAssignment;
use App\Models\CyberChef\CyberChefExerciseVersion;
use App\Models\CyberChef\CyberChefOperationPolicy;
use App\Models\CyberChef\CyberChefRecipeTemplate;
use App\Models\CyberChefExercise;
use Illuminate\Database\Seeder;

class CyberChefMasterSeeder extends Seeder
{
    /**
     * Mandatory network-enabled operations permanently blocked across all offline training policies.
     *
     * @var array<int, string>
     */
    public const BLOCKED_NETWORK_OPERATIONS = [
        'HTTP Request',
        'DNS over HTTPS',
        'Show on Map',
        'Resolve DNS',
        'http_request',
        'dns_over_https',
        'show_on_map',
    ];

    public function run(): void
    {
        // 1. Seed 5 Operation Policies (all enforce offline network-op blocking + size/step/timeout safeguards)
        $policies = [
            [
                'code' => 'POL-OFFLINE-DEFAULT',
                'name' => 'Standard Offline CyberChef Sandbox',
                'description' => 'All offline data, encoding, hashing, encryption, compression, forensics, and parsing operations permitted; all network-enabled operations strictly blocked by CSP and runtime policy.',
                'permitted_categories_json' => ['Data format', 'Encryption / Encoding', 'Hashing', 'Extractors', 'Date / Time', 'Compression', 'Forensics', 'Utils', 'Parsing'],
                'permitted_operations_json' => null,
                'blocked_operations_json' => self::BLOCKED_NETWORK_OPERATIONS,
                'max_file_size_kb' => 1024,
                'max_recipe_steps' => 25,
                'timeout_ms' => 10000,
                'allow_auto_bake' => true,
                'is_default' => true,
            ],
            [
                'code' => 'POL-ENCODING',
                'name' => 'Data Encoding & Decoding Track Policy',
                'description' => 'Focused policy for Base64, Hex, Binary, Decimal, URL encoding/decoding, and multi-stage data representations.',
                'permitted_categories_json' => ['Data format', 'URL', 'Utils'],
                'permitted_operations_json' => ['To Base64', 'From Base64', 'To Hex', 'From Hex', 'To Binary', 'From Binary', 'To Decimal', 'From Decimal', 'URL Encode', 'URL Decode', 'Defang URL', 'To Hexdump', 'From Hexdump', 'Gunzip', 'Gzip'],
                'blocked_operations_json' => self::BLOCKED_NETWORK_OPERATIONS,
                'max_file_size_kb' => 512,
                'max_recipe_steps' => 15,
                'timeout_ms' => 8000,
                'allow_auto_bake' => true,
                'is_default' => false,
            ],
            [
                'code' => 'POL-CRYPTO',
                'name' => 'Cryptography & Hashing Track Policy',
                'description' => 'Permits hashing, HMAC, AES-GCM, XOR analysis, and checksum verification for defensive cryptography training.',
                'permitted_categories_json' => ['Encryption / Encoding', 'Hashing', 'Data format'],
                'permitted_operations_json' => ['MD5', 'SHA2', 'HMAC', 'AES Encrypt', 'AES Decrypt', 'XOR', 'From Hex', 'To Hex', 'From Base64', 'To Base64', 'ROT13'],
                'blocked_operations_json' => self::BLOCKED_NETWORK_OPERATIONS,
                'max_file_size_kb' => 512,
                'max_recipe_steps' => 15,
                'timeout_ms' => 8000,
                'allow_auto_bake' => true,
                'is_default' => false,
            ],
            [
                'code' => 'POL-FORENSICS',
                'name' => 'Digital Forensics & DFIR Track Policy',
                'description' => 'Permits magic-byte inspection, hexdump, EXIF/metadata review, strings extraction, timestamp normalization, and archive decoding.',
                'permitted_categories_json' => ['Forensics', 'Data format', 'Hashing', 'Date / Time', 'Extractors', 'Compression'],
                'permitted_operations_json' => ['Detect File Type', 'Extract EXIF', 'Strings', 'To Hexdump', 'SHA2', 'From UNIX Timestamp', 'Gunzip', 'Regular Expression', 'From Base64', 'From Hex'],
                'blocked_operations_json' => self::BLOCKED_NETWORK_OPERATIONS,
                'max_file_size_kb' => 2048,
                'max_recipe_steps' => 20,
                'timeout_ms' => 10000,
                'allow_auto_bake' => true,
                'is_default' => false,
            ],
            [
                'code' => 'POL-THREAT-INTEL',
                'name' => 'Threat Intelligence & SOC Triage Policy',
                'description' => 'Permits IOC extraction, URL/IP defanging, email header parsing, regex filtering, and obfuscated indicator decoding with zero external lookups.',
                'permitted_categories_json' => ['Extractors', 'Networking', 'Data format', 'Date / Time', 'Hashing'],
                'permitted_operations_json' => ['Extract IP addresses', 'Extract URLs', 'Extract email addresses', 'Defang URL', 'Defang IP Addresses', 'URL Decode', 'From Base64', 'From Hex', 'XOR', 'Regular Expression', 'SHA2', 'From Quoted Printable'],
                'blocked_operations_json' => self::BLOCKED_NETWORK_OPERATIONS,
                'max_file_size_kb' => 1024,
                'max_recipe_steps' => 20,
                'timeout_ms' => 10000,
                'allow_auto_bake' => true,
                'is_default' => false,
            ],
        ];

        $policyMap = [];
        foreach ($policies as $pol) {
            $policyMap[$pol['code']] = CyberChefOperationPolicy::updateOrCreate(
                ['code' => $pol['code']],
                $pol
            );
        }

        // 2. Seed 10 Cross-Module Approved Harmless Training Datasets (RFC 5737 / RFC 2606 / Fictional Only)
        $datasets = [
            [
                'dataset_uid' => 'DS-INT-01',
                'title' => 'Approved Policy Baseline for SHA-256 File Integrity Verification',
                'domain' => 'Cryptography and Hashing',
                'source_module' => 'file_integrity_lab',
                'source_lab_code' => 'CC-07',
                'description' => 'Harmless Greg & Co. firewall baseline manifest used to compute and verify SHA-256 cryptographic digests.',
                'sample_data' => "GREG-POLICY-MANIFEST-V2\nHOST=fw-perimeter.greg-hub.example\nZONE=DMZ-192.0.2.0/24\nSSH_ALLOW=198.51.100.10\nTLS_MIN=1.3\nSTATUS=APPROVED_BASELINE",
                'recommended_operations_json' => ['SHA2', 'MD5'],
            ],
            [
                'dataset_uid' => 'DS-CRY-01',
                'title' => 'Hex-Encoded Training Message for XOR & Encoding Comparison',
                'domain' => 'Cryptography and Hashing',
                'source_module' => 'cryptography_lab',
                'source_lab_code' => 'CC-09',
                'description' => 'Demonstrates why single-byte XOR obfuscation (key 0x2A) is trivially reversible compared to AES-256-GCM.',
                'sample_data' => '6d 78 6f 6d 07 79 6b 6c 6f 07 7e 78 6b 63 64 63 64 6d 07 7a 6b 73 66 65 6b 6e',
                'recommended_operations_json' => ['From Hex', 'XOR'],
            ],
            [
                'dataset_uid' => 'DS-PHI-01',
                'title' => 'Synthetic Phishing Email Headers & Quoted-Printable Body (LAB-05)',
                'domain' => 'Threat Intelligence Analysis',
                'source_module' => 'phishing_investigation',
                'source_lab_code' => 'LAB-05',
                'description' => 'Fictional spoofed payroll notice containing SPF softfail, DKIM fail, and encoded RFC 2606 verification link.',
                'sample_data' => "Return-Path: <billing-alert@mail-verify.invalid>\nReceived: from relay99.untrusted-node.invalid (203.0.113.77)\nAuthentication-Results: mx.greg-hub.example; spf=fail smtp.mailfrom=mail-verify.invalid; dkim=fail; dmarc=fail\nFrom: \"Finance Desk\" <payroll@greg-hub.example>\nSubject: Urgent Payroll Verification\nContent-Transfer-Encoding: quoted-printable\n\nPlease review invoice at hxxps://login-check.greg-verify.invalid/auth?ref=3DaHR0cHM6Ly9wb3J0YWwuZ3JlZy1odWIuZXhhbXBsZS90cmFpbmluZw==",
                'recommended_operations_json' => ['From Quoted Printable', 'Extract URLs', 'Defang URL', 'From Base64'],
            ],
            [
                'dataset_uid' => 'DS-URL-01',
                'title' => 'Percent-Encoded Suspicious Redirect URL (Safe .invalid Domain)',
                'domain' => 'Data Encoding and Decoding',
                'source_module' => 'suspicious_url_lab',
                'source_lab_code' => 'CC-05',
                'description' => 'Harmless double-encoded RFC 2606 URL for offline URL decoding and analyst-safe defanging without ever visiting the URL.',
                'sample_data' => 'https%3A%2F%2Fauth-portal.training-demo.invalid%2Fredirect%3Fnext%3Dhttps%253A%252F%252Fdocs.greg-hub.example%252Fverify%26token%3DZ3JlZy10cmFpbmluZy11cmwtZGVjb2Rl',
                'recommended_operations_json' => ['URL Decode', 'Defang URL', 'From Base64'],
            ],
            [
                'dataset_uid' => 'DS-IOC-01',
                'title' => 'Fictional Threat Intelligence Telemetry Feed (LAB-42)',
                'domain' => 'Threat Intelligence Analysis',
                'source_module' => 'threat_intelligence_lab',
                'source_lab_code' => 'LAB-42',
                'description' => 'Synthetic RFC 5737/2606 telemetry snippet containing IPv4 indicators, SHA-256 hashes, and Base64-encoded C2 beacon metadata.',
                'sample_data' => "[2026-11-12T08:14:22Z] ALERT src=198.51.100.44 dst=203.0.113.91 host=beacon-alpha.sim-threat.invalid hash=e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855\n[2026-11-12T08:15:09Z] PAYLOAD=R1JFRy1USVAtSU9DLVZFUlNJT04tMjAyNiB8IFJDPTIwMy4wLjExMy45MSB8IFRBQ1RJQz1UQTEx\n[2026-11-12T08:16:00Z] CONTACT=soc-training@greg-hub.example",
                'recommended_operations_json' => ['Extract IP addresses', 'Defang IP Addresses', 'Regular Expression', 'From Base64'],
            ],
            [
                'dataset_uid' => 'DS-META-01',
                'title' => 'Hex-Dumped File Header Signature & Trailing Metadata (LAB-45 / CC-12)',
                'domain' => 'Digital Forensics',
                'source_module' => 'file_metadata_lab',
                'source_lab_code' => 'LAB-45',
                'description' => 'Synthetic PNG magic bytes (89 50 4E 47 0D 0A 1A 0A) with benign training comment appended after IEND chunk for signature verification.',
                'sample_data' => '89 50 4e 47 0d 0a 1a 0a 00 00 00 0d 49 48 44 52 00 00 00 01 00 00 00 01 08 02 00 00 00 90 77 53 de 00 00 00 00 49 45 4e 44 ae 42 60 82 47 52 45 47 2d 54 52 41 49 4e 49 4e 47 2d 4d 45 54 41 44 41 54 41',
                'recommended_operations_json' => ['From Hex', 'Detect File Type', 'Strings', 'To Hexdump'],
            ],
            [
                'dataset_uid' => 'DS-DFIR-01',
                'title' => 'Multi-Timezone Forensic Audit Log with UNIX Epochs (CC-11)',
                'domain' => 'Digital Forensics',
                'source_module' => 'digital_forensics_lab',
                'source_lab_code' => 'CC-11',
                'description' => 'Synthetic authentication and file-access timeline containing UNIX epoch timestamps for chronological reconstruction.',
                'sample_data' => "1762934400 | host=ws-acct-04.greg-hub.example | event=LOGIN_SUCCESS | user=trainee_analyst\n1762934525 | host=srv-app-01.greg-hub.example | event=ARCHIVE_CREATED | file=quarterly_demo.zip\n1762934610 | host=fw-edge-01.greg-hub.example | event=POLICY_BLOCK | dst=203.0.113.55",
                'recommended_operations_json' => ['From UNIX Timestamp', 'Regular Expression', 'Extract IP addresses'],
            ],
            [
                'dataset_uid' => 'DS-SOC-01',
                'title' => 'Virtual SOC Alert Encoded Command Telemetry (SOC-01)',
                'domain' => 'Threat Intelligence Analysis',
                'source_module' => 'virtual_soc',
                'source_lab_code' => 'SOC-01',
                'description' => 'Harmless Base64-encoded diagnostic script string captured in a simulated Virtual SOC endpoint alert.',
                'sample_data' => 'R1JFRy1TT0MtVEVMRU1FVFJZOiBhbmFseXN0IHZlcmlmaWVkIGJlbm9pZ24gc2ltdWxhdGVkIGNvbW1hbmQgZnJvbSAxOTIuMC4yLjQw',
                'recommended_operations_json' => ['From Base64', 'Extract IP addresses', 'SHA2'],
            ],
            [
                'dataset_uid' => 'DS-LMS-01',
                'title' => 'LMS Foundations Base64 & Hex Demonstration Input',
                'domain' => 'Data Encoding and Decoding',
                'source_module' => 'lms_lesson',
                'source_lab_code' => 'CC-02',
                'description' => 'Classroom demonstration snippet proving that Base64 is reversible encoding rather than cryptographic encryption.',
                'sample_data' => 'R3JlZyAmIENvLiBDeWJlckxhYjogQmFzZTY0IGlzIGVuY29kaW5nLCBOT1QgZW5jcnlwdGlvbiE=',
                'recommended_operations_json' => ['From Base64', 'To Hex'],
            ],
            [
                'dataset_uid' => 'DS-EXM-01',
                'title' => 'Examination Centre Sample Verification Artifact (Safe Practice)',
                'domain' => 'Digital Forensics',
                'source_module' => 'examination_centre',
                'source_lab_code' => 'CC-14',
                'description' => 'Two-stage Hex + Base64 practice payload matching the Examination Centre CyberChef verification workflow.',
                'sample_data' => '52 33 4a 6c 5a 79 42 46 65 47 46 74 49 46 42 79 59 57 4e 30 61 57 4e 6c 49 46 5a 6c 63 6d 6c 6d 61 57 56 6b',
                'recommended_operations_json' => ['From Hex', 'From Base64', 'SHA2'],
            ],
        ];

        $datasetMap = [];
        foreach ($datasets as $ds) {
            $datasetMap[$ds['dataset_uid']] = CyberChefDataset::updateOrCreate(
                ['dataset_uid' => $ds['dataset_uid']],
                [
                    ...$ds,
                    'content_type' => 'text/plain',
                    'encoding' => 'utf8',
                    'sha256_hash' => hash('sha256', $ds['sample_data']),
                    'is_harmless_verified' => true,
                    'is_published' => true,
                ]
            );
        }

        // 3. Seed 12 Curated Recipe Library Templates across all 4 Domain Tracks
        $templates = [
            [
                'template_code' => 'TPL-ENC-01',
                'title' => 'Base64 Safe Decode & Verification',
                'category' => 'Data Encoding and Decoding',
                'difficulty' => 'Foundation',
                'description' => 'Decodes a standard Base64 payload to UTF-8 text to demonstrate reversible encoding.',
                'learning_notes' => 'Never use Base64 to protect passwords or sensitive credentials; anyone can reverse it without a key.',
                'recipe_json' => [['op' => 'From Base64', 'args' => ['A-Za-z0-9+/=', true, false]]],
                'dataset_uid' => 'DS-LMS-01',
            ],
            [
                'template_code' => 'TPL-ENC-02',
                'title' => 'Hex to ASCII Text Conversion',
                'category' => 'Data Encoding and Decoding',
                'difficulty' => 'Foundation',
                'description' => 'Converts space-delimited hexadecimal bytes into readable ASCII characters.',
                'learning_notes' => 'Hexadecimal represents each byte as two hex digits (00-FF), useful for packet and header inspection.',
                'recipe_json' => [['op' => 'From Hex', 'args' => ['Auto']]],
                'dataset_uid' => 'DS-EXM-01',
            ],
            [
                'template_code' => 'TPL-ENC-03',
                'title' => 'URL Decode & Safe Defang Pipeline',
                'category' => 'Data Encoding and Decoding',
                'difficulty' => 'Foundation',
                'description' => 'Decodes percent-encoded URLs and immediately defangs the scheme/dots for safe incident reports.',
                'learning_notes' => 'Always defang suspicious URLs (hxxps://, [.]) before pasting into tickets or reports.',
                'recipe_json' => [
                    ['op' => 'URL Decode', 'args' => []],
                    ['op' => 'Defang URL', 'args' => [true, true, true, 'Valid domains and full URLs']],
                ],
                'dataset_uid' => 'DS-URL-01',
            ],
            [
                'template_code' => 'TPL-ENC-04',
                'title' => 'Two-Stage Hex → Base64 Decode',
                'category' => 'Data Encoding and Decoding',
                'difficulty' => 'Intermediate',
                'description' => 'Demonstrates LIFO (last-in, first-out) unwrapping of nested Hex and Base64 encodings.',
                'learning_notes' => 'Always reverse outer encoding layers first before inner layers.',
                'recipe_json' => [
                    ['op' => 'From Hex', 'args' => ['Auto']],
                    ['op' => 'From Base64', 'args' => ['A-Za-z0-9+/=', true, false]],
                ],
                'dataset_uid' => 'DS-EXM-01',
            ],
            [
                'template_code' => 'TPL-CRY-01',
                'title' => 'SHA-256 Cryptographic File Integrity Digest',
                'category' => 'Cryptography and Hashing',
                'difficulty' => 'Foundation',
                'description' => 'Computes a deterministic SHA-256 hash to verify baseline file integrity.',
                'learning_notes' => 'Changing a single character produces a completely different SHA-256 digest (avalanche effect).',
                'recipe_json' => [['op' => 'SHA2', 'args' => ['256', 64, 160]]],
                'dataset_uid' => 'DS-INT-01',
            ],
            [
                'template_code' => 'TPL-CRY-02',
                'title' => 'Single-Byte XOR Reversibility Demo',
                'category' => 'Cryptography and Hashing',
                'difficulty' => 'Intermediate',
                'description' => 'Decodes Hex bytes and applies XOR key 0x2A to illustrate why simple XOR is not secure encryption.',
                'learning_notes' => 'Use authenticated modern ciphers like AES-256-GCM with unique nonces instead of XOR.',
                'recipe_json' => [
                    ['op' => 'From Hex', 'args' => ['Auto']],
                    ['op' => 'XOR', 'args' => [['option' => 'Hex', 'string' => '2A'], 'Standard', false]],
                ],
                'dataset_uid' => 'DS-CRY-01',
            ],
            [
                'template_code' => 'TPL-CRY-03',
                'title' => 'MD5 vs SHA-256 Digest Comparison',
                'category' => 'Cryptography and Hashing',
                'difficulty' => 'Foundation',
                'description' => 'Generates SHA-512 hash for strong integrity verification compared to legacy MD5.',
                'learning_notes' => 'MD5 is vulnerable to collisions and must not be used for security-critical integrity checks.',
                'recipe_json' => [['op' => 'SHA2', 'args' => ['512', 64, 160]]],
                'dataset_uid' => 'DS-INT-01',
            ],
            [
                'template_code' => 'TPL-DFR-01',
                'title' => 'Magic Byte File Signature Detection',
                'category' => 'Digital Forensics',
                'difficulty' => 'Intermediate',
                'description' => 'Converts hex dump bytes and detects the true underlying file format regardless of file extension.',
                'learning_notes' => 'PNG files always begin with magic bytes 89 50 4E 47 0D 0A 1A 0A.',
                'recipe_json' => [
                    ['op' => 'From Hex', 'args' => ['Auto']],
                    ['op' => 'Detect File Type', 'args' => [true, true, true, true, true, true, true]],
                ],
                'dataset_uid' => 'DS-META-01',
            ],
            [
                'template_code' => 'TPL-DFR-02',
                'title' => 'Post-IEND Trailing Strings Recovery',
                'category' => 'Digital Forensics',
                'difficulty' => 'Intermediate',
                'description' => 'Extracts printable ASCII strings from binary hex input to reveal appended training metadata.',
                'learning_notes' => 'Data appended after a PNG IEND chunk is a classic indicator in forensic image triage.',
                'recipe_json' => [
                    ['op' => 'From Hex', 'args' => ['Auto']],
                    ['op' => 'Strings', 'args' => [6, 'All printable chars', 'All', false, false]],
                ],
                'dataset_uid' => 'DS-META-01',
            ],
            [
                'template_code' => 'TPL-DFR-03',
                'title' => 'Forensic Log IPv4 Extraction',
                'category' => 'Digital Forensics',
                'difficulty' => 'Intermediate',
                'description' => 'Extracts unique IPv4 addresses from multi-line security event timelines.',
                'learning_notes' => 'Cross-check extracted IPs against asset inventories and RFC 5737/1918 scopes.',
                'recipe_json' => [['op' => 'Extract IP addresses', 'args' => [true, false, false, true, false]]],
                'dataset_uid' => 'DS-DFIR-01',
            ],
            [
                'template_code' => 'TPL-TI-01',
                'title' => 'SOC IOC Extraction & Safe Defanging',
                'category' => 'Threat Intelligence Analysis',
                'difficulty' => 'Intermediate',
                'description' => 'Extracts IPv4 indicators from telemetry and defangs them safely for SOC incident tickets.',
                'learning_notes' => 'Defanging prevents accidental clicks or automated link pre-fetching by analysts.',
                'recipe_json' => [
                    ['op' => 'Extract IP addresses', 'args' => [true, false, false, true, false]],
                    ['op' => 'Defang IP Addresses', 'args' => []],
                ],
                'dataset_uid' => 'DS-IOC-01',
            ],
            [
                'template_code' => 'TPL-TI-02',
                'title' => 'Phishing Email Quoted-Printable & URL Triage',
                'category' => 'Threat Intelligence Analysis',
                'difficulty' => 'Intermediate',
                'description' => 'Decodes Quoted-Printable phishing body content and safely extracts & defangs embedded URLs.',
                'learning_notes' => 'Always inspect Return-Path, Authentication-Results (SPF/DKIM/DMARC), and defanged links offline.',
                'recipe_json' => [
                    ['op' => 'From Quoted Printable', 'args' => []],
                    ['op' => 'Extract URLs', 'args' => [false, false, false]],
                    ['op' => 'Defang URL', 'args' => [true, true, true, 'Valid domains and full URLs']],
                ],
                'dataset_uid' => 'DS-PHI-01',
            ],
        ];

        foreach ($templates as $tpl) {
            $ds = $datasetMap[$tpl['dataset_uid']] ?? null;
            CyberChefRecipeTemplate::updateOrCreate(
                ['template_code' => $tpl['template_code']],
                [
                    'title' => $tpl['title'],
                    'category' => $tpl['category'],
                    'difficulty' => $tpl['difficulty'],
                    'description' => $tpl['description'],
                    'learning_notes' => $tpl['learning_notes'],
                    'recipe_json' => $tpl['recipe_json'],
                    'dataset_id' => $ds?->id,
                    'is_official' => true,
                    'is_published' => true,
                ]
            );
        }

        // 4. Attach Operation Policies, Alternative Recipes, Initial Versions & Cohort Assignments to CC-01..CC-15
        $defaultPolicy = $policyMap['POL-OFFLINE-DEFAULT'];
        $course = Course::where('code', 'CYB-CC-201')->first() ?? Course::first();
        $cohort = Cohort::first();

        $exercises = CyberChefExercise::with('laboratory')->get();
        foreach ($exercises as $ex) {
            $policyCode = match (true) {
                in_array($ex->exercise_code, ['CC-01', 'CC-02', 'CC-03', 'CC-04', 'CC-05', 'CC-14'], true) => 'POL-ENCODING',
                in_array($ex->exercise_code, ['CC-06', 'CC-07', 'CC-08', 'CC-09'], true) => 'POL-CRYPTO',
                in_array($ex->exercise_code, ['CC-11', 'CC-12', 'CC-15'], true) => 'POL-FORENSICS',
                in_array($ex->exercise_code, ['CC-10', 'CC-13'], true) => 'POL-THREAT-INTEL',
                default => 'POL-OFFLINE-DEFAULT',
            };

            $altRecipes = match ($ex->exercise_code) {
                'CC-02' => [
                    [['op' => 'from_base64', 'params' => []]],
                    [['op' => 'From Base64', 'args' => ['A-Za-z0-9+/=', true, false]]],
                ],
                'CC-03' => [
                    [['op' => 'from_hex', 'params' => ['delimiter' => 'Auto']]],
                    [['op' => 'From Hex', 'args' => ['Auto']]],
                ],
                'CC-06' => [
                    [['op' => 'sha256', 'params' => []]],
                    [['op' => 'SHA2', 'args' => ['256']]],
                ],
                default => $ex->acceptable_alternative_recipes_json ?? [],
            };

            $ex->update([
                'operation_policy_id' => $policyMap[$policyCode]->id ?? $defaultPolicy->id,
                'acceptable_alternative_recipes_json' => $altRecipes,
                'status' => $ex->status ?: 'published',
                'version_number' => max(1, (int) $ex->version_number),
            ]);

            CyberChefExerciseVersion::updateOrCreate(
                [
                    'cyberchef_exercise_id' => $ex->id,
                    'version_number' => 1,
                ],
                [
                    'status' => 'published',
                    'change_summary' => 'Baseline official GCHQ CyberChef integration release.',
                    'snapshot_json' => [
                        'exercise_code' => $ex->exercise_code,
                        'category' => $ex->category,
                        'required_operations' => $ex->required_operations_json,
                        'rubric_config' => $ex->rubric_config_json,
                    ],
                ]
            );

            if ($course && $cohort) {
                CyberChefExerciseAssignment::firstOrCreate(
                    [
                        'cyberchef_exercise_id' => $ex->id,
                        'cohort_id' => $cohort->id,
                    ],
                    [
                        'course_id' => $course->id,
                        'learning_mode' => $ex->exercise_code === 'CC-15' ? 'assessment' : 'guided',
                        'max_attempts' => 3,
                        'is_active' => true,
                    ]
                );
            }
        }
    }
}
