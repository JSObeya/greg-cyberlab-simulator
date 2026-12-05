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

class Lab45FileMetadataForensicsSeeder extends Seeder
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
            ['lab_code' => 'LAB-45'],
            [
                'course_id' => $course->id, 'lab_type' => 'core_simulator', 'domain_tag' => 'File Metadata & Image Forensics',
                'title' => 'File Metadata and Image Forensics', 'slug' => 'lab-45-file-metadata-and-image-forensics',
                'summary' => 'Examine fictional photographs, PDF documents, and OOXML files in an ExifTool-style forensic workstation; compare file extensions against magic-byte signatures, detect inconsistent timestamps, and strip non-essential metadata on a virtual copy while preserving original evidence hashes.',
                'difficulty' => 'Intermediate', 'estimated_minutes' => 55, 'max_score' => 100, 'competency_threshold' => 75, 'is_published' => true, 'sort_order' => 45,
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
            ['status' => 'published', 'changelog' => 'Initial production release of LAB-45: File Metadata and Image Forensics.', 'default_time_limit_minutes' => 55, 'published_at' => now(), 'created_by' => $admin?->id]
        );

        $initialNodes = [
            ['node_uid' => 'dfir-45', 'component_key' => 'forensic_workstation', 'label' => 'ExifTool Metadata Workstation', 'x' => 100, 'y' => 170, 'config' => ['ip_address' => '192.0.2.15', 'write_blocker' => true, 'status' => 'online']],
            ['node_uid' => 'files-45', 'component_key' => 'files_folders', 'label' => 'Bundled Synthetic Evidence (3 Files)', 'x' => 450, 'y' => 170, 'config' => ['classification' => 'Forensic Evidence', 'status' => 'warning']],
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
                'brief_markdown' => "### FILE METADATA, MAGIC SIGNATURES & SAFE COPY SANITIZATION\nUses strictly synthetic personal data and fictional coordinates.\n\n**Tasks:**\n1. Open **`Metadata DFIR`** in the Bottom Tool Dock and inspect all 3 bundled evidence artifacts (`EV-IMG-4501` JPEG photo, `EV-DOC-4502` mismatched `.pdf` with ZIP magic bytes `50 4B 03 04`, and `EV-OFF-4503` DOCX draft).\n2. Compare extensions vs true file signatures and note the timestamp anomaly (`ModifyDate` precedes `DateTimeOriginal`).\n3. Click **`Sanitize Virtual Copy (Preserve Original Hash)`** to remove GPS/Camera/Author EXIF from `site_badge_photo_clean.jpg` while verifying original `EV-IMG-4501` SHA-256 remains intact.\n4. Capture Evidence Cards and complete the 7-column worksheet (`Evidence ID | Filename | Detected type | Metadata | Anomaly | Interpretation | Integrity hash`).",
                'learning_objectives_json' => [
                    'Inspect EXIF, PDF, and OOXML metadata and compare extensions against magic-byte file signatures.',
                    'Identify timestamp inconsistencies and distinguish metadata indicators from unverified attribution claims.',
                    'Sanitize non-essential metadata on a working copy while preserving chain-of-custody SHA-256 hashes on original evidence.',
                ],
                'required_equipment_json' => ['ExifTool Metadata Workstation', 'Bundled Synthetic Evidence'],
                'required_tools_json' => ['metadata_forensics_lab'],
                'guided_steps_json' => [
                    ['step' => 1, 'title' => 'Inspect All 3 Synthetic Evidence Files', 'detail' => 'Open `Metadata DFIR` and drag/click `EV-IMG-4501`, `EV-DOC-4502`, and `EV-OFF-4503` into the ExifTool inspector.'],
                    ['step' => 2, 'title' => 'Sanitize Virtual Copy While Preserving Original', 'detail' => 'Click `Sanitize Virtual Copy` and confirm original SHA-256 hash is unchanged while clean copy has GPS/Author stripped.'],
                    ['step' => 3, 'title' => 'Complete 7-Column Worksheet & Submit', 'detail' => 'Attach 2+ Evidence Cards, fill the 7-column table, answer the metadata reliability MCQ, and submit.'],
                ],
                'expected_actions_json' => ['photo_inspected', 'mismatched_pdf_inspected', 'docx_inspected', 'sanitized_copy_created', 'original_hash_preserved'],
                'valid_transitions_json' => ['metadata_inspected_and_copy_sanitized'],
                'simulated_data_json' => [
                    'initial_simulation_flags' => [
                        'metadata_forensics_lab' => [
                            'inspected_files' => [], 'sanitized_copy_created' => false, 'original_hash_preserved' => true,
                            'photo_inspected' => false, 'mismatched_pdf_inspected' => false, 'docx_inspected' => false,
                        ],
                    ],
                    'initial_edges' => [['id' => 'e45-1', 'source' => 'dfir-45', 'target' => 'files-45', 'cable_type' => 'ethernet', 'animated' => true]],
                    'initial_firewall_rules' => [],
                    'logs' => [['timestamp' => '2026-12-04 16:50:00', 'source' => 'dfir-45', 'severity' => 'INFO', 'message' => 'Write-blocker active: 3 bundled synthetic artifacts hashed and ready for ExifTool inspection.']],
                    'files' => [['path' => '/home/trainee/evidence_manifest.sha256', 'size' => '320 B', 'permissions' => '-rw-r--r--', 'content' => "FORENSIC EVIDENCE MANIFEST (SYNTHETIC)\nEV-IMG-4501 site_badge_photo.jpg -> JPEG FF D8 FF E1 (Timestamp anomaly + GPS)\nEV-DOC-4502 quarterly_report.pdf -> MISMATCH 50 4B 03 04 (ZIP)\nEV-OFF-4503 vendor_draft.docx -> OOXML internal author metadata\n"]],
                ],
                'success_conditions_json' => ['required_flags' => ['photo_inspected', 'mismatched_pdf_inspected', 'docx_inspected', 'sanitized_copy_created', 'original_hash_preserved']],
                'remediation_actions_json' => ['Inspect all 3 artifacts and produce a sanitized virtual copy while preserving original evidence integrity.'],
                'hints_json' => ['Hint 1: Open `Metadata DFIR`, inspect all 3 evidence files (`EV-IMG-4501`, `EV-DOC-4502`, `EV-OFF-4503`), then click `Sanitize Virtual Copy`.'],
            ]
        );

        $template = WorksheetTemplate::updateOrCreate(
            ['lab_version_id' => $version->id],
            [
                'title' => 'LAB-45 Practical Worksheet: File Metadata & Image Forensics',
                'instructions' => 'Complete the 7-column Metadata Forensics Table, distinguish evidence from assumptions, attach evidence, and submit.',
                'sections_json' => [
                    ['key' => 'observations', 'title' => '1. Metadata, Magic Bytes & Hash Integrity Table'],
                    ['key' => 'analysis', 'title' => '2. Forensic Interpretation & Chain of Custody'],
                    ['key' => 'evidence', 'title' => '3. ExifTool & Sanitized Copy Evidence'],
                    ['key' => 'recommendations', 'title' => '4. Metadata Hygiene & Forensic Handling Recommendations'],
                ],
            ]
        );

        WorksheetQuestion::where('worksheet_template_id', $template->id)->delete();
        $questions = [
            [
                'section_key' => 'observations', 'question_type' => 'table',
                'prompt' => 'Complete the 7-column File Metadata Forensics Table.',
                'config' => [
                    'columns' => ['Evidence ID', 'Filename', 'Detected type', 'Metadata', 'Anomaly', 'Interpretation', 'Integrity hash'],
                    'rows' => [
                        ['EV-IMG-4501', 'site_badge_photo.jpg', '', '', '', '', ''],
                        ['EV-DOC-4502', 'quarterly_report.pdf', '', '', '', '', ''],
                        ['EV-OFF-4503', 'vendor_draft.docx', '', '', '', '', ''],
                    ],
                ],
                'answer_key' => ['expected_values' => ['jpeg', 'zip', 'timestamp', 'mismatch', 'sha']],
                'max_marks' => 8, 'assessment_category' => AssessmentCategory::WORKSHEET->value,
            ],
            [
                'section_key' => 'analysis', 'question_type' => 'mcq',
                'prompt' => 'Why must a forensic analyst strip sensitive metadata only on a working copy and never modify the original acquired evidence file?',
                'config' => ['options' => [
                    'Altering the original file invalidates its cryptographic SHA-256 chain-of-custody hash and compromises evidentiary admissibility.',
                    'Original files cannot be read by ExifTool.',
                    'Stripping metadata encrypts the entire workstation hard drive.',
                    'Copies always have the exact same SHA-256 hash even after bytes are removed.',
                ]],
                'answer_key' => ['correct' => 'Altering the original file invalidates its cryptographic SHA-256 chain-of-custody hash and compromises evidentiary admissibility.'],
                'max_marks' => 7, 'assessment_category' => AssessmentCategory::WORKSHEET->value,
            ],
            [
                'section_key' => 'evidence', 'question_type' => 'evidence_drop',
                'prompt' => 'Drag at least 2 captured ExifTool & Sanitized Copy Evidence Cards here.',
                'config' => ['min_items' => 2], 'answer_key' => ['min_items' => 2], 'max_marks' => 10, 'assessment_category' => AssessmentCategory::EVIDENCE->value,
            ],
            [
                'section_key' => 'recommendations', 'question_type' => 'long_text',
                'prompt' => 'Recommend organizational metadata sanitization policies before external publication and forensic verification practices (magic-byte checks, SHA-256 hashing, corroborating timestamps).',
                'config' => ['min_words' => 15, 'placeholder' => 'Recommend stripping EXIF/GPS before public release, validating magic bytes, preserving SHA-256 originals, corroborating metadata...'],
                'answer_key' => ['keywords' => ['metadata', 'exif', 'hash', 'magic', 'copy', 'timestamp', 'corroborat']],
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
            ['category' => 'component', 'key' => 'meta_inspected_and_sanitized', 'description' => 'Forensic Inspection & Sanitization: Inspect all 3 files and create sanitized copy preserving original hash.', 'rule' => ['type' => 'simulation_flags_passed', 'namespace' => 'metadata_forensics_lab', 'required_flags' => ['photo_inspected', 'mismatched_pdf_inspected', 'docx_inspected', 'sanitized_copy_created', 'original_hash_preserved']], 'max_marks' => 20],
            ['category' => 'procedure', 'key' => 'meta_tool_used', 'description' => 'ExifTool Inspector: Examine metadata & magic bytes in `Metadata DFIR`.', 'rule' => ['type' => 'tool_used', 'tools' => ['metadata_forensics_lab']], 'max_marks' => 20],
            ['category' => 'procedure', 'key' => 'meta_manifest_reviewed', 'description' => 'Hash Manifest: Review `/home/trainee/evidence_manifest.sha256` in Kali Terminal.', 'rule' => ['type' => 'command_executed', 'patterns' => ['evidence_manifest.sha256']], 'max_marks' => 10],
            ['category' => 'evidence', 'key' => 'meta_capture_evidence', 'description' => 'Evidence: Capture at least 3 metadata & hash evidence cards.', 'rule' => ['type' => 'min_evidence', 'count' => 3], 'max_marks' => 15],
            ['category' => 'evidence', 'key' => 'meta_attach_evidence', 'description' => 'Evidence: Attach at least 2 evidence cards to Worksheet.', 'rule' => ['type' => 'worksheet_evidence_attached', 'count' => 2], 'max_marks' => 10],
            ['category' => 'worksheet', 'key' => 'meta_worksheet_score', 'description' => 'Worksheet: Accurate 7-column table & chain-of-custody concept.', 'rule' => ['type' => 'worksheet_category_score', 'category' => 'worksheet'], 'max_marks' => 15],
            ['category' => 'recommendations', 'key' => 'meta_recommendations', 'description' => 'Recommendations: Metadata hygiene & forensic handling.', 'rule' => ['type' => 'worksheet_category_score', 'category' => 'recommendations'], 'max_marks' => 10],
        ];
        foreach ($criteria as $cIdx => $crit) {
            AssessmentCriterion::create([
                'lab_version_id' => $version->id, 'category' => $crit['category'], 'criterion_key' => $crit['key'],
                'description' => $crit['description'], 'rule_json' => $crit['rule'], 'max_marks' => $crit['max_marks'], 'sort_order' => $cIdx + 1,
            ]);
        }
    }
}
