<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TraineeWorksheetResponse extends Model
{
    protected $fillable = [
        'lab_session_id',
        'worksheet_question_id',
        'response_json',
        'attached_evidence_ids_json',
        'auto_score',
        'instructor_score',
        'is_correct',
    ];

    protected function casts(): array
    {
        return [
            'response_json' => 'array',
            'attached_evidence_ids_json' => 'array',
            'auto_score' => 'float',
            'instructor_score' => 'float',
            'is_correct' => 'boolean',
        ];
    }

    public function labSession(): BelongsTo
    {
        return $this->belongsTo(LabSession::class);
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(WorksheetQuestion::class, 'worksheet_question_id');
    }
}
