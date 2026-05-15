<?php

namespace App\Policies;

use App\Models\Entity;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class EntityPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function view(User $user, Entity $entity): bool
    {
        return $user->isSuperAdmin() || $user->entity_id === $entity->id;
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function update(User $user, Entity $entity): bool
    {
        return $user->isSuperAdmin();
    }

    public function delete(User $user, Entity $entity): bool
    {
        return $user->isSuperAdmin() && $entity->slug !== Entity::SLUG_SUPER_ADMIN;
    }

    public function restore(User $user, Entity $entity): bool
    {
        return false;
    }

    public function forceDelete(User $user, Entity $entity): bool
    {
        return false;
    }
}
