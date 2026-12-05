<?php

namespace App\Models\Soc;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SocPlaybook extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'escalation_matrix_json' => 'array',
            'steps_json' => 'array',
            'containment_actions_json' => 'array',
            'recovery_checks_json' => 'array',
            'is_published' => 'boolean',
        ];
    }

    public function scenario(): BelongsTo
    {
        return $this->belongsTo(SocScenario::class, 'soc_scenario_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
