<?php

namespace App\Models\Lms;

use App\Models\Cohort;
use App\Models\Course;
use App\Models\Instructor;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LmsTrainingSession extends Model
{
    protected $fillable = [
        'course_id', 'cohort_id', 'title', 'session_date',
        'start_time', 'end_time', 'location', 'instructor_id',
    ];

    protected function casts(): array
    {
        return ['session_date' => 'date'];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function cohort(): BelongsTo
    {
        return $this->belongsTo(Cohort::class);
    }

    public function instructor(): BelongsTo
    {
        return $this->belongsTo(Instructor::class);
    }

    public function attendanceRecords(): HasMany
    {
        return $this->hasMany(LmsAttendanceRecord::class);
    }
}
