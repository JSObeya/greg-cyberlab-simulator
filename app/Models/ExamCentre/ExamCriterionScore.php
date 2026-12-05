<?php

namespace App\Models\ExamCentre;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExamCriterionScore extends Model
{
    protected $fillable = ['exam_candidate_response_id', 'criterion_key', 'awarded_marks', 'max_marks', 'comment', 'assessor_id'];

    public function response(): BelongsTo
    {
        return $this->belongsTo(ExamCandidateResponse::class, 'exam_candidate_response_id');
    }
}
