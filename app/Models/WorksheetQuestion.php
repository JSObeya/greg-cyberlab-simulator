<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WorksheetQuestion extends Model
{
    protected $fillable = [
        'worksheet_template_id',
        'section_key',
        'question_order',
        'question_type',
        'prompt',
        'config_json',
        'answer_key_json',
        'max_marks',
        'assessment_category',
    ];

    protected function casts(): array
    {
        return [
            'config_json' => 'array',
            'answer_key_json' => 'array',
            'max_marks' => 'float',
        ];
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(WorksheetTemplate::class, 'worksheet_template_id');
    }

    public function responses(): HasMany
    {
        return $this->hasMany(TraineeWorksheetResponse::class);
    }
}
