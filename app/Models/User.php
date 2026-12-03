<?php

namespace App\Models;

use App\Enums\RoleSlug;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'role_id',
        'name',
        'email',
        'password',
        'status',
        'phone',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $with = ['role'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function trainee(): HasOne
    {
        return $this->hasOne(Trainee::class);
    }

    public function instructor(): HasOne
    {
        return $this->hasOne(Instructor::class);
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(ActivityAuditLog::class);
    }

    public function roleSlug(): ?string
    {
        return $this->role?->slug;
    }

    public function hasRole(RoleSlug|string ...$roles): bool
    {
        $slug = $this->roleSlug();
        if ($slug === null) {
            return false;
        }

        foreach ($roles as $role) {
            $value = $role instanceof RoleSlug ? $role->value : $role;
            if ($slug === $value) {
                return true;
            }
        }

        return false;
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole(RoleSlug::SUPER_ADMIN);
    }

    public function isTrainingAdmin(): bool
    {
        return $this->hasRole(RoleSlug::TRAINING_ADMIN);
    }

    public function isAdmin(): bool
    {
        return $this->hasRole(RoleSlug::SUPER_ADMIN, RoleSlug::TRAINING_ADMIN);
    }

    public function isInstructor(): bool
    {
        return $this->hasRole(RoleSlug::INSTRUCTOR);
    }

    public function isTrainee(): bool
    {
        return $this->hasRole(RoleSlug::TRAINEE);
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }
}
