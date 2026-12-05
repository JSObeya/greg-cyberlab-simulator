<?php

namespace App\Models\Ctf;

use App\Models\Trainee;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CtfProfile extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['show_alias_only' => 'boolean'];
    }

    public function trainee(): BelongsTo
    {
        return $this->belongsTo(Trainee::class);
    }
}
