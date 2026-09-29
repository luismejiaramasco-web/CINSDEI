<?php

namespace App\Policies;

use App\Models\User;

class ProductPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canManageQuotations();
    }

    public function view(User $user): bool
    {
        return $user->canManageQuotations();
    }

    public function create(User $user): bool
    {
        return $user->canManageQuotations();
    }

    public function update(User $user): bool
    {
        return $user->canManageQuotations();
    }

    public function delete(User $user): bool
    {
        return $user->canManageQuotations();
    }
}
