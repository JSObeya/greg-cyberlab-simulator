<?php

namespace App\Models\Soc;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SocSecurityEvent extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'occurred_at' => 'datetime',
            'indicators_json' => 'array',
            'is_malicious_ground_truth' => 'boolean',
            'is_false_positive_trap' => 'boolean',
        ];
    }

    public function scenario(): BelongsTo
    {
        return $this->belongsTo(SocScenario::class, 'soc_scenario_id');
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(SocAsset::class, 'soc_asset_id');
    }
}
