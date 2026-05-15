<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, ...$roles)
    {
        $user = $request->user();

        if (! $user) {
            abort(HttpResponse::HTTP_UNAUTHORIZED, 'Unauthenticated.');
        }

        if (empty($roles)) {
            return $next($request);
        }

        $allowedRoles = array_filter(array_map(
            static fn (string $role) => UserRole::tryFrom(strtoupper($role)),
            $roles
        ));

        if (empty($allowedRoles)) {
            abort(HttpResponse::HTTP_FORBIDDEN, 'Role guard misconfigured.');
        }

        if (! $user->hasRole(...$allowedRoles)) {
            abort(HttpResponse::HTTP_FORBIDDEN, 'This action is unauthorized.');
        }

        return $next($request);
    }
}
