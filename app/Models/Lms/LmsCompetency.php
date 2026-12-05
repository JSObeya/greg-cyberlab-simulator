<?php

namespace App\Models\Lms;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LmsCompetency extends Model
{
    protected $fillable = [
        'code', 'title', 'domain', 'performance_criteria', 'required_knowledge',
        'required_skills', 'evidence_requirements', 'minimum_score',
        'mandatory_safety_requirements', 'mapped_course_ids_json',
        'mapped_lesson_ids_json', 'mapped_lab_ids_json', 'mapped_quiz_ids_json',
    ];

    protected function casts(): array
    {
        return [
            'mapped_course_ids_json' => 'array',
            'mapped_lesson_ids_json' => 'array',
            'mapped_lab_ids_json' => 'array',
            'mapped_quiz_ids_json' => 'array',
        ];
    }

    public function traineeStatuses(): HasMany
    {
        return $this->hasMany(LmsTraineeCompetency::class);
    }
}
