<?php

namespace App\Models\Ctf;

use App\Models\Trainee;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CtfSubmission extends Model
{
    protected $guarded = [];

    protected $hidden = ['submitted_hash'];

    protected function casts(): array
    {
        return [
            'is_correct' => 'boolean',
            'submitted_at' => 'datetime',
        ];
    }

    public function challenge(): BelongsTo
    {
        return $this->belongsTo(CtfChallenge::class, 'ctf_challenge_id');
    }

    public function trainee(): BelongsTo
    {
        return $this->belongsTo(Trainee::class);
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(CtfTeam::class, 'ctf_team_id');
    }
}
