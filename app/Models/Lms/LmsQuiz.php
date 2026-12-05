<?php

namespace App\Models\Lms;

use App\Models\Course;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LmsQuiz extends Model
{
    protected $fillable = [
        'course_id', 'title', 'quiz_type', 'instructions', 'time_limit_minutes',
        'max_marks', 'pass_mark', 'questions_json', 'is_published', 'scheduled_at', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'questions_json' => 'array',
            'is_published' => 'boolean',
            'scheduled_at' => 'datetime',
        ];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(LmsQuizAttempt::class);
    }
}
