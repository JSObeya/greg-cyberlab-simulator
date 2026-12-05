<?php

namespace App\Models\Soc;

use App\Models\Trainee;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SocEvidenceItem extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'artifact_payload_json' => 'array',
            'chain_of_custody_json' => 'array',
            'captured_at' => 'datetime',
        ];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(SocSession::class, 'soc_session_id');
    }

    public function incident(): BelongsTo
    {
        return $this->belongsTo(SocIncident::class, 'soc_incident_id');
    }

    public function trainee(): BelongsTo
    {
        return $this->belongsTo(Trainee::class);
    }
}
