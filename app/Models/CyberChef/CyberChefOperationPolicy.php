<?php

namespace App\Models\CyberChef;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CyberChefOperationPolicy extends Model
{
    protected $table = 'cyberchef_operation_policies';

    protected $fillable = [
        'code',
        'name',
        'description',
        'permitted_categories_json',
        'permitted_operations_json',
        'blocked_operations_json',
        'max_file_size_kb',
        'max_recipe_steps',
        'timeout_ms',
        'allow_auto_bake',
        'is_default',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'permitted_categories_json' => 'array',
            'permitted_operations_json' => 'array',
            'blocked_operations_json' => 'array',
            'allow_auto_bake' => 'boolean',
            'is_default' => 'boolean',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
