<?php

namespace Packages\Authentication\Middleware;

use Nexus\Http\Middleware;
use Nexus\Http\Request;
use Nexus\Http\Response;
use Packages\Authentication\Services\AuthManager;

class AuthMiddleware extends Middleware
{
    public function __construct(
        protected AuthManager $auth
    ) {
    }

    public function handle(Request $request, \Closure $next, ?string $guard = null): Response
    {
        if ($guard) {
            $authGuard = $this->auth->guard($guard);
        } else {
            $authGuard = $this->auth->guard();
        }

        if ($authGuard->guest()) {
            return Response::json([
                'error' => 'Unauthenticated.',
                'redirect' => '/login'
            ], 401);
        }

        return $next($request);
    }
}
