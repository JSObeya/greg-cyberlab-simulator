<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssessmentCriterion extends Model
{
    protected $table = 'assessment_criteria';

    protected $fillable = [
        'lab_version_id',
        'category',
        'criterion_key',
        'description',
        'rule_json',
        'max_marks',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'rule_json' => 'array',
            'max_marks' => 'float',
        ];
    }

    public function labVersion(): BelongsTo
    {
        return $this->belongsTo(LabVersion::class);
    }
}
