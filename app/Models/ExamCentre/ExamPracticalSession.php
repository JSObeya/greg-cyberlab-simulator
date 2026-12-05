<?php

namespace App\Models\ExamCentre;

use App\Models\Laboratory;
use App\Models\LabSession;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExamPracticalSession extends Model
{
    protected $fillable = ['exam_attempt_id', 'exam_attempt_question_id', 'laboratory_id', 'lab_session_id', 'hints_disabled', 'verified_score', 'status'];

    protected function casts(): array
    {
        return ['hints_disabled' => 'boolean'];
    }

    public function attempt(): BelongsTo
    {
        return $this->belongsTo(ExamAttempt::class, 'exam_attempt_id');
    }

    public function laboratory(): BelongsTo
    {
        return $this->belongsTo(Laboratory::class);
    }

    public function labSession(): BelongsTo
    {
        return $this->belongsTo(LabSession::class, 'lab_session_id');
    }
}
