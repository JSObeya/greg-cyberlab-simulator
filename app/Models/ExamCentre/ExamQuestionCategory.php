<?php

namespace App\Models\ExamCentre;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExamQuestionCategory extends Model
{
    protected $fillable = ['name', 'slug', 'description', 'parent_id', 'sort_order'];

    public function questions(): HasMany
    {
        return $this->hasMany(ExamQuestion::class, 'category_id');
    }
}
