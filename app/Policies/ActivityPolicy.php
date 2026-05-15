<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Activity;
use App\Models\User;

class ActivityPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin()
            || $user->hasRole(UserRole::ADMIN, UserRole::DRIVER, UserRole::MECHANIC);
    }

    public function view(User $user, Activity $activity): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->hasRole(UserRole::ADMIN, UserRole::DRIVER, UserRole::MECHANIC)
            && $user->entity_id === $activity->entity_id;
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin()
            || $user->hasRole(UserRole::ADMIN, UserRole::DRIVER, UserRole::MECHANIC);
    }

    public function update(User $user, Activity $activity): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->hasRole(UserRole::ADMIN, UserRole::DRIVER, UserRole::MECHANIC)
            && $user->entity_id === $activity->entity_id;
    }

    public function delete(User $user, Activity $activity): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->isAdmin() && $user->entity_id === $activity->entity_id;
    }

    public function restore(User $user, Activity $activity): bool
    {
        return false;
    }

    public function forceDelete(User $user, Activity $activity): bool
    {
        return false;
    }
}
