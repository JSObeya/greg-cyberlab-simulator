<?php

namespace App\Models\CyberChef;

use App\Models\Trainee;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CyberChefSavedRecipe extends Model
{
    protected $table = 'cyberchef_saved_recipes';

    protected $fillable = [
        'user_id',
        'trainee_id',
        'title',
        'category',
        'notes',
        'recipe_json',
        'source_dataset_uid',
        'source_exercise_code',
        'is_approved_evidence',
    ];

    protected function casts(): array
    {
        return [
            'recipe_json' => 'array',
            'is_approved_evidence' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function trainee(): BelongsTo
    {
        return $this->belongsTo(Trainee::class);
    }
}
