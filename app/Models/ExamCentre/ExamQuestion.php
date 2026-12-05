<?php

namespace App\Models\ExamCentre;

use App\Models\Lms\LmsCompetency;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ExamQuestion extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'question_uid', 'category_id', 'subject_name', 'topic', 'question_type',
        'difficulty', 'learning_outcome', 'competency_id', 'question_text',
        'media_path', 'reading_passage', 'config_json', 'answer_key_json',
        'scoring_rubric_json', 'explanation', 'marks', 'partial_credit_json',
        'allow_option_shuffle', 'tags_json', 'author_id', 'reviewer_id',
        'status', 'version_number',
    ];

    protected function casts(): array
    {
        return [
            'config_json' => 'array',
            'answer_key_json' => 'array',
            'scoring_rubric_json' => 'array',
            'partial_credit_json' => 'array',
            'tags_json' => 'array',
            'allow_option_shuffle' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ExamQuestionCategory::class, 'category_id');
    }

    public function competency(): BelongsTo
    {
        return $this->belongsTo(LmsCompetency::class, 'competency_id');
    }

    public function options(): HasMany
    {
        return $this->hasMany(ExamQuestionOption::class)->orderBy('option_order');
    }

    public function versions(): HasMany
    {
        return $this->hasMany(ExamQuestionVersion::class)->orderByDesc('version_number');
    }

    public function rubrics(): HasMany
    {
        return $this->hasMany(ExamRubric::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }
}
