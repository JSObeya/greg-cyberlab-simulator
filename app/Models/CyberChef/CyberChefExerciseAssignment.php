<?php

namespace App\Models\CyberChef;

use App\Models\Cohort;
use App\Models\Course;
use App\Models\CyberChefExercise;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CyberChefExerciseAssignment extends Model
{
    protected $table = 'cyberchef_exercise_assignments';

    protected $fillable = [
        'cyberchef_exercise_id',
        'course_id',
        'cohort_id',
        'learning_mode',
        'max_attempts',
        'due_at',
        'is_active',
        'assigned_by',
    ];

    protected function casts(): array
    {
        return [
            'due_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function exercise(): BelongsTo
    {
        return $this->belongsTo(CyberChefExercise::class, 'cyberchef_exercise_id');
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function cohort(): BelongsTo
    {
        return $this->belongsTo(Cohort::class);
    }

    public function assigner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }
}
