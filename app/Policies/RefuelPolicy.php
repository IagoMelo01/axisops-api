<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Refuel;
use App\Models\User;

class RefuelPolicy
{
    public function viewAny(User $user): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->hasRole(UserRole::ADMIN, UserRole::DRIVER, UserRole::MECHANIC);
    }

    public function view(User $user, Refuel $refuel): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->entity_id === $refuel->entity_id
            && $user->company_id === optional($refuel->vehicle)->company_id;
    }

    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::ADMIN, UserRole::DRIVER, UserRole::MECHANIC);
    }

    public function update(User $user, Refuel $refuel): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if ($user->isAdmin()) {
            return $user->entity_id === $refuel->entity_id
                && $user->company_id === optional($refuel->vehicle)->company_id;
        }

        return $user->entity_id === $refuel->entity_id
            && $user->id === $refuel->user_id
            && $user->company_id === optional($refuel->vehicle)->company_id;
    }

    public function delete(User $user, Refuel $refuel): bool
    {
        return $this->update($user, $refuel);
    }

    public function restore(User $user, Refuel $refuel): bool
    {
        return false;
    }

    public function forceDelete(User $user, Refuel $refuel): bool
    {
        return false;
    }
}
