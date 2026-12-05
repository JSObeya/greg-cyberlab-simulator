<?php

namespace App\Models\Lms;

use App\Models\Course;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LmsResource extends Model
{
    protected $fillable = [
        'course_id', 'category', 'title', 'description', 'file_path',
        'original_filename', 'external_url', 'mime_type', 'file_size_bytes',
        'version_label', 'version_history_json', 'access_scope', 'tags_json', 'uploaded_by',
    ];

    protected function casts(): array
    {
        return [
            'version_history_json' => 'array',
            'tags_json' => 'array',
        ];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
