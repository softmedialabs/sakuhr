<?php

namespace App\Policies;

use App\Models\User;

class CompanySettingsPolicy
{
    public function before(User $user, string $ability): ?bool
    {
        if (! $user->is_active) {
            return false;
        }

        return null;
    }

    public function manageSettings(User $user): bool
    {
        return $user->isAdmin();
    }
}
