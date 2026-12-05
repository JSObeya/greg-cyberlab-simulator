<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Laboratory extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'course_id',
        'lab_type',
        'domain_tag',
        'lab_code',
        'title',
        'slug',
        'summary',
        'difficulty',
        'estimated_minutes',
        'max_score',
        'competency_threshold',
        'is_published',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
        ];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function versions(): HasMany
    {
        return $this->hasMany(LabVersion::class);
    }

    public function activeVersion(): HasOne
    {
        return $this->hasOne(LabVersion::class)
            ->where('status', 'published')
            ->latestOfMany('id');
    }

    public function cohorts(): BelongsToMany
    {
        return $this->belongsToMany(Cohort::class, 'cohort_laboratory_assignments')
            ->withPivot(['allowed_modes_json', 'time_limit_minutes', 'due_at', 'assigned_by'])
            ->withTimestamps();
    }

    public function labSessions(): HasMany
    {
        return $this->hasMany(LabSession::class);
    }

    public function assessmentResults(): HasMany
    {
        return $this->hasMany(AssessmentResult::class);
    }

    public function cyberChefExercise(): HasOne
    {
        return $this->hasOne(CyberChefExercise::class);
    }

    public function isCyberChef(): bool
    {
        return $this->lab_type === 'cyberchef';
    }
}
