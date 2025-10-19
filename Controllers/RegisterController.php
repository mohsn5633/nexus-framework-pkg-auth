<?php

namespace Packages\Authentication\Controllers;

use Nexus\Http\Request;
use Nexus\Http\Response;
use Nexus\Http\Get;
use Nexus\Http\Post;
use Nexus\Database\Database;
use Packages\Authentication\Services\AuthManager;
use Packages\Authentication\Services\OTPService;
use Nexus\Session\SessionManager;

class RegisterController
{
    #[Get('/register', 'auth.register')]
    public function showRegisterForm(): Response
    {
        return Response::view('authentication::register');
    }

    #[Post('/register', 'auth.register.submit')]
    public function register(
        Request $request,
        Database $db,
        AuthManager $auth,
        OTPService $otp,
        SessionManager $session
    ): Response {
        $data = validate($request->all(), [
            'name' => 'required|min:3|max:255',
            'email' => 'required|email|unique:users,email',
            'phone' => 'required|unique:users,phone',
            'password' => 'required|min:8|confirmed',
        ]);

        // Hash password
        $data['password'] = password_hash($data['password'], PASSWORD_BCRYPT);
        $data['created_at'] = date('Y-m-d H:i:s');
        $data['updated_at'] = date('Y-m-d H:i:s');

        // Create user
        $userId = $db->table('users')->insert($data);

        // Get created user
        $user = $db->table('users')->find($userId);

        // Send email verification OTP
        if (config('auth.registration.email_verification')) {
            $otp->send($user, 'email');
        }

        // Auto-login if enabled
        if (config('auth.registration.auto_login')) {
            $auth->login($user);
        }

        $session->flash('success', 'Registration successful! Please verify your email.');

        return Response::json([
            'success' => true,
            'message' => 'Registration successful!',
            'user' => $user,
            'redirect' => '/verify-email'
        ]);
    }
}
