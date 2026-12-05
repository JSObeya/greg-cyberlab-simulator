<?php

namespace App\Models\Lms;

use App\Models\Cohort;
use App\Models\Course;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LmsDiscussionThread extends Model
{
    protected $fillable = [
        'course_id', 'cohort_id', 'author_id', 'title', 'body',
        'is_pinned', 'is_locked', 'is_reported', 'report_reason', 'is_hidden', 'moderated_by',
    ];

    protected function casts(): array
    {
        return [
            'is_pinned' => 'boolean',
            'is_locked' => 'boolean',
            'is_reported' => 'boolean',
            'is_hidden' => 'boolean',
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

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function posts(): HasMany
    {
        return $this->hasMany(LmsDiscussionPost::class)->orderBy('created_at');
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(LmsDiscussionSubscription::class);
    }
}
