<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class LabSession extends Model
{
    use HasFactory;

    protected $fillable = [
        'laboratory_id',
        'lab_version_id',
        'trainee_id',
        'cohort_id',
        'learning_mode',
        'is_sandbox',
        'sandbox_title',
        'sandbox_notes',
        'sandbox_template',
        'status',
        'started_at',
        'submitted_at',
        'expires_at',
        'elapsed_seconds',
        'progress_percent',
        'attempt_number',
        'hints_used_count',
    ];

    protected function casts(): array
    {
        return [
            'is_sandbox' => 'boolean',
            'started_at' => 'datetime',
            'submitted_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function laboratory(): BelongsTo
    {
        return $this->belongsTo(Laboratory::class);
    }

    public function labVersion(): BelongsTo
    {
        return $this->belongsTo(LabVersion::class);
    }

    public function trainee(): BelongsTo
    {
        return $this->belongsTo(Trainee::class);
    }

    public function cohort(): BelongsTo
    {
        return $this->belongsTo(Cohort::class);
    }

    public function workspaceStates(): HasMany
    {
        return $this->hasMany(WorkspaceState::class)->orderByDesc('state_version');
    }

    public function latestState(): HasOne
    {
        return $this->hasOne(WorkspaceState::class)->where('is_snapshot', false)->latestOfMany('state_version');
    }

    public function worksheetResponses(): HasMany
    {
        return $this->hasMany(TraineeWorksheetResponse::class);
    }

    public function commandHistories(): HasMany
    {
        return $this->hasMany(CommandHistory::class)->orderBy('executed_at');
    }

    public function evidenceRecords(): HasMany
    {
        return $this->hasMany(EvidenceRecord::class)->orderByDesc('captured_at');
    }

    public function assessmentResult(): HasOne
    {
        return $this->hasOne(AssessmentResult::class);
    }

    public function feedbackEntries(): HasMany
    {
        return $this->hasMany(InstructorFeedback::class)->latest();
    }

    public function cyberChefRecipeVersions(): HasMany
    {
        return $this->hasMany(CyberChefRecipeVersion::class)->orderByDesc('version_number');
    }

    public function latestCyberChefRecipeVersion(): HasOne
    {
        return $this->hasOne(CyberChefRecipeVersion::class)->latestOfMany('version_number');
    }
}
