<?php

namespace App\Models\ExamCentre;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExamSection extends Model
{
    protected $fillable = [
        'examination_id', 'title', 'section_type', 'selection_mode',
        'selection_criteria_json', 'weight_percent', 'pass_mark_percent', 'sort_order',
    ];

    protected function casts(): array
    {
        return ['selection_criteria_json' => 'array'];
    }

    public function examination(): BelongsTo
    {
        return $this->belongsTo(Examination::class);
    }

    public function sectionQuestions(): HasMany
    {
        return $this->hasMany(ExamSectionQuestion::class)->orderBy('sort_order');
    }
}
