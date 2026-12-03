<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class LabVersion extends Model
{
    use HasFactory;

    protected $fillable = [
        'laboratory_id',
        'version_number',
        'status',
        'changelog',
        'default_time_limit_minutes',
        'published_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
        ];
    }

    public function laboratory(): BelongsTo
    {
        return $this->belongsTo(Laboratory::class);
    }

    public function scenario(): HasOne
    {
        return $this->hasOne(LabScenario::class);
    }

    public function componentConfigurations(): HasMany
    {
        return $this->hasMany(ComponentConfiguration::class);
    }

    public function worksheetTemplate(): HasOne
    {
        return $this->hasOne(WorksheetTemplate::class);
    }

    public function assessmentCriteria(): HasMany
    {
        return $this->hasMany(AssessmentCriterion::class)->orderBy('sort_order');
    }
}
