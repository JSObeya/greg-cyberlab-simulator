<?php

namespace App\Models\ExamCentre;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExamModeration extends Model
{
    protected $fillable = ['exam_attempt_id', 'moderator_id', 'previous_score', 'moderated_score', 'status', 'justification', 'blind_mode', 'moderated_at'];

    protected function casts(): array
    {
        return ['blind_mode' => 'boolean', 'moderated_at' => 'datetime'];
    }

    public function attempt(): BelongsTo
    {
        return $this->belongsTo(ExamAttempt::class, 'exam_attempt_id');
    }

    public function moderator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'moderator_id');
    }
}
