<?php

namespace App\Support\Extensions\Defaults;

use App\Contracts\PermissionGateContract;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

class RolePermissionGate implements PermissionGateContract
{
    public function hasRole(User $user, string $role): bool
    {
        return $user->getAttribute('role') === $role;
    }

    public function allows(User $user, string $ability, mixed $target = null): bool
    {
        return Gate::forUser($user)->allows($ability, $target ?? []);
    }
}
