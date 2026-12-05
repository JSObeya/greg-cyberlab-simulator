<?php

namespace App\Models\Ctf;

use App\Models\Cohort;
use App\Models\Trainee;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CtfTeam extends Model
{
    protected $guarded = [];

    public function event(): BelongsTo
    {
        return $this->belongsTo(CtfEvent::class, 'ctf_event_id');
    }

    public function cohort(): BelongsTo
    {
        return $this->belongsTo(Cohort::class);
    }

    public function captain(): BelongsTo
    {
        return $this->belongsTo(Trainee::class, 'captain_trainee_id');
    }

    public function members(): HasMany
    {
        return $this->hasMany(CtfTeamMember::class);
    }

    public function solves(): HasMany
    {
        return $this->hasMany(CtfSolve::class);
    }
}
