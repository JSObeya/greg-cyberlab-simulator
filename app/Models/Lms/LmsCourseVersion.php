<?php

namespace App\Models\Lms;

use App\Models\Course;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LmsCourseVersion extends Model
{
    protected $fillable = ['course_id', 'version_number', 'snapshot_json', 'changelog', 'published_by', 'published_at'];

    protected function casts(): array
    {
        return [
            'snapshot_json' => 'array',
            'published_at' => 'datetime',
        ];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function publisher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by');
    }
}
