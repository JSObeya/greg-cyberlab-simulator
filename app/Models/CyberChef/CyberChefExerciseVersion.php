<?php

namespace App\Models\CyberChef;

use App\Models\CyberChefExercise;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CyberChefExerciseVersion extends Model
{
    protected $table = 'cyberchef_exercise_versions';

    protected $fillable = [
        'cyberchef_exercise_id',
        'version_number',
        'status',
        'change_summary',
        'snapshot_json',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'snapshot_json' => 'array',
        ];
    }

    public function exercise(): BelongsTo
    {
        return $this->belongsTo(CyberChefExercise::class, 'cyberchef_exercise_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
