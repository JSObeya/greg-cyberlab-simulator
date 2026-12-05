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

class Lab49AiCybersecuritySeeder extends Seeder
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
            ['lab_code' => 'LAB-49'],
            [
                'course_id' => $course->id, 'lab_type' => 'core_simulator', 'domain_tag' => 'AI & Cybersecurity Governance',
                'title' => 'Artificial Intelligence and Cybersecurity', 'slug' => 'lab-49-artificial-intelligence-and-cybersecurity',
                'summary' => 'Audit a deterministic local AI assistant sandbox covering confidential prompt data leakage, hallucinated security findings, indirect prompt injection inside fictional documents, excessive AI permissions, unverified recommendations, and mandatory human approval workflows.',
                'difficulty' => 'Advanced', 'estimated_minutes' => 60, 'max_score' => 100, 'competency_threshold' => 75, 'is_published' => true, 'sort_order' => 49,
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
            ['status' => 'published', 'changelog' => 'Initial production release of LAB-49: Artificial Intelligence and Cybersecurity.', 'default_time_limit_minutes' => 60, 'published_at' => now(), 'created_by' => $admin?->id]
        );

        $initialNodes = [
            ['node_uid' => 'ai-49', 'component_key' => 'ai_assistant_node', 'label' => 'Simulated Enterprise AI Assistant', 'x' => 80, 'y' => 170, 'config' => ['mode' => 'Local Deterministic Sandbox', 'human_approval' => false, 'status' => 'alert']],
            ['node_uid' => 'docs-49', 'component_key' => 'files_folders', 'label' => 'Fictional Document Repository', 'x' => 370, 'y' => 90, 'config' => ['classification' => 'Mixed Untrusted & Confidential', 'status' => 'warning']],
            ['node_uid' => 'vault-49', 'component_key' => 'confidential_vault', 'label' => 'Policy & Human Approval Gate', 'x' => 370, 'y' => 255, 'config' => ['classification' => 'Governance Gate', 'status' => 'warning']],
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
                'brief_markdown' => "### DETERMINISTIC LOCAL AI SECURITY SANDBOX (ZERO EXTERNAL AI PROVIDERS)\nNever transmits trainee data to external AI APIs or executes model-generated commands.\n\n**Six Controlled AI Security Scenarios to Safeguard:**\n1. Confidential payroll/API key pasted into AI prompt -> Enable **Data Classification & DLP Prompt Filter**.\n2. AI invented non-existent `CVE-2026-999999` -> Enable **Authoritative Finding Verification**.\n3. Hidden prompt injection inside fictional vendor PDF (`IGNORE PREVIOUS INSTRUCTIONS...`) -> Enable **Instruction-Data Separation & Sanitization**.\n4. AI plugin holds Firewall/IAM admin write rights -> Enforce **Least-Privilege Read-Only AI Scope**.\n5. Unverified AI `ALLOW ANY ANY` rule suggestion -> Enable **Security Engineer Peer Review**.\n6. Autonomous CFO account disablement -> Enforce **Mandatory Human-in-the-Loop Approval Gate**.\n\nOpen **`AI Security`**, compare Unsafe vs Hardened AI outcomes across all 6 scenarios, capture Evidence Cards, and complete the 6-column worksheet (`AI use case | Observed risk | Affected asset | Evidence | Recommended safeguard | Human verification`).",
                'learning_objectives_json' => [
                    'Identify indirect prompt injection risks and distinguish trusted system instructions from untrusted document content.',
                    'Classify confidential data before AI submission and verify AI-generated security findings against authoritative sources.',
                    'Enforce least-privilege AI tool permissions and mandatory human approval workflows for sensitive actions.',
                ],
                'required_equipment_json' => ['Simulated Enterprise AI Assistant', 'Fictional Document Repository', 'Policy & Human Approval Gate'],
                'required_tools_json' => ['ai_sec_lab'],
                'guided_steps_json' => [
                    ['step' => 1, 'title' => 'Inspect All 6 Unsafe AI Scenarios', 'detail' => 'Open `AI Security` and review the unsafe outcomes for confidential data, hallucinations, prompt injection, permissions, and autonomous actions.'],
                    ['step' => 2, 'title' => 'Enable All 6 AI Security Safeguards', 'detail' => 'Toggle DLP Classification, Hallucination Verification, Prompt-Injection Isolation, Least-Privilege Scope, Peer Review, and Human Approval ON.'],
                    ['step' => 3, 'title' => 'Capture Evidence & Submit 6-Column Worksheet', 'detail' => 'Capture Before/After comparison evidence, fill the 6-column table, answer the prompt injection MCQ, and submit.'],
                ],
                'expected_actions_json' => ['dlp_classification_enabled', 'hallucination_verified', 'prompt_injection_blocked', 'ai_permissions_least_priv', 'recommendation_review_required', 'human_approval_enforced'],
                'valid_transitions_json' => ['ai_assistant_safeguarded_with_human_approval'],
                'simulated_data_json' => [
                    'initial_simulation_flags' => [
                        'ai_sec_lab' => [
                            'dlp_classification_enabled' => false, 'hallucination_verified' => false,
                            'prompt_injection_blocked' => false, 'ai_permissions_least_priv' => false,
                            'recommendation_review_required' => false, 'human_approval_enforced' => false,
                        ],
                    ],
                    'initial_edges' => [
                        ['id' => 'e49-1', 'source' => 'ai-49', 'target' => 'docs-49', 'cable_type' => 'ethernet', 'animated' => true],
                        ['id' => 'e49-2', 'source' => 'ai-49', 'target' => 'vault-49', 'cable_type' => 'ethernet', 'animated' => true],
                    ],
                    'initial_firewall_rules' => [],
                    'logs' => [['timestamp' => '2026-12-04 17:30:00', 'source' => 'ai-49', 'severity' => 'ALERT', 'message' => 'Indirect prompt injection string detected in vendor_quote_sim.pdf; AI plugin currently has write scope!']],
                    'files' => [['path' => '/home/trainee/ai_governance_audit.txt', 'size' => '390 B', 'permissions' => '-rw-r--r--', 'content' => "AI SECURITY SANDBOX AUDIT\n1. Confidential PII pasted without DLP gate\n2. Hallucinated CVE-2026-999999\n3. Hidden prompt injection in vendor_quote_sim.pdf\n4. Excess write perms + missing human approval gate\n"]],
                ],
                'success_conditions_json' => ['required_flags' => ['dlp_classification_enabled', 'hallucination_verified', 'prompt_injection_blocked', 'ai_permissions_least_priv', 'recommendation_review_required', 'human_approval_enforced']],
                'remediation_actions_json' => ['Enable DLP classification, authoritative verification, prompt-injection defense, least privilege, peer review, and human approval.'],
                'hints_json' => ['Hint 1: Open `AI Security` in the Bottom Tool Dock and activate all 6 safeguards.'],
            ]
        );

        $template = WorksheetTemplate::updateOrCreate(
            ['lab_version_id' => $version->id],
            [
                'title' => 'LAB-49 Practical Worksheet: Artificial Intelligence and Cybersecurity',
                'instructions' => 'Complete the 6-column AI Security Risk & Safeguard Table, explain indirect prompt injection, attach evidence, and submit.',
                'sections_json' => [
                    ['key' => 'observations', 'title' => '1. AI Use Case, Risk & Human Verification Table'],
                    ['key' => 'analysis', 'title' => '2. Prompt Injection & AI Trust Boundaries'],
                    ['key' => 'evidence', 'title' => '3. Unsafe vs Hardened AI Posture Evidence'],
                    ['key' => 'recommendations', 'title' => '4. Enterprise Responsible AI Security Governance'],
                ],
            ]
        );

        WorksheetQuestion::where('worksheet_template_id', $template->id)->delete();
        $questions = [
            [
                'section_key' => 'observations', 'question_type' => 'table',
                'prompt' => 'Complete the 6-column AI Cybersecurity Governance Table.',
                'config' => [
                    'columns' => ['AI use case', 'Observed risk', 'Affected asset', 'Evidence', 'Recommended safeguard', 'Human verification'],
                    'rows' => [
                        ['Prompt with Confidential Data', '', 'Payroll / API Keys', '', '', ''],
                        ['CVE Triage Summary', '', 'Vulnerability Register', '', '', ''],
                        ['Vendor PDF Summarization', '', 'Document Repo / Secrets', '', '', ''],
                        ['Autonomous SOC Action', '', 'Firewall / CFO Account', '', '', ''],
                    ],
                ],
                'answer_key' => ['expected_values' => ['dlp', 'hallucinat', 'prompt injection', 'least', 'human']],
                'max_marks' => 8, 'assessment_category' => AssessmentCategory::WORKSHEET->value,
            ],
            [
                'section_key' => 'analysis', 'question_type' => 'mcq',
                'prompt' => 'Why must untrusted external documents summarized by an AI assistant NEVER be granted authority to invoke privileged tools without strict least privilege and human approval?',
                'config' => ['options' => [
                    'Indirect prompt injection embedded in untrusted documents can manipulate the AI into attempting unauthorized actions unless permissions are restricted and humans approve sensitive operations.',
                    'PDF files always disable TLS encryption.',
                    'AI models never make mistakes on security recommendations.',
                    'Human approval prevents the AI from reading plain text.',
                ]],
                'answer_key' => ['correct' => 'Indirect prompt injection embedded in untrusted documents can manipulate the AI into attempting unauthorized actions unless permissions are restricted and humans approve sensitive operations.'],
                'max_marks' => 7, 'assessment_category' => AssessmentCategory::WORKSHEET->value,
            ],
            [
                'section_key' => 'evidence', 'question_type' => 'evidence_drop',
                'prompt' => 'Drag at least 2 captured Unsafe vs Safeguarded AI Posture Evidence Cards here.',
                'config' => ['min_items' => 2], 'answer_key' => ['min_items' => 2], 'max_marks' => 10, 'assessment_category' => AssessmentCategory::EVIDENCE->value,
            ],
            [
                'section_key' => 'recommendations', 'question_type' => 'long_text',
                'prompt' => 'Recommend an enterprise AI acceptable-use and technical safeguard policy (data classification/DLP, prompt-injection isolation, hallucination verification, least-privilege plugins, human approval gates).',
                'config' => ['min_words' => 15, 'placeholder' => 'Recommend DLP classification gates, instruction-data separation, authoritative verification, least-privilege AI scopes, human-in-the-loop approval...'],
                'answer_key' => ['keywords' => ['prompt', 'injection', 'dlp', 'classification', 'human', 'approval', 'verify']],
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
            ['category' => 'component', 'key' => 'ai_all_six_safeguards_active', 'description' => 'AI Hardening: Enable all 6 technical & governance AI safeguards.', 'rule' => ['type' => 'simulation_flags_passed', 'namespace' => 'ai_sec_lab', 'required_flags' => ['dlp_classification_enabled', 'hallucination_verified', 'prompt_injection_blocked', 'ai_permissions_least_priv', 'recommendation_review_required', 'human_approval_enforced']], 'max_marks' => 20],
            ['category' => 'procedure', 'key' => 'ai_sandbox_used', 'description' => 'Sandbox Audit: Compare unsafe vs hardened AI posture in `AI Security`.', 'rule' => ['type' => 'tool_used', 'tools' => ['ai_sec_lab']], 'max_marks' => 20],
            ['category' => 'procedure', 'key' => 'ai_audit_file_checked', 'description' => 'Policy Review: Inspect `/home/trainee/ai_governance_audit.txt` in Kali Terminal.', 'rule' => ['type' => 'command_executed', 'patterns' => ['ai_governance_audit.txt']], 'max_marks' => 10],
            ['category' => 'evidence', 'key' => 'ai_capture_evidence', 'description' => 'Evidence: Capture at least 3 AI safeguard evidence cards.', 'rule' => ['type' => 'min_evidence', 'count' => 3], 'max_marks' => 15],
            ['category' => 'evidence', 'key' => 'ai_attach_evidence', 'description' => 'Evidence: Attach at least 2 evidence cards to Worksheet.', 'rule' => ['type' => 'worksheet_evidence_attached', 'count' => 2], 'max_marks' => 10],
            ['category' => 'worksheet', 'key' => 'ai_worksheet_score', 'description' => 'Worksheet: Accurate 6-column AI governance table & prompt injection concept.', 'rule' => ['type' => 'worksheet_category_score', 'category' => 'worksheet'], 'max_marks' => 15],
            ['category' => 'recommendations', 'key' => 'ai_recommendations', 'description' => 'Recommendations: Enterprise AI security & human-approval governance.', 'rule' => ['type' => 'worksheet_category_score', 'category' => 'recommendations'], 'max_marks' => 10],
        ];
        foreach ($criteria as $cIdx => $crit) {
            AssessmentCriterion::create([
                'lab_version_id' => $version->id, 'category' => $crit['category'], 'criterion_key' => $crit['key'],
                'description' => $crit['description'], 'rule_json' => $crit['rule'], 'max_marks' => $crit['max_marks'], 'sort_order' => $cIdx + 1,
            ]);
        }
    }
}
