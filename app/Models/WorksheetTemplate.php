<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WorksheetTemplate extends Model
{
    protected $fillable = [
        'lab_version_id',
        'title',
        'instructions',
        'sections_json',
    ];

    protected function casts(): array
    {
        return [
            'sections_json' => 'array',
        ];
    }

    public function labVersion(): BelongsTo
    {
        return $this->belongsTo(LabVersion::class);
    }

    public function questions(): HasMany
    {
        return $this->hasMany(WorksheetQuestion::class)->orderBy('question_order');
    }
}
