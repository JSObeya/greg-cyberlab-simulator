<?php

namespace App\Models\Portfolio;

use App\Models\Course;
use App\Models\ExamCentre\Examination;
use App\Models\Laboratory;
use App\Models\LabSession;
use App\Models\Lms\LmsCompetency;
use App\Models\Soc\SocSession;
use App\Models\Trainee;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PortfolioEvidenceRecord extends Model
{
    public const EVIDENCE_CATEGORIES = [
        'completed_worksheet' => 'Completed Laboratory Worksheet',
        'topology_snapshot' => 'Network Topology Snapshot',
        'terminal_history' => 'Simulated Terminal Command History',
        'nmap_discovery' => 'Nmap Discovery Results',
        'packet_analysis' => 'Synthetic Packet Analysis Findings',
        'crypto_verification' => 'Cryptographic Verification Results',
        'cyberchef_recipe' => 'CyberChef Recipe & Approved Output',
        'security_config' => 'Security Configuration Snapshot',
        'incident_report' => 'Incident Investigation Report',
        'risk_register' => 'Risk Register',
        'forensic_report' => 'Digital Forensic Report',
        'chain_of_custody' => 'Chain-of-Custody Form',
        'instructor_assessment' => 'Instructor Assessment Record',
        'capstone_project' => 'Capstone Project',
    ];

    public const ACCESS_RESTRICTIONS = [
        'trainee_and_staff' => 'Trainee & Authorized Instructors/Admins',
        'instructor_only' => 'Instructors & Administrators Only',
        'restricted_audit' => 'Restricted Examination/Audit Board Only',
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'artifact_payload_json' => 'array',
            'is_latest_version' => 'boolean',
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    public function trainee(): BelongsTo
    {
        return $this->belongsTo(Trainee::class);
    }

    public function parentRecord(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_record_id');
    }

    public function childVersions(): HasMany
    {
        return $this->hasMany(self::class, 'parent_record_id')->orderBy('version_number');
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function laboratory(): BelongsTo
    {
        return $this->belongsTo(Laboratory::class);
    }

    public function examination(): BelongsTo
    {
        return $this->belongsTo(Examination::class);
    }

    public function labSession(): BelongsTo
    {
        return $this->belongsTo(LabSession::class);
    }

    public function socSession(): BelongsTo
    {
        return $this->belongsTo(SocSession::class);
    }

    public function competency(): BelongsTo
    {
        return $this->belongsTo(LmsCompetency::class, 'competency_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(PortfolioReview::class)->latest('reviewed_at');
    }

    public function collections(): BelongsToMany
    {
        return $this->belongsToMany(
            PortfolioCollection::class,
            'portfolio_collection_items',
            'portfolio_evidence_record_id',
            'portfolio_collection_id'
        )->withPivot('sort_order')->withTimestamps();
    }
}
