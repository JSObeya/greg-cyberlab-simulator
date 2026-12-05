<?php

namespace App\Models\Soc;

use App\Models\Cohort;
use App\Models\Trainee;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class SocSession extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'submitted_at' => 'datetime',
            'asset_states_json' => 'array',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(SocOrganization::class, 'soc_organization_id');
    }

    public function scenario(): BelongsTo
    {
        return $this->belongsTo(SocScenario::class, 'soc_scenario_id');
    }

    public function trainee(): BelongsTo
    {
        return $this->belongsTo(Trainee::class);
    }

    public function cohort(): BelongsTo
    {
        return $this->belongsTo(Cohort::class);
    }

    public function alerts(): HasMany
    {
        return $this->hasMany(SocAlert::class);
    }

    public function incidents(): HasMany
    {
        return $this->hasMany(SocIncident::class);
    }

    public function evidenceItems(): HasMany
    {
        return $this->hasMany(SocEvidenceItem::class);
    }

    public function detectionRules(): HasMany
    {
        return $this->hasMany(SocDetectionRule::class);
    }

    public function assessment(): HasOne
    {
        return $this->hasOne(SocAssessment::class);
    }
}
