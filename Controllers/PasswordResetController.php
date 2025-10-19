<?php

namespace Packages\Authentication\Controllers;

use Nexus\Http\Request;
use Nexus\Http\Response;
use Nexus\Http\Get;
use Nexus\Http\Post;
use Nexus\Database\Database;
use Nexus\Session\SessionManager;

class PasswordResetController
{
    #[Get('/forgot-password', 'auth.password.request')]
    public function showLinkRequestForm(): Response
    {
        return Response::view('authentication::forgot-password');
    }

    #[Post('/forgot-password', 'auth.password.email')]
    public function sendResetLinkEmail(
        Request $request,
        Database $db,
        SessionManager $session
    ): Response {
        $data = validate($request->all(), [
            'email' => 'required|email',
        ]);

        $user = $db->table('users')->where('email', '=', $data['email'])->first();

        if (!$user) {
            return Response::json([
                'error' => 'We cannot find a user with that email address.'
            ], 404);
        }

        // Generate reset token
        $token = bin2hex(random_bytes(32));

        // Delete old tokens
        $db->table('password_resets')
            ->where('email', '=', $data['email'])
            ->delete();

        // Save new token
        $db->table('password_resets')->insert([
            'email' => $data['email'],
            'token' => hash('sha256', $token),
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        // Send email with reset link
        $resetLink = config('app.url') . "/reset-password?token={$token}&email=" . urlencode($data['email']);

        $message = "Click the link below to reset your password:\n\n{$resetLink}\n\nThis link will expire in 60 minutes.";

        mail($data['email'], 'Password Reset Request', $message);

        $session->flash('success', 'We have emailed your password reset link!');

        return Response::json([
            'success' => true,
            'message' => 'Password reset link sent to your email.',
        ]);
    }

    #[Get('/reset-password', 'auth.password.reset')]
    public function showResetForm(Request $request): Response
    {
        $token = $request->query('token');
        $email = $request->query('email');

        return Response::view('authentication::reset-password', compact('token', 'email'));
    }

    #[Post('/reset-password', 'auth.password.update')]
    public function reset(Request $request, Database $db, SessionManager $session): Response
    {
        $data = validate($request->all(), [
            'token' => 'required',
            'email' => 'required|email',
            'password' => 'required|min:8|confirmed',
        ]);

        // Find token
        $reset = $db->table('password_resets')
            ->where('email', '=', $data['email'])
            ->where('token', '=', hash('sha256', $data['token']))
            ->first();

        if (!$reset) {
            return Response::json([
                'error' => 'Invalid or expired reset token.'
            ], 400);
        }

        // Check if token expired (60 minutes)
        $createdAt = strtotime($reset['created_at']);
        if (time() - $createdAt > 3600) {
            return Response::json([
                'error' => 'Reset token has expired.'
            ], 400);
        }

        // Update password
        $hashedPassword = password_hash($data['password'], PASSWORD_BCRYPT);

        $db->table('users')
            ->where('email', '=', $data['email'])
            ->update([
                'password' => $hashedPassword,
                'updated_at' => date('Y-m-d H:i:s'),
            ]);

        // Delete reset token
        $db->table('password_resets')
            ->where('email', '=', $data['email'])
            ->delete();

        $session->flash('success', 'Your password has been reset!');

        return Response::json([
            'success' => true,
            'message' => 'Password reset successfully!',
            'redirect' => '/login'
        ]);
    }
}
