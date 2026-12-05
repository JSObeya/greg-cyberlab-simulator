<?php

namespace App\Models\Lms;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LmsDiscussionSubscription extends Model
{
    protected $fillable = ['lms_discussion_thread_id', 'user_id'];

    public function thread(): BelongsTo
    {
        return $this->belongsTo(LmsDiscussionThread::class, 'lms_discussion_thread_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
