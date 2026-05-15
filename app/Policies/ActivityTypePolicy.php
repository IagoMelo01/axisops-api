<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\ActivityType;
use App\Models\User;

class ActivityTypePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin()
            || $user->hasRole(UserRole::ADMIN, UserRole::DRIVER, UserRole::MECHANIC);
    }

    public function view(User $user, ActivityType $activityType): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->hasRole(UserRole::ADMIN, UserRole::DRIVER, UserRole::MECHANIC)
            && $user->entity_id === $activityType->entity_id;
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, ActivityType $activityType): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->isAdmin() && $user->entity_id === $activityType->entity_id;
    }

    public function delete(User $user, ActivityType $activityType): bool
    {
        return $this->update($user, $activityType);
    }

    public function restore(User $user, ActivityType $activityType): bool
    {
        return false;
    }

    public function forceDelete(User $user, ActivityType $activityType): bool
    {
        return false;
    }
}
