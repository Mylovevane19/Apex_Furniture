<?php

namespace App\Http\Middleware;

use App\Enums\Role;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Usage: ->middleware('role:admin,sales_manager')
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user || ! $user->is_active) {
            abort(403, 'Your account is not active.');
        }

        $allowed = array_map(fn (string $r) => Role::from($r), $roles);

        if (! in_array($user->role, $allowed, true)) {
            abort(403, 'Your role does not have access to this area.');
        }

        return $next($request);
    }
}
