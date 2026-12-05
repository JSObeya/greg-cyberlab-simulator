<?php

namespace App\Models\ExamCentre;

use App\Models\Trainee;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExamResult extends Model
{
    protected $fillable = [
        'exam_attempt_id', 'examination_id', 'trainee_id', 'theory_score',
        'practical_score', 'cyberchef_score', 'total_score', 'max_score',
        'percentage', 'grade_letter', 'competency_status', 'section_scores_json',
        'result_state', 'is_released', 'released_at', 'approved_by',
    ];

    protected function casts(): array
    {
        return [
            'section_scores_json' => 'array',
            'is_released' => 'boolean',
            'released_at' => 'datetime',
        ];
    }

    public function attempt(): BelongsTo
    {
        return $this->belongsTo(ExamAttempt::class, 'exam_attempt_id');
    }

    public function examination(): BelongsTo
    {
        return $this->belongsTo(Examination::class);
    }

    public function trainee(): BelongsTo
    {
        return $this->belongsTo(Trainee::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
