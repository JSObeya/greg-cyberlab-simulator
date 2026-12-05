<?php

namespace App\Models\Lms;

use App\Models\Course;
use App\Models\Trainee;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LmsCertificate extends Model
{
    protected $fillable = [
        'certificate_number', 'verification_token', 'trainee_id', 'course_id',
        'certificate_type', 'title', 'trainee_name_snapshot', 'course_title_snapshot',
        'signatory_name', 'signatory_title', 'accreditation_notice',
        'issued_at', 'issued_by', 'status', 'revocation_reason', 'revoked_by',
        'revoked_at', 'replaced_by_id', 'audit_history_json',
    ];

    protected function casts(): array
    {
        return [
            'issued_at' => 'datetime',
            'revoked_at' => 'datetime',
            'audit_history_json' => 'array',
        ];
    }

    public function trainee(): BelongsTo
    {
        return $this->belongsTo(Trainee::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function revoker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'revoked_by');
    }
}
