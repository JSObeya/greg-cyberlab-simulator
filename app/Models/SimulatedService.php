<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SimulatedService extends Model
{
    protected $fillable = [
        'simulated_device_id',
        'port',
        'protocol',
        'service_name',
        'banner',
        'state',
        'vulnerability_tag',
        'response_payload_json',
    ];

    protected function casts(): array
    {
        return [
            'response_payload_json' => 'array',
        ];
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(SimulatedDevice::class, 'simulated_device_id');
    }
}
