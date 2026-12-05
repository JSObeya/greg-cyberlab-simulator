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

class Lab33SessionCookieSeeder extends Seeder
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
            ['lab_code' => 'LAB-33'],
            [
                'course_id' => $course->id,
                'lab_type' => 'core_simulator',
                'domain_tag' => 'Session & Cookie Security',
                'title' => 'Secure Session and Cookie Management',
                'slug' => 'lab-33-secure-session-and-cookie-management',
                'summary' => 'Audit fictional cookies and session identifiers inside a simulated Browser DevTools, Login App, Session Manager, and HTTP Response Inspector; drag Secure, HttpOnly, and SameSite attributes onto cookies, enforce session rotation, idle expiry, server logout invalidation, and secure storage.',
                'difficulty' => 'Intermediate',
                'estimated_minutes' => 55,
                'max_score' => 100,
                'competency_threshold' => 75,
                'is_published' => true,
                'sort_order' => 33,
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
            ['status' => 'published', 'changelog' => 'Initial production release of LAB-33: Secure Session and Cookie Management.', 'default_time_limit_minutes' => 55, 'published_at' => now(), 'created_by' => $admin?->id]
        );

        $initialNodes = [
            ['node_uid' => 'devtools-33', 'component_key' => 'browser_devtools', 'label' => 'Simulated Browser DevTools', 'x' => 50, 'y' => 170, 'config' => ['scope' => 'Fictional Cookie & Storage', 'status' => 'warning']],
            ['node_uid' => 'login-33', 'component_key' => 'login_portal', 'label' => 'Virtual Login Application', 'x' => 290, 'y' => 170, 'config' => ['ip_address' => '198.51.100.21', 'status' => 'online']],
            ['node_uid' => 'sess-33', 'component_key' => 'session_manager', 'label' => 'Session Manager', 'x' => 530, 'y' => 170, 'config' => ['ip_address' => '198.51.100.26', 'idle_timeout_minutes' => 1440, 'rotation' => false, 'status' => 'alert']],
            ['node_uid' => 'web-33', 'component_key' => 'web_server', 'label' => 'HTTP Response Inspector', 'x' => 770, 'y' => 170, 'config' => ['ip_address' => '198.51.100.20', 'status' => 'warning']],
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
                'brief_markdown' => "### SESSION & COOKIE SECURITY HARDENING (FICTIONAL DEVTOOLS SANDBOX)\nInspect the fictional session cookie `GREG_SESSID=sim_tok_9821a7` issued by the simulated Login Application and Session Manager. (Never accesses actual browser authentication cookies or real session tokens.)\n\n**Identified Weaknesses to Remediate:**\n1. Missing `Secure`, `HttpOnly`, and `SameSite=Lax/Strict` flags on `Set-Cookie`.\n2. Excessive 1440-minute (24-hour) idle session expiration (must be `<= 30` minutes).\n3. Session identifier is NOT rotated upon authentication (Session Fixation risk).\n4. Logout clears browser cookie only without invalidating the server-side session record.\n5. Session token is duplicated into `localStorage` instead of HttpOnly cookie only.\n\n**Tasks:**\n1. Open the **`Session & Cookie`** tab.\n2. Drag the `Secure`, `HttpOnly`, and `SameSite` attribute cards onto the simulated `GREG_SESSID` cookie.\n3. Configure idle timeout `<= 30` minutes, enable Session ID Rotation, enable Server-Side Logout Invalidation, and switch storage to `HttpOnly Cookie Only`.\n4. Run all synthetic login, logout, timeout, and expired-session tests, capture Evidence Cards, and complete the 5-column worksheet (`Session property | Initial configuration | Identified risk | Corrected setting | Test result`).",
                'learning_objectives_json' => [
                    'Inspect and harden fictional session cookies with Secure, HttpOnly, and SameSite attributes.',
                    'Configure session idle expiration, login session ID rotation, and server-side logout invalidation.',
                    'Identify why storing session tokens in localStorage exposes them to client-side script access.',
                ],
                'required_equipment_json' => ['Simulated Browser DevTools', 'Virtual Login Application', 'Session Manager', 'HTTP Response Inspector'],
                'required_tools_json' => ['session_cookie_lab'],
                'guided_steps_json' => [
                    ['step' => 1, 'title' => 'Inspect Baseline Set-Cookie & DevTools', 'detail' => 'Open `Session & Cookie` to observe missing cookie flags, 1440m timeout, and localStorage exposure. Capture Before Evidence.'],
                    ['step' => 2, 'title' => 'Drag Security Attribute Cards onto Cookie', 'detail' => 'Drag `Secure`, `HttpOnly`, and `SameSite=Strict/Lax` cards onto the simulated `GREG_SESSID` cookie drop zone.'],
                    ['step' => 3, 'title' => 'Harden Session Lifecycle & Storage', 'detail' => 'Set idle timeout <= 30 min, enable Session ID Rotation on Login, enable Server Logout Invalidation, and move token out of localStorage.'],
                    ['step' => 4, 'title' => 'Verify Synthetic Lifecycle Tests & Submit', 'detail' => 'Confirm 5/5 tests green, capture After Evidence, fill the 5-column worksheet, and submit.'],
                ],
                'expected_actions_json' => ['cookie_secure', 'cookie_httponly', 'cookie_samesite_strict', 'idle_timeout_valid', 'session_id_rotated', 'logout_invalidated', 'secure_storage_only'],
                'valid_transitions_json' => ['session_hardened_and_tests_passed'],
                'simulated_data_json' => [
                    'initial_simulation_flags' => [
                        'session_lab' => [
                            'cookie_secure' => false,
                            'cookie_httponly' => false,
                            'cookie_samesite_strict' => false,
                            'idle_timeout_valid' => false,
                            'session_id_rotated' => false,
                            'logout_invalidated' => false,
                            'secure_storage_only' => false,
                            'idle_timeout_minutes' => 1440,
                            'samesite_value' => 'None',
                            'storage_location' => 'localStorage',
                        ],
                    ],
                    'initial_edges' => [
                        ['id' => 'e33-1', 'source' => 'devtools-33', 'target' => 'login-33', 'cable_type' => 'ethernet', 'animated' => true],
                        ['id' => 'e33-2', 'source' => 'login-33', 'target' => 'sess-33', 'cable_type' => 'ethernet', 'animated' => true],
                        ['id' => 'e33-3', 'source' => 'sess-33', 'target' => 'web-33', 'cable_type' => 'ethernet', 'animated' => true],
                    ],
                    'initial_firewall_rules' => [],
                    'logs' => [
                        ['timestamp' => '2026-12-04 14:35:08', 'source' => 'sess-33', 'severity' => 'ALERT', 'message' => 'Simulated logout replay test succeeded with stale token sim_tok_9821a7 (server store not revoked).'],
                        ['timestamp' => '2026-12-04 14:35:40', 'source' => 'devtools-33', 'severity' => 'WARN', 'message' => 'Fictional cookie GREG_SESSID missing Secure, HttpOnly, SameSite; copy detected in localStorage.'],
                    ],
                    'files' => [
                        [
                            'path' => '/home/trainee/session_audit.txt',
                            'size' => '320 B',
                            'permissions' => '-rw-r--r--',
                            'content' => "FICTIONAL SESSION AUDIT SNAPSHOT\nSet-Cookie: GREG_SESSID=sim_tok_9821a7; Path=/; Max-Age=86400; SameSite=None\nIdle Timeout: 1440 min | Rotation on Login: OFF | Server Logout Revoke: OFF | Storage: localStorage\n",
                        ],
                    ],
                ],
                'success_conditions_json' => ['required_flags' => ['cookie_secure', 'cookie_httponly', 'cookie_samesite_strict', 'idle_timeout_valid', 'session_id_rotated', 'logout_invalidated', 'secure_storage_only']],
                'remediation_actions_json' => ['Enforce Secure, HttpOnly, SameSite, <=30m idle timeout, ID rotation, server logout invalidation, and HttpOnly cookie storage.'],
                'hints_json' => [
                    'Hint 1: Open `Session & Cookie` in the Bottom Tool Dock.',
                    'Hint 2: Drag `Secure`, `HttpOnly`, and `SameSite` cards onto the simulated `GREG_SESSID` cookie.',
                    'Hint 3: Update idle timeout to 15 or 30 minutes, toggle Login ID Rotation & Server Logout Invalidation ON, and select HttpOnly Cookie Only.',
                ],
            ]
        );

        $template = WorksheetTemplate::updateOrCreate(
            ['lab_version_id' => $version->id],
            [
                'title' => 'LAB-33 Practical Worksheet: Secure Session & Cookie Management',
                'instructions' => 'Document each session/cookie property, initial flaw, risk, corrected setting, and synthetic test verification.',
                'sections_json' => [
                    ['key' => 'observations', 'title' => '1. Session & Cookie Hardening Matrix'],
                    ['key' => 'analysis', 'title' => '2. Session Lifecycle Security Concepts'],
                    ['key' => 'evidence', 'title' => '3. DevTools & Synthetic Test Evidence'],
                    ['key' => 'recommendations', 'title' => '4. Enterprise Session Management Recommendations'],
                ],
            ]
        );

        WorksheetQuestion::where('worksheet_template_id', $template->id)->delete();
        $questions = [
            [
                'section_key' => 'observations',
                'question_type' => 'table',
                'prompt' => 'Complete the 5-column Session & Cookie Management Audit Table.',
                'config' => [
                    'columns' => ['Session property', 'Initial configuration', 'Identified risk', 'Corrected setting', 'Test result'],
                    'rows' => [
                        ['Cookie Attributes (Secure/HttpOnly/SameSite)', '', '', '', ''],
                        ['Session Idle Expiration', '', '', '', ''],
                        ['Session ID Rotation on Login', '', '', '', ''],
                        ['Logout Invalidation', '', '', '', ''],
                        ['Client Token Storage', '', '', '', ''],
                    ],
                ],
                'answer_key' => ['expected_values' => ['httponly', '30', 'rotation', 'server', 'localstorage']],
                'max_marks' => 8,
                'assessment_category' => AssessmentCategory::WORKSHEET->value,
            ],
            [
                'section_key' => 'analysis',
                'question_type' => 'mcq',
                'prompt' => 'Which attack is specifically mitigated by rotating (regenerating) the session identifier immediately after successful authentication?',
                'config' => [
                    'options' => [
                        'Session Fixation',
                        'ARP Cache Poisoning',
                        'DNS Zone Transfer',
                        'Buffer Overflow',
                    ],
                ],
                'answer_key' => ['correct' => 'Session Fixation'],
                'max_marks' => 7,
                'assessment_category' => AssessmentCategory::WORKSHEET->value,
            ],
            [
                'section_key' => 'evidence',
                'question_type' => 'evidence_drop',
                'prompt' => 'Drag at least 2 captured Evidence Cards (Hardened Set-Cookie Header & 5/5 Passing Synthetic Tests).',
                'config' => ['min_items' => 2],
                'answer_key' => ['min_items' => 2],
                'max_marks' => 10,
                'assessment_category' => AssessmentCategory::EVIDENCE->value,
            ],
            [
                'section_key' => 'recommendations',
                'question_type' => 'long_text',
                'prompt' => 'Recommend complete session lifecycle hardening standards (cookie flags, idle/absolute timeouts, ID rotation, server-side revocation, avoiding localStorage).',
                'config' => ['min_words' => 15, 'placeholder' => 'Recommend Secure/HttpOnly/SameSite cookies, <=30m idle timeout, rotation on login, server revocation...'],
                'answer_key' => ['keywords' => ['secure', 'httponly', 'samesite', 'rotation', 'timeout', 'logout', 'localstorage']],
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
                'category' => 'component', 'key' => 'session_all_controls_hardened',
                'description' => 'Session Hardening: Configure Secure, HttpOnly, SameSite, <=30m idle timeout, ID rotation, server logout revocation, and HttpOnly-only storage.',
                'rule' => ['type' => 'simulation_flags_passed', 'namespace' => 'session_lab', 'required_flags' => ['cookie_secure', 'cookie_httponly', 'cookie_samesite_strict', 'idle_timeout_valid', 'session_id_rotated', 'logout_invalidated', 'secure_storage_only']],
                'max_marks' => 20,
            ],
            [
                'category' => 'procedure', 'key' => 'session_devtools_used',
                'description' => 'Inspection & Testing: Use Simulated DevTools & Session Manager Workbench.',
                'rule' => ['type' => 'tool_used', 'tools' => ['session_cookie_lab']],
                'max_marks' => 20,
            ],
            [
                'category' => 'procedure', 'key' => 'session_audit_file_checked',
                'description' => 'Audit Review: Inspect `/home/trainee/session_audit.txt` in Kali Terminal.',
                'rule' => ['type' => 'command_executed', 'patterns' => ['session_audit.txt']],
                'max_marks' => 10,
            ],
            [
                'category' => 'evidence', 'key' => 'session_capture_evidence',
                'description' => 'Evidence: Capture at least 3 cookie header and synthetic test evidence cards.',
                'rule' => ['type' => 'min_evidence', 'count' => 3],
                'max_marks' => 15,
            ],
            [
                'category' => 'evidence', 'key' => 'session_attach_evidence',
                'description' => 'Evidence: Attach at least 2 evidence cards to the Worksheet.',
                'rule' => ['type' => 'worksheet_evidence_attached', 'count' => 2],
                'max_marks' => 10,
            ],
            [
                'category' => 'worksheet', 'key' => 'session_worksheet_matrix',
                'description' => 'Worksheet: Accurate 5-column Session Audit Table and Session Fixation concept.',
                'rule' => ['type' => 'worksheet_category_score', 'category' => 'worksheet'],
                'max_marks' => 15,
            ],
            [
                'category' => 'recommendations', 'key' => 'session_recommendations',
                'description' => 'Recommendations: Enterprise session security best practices.',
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
