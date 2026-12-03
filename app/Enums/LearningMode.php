<?php

namespace App\Enums;

enum LearningMode: string
{
    case GUIDED = 'guided';
    case INDEPENDENT = 'independent';
    case ASSESSMENT = 'assessment';

    public function label(): string
    {
        return match ($this) {
            self::GUIDED => 'Guided Practice',
            self::INDEPENDENT => 'Independent Practice',
            self::ASSESSMENT => 'Competency Assessment',
        };
    }

    public function allowsHints(): bool
    {
        return $this !== self::ASSESSMENT;
    }
}
