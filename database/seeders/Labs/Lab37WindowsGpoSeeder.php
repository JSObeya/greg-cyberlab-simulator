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

class Lab37WindowsGpoSeeder extends Seeder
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
            ['lab_code' => 'LAB-37'],
            [
                'course_id' => $course->id,
                'lab_type' => 'core_simulator',
                'domain_tag' => 'Windows Endpoint & Group Policy',
                'title' => 'Windows Security and Group Policy',
                'slug' => 'lab-37-windows-security-and-group-policy',
                'summary' => 'Harden simulated Windows workstations using a Local Security Policy Editor, Administrator Console, and Event Viewer; drag 7 baseline policy objects (password, lockout, screen lock, audit, USB restriction, Defender Firewall, auto-updates) onto workstation groups and verify enforcement.',
                'difficulty' => 'Intermediate',
                'estimated_minutes' => 55,
                'max_score' => 100,
                'competency_threshold' => 75,
                'is_published' => true,
                'sort_order' => 37,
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
            ['status' => 'published', 'changelog' => 'Initial production release of LAB-37: Windows Security and Group Policy.', 'default_time_limit_minutes' => 55, 'published_at' => now(), 'created_by' => $admin?->id]
        );

        $initialNodes = [
            ['node_uid' => 'gpo-37', 'component_key' => 'gpo_console', 'label' => 'Local Security Policy & Admin Console', 'x' => 80, 'y' => 170, 'config' => ['ip_address' => '192.0.2.5', 'status' => 'warning']],
            ['node_uid' => 'ws-fin-37', 'component_key' => 'windows_workstation', 'label' => 'WS-FIN-01 (Finance Group)', 'x' => 420, 'y' => 60, 'config' => ['ip_address' => '192.0.2.31', 'status' => 'warning']],
            ['node_uid' => 'ws-hr-37', 'component_key' => 'windows_workstation', 'label' => 'WS-HR-02 (HR Group)', 'x' => 420, 'y' => 175, 'config' => ['ip_address' => '192.0.2.32', 'status' => 'warning']],
            ['node_uid' => 'ws-lab-37', 'component_key' => 'windows_workstation', 'label' => 'WS-LAB-03 (Lab Group)', 'x' => 420, 'y' => 290, 'config' => ['ip_address' => '192.0.2.33', 'status' => 'alert']],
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
                'brief_markdown' => "### WINDOWS ENDPOINT SECURITY & GROUP POLICY HARDENING (ISOLATED SANDBOX)\nConfigure and enforce **7 baseline Windows security policies** across `Finance_Workstations`, `HR_Workstations`, and `Lab_Workstations` inside the simulated policy console. (NEVER modifies actual Windows registry settings or host computers.)\n\n**Weak Baseline Settings Identified:**\n1. Password Policy: Min length `6`, complexity `Disabled`.\n2. Account Lockout: Threshold `0` (Unlimited password guessing).\n3. Interactive Screen Lock: `Never`.\n4. Audit Policy: Logon & privilege auditing `Disabled`.\n5. Removable Media: Unrestricted USB read/write/execute.\n6. Windows Defender Firewall: `OFF` on Lab workstations.\n7. Windows Update: Automatic security updates `Disabled`.\n\n**Tasks:**\n1. Open the **`Windows GPO`** tab to review weak settings and synthetic Event Viewer alerts (`4625`, `6416`, `5025`).\n2. Drag all **7 Policy Objects** onto the Workstation Groups (or apply across all groups) and verify 100% enforcement + green Event Viewer verification.\n3. Capture Evidence Cards and complete the 5-column worksheet (`Policy | Existing configuration | Security concern | Proposed configuration | Enforcement result`).",
                'learning_objectives_json' => [
                    'Identify weak local security policies on simulated Windows enterprise workstations.',
                    'Select and drag hardened Group Policy Objects (password, lockout, screen lock, audit, USB, firewall, updates) onto workstation groups.',
                    'Verify policy enforcement using synthetic Windows Event Viewer logs.',
                ],
                'required_equipment_json' => ['Local Security Policy Console', 'WS-FIN-01', 'WS-HR-02', 'WS-LAB-03'],
                'required_tools_json' => ['windows_gpo_lab'],
                'guided_steps_json' => [
                    ['step' => 1, 'title' => 'Inspect Baseline Policies & Event Viewer', 'detail' => 'Open `Windows GPO` to observe weak baseline configs and Event IDs 4625, 6416, and 5025. Capture Before Evidence.'],
                    ['step' => 2, 'title' => 'Drag All 7 Policy Objects to Workstation Groups', 'detail' => 'Drag each of the 7 hardened security policy cards onto the workstation group drop zone to enforce `gpupdate /force` (simulated).'],
                    ['step' => 3, 'title' => 'Verify Enforcement & Complete Worksheet', 'detail' => 'Confirm 100% policy enforcement and clean Event Viewer logs, capture After Evidence, complete the 5-column table, and submit.'],
                ],
                'expected_actions_json' => ['password_policy_hardened', 'lockout_policy_hardened', 'screen_lock_enforced', 'audit_policy_enabled', 'usb_restricted', 'firewall_enabled', 'auto_updates_enabled'],
                'valid_transitions_json' => ['windows_gpo_baseline_enforced'],
                'simulated_data_json' => [
                    'initial_simulation_flags' => [
                        'windows_gpo_lab' => [
                            'password_policy_hardened' => false,
                            'lockout_policy_hardened' => false,
                            'screen_lock_enforced' => false,
                            'audit_policy_enabled' => false,
                            'usb_restricted' => false,
                            'firewall_enabled' => false,
                            'auto_updates_enabled' => false,
                            'workstation_groups' => [
                                'Finance_Workstations' => [],
                                'HR_Workstations' => [],
                                'Lab_Workstations' => [],
                            ],
                        ],
                    ],
                    'initial_edges' => [
                        ['id' => 'e37-1', 'source' => 'gpo-37', 'target' => 'ws-fin-37', 'cable_type' => 'ethernet', 'animated' => true],
                        ['id' => 'e37-2', 'source' => 'gpo-37', 'target' => 'ws-hr-37', 'cable_type' => 'ethernet', 'animated' => true],
                        ['id' => 'e37-3', 'source' => 'gpo-37', 'target' => 'ws-lab-37', 'cable_type' => 'ethernet', 'animated' => true],
                    ],
                    'initial_firewall_rules' => [],
                    'logs' => [
                        ['timestamp' => '2026-12-04 15:15:02', 'source' => 'WS-FIN-01', 'severity' => 'ALERT', 'message' => 'Event 4625: 38 consecutive failed logons permitted because Account Lockout Threshold is 0.'],
                        ['timestamp' => '2026-12-04 15:15:30', 'source' => 'WS-HR-02', 'severity' => 'ALERT', 'message' => 'Event 6416: Unapproved USB removable storage mounted without policy block.'],
                    ],
                    'files' => [
                        [
                            'path' => '/home/trainee/gpo_baseline_audit.txt',
                            'size' => '370 B',
                            'permissions' => '-rw-r--r--',
                            'content' => "WINDOWS SECURITY BASELINE AUDIT (SIMULATED)\nPassword MinLen: 6 (Need >=12 + Complexity)\nLockout Threshold: 0 (Need 5 attempts / 15m)\nScreen Lock: Never (Need <=10 min)\nAudit Policy: OFF | USB Storage: Unrestricted | Defender Firewall: OFF | Auto-Update: OFF\n",
                        ],
                    ],
                ],
                'success_conditions_json' => ['required_flags' => ['password_policy_hardened', 'lockout_policy_hardened', 'screen_lock_enforced', 'audit_policy_enabled', 'usb_restricted', 'firewall_enabled', 'auto_updates_enabled']],
                'remediation_actions_json' => ['Enforce all 7 Windows security baseline policies across workstation groups.'],
                'hints_json' => [
                    'Hint 1: Open the `Windows GPO` tab in the Bottom Tool Dock.',
                    'Hint 2: Drag all 7 policy objects (Password, Lockout, Screen Lock, Audit, USB Restriction, Defender Firewall, Auto-Updates) onto the Workstation Groups drop zone.',
                ],
            ]
        );

        $template = WorksheetTemplate::updateOrCreate(
            ['lab_version_id' => $version->id],
            [
                'title' => 'LAB-37 Practical Worksheet: Windows Security and Group Policy',
                'instructions' => 'Document existing weak policies, security concerns, proposed hardened configurations, and enforcement verification.',
                'sections_json' => [
                    ['key' => 'observations', 'title' => '1. Windows Security & GPO Hardening Matrix'],
                    ['key' => 'analysis', 'title' => '2. Endpoint Hardening & Audit Concepts'],
                    ['key' => 'evidence', 'title' => '3. GPO Enforcement & Event Viewer Evidence'],
                    ['key' => 'recommendations', 'title' => '4. Enterprise Endpoint Baseline Governance'],
                ],
            ]
        );

        WorksheetQuestion::where('worksheet_template_id', $template->id)->delete();
        $questions = [
            [
                'section_key' => 'observations',
                'question_type' => 'table',
                'prompt' => 'Complete the 5-column Windows Security & Group Policy Audit Table.',
                'config' => [
                    'columns' => ['Policy', 'Existing configuration', 'Security concern', 'Proposed configuration', 'Enforcement result'],
                    'rows' => [
                        ['Password & Account Lockout Policy', '', '', '', ''],
                        ['Screen Lock & Audit Policy', '', '', '', ''],
                        ['Removable USB Storage Policy', '', '', '', ''],
                        ['Windows Defender Firewall', '', '', '', ''],
                        ['Automatic Security Updates', '', '', '', ''],
                    ],
                ],
                'answer_key' => ['expected_values' => ['12', 'lockout', 'usb', 'firewall', 'enforced']],
                'max_marks' => 8,
                'assessment_category' => AssessmentCategory::WORKSHEET->value,
            ],
            [
                'section_key' => 'analysis',
                'question_type' => 'mcq',
                'prompt' => 'Why is restricting unauthorized removable USB mass-storage devices via Group Policy critical on Finance and HR workstations?',
                'config' => [
                    'options' => [
                        'It reduces both unauthorized data exfiltration of confidential records and malware introduction from untrusted media.',
                        'It increases workstation Wi-Fi signal strength.',
                        'It replaces the need for strong user passwords.',
                        'It automatically enables anonymous guest login.',
                    ],
                ],
                'answer_key' => ['correct' => 'It reduces both unauthorized data exfiltration of confidential records and malware introduction from untrusted media.'],
                'max_marks' => 7,
                'assessment_category' => AssessmentCategory::WORKSHEET->value,
            ],
            [
                'section_key' => 'evidence',
                'question_type' => 'evidence_drop',
                'prompt' => 'Drag at least 2 captured Evidence Cards (GPO Enforcement Summary + Event Viewer Verification).',
                'config' => ['min_items' => 2],
                'answer_key' => ['min_items' => 2],
                'max_marks' => 10,
                'assessment_category' => AssessmentCategory::EVIDENCE->value,
            ],
            [
                'section_key' => 'recommendations',
                'question_type' => 'long_text',
                'prompt' => 'Recommend ongoing Windows workstation hardening and CIS benchmark compliance monitoring practices (centralized GPO baselines, Event Log forwarding to SIEM, patch compliance SLAs).',
                'config' => ['min_words' => 15, 'placeholder' => 'Recommend CIS benchmark GPOs, account lockout + audit forwarding to SIEM, USB whitelisting, host firewall, automated patching...'],
                'answer_key' => ['keywords' => ['gpo', 'lockout', 'audit', 'usb', 'firewall', 'patch', 'baseline']],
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
                'category' => 'component', 'key' => 'windows_gpo_all_seven_enforced',
                'description' => 'Policy Enforcement: Apply all 7 hardened Windows security policies across workstation groups.',
                'rule' => ['type' => 'simulation_flags_passed', 'namespace' => 'windows_gpo_lab', 'required_flags' => ['password_policy_hardened', 'lockout_policy_hardened', 'screen_lock_enforced', 'audit_policy_enabled', 'usb_restricted', 'firewall_enabled', 'auto_updates_enabled']],
                'max_marks' => 20,
            ],
            [
                'category' => 'procedure', 'key' => 'windows_gpo_console_used',
                'description' => 'Policy Management: Configure and verify policies in the simulated Windows GPO Console.',
                'rule' => ['type' => 'tool_used', 'tools' => ['windows_gpo_lab']],
                'max_marks' => 20,
            ],
            [
                'category' => 'procedure', 'key' => 'windows_gpo_audit_checked',
                'description' => 'Baseline Audit: Review `/home/trainee/gpo_baseline_audit.txt` in Kali Terminal.',
                'rule' => ['type' => 'command_executed', 'patterns' => ['gpo_baseline_audit.txt']],
                'max_marks' => 10,
            ],
            [
                'category' => 'evidence', 'key' => 'windows_gpo_capture_evidence',
                'description' => 'Evidence: Capture at least 3 GPO & Event Viewer evidence cards.',
                'rule' => ['type' => 'min_evidence', 'count' => 3],
                'max_marks' => 15,
            ],
            [
                'category' => 'evidence', 'key' => 'windows_gpo_attach_evidence',
                'description' => 'Evidence: Attach at least 2 evidence cards to the Worksheet.',
                'rule' => ['type' => 'worksheet_evidence_attached', 'count' => 2],
                'max_marks' => 10,
            ],
            [
                'category' => 'worksheet', 'key' => 'windows_gpo_worksheet_matrix',
                'description' => 'Worksheet: Accurate 5-column GPO Audit Table and removable-media defense concept.',
                'rule' => ['type' => 'worksheet_category_score', 'category' => 'worksheet'],
                'max_marks' => 15,
            ],
            [
                'category' => 'recommendations', 'key' => 'windows_gpo_recommendations',
                'description' => 'Recommendations: Enterprise Windows baseline & audit governance.',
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
