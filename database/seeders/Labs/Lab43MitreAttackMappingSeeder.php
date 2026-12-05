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

class Lab43MitreAttackMappingSeeder extends Seeder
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
            ['lab_code' => 'LAB-43'],
            [
                'course_id' => $course->id, 'lab_type' => 'core_simulator', 'domain_tag' => 'MITRE ATT&CK Defensive Mapping',
                'title' => 'MITRE ATT&CK Defensive Mapping', 'slug' => 'lab-43-mitre-attack-defensive-mapping',
                'summary' => 'Map synthetic incident timeline events to a locally stored, versioned MITRE ATT&CK Enterprise v16 defensive subset (preserving MITRE attribution); drag technique cards onto timeline events, evaluate monitoring coverage gaps via heatmap, and select defensive controls (zero executable attacks).',
                'difficulty' => 'Intermediate', 'estimated_minutes' => 60, 'max_score' => 100, 'competency_threshold' => 75, 'is_published' => true, 'sort_order' => 43,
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
            ['status' => 'published', 'changelog' => 'Initial production release of LAB-43: MITRE ATT&CK Defensive Mapping.', 'default_time_limit_minutes' => 60, 'published_at' => now(), 'created_by' => $admin?->id]
        );

        $initialNodes = [
            ['node_uid' => 'mitre-43', 'component_key' => 'mitre_matrix_node', 'label' => 'MITRE ATT&CK v16 Matrix & Heatmap', 'x' => 90, 'y' => 170, 'config' => ['kb_version' => 'ATT&CK v16 Subset', 'status' => 'online']],
            ['node_uid' => 'siem-43', 'component_key' => 'siem_server', 'label' => 'Synthetic Incident Event Timeline', 'x' => 390, 'y' => 170, 'config' => ['ip_address' => '198.51.100.55', 'status' => 'alert']],
            ['node_uid' => 'ws-43', 'component_key' => 'windows_workstation', 'label' => 'Monitored Endpoint Telemetry', 'x' => 690, 'y' => 170, 'config' => ['ip_address' => '192.0.2.48', 'status' => 'warning']],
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
                'brief_markdown' => "### DEFENSIVE MITRE ATT&CK® MAPPING & DETECTION COVERAGE HEATMAP\n*Attribution: Uses a locally stored, versioned defensive subset of MITRE ATT&CK® Enterprise v16 (© The MITRE Corporation, Apache 2.0 / ATT&CK Terms of Use). Zero executable attack procedures or live adversary emulation.*\n\n**Incident Timeline Events (`INC-2026-4301`):**\n- **`EVT-1`:** Employee opened fictional invoice attachment from spoofed vendor email -> Map **`T1566.001`** (Initial Access: Spearphishing Attachment).\n- **`EVT-2`:** Office process spawned encoded PowerShell command line -> Map **`T1059.001`** (Execution: PowerShell).\n- **`EVT-3`:** Added `HKCU\\Software\\Microsoft\\Windows\\CurrentVersion\\Run\\UpdaterSim` -> Map **`T1547.001`** (Persistence: Registry Run Keys).\n- **`EVT-4`:** Periodic TXT DNS queries to `sync-beacon.invalid` -> Map **`T1071.004`** (Command and Control: DNS).\n\nOpen **`MITRE ATT&CK`**, drag each technique card onto its matching event, activate defensive controls to close heatmap gaps, capture Evidence Cards, and complete the 7-column worksheet (`Observed behaviour | Supporting evidence | Tactic | Technique | Confidence | Detection opportunity | Mitigation`).",
                'learning_objectives_json' => [
                    'Associate observed security telemetry accurately with MITRE ATT&CK tactics and sub-techniques.',
                    'Identify detection monitoring gaps using a defensive coverage heatmap.',
                    'Recommend concrete, evidence-based mitigations and log collection improvements.',
                ],
                'required_equipment_json' => ['MITRE ATT&CK v16 Matrix', 'Synthetic Incident Timeline', 'Monitored Endpoint Telemetry'],
                'required_tools_json' => ['mitre_attack_lab'],
                'guided_steps_json' => [
                    ['step' => 1, 'title' => 'Inspect Incident Timeline & Attribution', 'detail' => 'Open `MITRE ATT&CK` and inspect the 4 synthetic timeline events (`EVT-1`..`EVT-4`).'],
                    ['step' => 2, 'title' => 'Drag Technique Cards onto Timeline Events', 'detail' => 'Map `EVT-1 -> T1566.001`, `EVT-2 -> T1059.001`, `EVT-3 -> T1547.001`, `EVT-4 -> T1071.004`.'],
                    ['step' => 3, 'title' => 'Close Heatmap Coverage Gaps & Submit', 'detail' => 'Enable defensive controls (`M1049`, `M1042`, `M1024`, `M1031`), capture Evidence Cards, complete the 7-column worksheet, and submit.'],
                ],
                'expected_actions_json' => ['ev1_mapped', 'ev2_mapped', 'ev3_mapped', 'ev4_mapped', 'gaps_addressed'],
                'valid_transitions_json' => ['mitre_techniques_mapped_and_heatmap_covered'],
                'simulated_data_json' => [
                    'initial_simulation_flags' => [
                        'mitre_attack_lab' => [
                            'mappings' => [], 'controls_selected' => [],
                            'ev1_mapped' => false, 'ev2_mapped' => false, 'ev3_mapped' => false, 'ev4_mapped' => false, 'gaps_addressed' => false,
                        ],
                    ],
                    'initial_edges' => [
                        ['id' => 'e43-1', 'source' => 'mitre-43', 'target' => 'siem-43', 'cable_type' => 'ethernet', 'animated' => true],
                        ['id' => 'e43-2', 'source' => 'siem-43', 'target' => 'ws-43', 'cable_type' => 'ethernet', 'animated' => true],
                    ],
                    'initial_firewall_rules' => [],
                    'logs' => [['timestamp' => '2026-12-04 16:30:00', 'source' => 'siem-43', 'severity' => 'ALERT', 'message' => 'INC-2026-4301: 4-stage incident chain observed across Email, PowerShell, Registry Run Key, and DNS.']],
                    'files' => [['path' => '/home/trainee/mitre_incident_log.txt', 'size' => '410 B', 'permissions' => '-rw-r--r--', 'content' => "INC-2026-4301 TIMELINE (DEFENSIVE MAPPING)\nEVT-1: Spoofed email attachment invoice_sim.docm opened\nEVT-2: powershell.exe -EncodedCommand (synthetic harmless test)\nEVT-3: Registry Run key UpdaterSim added under HKCU\nEVT-4: Periodic DNS TXT queries to sync-beacon.invalid\n"]],
                ],
                'success_conditions_json' => ['required_flags' => ['ev1_mapped', 'ev2_mapped', 'ev3_mapped', 'ev4_mapped', 'gaps_addressed']],
                'remediation_actions_json' => ['Map all 4 observed behaviours to ATT&CK techniques and select defensive monitoring controls.'],
                'hints_json' => ['Hint 1: Open `MITRE ATT&CK` and map EVT-1=T1566.001, EVT-2=T1059.001, EVT-3=T1547.001, EVT-4=T1071.004, then toggle the 4 defensive controls ON.'],
            ]
        );

        $template = WorksheetTemplate::updateOrCreate(
            ['lab_version_id' => $version->id],
            [
                'title' => 'LAB-43 Practical Worksheet: MITRE ATT&CK Defensive Mapping',
                'instructions' => 'Complete the 7-column ATT&CK Defensive Mapping Table, justify mappings with evidence, attach evidence, and submit.',
                'sections_json' => [
                    ['key' => 'observations', 'title' => '1. ATT&CK Evidence-Based Mapping Matrix'],
                    ['key' => 'analysis', 'title' => '2. Detection Engineering & Gap Analysis'],
                    ['key' => 'evidence', 'title' => '3. Mapped Matrix & Coverage Heatmap Evidence'],
                    ['key' => 'recommendations', 'title' => '4. Detection Coverage & Telemetry Recommendations'],
                ],
            ]
        );

        WorksheetQuestion::where('worksheet_template_id', $template->id)->delete();
        $questions = [
            [
                'section_key' => 'observations', 'question_type' => 'table',
                'prompt' => 'Complete the 7-column MITRE ATT&CK Defensive Mapping Table.',
                'config' => [
                    'columns' => ['Observed behaviour', 'Supporting evidence', 'Tactic', 'Technique', 'Confidence', 'Detection opportunity', 'Mitigation'],
                    'rows' => [
                        ['Opened invoice attachment', '', 'Initial Access', '', '', '', ''],
                        ['Spawned PowerShell script', '', 'Execution', '', '', '', ''],
                        ['Created HKCU Run key', '', 'Persistence', '', '', '', ''],
                        ['Periodic DNS TXT queries', '', 'Command and Control', '', '', '', ''],
                    ],
                ],
                'answer_key' => ['expected_values' => ['t1566.001', 't1059.001', 't1547.001', 't1071.004', 'script']],
                'max_marks' => 8, 'assessment_category' => AssessmentCategory::WORKSHEET->value,
            ],
            [
                'section_key' => 'analysis', 'question_type' => 'mcq',
                'prompt' => 'What is the primary defensive value of a MITRE ATT&CK coverage heatmap for a Security Operations Centre (SOC)?',
                'config' => ['options' => [
                    'It highlights which observed adversary techniques have active telemetry/detection rules and where monitoring blind spots require engineering investment.',
                    'It automatically patches operating system kernels.',
                    'It replaces firewall policies on perimeter routers.',
                    'It executes live offensive exploits against production networks.',
                ]],
                'answer_key' => ['correct' => 'It highlights which observed adversary techniques have active telemetry/detection rules and where monitoring blind spots require engineering investment.'],
                'max_marks' => 7, 'assessment_category' => AssessmentCategory::WORKSHEET->value,
            ],
            [
                'section_key' => 'evidence', 'question_type' => 'evidence_drop',
                'prompt' => 'Drag at least 2 captured ATT&CK Matrix & Coverage Heatmap Evidence Cards here.',
                'config' => ['min_items' => 2], 'answer_key' => ['min_items' => 2], 'max_marks' => 10, 'assessment_category' => AssessmentCategory::EVIDENCE->value,
            ],
            [
                'section_key' => 'recommendations', 'question_type' => 'long_text',
                'prompt' => 'Recommend detection engineering priorities (PowerShell Script Block Logging, Sysmon process/registry telemetry, DNS query analytics, and periodic ATT&CK coverage reviews).',
                'config' => ['min_words' => 15, 'placeholder' => 'Recommend Script Block Logging (4104), Sysmon Registry/Process rules, DNS analytics, and quarterly ATT&CK heatmap gap reviews...'],
                'answer_key' => ['keywords' => ['mitre', 'telemetry', 'powershell', 'registry', 'dns', 'detection', 'gap']],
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
            ['category' => 'component', 'key' => 'mitre_all_mapped_and_covered', 'description' => 'ATT&CK Mapping & Coverage: Map all 4 timeline events and activate defensive coverage controls.', 'rule' => ['type' => 'simulation_flags_passed', 'namespace' => 'mitre_attack_lab', 'required_flags' => ['ev1_mapped', 'ev2_mapped', 'ev3_mapped', 'ev4_mapped', 'gaps_addressed']], 'max_marks' => 20],
            ['category' => 'procedure', 'key' => 'mitre_matrix_used', 'description' => 'Matrix Tool: Map techniques & inspect coverage heatmap in `MITRE ATT&CK`.', 'rule' => ['type' => 'tool_used', 'tools' => ['mitre_attack_lab']], 'max_marks' => 20],
            ['category' => 'procedure', 'key' => 'mitre_log_reviewed', 'description' => 'Evidence Audit: Review `/home/trainee/mitre_incident_log.txt` in Kali Terminal.', 'rule' => ['type' => 'command_executed', 'patterns' => ['mitre_incident_log.txt']], 'max_marks' => 10],
            ['category' => 'evidence', 'key' => 'mitre_capture_evidence', 'description' => 'Evidence: Capture at least 3 ATT&CK mapping & heatmap evidence cards.', 'rule' => ['type' => 'min_evidence', 'count' => 3], 'max_marks' => 15],
            ['category' => 'evidence', 'key' => 'mitre_attach_evidence', 'description' => 'Evidence: Attach at least 2 evidence cards to Worksheet.', 'rule' => ['type' => 'worksheet_evidence_attached', 'count' => 2], 'max_marks' => 10],
            ['category' => 'worksheet', 'key' => 'mitre_worksheet_score', 'description' => 'Worksheet: Accurate 7-column ATT&CK mapping table & heatmap concept.', 'rule' => ['type' => 'worksheet_category_score', 'category' => 'worksheet'], 'max_marks' => 15],
            ['category' => 'recommendations', 'key' => 'mitre_recommendations', 'description' => 'Recommendations: Evidence-based detection engineering strategy.', 'rule' => ['type' => 'worksheet_category_score', 'category' => 'recommendations'], 'max_marks' => 10],
        ];
        foreach ($criteria as $cIdx => $crit) {
            AssessmentCriterion::create([
                'lab_version_id' => $version->id, 'category' => $crit['category'], 'criterion_key' => $crit['key'],
                'description' => $crit['description'], 'rule_json' => $crit['rule'], 'max_marks' => $crit['max_marks'], 'sort_order' => $cIdx + 1,
            ]);
        }
    }
}
