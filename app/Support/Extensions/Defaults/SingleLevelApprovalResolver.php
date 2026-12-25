<?php

namespace App\Support\Extensions\Defaults;

use App\Contracts\ApprovalResolverContract;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class SingleLevelApprovalResolver implements ApprovalResolverContract
{
    /**
     * Resolve the active direct manager account, falling back to the first active HR admin.
     */
    public function resolveApprover(Model $employee): ?User
    {
        if ($employee instanceof Employee && $employee->manager_id !== null) {
            $managerUser = User::query()
                ->where('employee_id', $employee->manager_id)
                ->where('is_active', true)
                ->orderBy('id')
                ->first();

            if ($managerUser instanceof User) {
                return $managerUser;
            }
        }

        return User::query()
            ->where('role', 'admin')
            ->where('is_active', true)
            ->orderBy('id')
            ->first();
    }
}
