<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ComponentConfiguration extends Model
{
    protected $fillable = [
        'lab_version_id',
        'lab_component_id',
        'node_uid',
        'label',
        'position_x',
        'position_y',
        'config_json',
        'is_locked',
        'is_initial',
    ];

    protected function casts(): array
    {
        return [
            'config_json' => 'array',
            'is_locked' => 'boolean',
            'is_initial' => 'boolean',
        ];
    }

    public function labVersion(): BelongsTo
    {
        return $this->belongsTo(LabVersion::class);
    }

    public function component(): BelongsTo
    {
        return $this->belongsTo(LabComponent::class, 'lab_component_id');
    }
}
