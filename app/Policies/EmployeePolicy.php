<?php

namespace App\Policies;

use App\Models\Employee;
use App\Models\User;

class EmployeePolicy
{
    public function before(User $user, string $ability): ?bool
    {
        if (! $user->is_active) {
            return false;
        }

        return null;
    }

    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isManager();
    }

    public function view(User $user, Employee $employee): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->employee_id !== null && $user->employee_id === $employee->id) {
            return true;
        }

        return $user->managesEmployee($employee);
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Employee $employee): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Employee $employee): bool
    {
        return $user->isAdmin();
    }

    public function viewSensitive(User $user, Employee $employee): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        // Managers cannot inspect subordinate identity, tax, bank, or salary fields.
        return $user->employee_id !== null && $user->employee_id === $employee->id;
    }
}
