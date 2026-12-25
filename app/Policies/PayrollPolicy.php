<?php

namespace App\Policies;

use App\Models\Payslip;
use App\Models\User;

class PayrollPolicy
{
    public function before(User $user, string $ability): ?bool
    {
        if (! $user->is_active) {
            return false;
        }

        return null;
    }

    public function managePayroll(User $user): bool
    {
        return $user->isAdmin();
    }

    public function viewPayslip(User $user, Payslip $payslip): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        // Managers cannot view or download subordinate payslips.
        return $user->employee_id !== null && $user->employee_id === $payslip->employee_id;
    }

    public function downloadPayslip(User $user, Payslip $payslip): bool
    {
        return $this->viewPayslip($user, $payslip);
    }
}
