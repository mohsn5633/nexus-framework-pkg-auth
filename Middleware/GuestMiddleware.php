<?php

namespace Packages\Authentication\Middleware;

use Nexus\Http\Middleware;
use Nexus\Http\Request;
use Nexus\Http\Response;
use Packages\Authentication\Services\AuthManager;

class GuestMiddleware extends Middleware
{
    public function __construct(
        protected AuthManager $auth
    ) {
    }

    public function handle(Request $request, \Closure $next): Response
    {
        if ($this->auth->check()) {
            return Response::redirect('/dashboard');
        }

        return $next($request);
    }
}
