<?php

namespace App\Models\ExamCentre;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ExamAttemptQuestion extends Model
{
    protected $fillable = [
        'exam_attempt_id', 'exam_section_id', 'exam_question_id', 'question_order',
        'question_snapshot_json', 'shuffled_options_json', 'correct_mapping_json', 'max_marks',
    ];

    protected function casts(): array
    {
        return [
            'question_snapshot_json' => 'array',
            'shuffled_options_json' => 'array',
            'correct_mapping_json' => 'array',
        ];
    }

    public function attempt(): BelongsTo
    {
        return $this->belongsTo(ExamAttempt::class, 'exam_attempt_id');
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(ExamSection::class, 'exam_section_id');
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(ExamQuestion::class, 'exam_question_id');
    }

    public function response(): HasOne
    {
        return $this->hasOne(ExamCandidateResponse::class);
    }
}
