<?php

namespace App\Models\Soc;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SocScenario extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'learning_objectives_json' => 'array',
            'expected_mitre_techniques_json' => 'array',
            'escalation_requirements_json' => 'array',
            'containment_checklist_json' => 'array',
            'recovery_checklist_json' => 'array',
            'rubric_weights_json' => 'array',
            'is_published' => 'boolean',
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

    public function playbooks(): HasMany
    {
        return $this->hasMany(SocPlaybook::class);
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(SocSession::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
