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

class Lab38ActiveDirectorySeeder extends Seeder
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
            ['lab_code' => 'LAB-38'],
            [
                'course_id' => $course->id,
                'lab_type' => 'core_simulator',
                'domain_tag' => 'Active Directory Security',
                'title' => 'Active Directory Security Fundamentals',
                'slug' => 'lab-38-active-directory-security-fundamentals',
                'summary' => 'Administer a fictional Active Directory domain (corp.greg-hub.example) with Domain Controller, OUs, users, computers, security groups, and GPOs; organize directory objects via drag-and-drop, disable obsolete accounts, prune excessive Domain Admins, fix GPO links, and verify auth logs.',
                'difficulty' => 'Intermediate',
                'estimated_minutes' => 60,
                'max_score' => 100,
                'competency_threshold' => 75,
                'is_published' => true,
                'sort_order' => 38,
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
            ['status' => 'published', 'changelog' => 'Initial production release of LAB-38: Active Directory Security Fundamentals.', 'default_time_limit_minutes' => 60, 'published_at' => now(), 'created_by' => $admin?->id]
        );

        $initialNodes = [
            ['node_uid' => 'dc-38', 'component_key' => 'domain_controller', 'label' => 'DC-01 (corp.greg-hub.example)', 'x' => 70, 'y' => 170, 'config' => ['ip_address' => '192.0.2.4', 'domain' => 'corp.greg-hub.example', 'status' => 'warning']],
            ['node_uid' => 'ou-38', 'component_key' => 'ou_container', 'label' => 'OUs & Security Groups', 'x' => 330, 'y' => 170, 'config' => ['dn' => 'DC=corp,DC=greg-hub,DC=example', 'status' => 'alert']],
            ['node_uid' => 'gpo-38', 'component_key' => 'gpo_console', 'label' => 'GPO Links (Workstations & DC)', 'x' => 590, 'y' => 100, 'config' => ['status' => 'warning']],
            ['node_uid' => 'ws-38', 'component_key' => 'windows_workstation', 'label' => 'WS-FIN-09 (CN=Computers)', 'x' => 590, 'y' => 255, 'config' => ['ip_address' => '192.0.2.49', 'status' => 'warning']],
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
                'brief_markdown' => "### ACTIVE DIRECTORY SECURITY AUDIT (`corp.greg-hub.example` — SIMULATED SANDBOX)\nAudit and remediate directory weaknesses on fictional domain `corp.greg-hub.example` without ever connecting to a real Active Directory domain or collecting credentials.\n\n**Five Directory Weaknesses to Remediate:**\n1. `j.former` (185 days inactive) is still enabled in `OU=Finance` -> Disable and move to `OU=Disabled_Accounts`.\n2. `t.intern` inappropriately belongs to `Domain Admins` -> Remove from `Domain Admins`.\n3. `svc_backup` holds `Domain Admins` -> Remove `Domain Admins`, keep least-privilege `Backup_Operators`.\n4. `WS-FIN-09` sits in default `CN=Computers` (missing workstation GPOs) -> Drag/move into `OU=Workstations`.\n5. `OU=Workstations` has `Legacy_Weak_Auth_GPO` linked -> Unlink it, link `Baseline_Workstation_GPO` to `OU=Workstations`, and link `Tier0_Admin_Hardening_GPO` to `OU=Domain_Controllers`.\n\n**Tasks:** Open **`AD Security`**, remediate all 5 items, review simulated auth logs, capture Evidence Cards, and complete the 6-column worksheet (`Directory object | Organizational unit | Group membership | Identified weakness | Correction | Verification`).",
                'learning_objectives_json' => [
                    'Organize users and computers into structured Organizational Units so security GPOs apply reliably.',
                    'Identify and remove inappropriate Domain Admins group memberships and disable stale/inactive accounts.',
                    'Unlink legacy insecure GPOs and link hardened Workstation and Tier-0 Domain Controller GPOs.',
                ],
                'required_equipment_json' => ['DC-01 Domain Controller', 'OUs & Security Groups', 'GPO Links', 'WS-FIN-09 Workstation'],
                'required_tools_json' => ['ad_sec_lab'],
                'guided_steps_json' => [
                    ['step' => 1, 'title' => 'Inspect AD Objects & Auth Logs', 'detail' => 'Open `AD Security` to observe stale account j.former, excessive Domain Admins, and weak GPO links. Capture Before Evidence.'],
                    ['step' => 2, 'title' => 'Organize OUs & Disable Obsolete Account', 'detail' => 'Disable `j.former` and drag/move into `OU=Disabled_Accounts`; move `WS-FIN-09` into `OU=Workstations`.'],
                    ['step' => 3, 'title' => 'Prune Domain Admins & Fix GPO Links', 'detail' => 'Remove `t.intern` and `svc_backup` from `Domain Admins`; unlink `Legacy_Weak_Auth_GPO`; link `Baseline_Workstation_GPO` and `Tier0_Admin_Hardening_GPO`.'],
                    ['step' => 4, 'title' => 'Verify Auth Logs & Submit Worksheet', 'detail' => 'Confirm 100% clean AD security posture, attach 2+ Evidence Cards, complete the 6-column table, and submit.'],
                ],
                'expected_actions_json' => ['inactive_account_disabled', 'intern_removed_domain_admin', 'service_acct_least_priv', 'workstation_ou_organized', 'gpo_links_remediated'],
                'valid_transitions_json' => ['ad_domain_hardened'],
                'simulated_data_json' => [
                    'initial_simulation_flags' => [
                        'ad_sec_lab' => [
                            'objects' => [
                                'j.former' => ['type' => 'user', 'ou' => 'OU=Finance', 'groups' => ['Finance_Users'], 'enabled' => true, 'inactive_days' => 185],
                                't.intern' => ['type' => 'user', 'ou' => 'OU=Internship', 'groups' => ['Domain Admins', 'Helpdesk_Operators'], 'enabled' => true, 'inactive_days' => 2],
                                'svc_backup' => ['type' => 'service', 'ou' => 'OU=IT_Services', 'groups' => ['Domain Admins', 'Backup_Operators'], 'enabled' => true, 'inactive_days' => 1],
                                'WS-FIN-09' => ['type' => 'computer', 'ou' => 'CN=Computers', 'groups' => ['Domain Computers'], 'enabled' => true, 'inactive_days' => 0],
                            ],
                            'gpo_links' => [
                                'OU=Workstations' => ['Legacy_Weak_Auth_GPO'],
                                'OU=Domain_Controllers' => [],
                            ],
                            'inactive_account_disabled' => false,
                            'intern_removed_domain_admin' => false,
                            'service_acct_least_priv' => false,
                            'workstation_ou_organized' => false,
                            'gpo_links_remediated' => false,
                        ],
                    ],
                    'initial_edges' => [
                        ['id' => 'e38-1', 'source' => 'dc-38', 'target' => 'ou-38', 'cable_type' => 'ethernet', 'animated' => true],
                        ['id' => 'e38-2', 'source' => 'ou-38', 'target' => 'gpo-38', 'cable_type' => 'ethernet', 'animated' => true],
                        ['id' => 'e38-3', 'source' => 'ou-38', 'target' => 'ws-38', 'cable_type' => 'ethernet', 'animated' => true],
                    ],
                    'initial_firewall_rules' => [],
                    'logs' => [
                        ['timestamp' => '2026-12-04 15:20:04', 'source' => 'DC-01', 'severity' => 'ALERT', 'message' => 'Event 4672: Intern account t.intern and service account svc_backup hold Domain Admins privilege!'],
                        ['timestamp' => '2026-12-04 15:20:19', 'source' => 'DC-01', 'severity' => 'ALERT', 'message' => 'Stale user j.former (185 days inactive) remains enabled in OU=Finance.'],
                    ],
                    'files' => [
                        [
                            'path' => '/home/trainee/ad_health_report.txt',
                            'size' => '410 B',
                            'permissions' => '-rw-r--r--',
                            'content' => "ACTIVE DIRECTORY SECURITY AUDIT (corp.greg-hub.example)\n- j.former: Enabled, 185d inactive in OU=Finance -> Disable & move to OU=Disabled_Accounts\n- t.intern & svc_backup: Excessive Domain Admins membership\n- WS-FIN-09: In default CN=Computers -> Move to OU=Workstations\n- GPOs: Unlink Legacy_Weak_Auth_GPO; link Baseline_Workstation_GPO & Tier0_Admin_Hardening_GPO\n",
                        ],
                    ],
                ],
                'success_conditions_json' => ['required_flags' => ['inactive_account_disabled', 'intern_removed_domain_admin', 'service_acct_least_priv', 'workstation_ou_organized', 'gpo_links_remediated']],
                'remediation_actions_json' => ['Organize OUs, disable inactive accounts, remove excessive Domain Admins, and fix GPO links.'],
                'hints_json' => [
                    'Hint 1: Open `AD Security` in the Bottom Tool Dock.',
                    'Hint 2: Disable j.former + move to OU=Disabled_Accounts; move WS-FIN-09 to OU=Workstations; remove Domain Admins from t.intern & svc_backup; fix GPO links.',
                ],
            ]
        );

        $template = WorksheetTemplate::updateOrCreate(
            ['lab_version_id' => $version->id],
            [
                'title' => 'LAB-38 Practical Worksheet: Active Directory Security Fundamentals',
                'instructions' => 'Complete the 6-column Directory Object Audit Table, answer the Tier-0 concept question, attach evidence, and submit.',
                'sections_json' => [
                    ['key' => 'observations', 'title' => '1. Active Directory Object & GPO Audit Table'],
                    ['key' => 'analysis', 'title' => '2. Active Directory Tiering & Privilege Concepts'],
                    ['key' => 'evidence', 'title' => '3. Directory Remediation & Auth Log Evidence'],
                    ['key' => 'recommendations', 'title' => '4. Enterprise AD Hardening Recommendations'],
                ],
            ]
        );

        WorksheetQuestion::where('worksheet_template_id', $template->id)->delete();
        $questions = [
            [
                'section_key' => 'observations',
                'question_type' => 'table',
                'prompt' => 'Complete the 6-column Active Directory Security Remediation Table.',
                'config' => [
                    'columns' => ['Directory object', 'Organizational unit', 'Group membership', 'Identified weakness', 'Correction', 'Verification'],
                    'rows' => [
                        ['j.former', 'OU=Finance', 'Finance_Users', '', '', ''],
                        ['t.intern', 'OU=Internship', 'Domain Admins', '', '', ''],
                        ['svc_backup', 'OU=IT_Services', 'Domain Admins, Backup_Operators', '', '', ''],
                        ['WS-FIN-09', 'CN=Computers', 'Domain Computers', '', '', ''],
                        ['OU=Workstations / DC', 'GPO Links', 'Legacy_Weak_Auth_GPO', '', '', ''],
                    ],
                ],
                'answer_key' => ['expected_values' => ['disabled_accounts', 'domain admins', 'backup_operators', 'ou=workstations', 'tier0']],
                'max_marks' => 8,
                'assessment_category' => AssessmentCategory::WORKSHEET->value,
            ],
            [
                'section_key' => 'analysis',
                'question_type' => 'mcq',
                'prompt' => 'Why should newly joined workstations be moved out of the default `CN=Computers` container into a dedicated `OU=Workstations` Organizational Unit?',
                'config' => [
                    'options' => [
                        'Group Policy Objects (GPOs) cannot be linked directly to the default CN=Computers container, so workstations there miss baseline security policies.',
                        'CN=Computers automatically deletes computer accounts after 24 hours.',
                        'Workstations in CN=Computers cannot obtain IPv4 addresses.',
                        'Moving computers to an OU grants every user Domain Admin rights.',
                    ],
                ],
                'answer_key' => ['correct' => 'Group Policy Objects (GPOs) cannot be linked directly to the default CN=Computers container, so workstations there miss baseline security policies.'],
                'max_marks' => 7,
                'assessment_category' => AssessmentCategory::WORKSHEET->value,
            ],
            [
                'section_key' => 'evidence',
                'question_type' => 'evidence_drop',
                'prompt' => 'Drag at least 2 captured Evidence Cards (AD Posture 100% Clean + Simulated Auth Log Verification).',
                'config' => ['min_items' => 2],
                'answer_key' => ['min_items' => 2],
                'max_marks' => 10,
                'assessment_category' => AssessmentCategory::EVIDENCE->value,
            ],
            [
                'section_key' => 'recommendations',
                'question_type' => 'long_text',
                'prompt' => 'Recommend Active Directory defensive architecture controls (tiered administration, minimal Domain Admins, gMSA service accounts, stale account cleanup, and DC audit monitoring).',
                'config' => ['min_words' => 15, 'placeholder' => 'Recommend Tier-0 separation, pruning Domain Admins, automated stale account disablement, OU-scoped GPOs, DC audit logging...'],
                'answer_key' => ['keywords' => ['tier', 'domain', 'ou', 'gpo', 'inactive', 'privilege', 'audit']],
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
                'category' => 'component', 'key' => 'ad_all_five_remediated',
                'description' => 'AD Hardening: Disable & move inactive account, prune Domain Admins, organize workstation OU, and remediate GPO links.',
                'rule' => ['type' => 'simulation_flags_passed', 'namespace' => 'ad_sec_lab', 'required_flags' => ['inactive_account_disabled', 'intern_removed_domain_admin', 'service_acct_least_priv', 'workstation_ou_organized', 'gpo_links_remediated']],
                'max_marks' => 20,
            ],
            [
                'category' => 'procedure', 'key' => 'ad_console_used',
                'description' => 'Directory Administration: Inspect & remediate AD objects in the AD Security Workbench.',
                'rule' => ['type' => 'tool_used', 'tools' => ['ad_sec_lab']],
                'max_marks' => 20,
            ],
            [
                'category' => 'procedure', 'key' => 'ad_report_reviewed',
                'description' => 'Health Audit: Review `/home/trainee/ad_health_report.txt` in Kali Terminal.',
                'rule' => ['type' => 'command_executed', 'patterns' => ['ad_health_report.txt']],
                'max_marks' => 10,
            ],
            [
                'category' => 'evidence', 'key' => 'ad_capture_evidence',
                'description' => 'Evidence: Capture at least 3 AD directory and auth log evidence cards.',
                'rule' => ['type' => 'min_evidence', 'count' => 3],
                'max_marks' => 15,
            ],
            [
                'category' => 'evidence', 'key' => 'ad_attach_evidence',
                'description' => 'Evidence: Attach at least 2 evidence cards to the Worksheet.',
                'rule' => ['type' => 'worksheet_evidence_attached', 'count' => 2],
                'max_marks' => 10,
            ],
            [
                'category' => 'worksheet', 'key' => 'ad_worksheet_matrix',
                'description' => 'Worksheet: Accurate 6-column AD Audit Table and OU/GPO concept analysis.',
                'rule' => ['type' => 'worksheet_category_score', 'category' => 'worksheet'],
                'max_marks' => 15,
            ],
            [
                'category' => 'recommendations', 'key' => 'ad_recommendations',
                'description' => 'Recommendations: Enterprise Active Directory hardening strategy.',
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
