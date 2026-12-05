<?php

namespace App\Models\ExamCentre;

use App\Models\Trainee;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ExamAttempt extends Model
{
    protected $fillable = [
        'attempt_uid', 'examination_id', 'exam_version_id', 'trainee_id', 'attempt_number',
        'seed_token', 'status', 'started_at', 'server_expires_at', 'submitted_at',
        'last_autosave_at', 'last_heartbeat_at', 'connection_interruptions',
        'focus_events_count', 'active_session_hash', 'idempotency_key',
        'is_practice', 'recovery_status',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'server_expires_at' => 'datetime',
            'submitted_at' => 'datetime',
            'last_autosave_at' => 'datetime',
            'last_heartbeat_at' => 'datetime',
            'is_practice' => 'boolean',
        ];
    }

    public function examination(): BelongsTo
    {
        return $this->belongsTo(Examination::class);
    }

    public function version(): BelongsTo
    {
        return $this->belongsTo(ExamVersion::class, 'exam_version_id');
    }

    public function trainee(): BelongsTo
    {
        return $this->belongsTo(Trainee::class);
    }

    public function attemptQuestions(): HasMany
    {
        return $this->hasMany(ExamAttemptQuestion::class)->orderBy('question_order');
    }

    public function responses(): HasMany
    {
        return $this->hasMany(ExamCandidateResponse::class);
    }

    public function practicalSessions(): HasMany
    {
        return $this->hasMany(ExamPracticalSession::class);
    }

    public function cyberchefSessions(): HasMany
    {
        return $this->hasMany(ExamCyberChefSession::class);
    }

    public function moderations(): HasMany
    {
        return $this->hasMany(ExamModeration::class);
    }

    public function result(): HasOne
    {
        return $this->hasOne(ExamResult::class);
    }
}
