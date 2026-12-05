<?php

namespace App\Models\Lms;

use App\Models\Course;
use App\Models\Trainee;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LmsLessonProgress extends Model
{
    protected $table = 'lms_lesson_progress';

    protected $fillable = [
        'course_id', 'lms_lesson_id', 'trainee_id', 'status',
        'activities_completed_json', 'knowledge_check_score',
        'is_bookmarked', 'personal_notes', 'last_viewed_at', 'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'activities_completed_json' => 'array',
            'is_bookmarked' => 'boolean',
            'last_viewed_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function lesson(): BelongsTo
    {
        return $this->belongsTo(LmsLesson::class, 'lms_lesson_id');
    }

    public function trainee(): BelongsTo
    {
        return $this->belongsTo(Trainee::class);
    }
}
