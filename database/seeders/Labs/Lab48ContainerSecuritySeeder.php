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

class Lab48ContainerSecuritySeeder extends Seeder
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
            ['lab_code' => 'LAB-48'],
            [
                'course_id' => $course->id, 'lab_type' => 'core_simulator', 'domain_tag' => 'Container Security Fundamentals',
                'title' => 'Container Security Fundamentals', 'slug' => 'lab-48-container-security-fundamentals',
                'summary' => 'Audit virtual containers, images, registries, volumes, and networks using a Docker-style simulated terminal (docker ps, docker images, docker inspect) and Container Configuration Inspector; remediate outdated base images, --privileged/root containers, host mounts, exposed DB ports, and hardcoded ENV secrets.',
                'difficulty' => 'Intermediate', 'estimated_minutes' => 55, 'max_score' => 100, 'competency_threshold' => 75, 'is_published' => true, 'sort_order' => 48,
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
            ['status' => 'published', 'changelog' => 'Initial production release of LAB-48: Container Security Fundamentals.', 'default_time_limit_minutes' => 55, 'published_at' => now(), 'created_by' => $admin?->id]
        );

        $initialNodes = [
            ['node_uid' => 'docker-host-48', 'component_key' => 'container_host', 'label' => 'Simulated Container Host (Runtime)', 'x' => 80, 'y' => 170, 'config' => ['ip_address' => '198.51.100.60', 'status' => 'alert']],
            ['node_uid' => 'app-ctr-48', 'component_key' => 'application_server', 'label' => 'greg-portal-web (Container)', 'x' => 360, 'y' => 80, 'config' => ['image' => 'node14-eol', 'privileged' => true, 'status' => 'alert']],
            ['node_uid' => 'db-ctr-48', 'component_key' => 'database_server', 'label' => 'greg-portal-db (Port 5432)', 'x' => 360, 'y' => 255, 'config' => ['image' => 'postgres:16-alpine', 'status' => 'warning']],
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
                'brief_markdown' => "### SIMULATED CONTAINER & IMAGE SECURITY AUDIT (ZERO REAL DOCKER SOCKET)\nNever exposes a real Docker socket, executes arbitrary containers, or mounts host files.\n\n**Tasks:**\n1. Run educational commands **`docker ps`**, **`docker images`**, and **`docker inspect greg-portal-web`** in **Kali Terminal**.\n2. Open **`Containers`** in the Bottom Tool Dock and remediate all 5 weaknesses:\n   - Upgrade outdated `node14-eol` image -> `node22-alpine-patched`.\n   - Disable `--privileged` and run as non-root `appuser`.\n   - Remove unsafe host root mount `-v /:/hostfs`.\n   - Close public `0.0.0.0:5432` port on `greg-portal-db` (internal bridge network only).\n   - Externalize hardcoded `ENV DB_PASS` into a runtime secret mount.\n3. Re-run `docker inspect greg-portal-web` to confirm clean hardened JSON and functional HTTP 200 OK health, capture Evidence Cards, and complete the 6-column worksheet (`Container | Image | Configuration weakness | Security impact | Remediation | Verification`).",
                'learning_objectives_json' => [
                    'Inspect container runtime state using simulated `docker ps`, `docker images`, and `docker inspect`.',
                    'Remediate EOL vulnerable base images, root/privileged execution, unsafe host mounts, exposed DB ports, and ENV secrets.',
                    'Verify application health remains intact after container hardening.',
                ],
                'required_equipment_json' => ['Simulated Container Host', 'greg-portal-web Container', 'greg-portal-db Container'],
                'required_tools_json' => ['container_sec_lab', 'kali_terminal'],
                'guided_steps_json' => [
                    ['step' => 1, 'title' => 'Inspect Running Containers via CLI', 'detail' => 'Run `docker ps`, `docker images`, and `docker inspect greg-portal-web` in Kali Terminal.'],
                    ['step' => 2, 'title' => 'Apply All 5 Container Hardening Controls', 'detail' => 'Open `Containers` and enable Updated Image, Non-Root Unprivileged, Scoped Volume, Internal DB Bridge, and Runtime Secrets.'],
                    ['step' => 3, 'title' => 'Verify & Submit 6-Column Worksheet', 'detail' => 'Re-run `docker inspect`, capture Evidence Cards, fill the 6-column table, and submit.'],
                ],
                'expected_actions_json' => ['image_updated', 'non_root_unprivileged', 'host_mount_removed', 'internal_db_port_closed', 'secrets_externalized'],
                'valid_transitions_json' => ['containers_hardened_and_healthy'],
                'simulated_data_json' => [
                    'initial_simulation_flags' => [
                        'container_sec_lab' => [
                            'image_updated' => false, 'non_root_unprivileged' => false, 'host_mount_removed' => false,
                            'internal_db_port_closed' => false, 'secrets_externalized' => false,
                        ],
                    ],
                    'initial_edges' => [
                        ['id' => 'e48-1', 'source' => 'docker-host-48', 'target' => 'app-ctr-48', 'cable_type' => 'ethernet', 'animated' => true],
                        ['id' => 'e48-2', 'source' => 'app-ctr-48', 'target' => 'db-ctr-48', 'cable_type' => 'ethernet', 'animated' => true],
                    ],
                    'initial_firewall_rules' => [],
                    'logs' => [['timestamp' => '2026-12-04 17:20:00', 'source' => 'docker-host-48', 'severity' => 'ALERT', 'message' => 'greg-portal-web running --privileged as root with /:/hostfs mount and plaintext ENV DB_PASS!']],
                    'files' => [],
                ],
                'success_conditions_json' => ['required_flags' => ['image_updated', 'non_root_unprivileged', 'host_mount_removed', 'internal_db_port_closed', 'secrets_externalized']],
                'remediation_actions_json' => ['Patch base image, drop --privileged/root, remove host mount, isolate DB port, externalize secrets.'],
                'hints_json' => ['Hint 1: Run `docker ps`, `docker images`, and `docker inspect greg-portal-web` in Kali Terminal, then harden all 5 settings in `Containers`.'],
            ]
        );

        $template = WorksheetTemplate::updateOrCreate(
            ['lab_version_id' => $version->id],
            [
                'title' => 'LAB-48 Practical Worksheet: Container Security Fundamentals',
                'instructions' => 'Complete the 6-column Container Security Table, explain container escape risks, attach evidence, and submit.',
                'sections_json' => [
                    ['key' => 'observations', 'title' => '1. Container Configuration Hardening Matrix'],
                    ['key' => 'analysis', 'title' => '2. Container Isolation & Runtime Security'],
                    ['key' => 'evidence', 'title' => '3. Docker CLI & Inspector Evidence'],
                    ['key' => 'recommendations', 'title' => '4. Secure Container Supply-Chain Recommendations'],
                ],
            ]
        );

        WorksheetQuestion::where('worksheet_template_id', $template->id)->delete();
        $questions = [
            [
                'section_key' => 'observations', 'question_type' => 'table',
                'prompt' => 'Complete the 6-column Container Security Remediation Table.',
                'config' => [
                    'columns' => ['Container', 'Image', 'Configuration weakness', 'Security impact', 'Remediation', 'Verification'],
                    'rows' => [
                        ['greg-portal-web', 'node14-eol', 'Outdated EOL image (14 CVEs)', '', '', ''],
                        ['greg-portal-web', 'portal', 'Running root & --privileged', '', '', ''],
                        ['greg-portal-web', 'portal', 'Host mount /:/hostfs & ENV secret', '', '', ''],
                        ['greg-portal-db', 'postgres:16-alpine', 'Exposed 0.0.0.0:5432', '', '', ''],
                    ],
                ],
                'answer_key' => ['expected_values' => ['alpine', 'non-root', 'escape', 'secret', 'internal']],
                'max_marks' => 8, 'assessment_category' => AssessmentCategory::WORKSHEET->value,
            ],
            [
                'section_key' => 'analysis', 'question_type' => 'mcq',
                'prompt' => 'Why is combining `--privileged` with a host root filesystem mount (`-v /:/hostfs`) considered a critical container security flaw?',
                'config' => ['options' => [
                    'A compromised process inside the container gains nearly unrestricted capabilities and direct read/write access to the host filesystem, enabling trivial container escape.',
                    'It prevents the container from serving HTTPS traffic.',
                    'It disables image layer caching in the registry.',
                    'It forces the container to use IPv6 only.',
                ]],
                'answer_key' => ['correct' => 'A compromised process inside the container gains nearly unrestricted capabilities and direct read/write access to the host filesystem, enabling trivial container escape.'],
                'max_marks' => 7, 'assessment_category' => AssessmentCategory::WORKSHEET->value,
            ],
            [
                'section_key' => 'evidence', 'question_type' => 'evidence_drop',
                'prompt' => 'Drag at least 2 captured `docker inspect` & Hardened Container Evidence Cards here.',
                'config' => ['min_items' => 2], 'answer_key' => ['min_items' => 2], 'max_marks' => 10, 'assessment_category' => AssessmentCategory::EVIDENCE->value,
            ],
            [
                'section_key' => 'recommendations', 'question_type' => 'long_text',
                'prompt' => 'Recommend container security best practices (minimal patched base images, non-root users, dropping capabilities, no host mounts, internal service networks, runtime secrets, image scanning).',
                'config' => ['min_words' => 15, 'placeholder' => 'Recommend scanning minimal images in CI, non-root USER, read-only rootfs, no --privileged, runtime secret mounts...'],
                'answer_key' => ['keywords' => ['image', 'privileged', 'non-root', 'mount', 'secret', 'scan', 'bridge']],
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
            ['category' => 'component', 'key' => 'ctr_all_five_hardened', 'description' => 'Container Hardening: Patch image, run non-root unprivileged, remove host mount, isolate DB port, externalize secrets.', 'rule' => ['type' => 'simulation_flags_passed', 'namespace' => 'container_sec_lab', 'required_flags' => ['image_updated', 'non_root_unprivileged', 'host_mount_removed', 'internal_db_port_closed', 'secrets_externalized']], 'max_marks' => 20],
            ['category' => 'procedure', 'key' => 'ctr_docker_cli_executed', 'description' => 'Docker CLI Inspection: Execute `docker ps`, `docker images`, and `docker inspect` in Kali Terminal.', 'rule' => ['type' => 'commands_all_executed', 'pattern_groups' => [['docker ps'], ['docker images'], ['docker inspect']]], 'max_marks' => 20],
            ['category' => 'procedure', 'key' => 'ctr_inspector_used', 'description' => 'Inspector: Remediate & verify health in `Containers`.', 'rule' => ['type' => 'tool_used', 'tools' => ['container_sec_lab']], 'max_marks' => 10],
            ['category' => 'evidence', 'key' => 'ctr_capture_evidence', 'description' => 'Evidence: Capture at least 3 container inspection evidence cards.', 'rule' => ['type' => 'min_evidence', 'count' => 3], 'max_marks' => 15],
            ['category' => 'evidence', 'key' => 'ctr_attach_evidence', 'description' => 'Evidence: Attach at least 2 evidence cards to Worksheet.', 'rule' => ['type' => 'worksheet_evidence_attached', 'count' => 2], 'max_marks' => 10],
            ['category' => 'worksheet', 'key' => 'ctr_worksheet_score', 'description' => 'Worksheet: Accurate 6-column table & container escape analysis.', 'rule' => ['type' => 'worksheet_category_score', 'category' => 'worksheet'], 'max_marks' => 15],
            ['category' => 'recommendations', 'key' => 'ctr_recommendations', 'description' => 'Recommendations: Container supply-chain & runtime hardening.', 'rule' => ['type' => 'worksheet_category_score', 'category' => 'recommendations'], 'max_marks' => 10],
        ];
        foreach ($criteria as $cIdx => $crit) {
            AssessmentCriterion::create([
                'lab_version_id' => $version->id, 'category' => $crit['category'], 'criterion_key' => $crit['key'],
                'description' => $crit['description'], 'rule_json' => $crit['rule'], 'max_marks' => $crit['max_marks'], 'sort_order' => $cIdx + 1,
            ]);
        }
    }
}
