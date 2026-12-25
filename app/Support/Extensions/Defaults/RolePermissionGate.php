<?php

namespace App\Support\Extensions\Defaults;

use App\Contracts\PermissionGateContract;
use App\Models\User;

class RolePermissionGate implements PermissionGateContract
{
    public function hasRole(User $user, string $role): bool
    {
        return $user->getAttribute('role') === $role;
    }

    public function allows(User $user, string $ability, mixed $target = null): bool
    {
        // Conservative default until policy wiring lands in the auth task.
        return false;
    }
}
