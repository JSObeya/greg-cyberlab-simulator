<?php

namespace App\Models\ExamCentre;

use App\Models\Laboratory;
use App\Models\LabSession;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExamCyberChefSession extends Model
{
    protected $table = 'exam_cyberchef_sessions';

    protected $fillable = ['exam_attempt_id', 'exam_attempt_question_id', 'laboratory_id', 'lab_session_id', 'permitted_operations_json', 'verified_score', 'status'];

    protected function casts(): array
    {
        return ['permitted_operations_json' => 'array'];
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
