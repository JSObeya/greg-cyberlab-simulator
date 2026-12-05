<?php

namespace App\Models\Lms;

use App\Models\Course;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LmsCourseCategory extends Model
{
    protected $fillable = ['name', 'slug', 'description', 'sort_order'];

    public function courses(): HasMany
    {
        return $this->hasMany(Course::class, 'category_id');
    }
}
