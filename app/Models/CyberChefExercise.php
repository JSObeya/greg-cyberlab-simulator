<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CyberChefExercise extends Model
{
    use HasFactory;

    protected $table = 'cyberchef_exercises';

    protected $fillable = [
        'laboratory_id',
        'lab_version_id',
        'exercise_code',
        'category',
        'required_operations_json',
        'recommended_operations_json',
        'approved_datasets_json',
        'default_recipe_json',
        'expected_outputs_json',
        'rubric_config_json',
        'instructor_reference_solution_json',
        'artifacts_json',
        'allow_custom_input',
    ];

    protected function casts(): array
    {
        return [
            'required_operations_json' => 'array',
            'recommended_operations_json' => 'array',
            'approved_datasets_json' => 'array',
            'default_recipe_json' => 'array',
            'expected_outputs_json' => 'array',
            'rubric_config_json' => 'array',
            'instructor_reference_solution_json' => 'array',
            'artifacts_json' => 'array',
            'allow_custom_input' => 'boolean',
        ];
    }

    public function laboratory(): BelongsTo
    {
        return $this->belongsTo(Laboratory::class);
    }

    public function labVersion(): BelongsTo
    {
        return $this->belongsTo(LabVersion::class);
    }

    /**
     * Return the active 5-category rubric weights (total 100 marks by default).
     *
     * @return array<string, array{label: string, max_marks: float}>
     */
    public function normalizedRubric(): array
    {
        $defaults = [
            'input_identification' => ['label' => 'Correct Input Identification', 'max_marks' => 10.0],
            'operation_selection' => ['label' => 'Operation Selection', 'max_marks' => 20.0],
            'recipe_construction' => ['label' => 'Recipe Construction & Parameters', 'max_marks' => 25.0],
            'output_accuracy' => ['label' => 'Output Accuracy', 'max_marks' => 25.0],
            'interpretation_worksheet' => ['label' => 'Interpretation & Worksheet', 'max_marks' => 20.0],
        ];

        $configured = $this->rubric_config_json['categories'] ?? [];
        $out = [];
        foreach ($defaults as $key => $def) {
            $out[$key] = [
                'label' => (string) ($configured[$key]['label'] ?? $def['label']),
                'max_marks' => (float) ($configured[$key]['max_marks'] ?? $def['max_marks']),
            ];
        }

        return $out;
    }
}
