<?php

namespace App\Models\Ctf;

use App\Models\Trainee;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CtfTeamMember extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['joined_at' => 'datetime'];
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(CtfTeam::class, 'ctf_team_id');
    }

    public function trainee(): BelongsTo
    {
        return $this->belongsTo(Trainee::class);
    }
}
