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

class Lab30WebAppSecuritySeeder extends Seeder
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
            ['lab_code' => 'LAB-30'],
            [
                'course_id' => $course->id,
                'lab_type' => 'core_simulator',
                'domain_tag' => 'Web Application Security (OWASP)',
                'title' => 'Web Application Security Fundamentals',
                'slug' => 'lab-30-web-application-security-fundamentals',
                'summary' => 'Audit a fictional multi-tier enterprise web application (Client, Security Gateway, Web Server, Application Server, Database) using a synthetic HTTP Request/Response Inspector, configuration audit, and OWASP security control cards; remediate Broken Access Control, Insecure Configuration, Inadequate Validation, Outdated Dependencies, and Missing Security Controls while verifying before-and-after security posture and functional tests.',
                'difficulty' => 'Intermediate',
                'estimated_minutes' => 60,
                'max_score' => 100,
                'competency_threshold' => 75,
                'is_published' => true,
                'sort_order' => 30,
            ]
        );

        if ($cohort !== null) {
            CohortLaboratoryAssignment::updateOrCreate(
                ['cohort_id' => $cohort->id, 'laboratory_id' => $lab->id],
                [
                    'allowed_modes_json' => ['guided', 'independent', 'assessment'],
                    'time_limit_minutes' => 60,
                    'due_at' => now()->addWeeks(3),
                    'assigned_by' => $admin?->id,
                ]
            );
        }

        $version = LabVersion::updateOrCreate(
            ['laboratory_id' => $lab->id, 'version_number' => '1.0'],
            [
                'status' => 'published',
                'changelog' => 'Initial production release of LAB-30: Web Application Security Fundamentals.',
                'default_time_limit_minutes' => 60,
                'published_at' => now(),
                'created_by' => $admin?->id,
            ]
        );

        $initialNodes = [
            [
                'node_uid' => 'client-web-30',
                'component_key' => 'windows_workstation',
                'label' => 'Virtual Browser Client',
                'x' => 40,
                'y' => 170,
                'is_locked' => true,
                'config' => ['ip_address' => '192.0.2.20', 'subnet_mask' => '255.255.255.0', 'gateway' => '192.0.2.1', 'status' => 'online'],
            ],
            [
                'node_uid' => 'sec-gw-30',
                'component_key' => 'security_gateway',
                'label' => 'Web Security Gateway (WAF)',
                'x' => 255,
                'y' => 170,
                'is_locked' => true,
                'config' => ['ip_address' => '198.51.100.10', 'subnet_mask' => '255.255.255.0', 'waf_mode' => 'disabled', 'rate_limiting' => false, 'status' => 'warning'],
            ],
            [
                'node_uid' => 'web-srv-30',
                'component_key' => 'web_server',
                'label' => 'Nginx Web Server',
                'x' => 475,
                'y' => 170,
                'is_locked' => true,
                'config' => ['ip_address' => '198.51.100.20', 'subnet_mask' => '255.255.255.0', 'app_debug' => true, 'security_headers' => false, 'status' => 'warning'],
            ],
            [
                'node_uid' => 'app-srv-30',
                'component_key' => 'application_server',
                'label' => 'Application Server (Portal API)',
                'x' => 690,
                'y' => 170,
                'is_locked' => true,
                'config' => ['ip_address' => '198.51.100.25', 'subnet_mask' => '255.255.255.0', 'rbac_ownership_check' => false, 'outdated_packages' => 2, 'status' => 'alert'],
            ],
            [
                'node_uid' => 'db-srv-30',
                'component_key' => 'database_server',
                'label' => 'Enterprise Database Server',
                'x' => 910,
                'y' => 170,
                'is_locked' => true,
                'config' => ['ip_address' => '198.51.100.30', 'subnet_mask' => '255.255.255.0', 'parameterized_queries' => false, 'status' => 'warning'],
            ],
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
                'is_locked' => $node['is_locked'] ?? false,
                'is_initial' => true,
            ]);
        }

        $scenario = LabScenario::updateOrCreate(
            ['lab_version_id' => $version->id],
            [
                'brief_markdown' => "### INCIDENT SCENARIO — PRE-RELEASE OWASP SECURITY AUDIT OF `portal.greg-corp.example`\nBefore releasing the fictional **Greg & Co. Staff Portal** (`portal.greg-corp.example`), your defensive security team must audit all five architecture tiers (**Virtual Client → Web Security Gateway → Web Server → Application Server → Database**) strictly inside this isolated sandbox (ZERO live external requests or publicly exposed vulnerable apps).\n\n**Five OWASP Weaknesses Present in Initial Baseline:**\n1. **Broken Access Control (OWASP A01 — Application Server):** `GET /api/records/1042` exposes another user's record due to missing server-side ownership & RBAC checks.\n2. **Insecure Configuration (OWASP A05 — Web Server):** `APP_DEBUG=true` leaks stack traces and HTTP responses lack `HSTS`, `CSP`, `X-Content-Type-Options`, and `HttpOnly/Secure` cookie flags.\n3. **Inadequate Input Validation (OWASP A03 — Database Layer):** Unvalidated query parameters alter backend SQL logic instead of using allow-list validation & parameterized queries.\n4. **Outdated Dependencies (OWASP A06 — Application Server):** SBOM audit reveals `legacy-pdf-parser 1.2.0` (`SIM-CVE-2026-3004`, CVSS 8.8) and EOL `old-auth-helper 0.9.4`.\n5. **Missing Security Controls (OWASP A07/A09 — Security Gateway):** Login endpoint allows unlimited brute-force attempts without rate limiting (`429`) or centralized SIEM audit logging.\n\n**Your Mission:**\n1. Inspect all 5 synthetic HTTP Request/Response exchanges in the **`Web App Sec`** tab and review synthetic alerts in **`Event Logs`**.\n2. Drag each of the **5 OWASP Security Control Cards** onto its matching affected application layer (Security Gateway, Web Server, Application Server, Database Layer).\n3. Compare **Before vs After Security Posture** (`0%` → `100% HARDENED`) and verify that all **3 Functional Tests** remain green. Capture Evidence Cards, drag them into your Worksheet, complete the 5-column audit table, and submit.",
                'learning_objectives_json' => [
                    'Inspect synthetic HTTP requests, response headers, status codes, and security logs to identify OWASP Top 10 weaknesses.',
                    'Associate observed flaws with OWASP A01 (Broken Access Control), A03 (Injection/Validation), A05 (Security Misconfiguration), A06 (Outdated Components), and A07/A09 (Missing Rate Limiting & Logging).',
                    'Deploy appropriate defensive security controls onto the correct application architecture layers.',
                    'Verify before-and-after security posture and confirm functional tests continue passing after hardening.',
                ],
                'required_equipment_json' => [
                    'Virtual Browser Client',
                    'Web Security Gateway (WAF)',
                    'Nginx Web Server',
                    'Application Server',
                    'Enterprise Database Server',
                ],
                'required_tools_json' => ['webapp_security_inspector', 'webapp_control_apply', 'event_log_viewer'],
                'guided_steps_json' => [
                    ['step' => 1, 'title' => 'Inspect Synthetic HTTP Requests & Responses', 'detail' => 'Open the `Web App Sec` tab -> `Request / Response Inspector`. Test all 5 endpoints (Broken Access Control, Insecure Config, Input Validation, Outdated Deps, Missing Controls) and capture a "Before" Evidence Card.'],
                    ['step' => 2, 'title' => 'Inspect Synthetic Security Logs', 'detail' => 'Open `Event Logs` (or run `cat /home/trainee/webapp_audit.log` in Kali Terminal) to observe IDOR, debug leak, brute-force, and dependency alerts.'],
                    ['step' => 3, 'title' => 'Drag OWASP Control Cards onto Affected Layers', 'detail' => 'In `Web App Sec` -> `Controls & Config`, drag each of the 5 Security Control Cards onto the appropriate application tier (`Security Gateway`, `Web Server`, `Application Server`, `Database Layer`).'],
                    ['step' => 4, 'title' => 'Verify Before/After Posture & Functional Tests', 'detail' => 'Switch to `Before / After Posture` in `Web App Sec` to confirm 100% Hardened (5/5 security tests + 3/3 functional tests green). Re-run an HTTP check and capture "After" Evidence Cards.'],
                    ['step' => 5, 'title' => 'Complete 5-Column Worksheet & Submit', 'detail' => 'Drag at least 2 Evidence Cards into the Worksheet, complete the 5-column audit table (`Application component | Observed weakness | Security impact | Recommended control | Verification`), OWASP matching, MCQ, and recommendations, then submit.'],
                ],
                'expected_actions_json' => ['access_control_enforced', 'secure_config_hardened', 'input_validation_enabled', 'dependencies_patched', 'security_controls_enabled'],
                'valid_transitions_json' => ['controls_transition_posture_from_vulnerable_to_hardened'],
                'simulated_data_json' => [
                    'initial_simulation_flags' => [
                        'webapp_security' => [
                            'access_control_enforced' => false,
                            'secure_config_hardened' => false,
                            'input_validation_enabled' => false,
                            'dependencies_patched' => false,
                            'security_controls_enabled' => false,
                        ],
                    ],
                    'initial_edges' => [
                        ['id' => 'e30-cli-gw', 'source' => 'client-web-30', 'target' => 'sec-gw-30', 'cable_type' => 'wan', 'animated' => true],
                        ['id' => 'e30-gw-web', 'source' => 'sec-gw-30', 'target' => 'web-srv-30', 'cable_type' => 'ethernet', 'animated' => true],
                        ['id' => 'e30-web-app', 'source' => 'web-srv-30', 'target' => 'app-srv-30', 'cable_type' => 'ethernet', 'animated' => true],
                        ['id' => 'e30-app-db', 'source' => 'app-srv-30', 'target' => 'db-srv-30', 'cable_type' => 'ethernet', 'animated' => true],
                    ],
                    'initial_firewall_rules' => [],
                    'logs' => [
                        ['timestamp' => '2026-12-04 13:05:11', 'source' => 'app-srv-30', 'severity' => 'ALERT', 'message' => 'OWASP A01: employee_1005 fetched /api/records/1042 owned by director_1042 (HTTP 200 — missing ownership check).'],
                        ['timestamp' => '2026-12-04 13:05:44', 'source' => 'web-srv-30', 'severity' => 'WARN', 'message' => 'OWASP A05: HTTP 500 on /admin/diagnostics leaked APP_DEBUG stack trace; HSTS & CSP headers missing.'],
                        ['timestamp' => '2026-12-04 13:06:02', 'source' => 'db-srv-30', 'severity' => 'ALERT', 'message' => 'OWASP A03: Unparameterized search query returned 482 rows on synthetic injection test string.'],
                        ['timestamp' => '2026-12-04 13:06:18', 'source' => 'app-srv-30', 'severity' => 'WARN', 'message' => 'OWASP A06: SBOM scanner flagged legacy-pdf-parser 1.2.0 (SIM-CVE-2026-3004 CVSS 8.8).'],
                        ['timestamp' => '2026-12-04 13:06:40', 'source' => 'sec-gw-30', 'severity' => 'ALERT', 'message' => 'OWASP A07/A09: 25 rapid POST /login attempts from 203.0.113.77 succeeded in reaching app without rate limiting.'],
                    ],
                    'files' => [
                        [
                            'path' => '/home/trainee/webapp_audit.log',
                            'size' => '520 B',
                            'permissions' => '-rw-r--r--',
                            'content' => "GREG & CO. SYNTHETIC WEB APP SECURITY AUDIT LOG\n"
                                ."[A01] GET /api/records/1042 by employee_1005 -> 200 OK (Broken Access Control / IDOR)\n"
                                ."[A05] GET /admin/diagnostics -> 500 APP_DEBUG=true stack trace exposed; missing CSP/HSTS/HttpOnly\n"
                                ."[A03] GET /api/directory?q=test' OR '1'='1 -> 482 rows returned (Unparameterized SQL)\n"
                                ."[A06] SBOM: legacy-pdf-parser@1.2.0 (SIM-CVE-2026-3004), old-auth-helper@0.9.4\n"
                                ."[A07/A09] POST /login x25 in 10s -> No 429 rate-limit, no SIEM alert\n",
                        ],
                    ],
                ],
                'success_conditions_json' => [
                    'required_controls' => [
                        'access_control_enforced',
                        'secure_config_hardened',
                        'input_validation_enabled',
                        'dependencies_patched',
                        'security_controls_enabled',
                    ],
                ],
                'remediation_actions_json' => [
                    'Enforce server-side RBAC & ownership policy (OWASP A01).',
                    'Disable APP_DEBUG and enforce HSTS, CSP, X-Content-Type-Options & HttpOnly/Secure cookies (OWASP A05).',
                    'Enforce strict allow-list input validation & parameterized queries (OWASP A03).',
                    'Patch outdated dependencies and verify SBOM (OWASP A06).',
                    'Enable WAF rate limiting (429) & centralized audit logging (OWASP A07/A09).',
                ],
                'hints_json' => [
                    'Hint 1: Open the `Web App Sec` tab -> `Request / Response Inspector` and test all 5 synthetic scenarios to observe the initial vulnerabilities.',
                    'Hint 2: Switch to `Controls & Config` inside `Web App Sec` and drag each OWASP Security Control Card onto its matching architecture layer (Gateway, Web Server, App Server, Database Layer).',
                    'Hint 3: Open `Before / After Posture` to confirm 100% Hardened (5/5 security checks + 3/3 functional checks), capture Evidence Cards, and complete your 5-column worksheet.',
                ],
            ]
        );

        SimulatedDevice::where('lab_scenario_id', $scenario->id)->delete();
        foreach ([
            ['device_uid' => 'sec-gw-30', 'hostname' => 'waf.greg-corp.example', 'device_type' => 'security_gateway', 'ip_address' => '198.51.100.10', 'port' => 443, 'svc' => 'https-waf'],
            ['device_uid' => 'web-srv-30', 'hostname' => 'portal.greg-corp.example', 'device_type' => 'web_server', 'ip_address' => '198.51.100.20', 'port' => 443, 'svc' => 'https'],
            ['device_uid' => 'app-srv-30', 'hostname' => 'api.greg-corp.example', 'device_type' => 'application_server', 'ip_address' => '198.51.100.25', 'port' => 8080, 'svc' => 'http-app'],
            ['device_uid' => 'db-srv-30', 'hostname' => 'db.greg-corp.example', 'device_type' => 'database_server', 'ip_address' => '198.51.100.30', 'port' => 3306, 'svc' => 'mysql'],
        ] as $d) {
            $dev = SimulatedDevice::create([
                'lab_scenario_id' => $scenario->id,
                'device_uid' => $d['device_uid'],
                'hostname' => $d['hostname'],
                'device_type' => $d['device_type'],
                'ip_address' => $d['ip_address'],
                'subnet_mask' => '255.255.255.0',
                'gateway' => '198.51.100.1',
                'os_banner' => 'Simulated Web Tier',
                'is_online' => true,
            ]);
            SimulatedService::create([
                'simulated_device_id' => $dev->id,
                'port' => $d['port'],
                'protocol' => 'tcp',
                'service_name' => $d['svc'],
                'state' => 'open',
            ]);
        }

        // Exact 5-column worksheet table + OWASP matching + MCQ + draggable evidence + recommendations
        $template = WorksheetTemplate::updateOrCreate(
            ['lab_version_id' => $version->id],
            [
                'title' => 'LAB-30 Practical Worksheet: Web Application Security Fundamentals (OWASP)',
                'instructions' => 'Audit all five fictional application tiers, complete the 5-column OWASP Audit Table, drag captured before/after evidence into the Evidence Drop Zone, and document defensive recommendations.',
                'sections_json' => [
                    ['key' => 'observations', 'title' => '1. Web Application Weakness & Remediation Matrix'],
                    ['key' => 'analysis', 'title' => '2. OWASP Concept Mapping & Control Selection'],
                    ['key' => 'evidence', 'title' => '3. Captured Request/Response & Posture Evidence'],
                    ['key' => 'recommendations', 'title' => '4. OWASP Defensive Architecture Recommendations'],
                ],
            ]
        );

        WorksheetQuestion::where('worksheet_template_id', $template->id)->delete();
        $questions = [
            [
                'section_key' => 'observations',
                'question_type' => 'table',
                'prompt' => 'Complete the 5-column Web Application Security Audit Matrix covering all five observed weaknesses.',
                'config' => [
                    'columns' => ['Application component', 'Observed weakness', 'Security impact', 'Recommended control', 'Verification'],
                    'rows' => [
                        ['Application Server (AuthZ)', '', '', '', ''],
                        ['Web Server', '', '', '', ''],
                        ['Database Layer', '', '', '', ''],
                        ['Application Server (Dependencies)', '', '', '', ''],
                        ['Web Security Gateway (WAF)', '', '', '', ''],
                    ],
                ],
                'answer_key' => ['expected_values' => ['403', 'debug', 'parameterized', 'sbom', '429']],
                'max_marks' => 7,
                'assessment_category' => AssessmentCategory::WORKSHEET->value,
            ],
            [
                'section_key' => 'analysis',
                'question_type' => 'matching',
                'prompt' => 'Associate each observed application weakness with its corresponding OWASP Top 10 defensive concept.',
                'config' => [
                    'pairs' => [
                        ['left' => 'Cross-user record access (/api/records/1042)', 'options' => ['A01: Broken Access Control', 'A03: Injection / Inadequate Validation', 'A05: Security Misconfiguration', 'A06: Vulnerable & Outdated Components', 'A07/A09: Missing Auth Rate Limit & Logging']],
                        ['left' => 'Unparameterized SQL query returning 482 rows', 'options' => ['A01: Broken Access Control', 'A03: Injection / Inadequate Validation', 'A05: Security Misconfiguration', 'A06: Vulnerable & Outdated Components', 'A07/A09: Missing Auth Rate Limit & Logging']],
                        ['left' => 'APP_DEBUG=true stack trace & missing CSP/HSTS', 'options' => ['A01: Broken Access Control', 'A03: Injection / Inadequate Validation', 'A05: Security Misconfiguration', 'A06: Vulnerable & Outdated Components', 'A07/A09: Missing Auth Rate Limit & Logging']],
                        ['left' => 'legacy-pdf-parser 1.2.0 (SIM-CVE-2026-3004)', 'options' => ['A01: Broken Access Control', 'A03: Injection / Inadequate Validation', 'A05: Security Misconfiguration', 'A06: Vulnerable & Outdated Components', 'A07/A09: Missing Auth Rate Limit & Logging']],
                        ['left' => 'Unthrottled /login brute-force with 0 audit logs', 'options' => ['A01: Broken Access Control', 'A03: Injection / Inadequate Validation', 'A05: Security Misconfiguration', 'A06: Vulnerable & Outdated Components', 'A07/A09: Missing Auth Rate Limit & Logging']],
                    ],
                ],
                'answer_key' => [
                    'Cross-user record access (/api/records/1042)' => 'A01: Broken Access Control',
                    'Unparameterized SQL query returning 482 rows' => 'A03: Injection / Inadequate Validation',
                    'APP_DEBUG=true stack trace & missing CSP/HSTS' => 'A05: Security Misconfiguration',
                    'legacy-pdf-parser 1.2.0 (SIM-CVE-2026-3004)' => 'A06: Vulnerable & Outdated Components',
                    'Unthrottled /login brute-force with 0 audit logs' => 'A07/A09: Missing Auth Rate Limit & Logging',
                ],
                'max_marks' => 4,
                'assessment_category' => AssessmentCategory::WORKSHEET->value,
            ],
            [
                'section_key' => 'analysis',
                'question_type' => 'mcq',
                'prompt' => 'Which defensive mechanism is the primary OWASP-recommended defense against SQL Injection at the database interaction layer?',
                'config' => [
                    'options' => [
                        'Parameterized queries (prepared statements) paired with strict allow-list input validation.',
                        'Hiding form fields using CSS display:none in the browser.',
                        'Enabling APP_DEBUG=true so users can report syntax errors.',
                        'Encoding SQL strings with Base64 before concatenating them.',
                    ],
                ],
                'answer_key' => ['correct' => 'Parameterized queries (prepared statements) paired with strict allow-list input validation.'],
                'max_marks' => 4,
                'assessment_category' => AssessmentCategory::WORKSHEET->value,
            ],
            [
                'section_key' => 'evidence',
                'question_type' => 'evidence_drop',
                'prompt' => 'Drag at least 2 captured Evidence Cards here (e.g., Before/After Synthetic HTTP Exchange, Hardened Security Posture, or Audit Log Finding).',
                'config' => ['min_items' => 2],
                'answer_key' => ['min_items' => 2],
                'max_marks' => 10,
                'assessment_category' => AssessmentCategory::EVIDENCE->value,
            ],
            [
                'section_key' => 'recommendations',
                'question_type' => 'long_text',
                'prompt' => 'Recommend ongoing OWASP secure SDLC practices (defense-in-depth, automated dependency scanning, security regression testing, and logging) for this multi-tier web application.',
                'config' => ['min_words' => 15, 'placeholder' => 'Recommend server-side authorization tests, automated SBOM/CVE scanning, CSP/HSTS baselines, parameterized ORM queries, WAF throttling, SIEM logging...'],
                'answer_key' => ['keywords' => ['owasp', 'rbac', 'parameterized', 'headers', 'sbom', 'rate', 'logging', 'test', 'patch']],
                'max_marks' => 10,
                'assessment_category' => AssessmentCategory::RECOMMENDATIONS->value,
            ],
        ];

        foreach ($questions as $qIdx => $q) {
            WorksheetQuestion::create([
                'worksheet_template_id' => $template->id,
                'section_key' => $q['section_key'],
                'question_order' => $qIdx + 1,
                'question_type' => $q['question_type'],
                'prompt' => $q['prompt'],
                'config_json' => $q['config'] ?? [],
                'answer_key_json' => $q['answer_key'] ?? [],
                'max_marks' => $q['max_marks'],
                'assessment_category' => $q['assessment_category'],
            ]);
        }

        // 100-Mark Assessment Criteria (Controls/Remediation 20 + Investigation/Testing 30 + Evidence 25 + OWASP Matrix/Concepts 15 + Recommendations 10)
        AssessmentCriterion::where('lab_version_id', $version->id)->delete();
        $criteria = [
            [
                'category' => 'component',
                'key' => 'apply_all_owasp_controls',
                'description' => 'Remediation: Apply all 5 OWASP defensive security controls onto the affected application layers (Gateway, Web, App, Database).',
                'rule' => [
                    'type' => 'webapp_controls_enabled',
                    'required_controls' => [
                        'access_control_enforced',
                        'secure_config_hardened',
                        'input_validation_enabled',
                        'dependencies_patched',
                        'security_controls_enabled',
                    ],
                ],
                'max_marks' => 20,
            ],
            [
                'category' => 'procedure',
                'key' => 'inspect_http_and_apply_controls',
                'description' => 'Investigation & Verification: Use the Synthetic HTTP Request/Response Inspector and apply OWASP layer controls.',
                'rule' => ['type' => 'tool_used', 'tools' => ['webapp_security_inspector', 'webapp_control_apply']],
                'max_marks' => 20,
            ],
            [
                'category' => 'procedure',
                'key' => 'review_webapp_audit_log',
                'description' => 'Log Investigation: Inspect synthetic web security audit logs via Kali Terminal (`cat`/`grep webapp_audit.log`).',
                'rule' => ['type' => 'command_executed', 'patterns' => ['webapp_audit.log']],
                'max_marks' => 10,
            ],
            [
                'category' => 'evidence',
                'key' => 'capture_webapp_evidence',
                'description' => 'Evidence: Capture at least 3 Before/After HTTP Inspector, Posture, or Audit Log evidence cards.',
                'rule' => ['type' => 'min_evidence', 'count' => 3],
                'max_marks' => 15,
            ],
            [
                'category' => 'evidence',
                'key' => 'attach_webapp_evidence',
                'description' => 'Evidence: Drag and attach at least 2 evidence cards into the Worksheet Evidence Drop Zone.',
                'rule' => ['type' => 'worksheet_evidence_attached', 'count' => 2],
                'max_marks' => 10,
            ],
            [
                'category' => 'worksheet',
                'key' => 'owasp_matrix_and_concepts',
                'description' => 'OWASP Analysis: Accurate 5-column Web App Audit Matrix, OWASP Top 10 mapping, and SQLi defense MCQ.',
                'rule' => ['type' => 'worksheet_category_score', 'category' => 'worksheet'],
                'max_marks' => 15,
            ],
            [
                'category' => 'recommendations',
                'key' => 'owasp_sdlc_recommendations',
                'description' => 'Recommendations: Actionable OWASP secure SDLC and defense-in-depth recommendations.',
                'rule' => ['type' => 'worksheet_category_score', 'category' => 'recommendations'],
                'max_marks' => 10,
            ],
        ];

        foreach ($criteria as $cIdx => $crit) {
            AssessmentCriterion::create([
                'lab_version_id' => $version->id,
                'category' => $crit['category'],
                'criterion_key' => $crit['key'],
                'description' => $crit['description'],
                'rule_json' => $crit['rule'],
                'max_marks' => $crit['max_marks'],
                'sort_order' => $cIdx + 1,
            ]);
        }
    }
}
