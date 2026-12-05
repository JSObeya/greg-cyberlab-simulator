<?php

namespace App\Models\Lms;

use App\Models\Trainee;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LmsQuizAttempt extends Model
{
    protected $fillable = [
        'lms_quiz_id', 'trainee_id', 'answers_json', 'score', 'max_score',
        'percentage', 'passed', 'status', 'course_version_snapshot', 'started_at', 'submitted_at',
    ];

    protected function casts(): array
    {
        return [
            'answers_json' => 'array',
            'passed' => 'boolean',
            'started_at' => 'datetime',
            'submitted_at' => 'datetime',
        ];
    }

    public function quiz(): BelongsTo
    {
        return $this->belongsTo(LmsQuiz::class, 'lms_quiz_id');
    }

    public function trainee(): BelongsTo
    {
        return $this->belongsTo(Trainee::class);
    }
}
