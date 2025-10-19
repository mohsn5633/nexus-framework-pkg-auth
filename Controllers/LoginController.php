<?php

namespace Packages\Authentication\Controllers;

use Nexus\Http\Request;
use Nexus\Http\Response;
use Nexus\Http\Get;
use Nexus\Http\Post;
use Packages\Authentication\Services\AuthManager;
use Nexus\Session\SessionManager;

class LoginController
{
    #[Get('/login', 'auth.login')]
    public function showLoginForm(): Response
    {
        return Response::view('authentication::login');
    }

    #[Post('/login', 'auth.login.submit')]
    public function login(Request $request, AuthManager $auth, SessionManager $session): Response
    {
        $credentials = validate($request->all(), [
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $remember = $request->has('remember');

        if ($auth->attempt($credentials, $remember)) {
            $session->flash('success', 'Login successful!');

            return Response::json([
                'success' => true,
                'redirect' => '/dashboard',
                'user' => $auth->user(),
            ]);
        }

        return Response::json([
            'error' => 'Invalid credentials. Please try again.'
        ], 401);
    }

    #[Post('/logout', 'auth.logout')]
    public function logout(AuthManager $auth, SessionManager $session): Response
    {
        $auth->logout();
        $session->flash('success', 'You have been logged out.');

        return Response::json([
            'success' => true,
            'redirect' => '/login'
        ]);
    }
}
