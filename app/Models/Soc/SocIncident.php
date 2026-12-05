<?php

namespace App\Models\Soc;

use App\Models\Trainee;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SocIncident extends Model
{
    public const WORKFLOW_STAGES = [
        'new',
        'assigned',
        'investigating',
        'contained',
        'remediated',
        'recovered',
        'closed',
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'linked_event_ids_json' => 'array',
            'linked_alert_ids_json' => 'array',
            'linked_indicator_ids_json' => 'array',
            'mapped_mitre_ids_json' => 'array',
            'playbook_progress_json' => 'array',
            'timeline_json' => 'array',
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

    public function trainee(): BelongsTo
    {
        return $this->belongsTo(Trainee::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to_user_id');
    }

    public function notes(): HasMany
    {
        return $this->hasMany(SocIncidentNote::class);
    }

    public function evidenceItems(): HasMany
    {
        return $this->hasMany(SocEvidenceItem::class);
    }
}
