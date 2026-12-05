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

class Lab34ApiSecuritySeeder extends Seeder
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
            ['lab_code' => 'LAB-34'],
            [
                'course_id' => $course->id,
                'lab_type' => 'core_simulator',
                'domain_tag' => 'API Security & Authorization',
                'title' => 'API Security and Access Control',
                'slug' => 'lab-34-api-security-and-access-control',
                'summary' => 'Inspect fictional internal REST endpoints inside a Postman-style Virtual API Inspector using administrator, instructor, and trainee tokens; remediate missing authentication, BOLA, excessive data exposure, inadequate input validation, and missing rate limits.',
                'difficulty' => 'Intermediate',
                'estimated_minutes' => 60,
                'max_score' => 100,
                'competency_threshold' => 75,
                'is_published' => true,
                'sort_order' => 34,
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
            ['status' => 'published', 'changelog' => 'Initial production release of LAB-34: API Security and Access Control.', 'default_time_limit_minutes' => 60, 'published_at' => now(), 'created_by' => $admin?->id]
        );

        $initialNodes = [
            ['node_uid' => 'postman-34', 'component_key' => 'api_inspector', 'label' => 'Virtual API Inspector', 'x' => 50, 'y' => 170, 'config' => ['mode' => 'Internal Dataset Only', 'status' => 'online']],
            ['node_uid' => 'apigw-34', 'component_key' => 'api_gateway', 'label' => 'API Gateway & Policy Engine', 'x' => 300, 'y' => 170, 'config' => ['ip_address' => '198.51.100.40', 'rate_limit' => 'disabled', 'status' => 'alert']],
            ['node_uid' => 'app-34', 'component_key' => 'application_server', 'label' => 'Training Platform API Service', 'x' => 560, 'y' => 170, 'config' => ['ip_address' => '198.51.100.25', 'status' => 'warning']],
            ['node_uid' => 'db-34', 'component_key' => 'database_server', 'label' => 'Simulated API Dataset', 'x' => 810, 'y' => 170, 'config' => ['ip_address' => '198.51.100.30', 'status' => 'online']],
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
                'brief_markdown' => "### INTERNAL REST API SECURITY AUDIT (POSTMAN-STYLE SANDBOX)\nAudit five internal simulated endpoints using demonstration tokens for **Administrator**, **Instructor**, **Trainee**, and **Anonymous** callers. (Uses an internal simulated API dataset only — NEVER transmits requests to external APIs.)\n\n**Five OWASP API Security Weaknesses:**\n1. `GET /api/v1/admin/audit-logs` — Missing authentication & admin role check.\n2. `GET /api/v1/trainees/204/grades` — Broken Object-Level Authorization (BOLA): Trainee #101 reads Trainee #204's grades.\n3. `GET /api/v1/users/profile` — Excessive Data Exposure: leaks `password_hash` and `mfa_recovery_secret`.\n4. `POST /api/v1/courses/enroll` — Inadequate Input Validation / Mass Assignment (`role: administrator`).\n5. `POST /api/v1/auth/token` — Missing Rate Limit (120 req/min burst accepted).\n\n**Tasks:**\n1. Open the **`API Security`** tab and test all 5 endpoints across roles.\n2. Connect the 5 visual security policies onto their matching API endpoints.\n3. Replay requests to verify `401/403`, DTO filtering, `422`, and `429` responses, capture Evidence Cards, and complete the 7-column worksheet (`Endpoint | Method | Required role | Expected response | Observed response | Security weakness | Correction`).",
                'learning_objectives_json' => [
                    'Compare expected API permissions against observed synthetic HTTP status codes and JSON payloads across roles.',
                    'Recognize OWASP API Top 10 flaws: Missing Auth, BOLA, Excessive Data Exposure, Mass Assignment, and Missing Rate Limits.',
                    'Connect role-based policies and DTO validation controls to affected API endpoints and verify remediation.',
                ],
                'required_equipment_json' => ['Virtual API Inspector', 'API Gateway & Policy Engine', 'Training Platform API Service', 'Simulated API Dataset'],
                'required_tools_json' => ['api_security_lab'],
                'guided_steps_json' => [
                    ['step' => 1, 'title' => 'Replay Requests Across Roles', 'detail' => 'Open `API Security` -> test all 5 endpoints as Anonymous and Trainee to observe baseline vulnerabilities. Capture Before Evidence.'],
                    ['step' => 2, 'title' => 'Connect Security Policies to Endpoints', 'detail' => 'Drag/connect each of the 5 API security policy cards onto its matching endpoint.'],
                    ['step' => 3, 'title' => 'Verify Corrected Responses & Submit', 'detail' => 'Replay endpoints to confirm 401/403/422/429 & clean DTO responses, capture After Evidence, complete the 7-column worksheet, and submit.'],
                ],
                'expected_actions_json' => ['auth_required_admin', 'bola_ownership_enforced', 'dto_projection_enabled', 'schema_validation_enabled', 'rate_limit_enforced'],
                'valid_transitions_json' => ['api_endpoints_hardened'],
                'simulated_data_json' => [
                    'initial_simulation_flags' => [
                        'api_sec_lab' => [
                            'auth_required_admin' => false,
                            'bola_ownership_enforced' => false,
                            'dto_projection_enabled' => false,
                            'schema_validation_enabled' => false,
                            'rate_limit_enforced' => false,
                        ],
                    ],
                    'initial_edges' => [
                        ['id' => 'e34-1', 'source' => 'postman-34', 'target' => 'apigw-34', 'cable_type' => 'ethernet', 'animated' => true],
                        ['id' => 'e34-2', 'source' => 'apigw-34', 'target' => 'app-34', 'cable_type' => 'ethernet', 'animated' => true],
                        ['id' => 'e34-3', 'source' => 'app-34', 'target' => 'db-34', 'cable_type' => 'ethernet', 'animated' => true],
                    ],
                    'initial_firewall_rules' => [],
                    'logs' => [
                        ['timestamp' => '2026-12-04 14:45:10', 'source' => 'apigw-34', 'severity' => 'ALERT', 'message' => 'Anonymous GET /api/v1/admin/audit-logs returned HTTP 200 OK.'],
                        ['timestamp' => '2026-12-04 14:45:32', 'source' => 'app-34', 'severity' => 'ALERT', 'message' => 'Trainee #101 accessed /api/v1/trainees/204/grades (BOLA) and received password_hash on /users/profile.'],
                    ],
                    'files' => [
                        [
                            'path' => '/home/trainee/api_spec_audit.txt',
                            'size' => '410 B',
                            'permissions' => '-rw-r--r--',
                            'content' => "INTERNAL API SECURITY SPECIFICATION\n1. GET /api/v1/admin/audit-logs -> Administrator only\n2. GET /api/v1/trainees/{id}/grades -> Admin, Instructor, or Owner only (BOLA)\n3. GET /api/v1/users/profile -> DTO allow-list only (no password_hash/mfa_secret)\n4. POST /api/v1/courses/enroll -> Strict schema (reject role field -> 422)\n5. POST /api/v1/auth/token -> Rate limit 10 req/min -> 429\n",
                        ],
                    ],
                ],
                'success_conditions_json' => ['required_flags' => ['auth_required_admin', 'bola_ownership_enforced', 'dto_projection_enabled', 'schema_validation_enabled', 'rate_limit_enforced']],
                'remediation_actions_json' => ['Enforce auth, BOLA ownership checks, DTO projection, input schema validation, and API rate limiting.'],
                'hints_json' => [
                    'Hint 1: Open `API Security` in the Bottom Tool Dock.',
                    'Hint 2: Test each endpoint as Anonymous/Trainee first, then drag/connect each of the 5 policy cards onto its matching endpoint.',
                ],
            ]
        );

        $template = WorksheetTemplate::updateOrCreate(
            ['lab_version_id' => $version->id],
            [
                'title' => 'LAB-34 Practical Worksheet: API Security and Access Control',
                'instructions' => 'Complete the 7-column API Security Audit Matrix comparing expected vs observed responses, weaknesses, and corrections.',
                'sections_json' => [
                    ['key' => 'observations', 'title' => '1. API Access Control & Security Audit Matrix'],
                    ['key' => 'analysis', 'title' => '2. OWASP API Security Concepts'],
                    ['key' => 'evidence', 'title' => '3. Captured API Inspector Evidence'],
                    ['key' => 'recommendations', 'title' => '4. API Governance & Hardening Recommendations'],
                ],
            ]
        );

        WorksheetQuestion::where('worksheet_template_id', $template->id)->delete();
        $questions = [
            [
                'section_key' => 'observations',
                'question_type' => 'table',
                'prompt' => 'Complete the 7-column API Security Audit Table for all five fictional endpoints.',
                'config' => [
                    'columns' => ['Endpoint', 'Method', 'Required role', 'Expected response', 'Observed response', 'Security weakness', 'Correction'],
                    'rows' => [
                        ['/api/v1/admin/audit-logs', 'GET', '', '', '', '', ''],
                        ['/api/v1/trainees/204/grades', 'GET', '', '', '', '', ''],
                        ['/api/v1/users/profile', 'GET', '', '', '', '', ''],
                        ['/api/v1/courses/enroll', 'POST', '', '', '', '', ''],
                        ['/api/v1/auth/token', 'POST', '', '', '', '', ''],
                    ],
                ],
                'answer_key' => ['expected_values' => ['401', 'bola', 'dto', '422', '429']],
                'max_marks' => 8,
                'assessment_category' => AssessmentCategory::WORKSHEET->value,
            ],
            [
                'section_key' => 'analysis',
                'question_type' => 'mcq',
                'prompt' => 'Trainee #101 modifies `/api/v1/trainees/101/grades` to `/api/v1/trainees/204/grades` and receives Trainee #204\'s grades. Which OWASP API vulnerability is this?',
                'config' => [
                    'options' => [
                        'Broken Object-Level Authorization (BOLA / IDOR)',
                        'Unrestricted File Upload',
                        'DNS Cache Poisoning',
                        'Certificate Revocation Failure',
                    ],
                ],
                'answer_key' => ['correct' => 'Broken Object-Level Authorization (BOLA / IDOR)'],
                'max_marks' => 7,
                'assessment_category' => AssessmentCategory::WORKSHEET->value,
            ],
            [
                'section_key' => 'evidence',
                'question_type' => 'evidence_drop',
                'prompt' => 'Drag at least 2 captured API Inspector Evidence Cards (Before Vulnerability + After Hardened Policy).',
                'config' => ['min_items' => 2],
                'answer_key' => ['min_items' => 2],
                'max_marks' => 10,
                'assessment_category' => AssessmentCategory::EVIDENCE->value,
            ],
            [
                'section_key' => 'recommendations',
                'question_type' => 'long_text',
                'prompt' => 'Recommend API gateway and backend authorization controls (JWT verification, object-level ownership checks, response DTO allow-lists, strict request schema validation, rate limiting).',
                'config' => ['min_words' => 15, 'placeholder' => 'Recommend bearer token validation, BOLA ownership policies, response DTOs, schema validation, rate limiting...'],
                'answer_key' => ['keywords' => ['bola', 'token', 'dto', 'validation', 'rate', 'authorization', 'api']],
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
                'category' => 'component', 'key' => 'api_all_five_policies_enforced',
                'description' => 'API Hardening: Connect all 5 access control, DTO, validation, and rate-limit policies to their matching endpoints.',
                'rule' => ['type' => 'simulation_flags_passed', 'namespace' => 'api_sec_lab', 'required_flags' => ['auth_required_admin', 'bola_ownership_enforced', 'dto_projection_enabled', 'schema_validation_enabled', 'rate_limit_enforced']],
                'max_marks' => 20,
            ],
            [
                'category' => 'procedure', 'key' => 'api_inspector_used',
                'description' => 'API Inspection: Test endpoints and enforce policies using the Virtual API Inspector.',
                'rule' => ['type' => 'tool_used', 'tools' => ['api_security_lab']],
                'max_marks' => 20,
            ],
            [
                'category' => 'procedure', 'key' => 'api_spec_reviewed',
                'description' => 'Spec Audit: Review `/home/trainee/api_spec_audit.txt` in Kali Terminal.',
                'rule' => ['type' => 'command_executed', 'patterns' => ['api_spec_audit.txt']],
                'max_marks' => 10,
            ],
            [
                'category' => 'evidence', 'key' => 'api_capture_evidence',
                'description' => 'Evidence: Capture at least 3 API request/response evidence cards.',
                'rule' => ['type' => 'min_evidence', 'count' => 3],
                'max_marks' => 15,
            ],
            [
                'category' => 'evidence', 'key' => 'api_attach_evidence',
                'description' => 'Evidence: Attach at least 2 evidence cards to the Worksheet.',
                'rule' => ['type' => 'worksheet_evidence_attached', 'count' => 2],
                'max_marks' => 10,
            ],
            [
                'category' => 'worksheet', 'key' => 'api_worksheet_matrix',
                'description' => 'Worksheet: Accurate 7-column API Matrix and BOLA identification.',
                'rule' => ['type' => 'worksheet_category_score', 'category' => 'worksheet'],
                'max_marks' => 15,
            ],
            [
                'category' => 'recommendations', 'key' => 'api_recommendations',
                'description' => 'Recommendations: Enterprise API security governance guidance.',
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
