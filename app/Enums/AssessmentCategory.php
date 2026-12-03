<?php

namespace App\Enums;

enum AssessmentCategory: string
{
    case COMPONENT = 'component';
    case PROCEDURE = 'procedure';
    case EVIDENCE = 'evidence';
    case WORKSHEET = 'worksheet';
    case RECOMMENDATIONS = 'recommendations';

    public function label(): string
    {
        return match ($this) {
            self::COMPONENT => 'Component Identification & Configuration',
            self::PROCEDURE => 'Practical Procedure',
            self::EVIDENCE => 'Evidence Collection & Analysis',
            self::WORKSHEET => 'Worksheet Completion',
            self::RECOMMENDATIONS => 'Security Recommendations & Safe Practice',
        };
    }

    public function defaultMaxMarks(): int
    {
        return match ($this) {
            self::COMPONENT => 20,
            self::PROCEDURE => 30,
            self::EVIDENCE => 25,
            self::WORKSHEET => 15,
            self::RECOMMENDATIONS => 10,
        };
    }
}
