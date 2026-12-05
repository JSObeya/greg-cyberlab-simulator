<?php

namespace App\Models\Ctf;

use App\Models\Laboratory;
use App\Models\Lms\LmsCompetency;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CtfChallenge extends Model
{
    public const CATEGORIES = [
        'cryptography' => 'Cryptography',
        'cyberchef' => 'CyberChef',
        'file_integrity' => 'File Integrity',
        'digital_forensics' => 'Digital Forensics',
        'packet_analysis' => 'Packet Analysis',
        'log_investigation' => 'Log Investigation',
        'linux_permissions' => 'Linux Permissions',
        'secure_configuration' => 'Secure Configuration',
        'threat_intelligence' => 'Threat Intelligence',
        'incident_response' => 'Incident Response',
    ];

    protected $guarded = [];

    /**
     * Strictly hide answer hashes and encrypted flag references from EVERY JSON / Inertia serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'flag_hash',
        'flag_encrypted',
    ];

    protected function casts(): array
    {
        return [
            'approved_files_json' => 'array',
            'required_tools_json' => 'array',
            'hints_json' => 'array',
            'case_sensitive' => 'boolean',
            'is_published' => 'boolean',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(CtfEvent::class, 'ctf_event_id');
    }

    public function competency(): BelongsTo
    {
        return $this->belongsTo(LmsCompetency::class, 'competency_id');
    }

    public function laboratory(): BelongsTo
    {
        return $this->belongsTo(Laboratory::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function solves(): HasMany
    {
        return $this->hasMany(CtfSolve::class);
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(CtfSubmission::class);
    }

    public function hintUnlocks(): HasMany
    {
        return $this->hasMany(CtfHintUnlock::class);
    }
}
