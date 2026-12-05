<?php

namespace App\Models\Soc;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SocIncidentNote extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'supporting_evidence_ids_json' => 'array',
        ];
    }

    public function incident(): BelongsTo
    {
        return $this->belongsTo(SocIncident::class, 'soc_incident_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_user_id');
    }
}
