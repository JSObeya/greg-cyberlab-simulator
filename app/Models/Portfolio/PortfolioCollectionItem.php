<?php

namespace App\Models\Portfolio;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PortfolioCollectionItem extends Model
{
    protected $guarded = [];

    public function collection(): BelongsTo
    {
        return $this->belongsTo(PortfolioCollection::class, 'portfolio_collection_id');
    }

    public function evidenceRecord(): BelongsTo
    {
        return $this->belongsTo(PortfolioEvidenceRecord::class, 'portfolio_evidence_record_id');
    }
}
