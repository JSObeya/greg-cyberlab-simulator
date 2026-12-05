<?php

namespace App\Models\Lms;

use App\Models\Course;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LmsAssignment extends Model
{
    protected $fillable = [
        'course_id', 'title', 'instructions', 'supporting_file_path', 'due_at',
        'max_marks', 'rubric_json', 'accepted_file_types_json', 'max_file_size_mb',
        'allow_resubmission', 'submission_mode', 'is_published', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'due_at' => 'datetime',
            'rubric_json' => 'array',
            'accepted_file_types_json' => 'array',
            'allow_resubmission' => 'boolean',
            'is_published' => 'boolean',
        ];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(LmsAssignmentSubmission::class);
    }
}
