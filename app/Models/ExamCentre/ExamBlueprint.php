<?php

namespace App\Models\ExamCentre;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExamBlueprint extends Model
{
    protected $fillable = ['code', 'title', 'description', 'distribution_json', 'total_marks', 'created_by'];

    protected function casts(): array
    {
        return ['distribution_json' => 'array'];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
