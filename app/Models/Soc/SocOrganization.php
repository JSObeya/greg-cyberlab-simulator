<?php

namespace App\Models\Soc;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SocOrganization extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'production_connector_disabled' => 'boolean',
            'is_active' => 'boolean',
            'config_json' => 'array',
        ];
    }

    public function assets(): HasMany
    {
        return $this->hasMany(SocAsset::class);
    }

    public function scenarios(): HasMany
    {
        return $this->hasMany(SocScenario::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
