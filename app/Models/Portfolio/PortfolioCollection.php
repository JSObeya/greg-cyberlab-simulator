<?php

namespace App\Models\Portfolio;

use App\Models\Trainee;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class PortfolioCollection extends Model
{
    protected $guarded = [];

    public function trainee(): BelongsTo
    {
        return $this->belongsTo(Trainee::class);
    }

    public function evidenceRecords(): BelongsToMany
    {
        return $this->belongsToMany(
            PortfolioEvidenceRecord::class,
            'portfolio_collection_items',
            'portfolio_collection_id',
            'portfolio_evidence_record_id'
        )->withPivot('sort_order')->orderBy('portfolio_collection_items.sort_order')->withTimestamps();
    }
}
