<?php

namespace Database\Seeders;

use App\Models\AssessmentCriterion;
use App\Models\Cohort;
use App\Models\CohortLaboratoryAssignment;
use App\Models\Course;
use App\Models\CyberChefExercise;
use App\Models\Laboratory;
use App\Models\LabScenario;
use App\Models\LabVersion;
use App\Models\User;
use App\Models\WorksheetQuestion;
use App\Models\WorksheetTemplate;
use App\Services\CyberChef\CyberChefEngine;
use App\Services\CyberChef\CyberChefSampleGenerator;
use Database\Seeders\CyberChef\CyberChefExercisesPartOne;
use Database\Seeders\CyberChef\CyberChefExercisesPartTwo;
use Illuminate\Database\Seeder;

class CyberChefCurriculumSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', 'superadmin@gregicthub.test')->first();
        $course = Course::firstOrCreate(
            ['code' => 'CYB-CC-201'],
            [
                'title' => 'CyberChef Practical Data Analysis & Digital Forensics Lab',
                'description' => '15 hands-on CyberChef practical exercises covering encoding, cryptographic hashing, file integrity, AES-256-GCM symmetric encryption, XOR analysis, regex log extraction, UTC timeline normalization, file magic-byte signatures, email forensics, and multi-stage data pipelines.',
                'level' => 'Foundation to Advanced',
                'duration_weeks' => 4,
                'is_active' => true,
                'created_by' => $admin?->id,
            ]
        );

        $cohort = Cohort::where('code', 'GCH-2026-ALPHA')->first();

        $sampleGenerator = app(CyberChefSampleGenerator::class);
        $engine = app(CyberChefEngine::class);
        $samples = $sampleGenerator->ensureSamplesExist();

        $exercises = array_merge(
            CyberChefExercisesPartOne::definitions($samples, $engine),
            CyberChefExercisesPartTwo::definitions($samples, $engine)
        );

        foreach ($exercises as $idx => $def) {
            $lab = Laboratory::updateOrCreate(
                ['lab_code' => $def['exercise_code']],
                [
                    'course_id' => $course->id,
                    'lab_type' => 'cyberchef',
                    'domain_tag' => $def['category'],
                    'title' => $def['title'],
                    'slug' => $def['slug'],
                    'summary' => $def['summary'],
                    'difficulty' => $def['difficulty'],
                    'estimated_minutes' => $def['estimated_minutes'],
                    'max_score' => 100,
                    'competency_threshold' => 75,
                    'is_published' => true,
                    'sort_order' => 100 + $idx + 1,
                ]
            );

            if ($cohort !== null) {
                CohortLaboratoryAssignment::updateOrCreate(
                    ['cohort_id' => $cohort->id, 'laboratory_id' => $lab->id],
                    [
                        'allowed_modes_json' => ['guided', 'independent', 'assessment'],
                        'time_limit_minutes' => $def['estimated_minutes'],
                        'due_at' => now()->addWeeks(4),
                        'assigned_by' => $admin?->id,
                    ]
                );
            }

            $version = LabVersion::updateOrCreate(
                ['laboratory_id' => $lab->id, 'version_number' => '1.0'],
                [
                    'status' => 'published',
                    'changelog' => 'Initial release of 15 dedicated CyberChef Practical Exercises.',
                    'default_time_limit_minutes' => $def['estimated_minutes'],
                    'published_at' => now(),
                    'created_by' => $admin?->id,
                ]
            );

            LabScenario::updateOrCreate(
                ['lab_version_id' => $version->id],
                [
                    'brief_markdown' => $def['brief'],
                    'learning_objectives_json' => $def['objectives'],
                    'required_equipment_json' => ['CyberChef Practical Workbench'],
                    'required_tools_json' => $def['required_operations'],
                    'guided_steps_json' => array_map(
                        fn (string $h, int $i): array => ['step' => $i + 1, 'title' => 'Guided Step '.($i + 1), 'detail' => $h],
                        $def['hints'],
                        array_keys($def['hints'])
                    ),
                    'expected_actions_json' => $def['required_operations'],
                    'valid_transitions_json' => ['deterministic_server_verification'],
                    'simulated_data_json' => ['exercise_code' => $def['exercise_code'], 'category' => $def['category']],
                    'success_conditions_json' => $def['expected_outputs'],
                    'remediation_actions_json' => [],
                    'hints_json' => $def['hints'],
                ]
            );

            $template = WorksheetTemplate::updateOrCreate(
                ['lab_version_id' => $version->id],
                [
                    'title' => $def['exercise_code'].' Practical CyberChef Worksheet',
                    'instructions' => 'Load the approved dataset(s), construct and verify your recipe, capture Evidence Cards, attach them to the Evidence slot, and complete all analysis questions before submitting.',
                    'sections_json' => [
                        ['key' => 'observations', 'title' => '1. Transformation Observations'],
                        ['key' => 'analysis', 'title' => '2. Technical Verification'],
                        ['key' => 'evidence', 'title' => '3. Captured CyberChef Evidence'],
                        ['key' => 'interpretation', 'title' => '4. Security Interpretation & Conclusions'],
                    ],
                ]
            );

            // Preserve existing question IDs where possible only on clean seeds; update cleanly
            WorksheetQuestion::where('worksheet_template_id', $template->id)->delete();
            foreach ($def['questions'] as $qIndex => $q) {
                WorksheetQuestion::create([
                    'worksheet_template_id' => $template->id,
                    'section_key' => $q['section_key'],
                    'question_order' => $qIndex + 1,
                    'question_type' => $q['question_type'],
                    'prompt' => $q['prompt'],
                    'config_json' => $q['config'] ?? [],
                    'answer_key_json' => $q['answer_key'] ?? [],
                    'max_marks' => $q['max_marks'],
                    'assessment_category' => $q['assessment_category'],
                ]);
            }

            // Mirror rubric categories in assessment_criteria for institutional visibility
            AssessmentCriterion::where('lab_version_id', $version->id)->delete();
            $cOrder = 1;
            foreach ($def['rubric_config']['categories'] as $catKey => $catMeta) {
                AssessmentCriterion::create([
                    'lab_version_id' => $version->id,
                    'category' => $catKey,
                    'criterion_key' => $def['exercise_code'].'_'.$catKey,
                    'description' => $catMeta['label'],
                    'rule_json' => ['type' => 'cyberchef_rubric', 'pillar' => $catKey],
                    'max_marks' => $catMeta['max_marks'],
                    'sort_order' => $cOrder++,
                ]);
            }

            CyberChefExercise::updateOrCreate(
                ['exercise_code' => $def['exercise_code']],
                [
                    'laboratory_id' => $lab->id,
                    'lab_version_id' => $version->id,
                    'category' => $def['category'],
                    'required_operations_json' => $def['required_operations'],
                    'recommended_operations_json' => $def['recommended_operations'] ?? $def['required_operations'],
                    'approved_datasets_json' => $def['approved_datasets'],
                    'default_recipe_json' => $def['default_recipe'] ?? [],
                    'expected_outputs_json' => $def['expected_outputs'],
                    'rubric_config_json' => $def['rubric_config'],
                    'instructor_reference_solution_json' => $def['instructor_reference_solution'],
                    'artifacts_json' => $def['artifacts'] ?? [],
                    'allow_custom_input' => true,
                ]
            );
        }
    }
}
