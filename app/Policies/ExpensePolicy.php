<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Expense;
use App\Models\User;

class ExpensePolicy
{
    public function viewAny(User $user): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->hasRole(UserRole::ADMIN, UserRole::DRIVER, UserRole::MECHANIC);
    }

    public function view(User $user, Expense $expense): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->entity_id === $expense->entity_id
            && $user->company_id === optional($expense->vehicle)->company_id;
    }

    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::ADMIN, UserRole::DRIVER, UserRole::MECHANIC);
    }

    public function update(User $user, Expense $expense): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if ($user->isAdmin()) {
            return $user->entity_id === $expense->entity_id
                && $user->company_id === optional($expense->vehicle)->company_id;
        }

        return $user->entity_id === $expense->entity_id
            && $user->id === $expense->user_id
            && $user->company_id === optional($expense->vehicle)->company_id;
    }

    public function delete(User $user, Expense $expense): bool
    {
        return $this->update($user, $expense);
    }

    public function restore(User $user, Expense $expense): bool
    {
        return false;
    }

    public function forceDelete(User $user, Expense $expense): bool
    {
        return false;
    }
}
