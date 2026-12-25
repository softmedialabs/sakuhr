<?php

namespace App\Contracts;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

interface VisibilityScopeContract
{
    /**
     * Restrict a query builder according to the authenticated user's visibility rules.
     *
     * @param  Builder<Model>  $query
     * @return Builder<Model>
     */
    public function apply(Builder $query, User $user, string $resource): Builder;
}
