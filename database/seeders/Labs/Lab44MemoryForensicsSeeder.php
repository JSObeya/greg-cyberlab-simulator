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

class Lab44MemoryForensicsSeeder extends Seeder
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
            ['lab_code' => 'LAB-44'],
            [
                'course_id' => $course->id, 'lab_type' => 'core_simulator', 'domain_tag' => 'Memory & Process Forensics',
                'title' => 'Memory and Process Forensics', 'slug' => 'lab-44-memory-and-process-forensics',
                'summary' => 'Investigate synthetic memory images in a Volatility-style forensic workstation; compare a clean baseline against an affected workstation, analyze parent-child process trees, unexpected binary paths, loaded modules, and network sockets (zero host memory inspection).',
                'difficulty' => 'Intermediate', 'estimated_minutes' => 60, 'max_score' => 100, 'competency_threshold' => 75, 'is_published' => true, 'sort_order' => 44,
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
            ['status' => 'published', 'changelog' => 'Initial production release of LAB-44: Memory and Process Forensics.', 'default_time_limit_minutes' => 60, 'published_at' => now(), 'created_by' => $admin?->id]
        );

        $initialNodes = [
            ['node_uid' => 'dfir-44', 'component_key' => 'forensic_workstation', 'label' => 'Volatility Forensic Workstation', 'x' => 80, 'y' => 170, 'config' => ['ip_address' => '192.0.2.15', 'write_blocker' => true, 'status' => 'online']],
            ['node_uid' => 'ws-clean-44', 'component_key' => 'windows_workstation', 'label' => 'Clean Baseline Image (Ref)', 'x' => 380, 'y' => 80, 'config' => ['ip_address' => '192.0.2.70', 'status' => 'online']],
            ['node_uid' => 'ws-aff-44', 'component_key' => 'windows_workstation', 'label' => 'Affected WS-OPS-07.mem.sim', 'x' => 380, 'y' => 255, 'config' => ['ip_address' => '192.0.2.71', 'status' => 'alert']],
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
                'brief_markdown' => "### VOLATILITY-STYLE MEMORY & PROCESS FORENSICS (100% SYNTHETIC ARTIFACTS)\nNever accesses real host memory, credentials, or live host processes.\n\n**Investigation (`WS-OPS-07.mem.sim`):**\n1. Open **`Memory DFIR`** in the Bottom Tool Dock and click **`Compare Clean Baseline vs Affected Image`**.\n2. Inspect the parent-child process tree, executable paths, loaded modules, and synthetic sockets to flag the **3 anomalous processes** (do NOT flag legitimate `System` PID 4, `services.exe` PID 640, or System32 `svchost.exe` PID 1024):\n   - **PID `4188` (`powershell.exe`)** — Unusual parent `winword.exe` (PID 3840).\n   - **PID `5296` (`sim_beacon.exe`)** — Unexpected path `C:\\Users\\Public\\Temp\\` with outbound TCP socket to `203.0.113.88:4444`.\n   - **PID `6112` (`svchost.exe`)** — Masqueraded binary in `C:\\Users\\Public\\` with non-`services.exe` parent (`5296`) probing `198.51.100.30:3306`.\n3. Capture Evidence Cards and complete the 7-column worksheet (`Process ID | Process name | Parent process | Associated connection | Observation | Evidence | Conclusion`).",
                'learning_objectives_json' => [
                    'Compare a clean baseline memory snapshot against an affected virtual workstation process list.',
                    'Identify anomalous parent-child process relationships, unexpected execution paths, and suspicious simulated network connections.',
                    'Distinguish legitimate OS processes (`System32\\svchost.exe` under `services.exe`) from masqueraded processes.',
                ],
                'required_equipment_json' => ['Volatility Forensic Workstation', 'Clean Baseline Image', 'Affected WS-OPS-07.mem.sim'],
                'required_tools_json' => ['memory_forensics_lab'],
                'guided_steps_json' => [
                    ['step' => 1, 'title' => 'Compare Clean Baseline vs Affected Image', 'detail' => 'Open `Memory DFIR` and click `Compare Clean Baseline` to highlight processes absent from the clean image.'],
                    ['step' => 2, 'title' => 'Flag All 3 Suspicious Processes', 'detail' => 'Flag PIDs `4188`, `5296`, and `6112` while leaving legitimate PIDs `4`, `640`, `1024` unflagged.'],
                    ['step' => 3, 'title' => 'Capture Evidence & Submit Worksheet', 'detail' => 'Capture Evidence Cards, fill the 7-column process forensics table, answer the svchost MCQ, and submit.'],
                ],
                'expected_actions_json' => ['baseline_compared', 'suspicious_powershell_flagged', 'suspicious_beacon_flagged', 'suspicious_svchost_flagged', 'clean_procs_excluded'],
                'valid_transitions_json' => ['anomalous_processes_identified'],
                'simulated_data_json' => [
                    'initial_simulation_flags' => [
                        'memory_forensics_lab' => [
                            'flagged_pids' => [], 'baseline_compared' => false,
                            'suspicious_powershell_flagged' => false, 'suspicious_beacon_flagged' => false,
                            'suspicious_svchost_flagged' => false, 'clean_procs_excluded' => true,
                        ],
                    ],
                    'initial_edges' => [
                        ['id' => 'e44-1', 'source' => 'dfir-44', 'target' => 'ws-clean-44', 'cable_type' => 'ethernet', 'animated' => true],
                        ['id' => 'e44-2', 'source' => 'dfir-44', 'target' => 'ws-aff-44', 'cable_type' => 'ethernet', 'animated' => true],
                    ],
                    'initial_firewall_rules' => [],
                    'logs' => [['timestamp' => '2026-12-04 16:40:00', 'source' => 'dfir-44', 'severity' => 'INFO', 'message' => 'Synthetic memory dump WS-OPS-07.mem.sim loaded read-only (SHA-256 verified).']],
                    'files' => [['path' => '/home/trainee/volatility_pstree.txt', 'size' => '420 B', 'permissions' => '-rw-r--r--', 'content' => "SYNTHETIC VOLATILITY PSTREE (WS-OPS-07.mem.sim)\nPID 4 System -> PID 640 services.exe -> PID 1024 C:\\Windows\\System32\\svchost.exe (CLEAN)\nPID 3840 winword.exe -> PID 4188 powershell.exe -> PID 5296 C:\\Users\\Public\\Temp\\sim_beacon.exe (203.0.113.88:4444) -> PID 6112 C:\\Users\\Public\\svchost.exe (198.51.100.30:3306)\n"]],
                ],
                'success_conditions_json' => ['required_flags' => ['baseline_compared', 'suspicious_powershell_flagged', 'suspicious_beacon_flagged', 'suspicious_svchost_flagged', 'clean_procs_excluded']],
                'remediation_actions_json' => ['Compare baseline and flag PIDs 4188, 5296, and 6112 while excluding legitimate OS processes.'],
                'hints_json' => ['Hint 1: Open `Memory DFIR`, click `Compare Clean Baseline`, then flag PIDs 4188, 5296, and 6112.'],
            ]
        );

        $template = WorksheetTemplate::updateOrCreate(
            ['lab_version_id' => $version->id],
            [
                'title' => 'LAB-44 Practical Worksheet: Memory and Process Forensics',
                'instructions' => 'Complete the 7-column Process Forensics Table using synthetic memory evidence.',
                'sections_json' => [
                    ['key' => 'observations', 'title' => '1. Process Tree & Network Socket Forensics Table'],
                    ['key' => 'analysis', 'title' => '2. Windows Process Baseline Knowledge'],
                    ['key' => 'evidence', 'title' => '3. Captured Process Tree & Baseline Diff Evidence'],
                    ['key' => 'recommendations', 'title' => '4. Containment & Endpoint Telemetry Recommendations'],
                ],
            ]
        );

        WorksheetQuestion::where('worksheet_template_id', $template->id)->delete();
        $questions = [
            [
                'section_key' => 'observations', 'question_type' => 'table',
                'prompt' => 'Complete the 7-column Memory & Process Forensics Table.',
                'config' => [
                    'columns' => ['Process ID', 'Process name', 'Parent process', 'Associated connection', 'Observation', 'Evidence', 'Conclusion'],
                    'rows' => [
                        ['4188', 'powershell.exe', '', '', '', '', ''],
                        ['5296', 'sim_beacon.exe', '', '', '', '', ''],
                        ['6112', 'svchost.exe', '', '', '', '', ''],
                    ],
                ],
                'answer_key' => ['expected_values' => ['winword', '203.0.113.88', 'public', 'masquerad', 'suspicious']],
                'max_marks' => 8, 'assessment_category' => AssessmentCategory::WORKSHEET->value,
            ],
            [
                'section_key' => 'analysis', 'question_type' => 'mcq',
                'prompt' => 'Which two forensic indicators prove that PID 6112 (`svchost.exe`) is masquerading rather than a legitimate Windows service host?',
                'config' => ['options' => [
                    'It is executing from C:\\Users\\Public\\ instead of C:\\Windows\\System32\\ and its parent process is sim_beacon.exe rather than services.exe.',
                    'Its PID is greater than 1000.',
                    'Legitimate svchost.exe never loads DLL modules.',
                    'Windows only allows one svchost.exe process at a time.',
                ]],
                'answer_key' => ['correct' => 'It is executing from C:\\Users\\Public\\ instead of C:\\Windows\\System32\\ and its parent process is sim_beacon.exe rather than services.exe.'],
                'max_marks' => 7, 'assessment_category' => AssessmentCategory::WORKSHEET->value,
            ],
            [
                'section_key' => 'evidence', 'question_type' => 'evidence_drop',
                'prompt' => 'Drag at least 2 captured Memory Forensics Evidence Cards here.',
                'config' => ['min_items' => 2], 'answer_key' => ['min_items' => 2], 'max_marks' => 10, 'assessment_category' => AssessmentCategory::EVIDENCE->value,
            ],
            [
                'section_key' => 'recommendations', 'question_type' => 'long_text',
                'prompt' => 'Recommend incident containment and endpoint monitoring steps (isolate WS-OPS-07, block 203.0.113.88, enforce Office child-process Attack Surface Reduction rules, maintain clean memory baselines).',
                'config' => ['min_words' => 15, 'placeholder' => 'Recommend isolating host, blocking 203.0.113.88, ASR Office child-process blocks, Sysmon process creation logging...'],
                'answer_key' => ['keywords' => ['isolate', 'baseline', 'parent', 'powershell', 'svchost', 'block', 'sysmon']],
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
            ['category' => 'component', 'key' => 'mem_anomalous_procs_flagged', 'description' => 'Forensic Identification: Compare clean baseline and flag PIDs 4188, 5296, 6112 without false positives.', 'rule' => ['type' => 'simulation_flags_passed', 'namespace' => 'memory_forensics_lab', 'required_flags' => ['baseline_compared', 'suspicious_powershell_flagged', 'suspicious_beacon_flagged', 'suspicious_svchost_flagged', 'clean_procs_excluded']], 'max_marks' => 20],
            ['category' => 'procedure', 'key' => 'mem_workbench_used', 'description' => 'Volatility Workbench: Inspect process tree & sockets in `Memory DFIR`.', 'rule' => ['type' => 'tool_used', 'tools' => ['memory_forensics_lab']], 'max_marks' => 20],
            ['category' => 'procedure', 'key' => 'mem_pstree_reviewed', 'description' => 'CLI Verification: Inspect `/home/trainee/volatility_pstree.txt` in Kali Terminal.', 'rule' => ['type' => 'command_executed', 'patterns' => ['volatility_pstree.txt']], 'max_marks' => 10],
            ['category' => 'evidence', 'key' => 'mem_capture_evidence', 'description' => 'Evidence: Capture at least 3 memory forensics evidence cards.', 'rule' => ['type' => 'min_evidence', 'count' => 3], 'max_marks' => 15],
            ['category' => 'evidence', 'key' => 'mem_attach_evidence', 'description' => 'Evidence: Attach at least 2 evidence cards to Worksheet.', 'rule' => ['type' => 'worksheet_evidence_attached', 'count' => 2], 'max_marks' => 10],
            ['category' => 'worksheet', 'key' => 'mem_worksheet_score', 'description' => 'Worksheet: Accurate 7-column process table & svchost analysis.', 'rule' => ['type' => 'worksheet_category_score', 'category' => 'worksheet'], 'max_marks' => 15],
            ['category' => 'recommendations', 'key' => 'mem_recommendations', 'description' => 'Recommendations: Containment & endpoint telemetry.', 'rule' => ['type' => 'worksheet_category_score', 'category' => 'recommendations'], 'max_marks' => 10],
        ];
        foreach ($criteria as $cIdx => $crit) {
            AssessmentCriterion::create([
                'lab_version_id' => $version->id, 'category' => $crit['category'], 'criterion_key' => $crit['key'],
                'description' => $crit['description'], 'rule_json' => $crit['rule'], 'max_marks' => $crit['max_marks'], 'sort_order' => $cIdx + 1,
            ]);
        }
    }
}
