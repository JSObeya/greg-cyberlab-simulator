<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssessmentResult extends Model
{
    protected $fillable = [
        'lab_session_id',
        'trainee_id',
        'laboratory_id',
        'component_score',
        'procedure_score',
        'evidence_score',
        'worksheet_score',
        'recommendations_score',
        'total_score',
        'max_score',
        'percentage',
        'competency_threshold',
        'status',
        'is_overridden',
        'override_score',
        'override_justification',
        'breakdown_json',
        'assessed_by',
        'assessed_at',
    ];

    protected function casts(): array
    {
        return [
            'component_score' => 'float',
            'procedure_score' => 'float',
            'evidence_score' => 'float',
            'worksheet_score' => 'float',
            'recommendations_score' => 'float',
            'total_score' => 'float',
            'max_score' => 'float',
            'percentage' => 'float',
            'override_score' => 'float',
            'is_overridden' => 'boolean',
            'breakdown_json' => 'array',
            'assessed_at' => 'datetime',
        ];
    }

    public function labSession(): BelongsTo
    {
        return $this->belongsTo(LabSession::class);
    }

    public function trainee(): BelongsTo
    {
        return $this->belongsTo(Trainee::class);
    }

    public function laboratory(): BelongsTo
    {
        return $this->belongsTo(Laboratory::class);
    }

    public function assessor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assessed_by');
    }

    public function feedbackEntries(): HasMany
    {
        return $this->hasMany(InstructorFeedback::class)->latest();
    }
}
