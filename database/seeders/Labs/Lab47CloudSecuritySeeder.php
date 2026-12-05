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

class Lab47CloudSecuritySeeder extends Seeder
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
            ['lab_code' => 'LAB-47'],
            [
                'course_id' => $course->id, 'lab_type' => 'core_simulator', 'domain_tag' => 'Cloud Security & Storage Permissions',
                'title' => 'Cloud Security and Storage Permissions', 'slug' => 'lab-47-cloud-security-and-storage-permissions',
                'summary' => 'Audit and harden simulated cloud resources (Object Storage, IAM, Virtual Machines, Security Groups, and Audit Logs) without real cloud credentials; remediate public buckets, wildcard IAM policies, exposed admin ports, missing encryption/logging, and complete a shared-responsibility exercise.',
                'difficulty' => 'Intermediate', 'estimated_minutes' => 55, 'max_score' => 100, 'competency_threshold' => 75, 'is_published' => true, 'sort_order' => 47,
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
            ['status' => 'published', 'changelog' => 'Initial production release of LAB-47: Cloud Security and Storage Permissions.', 'default_time_limit_minutes' => 55, 'published_at' => now(), 'created_by' => $admin?->id]
        );

        $initialNodes = [
            ['node_uid' => 'cloud-iam-47', 'component_key' => 'cloud_iam_console', 'label' => 'Cloud IAM & Audit Console', 'x' => 70, 'y' => 170, 'config' => ['region' => 'sim-west-1', 'audit_trail' => false, 'status' => 'alert']],
            ['node_uid' => 'cloud-vm-47', 'component_key' => 'linux_server', 'label' => 'Cloud App VM (SG 0.0.0.0/0)', 'x' => 350, 'y' => 90, 'config' => ['ip_address' => '198.51.100.80', 'status' => 'alert']],
            ['node_uid' => 'cloud-s3-47', 'component_key' => 'cloud_storage_bucket', 'label' => 'greg-training-invoices-sim', 'x' => 350, 'y' => 255, 'config' => ['bucket' => 'greg-training-invoices-sim', 'public_access' => true, 'status' => 'alert']],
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
                'brief_markdown' => "### SIMULATED CLOUD SECURITY CONSOLE (ZERO REAL CLOUD CREDENTIALS)\nHarden five misconfigured cloud resources inside the isolated training console:\n1. **Object Storage Bucket (`greg-training-invoices-sim`):** Public Read ACL -> Block Public Access.\n2. **Storage Encryption:** Plaintext -> Enable AES-256 / KMS encryption-at-rest.\n3. **IAM User (`iam_app_user`):** Wildcard `*:*` Admin -> Scope to least-privilege read on Invoices only.\n4. **Security Group (Ports 22/3389):** Open `0.0.0.0/0` -> Restrict to Bastion `192.0.2.10/32`.\n5. **Cloud Audit Trail:** Disabled -> Enable multi-region audit logging.\n\nOpen **`Cloud Sec`**, remediate all 5 controls, verify authorized app access stays green, complete the **Shared-Responsibility** classification & 6-column worksheet (`Cloud resource | Existing configuration | Risk | Responsible party | Correction | Verification`), and submit.",
                'learning_objectives_json' => [
                    'Remediate overly permissive object storage, wildcard IAM policies, exposed admin security groups, and missing encryption/audit logging.',
                    'Classify security responsibilities accurately under the Cloud Shared Responsibility Model (Customer vs Cloud Provider).',
                    'Verify authorized application access remains functional after cloud hardening.',
                ],
                'required_equipment_json' => ['Cloud IAM & Audit Console', 'Cloud App VM', 'Cloud Object Storage Bucket'],
                'required_tools_json' => ['cloud_sec_lab'],
                'guided_steps_json' => [
                    ['step' => 1, 'title' => 'Inspect Cloud Misconfigurations', 'detail' => 'Open `Cloud Sec` to observe all 5 failing cloud checks. Capture Before Evidence.'],
                    ['step' => 2, 'title' => 'Harden All 5 Cloud Security Controls', 'detail' => 'Toggle Private Bucket, KMS Encryption, Least-Privilege IAM, Bastion-only Security Group, and Cloud Audit Trail ON.'],
                    ['step' => 3, 'title' => 'Complete Shared-Responsibility & 6-Column Worksheet', 'detail' => 'Capture After Evidence, complete the 6-column table & Shared Responsibility matching, and submit.'],
                ],
                'expected_actions_json' => ['bucket_private', 'bucket_encrypted', 'iam_least_privilege', 'sg_admin_restricted', 'audit_logging_enabled'],
                'valid_transitions_json' => ['cloud_console_hardened'],
                'simulated_data_json' => [
                    'initial_simulation_flags' => [
                        'cloud_sec_lab' => [
                            'bucket_private' => false, 'bucket_encrypted' => false, 'iam_least_privilege' => false,
                            'sg_admin_restricted' => false, 'audit_logging_enabled' => false,
                        ],
                    ],
                    'initial_edges' => [
                        ['id' => 'e47-1', 'source' => 'cloud-iam-47', 'target' => 'cloud-vm-47', 'cable_type' => 'ethernet', 'animated' => true],
                        ['id' => 'e47-2', 'source' => 'cloud-iam-47', 'target' => 'cloud-s3-47', 'cable_type' => 'ethernet', 'animated' => true],
                    ],
                    'initial_firewall_rules' => [],
                    'logs' => [['timestamp' => '2026-12-04 17:10:00', 'source' => 'cloud-iam-47', 'severity' => 'ALERT', 'message' => 'CSPM Finding: Bucket greg-training-invoices-sim is PUBLIC; IAM user holds *:*; SSH 22 open to 0.0.0.0/0.']],
                    'files' => [['path' => '/home/trainee/cloud_cspm_audit.txt', 'size' => '340 B', 'permissions' => '-rw-r--r--', 'content' => "SIMULATED CLOUD CSPM REPORT\n1. greg-training-invoices-sim: PUBLIC + Unencrypted\n2. iam_app_user: Wildcard *:* admin policy\n3. SG-App-01: TCP/22 & 3389 open to 0.0.0.0/0\n4. Cloud Audit Trail: DISABLED\n"]],
                ],
                'success_conditions_json' => ['required_flags' => ['bucket_private', 'bucket_encrypted', 'iam_least_privilege', 'sg_admin_restricted', 'audit_logging_enabled']],
                'remediation_actions_json' => ['Block public bucket access, enable KMS encryption, scope IAM, restrict Security Group, enable Audit Trail.'],
                'hints_json' => ['Hint 1: Open `Cloud Sec` in the Bottom Tool Dock and enforce all 5 controls.'],
            ]
        );

        $template = WorksheetTemplate::updateOrCreate(
            ['lab_version_id' => $version->id],
            [
                'title' => 'LAB-47 Practical Worksheet: Cloud Security & Storage Permissions',
                'instructions' => 'Complete the 6-column Cloud Security Table, classify Shared Responsibilities, attach evidence, and submit.',
                'sections_json' => [
                    ['key' => 'observations', 'title' => '1. Cloud Resource Hardening Matrix'],
                    ['key' => 'analysis', 'title' => '2. Cloud Shared Responsibility Classification'],
                    ['key' => 'evidence', 'title' => '3. Cloud Console & Verification Evidence'],
                    ['key' => 'recommendations', 'title' => '4. Cloud Security Posture Governance'],
                ],
            ]
        );

        WorksheetQuestion::where('worksheet_template_id', $template->id)->delete();
        $questions = [
            [
                'section_key' => 'observations', 'question_type' => 'table',
                'prompt' => 'Complete the 6-column Cloud Security Remediation Table.',
                'config' => [
                    'columns' => ['Cloud resource', 'Existing configuration', 'Risk', 'Responsible party', 'Correction', 'Verification'],
                    'rows' => [
                        ['Object Bucket (greg-training-invoices-sim)', 'Public & Unencrypted', '', 'Customer', '', ''],
                        ['IAM Policy (iam_app_user)', 'Wildcard *:*', '', 'Customer', '', ''],
                        ['Security Group (Ports 22/3389)', '0.0.0.0/0 Open', '', 'Customer', '', ''],
                        ['Cloud Audit Trail', 'Disabled', '', 'Customer', '', ''],
                    ],
                ],
                'answer_key' => ['expected_values' => ['403', 'kms', 'least', 'bastion', 'audit']],
                'max_marks' => 8, 'assessment_category' => AssessmentCategory::WORKSHEET->value,
            ],
            [
                'section_key' => 'analysis', 'question_type' => 'matching',
                'prompt' => 'Classify each security task under the Cloud Shared Responsibility Model (IaaS).',
                'config' => [
                    'pairs' => [
                        ['left' => 'Physical data-center security & hypervisor hardware', 'options' => ['Cloud Provider', 'Customer']],
                        ['left' => 'Object storage bucket ACLs & customer data encryption', 'options' => ['Cloud Provider', 'Customer']],
                        ['left' => 'IAM least-privilege roles & VM Security Group rules', 'options' => ['Cloud Provider', 'Customer']],
                    ],
                ],
                'answer_key' => [
                    'Physical data-center security & hypervisor hardware' => 'Cloud Provider',
                    'Object storage bucket ACLs & customer data encryption' => 'Customer',
                    'IAM least-privilege roles & VM Security Group rules' => 'Customer',
                ],
                'max_marks' => 7, 'assessment_category' => AssessmentCategory::WORKSHEET->value,
            ],
            [
                'section_key' => 'evidence', 'question_type' => 'evidence_drop',
                'prompt' => 'Drag at least 2 captured Cloud Hardening & Verification Evidence Cards here.',
                'config' => ['min_items' => 2], 'answer_key' => ['min_items' => 2], 'max_marks' => 10, 'assessment_category' => AssessmentCategory::EVIDENCE->value,
            ],
            [
                'section_key' => 'recommendations', 'question_type' => 'long_text',
                'prompt' => 'Recommend ongoing cloud security governance (account-wide Block Public Access, Infrastructure-as-Code policy checks, IAM least privilege, continuous CSPM drift alerting).',
                'config' => ['min_words' => 15, 'placeholder' => 'Recommend Block Public Access defaults, KMS encryption, IaC scanning, CSPM drift alerts, audit log retention...'],
                'answer_key' => ['keywords' => ['public', 'iam', 'encryption', 'security', 'audit', 'responsibility', 'cspm']],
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
            ['category' => 'component', 'key' => 'cloud_all_five_hardened', 'description' => 'Cloud Hardening: Block public bucket, enable KMS encryption, scope IAM, restrict SG, enable Audit Trail.', 'rule' => ['type' => 'simulation_flags_passed', 'namespace' => 'cloud_sec_lab', 'required_flags' => ['bucket_private', 'bucket_encrypted', 'iam_least_privilege', 'sg_admin_restricted', 'audit_logging_enabled']], 'max_marks' => 20],
            ['category' => 'procedure', 'key' => 'cloud_console_used', 'description' => 'Cloud Console: Remediate and verify controls in `Cloud Sec`.', 'rule' => ['type' => 'tool_used', 'tools' => ['cloud_sec_lab']], 'max_marks' => 20],
            ['category' => 'procedure', 'key' => 'cloud_cspm_reviewed', 'description' => 'CSPM Audit: Review `/home/trainee/cloud_cspm_audit.txt` in Kali Terminal.', 'rule' => ['type' => 'command_executed', 'patterns' => ['cloud_cspm_audit.txt']], 'max_marks' => 10],
            ['category' => 'evidence', 'key' => 'cloud_capture_evidence', 'description' => 'Evidence: Capture at least 3 cloud posture evidence cards.', 'rule' => ['type' => 'min_evidence', 'count' => 3], 'max_marks' => 15],
            ['category' => 'evidence', 'key' => 'cloud_attach_evidence', 'description' => 'Evidence: Attach at least 2 evidence cards to Worksheet.', 'rule' => ['type' => 'worksheet_evidence_attached', 'count' => 2], 'max_marks' => 10],
            ['category' => 'worksheet', 'key' => 'cloud_worksheet_score', 'description' => 'Worksheet: Accurate 6-column table & Shared Responsibility classification.', 'rule' => ['type' => 'worksheet_category_score', 'category' => 'worksheet'], 'max_marks' => 15],
            ['category' => 'recommendations', 'key' => 'cloud_recommendations', 'description' => 'Recommendations: Enterprise cloud security governance.', 'rule' => ['type' => 'worksheet_category_score', 'category' => 'recommendations'], 'max_marks' => 10],
        ];
        foreach ($criteria as $cIdx => $crit) {
            AssessmentCriterion::create([
                'lab_version_id' => $version->id, 'category' => $crit['category'], 'criterion_key' => $crit['key'],
                'description' => $crit['description'], 'rule_json' => $crit['rule'], 'max_marks' => $crit['max_marks'], 'sort_order' => $cIdx + 1,
            ]);
        }
    }
}
