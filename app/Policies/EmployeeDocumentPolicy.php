<?php

namespace App\Policies;

use App\Models\EmployeeDocument;
use App\Models\User;

class EmployeeDocumentPolicy
{
    public function before(User $user, string $ability): ?bool
    {
        if (! $user->is_active) {
            return false;
        }

        return null;
    }

    public function view(User $user, EmployeeDocument $document): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        // Managers are denied access to subordinate identity and contract documents.
        return $user->employee_id !== null && $user->employee_id === $document->employee_id;
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, EmployeeDocument $document): bool
    {
        return $user->isAdmin();
    }
}
