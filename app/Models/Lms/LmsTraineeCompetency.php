<?php

namespace App\Models\Lms;

use App\Models\Trainee;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LmsTraineeCompetency extends Model
{
    protected $fillable = [
        'lms_competency_id', 'trainee_id', 'status', 'evidence_summary',
        'score', 'safety_verified', 'assessor_id', 'assessor_notes', 'assessed_at',
    ];

    protected function casts(): array
    {
        return [
            'safety_verified' => 'boolean',
            'assessed_at' => 'datetime',
        ];
    }

    public function competency(): BelongsTo
    {
        return $this->belongsTo(LmsCompetency::class, 'lms_competency_id');
    }

    public function trainee(): BelongsTo
    {
        return $this->belongsTo(Trainee::class);
    }

    public function assessor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assessor_id');
    }
}
