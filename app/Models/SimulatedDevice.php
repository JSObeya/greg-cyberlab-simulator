<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SimulatedDevice extends Model
{
    protected $fillable = [
        'lab_scenario_id',
        'device_uid',
        'hostname',
        'device_type',
        'ip_address',
        'subnet_mask',
        'gateway',
        'mac_address',
        'os_banner',
        'vlan_id',
        'is_online',
        'metadata_json',
    ];

    protected function casts(): array
    {
        return [
            'is_online' => 'boolean',
            'metadata_json' => 'array',
        ];
    }

    public function scenario(): BelongsTo
    {
        return $this->belongsTo(LabScenario::class, 'lab_scenario_id');
    }

    public function services(): HasMany
    {
        return $this->hasMany(SimulatedService::class);
    }
}
