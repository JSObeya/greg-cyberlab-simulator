<?php

namespace App\Models\Lms;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LmsPathway extends Model
{
    protected $fillable = [
        'code', 'title', 'slug', 'target_audience', 'description',
        'level', 'is_sequential', 'is_published', 'sort_order', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'is_sequential' => 'boolean',
            'is_published' => 'boolean',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(LmsPathwayItem::class)->orderBy('sort_order');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
