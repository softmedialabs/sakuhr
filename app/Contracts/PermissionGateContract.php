<?php

namespace App\Contracts;

use App\Models\User;

interface PermissionGateContract
{
    public function hasRole(User $user, string $role): bool;

    public function allows(User $user, string $ability, mixed $target = null): bool;
}
