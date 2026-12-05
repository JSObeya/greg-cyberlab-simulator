<?php

namespace App\Models\Lms;

use App\Models\Cohort;
use App\Models\Course;
use App\Models\Trainee;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LmsCourseEnrolment extends Model
{
    protected $fillable = [
        'course_id', 'trainee_id', 'cohort_id', 'enrolled_by',
        'status', 'progress_percent', 'last_lesson_id', 'enrolled_at', 'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'enrolled_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function trainee(): BelongsTo
    {
        return $this->belongsTo(Trainee::class);
    }

    public function cohort(): BelongsTo
    {
        return $this->belongsTo(Cohort::class);
    }

    public function lastLesson(): BelongsTo
    {
        return $this->belongsTo(LmsLesson::class, 'last_lesson_id');
    }

    public function enrolledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'enrolled_by');
    }
}
