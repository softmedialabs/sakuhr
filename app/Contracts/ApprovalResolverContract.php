<?php

namespace App\Contracts;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

interface ApprovalResolverContract
{
    public function resolveApprover(Model $employee): ?User;
}
