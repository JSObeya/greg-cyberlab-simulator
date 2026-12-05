<?php

namespace App\Models\ExamCentre;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExamVersion extends Model
{
    protected $fillable = ['examination_id', 'version_number', 'frozen_snapshot_json', 'published_by', 'published_at'];

    protected function casts(): array
    {
        return ['frozen_snapshot_json' => 'array', 'published_at' => 'datetime'];
    }

    public function examination(): BelongsTo
    {
        return $this->belongsTo(Examination::class);
    }
}
