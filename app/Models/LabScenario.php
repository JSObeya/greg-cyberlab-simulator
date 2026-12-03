<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LabScenario extends Model
{
    protected $fillable = [
        'lab_version_id',
        'brief_markdown',
        'learning_objectives_json',
        'required_equipment_json',
        'required_tools_json',
        'guided_steps_json',
        'expected_actions_json',
        'valid_transitions_json',
        'simulated_data_json',
        'success_conditions_json',
        'remediation_actions_json',
        'hints_json',
    ];

    protected function casts(): array
    {
        return [
            'learning_objectives_json' => 'array',
            'required_equipment_json' => 'array',
            'required_tools_json' => 'array',
            'guided_steps_json' => 'array',
            'expected_actions_json' => 'array',
            'valid_transitions_json' => 'array',
            'simulated_data_json' => 'array',
            'success_conditions_json' => 'array',
            'remediation_actions_json' => 'array',
            'hints_json' => 'array',
        ];
    }

    public function labVersion(): BelongsTo
    {
        return $this->belongsTo(LabVersion::class);
    }

    public function simulatedDevices(): HasMany
    {
        return $this->hasMany(SimulatedDevice::class);
    }
}
