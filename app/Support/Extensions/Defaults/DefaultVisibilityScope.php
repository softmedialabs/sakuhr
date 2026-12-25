<?php

namespace App\Support\Extensions\Defaults;

use App\Contracts\VisibilityScopeContract;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class DefaultVisibilityScope implements VisibilityScopeContract
{
    public function apply(Builder $query, User $user, string $resource): Builder
    {
        return $query;
    }
}
