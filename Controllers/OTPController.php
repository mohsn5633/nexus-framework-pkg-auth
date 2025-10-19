<?php

namespace Packages\Authentication\Controllers;

use Nexus\Http\Request;
use Nexus\Http\Response;
use Nexus\Http\Get;
use Nexus\Http\Post;
use Nexus\Database\Database;
use Packages\Authentication\Services\OTPService;
use Nexus\Session\SessionManager;

class OTPController
{
    #[Get('/verify-otp', 'auth.otp.form')]
    public function showVerifyForm(): Response
    {
        return Response::view('authentication::verify-otp');
    }

    #[Post('/otp/send', 'auth.otp.send')]
    public function send(
        Request $request,
        Database $db,
        OTPService $otp,
        SessionManager $session
    ): Response {
        $data = validate($request->all(), [
            'identifier' => 'required', // email or phone
            'channel' => 'required|in:email,sms,whatsapp',
        ]);

        // Find user by email or phone
        $user = $db->table('users')
            ->where('email', '=', $data['identifier'])
            ->orWhere('phone', '=', $data['identifier'])
            ->first();

        if (!$user) {
            return Response::json([
                'error' => 'User not found.'
            ], 404);
        }

        // Check rate limiting
        $lastOTP = $db->table('otp_verifications')
            ->where('user_id', '=', $user['id'])
            ->orderBy('created_at', 'DESC')
            ->first();

        if ($lastOTP) {
            $timeSinceLastOTP = time() - strtotime($lastOTP['created_at']);
            $throttle = config('auth.otp.throttle', 60);

            if ($timeSinceLastOTP < $throttle) {
                $wait = $throttle - $timeSinceLastOTP;
                return Response::json([
                    'error' => "Please wait {$wait} seconds before requesting another OTP."
                ], 429);
            }
        }

        // Send OTP
        $code = $otp->send($user, $data['channel']);

        $session->flash('success', 'OTP sent successfully!');

        return Response::json([
            'success' => true,
            'message' => 'OTP sent successfully!',
        ]);
    }

    #[Post('/otp/verify', 'auth.otp.verify')]
    public function verify(
        Request $request,
        Database $db,
        OTPService $otp,
        SessionManager $session
    ): Response {
        $data = validate($request->all(), [
            'identifier' => 'required',
            'code' => 'required|digits:6',
        ]);

        $user = $db->table('users')
            ->where('email', '=', $data['identifier'])
            ->orWhere('phone', '=', $data['identifier'])
            ->first();

        if (!$user) {
            return Response::json([
                'error' => 'User not found.'
            ], 404);
        }

        if ($otp->verify($user, $data['code'])) {
            // Mark as verified
            $db->table('users')
                ->where('id', '=', $user['id'])
                ->update([
                    'email_verified_at' => date('Y-m-d H:i:s'),
                    'phone_verified_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);

            $session->flash('success', 'Verification successful!');

            return Response::json([
                'success' => true,
                'message' => 'Verification successful!',
                'redirect' => '/dashboard'
            ]);
        }

        return Response::json([
            'error' => 'Invalid or expired OTP.'
        ], 400);
    }
}
