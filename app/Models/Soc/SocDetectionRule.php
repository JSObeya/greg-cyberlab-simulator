<?php

namespace App\Models\Soc;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SocDetectionRule extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'last_evaluation_json' => 'array',
        ];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(SocSession::class, 'soc_session_id');
    }

    public function scenario(): BelongsTo
    {
        return $this->belongsTo(SocScenario::class, 'soc_scenario_id');
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(SocAsset::class, 'soc_asset_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
