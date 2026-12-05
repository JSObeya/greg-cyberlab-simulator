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

class Lab40VpnRemoteAccessSeeder extends Seeder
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
            ['lab_code' => 'LAB-40'],
            [
                'course_id' => $course->id, 'lab_type' => 'core_simulator', 'domain_tag' => 'VPN & Secure Remote Access',
                'title' => 'VPN and Secure Remote Access', 'slug' => 'lab-40-vpn-and-secure-remote-access',
                'summary' => 'Assemble a secure remote-access topology (Remote Workstation -> Internet -> VPN Gateway -> Firewall -> MFA Auth Server & Internal Servers); enforce strong tunnel encryption, MFA, least-privilege internal routing, and failed-login lockout while comparing authorized encrypted traffic vs blocked access.',
                'difficulty' => 'Intermediate', 'estimated_minutes' => 55, 'max_score' => 100, 'competency_threshold' => 75, 'is_published' => true, 'sort_order' => 40,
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
            ['status' => 'published', 'changelog' => 'Initial production release of LAB-40: VPN and Secure Remote Access.', 'default_time_limit_minutes' => 55, 'published_at' => now(), 'created_by' => $admin?->id]
        );

        $initialNodes = [
            ['node_uid' => 'remote-ws-40', 'component_key' => 'windows_workstation', 'label' => 'Remote Employee Workstation', 'x' => 40, 'y' => 170, 'config' => ['ip_address' => '203.0.113.42', 'status' => 'online']],
            ['node_uid' => 'inet-40', 'component_key' => 'internet_cloud', 'label' => 'Untrusted Internet (Simulated)', 'x' => 235, 'y' => 170, 'config' => ['status' => 'online']],
            ['node_uid' => 'vpn-gw-40', 'component_key' => 'vpn_gateway', 'label' => 'VPN Concentrator Gateway', 'x' => 430, 'y' => 170, 'config' => ['ip_address' => '203.0.113.5', 'mfa_enforced' => false, 'status' => 'alert']],
            ['node_uid' => 'fw-40', 'component_key' => 'firewall', 'label' => 'Internal Access Firewall', 'x' => 630, 'y' => 170, 'config' => ['ip_address' => '198.51.100.1', 'status' => 'warning']],
            ['node_uid' => 'auth-40', 'component_key' => 'auth_server', 'label' => 'MFA / RADIUS Auth Server', 'x' => 830, 'y' => 70, 'config' => ['ip_address' => '198.51.100.50', 'status' => 'online']],
            ['node_uid' => 'app-40', 'component_key' => 'application_server', 'label' => 'Internal Portal & Payroll DB', 'x' => 830, 'y' => 255, 'config' => ['ip_address' => '198.51.100.20', 'status' => 'online']],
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
                'config_json' => $node['config'], 'is_locked' => false, 'is_initial' => true,
            ]);
        }

        LabScenario::updateOrCreate(
            ['lab_version_id' => $version->id],
            [
                'brief_markdown' => "### SECURE REMOTE ACCESS & VPN ARCHITECTURE (STRICTLY SIMULATED)\nHarden Greg & Co.'s simulated Remote Access VPN Gateway without establishing any real VPN tunnel.\n\n**Tasks:**\n1. Inspect the remote-access topology (Remote Workstation -> Internet -> VPN Gateway -> Firewall -> MFA Server & Internal Apps).\n2. Open **`VPN Remote`** in the Bottom Tool Dock.\n3. Enable **Hardened IKEv2/WireGuard AES-256-GCM Cipher**, **Mandatory MFA (Cert + TOTP)**, **Least-Privilege Internal Routes** (Allow Portal `198.51.100.20:443`, Block Payroll DB `198.51.100.30:3306`), and **Failed-Auth Lockout** against `203.0.113.99`.\n4. Click **`Test Encrypted Tunnel`** to animate the simulated encrypted tunnel and compare authorized portal traffic vs blocked unauthorized DB/brute-force attempts.\n5. Capture Evidence Cards and complete the 6-column worksheet (`Connection | Authentication method | Destination | Access policy | Connection result | Security recommendation`).",
                'learning_objectives_json' => [
                    'Assemble and verify a secure remote-access VPN architecture.',
                    'Enforce modern VPN encryption, MFA, least-privilege internal routing, and failed-login throttling.',
                    'Compare authorized encrypted tunnel traffic against blocked unauthorized internal access.',
                ],
                'required_equipment_json' => ['Remote Employee Workstation', 'Untrusted Internet', 'VPN Gateway', 'Firewall', 'MFA Auth Server', 'Internal Application Servers'],
                'required_tools_json' => ['vpn_remote_lab'],
                'guided_steps_json' => [
                    ['step' => 1, 'title' => 'Review Baseline VPN Weaknesses', 'detail' => 'Open `VPN Remote` and observe legacy PPTP, missing MFA, open DB subnet route, and unthrottled failures.'],
                    ['step' => 2, 'title' => 'Harden All 4 VPN Security Controls', 'detail' => 'Enable AES-256-GCM cipher, MFA, least-privilege internal routes, and failed-auth lockout.'],
                    ['step' => 3, 'title' => 'Verify Animated Tunnel & Submit Worksheet', 'detail' => 'Run `Test Encrypted Tunnel`, capture Evidence Cards, fill the 6-column worksheet, and submit.'],
                ],
                'expected_actions_json' => ['encryption_hardened', 'mfa_enforced', 'least_priv_routes', 'failed_events_blocked', 'tunnel_verified'],
                'valid_transitions_json' => ['vpn_tunnel_encrypted_and_mfa_enforced'],
                'simulated_data_json' => [
                    'initial_simulation_flags' => [
                        'vpn_remote_lab' => [
                            'encryption_hardened' => false, 'mfa_enforced' => false, 'least_priv_routes' => false, 'failed_events_blocked' => false, 'tunnel_verified' => false,
                        ],
                    ],
                    'initial_edges' => [
                        ['id' => 'e40-1', 'source' => 'remote-ws-40', 'target' => 'inet-40', 'cable_type' => 'wan', 'animated' => true],
                        ['id' => 'e40-2', 'source' => 'inet-40', 'target' => 'vpn-gw-40', 'cable_type' => 'wan', 'animated' => true],
                        ['id' => 'e40-3', 'source' => 'vpn-gw-40', 'target' => 'fw-40', 'cable_type' => 'ethernet', 'animated' => true],
                        ['id' => 'e40-4', 'source' => 'fw-40', 'target' => 'auth-40', 'cable_type' => 'ethernet', 'animated' => true],
                        ['id' => 'e40-5', 'source' => 'fw-40', 'target' => 'app-40', 'cable_type' => 'ethernet', 'animated' => true],
                    ],
                    'initial_firewall_rules' => [],
                    'logs' => [
                        ['timestamp' => '2026-12-04 16:02:10', 'source' => 'vpn-gw-40', 'severity' => 'ALERT', 'message' => '18 failed VPN password logins from 203.0.113.99 — MFA disabled and no lockout policy active.'],
                    ],
                    'files' => [
                        ['path' => '/home/trainee/vpn_auth.log', 'size' => '310 B', 'permissions' => '-rw-r--r--', 'content' => "VPN GATEWAY LOG (SIMULATED)\n203.0.113.99 -> 18 failed PPTP password attempts (no MFA, no lockout)\n203.0.113.42 -> Allowed full 198.51.100.0/24 access including DB 3306\n"],
                    ],
                ],
                'success_conditions_json' => ['required_flags' => ['encryption_hardened', 'mfa_enforced', 'least_priv_routes', 'failed_events_blocked', 'tunnel_verified']],
                'remediation_actions_json' => ['Enforce AES-256-GCM VPN encryption, MFA, least-privilege internal ACLs, and failed-auth lockout.'],
                'hints_json' => ['Hint 1: Open `VPN Remote` in the Bottom Tool Dock and enable all 4 hardening policies, then click `Test Encrypted Tunnel`.'],
            ]
        );

        $template = WorksheetTemplate::updateOrCreate(
            ['lab_version_id' => $version->id],
            [
                'title' => 'LAB-40 Practical Worksheet: VPN and Secure Remote Access',
                'instructions' => 'Complete the 6-column VPN Access Table, answer the remote access question, attach evidence, and submit.',
                'sections_json' => [
                    ['key' => 'observations', 'title' => '1. VPN Connection & Policy Verification Table'],
                    ['key' => 'analysis', 'title' => '2. VPN Security Concepts'],
                    ['key' => 'evidence', 'title' => '3. Encrypted Tunnel & Log Evidence'],
                    ['key' => 'recommendations', 'title' => '4. Zero-Trust Remote Access Recommendations'],
                ],
            ]
        );

        WorksheetQuestion::where('worksheet_template_id', $template->id)->delete();
        $questions = [
            [
                'section_key' => 'observations', 'question_type' => 'table',
                'prompt' => 'Complete the 6-column VPN & Remote Access Verification Table.',
                'config' => [
                    'columns' => ['Connection', 'Authentication method', 'Destination', 'Access policy', 'Connection result', 'Security recommendation'],
                    'rows' => [
                        ['Remote Staff Portal', '', '198.51.100.20:443', '', '', ''],
                        ['Remote Staff Payroll DB', '', '198.51.100.30:3306', '', '', ''],
                        ['Unknown IP 203.0.113.99', '', 'VPN Gateway', '', '', ''],
                    ],
                ],
                'answer_key' => ['expected_values' => ['mfa', 'aes', 'allowed', 'blocked', 'lockout']],
                'max_marks' => 8, 'assessment_category' => AssessmentCategory::WORKSHEET->value,
            ],
            [
                'section_key' => 'analysis', 'question_type' => 'mcq',
                'prompt' => 'Why should remote-access VPN policies restrict authenticated users to specific internal applications rather than granting full corporate subnet access?',
                'config' => ['options' => [
                    'Least-privilege segmentation prevents a compromised remote laptop from reaching sensitive databases or administrative interfaces.',
                    'VPN gateways cannot route more than one IP address at a time.',
                    'Restricting routes disables TLS encryption inside the tunnel.',
                    'Full subnet access prevents MFA from functioning.',
                ]],
                'answer_key' => ['correct' => 'Least-privilege segmentation prevents a compromised remote laptop from reaching sensitive databases or administrative interfaces.'],
                'max_marks' => 7, 'assessment_category' => AssessmentCategory::WORKSHEET->value,
            ],
            [
                'section_key' => 'evidence', 'question_type' => 'evidence_drop',
                'prompt' => 'Drag at least 2 captured VPN Tunnel & Auth Log Evidence Cards here.',
                'config' => ['min_items' => 2], 'answer_key' => ['min_items' => 2], 'max_marks' => 10, 'assessment_category' => AssessmentCategory::EVIDENCE->value,
            ],
            [
                'section_key' => 'recommendations', 'question_type' => 'long_text',
                'prompt' => 'Recommend enterprise secure remote access practices (MFA + device certificates, modern WireGuard/IKEv2 encryption, per-app ACLs, failed-login alerting).',
                'config' => ['min_words' => 15, 'placeholder' => 'Recommend hardware/TOTP MFA, modern ciphers, least-privilege ACLs, failed-attempt lockout & SIEM alerting...'],
                'answer_key' => ['keywords' => ['mfa', 'vpn', 'encryption', 'least', 'lockout', 'tunnel', 'firewall']],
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
            ['category' => 'component', 'key' => 'vpn_all_controls_verified', 'description' => 'VPN Hardening: Enable strong cipher, MFA, least-privilege routing, lockout, and verify tunnel.', 'rule' => ['type' => 'simulation_flags_passed', 'namespace' => 'vpn_remote_lab', 'required_flags' => ['encryption_hardened', 'mfa_enforced', 'least_priv_routes', 'failed_events_blocked', 'tunnel_verified']], 'max_marks' => 20],
            ['category' => 'procedure', 'key' => 'vpn_console_used', 'description' => 'VPN Console: Configure and test simulated encrypted tunnel.', 'rule' => ['type' => 'tool_used', 'tools' => ['vpn_remote_lab']], 'max_marks' => 20],
            ['category' => 'procedure', 'key' => 'vpn_log_investigated', 'description' => 'Log Review: Inspect `/home/trainee/vpn_auth.log` in Kali Terminal.', 'rule' => ['type' => 'command_executed', 'patterns' => ['vpn_auth.log']], 'max_marks' => 10],
            ['category' => 'evidence', 'key' => 'vpn_capture_evidence', 'description' => 'Evidence: Capture at least 3 VPN evidence cards.', 'rule' => ['type' => 'min_evidence', 'count' => 3], 'max_marks' => 15],
            ['category' => 'evidence', 'key' => 'vpn_attach_evidence', 'description' => 'Evidence: Attach at least 2 evidence cards to Worksheet.', 'rule' => ['type' => 'worksheet_evidence_attached', 'count' => 2], 'max_marks' => 10],
            ['category' => 'worksheet', 'key' => 'vpn_worksheet_score', 'description' => 'Worksheet: Accurate 6-column VPN Table & concept question.', 'rule' => ['type' => 'worksheet_category_score', 'category' => 'worksheet'], 'max_marks' => 15],
            ['category' => 'recommendations', 'key' => 'vpn_recommendations', 'description' => 'Recommendations: Zero-trust remote access controls.', 'rule' => ['type' => 'worksheet_category_score', 'category' => 'recommendations'], 'max_marks' => 10],
        ];
        foreach ($criteria as $cIdx => $crit) {
            AssessmentCriterion::create([
                'lab_version_id' => $version->id, 'category' => $crit['category'], 'criterion_key' => $crit['key'],
                'description' => $crit['description'], 'rule_json' => $crit['rule'], 'max_marks' => $crit['max_marks'], 'sort_order' => $cIdx + 1,
            ]);
        }
    }
}
