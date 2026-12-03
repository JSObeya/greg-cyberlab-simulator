<?php

namespace App\Enums;

enum RoleSlug: string
{
    case SUPER_ADMIN = 'super_admin';
    case TRAINING_ADMIN = 'training_admin';
    case INSTRUCTOR = 'instructor';
    case TRAINEE = 'trainee';

    public function label(): string
    {
        return match ($this) {
            self::SUPER_ADMIN => 'Super Administrator',
            self::TRAINING_ADMIN => 'Training Administrator',
            self::INSTRUCTOR => 'Instructor / Assessor',
            self::TRAINEE => 'Trainee',
        };
    }

    public function isAdmin(): bool
    {
        return in_array($this, [self::SUPER_ADMIN, self::TRAINING_ADMIN], true);
    }
}
