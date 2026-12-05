<?php

namespace App\Models;

use App\Models\CyberChef\CyberChefExerciseAssignment;
use App\Models\CyberChef\CyberChefExerciseVersion;
use App\Models\CyberChef\CyberChefOperationPolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CyberChefExercise extends Model
{
    use HasFactory;

    protected $table = 'cyberchef_exercises';

    protected $fillable = [
        'laboratory_id',
        'lab_version_id',
        'operation_policy_id',
        'exercise_code',
        'category',
        'required_operations_json',
        'permitted_operations_json',
        'recommended_operations_json',
        'approved_datasets_json',
        'default_recipe_json',
        'expected_outputs_json',
        'acceptable_alternative_recipes_json',
        'rubric_config_json',
        'instructor_reference_solution_json',
        'artifacts_json',
        'allow_custom_input',
        'status',
        'version_number',
        'release_solutions_after_grading',
        'created_by',
    ];

    protected $hidden = [
        'instructor_reference_solution_json',
        'expected_outputs_json',
        'acceptable_alternative_recipes_json',
    ];

    protected function casts(): array
    {
        return [
            'required_operations_json' => 'array',
            'permitted_operations_json' => 'array',
            'recommended_operations_json' => 'array',
            'approved_datasets_json' => 'array',
            'default_recipe_json' => 'array',
            'expected_outputs_json' => 'array',
            'acceptable_alternative_recipes_json' => 'array',
            'rubric_config_json' => 'array',
            'instructor_reference_solution_json' => 'array',
            'artifacts_json' => 'array',
            'allow_custom_input' => 'boolean',
            'release_solutions_after_grading' => 'boolean',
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

    public function operationPolicy(): BelongsTo
    {
        return $this->belongsTo(CyberChefOperationPolicy::class, 'operation_policy_id');
    }

    public function versions(): HasMany
    {
        return $this->hasMany(CyberChefExerciseVersion::class, 'cyberchef_exercise_id');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(CyberChefExerciseAssignment::class, 'cyberchef_exercise_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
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
