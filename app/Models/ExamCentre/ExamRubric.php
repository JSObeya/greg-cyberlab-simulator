<?php

namespace App\Models\ExamCentre;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExamRubric extends Model
{
    protected $fillable = ['exam_question_id', 'title', 'criteria_json', 'max_marks'];

    protected function casts(): array
    {
        return ['criteria_json' => 'array'];
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(ExamQuestion::class, 'exam_question_id');
    }
}
