<?php

namespace Database\Seeders\Labs;

use App\Enums\AssessmentCategory;
use App\Models\AssessmentCriterion;
use App\Models\Cohort;
use App\Models\CohortLaboratoryAssignment;
use App\Models\ComponentConfiguration;
use App\Models\Course;
use App\Models\LabComponent;
use App\Models\Laboratory;
use App\Models\LabScenario;
use App\Models\LabVersion;
use App\Models\User;
use App\Models\WorksheetQuestion;
use App\Models\WorksheetTemplate;
use Illuminate\Database\Seeder;

class Lab39PkiCertificatesSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', 'superadmin@gregicthub.test')->first();
        $course = Course::firstOrCreate(
            ['code' => 'CYB-PRAC-101'],
            ['title' => 'Applied Cybersecurity & Defensive Operations Practicum', 'description' => 'Hands-on cybersecurity practical training.', 'level' => 'Intermediate', 'duration_weeks' => 6, 'is_active' => true, 'created_by' => $admin?->id]
        );
        $cohort = Cohort::where('code', 'GCH-2026-ALPHA')->first();
        $components = LabComponent::all()->keyBy('component_key');

        $lab = Laboratory::updateOrCreate(
            ['lab_code' => 'LAB-39'],
            [
                'course_id' => $course->id,
                'lab_type' => 'core_simulator',
                'domain_tag' => 'PKI & X.509 Certificate Management',
                'title' => 'Public Key Infrastructure and Certificate Management',
                'slug' => 'lab-39-public-key-infrastructure-and-certificate-management',
                'summary' => 'Assemble fictional X.509 certificate chains (Root CA -> Intermediate CA -> Server Certificate -> Browser Trust Store) via drag-and-drop; inspect certificates in an OpenSSL-style console, triage trusted, expired, revoked, and hostname-mismatched certs, replace invalid certs, and verify trust.',
                'difficulty' => 'Intermediate',
                'estimated_minutes' => 60,
                'max_score' => 100,
                'competency_threshold' => 75,
                'is_published' => true,
                'sort_order' => 39,
            ]
        );

        if ($cohort !== null) {
            CohortLaboratoryAssignment::updateOrCreate(
                ['cohort_id' => $cohort->id, 'laboratory_id' => $lab->id],
                ['allowed_modes_json' => ['guided', 'independent', 'assessment'], 'time_limit_minutes' => 60, 'due_at' => now()->addWeeks(3), 'assigned_by' => $admin?->id]
            );
        }

        $version = LabVersion::updateOrCreate(
            ['laboratory_id' => $lab->id, 'version_number' => '1.0'],
            ['status' => 'published', 'changelog' => 'Initial production release of LAB-39: Public Key Infrastructure and Certificate Management.', 'default_time_limit_minutes' => 60, 'published_at' => now(), 'created_by' => $admin?->id]
        );

        $initialNodes = [
            ['node_uid' => 'root-ca-39', 'component_key' => 'root_ca', 'label' => 'GregCorp Root CA G1', 'x' => 50, 'y' => 70, 'config' => ['cn' => 'GregCorp Root CA G1', 'status' => 'online']],
            ['node_uid' => 'int-ca-39', 'component_key' => 'intermediate_ca', 'label' => 'GregCorp Issuing CA 2026', 'x' => 280, 'y' => 70, 'config' => ['cn' => 'GregCorp Issuing CA 2026', 'status' => 'online']],
            ['node_uid' => 'cert-39', 'component_key' => 'digital_certificate', 'label' => 'Server Certificates & CSR/Keys', 'x' => 520, 'y' => 70, 'config' => ['subject' => 'CN=portal.greg-corp.example', 'status' => 'warning']],
            ['node_uid' => 'trust-39', 'component_key' => 'trust_store', 'label' => 'Simulated Trust Store', 'x' => 280, 'y' => 245, 'config' => ['status' => 'warning']],
            ['node_uid' => 'browser-39', 'component_key' => 'virtual_browser', 'label' => 'Virtual Browser Client', 'x' => 520, 'y' => 245, 'config' => ['ip_address' => '192.0.2.25', 'status' => 'online']],
        ];

        ComponentConfiguration::where('lab_version_id', $version->id)->delete();
        foreach ($initialNodes as $node) {
            $comp = $components->get($node['component_key']);
            if ($comp === null) {
                continue;
            }
            ComponentConfiguration::create([
                'lab_version_id' => $version->id, 'lab_component_id' => $comp->id, 'node_uid' => $node['node_uid'],
                'label' => $node['label'], 'position_x' => $node['x'], 'position_y' => $node['y'],
                'config_json' => $node['config'], 'is_locked' => true, 'is_initial' => true,
            ]);
        }

        LabScenario::updateOrCreate(
            ['lab_version_id' => $version->id],
            [
                'brief_markdown' => "### PKI TRUST CHAIN ASSEMBLY & X.509 CERTIFICATE MANAGEMENT (TRAINING SANDBOX)\nUse strictly fictional demonstration certificates — **NEVER** installs any demonstration CA into the actual host OS or browser trust store.\n\n**Tasks:**\n1. Open the **`PKI & Certs`** tab (and run `openssl x509 -in legacy.greg-corp.example -text` / `openssl verify` in Kali Terminal).\n2. Drag and drop the three certificate cards (**Root CA -> Intermediate CA -> Server Leaf Certificate**) into the Simulated Trust Store chain slots.\n3. Inspect all 4 demonstration certificates and distinguish their trust statuses:\n   - `portal.greg-corp.example` (Valid once trust chain assembled)\n   - `legacy.greg-corp.example` (**EXPIRED** on `2024-05-01`)\n   - `vpn.greg-corp.example` (**REVOKED** via CRL: `keyCompromise`)\n   - `mail.greg-corp.example` (**HOSTNAME MISMATCH**: SAN=`cdn.other-site.example`)\n4. Replace the 3 invalid demonstration certificates with newly issued valid training certificates and confirm `Verify return code: 0 (ok — Trusted Chain)` on all 4 hosts.\n5. Capture Evidence Cards and complete the 7-column worksheet (`Certificate | Issuer | Subject | Validity | Trust status | Identified issue | Correction`).",
                'learning_objectives_json' => [
                    'Assemble an X.509 chain of trust from Root CA through Intermediate CA to Leaf Server Certificate.',
                    'Inspect certificate Issuer, Subject, SAN, Validity dates, and CRL/OCSP revocation status using OpenSSL-style output.',
                    'Distinguish trusted, expired, revoked, and hostname-mismatched certificates and replace invalid certificates cleanly.',
                ],
                'required_equipment_json' => ['GregCorp Root CA G1', 'GregCorp Issuing CA 2026', 'Server Certificates & CSR/Keys', 'Simulated Trust Store', 'Virtual Browser Client'],
                'required_tools_json' => ['pki_cert_lab', 'kali_terminal'],
                'guided_steps_json' => [
                    ['step' => 1, 'title' => 'Inspect Certificates with OpenSSL Console', 'detail' => 'Run `openssl x509 -in legacy.greg-corp.example -text` and `openssl verify vpn.greg-corp.example` in Kali Terminal (or inside `PKI & Certs`).'],
                    ['step' => 2, 'title' => 'Drag-and-Drop Certificate Chain Assembly', 'detail' => 'In `PKI & Certs`, drag `root_ca_cert`, `intermediate_ca_cert`, and `server_leaf_cert` into their matching Trust Chain slots.'],
                    ['step' => 3, 'title' => 'Replace Expired, Revoked & Mismatched Certs', 'detail' => 'Click Replace/Re-issue on `legacy`, `vpn`, and `mail` demonstration certificates to verify 4/4 `TRUSTED` chains.'],
                    ['step' => 4, 'title' => 'Complete 7-Column Worksheet & Submit', 'detail' => 'Attach 2+ Evidence Cards, complete the 7-column certificate inventory table, PKI concept question, and recommendations, then submit.'],
                ],
                'expected_actions_json' => ['chain_root_linked', 'chain_intermediate_linked', 'chain_server_linked', 'legacy_expired_replaced', 'vpn_revoked_replaced', 'mail_mismatch_replaced'],
                'valid_transitions_json' => ['pki_chains_verified_and_certs_replaced'],
                'simulated_data_json' => [
                    'initial_simulation_flags' => [
                        'pki_lab' => [
                            'chain_root_linked' => false,
                            'chain_intermediate_linked' => false,
                            'chain_server_linked' => false,
                            'legacy_expired_replaced' => false,
                            'vpn_revoked_replaced' => false,
                            'mail_mismatch_replaced' => false,
                        ],
                    ],
                    'initial_edges' => [
                        ['id' => 'e39-1', 'source' => 'root-ca-39', 'target' => 'int-ca-39', 'cable_type' => 'ethernet', 'animated' => true],
                        ['id' => 'e39-2', 'source' => 'int-ca-39', 'target' => 'cert-39', 'cable_type' => 'ethernet', 'animated' => true],
                        ['id' => 'e39-3', 'source' => 'trust-39', 'target' => 'browser-39', 'cable_type' => 'ethernet', 'animated' => true],
                    ],
                    'initial_firewall_rules' => [],
                    'logs' => [
                        ['timestamp' => '2026-12-04 15:30:11', 'source' => 'browser-39', 'severity' => 'ALERT', 'message' => 'TLS Handshake Warning: legacy.greg-corp.example EXPIRED; vpn.greg-corp.example REVOKED (CRL); mail.greg-corp.example SAN MISMATCH.'],
                    ],
                    'files' => [],
                ],
                'success_conditions_json' => ['required_flags' => ['chain_root_linked', 'chain_intermediate_linked', 'chain_server_linked', 'legacy_expired_replaced', 'vpn_revoked_replaced', 'mail_mismatch_replaced']],
                'remediation_actions_json' => ['Assemble Root -> Intermediate -> Leaf trust chain and replace expired, revoked, and mismatched training certs.'],
                'hints_json' => [
                    'Hint 1: Open `PKI & Certs` in the Bottom Tool Dock and run `openssl x509 -in legacy -text` in Kali Terminal.',
                    'Hint 2: Drag `root_ca_cert`, `intermediate_ca_cert`, and `server_leaf_cert` into the 3 Chain Slots, then replace `legacy`, `vpn`, and `mail` certs.',
                ],
            ]
        );

        $template = WorksheetTemplate::updateOrCreate(
            ['lab_version_id' => $version->id],
            [
                'title' => 'LAB-39 Practical Worksheet: PKI & Certificate Management',
                'instructions' => 'Document all 4 demonstration certificates, their trust issues, and verified replacements.',
                'sections_json' => [
                    ['key' => 'observations', 'title' => '1. X.509 Certificate Inventory & Trust Audit Table'],
                    ['key' => 'analysis', 'title' => '2. PKI Chain & Private Key Security Concepts'],
                    ['key' => 'evidence', 'title' => '3. OpenSSL & Verified Trust-Chain Evidence'],
                    ['key' => 'recommendations', 'title' => '4. Enterprise PKI Lifecycle Management Recommendations'],
                ],
            ]
        );

        WorksheetQuestion::where('worksheet_template_id', $template->id)->delete();
        $questions = [
            [
                'section_key' => 'observations',
                'question_type' => 'table',
                'prompt' => 'Complete the 7-column X.509 Certificate Audit & Remediation Table.',
                'config' => [
                    'columns' => ['Certificate', 'Issuer', 'Subject', 'Validity', 'Trust status', 'Identified issue', 'Correction'],
                    'rows' => [
                        ['portal.greg-corp.example', 'GregCorp Issuing CA 2026', '', '', '', '', ''],
                        ['legacy.greg-corp.example', 'GregCorp Issuing CA 2026', '', '', '', '', ''],
                        ['vpn.greg-corp.example', 'GregCorp Issuing CA 2026', '', '', '', '', ''],
                        ['mail.greg-corp.example', 'GregCorp Issuing CA 2026', '', '', '', '', ''],
                    ],
                ],
                'answer_key' => ['expected_values' => ['expired', 'revoked', 'mismatch', 'trusted', 'san']],
                'max_marks' => 8,
                'assessment_category' => AssessmentCategory::WORKSHEET->value,
            ],
            [
                'section_key' => 'analysis',
                'question_type' => 'mcq',
                'prompt' => 'Why does an enterprise PKI sign server certificates using an Intermediate (Issuing) CA rather than signing directly with the offline Root CA private key?',
                'config' => [
                    'options' => [
                        'Keeping the Root CA offline limits blast radius so a compromised Intermediate CA can be revoked without replacing the Root trust anchor on every device.',
                        'Root CAs cannot use RSA or ECDSA cryptography.',
                        'Browsers reject any certificate chain that contains a Root CA.',
                        'Intermediate CAs eliminate the need to check certificate expiration dates.',
                    ],
                ],
                'answer_key' => ['correct' => 'Keeping the Root CA offline limits blast radius so a compromised Intermediate CA can be revoked without replacing the Root trust anchor on every device.'],
                'max_marks' => 7,
                'assessment_category' => AssessmentCategory::WORKSHEET->value,
            ],
            [
                'section_key' => 'evidence',
                'question_type' => 'evidence_drop',
                'prompt' => 'Drag at least 2 captured Evidence Cards (OpenSSL X.509 Inspection + 4/4 Trusted Chain Verification).',
                'config' => ['min_items' => 2],
                'answer_key' => ['min_items' => 2],
                'max_marks' => 10,
                'assessment_category' => AssessmentCategory::EVIDENCE->value,
            ],
            [
                'section_key' => 'recommendations',
                'question_type' => 'long_text',
                'prompt' => 'Recommend PKI governance practices (offline Root CA, automated certificate renewal before expiry, OCSP/CRL revocation monitoring, SAN verification, and HSM protection of private keys).',
                'config' => ['min_words' => 15, 'placeholder' => 'Recommend offline Root CA, automated ACME renewal, OCSP stapling/CRL monitoring, strict SAN checks, HSM private key storage...'],
                'answer_key' => ['keywords' => ['root', 'intermediate', 'revocation', 'expiry', 'san', 'private', 'renewal']],
                'max_marks' => 10,
                'assessment_category' => AssessmentCategory::RECOMMENDATIONS->value,
            ],
        ];

        foreach ($questions as $qIdx => $q) {
            WorksheetQuestion::create([
                'worksheet_template_id' => $template->id, 'section_key' => $q['section_key'], 'question_order' => $qIdx + 1,
                'question_type' => $q['question_type'], 'prompt' => $q['prompt'], 'config_json' => $q['config'],
                'answer_key_json' => $q['answer_key'], 'max_marks' => $q['max_marks'], 'assessment_category' => $q['assessment_category'],
            ]);
        }

        AssessmentCriterion::where('lab_version_id', $version->id)->delete();
        $criteria = [
            [
                'category' => 'component', 'key' => 'pki_chain_and_certs_verified',
                'description' => 'PKI Assembly & Remediation: Assemble Root -> Intermediate -> Leaf trust chain and replace expired, revoked, and mismatched certificates.',
                'rule' => ['type' => 'simulation_flags_passed', 'namespace' => 'pki_lab', 'required_flags' => ['chain_root_linked', 'chain_intermediate_linked', 'chain_server_linked', 'legacy_expired_replaced', 'vpn_revoked_replaced', 'mail_mismatch_replaced']],
                'max_marks' => 20,
            ],
            [
                'category' => 'procedure', 'key' => 'pki_workbench_used',
                'description' => 'Certificate Management: Assemble chains and replace invalid certificates in `PKI & Certs`.',
                'rule' => ['type' => 'tool_used', 'tools' => ['pki_cert_lab']],
                'max_marks' => 20,
            ],
            [
                'category' => 'procedure', 'key' => 'pki_openssl_cli_used',
                'description' => 'OpenSSL Console: Run `openssl` certificate inspection in Kali Terminal.',
                'rule' => ['type' => 'command_executed', 'patterns' => ['openssl']],
                'max_marks' => 10,
            ],
            [
                'category' => 'evidence', 'key' => 'pki_capture_evidence',
                'description' => 'Evidence: Capture at least 3 OpenSSL inspection and verified trust-chain evidence cards.',
                'rule' => ['type' => 'min_evidence', 'count' => 3],
                'max_marks' => 15,
            ],
            [
                'category' => 'evidence', 'key' => 'pki_attach_evidence',
                'description' => 'Evidence: Attach at least 2 evidence cards to the Worksheet.',
                'rule' => ['type' => 'worksheet_evidence_attached', 'count' => 2],
                'max_marks' => 10,
            ],
            [
                'category' => 'worksheet', 'key' => 'pki_worksheet_matrix',
                'description' => 'Worksheet: Accurate 7-column Certificate Audit Table and Intermediate CA concept.',
                'rule' => ['type' => 'worksheet_category_score', 'category' => 'worksheet'],
                'max_marks' => 15,
            ],
            [
                'category' => 'recommendations', 'key' => 'pki_recommendations',
                'description' => 'Recommendations: Enterprise PKI lifecycle and revocation governance.',
                'rule' => ['type' => 'worksheet_category_score', 'category' => 'recommendations'],
                'max_marks' => 10,
            ],
        ];

        foreach ($criteria as $cIdx => $crit) {
            AssessmentCriterion::create([
                'lab_version_id' => $version->id, 'category' => $crit['category'], 'criterion_key' => $crit['key'],
                'description' => $crit['description'], 'rule_json' => $crit['rule'], 'max_marks' => $crit['max_marks'], 'sort_order' => $cIdx + 1,
            ]);
        }
    }
}
