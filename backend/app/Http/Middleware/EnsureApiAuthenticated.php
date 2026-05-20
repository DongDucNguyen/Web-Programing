<?php

namespace App\Http\Middleware;

use App\Services\AuthorizationService;
use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsureApiAuthenticated
{
    public function __construct(
        private AuthorizationService $authorizationService,
    ) {
    }

    public function handle(Request $request, Closure $next): mixed
    {
        $guard = 'sanctum';
        $user = Auth::guard($guard)->user();

        if (! $user) {
            $guard = (string) config('auth.defaults.guard', 'web');
            $user = Auth::guard($guard)->user();
        }

        if (! $user) {
            throw new AuthenticationException('Authentication is required to access this resource.');
        }

        $this->authorizationService->ensureActive($user);

        Auth::shouldUse($guard);
        $request->setUserResolver(static fn () => $user);

        return $next($request);
    }
}
