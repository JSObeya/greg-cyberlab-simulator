<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CohortLaboratoryAssignment extends Model
{
    protected $fillable = [
        'cohort_id',
        'laboratory_id',
        'allowed_modes_json',
        'time_limit_minutes',
        'due_at',
        'assigned_by',
    ];

    protected function casts(): array
    {
        return [
            'allowed_modes_json' => 'array',
            'due_at' => 'datetime',
        ];
    }

    public function cohort(): BelongsTo
    {
        return $this->belongsTo(Cohort::class);
    }

    public function laboratory(): BelongsTo
    {
        return $this->belongsTo(Laboratory::class);
    }

    public function assigner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }
}
