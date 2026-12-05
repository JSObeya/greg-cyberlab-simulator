<?php

namespace App\Models\Soc;

use Illuminate\Database\Eloquent\Model;

class SocThreatIndicator extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_benign_fp' => 'boolean',
            'tags_json' => 'array',
        ];
    }
}
