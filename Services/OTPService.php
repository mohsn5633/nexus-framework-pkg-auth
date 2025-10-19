<?php

namespace Packages\Authentication\Services;

use Nexus\Core\Config;
use Nexus\Database\Database;

class OTPService
{
    protected int $otpLength;
    protected int $expireMinutes;

    public function __construct(
        protected Config $config,
        protected Database $db
    ) {
        $this->otpLength = $config->get('auth.otp.length', 6);
        $this->expireMinutes = $config->get('auth.otp.expire', 10);
    }

    /**
     * Generate and send OTP
     */
    public function send(array $user, string $channel = 'email'): string
    {
        // Generate OTP
        $code = $this->generateCode();

        // Save to database
        $this->db->table('otp_verifications')->insert([
            'user_id' => $user['id'],
            'code' => $code,
            'channel' => $channel,
            'expires_at' => date('Y-m-d H:i:s', time() + ($this->expireMinutes * 60)),
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        // Send via channel
        $this->sendViaChannel($user, $code, $channel);

        return $code;
    }

    /**
     * Verify OTP
     */
    public function verify(array $user, string $code): bool
    {
        $otp = $this->db->table('otp_verifications')
            ->where('user_id', '=', $user['id'])
            ->where('code', '=', $code)
            ->where('expires_at', '>', date('Y-m-d H:i:s'))
            ->whereNull('verified_at')
            ->orderBy('created_at', 'DESC')
            ->first();

        if (!$otp) {
            return false;
        }

        // Mark as verified
        $this->db->table('otp_verifications')
            ->where('id', '=', $otp['id'])
            ->update(['verified_at' => date('Y-m-d H:i:s')]);

        return true;
    }

    /**
     * Generate OTP code
     */
    protected function generateCode(): string
    {
        $min = pow(10, $this->otpLength - 1);
        $max = pow(10, $this->otpLength) - 1;

        return (string) random_int($min, $max);
    }

    /**
     * Send OTP via channel
     */
    protected function sendViaChannel(array $user, string $code, string $channel): void
    {
        match($channel) {
            'email' => $this->sendViaEmail($user, $code),
            'sms' => $this->sendViaSMS($user, $code),
            'whatsapp' => $this->sendViaWhatsApp($user, $code),
            default => throw new \InvalidArgumentException("Unsupported OTP channel: {$channel}")
        };
    }

    protected function sendViaEmail(array $user, string $code): void
    {
        $to = $user['email'];
        $subject = $this->config->get('auth.otp.email.subject');
        $message = "Your verification code is: {$code}\n\nThis code will expire in {$this->expireMinutes} minutes.";

        mail($to, $subject, $message);
    }

    protected function sendViaSMS(array $user, string $code): void
    {
        $driver = $this->config->get('auth.otp.sms.driver');

        if ($driver === 'twilio') {
            $this->sendViaTwilioSMS($user['phone'], $code);
        }
    }

    protected function sendViaWhatsApp(array $user, string $code): void
    {
        $driver = $this->config->get('auth.otp.whatsapp.driver');

        if ($driver === 'twilio') {
            $this->sendViaTwilioWhatsApp($user['phone'], $code);
        }
    }

    protected function sendViaTwilioSMS(string $phone, string $code): void
    {
        $sid = env('TWILIO_SID');
        $token = env('TWILIO_AUTH_TOKEN');
        $from = env('TWILIO_FROM');

        // Use custom URL from env or default Twilio API URL
        $baseUrl = env('TWILIO_API_URL', 'https://api.twilio.com/2010-04-01');
        $url = "{$baseUrl}/Accounts/{$sid}/Messages.json";

        $data = [
            'From' => $from,
            'To' => $phone,
            'Body' => "Your verification code is: {$code}",
        ];

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
        curl_setopt($ch, CURLOPT_USERPWD, "{$sid}:{$token}");

        curl_exec($ch);
        curl_close($ch);
    }

    protected function sendViaTwilioWhatsApp(string $phone, string $code): void
    {
        $sid = env('TWILIO_SID');
        $token = env('TWILIO_AUTH_TOKEN');
        $from = env('WHATSAPP_FROM');

        // Use custom URL from env or default Twilio API URL
        $baseUrl = env('TWILIO_API_URL', 'https://api.twilio.com/2010-04-01');
        $url = "{$baseUrl}/Accounts/{$sid}/Messages.json";

        $data = [
            'From' => $from,
            'To' => 'whatsapp:' . $phone,
            'Body' => "Your verification code is: {$code}",
        ];

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
        curl_setopt($ch, CURLOPT_USERPWD, "{$sid}:{$token}");

        curl_exec($ch);
        curl_close($ch);
    }
}
