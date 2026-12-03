<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EvidenceRecord extends Model
{
    protected $fillable = [
        'lab_session_id',
        'evidence_uid',
        'source_tool',
        'title',
        'summary',
        'payload_json',
        'is_verified',
        'captured_at',
    ];

    protected function casts(): array
    {
        return [
            'payload_json' => 'array',
            'is_verified' => 'boolean',
            'captured_at' => 'datetime',
        ];
    }

    public function labSession(): BelongsTo
    {
        return $this->belongsTo(LabSession::class);
    }
}
