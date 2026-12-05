<?php

namespace App\Models\Soc;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SocAsset extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_isolated' => 'boolean',
            'metadata_json' => 'array',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(SocOrganization::class, 'soc_organization_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(SocSecurityEvent::class);
    }

    public function alerts(): HasMany
    {
        return $this->hasMany(SocAlert::class);
    }
}
