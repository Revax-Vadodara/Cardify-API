<?php

namespace App\Http\Middleware;

use App\Helpers\ResponseHandler;
use Closure;
use Illuminate\Http\Request;

class CheckPermission
{
    /**
     * Handle an incoming request.
     *
     * This middleware checks that:
     * 1. The user is authenticated.
     * 2. The user is active.
     * 3. The user has a role assigned within the tenant.
     * 4. The user (through their role) has the required permission.
     *
     * The required permission is passed as a parameter to the middleware.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @param  string  $permission  The required permission name (e.g. "cards:read").
     * @return mixed
     */
    public function handle(Request $request, Closure $next, $permission)
    {
        $user = $request->user();
        if (!$user) {
            return ResponseHandler::forbidden("Unauthorized. Valid authentication required.");
        }

        if (!$user->isActive()) {
            return ResponseHandler::forbidden("Access denied: user is not active.");
        }

        if (!$user->hasTenantRole()) {
            return ResponseHandler::forbidden("Access denied: no role assigned within the tenant.");
        }


        if (!$user->can($permission)) {
            return ResponseHandler::forbidden("Access denied: required permission '{$permission}' not granted.");
        }

        return $next($request);
    }
}
