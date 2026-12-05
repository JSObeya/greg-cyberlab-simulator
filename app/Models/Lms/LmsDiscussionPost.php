<?php

namespace App\Models\Lms;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LmsDiscussionPost extends Model
{
    protected $fillable = [
        'lms_discussion_thread_id', 'author_id', 'body',
        'is_instructor_answer', 'is_reported', 'is_hidden',
    ];

    protected function casts(): array
    {
        return [
            'is_instructor_answer' => 'boolean',
            'is_reported' => 'boolean',
            'is_hidden' => 'boolean',
        ];
    }

    public function thread(): BelongsTo
    {
        return $this->belongsTo(LmsDiscussionThread::class, 'lms_discussion_thread_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }
}
