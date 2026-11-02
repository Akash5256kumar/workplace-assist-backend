<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use App\Support\ApiException;
use App\Support\ErrorCode;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Role-based access control (NFR-05): `role:employee` / `role:office_assistant`.
 * Deactivated users are rejected on every call (FR-01).
 */
class EnsureRole
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();
        if (! $user->is_active) {
            throw new ApiException(ErrorCode::AccountInactive, 403);
        }
        if ($roles !== [] && ! in_array($user->role, array_map(UserRole::from(...), $roles), true)) {
            throw new ApiException(ErrorCode::Forbidden, 403);
        }

        return $next($request);
    }
}
