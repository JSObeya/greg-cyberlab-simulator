<?php

namespace App\Models\Ctf;

use App\Models\Trainee;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CtfSolve extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['solved_at' => 'datetime'];
    }

    public function challenge(): BelongsTo
    {
        return $this->belongsTo(CtfChallenge::class, 'ctf_challenge_id');
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(CtfEvent::class, 'ctf_event_id');
    }

    public function trainee(): BelongsTo
    {
        return $this->belongsTo(Trainee::class);
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(CtfTeam::class, 'ctf_team_id');
    }

    public function feedbackAuthor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'feedback_by');
    }
}
