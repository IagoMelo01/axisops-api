<?php

// app/Policies/UserPolicy.php
namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class UserPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, User $model): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->isAdmin()
            && $user->entity_id === $model->entity_id
            && $user->company_id === $model->company_id;
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, User $model): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->isAdmin()
            && $user->entity_id === $model->entity_id
            && $user->company_id === $model->company_id;
    }

    public function delete(User $user, User $model): bool
    {
        // não permitir que admin exclua a si próprio
        if ($user->isSuperAdmin()) {
            return $user->id !== $model->id;
        }

        return $user->isAdmin()
            && $user->entity_id === $model->entity_id
            && $user->company_id === $model->company_id
            && $user->id !== $model->id;
    }
}
