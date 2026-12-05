<?php

namespace App\Models\Lms;

use App\Models\LabSession;
use App\Models\Trainee;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LmsAssignmentSubmission extends Model
{
    protected $fillable = [
        'lms_assignment_id', 'trainee_id', 'group_name', 'text_response',
        'file_path', 'original_filename', 'lab_session_id', 'cyberchef_session_id',
        'status', 'score', 'is_zero_confirmed', 'feedback', 'graded_by',
        'graded_at', 'submitted_at', 'attempt_number', 'course_version_snapshot',
    ];

    protected function casts(): array
    {
        return [
            'is_zero_confirmed' => 'boolean',
            'graded_at' => 'datetime',
            'submitted_at' => 'datetime',
        ];
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(LmsAssignment::class, 'lms_assignment_id');
    }

    public function trainee(): BelongsTo
    {
        return $this->belongsTo(Trainee::class);
    }

    public function labSession(): BelongsTo
    {
        return $this->belongsTo(LabSession::class, 'lab_session_id');
    }

    public function cyberchefSession(): BelongsTo
    {
        return $this->belongsTo(LabSession::class, 'cyberchef_session_id');
    }

    public function grader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'graded_by');
    }
}
