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

class Lab46SteganographyDetectionSeeder extends Seeder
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
            ['lab_code' => 'LAB-46'],
            [
                'course_id' => $course->id, 'lab_type' => 'core_simulator', 'domain_tag' => 'Steganography & Hidden Data Detection',
                'title' => 'Steganography and Hidden Data Detection', 'slug' => 'lab-46-steganography-and-hidden-data-detection',
                'summary' => 'Perform defensive hidden-data detection on predefined harmless sample images and text files using file-size comparison, metadata review, hexadecimal tail inspection, and CyberChef decoding to recover a harmless training message while contrasting encoding, encryption, and steganography.',
                'difficulty' => 'Intermediate', 'estimated_minutes' => 55, 'max_score' => 100, 'competency_threshold' => 75, 'is_published' => true, 'sort_order' => 46,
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
            ['status' => 'published', 'changelog' => 'Initial production release of LAB-46: Steganography and Hidden Data Detection.', 'default_time_limit_minutes' => 55, 'published_at' => now(), 'created_by' => $admin?->id]
        );

        $initialNodes = [
            ['node_uid' => 'dfir-46', 'component_key' => 'forensic_workstation', 'label' => 'Stego & Hex Forensic Workstation', 'x' => 100, 'y' => 170, 'config' => ['ip_address' => '192.0.2.15', 'status' => 'online']],
            ['node_uid' => 'samples-46', 'component_key' => 'files_folders', 'label' => 'Prepared Safe Samples (PNG/TXT)', 'x' => 450, 'y' => 170, 'config' => ['classification' => 'Harmless Training', 'status' => 'warning']],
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
                'brief_markdown' => "### DEFENSIVE STEGANOGRAPHY & HIDDEN DATA DETECTION (SAFE SAMPLES ONLY)\nNever implements covert exfiltration or executable payload concealment.\n\n**Tasks:**\n1. Open **`Stego DFIR`** in the Bottom Tool Dock.\n2. Run **Compare File Sizes** (`clean_baseline.png` 14,830 B vs `training_badge.png` 14,892 B), **Inspect Hex Tail** (trailing bytes after PNG `IEND`), and **Check Metadata**.\n3. Decode the trailing Base64 string `R1JFRy1UUkFJTklORy1WRVJJRklFRC0yMDI2` (via integrated **CyberChef** or Hex Inspector) to recover the harmless training string `GREG-TRAINING-VERIFIED-2026` and submit it in the recovery verifier.\n4. Capture Evidence Cards and complete the 6-column worksheet (`File | Inspection method | Observed anomaly | Recovered training content | Supporting evidence | Conclusion`).",
                'learning_objectives_json' => [
                    'Detect hidden appended data via file-size comparison, PNG IEND hex inspection, and metadata review.',
                    'Recover harmless instructor-provided training messages using CyberChef safely.',
                    'Clearly distinguish encoding (representation), encryption (confidentiality via key), and steganography (concealing existence).',
                ],
                'required_equipment_json' => ['Stego & Hex Forensic Workstation', 'Prepared Safe Samples'],
                'required_tools_json' => ['stego_forensics_lab'],
                'guided_steps_json' => [
                    ['step' => 1, 'title' => 'Compare File Sizes & Metadata', 'detail' => 'Open `Stego DFIR` and run Size Comparison, Metadata Check, and Hex Tail Inspection on `training_badge.png`.'],
                    ['step' => 2, 'title' => 'Decode & Verify Training Message', 'detail' => 'Decode `R1JFRy1UUkFJTklORy1WRVJJRklFRC0yMDI2` -> `GREG-TRAINING-VERIFIED-2026` and verify recovery.'],
                    ['step' => 3, 'title' => 'Complete 6-Column Worksheet & Submit', 'detail' => 'Attach 2+ Evidence Cards, complete the 6-column table, answer the encoding/encryption/steganography MCQ, and submit.'],
                ],
                'expected_actions_json' => ['size_compared', 'hex_inspected', 'metadata_checked', 'training_message_recovered'],
                'valid_transitions_json' => ['hidden_training_message_detected_and_recovered'],
                'simulated_data_json' => [
                    'initial_simulation_flags' => [
                        'stego_forensics_lab' => [
                            'size_compared' => false, 'hex_inspected' => false, 'metadata_checked' => false, 'training_message_recovered' => false,
                        ],
                    ],
                    'initial_edges' => [['id' => 'e46-1', 'source' => 'dfir-46', 'target' => 'samples-46', 'cable_type' => 'ethernet', 'animated' => true]],
                    'initial_firewall_rules' => [],
                    'logs' => [['timestamp' => '2026-12-04 17:02:00', 'source' => 'dfir-46', 'severity' => 'WARN', 'message' => 'training_badge.png has +62 unexpected trailing bytes after PNG IEND marker.']],
                    'files' => [['path' => '/home/trainee/stego_notes.txt', 'size' => '280 B', 'permissions' => '-rw-r--r--', 'content' => "SAFE STEGANOGRAPHY SAMPLES\nclean_baseline.png: 14830 bytes\ntraining_badge.png: 14892 bytes (+62 B after PNG IEND)\nEncoded trailing payload: R1JFRy1UUkFJTklORy1WRVJJRklFRC0yMDI2\n"]],
                ],
                'success_conditions_json' => ['required_flags' => ['size_compared', 'hex_inspected', 'metadata_checked', 'training_message_recovered']],
                'remediation_actions_json' => ['Compare file sizes, inspect hex & metadata, and recover GREG-TRAINING-VERIFIED-2026.'],
                'hints_json' => ['Hint 1: Open `Stego DFIR`, run Size Comparison, Hex Tail Inspection, Metadata Check, then verify recovered text `GREG-TRAINING-VERIFIED-2026`.'],
            ]
        );

        $template = WorksheetTemplate::updateOrCreate(
            ['lab_version_id' => $version->id],
            [
                'title' => 'LAB-46 Practical Worksheet: Steganography & Hidden Data Detection',
                'instructions' => 'Complete the 6-column Steganography Investigation Table, distinguish encoding/encryption/steganography, attach evidence, and submit.',
                'sections_json' => [
                    ['key' => 'observations', 'title' => '1. Hidden Data Forensic Inspection Table'],
                    ['key' => 'analysis', 'title' => '2. Encoding vs Encryption vs Steganography'],
                    ['key' => 'evidence', 'title' => '3. Hex Dump & Recovered Training Content Evidence'],
                    ['key' => 'recommendations', 'title' => '4. Defensive DLP & Content Inspection Recommendations'],
                ],
            ]
        );

        WorksheetQuestion::where('worksheet_template_id', $template->id)->delete();
        $questions = [
            [
                'section_key' => 'observations', 'question_type' => 'table',
                'prompt' => 'Complete the 6-column Steganography Detection Table.',
                'config' => [
                    'columns' => ['File', 'Inspection method', 'Observed anomaly', 'Recovered training content', 'Supporting evidence', 'Conclusion'],
                    'rows' => [
                        ['training_badge.png', '', '', '', '', ''],
                        ['notice.txt', '', '', '', '', ''],
                    ],
                ],
                'answer_key' => ['expected_values' => ['iend', 'hex', 'greg-training-verified-2026', 'base64', 'trailing']],
                'max_marks' => 8, 'assessment_category' => AssessmentCategory::WORKSHEET->value,
            ],
            [
                'section_key' => 'analysis', 'question_type' => 'mcq',
                'prompt' => 'What accurately distinguishes Encoding, Encryption, and Steganography?',
                'config' => ['options' => [
                    'Encoding transforms data format reversibly without a secret key; Encryption protects confidentiality using a cryptographic key; Steganography hides the existence of data inside a carrier file.',
                    'Encoding and Encryption provide identical cryptographic secrecy.',
                    'Steganography makes files smaller than their clean baseline.',
                    'Base64 is an unbreakable encryption algorithm.',
                ]],
                'answer_key' => ['correct' => 'Encoding transforms data format reversibly without a secret key; Encryption protects confidentiality using a cryptographic key; Steganography hides the existence of data inside a carrier file.'],
                'max_marks' => 7, 'assessment_category' => AssessmentCategory::WORKSHEET->value,
            ],
            [
                'section_key' => 'evidence', 'question_type' => 'evidence_drop',
                'prompt' => 'Drag at least 2 captured Hex Tail & Recovered Message Evidence Cards here.',
                'config' => ['min_items' => 2], 'answer_key' => ['min_items' => 2], 'max_marks' => 10, 'assessment_category' => AssessmentCategory::EVIDENCE->value,
            ],
            [
                'section_key' => 'recommendations', 'question_type' => 'long_text',
                'prompt' => 'Recommend defensive controls against hidden data channels (file-structure validation, re-encoding/CDR of untrusted images, egress DLP monitoring, and analyst hex/CyberChef triage).',
                'config' => ['min_words' => 15, 'placeholder' => 'Recommend Content Disarm & Reconstruction (CDR), EOF/IEND validation, egress DLP, and hex/CyberChef triage...'],
                'answer_key' => ['keywords' => ['steganography', 'encoding', 'encryption', 'iend', 'dlp', 'cdr', 'cyberchef']],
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
            ['category' => 'component', 'key' => 'stego_all_inspected_and_recovered', 'description' => 'Hidden Data Detection: Compare file sizes, inspect hex & metadata, and recover harmless training string.', 'rule' => ['type' => 'simulation_flags_passed', 'namespace' => 'stego_forensics_lab', 'required_flags' => ['size_compared', 'hex_inspected', 'metadata_checked', 'training_message_recovered']], 'max_marks' => 20],
            ['category' => 'procedure', 'key' => 'stego_tool_used', 'description' => 'Forensic Workbench: Use `Stego DFIR` size/hex/metadata analyzers.', 'rule' => ['type' => 'tool_used', 'tools' => ['stego_forensics_lab']], 'max_marks' => 20],
            ['category' => 'procedure', 'key' => 'stego_notes_reviewed', 'description' => 'Notes Review: Inspect `/home/trainee/stego_notes.txt` in Kali Terminal.', 'rule' => ['type' => 'command_executed', 'patterns' => ['stego_notes.txt']], 'max_marks' => 10],
            ['category' => 'evidence', 'key' => 'stego_capture_evidence', 'description' => 'Evidence: Capture at least 3 stego hex & recovery evidence cards.', 'rule' => ['type' => 'min_evidence', 'count' => 3], 'max_marks' => 15],
            ['category' => 'evidence', 'key' => 'stego_attach_evidence', 'description' => 'Evidence: Attach at least 2 evidence cards to Worksheet.', 'rule' => ['type' => 'worksheet_evidence_attached', 'count' => 2], 'max_marks' => 10],
            ['category' => 'worksheet', 'key' => 'stego_worksheet_score', 'description' => 'Worksheet: Accurate 6-column table & encoding/encryption/steganography distinction.', 'rule' => ['type' => 'worksheet_category_score', 'category' => 'worksheet'], 'max_marks' => 15],
            ['category' => 'recommendations', 'key' => 'stego_recommendations', 'description' => 'Recommendations: Defensive DLP & CDR inspection controls.', 'rule' => ['type' => 'worksheet_category_score', 'category' => 'recommendations'], 'max_marks' => 10],
        ];
        foreach ($criteria as $cIdx => $crit) {
            AssessmentCriterion::create([
                'lab_version_id' => $version->id, 'category' => $crit['category'], 'criterion_key' => $crit['key'],
                'description' => $crit['description'], 'rule_json' => $crit['rule'], 'max_marks' => $crit['max_marks'], 'sort_order' => $cIdx + 1,
            ]);
        }
    }
}
