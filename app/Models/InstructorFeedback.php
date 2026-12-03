<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InstructorFeedback extends Model
{
    protected $table = 'instructor_feedback';

    protected $fillable = [
        'assessment_result_id',
        'lab_session_id',
        'instructor_id',
        'feedback_text',
        'rubric_notes_json',
    ];

    protected function casts(): array
    {
        return [
            'rubric_notes_json' => 'array',
        ];
    }

    public function assessmentResult(): BelongsTo
    {
        return $this->belongsTo(AssessmentResult::class);
    }

    public function labSession(): BelongsTo
    {
        return $this->belongsTo(LabSession::class);
    }

    public function instructor(): BelongsTo
    {
        return $this->belongsTo(Instructor::class);
    }
}
