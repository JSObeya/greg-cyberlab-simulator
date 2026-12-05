<?php

namespace App\Models\Soc;

use Illuminate\Database\Eloquent\Model;

class SocMitreTechnique extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'mitigation_controls_json' => 'array',
        ];
    }
}
