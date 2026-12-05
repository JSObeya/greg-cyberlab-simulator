<?php

namespace App\Models\Soc;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SocAlert extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'related_event_ids_json' => 'array',
            'is_true_positive_ground_truth' => 'boolean',
            'triaged_at' => 'datetime',
        ];
    }

    public function scenario(): BelongsTo
    {
        return $this->belongsTo(SocScenario::class, 'soc_scenario_id');
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(SocSession::class, 'soc_session_id');
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(SocAsset::class, 'soc_asset_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to_user_id');
    }
}
