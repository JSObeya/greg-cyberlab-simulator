<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkspaceState extends Model
{
    protected $fillable = [
        'lab_session_id',
        'state_version',
        'nodes_json',
        'edges_json',
        'firewall_rules_json',
        'simulation_flags_json',
        'is_snapshot',
        'snapshot_label',
        'saved_at',
    ];

    protected function casts(): array
    {
        return [
            'nodes_json' => 'array',
            'edges_json' => 'array',
            'firewall_rules_json' => 'array',
            'simulation_flags_json' => 'array',
            'is_snapshot' => 'boolean',
            'saved_at' => 'datetime',
        ];
    }

    public function labSession(): BelongsTo
    {
        return $this->belongsTo(LabSession::class);
    }
}
