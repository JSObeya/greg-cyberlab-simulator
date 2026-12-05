<?php

namespace App\Models\ExamCentre;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExamQuestionVersion extends Model
{
    protected $fillable = ['exam_question_id', 'version_number', 'snapshot_json', 'changelog', 'changed_by'];

    protected function casts(): array
    {
        return ['snapshot_json' => 'array'];
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(ExamQuestion::class, 'exam_question_id');
    }

    public function changer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
