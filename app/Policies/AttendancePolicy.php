<?php

namespace App\Policies;

use App\Models\Attendance;
use App\Models\User;

class AttendancePolicy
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
        return true;
    }

    public function view(User $user, Attendance $attendance): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->employee_id !== null && $user->employee_id === $attendance->employee_id) {
            return true;
        }

        return $attendance->employee !== null && $user->managesEmployee($attendance->employee);
    }

    public function record(User $user, ?Attendance $attendance = null): bool
    {
        if ($user->employee_id === null) {
            return false;
        }

        if ($attendance === null) {
            return true;
        }

        return $user->employee_id === $attendance->employee_id;
    }

    public function export(User $user): bool
    {
        return $user->isAdmin();
    }
}
