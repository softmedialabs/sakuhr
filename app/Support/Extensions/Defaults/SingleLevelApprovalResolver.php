<?php

namespace App\Support\Extensions\Defaults;

use App\Contracts\ApprovalResolverContract;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class SingleLevelApprovalResolver implements ApprovalResolverContract
{
    public function resolveApprover(Model $employee): ?User
    {
        return null;
    }
}
