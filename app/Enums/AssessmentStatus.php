<?php

namespace App\Enums;

enum AssessmentStatus: string
{
    case NOT_STARTED = 'not_started';
    case IN_PROGRESS = 'in_progress';
    case SUBMITTED = 'submitted';
    case UNDER_REVIEW = 'under_review';
    case COMPETENT = 'competent';
    case NOT_YET_COMPETENT = 'not_yet_competent';

    public function label(): string
    {
        return match ($this) {
            self::NOT_STARTED => 'Not Started',
            self::IN_PROGRESS => 'In Progress',
            self::SUBMITTED => 'Submitted',
            self::UNDER_REVIEW => 'Under Review',
            self::COMPETENT => 'Competent',
            self::NOT_YET_COMPETENT => 'Not Yet Competent',
        };
    }
}
