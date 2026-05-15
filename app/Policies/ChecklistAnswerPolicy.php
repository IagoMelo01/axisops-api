<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\ChecklistAnswer;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ChecklistAnswerPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        // todos podem ler
        return $user->hasRole(UserRole::ADMIN, UserRole::DRIVER, UserRole::MECHANIC);
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, ChecklistAnswer $checklistAnswer): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->hasRole(UserRole::ADMIN, UserRole::DRIVER, UserRole::MECHANIC)
            && $user->entity_id === $checklistAnswer->entity_id;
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
    public function update(User $user, ChecklistAnswer $checklistAnswer): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->hasRole(UserRole::ADMIN, UserRole::DRIVER, UserRole::MECHANIC)
            && $user->entity_id === $checklistAnswer->entity_id;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, ChecklistAnswer $checklistAnswer): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->isAdmin() && $user->entity_id === $checklistAnswer->entity_id;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, ChecklistAnswer $checklistAnswer): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->isAdmin() && $user->entity_id === $checklistAnswer->entity_id;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, ChecklistAnswer $checklistAnswer): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->isAdmin() && $user->entity_id === $checklistAnswer->entity_id;
    }
}
