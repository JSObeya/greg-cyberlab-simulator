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

class Lab32XssDefenseSeeder extends Seeder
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
            ['lab_code' => 'LAB-32'],
            [
                'course_id' => $course->id,
                'lab_type' => 'core_simulator',
                'domain_tag' => 'Web Defense & XSS Prevention',
                'title' => 'Cross-Site Scripting Recognition and Prevention',
                'slug' => 'lab-32-cross-site-scripting-recognition-and-prevention',
                'summary' => 'Audit a virtual browser, comment form, HTML inspector, and CSP editor using strictly inert text demonstrations; apply contextual HTML/attribute encoding, safe DOM APIs (textContent), allow-list HTML sanitization, and Content Security Policy.',
                'difficulty' => 'Intermediate',
                'estimated_minutes' => 55,
                'max_score' => 100,
                'competency_threshold' => 75,
                'is_published' => true,
                'sort_order' => 32,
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
            ['status' => 'published', 'changelog' => 'Initial production release of LAB-32: Cross-Site Scripting Recognition and Prevention.', 'default_time_limit_minutes' => 55, 'published_at' => now(), 'created_by' => $admin?->id]
        );

        $initialNodes = [
            ['node_uid' => 'browser-32', 'component_key' => 'virtual_browser', 'label' => 'Virtual Browser & HTML Inspector', 'x' => 70, 'y' => 170, 'config' => ['ip_address' => '192.0.2.25', 'csp_enforced' => false, 'status' => 'warning']],
            ['node_uid' => 'gw-32', 'component_key' => 'security_gateway', 'label' => 'CSP Security Policy Editor', 'x' => 330, 'y' => 170, 'config' => ['ip_address' => '198.51.100.10', 'csp' => 'none', 'status' => 'warning']],
            ['node_uid' => 'comment-32', 'component_key' => 'comment_webapp', 'label' => 'Comment Form Web App', 'x' => 590, 'y' => 170, 'config' => ['ip_address' => '198.51.100.22', 'encoding' => 'disabled', 'status' => 'alert']],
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
                'brief_markdown' => "### DEFENSIVE XSS REVIEW — CONTEXTUAL ENCODING, SAFE DOM APIs & CSP\nInspect how untrusted comment, tooltip, draft preview, and rich-bio inputs are handled across four output contexts in a strictly **inert text** virtual browser (ZERO scripts are ever executed).\n\n**Tasks:**\n1. Open the **`XSS & CSP`** tab to inspect the Before HTML output across all 4 rendering contexts.\n2. Drag the matching secure coding control onto each output context (`html_entity_encoding`, `attribute_encoding`, `safe_dom_textcontent`, `allowlist_sanitizer`).\n3. Enable the supplementary **Content-Security-Policy** header (`default-src 'self'; script-src 'self'; object-src 'none'`).\n4. Compare the Before vs After inert HTML output, capture Evidence Cards, and complete the 5-column worksheet (`Input source | Output context | Identified weakness | Selected control | Verification`).",
                'learning_objectives_json' => [
                    'Identify unsafe rendering patterns across HTML body, HTML attribute, client DOM sink, and rich-text contexts.',
                    'Select the appropriate contextual output encoding, safe DOM API (`textContent`), or allow-list HTML sanitizer.',
                    'Configure Content Security Policy (CSP) as a defense-in-depth supplementary control.',
                ],
                'required_equipment_json' => ['Virtual Browser & HTML Inspector', 'CSP Security Policy Editor', 'Comment Form Web App'],
                'required_tools_json' => ['xss_defense_lab'],
                'guided_steps_json' => [
                    ['step' => 1, 'title' => 'Inspect Inert Rendering Contexts', 'detail' => 'Open the `XSS & CSP` tab to review all 4 output contexts and capture a Before Evidence Card.'],
                    ['step' => 2, 'title' => 'Drag Defensive Controls to Contexts', 'detail' => 'Drag each secure coding card (`html_entity_encoding`, `attribute_encoding`, `safe_dom_textcontent`, `allowlist_sanitizer`) onto its corresponding output context.'],
                    ['step' => 3, 'title' => 'Enable Supplementary CSP Policy', 'detail' => 'Activate strict Content-Security-Policy in the CSP Policy Editor and verify 100% mitigation.'],
                    ['step' => 4, 'title' => 'Complete 5-Column Worksheet & Submit', 'detail' => 'Attach 2+ Evidence Cards, complete the 5-column table, MCQ, and defense-in-depth recommendations, then submit.'],
                ],
                'expected_actions_json' => ['html_body_encoded', 'html_attr_encoded', 'safe_dom_api_used', 'rich_html_sanitized', 'csp_enforced'],
                'valid_transitions_json' => ['all_xss_contexts_encoded_and_csp_active'],
                'simulated_data_json' => [
                    'initial_simulation_flags' => [
                        'xss_lab' => [
                            'html_body_encoded' => false,
                            'html_attr_encoded' => false,
                            'safe_dom_api_used' => false,
                            'rich_html_sanitized' => false,
                            'csp_enforced' => false,
                        ],
                    ],
                    'initial_edges' => [
                        ['id' => 'e32-1', 'source' => 'browser-32', 'target' => 'gw-32', 'cable_type' => 'ethernet', 'animated' => true],
                        ['id' => 'e32-2', 'source' => 'gw-32', 'target' => 'comment-32', 'cable_type' => 'ethernet', 'animated' => true],
                    ],
                    'initial_firewall_rules' => [],
                    'logs' => [
                        ['timestamp' => '2026-12-04 14:20:02', 'source' => 'comment-32', 'severity' => 'ALERT', 'message' => 'Unencoded comment text rendered directly into <div> HTML body without entity escaping.'],
                        ['timestamp' => '2026-12-04 14:20:19', 'source' => 'browser-32', 'severity' => 'WARN', 'message' => 'Response lacks Content-Security-Policy header; preview script writes untrusted draft to innerHTML.'],
                    ],
                    'files' => [
                        [
                            'path' => '/home/trainee/xss_template_audit.txt',
                            'size' => '340 B',
                            'permissions' => '-rw-r--r--',
                            'content' => "INERT HTML OUTPUT AUDIT\n1. Comment Body -> Raw HTML echo (needs HTML entity encoding)\n2. Profile Tooltip -> Unescaped attribute quote (needs attribute encoding)\n3. Preview Pane -> innerHTML sink (needs textContent)\n4. Rich Bio -> Unsanitized HTML (needs allow-list sanitizer + CSP)\n",
                        ],
                    ],
                ],
                'success_conditions_json' => ['required_flags' => ['html_body_encoded', 'html_attr_encoded', 'safe_dom_api_used', 'rich_html_sanitized', 'csp_enforced']],
                'remediation_actions_json' => ['Apply contextual output encoding, textContent, allow-list sanitization, and strict CSP.'],
                'hints_json' => [
                    'Hint 1: Open the `XSS & CSP` tab in the Bottom Tool Dock.',
                    'Hint 2: Match HTML body -> html_entity_encoding, Attribute -> attribute_encoding, DOM sink -> safe_dom_textcontent, Rich bio -> allowlist_sanitizer.',
                    'Hint 3: Toggle Content-Security-Policy ON to complete defense-in-depth.',
                ],
            ]
        );

        $template = WorksheetTemplate::updateOrCreate(
            ['lab_version_id' => $version->id],
            [
                'title' => 'LAB-32 Practical Worksheet: Cross-Site Scripting Recognition & Prevention',
                'instructions' => 'Complete the 5-column XSS Output Context Table, select the right encoding/sanitization concepts, attach evidence, and submit.',
                'sections_json' => [
                    ['key' => 'observations', 'title' => '1. XSS Context & Control Matrix'],
                    ['key' => 'analysis', 'title' => '2. Contextual Defense & CSP Concepts'],
                    ['key' => 'evidence', 'title' => '3. Before/After Rendering Evidence'],
                    ['key' => 'recommendations', 'title' => '4. Secure Front-End Engineering Recommendations'],
                ],
            ]
        );

        WorksheetQuestion::where('worksheet_template_id', $template->id)->delete();
        $questions = [
            [
                'section_key' => 'observations',
                'question_type' => 'table',
                'prompt' => 'Complete the 5-column XSS Recognition & Prevention Table for all four input sources.',
                'config' => [
                    'columns' => ['Input source', 'Output context', 'Identified weakness', 'Selected control', 'Verification'],
                    'rows' => [
                        ['Comment Form', 'HTML Body', '', '', ''],
                        ['Profile Tooltip', 'HTML Attribute', '', '', ''],
                        ['Live Draft Preview', 'Client DOM Sink', '', '', ''],
                        ['Instructor Rich Bio', 'Rich HTML', '', '', ''],
                    ],
                ],
                'answer_key' => ['expected_values' => ['entity', 'attribute', 'textcontent', 'sanitizer', 'csp']],
                'max_marks' => 8,
                'assessment_category' => AssessmentCategory::WORKSHEET->value,
            ],
            [
                'section_key' => 'analysis',
                'question_type' => 'mcq',
                'prompt' => 'How should Content Security Policy (CSP) be positioned in a web application XSS defense strategy?',
                'config' => [
                    'options' => [
                        'As a supplementary defense-in-depth layer alongside proper contextual output encoding and safe DOM APIs.',
                        'As a complete replacement that allows developers to output raw unescaped user HTML safely.',
                        'Only for database SQL queries rather than browser rendering.',
                        'Only on HTTP (non-TLS) development servers.',
                    ],
                ],
                'answer_key' => ['correct' => 'As a supplementary defense-in-depth layer alongside proper contextual output encoding and safe DOM APIs.'],
                'max_marks' => 7,
                'assessment_category' => AssessmentCategory::WORKSHEET->value,
            ],
            [
                'section_key' => 'evidence',
                'question_type' => 'evidence_drop',
                'prompt' => 'Drag at least 2 captured Before/After XSS Rendering & CSP Evidence Cards here.',
                'config' => ['min_items' => 2],
                'answer_key' => ['min_items' => 2],
                'max_marks' => 10,
                'assessment_category' => AssessmentCategory::EVIDENCE->value,
            ],
            [
                'section_key' => 'recommendations',
                'question_type' => 'long_text',
                'prompt' => 'Summarize secure templating, safe DOM manipulation, HTML allow-list sanitization, and CSP practices to prevent XSS across modern web apps.',
                'config' => ['min_words' => 15, 'placeholder' => 'Explain auto-escaping templates, textContent, DOMPurify/allow-list sanitization, strict CSP...'],
                'answer_key' => ['keywords' => ['encoding', 'textcontent', 'sanitizer', 'csp', 'context', 'template', 'xss']],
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
                'category' => 'component', 'key' => 'xss_all_controls_and_csp',
                'description' => 'Remediation: Apply all 4 contextual XSS controls and enable strict Content Security Policy.',
                'rule' => ['type' => 'simulation_flags_passed', 'namespace' => 'xss_lab', 'required_flags' => ['html_body_encoded', 'html_attr_encoded', 'safe_dom_api_used', 'rich_html_sanitized', 'csp_enforced']],
                'max_marks' => 20,
            ],
            [
                'category' => 'procedure', 'key' => 'xss_workbench_used',
                'description' => 'Investigation & Configuration: Use the XSS & CSP Inspector Workbench.',
                'rule' => ['type' => 'tool_used', 'tools' => ['xss_defense_lab']],
                'max_marks' => 20,
            ],
            [
                'category' => 'procedure', 'key' => 'xss_template_audit_reviewed',
                'description' => 'Template Audit: Inspect `/home/trainee/xss_template_audit.txt` in Kali Terminal.',
                'rule' => ['type' => 'command_executed', 'patterns' => ['xss_template_audit.txt']],
                'max_marks' => 10,
            ],
            [
                'category' => 'evidence', 'key' => 'xss_capture_evidence',
                'description' => 'Evidence: Capture at least 3 before/after rendering and CSP evidence cards.',
                'rule' => ['type' => 'min_evidence', 'count' => 3],
                'max_marks' => 15,
            ],
            [
                'category' => 'evidence', 'key' => 'xss_attach_evidence',
                'description' => 'Evidence: Attach at least 2 evidence cards to the Worksheet.',
                'rule' => ['type' => 'worksheet_evidence_attached', 'count' => 2],
                'max_marks' => 10,
            ],
            [
                'category' => 'worksheet', 'key' => 'xss_worksheet_matrix',
                'description' => 'Worksheet: Accurate 5-column XSS Matrix and CSP concept question.',
                'rule' => ['type' => 'worksheet_category_score', 'category' => 'worksheet'],
                'max_marks' => 15,
            ],
            [
                'category' => 'recommendations', 'key' => 'xss_recommendations',
                'description' => 'Recommendations: Actionable contextual encoding and CSP guidance.',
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
