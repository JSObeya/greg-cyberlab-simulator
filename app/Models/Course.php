<?php

namespace App\Models;

use App\Models\Lms\LmsAssignment;
use App\Models\Lms\LmsCourseCategory;
use App\Models\Lms\LmsCourseEnrolment;
use App\Models\Lms\LmsCourseVersion;
use App\Models\Lms\LmsDiscussionThread;
use App\Models\Lms\LmsLesson;
use App\Models\Lms\LmsModule;
use App\Models\Lms\LmsQuiz;
use App\Models\Lms\LmsResource;
use App\Models\Lms\LmsTrainingSession;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Course extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'category_id',
        'code',
        'title',
        'description',
        'learning_objectives_json',
        'prerequisites_json',
        'level',
        'duration_weeks',
        'estimated_hours',
        'start_date',
        'end_date',
        'published_at',
        'is_active',
        'status',
        'version_number',
        'gradebook_weights_json',
        'mandatory_competency_ids_json',
        'min_passing_score',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'learning_objectives_json' => 'array',
            'prerequisites_json' => 'array',
            'gradebook_weights_json' => 'array',
            'mandatory_competency_ids_json' => 'array',
            'start_date' => 'date',
            'end_date' => 'date',
            'published_at' => 'datetime',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(LmsCourseCategory::class, 'category_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function cohorts(): HasMany
    {
        return $this->hasMany(Cohort::class);
    }

    public function laboratories(): HasMany
    {
        return $this->hasMany(Laboratory::class)->orderBy('sort_order');
    }

    public function versions(): HasMany
    {
        return $this->hasMany(LmsCourseVersion::class)->orderByDesc('version_number');
    }

    public function modules(): HasMany
    {
        return $this->hasMany(LmsModule::class)->orderBy('sort_order');
    }

    public function lessons(): HasMany
    {
        return $this->hasMany(LmsLesson::class)->orderBy('sort_order');
    }

    public function courseEnrolments(): HasMany
    {
        return $this->hasMany(LmsCourseEnrolment::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(LmsAssignment::class);
    }

    public function quizzes(): HasMany
    {
        return $this->hasMany(LmsQuiz::class);
    }

    public function resources(): HasMany
    {
        return $this->hasMany(LmsResource::class);
    }

    public function discussionThreads(): HasMany
    {
        return $this->hasMany(LmsDiscussionThread::class);
    }

    public function trainingSessions(): HasMany
    {
        return $this->hasMany(LmsTrainingSession::class);
    }
}
