<?php

namespace App\Models\ExamCentre;

use App\Models\Cohort;
use App\Models\Course;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Examination extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'exam_code', 'title', 'exam_mode', 'course_id', 'cohort_id', 'category_id',
        'blueprint_id', 'instructions', 'status', 'version_number', 'opens_at',
        'closes_at', 'duration_minutes', 'grace_period_minutes', 'max_attempts',
        'pass_mark_percent', 'randomize_questions', 'randomize_options',
        'negative_marking_enabled', 'negative_mark_penalty', 'result_release_policy',
        'scheduled_release_at', 'access_code', 'monitor_focus_events',
        'require_fullscreen_advisory', 'blind_marking', 'created_by', 'approved_by',
    ];

    protected function casts(): array
    {
        return [
            'opens_at' => 'datetime',
            'closes_at' => 'datetime',
            'scheduled_release_at' => 'datetime',
            'randomize_questions' => 'boolean',
            'randomize_options' => 'boolean',
            'negative_marking_enabled' => 'boolean',
            'monitor_focus_events' => 'boolean',
            'require_fullscreen_advisory' => 'boolean',
            'blind_marking' => 'boolean',
        ];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function cohort(): BelongsTo
    {
        return $this->belongsTo(Cohort::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ExamQuestionCategory::class, 'category_id');
    }

    public function blueprint(): BelongsTo
    {
        return $this->belongsTo(ExamBlueprint::class, 'blueprint_id');
    }

    public function versions(): HasMany
    {
        return $this->hasMany(ExamVersion::class)->orderByDesc('version_number');
    }

    public function sections(): HasMany
    {
        return $this->hasMany(ExamSection::class)->orderBy('sort_order');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(ExamAssignment::class);
    }

    public function accommodations(): HasMany
    {
        return $this->hasMany(ExamAccommodation::class);
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(ExamAttempt::class);
    }

    public function results(): HasMany
    {
        return $this->hasMany(ExamResult::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
