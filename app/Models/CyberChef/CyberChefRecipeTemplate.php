<?php

namespace App\Models\CyberChef;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CyberChefRecipeTemplate extends Model
{
    protected $table = 'cyberchef_recipe_templates';

    protected $fillable = [
        'template_code',
        'title',
        'category',
        'difficulty',
        'description',
        'learning_notes',
        'recipe_json',
        'dataset_id',
        'is_official',
        'is_published',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'recipe_json' => 'array',
            'is_official' => 'boolean',
            'is_published' => 'boolean',
        ];
    }

    public function dataset(): BelongsTo
    {
        return $this->belongsTo(CyberChefDataset::class, 'dataset_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
