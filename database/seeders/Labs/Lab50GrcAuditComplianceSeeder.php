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

class Lab50GrcAuditComplianceSeeder extends Seeder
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
            ['lab_code' => 'LAB-50'],
            [
                'course_id' => $course->id, 'lab_type' => 'core_simulator', 'domain_tag' => 'Governance, Risk & Compliance (GRC)',
                'title' => 'Cybersecurity Governance, Audit and Compliance', 'slug' => 'lab-50-cybersecurity-governance-audit-and-compliance',
                'summary' => 'Conduct an educational GRC control assessment across a fictional organization\'s policies, asset inventory, risk register, access records, backup reports, and incident logs; drag evidence documents onto framework-inspired controls, track corrective actions, and generate a printable educational audit report.',
                'difficulty' => 'Advanced', 'estimated_minutes' => 65, 'max_score' => 100, 'competency_threshold' => 75, 'is_published' => true, 'sort_order' => 50,
            ]
        );

        if ($cohort !== null) {
            CohortLaboratoryAssignment::updateOrCreate(
                ['cohort_id' => $cohort->id, 'laboratory_id' => $lab->id],
                ['allowed_modes_json' => ['guided', 'independent', 'assessment'], 'time_limit_minutes' => 65, 'due_at' => now()->addWeeks(3), 'assigned_by' => $admin?->id]
            );
        }

        $version = LabVersion::updateOrCreate(
            ['laboratory_id' => $lab->id, 'version_number' => '1.0'],
            ['status' => 'published', 'changelog' => 'Initial production release of LAB-50: Cybersecurity Governance, Audit and Compliance.', 'default_time_limit_minutes' => 65, 'published_at' => now(), 'created_by' => $admin?->id]
        );

        $initialNodes = [
            ['node_uid' => 'grc-50', 'component_key' => 'grc_dashboard_node', 'label' => 'GRC Control Assessment Dashboard', 'x' => 80, 'y' => 170, 'config' => ['scope' => 'Educational GRC Audit', 'status' => 'online']],
            ['node_uid' => 'ev-repo-50', 'component_key' => 'files_folders', 'label' => 'Policies, Risk Register & Audit Evidence', 'x' => 380, 'y' => 100, 'config' => ['classification' => 'Audit Repository', 'status' => 'warning']],
            ['node_uid' => 'vault-50', 'component_key' => 'confidential_vault', 'label' => 'Corrective-Action Tracker & Report', 'x' => 380, 'y' => 255, 'config' => ['classification' => 'Governance Output', 'status' => 'online']],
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
                'brief_markdown' => "### EDUCATIONAL GRC AUDIT & COMPLIANCE CAPSTONE (FICTIONAL ORGANIZATION)\n*Educational Notice: This practical exercise teaches evidence-based control auditing and is strictly distinct from formal regulatory, statutory, or accredited certification audits.*\n\n**Tasks:**\n1. Open **`GRC Audit`** in the Bottom Tool Dock.\n2. Drag each of the **4 Audit Evidence Documents** (`EV-ACCESS-REVIEW`, `EV-BACKUP-REPORT`, `EV-INCIDENT-LOG`, `EV-ASSET-INVENTORY`) onto its matching framework-inspired control requirement (`CTRL-IAM-01`, `CTRL-BKP-02`, `CTRL-IR-03`, `CTRL-AST-04`).\n3. Update at least **3 Corrective-Action Tracker** items with Responsible Role, Priority, Proposed Deadline, and Status (`In Progress` or `Verified`).\n4. Click **`Generate Printable Educational Audit Report`** to review and print the structured report.\n5. Capture Evidence Cards and complete the 7-column worksheet (`Control requirement | Available evidence | Compliance status | Identified gap | Risk | Recommendation | Verification`).",
                'learning_objectives_json' => [
                    'Map organizational audit evidence to framework-inspired cybersecurity controls (NIST CSF / ISO 27001 / CIS inspired).',
                    'Evaluate compliance gaps, assign risk levels, and manage a structured Corrective-Action Tracker (owner, priority, deadline, status).',
                    'Generate an educational cybersecurity audit report while distinguishing educational assessments from formal regulatory certification audits.',
                ],
                'required_equipment_json' => ['GRC Control Assessment Dashboard', 'Audit Evidence Repository', 'Corrective-Action Tracker'],
                'required_tools_json' => ['grc_audit_lab'],
                'guided_steps_json' => [
                    ['step' => 1, 'title' => 'Drag Evidence Docs onto 4 Controls', 'detail' => 'Open `GRC Audit` and drag `EV-ACCESS-REVIEW`, `EV-BACKUP-REPORT`, `EV-INCIDENT-LOG`, and `EV-ASSET-INVENTORY` onto their matching controls.'],
                    ['step' => 2, 'title' => 'Populate Corrective-Action Tracker', 'detail' => 'Assign Responsible Role, Deadline, and Status (`In Progress`/`Verified`) on at least 3 audit gaps.'],
                    ['step' => 3, 'title' => 'Generate Printable Audit Report & Submit', 'detail' => 'Generate the printable educational report, capture Evidence Cards, complete the 7-column worksheet, and submit.'],
                ],
                'expected_actions_json' => ['evidence_mapped_all', 'gaps_classified', 'corrective_tracker_complete', 'audit_report_generated'],
                'valid_transitions_json' => ['grc_audit_completed_and_report_generated'],
                'simulated_data_json' => [
                    'initial_simulation_flags' => [
                        'grc_audit_lab' => [
                            'evidence_mappings' => [],
                            'corrective_actions' => [
                                'CTRL-IAM-01' => ['owner' => '', 'priority' => 'High', 'deadline' => '', 'status' => 'Open'],
                                'CTRL-BKP-02' => ['owner' => '', 'priority' => 'High', 'deadline' => '', 'status' => 'Open'],
                                'CTRL-IR-03' => ['owner' => '', 'priority' => 'Medium', 'deadline' => '', 'status' => 'Open'],
                                'CTRL-AST-04' => ['owner' => '', 'priority' => 'Medium', 'deadline' => '', 'status' => 'Open'],
                            ],
                            'evidence_mapped_all' => false, 'gaps_classified' => false,
                            'corrective_tracker_complete' => false, 'audit_report_generated' => false,
                        ],
                    ],
                    'initial_edges' => [
                        ['id' => 'e50-1', 'source' => 'grc-50', 'target' => 'ev-repo-50', 'cable_type' => 'ethernet', 'animated' => true],
                        ['id' => 'e50-2', 'source' => 'grc-50', 'target' => 'vault-50', 'cable_type' => 'ethernet', 'animated' => true],
                    ],
                    'initial_firewall_rules' => [],
                    'logs' => [['timestamp' => '2026-12-04 17:45:00', 'source' => 'grc-50', 'severity' => 'INFO', 'message' => 'Educational GRC Audit Cycle Q4-2026 initialized with 4 controls and 4 evidence packages.']],
                    'files' => [['path' => '/home/trainee/grc_risk_register.txt', 'size' => '410 B', 'permissions' => '-rw-r--r--', 'content' => "FICTIONAL RISK REGISTER & POLICY SUMMARY\nCTRL-IAM-01 (High): 2 stale accounts pending offboarding\nCTRL-BKP-02 (High): Restore drill overdue 14 months\nCTRL-IR-03 (Medium): Post-incident checklist incomplete\nCTRL-AST-04 (Low): 3 new VMs missing owner tag\n"]],
                ],
                'success_conditions_json' => ['required_flags' => ['evidence_mapped_all', 'gaps_classified', 'corrective_tracker_complete', 'audit_report_generated']],
                'remediation_actions_json' => ['Map all 4 evidence docs, populate corrective-action tracker, and generate printable educational audit report.'],
                'hints_json' => ['Hint 1: Open `GRC Audit`, map all 4 evidence docs to controls, update 3+ corrective actions with owner/deadline/status, then click `Generate Printable Audit Report`.'],
            ]
        );

        $template = WorksheetTemplate::updateOrCreate(
            ['lab_version_id' => $version->id],
            [
                'title' => 'LAB-50 Practical Worksheet: Cybersecurity Governance, Audit and Compliance',
                'instructions' => 'Complete the 7-column GRC Control Assessment Table, distinguish educational vs regulatory audits, attach evidence, and submit.',
                'sections_json' => [
                    ['key' => 'observations', 'title' => '1. Control Assessment & Gap Matrix'],
                    ['key' => 'analysis', 'title' => '2. Audit Scope & Educational vs Regulatory Distinction'],
                    ['key' => 'evidence', 'title' => '3. Mapped Audit Evidence & Report Snapshot'],
                    ['key' => 'recommendations', 'title' => '4. Executive Governance & Continuous Compliance Recommendations'],
                ],
            ]
        );

        WorksheetQuestion::where('worksheet_template_id', $template->id)->delete();
        $questions = [
            [
                'section_key' => 'observations', 'question_type' => 'table',
                'prompt' => 'Complete the 7-column GRC Control Assessment Table.',
                'config' => [
                    'columns' => ['Control requirement', 'Available evidence', 'Compliance status', 'Identified gap', 'Risk', 'Recommendation', 'Verification'],
                    'rows' => [
                        ['CTRL-IAM-01 (Access Review & MFA)', 'EV-ACCESS-REVIEW', '', '', 'High', '', ''],
                        ['CTRL-BKP-02 (Immutable Backups & Restore)', 'EV-BACKUP-REPORT', '', '', 'High', '', ''],
                        ['CTRL-IR-03 (IR Playbook & Review)', 'EV-INCIDENT-LOG', '', '', 'Medium', '', ''],
                        ['CTRL-AST-04 (Asset Inventory)', 'EV-ASSET-INVENTORY', '', '', 'Low', '', ''],
                    ],
                ],
                'answer_key' => ['expected_values' => ['stale', 'restore', 'postmortem', 'owner', 'high']],
                'max_marks' => 8, 'assessment_category' => AssessmentCategory::WORKSHEET->value,
            ],
            [
                'section_key' => 'analysis', 'question_type' => 'mcq',
                'prompt' => 'How does an educational cybersecurity GRC practical assessment differ from a formal regulatory or accredited certification audit (e.g., ISO 27001 / SOC 2)?',
                'config' => ['options' => [
                    'Educational assessments build practical evidence-review and governance skills on fictional datasets and carry no legal, regulatory, or third-party accreditation attestation.',
                    'Educational assessments automatically grant legal ISO 27001 certification.',
                    'Formal regulatory audits do not require documentary evidence.',
                    'There is no difference between training exercises and statutory audits.',
                ]],
                'answer_key' => ['correct' => 'Educational assessments build practical evidence-review and governance skills on fictional datasets and carry no legal, regulatory, or third-party accreditation attestation.'],
                'max_marks' => 7, 'assessment_category' => AssessmentCategory::WORKSHEET->value,
            ],
            [
                'section_key' => 'evidence', 'question_type' => 'evidence_drop',
                'prompt' => 'Drag at least 2 captured GRC Control Mapping & Printable Audit Report Evidence Cards here.',
                'config' => ['min_items' => 2], 'answer_key' => ['min_items' => 2], 'max_marks' => 10, 'assessment_category' => AssessmentCategory::EVIDENCE->value,
            ],
            [
                'section_key' => 'recommendations', 'question_type' => 'long_text',
                'prompt' => 'Recommend a continuous governance and compliance program (risk-prioritized remediation, scheduled backup restore drills, automated access recertification, leadership reporting, and clear educational vs formal audit boundaries).',
                'config' => ['min_words' => 15, 'placeholder' => 'Recommend risk-prioritized corrective action tracking, quarterly restore drills, continuous evidence collection, executive reporting...'],
                'answer_key' => ['keywords' => ['risk', 'evidence', 'restore', 'governance', 'tracker', 'audit', 'compliance']],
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
            ['category' => 'component', 'key' => 'grc_audit_all_completed', 'description' => 'GRC Execution: Map all 4 evidence docs, update 3+ corrective actions, and generate printable educational audit report.', 'rule' => ['type' => 'simulation_flags_passed', 'namespace' => 'grc_audit_lab', 'required_flags' => ['evidence_mapped_all', 'gaps_classified', 'corrective_tracker_complete', 'audit_report_generated']], 'max_marks' => 20],
            ['category' => 'procedure', 'key' => 'grc_dashboard_used', 'description' => 'Audit Dashboard: Conduct evidence mapping & tracking in `GRC Audit`.', 'rule' => ['type' => 'tool_used', 'tools' => ['grc_audit_lab']], 'max_marks' => 20],
            ['category' => 'procedure', 'key' => 'grc_risk_register_reviewed', 'description' => 'Risk Register: Review `/home/trainee/grc_risk_register.txt` in Kali Terminal.', 'rule' => ['type' => 'command_executed', 'patterns' => ['grc_risk_register.txt']], 'max_marks' => 10],
            ['category' => 'evidence', 'key' => 'grc_capture_evidence', 'description' => 'Evidence: Capture at least 3 GRC mapping & audit report evidence cards.', 'rule' => ['type' => 'min_evidence', 'count' => 3], 'max_marks' => 15],
            ['category' => 'evidence', 'key' => 'grc_attach_evidence', 'description' => 'Evidence: Attach at least 2 evidence cards to Worksheet.', 'rule' => ['type' => 'worksheet_evidence_attached', 'count' => 2], 'max_marks' => 10],
            ['category' => 'worksheet', 'key' => 'grc_worksheet_score', 'description' => 'Worksheet: Accurate 7-column GRC Control Table & educational vs regulatory distinction.', 'rule' => ['type' => 'worksheet_category_score', 'category' => 'worksheet'], 'max_marks' => 15],
            ['category' => 'recommendations', 'key' => 'grc_recommendations', 'description' => 'Recommendations: Continuous governance & risk-based remediation.', 'rule' => ['type' => 'worksheet_category_score', 'category' => 'recommendations'], 'max_marks' => 10],
        ];
        foreach ($criteria as $cIdx => $crit) {
            AssessmentCriterion::create([
                'lab_version_id' => $version->id, 'category' => $crit['category'], 'criterion_key' => $crit['key'],
                'description' => $crit['description'], 'rule_json' => $crit['rule'], 'max_marks' => $crit['max_marks'], 'sort_order' => $cIdx + 1,
            ]);
        }
    }
}
