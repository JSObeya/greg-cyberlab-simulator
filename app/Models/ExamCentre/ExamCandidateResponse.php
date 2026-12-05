<?php

namespace App\Models\ExamCentre;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExamCandidateResponse extends Model
{
    protected $fillable = [
        'exam_attempt_id', 'exam_attempt_question_id', 'response_json', 'flagged_for_review',
        'auto_score', 'manual_score', 'final_score', 'is_graded', 'grader_comment',
        'graded_by', 'graded_at', 'saved_at', 'idempotency_token',
    ];

    protected function casts(): array
    {
        return [
            'response_json' => 'array',
            'flagged_for_review' => 'boolean',
            'is_graded' => 'boolean',
            'graded_at' => 'datetime',
            'saved_at' => 'datetime',
        ];
    }

    public function attempt(): BelongsTo
    {
        return $this->belongsTo(ExamAttempt::class, 'exam_attempt_id');
    }

    public function attemptQuestion(): BelongsTo
    {
        return $this->belongsTo(ExamAttemptQuestion::class, 'exam_attempt_question_id');
    }

    public function criterionScores(): HasMany
    {
        return $this->hasMany(ExamCriterionScore::class);
    }

    public function grader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'graded_by');
    }
}
