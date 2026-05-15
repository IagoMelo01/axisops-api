<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Checklist;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ChecklistPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->hasRole(UserRole::ADMIN, UserRole::DRIVER, UserRole::MECHANIC);
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Checklist $checklist): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->hasRole(UserRole::ADMIN, UserRole::DRIVER, UserRole::MECHANIC)
            && $user->entity_id === $checklist->entity_id;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->hasRole(UserRole::ADMIN, UserRole::DRIVER, UserRole::MECHANIC);
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Checklist $checklist): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->hasRole(UserRole::ADMIN, UserRole::DRIVER, UserRole::MECHANIC)
            && $user->entity_id === $checklist->entity_id;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Checklist $checklist): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->isAdmin() && $user->entity_id === $checklist->entity_id;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Checklist $checklist): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->isAdmin() && $user->entity_id === $checklist->entity_id;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Checklist $checklist): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->isAdmin() && $user->entity_id === $checklist->entity_id;
    }
}
