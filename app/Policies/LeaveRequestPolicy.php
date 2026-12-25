<?php

namespace App\Policies;

use App\Models\LeaveRequest;
use App\Models\User;

class LeaveRequestPolicy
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

    public function view(User $user, LeaveRequest $leaveRequest): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->employee_id !== null && $user->employee_id === $leaveRequest->employee_id) {
            return true;
        }

        return $leaveRequest->employee !== null && $user->managesEmployee($leaveRequest->employee);
    }

    public function create(User $user): bool
    {
        return $user->employee_id !== null;
    }

    public function approve(User $user, LeaveRequest $leaveRequest): bool
    {
        if ($leaveRequest->status !== 'pending') {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        if ($user->employee_id !== null && $user->employee_id === $leaveRequest->employee_id) {
            return false;
        }

        return $leaveRequest->employee !== null && $user->managesEmployee($leaveRequest->employee);
    }

    public function cancel(User $user, LeaveRequest $leaveRequest): bool
    {
        if ($user->isAdmin()) {
            return in_array($leaveRequest->status, ['pending', 'approved'], true);
        }

        return $user->employee_id !== null
            && $user->employee_id === $leaveRequest->employee_id
            && $leaveRequest->status === 'pending';
    }
}
