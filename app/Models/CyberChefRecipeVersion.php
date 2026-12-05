<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CyberChefRecipeVersion extends Model
{
    use HasFactory;

    protected $table = 'cyberchef_recipe_versions';

    protected $fillable = [
        'lab_session_id',
        'version_number',
        'input_dataset_key',
        'input_snapshot',
        'recipe_json',
        'output_snapshot',
        'output_sha256',
        'step_outputs_json',
        'is_submitted',
        'is_reset_point',
        'label',
        'saved_at',
    ];

    protected function casts(): array
    {
        return [
            'recipe_json' => 'array',
            'step_outputs_json' => 'array',
            'is_submitted' => 'boolean',
            'is_reset_point' => 'boolean',
            'saved_at' => 'datetime',
        ];
    }

    public function labSession(): BelongsTo
    {
        return $this->belongsTo(LabSession::class);
    }
}
