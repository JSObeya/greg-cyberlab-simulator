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

class Lab35RbacLeastPrivilegeSeeder extends Seeder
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
            ['lab_code' => 'LAB-35'],
            [
                'course_id' => $course->id,
                'lab_type' => 'core_simulator',
                'domain_tag' => 'IAM, RBAC & Least Privilege',
                'title' => 'Role-Based Access Control and Least Privilege',
                'slug' => 'lab-35-role-based-access-control-and-least-privilege',
                'summary' => 'Audit fictional users, departments, roles, permission cards, and confidential assets inside an interactive Role-Permission Matrix; remediate excessive privileges, dormant accounts, inappropriate admin access, and Segregation-of-Duties conflicts.',
                'difficulty' => 'Intermediate',
                'estimated_minutes' => 55,
                'max_score' => 100,
                'competency_threshold' => 75,
                'is_published' => true,
                'sort_order' => 35,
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
            ['status' => 'published', 'changelog' => 'Initial production release of LAB-35: Role-Based Access Control and Least Privilege.', 'default_time_limit_minutes' => 55, 'published_at' => now(), 'created_by' => $admin?->id]
        );

        $initialNodes = [
            ['node_uid' => 'ws-35', 'component_key' => 'windows_workstation', 'label' => 'Departmental Users (5)', 'x' => 60, 'y' => 170, 'config' => ['ip_address' => '192.0.2.20', 'status' => 'online']],
            ['node_uid' => 'iam-35', 'component_key' => 'identity_directory', 'label' => 'RBAC Role-Permission Matrix', 'x' => 310, 'y' => 170, 'config' => ['ip_address' => '198.51.100.45', 'least_privilege' => false, 'status' => 'alert']],
            ['node_uid' => 'app-35', 'component_key' => 'application_server', 'label' => 'ERP / HR / Helpdesk Apps', 'x' => 560, 'y' => 170, 'config' => ['ip_address' => '198.51.100.25', 'status' => 'warning']],
            ['node_uid' => 'vault-35', 'component_key' => 'confidential_vault', 'label' => 'Confidential Finance & Audit Vault', 'x' => 810, 'y' => 170, 'config' => ['classification' => 'Restricted', 'status' => 'online']],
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
                'brief_markdown' => "### QUARTERLY ACCESS REVIEW — RBAC, LEAST PRIVILEGE & SEGREGATION OF DUTIES\nConduct a quarterly IAM access review across Finance, HR, IT Operations, and Internship accounts.\n\n**Access Governance Violations Identified:**\n1. `chidi.intern` (Internship) inappropriately holds `System_Admin` -> reassign to `ReadOnly_Intern`.\n2. `emeka.former` resigned 90 days ago yet remains `active` with `Finance_SuperUser` -> disable dormant account.\n3. `ada.finance` holds `Finance_SuperUser` creating a **Segregation-of-Duties (SoD)** conflict (both `Create_Vendor` and `Approve_Payment`) -> reassign to `Finance_Analyst` or `Finance_Approver`.\n4. `HR_Officer` (`bola.hr`) holds excessive `Delete_Audit_Logs` permission -> revoke `Delete_Audit_Logs` while preserving HR duties.\n5. Confirm `damilola.ops` (`IT_Helpdesk`) retains only legitimate `Reset_User_Password` & `View_Tickets`.\n\n**Tasks:**\n1. Open the **`RBAC Matrix`** tab, drag/toggle permissions on roles, reassign users, and disable the dormant account.\n2. Verify 5/5 Simulated Access Tests pass, capture Evidence Cards, and complete the 7-column worksheet (`User | Department | Required access | Existing access | Excessive permission | Corrective action | Test result`).",
                'learning_objectives_json' => [
                    'Identify excessive privileges, dormant accounts, inappropriate admin rights, and Segregation-of-Duties (SoD) conflicts.',
                    'Redesign role-permission matrices strictly according to least privilege and business responsibilities.',
                    'Verify allowed vs denied operations via simulated access tests.',
                ],
                'required_equipment_json' => ['Departmental Users', 'RBAC Role-Permission Matrix', 'ERP/HR/Helpdesk Apps', 'Confidential Asset Vault'],
                'required_tools_json' => ['rbac_matrix_lab'],
                'guided_steps_json' => [
                    ['step' => 1, 'title' => 'Review Users & Baseline Access Tests', 'detail' => 'Open `RBAC Matrix` to observe 4 failing access governance tests. Capture Before Evidence.'],
                    ['step' => 2, 'title' => 'Reassign Users & Disable Dormant Account', 'detail' => 'Assign `chidi.intern` -> `ReadOnly_Intern`, `ada.finance` -> `Finance_Analyst`, and set `emeka.former` -> `disabled`.'],
                    ['step' => 3, 'title' => 'Prune Excessive Role Permission', 'detail' => 'Revoke `Delete_Audit_Logs` from `HR_Officer` and verify 5/5 Simulated Access Tests pass.'],
                    ['step' => 4, 'title' => 'Complete 7-Column Worksheet & Submit', 'detail' => 'Attach 2+ Evidence Cards, complete the 7-column review table, SoD question, and recommendations, then submit.'],
                ],
                'expected_actions_json' => ['intern_demoted', 'dormant_disabled', 'sod_conflict_resolved', 'hr_excess_removed', 'helpdesk_least_priv_ok'],
                'valid_transitions_json' => ['rbac_least_privilege_enforced'],
                'simulated_data_json' => [
                    'initial_simulation_flags' => [
                        'rbac_lab' => [
                            'users' => [
                                'ada.finance' => ['name' => 'Ada Obi', 'dept' => 'Finance', 'role' => 'Finance_SuperUser', 'status' => 'active'],
                                'bola.hr' => ['name' => 'Bola Musa', 'dept' => 'HR', 'role' => 'HR_Officer', 'status' => 'active'],
                                'chidi.intern' => ['name' => 'Chidi Eze', 'dept' => 'Internship', 'role' => 'System_Admin', 'status' => 'active'],
                                'damilola.ops' => ['name' => 'Damilola Ade', 'dept' => 'IT Operations', 'role' => 'IT_Helpdesk', 'status' => 'active'],
                                'emeka.former' => ['name' => 'Emeka Nnaji (Resigned 90d ago)', 'dept' => 'Finance', 'role' => 'Finance_SuperUser', 'status' => 'active'],
                            ],
                            'role_permissions' => [
                                'Finance_Analyst' => ['View_Ledger', 'Create_Vendor'],
                                'Finance_Approver' => ['View_Ledger', 'Approve_Payment'],
                                'HR_Officer' => ['View_Employee_Files', 'Update_Leave', 'Delete_Audit_Logs'],
                                'IT_Helpdesk' => ['Reset_User_Password', 'View_Tickets'],
                                'ReadOnly_Intern' => ['Read_Training_Docs'],
                            ],
                            'intern_demoted' => false,
                            'dormant_disabled' => false,
                            'sod_conflict_resolved' => false,
                            'hr_excess_removed' => false,
                            'helpdesk_least_priv_ok' => false,
                        ],
                    ],
                    'initial_edges' => [
                        ['id' => 'e35-1', 'source' => 'ws-35', 'target' => 'iam-35', 'cable_type' => 'ethernet', 'animated' => true],
                        ['id' => 'e35-2', 'source' => 'iam-35', 'target' => 'app-35', 'cable_type' => 'ethernet', 'animated' => true],
                        ['id' => 'e35-3', 'source' => 'app-35', 'target' => 'vault-35', 'cable_type' => 'ethernet', 'animated' => true],
                    ],
                    'initial_firewall_rules' => [],
                    'logs' => [
                        ['timestamp' => '2026-12-04 15:01:12', 'source' => 'iam-35', 'severity' => 'ALERT', 'message' => 'Dormant account emeka.former (90 days post-termination) still active in Finance_SuperUser.'],
                        ['timestamp' => '2026-12-04 15:01:40', 'source' => 'iam-35', 'severity' => 'ALERT', 'message' => 'SoD Audit Violation: ada.finance can both Create_Vendor and Approve_Payment; chidi.intern holds System_Admin.'],
                    ],
                    'files' => [
                        [
                            'path' => '/home/trainee/iam_access_review.txt',
                            'size' => '420 B',
                            'permissions' => '-rw-r--r--',
                            'content' => "QUARTERLY IAM ACCESS REVIEW\nada.finance (Finance): Finance_SuperUser -> SoD conflict (separate Create_Vendor & Approve_Payment)\nbola.hr (HR): HR_Officer has excessive Delete_Audit_Logs\nchidi.intern (Internship): System_Admin -> must be ReadOnly_Intern\nemeka.former (Finance): Resigned 90d ago -> must be DISABLED\ndamilola.ops (IT Ops): IT_Helpdesk -> Least privilege compliant\n",
                        ],
                    ],
                ],
                'success_conditions_json' => ['required_flags' => ['intern_demoted', 'dormant_disabled', 'sod_conflict_resolved', 'hr_excess_removed', 'helpdesk_least_priv_ok']],
                'remediation_actions_json' => ['Enforce least privilege, disable dormant accounts, separate SoD duties, and revoke excessive HR permissions.'],
                'hints_json' => [
                    'Hint 1: Open `RBAC Matrix` in the Bottom Tool Dock.',
                    'Hint 2: Reassign chidi.intern -> ReadOnly_Intern, ada.finance -> Finance_Analyst, disable emeka.former, and revoke Delete_Audit_Logs from HR_Officer.',
                ],
            ]
        );

        $template = WorksheetTemplate::updateOrCreate(
            ['lab_version_id' => $version->id],
            [
                'title' => 'LAB-35 Practical Worksheet: RBAC and Least Privilege',
                'instructions' => 'Complete the 7-column Access Review Matrix, explain Segregation of Duties, attach evidence, and submit.',
                'sections_json' => [
                    ['key' => 'observations', 'title' => '1. User Access & Least Privilege Review Matrix'],
                    ['key' => 'analysis', 'title' => '2. Role Design & Segregation of Duties'],
                    ['key' => 'evidence', 'title' => '3. Simulated Access Test Evidence'],
                    ['key' => 'recommendations', 'title' => '4. Periodic IAM Access Governance Recommendations'],
                ],
            ]
        );

        WorksheetQuestion::where('worksheet_template_id', $template->id)->delete();
        $questions = [
            [
                'section_key' => 'observations',
                'question_type' => 'table',
                'prompt' => 'Complete the 7-column RBAC & Least Privilege Access Review Table.',
                'config' => [
                    'columns' => ['User', 'Department', 'Required access', 'Existing access', 'Excessive permission', 'Corrective action', 'Test result'],
                    'rows' => [
                        ['ada.finance', 'Finance', '', '', '', '', ''],
                        ['bola.hr', 'HR', '', '', '', '', ''],
                        ['chidi.intern', 'Internship', '', '', '', '', ''],
                        ['emeka.former', 'Finance (Former)', '', '', '', '', ''],
                        ['damilola.ops', 'IT Operations', '', '', '', '', ''],
                    ],
                ],
                'answer_key' => ['expected_values' => ['sod', 'delete_audit_logs', 'readonly_intern', 'disabled', 'denied']],
                'max_marks' => 8,
                'assessment_category' => AssessmentCategory::WORKSHEET->value,
            ],
            [
                'section_key' => 'analysis',
                'question_type' => 'mcq',
                'prompt' => 'Why does allowing one employee to both `Create_Vendor` and `Approve_Payment` violate Segregation of Duties (SoD)?',
                'config' => [
                    'options' => [
                        'A single user could create a fictitious vendor and unilaterally authorize fraudulent payouts without independent oversight.',
                        'It slows down DNS resolution on the corporate LAN.',
                        'It prevents the user from logging in with MFA.',
                        'It disables HTTPS encryption on the finance server.',
                    ],
                ],
                'answer_key' => ['correct' => 'A single user could create a fictitious vendor and unilaterally authorize fraudulent payouts without independent oversight.'],
                'max_marks' => 7,
                'assessment_category' => AssessmentCategory::WORKSHEET->value,
            ],
            [
                'section_key' => 'evidence',
                'question_type' => 'evidence_drop',
                'prompt' => 'Drag at least 2 captured Evidence Cards (Before Access Violations + 5/5 Passing Least Privilege Access Tests).',
                'config' => ['min_items' => 2],
                'answer_key' => ['min_items' => 2],
                'max_marks' => 10,
                'assessment_category' => AssessmentCategory::EVIDENCE->value,
            ],
            [
                'section_key' => 'recommendations',
                'question_type' => 'long_text',
                'prompt' => 'Recommend ongoing IAM governance processes (joiner-mover-leaver automation, quarterly recertification, SoD matrix checks, and just-in-time privilege elevation).',
                'config' => ['min_words' => 15, 'placeholder' => 'Recommend automated offboarding, quarterly access reviews, SoD enforcement, least-privilege role templates...'],
                'answer_key' => ['keywords' => ['least', 'sod', 'dormant', 'review', 'role', 'offboarding', 'privilege']],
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
                'category' => 'component', 'key' => 'rbac_all_governance_checks_passed',
                'description' => 'Role Design & Least Privilege: Demote intern, disable dormant account, separate SoD duties, revoke HR audit-delete, preserve Helpdesk access.',
                'rule' => ['type' => 'simulation_flags_passed', 'namespace' => 'rbac_lab', 'required_flags' => ['intern_demoted', 'dormant_disabled', 'sod_conflict_resolved', 'hr_excess_removed', 'helpdesk_least_priv_ok']],
                'max_marks' => 20,
            ],
            [
                'category' => 'procedure', 'key' => 'rbac_matrix_used',
                'description' => 'Access Review: Audit roles, permissions, and tests in the RBAC Matrix Workbench.',
                'rule' => ['type' => 'tool_used', 'tools' => ['rbac_matrix_lab']],
                'max_marks' => 20,
            ],
            [
                'category' => 'procedure', 'key' => 'rbac_audit_file_checked',
                'description' => 'Review Report: Inspect `/home/trainee/iam_access_review.txt` in Kali Terminal.',
                'rule' => ['type' => 'command_executed', 'patterns' => ['iam_access_review.txt']],
                'max_marks' => 10,
            ],
            [
                'category' => 'evidence', 'key' => 'rbac_capture_evidence',
                'description' => 'Evidence: Capture at least 3 RBAC matrix and simulated access test evidence cards.',
                'rule' => ['type' => 'min_evidence', 'count' => 3],
                'max_marks' => 15,
            ],
            [
                'category' => 'evidence', 'key' => 'rbac_attach_evidence',
                'description' => 'Evidence: Attach at least 2 evidence cards to the Worksheet.',
                'rule' => ['type' => 'worksheet_evidence_attached', 'count' => 2],
                'max_marks' => 10,
            ],
            [
                'category' => 'worksheet', 'key' => 'rbac_worksheet_matrix',
                'description' => 'Worksheet: Accurate 7-column Access Review Table and Segregation-of-Duties analysis.',
                'rule' => ['type' => 'worksheet_category_score', 'category' => 'worksheet'],
                'max_marks' => 15,
            ],
            [
                'category' => 'recommendations', 'key' => 'rbac_recommendations',
                'description' => 'Recommendations: Enterprise IAM & least privilege governance controls.',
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
