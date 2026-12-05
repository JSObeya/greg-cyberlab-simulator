<?php

namespace App\Models\Lms;

use App\Models\Trainee;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LmsAttendanceRecord extends Model
{
    protected $fillable = [
        'lms_training_session_id', 'trainee_id', 'status',
        'comments', 'marked_by', 'audit_history_json',
    ];

    protected function casts(): array
    {
        return ['audit_history_json' => 'array'];
    }

    public function trainingSession(): BelongsTo
    {
        return $this->belongsTo(LmsTrainingSession::class, 'lms_training_session_id');
    }

    public function trainee(): BelongsTo
    {
        return $this->belongsTo(Trainee::class);
    }

    public function marker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'marked_by');
    }
}
