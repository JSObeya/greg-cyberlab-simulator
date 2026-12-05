<?php

namespace App\Models\ExamCentre;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExamResultRelease extends Model
{
    protected $fillable = ['examination_id', 'policy', 'released_by', 'released_at', 'notes'];

    protected function casts(): array
    {
        return ['released_at' => 'datetime'];
    }

    public function examination(): BelongsTo
    {
        return $this->belongsTo(Examination::class);
    }

    public function releaser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'released_by');
    }
}
