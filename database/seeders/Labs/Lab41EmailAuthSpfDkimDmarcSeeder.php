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

class Lab41EmailAuthSpfDkimDmarcSeeder extends Seeder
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
            ['lab_code' => 'LAB-41'],
            [
                'course_id' => $course->id, 'lab_type' => 'core_simulator', 'domain_tag' => 'Email Authentication (SPF/DKIM/DMARC)',
                'title' => 'Secure Email Configuration — SPF, DKIM and DMARC', 'slug' => 'lab-41-secure-email-configuration-spf-dkim-dmarc',
                'summary' => 'Correct virtual SPF, DKIM, and DMARC DNS records for fictional domain greg-corp.example; inspect synthetic message delivery, domain alignment, and simulated DMARC aggregate reports while learning that authenticated mail can still carry malicious content.',
                'difficulty' => 'Intermediate', 'estimated_minutes' => 55, 'max_score' => 100, 'competency_threshold' => 75, 'is_published' => true, 'sort_order' => 41,
            ]
        );

        if ($cohort !== null) {
            CohortLaboratoryAssignment::updateOrCreate(
                ['cohort_id' => $cohort->id, 'laboratory_id' => $lab->id],
                ['allowed_modes_json' => ['guided', 'independent', 'assessment'], 'time_limit_minutes' => 55, 'due_at' => now()->addWeeks(3), 'assigned_by' => $admin?->id]
            );
        }

        $version = LabVersion::updateOrCreate(
            ['laboratory_id' => $lab->id, 'version_number' => '1.0'],
            ['status' => 'published', 'changelog' => 'Initial production release of LAB-41: SPF, DKIM and DMARC.', 'default_time_limit_minutes' => 55, 'published_at' => now(), 'created_by' => $admin?->id]
        );

        $initialNodes = [
            ['node_uid' => 'mta-send-41', 'component_key' => 'email_server', 'label' => 'Sending Org MTA (198.51.100.25)', 'x' => 60, 'y' => 170, 'config' => ['ip_address' => '198.51.100.25', 'domain' => 'greg-corp.example', 'status' => 'online']],
            ['node_uid' => 'dns-41', 'component_key' => 'dns_server', 'label' => 'Virtual DNS (SPF/DKIM/DMARC)', 'x' => 330, 'y' => 80, 'config' => ['ip_address' => '192.0.2.53', 'status' => 'alert']],
            ['node_uid' => 'mta-recv-41', 'component_key' => 'email_server', 'label' => 'Receiving Org & Auth Inspector', 'x' => 610, 'y' => 170, 'config' => ['ip_address' => '203.0.113.25', 'domain' => 'partner-mail.example', 'status' => 'warning']],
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
                'brief_markdown' => "### EMAIL AUTHENTICATION HARDENING — SPF, DKIM & DMARC (VIRTUAL SANDBOX)\nNever sends actual email or modifies real DNS records.\n\n**Initial Weaknesses on `greg-corp.example`:**\n1. **SPF Record:** `v=spf1 +all` (CRITICAL: `+all` authorizes every IP on earth to spoof `greg-corp.example`!). Fix to `v=spf1 ip4:198.51.100.25 -all`.\n2. **DKIM:** Selector `greg2026._domainkey` is missing — enable 2048-bit RSA DKIM signing.\n3. **DMARC Record:** Missing completely — publish `v=DMARC1; p=reject; rua=mailto:dmarc@greg-corp.example`.\n\n**Critical Defensive Principle:** Remember that passing SPF, DKIM, and DMARC verifies sender domain authenticity ONLY — authenticated email from a compromised account or lookalike domain can still contain phishing or misleading content!\n\nOpen **`Email Auth`**, correct the virtual records, inspect simulated DMARC aggregate reports, capture Evidence Cards, and complete the 7-column worksheet (`Domain | SPF result | DKIM result | Alignment | DMARC policy | Identified issue | Correction`).",
                'learning_objectives_json' => [
                    'Configure strict virtual SPF, DKIM, and DMARC DNS records with domain alignment.',
                    'Interpret simulated DMARC aggregate reports and synthetic spoofed vs legitimate mail delivery outcomes.',
                    'Explain why passing email authentication does not guarantee benign email content.',
                ],
                'required_equipment_json' => ['Sending Org MTA', 'Virtual DNS Server', 'Receiving Org & Auth Inspector'],
                'required_tools_json' => ['email_auth_lab'],
                'guided_steps_json' => [
                    ['step' => 1, 'title' => 'Inspect Broken SPF/DKIM/DMARC & Report', 'detail' => 'Open `Email Auth` to see permissive `v=spf1 +all`, missing DKIM, missing DMARC, and spoof delivery.'],
                    ['step' => 2, 'title' => 'Correct Virtual DNS Records', 'detail' => 'Set SPF `v=spf1 ip4:198.51.100.25 -all`, enable DKIM signing, and set DMARC `v=DMARC1; p=reject; rua=mailto:dmarc@greg-corp.example`.'],
                    ['step' => 3, 'title' => 'Verify Spoof Rejection & Submit Worksheet', 'detail' => 'Verify aggregate report shows spoof `203.0.113.88` rejected, attach Evidence Cards, fill the 7-column worksheet, and submit.'],
                ],
                'expected_actions_json' => ['spf_valid', 'dkim_valid', 'dmarc_valid', 'alignment_verified'],
                'valid_transitions_json' => ['email_auth_aligned_and_enforced'],
                'simulated_data_json' => [
                    'initial_simulation_flags' => [
                        'email_auth_lab' => [
                            'spf_record' => 'v=spf1 +all', 'dkim_enabled' => false, 'dkim_selector' => 'missing', 'dmarc_record' => '',
                            'spf_valid' => false, 'dkim_valid' => false, 'dmarc_valid' => false, 'alignment_verified' => false,
                        ],
                    ],
                    'initial_edges' => [
                        ['id' => 'e41-1', 'source' => 'mta-send-41', 'target' => 'dns-41', 'cable_type' => 'ethernet', 'animated' => true],
                        ['id' => 'e41-2', 'source' => 'mta-send-41', 'target' => 'mta-recv-41', 'cable_type' => 'wan', 'animated' => true],
                        ['id' => 'e41-3', 'source' => 'dns-41', 'target' => 'mta-recv-41', 'cable_type' => 'ethernet', 'animated' => true],
                    ],
                    'initial_firewall_rules' => [],
                    'logs' => [['timestamp' => '2026-12-04 16:12:04', 'source' => 'mta-recv-41', 'severity' => 'ALERT', 'message' => 'Spoofed email from 203.0.113.88 delivered because greg-corp.example publishes v=spf1 +all and no DMARC!']],
                    'files' => [['path' => '/home/trainee/dmarc_rua_summary.txt', 'size' => '310 B', 'permissions' => '-rw-r--r--', 'content' => "DMARC RUA SUMMARY (greg-corp.example)\nAuthorized MTA: 198.51.100.25 (142 msgs)\nUnauthorized Spoofer: 203.0.113.88 (37 msgs) -> Delivered due to +all and missing DMARC!\n"]],
                ],
                'success_conditions_json' => ['required_flags' => ['spf_valid', 'dkim_valid', 'dmarc_valid', 'alignment_verified']],
                'remediation_actions_json' => ['Publish strict SPF (-all), enable DKIM signing, and enforce DMARC p=reject with rua reporting.'],
                'hints_json' => ['Hint 1: In `Email Auth`, set SPF to `v=spf1 ip4:198.51.100.25 -all`, check DKIM ON, and set DMARC to `v=DMARC1; p=reject; rua=mailto:dmarc@greg-corp.example`.'],
            ]
        );

        $template = WorksheetTemplate::updateOrCreate(
            ['lab_version_id' => $version->id],
            [
                'title' => 'LAB-41 Practical Worksheet: SPF, DKIM and DMARC',
                'instructions' => 'Complete the 7-column Email Authentication Table, explain authenticated phishing risks, attach evidence, and submit.',
                'sections_json' => [
                    ['key' => 'observations', 'title' => '1. Email Authentication Audit Table'],
                    ['key' => 'analysis', 'title' => '2. Domain Alignment & Content Risk Concepts'],
                    ['key' => 'evidence', 'title' => '3. DMARC Aggregate Report & Delivery Evidence'],
                    ['key' => 'recommendations', 'title' => '4. Layered Email Security Recommendations'],
                ],
            ]
        );

        WorksheetQuestion::where('worksheet_template_id', $template->id)->delete();
        $questions = [
            [
                'section_key' => 'observations', 'question_type' => 'table',
                'prompt' => 'Complete the 7-column SPF/DKIM/DMARC Audit Table.',
                'config' => [
                    'columns' => ['Domain', 'SPF result', 'DKIM result', 'Alignment', 'DMARC policy', 'Identified issue', 'Correction'],
                    'rows' => [
                        ['greg-corp.example (Before)', '', '', '', '', '', ''],
                        ['greg-corp.example (After)', '', '', '', '', '', ''],
                    ],
                ],
                'answer_key' => ['expected_values' => ['+all', 'dkim', 'aligned', 'reject', '198.51.100.25']],
                'max_marks' => 8, 'assessment_category' => AssessmentCategory::WORKSHEET->value,
            ],
            [
                'section_key' => 'analysis', 'question_type' => 'mcq',
                'prompt' => 'If an incoming email passes SPF, DKIM, and DMARC checks, can it still be malicious or misleading?',
                'config' => ['options' => [
                    'Yes — compromised legitimate accounts or newly registered lookalike domains can pass all three checks while still delivering phishing or fraud.',
                    'No — passing DMARC cryptographically guarantees the email body contains no phishing links.',
                    'No — SPF inspects file attachments for malware.',
                    'Only when sent over IPv6.',
                ]],
                'answer_key' => ['correct' => 'Yes — compromised legitimate accounts or newly registered lookalike domains can pass all three checks while still delivering phishing or fraud.'],
                'max_marks' => 7, 'assessment_category' => AssessmentCategory::WORKSHEET->value,
            ],
            [
                'section_key' => 'evidence', 'question_type' => 'evidence_drop',
                'prompt' => 'Drag at least 2 captured Evidence Cards (DMARC Aggregate Report & Corrected Auth Outcomes).',
                'config' => ['min_items' => 2], 'answer_key' => ['min_items' => 2], 'max_marks' => 10, 'assessment_category' => AssessmentCategory::EVIDENCE->value,
            ],
            [
                'section_key' => 'recommendations', 'question_type' => 'long_text',
                'prompt' => 'Recommend phased DMARC rollout (`p=none -> quarantine -> reject`), DKIM key rotation, RUA monitoring, and content/phishing defenses since authenticated mail can still be malicious.',
                'config' => ['min_words' => 15, 'placeholder' => 'Recommend phased DMARC p=none to p=reject, DKIM rotation, RUA monitoring, plus phishing training & URL scanning...'],
                'answer_key' => ['keywords' => ['spf', 'dkim', 'dmarc', 'alignment', 'reject', 'phishing', 'malicious']],
                'max_marks' => 10, 'assessment_category' => AssessmentCategory::RECOMMENDATIONS->value,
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
            ['category' => 'component', 'key' => 'email_auth_all_valid', 'description' => 'DNS Hardening: Publish strict SPF (-all), enable DKIM, enforce DMARC p=reject/quarantine with RUA, and verify alignment.', 'rule' => ['type' => 'simulation_flags_passed', 'namespace' => 'email_auth_lab', 'required_flags' => ['spf_valid', 'dkim_valid', 'dmarc_valid', 'alignment_verified']], 'max_marks' => 20],
            ['category' => 'procedure', 'key' => 'email_auth_tool_used', 'description' => 'Inspector: Configure & verify records in `Email Auth`.', 'rule' => ['type' => 'tool_used', 'tools' => ['email_auth_lab']], 'max_marks' => 20],
            ['category' => 'procedure', 'key' => 'email_rua_file_reviewed', 'description' => 'RUA Audit: Review `/home/trainee/dmarc_rua_summary.txt` in Kali Terminal.', 'rule' => ['type' => 'command_executed', 'patterns' => ['dmarc_rua_summary.txt']], 'max_marks' => 10],
            ['category' => 'evidence', 'key' => 'email_capture_evidence', 'description' => 'Evidence: Capture at least 3 SPF/DKIM/DMARC evidence cards.', 'rule' => ['type' => 'min_evidence', 'count' => 3], 'max_marks' => 15],
            ['category' => 'evidence', 'key' => 'email_attach_evidence', 'description' => 'Evidence: Attach at least 2 evidence cards to Worksheet.', 'rule' => ['type' => 'worksheet_evidence_attached', 'count' => 2], 'max_marks' => 10],
            ['category' => 'worksheet', 'key' => 'email_worksheet_score', 'description' => 'Worksheet: Accurate 7-column table & authenticated phishing awareness.', 'rule' => ['type' => 'worksheet_category_score', 'category' => 'worksheet'], 'max_marks' => 15],
            ['category' => 'recommendations', 'key' => 'email_recommendations', 'description' => 'Recommendations: Layered email authentication & anti-phishing strategy.', 'rule' => ['type' => 'worksheet_category_score', 'category' => 'recommendations'], 'max_marks' => 10],
        ];
        foreach ($criteria as $cIdx => $crit) {
            AssessmentCriterion::create([
                'lab_version_id' => $version->id, 'category' => $crit['category'], 'criterion_key' => $crit['key'],
                'description' => $crit['description'], 'rule_json' => $crit['rule'], 'max_marks' => $crit['max_marks'], 'sort_order' => $cIdx + 1,
            ]);
        }
    }
}
