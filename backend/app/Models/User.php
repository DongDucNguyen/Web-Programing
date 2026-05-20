<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;


#[Fillable([
    'full_name',
    'email',
    'password',
    'employee_code',
    'phone',
    'date_of_birth',
    'gender',
    'department',
    'position',
    'employment_type',
    'base_salary',
    'hourly_rate',
    'start_date',
    'role',
    'status',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    public const ROLE_ADMIN = 'ADMIN';
    public const ROLE_EMPLOYEE = 'EMPLOYEE';

    public const STATUS_ACTIVE = 'ACTIVE';
    public const STATUS_INACTIVE = 'INACTIVE';
    public const STATUS_LOCKED = 'LOCKED';

    public const GENDER_MALE = 'MALE';
    public const GENDER_FEMALE = 'FEMALE';
    public const GENDER_OTHER = 'OTHER';

    public const EMPLOYMENT_TYPE_FULL_TIME = 'FULL_TIME';
    public const EMPLOYMENT_TYPE_PART_TIME = 'PART_TIME';
    public const EMPLOYMENT_TYPE_CONTRACT = 'CONTRACT';



    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'date_of_birth' => 'date',
            'start_date' => 'date',
            'last_login_at' => 'datetime',
            'base_salary' => 'decimal:2',
            'hourly_rate' => 'decimal:2',
            'deleted_at' => 'datetime',
        ];
    }

    public function getDisplayNameAttribute(): string
    {
        return (string) ($this->getAttribute('full_name') ?: $this->getAttribute('email'));
    }

    public function primaryRole(): ?string
    {
        $role = $this->getAttribute('role');

        return is_string($role) && $role !== '' ? $role : null;
    }

    public function isActive(): bool
    {
        $status = $this->getAttribute('status');

        return ! is_string($status) || $status === '' || strtoupper($status) === 'ACTIVE';
    }

    public static function availableRoles(): array
    {
        return [
            self::ROLE_ADMIN,
            self::ROLE_EMPLOYEE,
        ];
    }

    public static function statuses(): array
    {
        return [
            self::STATUS_ACTIVE,
            self::STATUS_INACTIVE,
            self::STATUS_LOCKED,
        ];
    }

    public static function genders(): array
    {
        return [
            self::GENDER_MALE,
            self::GENDER_FEMALE,
            self::GENDER_OTHER,
        ];
    }

    public static function employmentTypes(): array
    {
        return [
            self::EMPLOYMENT_TYPE_FULL_TIME,
            self::EMPLOYMENT_TYPE_PART_TIME,
            self::EMPLOYMENT_TYPE_CONTRACT,
        ];
    }
}


