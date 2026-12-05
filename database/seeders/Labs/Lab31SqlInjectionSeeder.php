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
use App\Models\SimulatedDevice;
use App\Models\SimulatedService;
use App\Models\User;
use App\Models\WorksheetQuestion;
use App\Models\WorksheetTemplate;
use Illuminate\Database\Seeder;

class Lab31SqlInjectionSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', 'superadmin@gregicthub.test')->first();
        $course = Course::firstOrCreate(
            ['code' => 'CYB-PRAC-101'],
            [
                'title' => 'Applied Cybersecurity & Defensive Operations Practicum',
                'description' => 'Hands-on cybersecurity practical training.',
                'level' => 'Intermediate',
                'duration_weeks' => 6,
                'is_active' => true,
                'created_by' => $admin?->id,
            ]
        );
        $cohort = Cohort::where('code', 'GCH-2026-ALPHA')->first();
        $components = LabComponent::all()->keyBy('component_key');

        $lab = Laboratory::updateOrCreate(
            ['lab_code' => 'LAB-31'],
            [
                'course_id' => $course->id,
                'lab_type' => 'core_simulator',
                'domain_tag' => 'Secure Coding & SQLi Defense',
                'title' => 'SQL Injection Recognition and Prevention',
                'slug' => 'lab-31-sql-injection-recognition-and-prevention',
                'summary' => 'Review simplified application source code for a virtual login form and employee search backed by a synthetic fictional database; replace unsafe string concatenation with parameterized queries and allow-list validation while verifying legitimate functionality remains intact.',
                'difficulty' => 'Intermediate',
                'estimated_minutes' => 55,
                'max_score' => 100,
                'competency_threshold' => 75,
                'is_published' => true,
                'sort_order' => 31,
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
            ['status' => 'published', 'changelog' => 'Initial production release of LAB-31: SQL Injection Recognition and Prevention.', 'default_time_limit_minutes' => 55, 'published_at' => now(), 'created_by' => $admin?->id]
        );

        $initialNodes = [
            ['node_uid' => 'login-31', 'component_key' => 'login_portal', 'label' => 'Virtual Login Form', 'x' => 60, 'y' => 170, 'is_locked' => true, 'config' => ['ip_address' => '198.51.100.21', 'status' => 'online']],
            ['node_uid' => 'app-31', 'component_key' => 'application_server', 'label' => 'Application Server (Auth & Search)', 'x' => 310, 'y' => 170, 'is_locked' => true, 'config' => ['ip_address' => '198.51.100.25', 'query_mode' => 'unsafe_concat', 'status' => 'alert']],
            ['node_uid' => 'code-31', 'component_key' => 'source_code_inspector', 'label' => 'Source Code Inspector', 'x' => 560, 'y' => 80, 'is_locked' => true, 'config' => ['language' => 'PHP/PDO', 'status' => 'online']],
            ['node_uid' => 'db-31', 'component_key' => 'database_server', 'label' => 'Synthetic Fictional DB', 'x' => 560, 'y' => 250, 'is_locked' => true, 'config' => ['ip_address' => '198.51.100.30', 'table' => 'fictional_users', 'status' => 'warning']],
        ];

        ComponentConfiguration::where('lab_version_id', $version->id)->delete();
        foreach ($initialNodes as $node) {
            $comp = $components->get($node['component_key']);
            if ($comp === null) {
                continue;
            }
            ComponentConfiguration::create([
                'lab_version_id' => $version->id,
                'lab_component_id' => $comp->id,
                'node_uid' => $node['node_uid'],
                'label' => $node['label'],
                'position_x' => $node['x'],
                'position_y' => $node['y'],
                'config_json' => $node['config'],
                'is_locked' => true,
                'is_initial' => true,
            ]);
        }

        $scenario = LabScenario::updateOrCreate(
            ['lab_version_id' => $version->id],
            [
                'brief_markdown' => "### DEFENSIVE CODE REVIEW — SQL INJECTION RECOGNITION & PREVENTION\nYou are auditing the fictional **Greg & Co. Staff Login & Employee Directory** application (`198.51.100.25`) connected to a synthetic database containing only fictional training records.\n\n**Scope & Safety:** This lab uses predetermined synthetic test outcomes and simplified code review — zero real SQL queries or production database contents are accessed.\n\n**Tasks:**\n1. Open the **`SQLi Defense`** tab to inspect the unsafe string-concatenation code and synthetic database records.\n2. Run the predetermined synthetic security tests to observe how untrusted `username` and `employee_id` inputs alter query logic.\n3. Drag all **4 Secure Coding Components** (`prepared_statement`, `bound_parameters`, `parameterized_search`, `allowlist_validation`) into their exact configuration positions.\n4. Re-run the verification suite to prove malicious inputs are safely neutralized while legitimate login (`alice.okonkwo`) and search (`EMP-102`) pass.\n5. Capture Evidence Cards, complete the 5-column worksheet (`Input field | Insecure coding pattern | Identified risk | Secure coding approach | Verification result`), and submit.",
                'learning_objectives_json' => [
                    'Identify untrusted user input entering SQL queries via string concatenation.',
                    'Contrast unsafe string concatenation against parameterized queries (prepared statements) with bound parameters.',
                    'Place secure coding controls and allow-list validation into the correct application query pipeline positions.',
                    'Verify that remediation blocks synthetic injection patterns while preserving legitimate login and search functionality.',
                ],
                'required_equipment_json' => ['Virtual Login Form', 'Application Server', 'Source Code Inspector', 'Synthetic Fictional DB'],
                'required_tools_json' => ['sqli_code_lab', 'event_log_viewer'],
                'guided_steps_json' => [
                    ['step' => 1, 'title' => 'Inspect Unsafe Code & Synthetic DB', 'detail' => 'Open the `SQLi Defense` tab and compare the vulnerable string-concatenation code against safe PDO prepared statements.'],
                    ['step' => 2, 'title' => 'Run Baseline Synthetic Security Tests', 'detail' => 'Click `Run Synthetic Verification Suite` to observe how the login bypass and search union tests fail under concatenation. Capture a Before Evidence Card.'],
                    ['step' => 3, 'title' => 'Drag Secure Coding Components Into Slots', 'detail' => 'Drag `prepared_statement`, `bound_parameters`, `parameterized_search`, and `allowlist_validation` into their matching configuration slots.'],
                    ['step' => 4, 'title' => 'Verify Remediation & Legitimate Functionality', 'detail' => 'Re-run the verification suite to confirm 2/2 security tests blocked and 2/2 legitimate functional tests passing. Capture After Evidence.'],
                    ['step' => 5, 'title' => 'Complete Worksheet & Submit', 'detail' => 'Attach at least 2 Evidence Cards, fill the 5-column worksheet, answer the code review questions, and submit.'],
                ],
                'expected_actions_json' => ['login_query_parameterized', 'login_params_bound', 'search_query_parameterized', 'input_allowlist_enabled', 'tests_verified'],
                'valid_transitions_json' => ['concatenation_replaced_by_parameterized_queries'],
                'simulated_data_json' => [
                    'initial_simulation_flags' => [
                        'sqli_lab' => [
                            'login_query_parameterized' => false,
                            'login_params_bound' => false,
                            'search_query_parameterized' => false,
                            'input_allowlist_enabled' => false,
                            'tests_verified' => false,
                        ],
                    ],
                    'initial_edges' => [
                        ['id' => 'e31-1', 'source' => 'login-31', 'target' => 'app-31', 'cable_type' => 'ethernet', 'animated' => true],
                        ['id' => 'e31-2', 'source' => 'app-31', 'target' => 'code-31', 'cable_type' => 'ethernet', 'animated' => true],
                        ['id' => 'e31-3', 'source' => 'app-31', 'target' => 'db-31', 'cable_type' => 'ethernet', 'animated' => true],
                    ],
                    'initial_firewall_rules' => [],
                    'logs' => [
                        ['timestamp' => '2026-12-04 14:02:11', 'source' => 'app-31', 'severity' => 'ALERT', 'message' => 'Static analysis flagged string concatenation in LoginController::authenticate() using $_POST[username].'],
                        ['timestamp' => '2026-12-04 14:02:35', 'source' => 'app-31', 'severity' => 'WARN', 'message' => 'DirectoryController::search() interpolates $_GET[employee_id] without allow-list regex validation or prepared statements.'],
                    ],
                    'files' => [
                        [
                            'path' => '/home/trainee/sqli_code_review.txt',
                            'size' => '380 B',
                            'permissions' => '-rw-r--r--',
                            'content' => "STATIC CODE REVIEW REPORT (FICTIONAL APP)\nLine 14 (Login): \$sql = \"SELECT id FROM fictional_users WHERE username = '\" . \$_POST['username'] . \"'\";\nLine 39 (Search): \$sql = \"SELECT emp_id, full_name FROM directory WHERE emp_id = '\" . \$_GET['employee_id'] . \"'\";\nRecommendation: Use PDO::prepare() with bound parameters and ^EMP-[0-9]{3}\$ allow-list.\n",
                        ],
                    ],
                ],
                'success_conditions_json' => ['required_flags' => ['login_query_parameterized', 'login_params_bound', 'search_query_parameterized', 'input_allowlist_enabled', 'tests_verified']],
                'remediation_actions_json' => ['Replace string concatenation with PDO::prepare() and bound parameters.', 'Enforce strict ^EMP-[0-9]{3}$ allow-list validation.'],
                'hints_json' => [
                    'Hint 1: Open the `SQLi Defense` tab in the Bottom Tool Dock.',
                    'Hint 2: Drag each of the 4 secure coding cards (`prepared_statement`, `bound_parameters`, `parameterized_search`, `allowlist_validation`) onto its exact slot.',
                    'Hint 3: Click `Run Synthetic Verification Suite` after placing all 4 cards to confirm both security and legitimate login/search tests pass.',
                ],
            ]
        );

        SimulatedDevice::where('lab_scenario_id', $scenario->id)->delete();
        $dev = SimulatedDevice::create([
            'lab_scenario_id' => $scenario->id, 'device_uid' => 'app-31', 'hostname' => 'auth.greg-corp.example',
            'device_type' => 'application_server', 'ip_address' => '198.51.100.25', 'subnet_mask' => '255.255.255.0',
            'gateway' => '198.51.100.1', 'os_banner' => 'Simulated App Server', 'is_online' => true,
        ]);
        SimulatedService::create(['simulated_device_id' => $dev->id, 'port' => 443, 'protocol' => 'tcp', 'service_name' => 'https', 'state' => 'open']);

        $template = WorksheetTemplate::updateOrCreate(
            ['lab_version_id' => $version->id],
            [
                'title' => 'LAB-31 Practical Worksheet: SQL Injection Recognition & Prevention',
                'instructions' => 'Document the vulnerable input fields, insecure coding patterns, risks, parameterized fixes, and verification results.',
                'sections_json' => [
                    ['key' => 'observations', 'title' => '1. SQLi Code Review Matrix'],
                    ['key' => 'analysis', 'title' => '2. Secure Query Construction Review'],
                    ['key' => 'evidence', 'title' => '3. Captured Code & Test Verification Evidence'],
                    ['key' => 'recommendations', 'title' => '4. Defensive Explanation & SDLC Controls'],
                ],
            ]
        );

        WorksheetQuestion::where('worksheet_template_id', $template->id)->delete();
        $questions = [
            [
                'section_key' => 'observations',
                'question_type' => 'table',
                'prompt' => 'Complete the 5-column SQL Injection Defensive Code Review Table.',
                'config' => [
                    'columns' => ['Input field', 'Insecure coding pattern', 'Identified risk', 'Secure coding approach', 'Verification result'],
                    'rows' => [
                        ['username (Login Form)', '', '', '', ''],
                        ['employee_id (Directory Search)', '', '', '', ''],
                    ],
                ],
                'answer_key' => ['expected_values' => ['concat', 'bypass', 'prepared', 'allow', 'blocked']],
                'max_marks' => 8,
                'assessment_category' => AssessmentCategory::WORKSHEET->value,
            ],
            [
                'section_key' => 'analysis',
                'question_type' => 'mcq',
                'prompt' => 'Why do parameterized queries (prepared statements) prevent SQL Injection even when untrusted input contains single quotes or SQL keywords?',
                'config' => [
                    'options' => [
                        'The database engine compiles the SQL structure separately from parameter data so bound values are never interpreted as SQL code.',
                        'Prepared statements automatically encrypt the entire database table with Base64.',
                        'Prepared statements disable SELECT queries for non-admin users.',
                        'String concatenation is safe as long as the form uses HTTP POST.',
                    ],
                ],
                'answer_key' => ['correct' => 'The database engine compiles the SQL structure separately from parameter data so bound values are never interpreted as SQL code.'],
                'max_marks' => 7,
                'assessment_category' => AssessmentCategory::WORKSHEET->value,
            ],
            [
                'section_key' => 'evidence',
                'question_type' => 'evidence_drop',
                'prompt' => 'Drag at least 2 captured Evidence Cards here (Baseline Vulnerable Test + Hardened Parameterized Verification).',
                'config' => ['min_items' => 2],
                'answer_key' => ['min_items' => 2],
                'max_marks' => 10,
                'assessment_category' => AssessmentCategory::EVIDENCE->value,
            ],
            [
                'section_key' => 'recommendations',
                'question_type' => 'long_text',
                'prompt' => 'Explain defense-in-depth measures against SQL Injection (prepared statements, allow-list validation, least-privilege DB accounts, and static code analysis in CI/CD).',
                'config' => ['min_words' => 15, 'placeholder' => 'Explain parameterized queries, least-privilege DB accounts, allow-list validation, SAST code review...'],
                'answer_key' => ['keywords' => ['parameterized', 'prepared', 'least', 'validation', 'concatenation', 'review', 'database']],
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
                'category' => 'component', 'key' => 'sqli_secure_coding_remediation',
                'description' => 'Secure Configuration: Place all 4 parameterized query & allow-list validation components and verify tests pass.',
                'rule' => ['type' => 'simulation_flags_passed', 'namespace' => 'sqli_lab', 'required_flags' => ['login_query_parameterized', 'login_params_bound', 'search_query_parameterized', 'input_allowlist_enabled', 'tests_verified']],
                'max_marks' => 20,
            ],
            [
                'category' => 'procedure', 'key' => 'sqli_tool_inspection_and_testing',
                'description' => 'Defensive Code Review Procedure: Use the SQLi Defense Inspector & Verification Suite.',
                'rule' => ['type' => 'tool_used', 'tools' => ['sqli_code_lab']],
                'max_marks' => 20,
            ],
            [
                'category' => 'procedure', 'key' => 'sqli_static_review_file_check',
                'description' => 'Static Report Review: Inspect `/home/trainee/sqli_code_review.txt` in Kali Terminal.',
                'rule' => ['type' => 'command_executed', 'patterns' => ['sqli_code_review.txt']],
                'max_marks' => 10,
            ],
            [
                'category' => 'evidence', 'key' => 'sqli_capture_evidence',
                'description' => 'Evidence: Capture at least 3 before/after code review and synthetic test evidence cards.',
                'rule' => ['type' => 'min_evidence', 'count' => 3],
                'max_marks' => 15,
            ],
            [
                'category' => 'evidence', 'key' => 'sqli_attach_evidence',
                'description' => 'Evidence: Attach at least 2 evidence cards to the Worksheet.',
                'rule' => ['type' => 'worksheet_evidence_attached', 'count' => 2],
                'max_marks' => 10,
            ],
            [
                'category' => 'worksheet', 'key' => 'sqli_worksheet_matrix',
                'description' => 'Worksheet: Accurate 5-column SQLi Review Table and prepared-statement concept explanation.',
                'rule' => ['type' => 'worksheet_category_score', 'category' => 'worksheet'],
                'max_marks' => 15,
            ],
            [
                'category' => 'recommendations', 'key' => 'sqli_recommendations',
                'description' => 'Explanation & Defense-in-Depth Recommendations.',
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
