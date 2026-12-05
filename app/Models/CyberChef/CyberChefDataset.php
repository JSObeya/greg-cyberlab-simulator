<?php

namespace App\Models\CyberChef;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CyberChefDataset extends Model
{
    protected $table = 'cyberchef_datasets';

    protected $fillable = [
        'dataset_uid',
        'title',
        'domain',
        'source_module',
        'source_lab_code',
        'description',
        'content_type',
        'encoding',
        'sample_data',
        'sha256_hash',
        'recommended_operations_json',
        'is_harmless_verified',
        'is_published',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'recommended_operations_json' => 'array',
            'is_harmless_verified' => 'boolean',
            'is_published' => 'boolean',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
