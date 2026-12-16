<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class User extends Authenticatable
{
    use HasFactory;
    use Notifiable;

    public const ROLE_STUDENT = 'student';
    public const ROLE_COORDINATOR = 'coordinator';
    public const ROLE_ADMIN = 'admin';

    public const ROLES = [self::ROLE_STUDENT, self::ROLE_COORDINATOR, self::ROLE_ADMIN];

    protected $fillable = ['full_name', 'email', 'phone_number', 'staff_number', 'password', 'role', 'is_active'];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'is_active' => 'boolean',
    ];

    public static function roleLabelFor(string $role): string
    {
        return match ($role) {
            self::ROLE_STUDENT => __('messages.student_role'),
            self::ROLE_COORDINATOR => __('messages.coordinator'),
            self::ROLE_ADMIN => __('messages.administrator'),
            default => ucfirst($role),
        };
    }

    public function roleLabel(): string
    {
        return self::roleLabelFor((string) $this->role);
    }

    public function isStudent(): bool
    {
        return $this->role === self::ROLE_STUDENT;
    }

    public function isCoordinator(): bool
    {
        return $this->role === self::ROLE_COORDINATOR;
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function student(): HasOne
    {
        return $this->hasOne(Student::class);
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(Approval::class, 'approver_user_id');
    }
}
