<?php

namespace App\Models\Ctf;

use App\Models\Trainee;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CtfHintUnlock extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['unlocked_at' => 'datetime'];
    }

    public function challenge(): BelongsTo
    {
        return $this->belongsTo(CtfChallenge::class, 'ctf_challenge_id');
    }

    public function trainee(): BelongsTo
    {
        return $this->belongsTo(Trainee::class);
    }
}
