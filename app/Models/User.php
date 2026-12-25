<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Support\Extensions\SakuHr;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

/** @phpstan-consistent-constructor */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'is_active',
        'employee_id',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Register model lifecycle hooks.
     */
    protected static function booted(): void
    {
        SakuHr::applyModelHooks(new static);
    }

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
            'is_active' => 'boolean',
        ];
    }

    /**
     * Get the employee linked to this user account.
     *
     * @return BelongsTo<Employee, $this>
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /**
     * Determine whether the user holds the HR admin role.
     */
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /**
     * Determine whether the user holds the manager role.
     */
    public function isManager(): bool
    {
        return $this->role === 'manager';
    }

    /**
     * Determine whether the user holds the employee role.
     */
    public function isEmployee(): bool
    {
        return $this->role === 'employee';
    }

    /**
     * Determine whether this manager oversees the given employee directly or via department ownership.
     */
    public function managesEmployee(Employee $employee): bool
    {
        if (! $this->isManager() || $this->employee_id === null) {
            return false;
        }

        if ($employee->manager_id === $this->employee_id) {
            return true;
        }

        if ($employee->department_id === null) {
            return false;
        }

        if ($employee->relationLoaded('department')) {
            return $employee->department?->manager_id === $this->employee_id;
        }

        return Department::query()
            ->whereKey($employee->department_id)
            ->where('manager_id', $this->employee_id)
            ->exists();
    }
}
