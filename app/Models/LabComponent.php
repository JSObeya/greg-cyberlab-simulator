<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LabComponent extends Model
{
    protected $fillable = [
        'component_key',
        'name',
        'category',
        'icon',
        'description',
        'default_properties_json',
        'allowed_ports_json',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'default_properties_json' => 'array',
            'allowed_ports_json' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function configurations(): HasMany
    {
        return $this->hasMany(ComponentConfiguration::class);
    }
}
