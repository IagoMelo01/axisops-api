<?php

namespace App\Support;

use App\Models\Entity;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

class EntityContext
{
    /**
     * Resolve the entity identifier from the current request context.
     */
    public static function resolve(Request $request, bool $require = false): int
    {
        $user = $request->user();

        if (! $user) {
            throw new AuthorizationException('Usuário não autenticado.');
        }

        if (! $user->isSuperAdmin()) {
            return (int) $user->entity_id;
        }

        $rawEntityId = self::extractEntityId($request);

        if ($rawEntityId !== null) {
            $entityId = (int) $rawEntityId;

            if (! Entity::query()->whereKey($entityId)->exists()) {
                throw ValidationException::withMessages([
                    'entity_id' => __('validation.exists', ['attribute' => 'entity_id']),
                ]);
            }

            return $entityId;
        }

        if ($require) {
            throw ValidationException::withMessages([
                'entity_id' => __('validation.required', ['attribute' => 'entity_id']),
            ]);
        }

        return (int) $user->entity_id;
    }

    /**
     * Apply entity scoping to an eloquent query based on the authenticated user
     * or the provided request overrides. When no override is supplied by a
     * super admin, the query remains unscoped for entities.
     */
    public static function scope(Builder $query, Request $request, string $column = 'entity_id', bool $require = false): Builder
    {
        $user = $request->user();

        if (! $user) {
            throw new AuthorizationException('Usuário não autenticado.');
        }

        if (! $user->isSuperAdmin()) {
            return $query->where($column, $user->entity_id);
        }

        $rawEntityId = self::extractEntityId($request);

        if ($rawEntityId !== null) {
            $entityId = (int) $rawEntityId;

            if (! Entity::query()->whereKey($entityId)->exists()) {
                throw ValidationException::withMessages([
                    'entity_id' => __('validation.exists', ['attribute' => 'entity_id']),
                ]);
            }

            return $query->where($column, $entityId);
        }

        if ($require) {
            throw ValidationException::withMessages([
                'entity_id' => __('validation.required', ['attribute' => 'entity_id']),
            ]);
        }

        return $query;
    }

    private static function extractEntityId(Request $request): ?int
    {
        $candidates = [
            $request->input('entity_id'),
            $request->query('entity_id'),
            $request->route('entity_id'),
            $request->header('X-Entity-Id'),
        ];

        $raw = Arr::first(array_filter($candidates, fn ($value) => $value !== null && $value !== ''));

        return $raw !== null ? (int) $raw : null;
    }
}
