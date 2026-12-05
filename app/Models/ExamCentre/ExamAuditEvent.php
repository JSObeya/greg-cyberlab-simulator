<?php

namespace App\Models\ExamCentre;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExamAuditEvent extends Model
{
    protected $fillable = ['examination_id', 'exam_attempt_id', 'actor_user_id', 'event_type', 'ip_address', 'metadata_json', 'occurred_at'];

    protected function casts(): array
    {
        return ['metadata_json' => 'array', 'occurred_at' => 'datetime'];
    }

    public function examination(): BelongsTo
    {
        return $this->belongsTo(Examination::class);
    }

    public function attempt(): BelongsTo
    {
        return $this->belongsTo(ExamAttempt::class, 'exam_attempt_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }
}
