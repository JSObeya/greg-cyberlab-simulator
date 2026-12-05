<?php

namespace App\Models\Lms;

use App\Models\Course;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LmsLesson extends Model
{
    protected $fillable = [
        'course_id', 'lms_module_id', 'title', 'slug', 'summary',
        'estimated_minutes', 'sort_order', 'is_published',
        'completion_rules_json', 'blocks_json', 'version_number',
    ];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'completion_rules_json' => 'array',
            'blocks_json' => 'array',
        ];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function module(): BelongsTo
    {
        return $this->belongsTo(LmsModule::class, 'lms_module_id');
    }

    public function progressRecords(): HasMany
    {
        return $this->hasMany(LmsLessonProgress::class);
    }
}
