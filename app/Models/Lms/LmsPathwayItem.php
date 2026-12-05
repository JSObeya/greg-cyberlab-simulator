<?php

namespace App\Models\Lms;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LmsPathwayItem extends Model
{
    protected $fillable = [
        'lms_pathway_id', 'item_type', 'item_id', 'title',
        'prerequisite_item_id', 'is_mandatory', 'sort_order',
    ];

    protected function casts(): array
    {
        return ['is_mandatory' => 'boolean'];
    }

    public function pathway(): BelongsTo
    {
        return $this->belongsTo(LmsPathway::class, 'lms_pathway_id');
    }
}
