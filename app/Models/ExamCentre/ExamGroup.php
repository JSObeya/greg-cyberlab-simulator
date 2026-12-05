<?php

namespace App\Models\ExamCentre;

use App\Models\Cohort;
use App\Models\Course;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExamGroup extends Model
{
    protected $fillable = ['code', 'name', 'course_id', 'cohort_id', 'description', 'created_by'];

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function cohort(): BelongsTo
    {
        return $this->belongsTo(Cohort::class);
    }
}
