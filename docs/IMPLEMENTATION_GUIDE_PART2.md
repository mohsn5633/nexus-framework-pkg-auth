# Authentication Package - Part 2: Controllers, Middleware & More

## 8. Controllers/LoginController.php

```php
<?php

namespace Packages\Authentication\Controllers;

use Nexus\Http\Request;
use Nexus\Http\Response;
use Nexus\Http\Route\Get;
use Nexus\Http\Route\Post;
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
```

---

## 9. Controllers/RegisterController.php

```php
<?php

namespace Packages\Authentication\Controllers;

use Nexus\Http\Request;
use Nexus\Http\Response;
use Nexus\Http\Route\Get;
use Nexus\Http\Route\Post;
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
```

---

## 10. Controllers/PasswordResetController.php

```php
<?php

namespace Packages\Authentication\Controllers;

use Nexus\Http\Request;
use Nexus\Http\Response;
use Nexus\Http\Route\Get;
use Nexus\Http\Route\Post;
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
```

---

## 11. Controllers/OTPController.php

```php
<?php

namespace Packages\Authentication\Controllers;

use Nexus\Http\Request;
use Nexus\Http\Response;
use Nexus\Http\Route\Get;
use Nexus\Http\Route\Post;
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
```

---

## 12. Middleware/AuthMiddleware.php

```php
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
```

---

## 13. Middleware/GuestMiddleware.php

```php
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
```

---

## 14. Database Migrations

### create_users_table.sql

```sql
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    phone VARCHAR(20) UNIQUE,
    email_verified_at TIMESTAMP NULL,
    phone_verified_at TIMESTAMP NULL,
    password VARCHAR(255) NOT NULL,
    remember_token VARCHAR(100),
    two_factor_enabled BOOLEAN DEFAULT FALSE,
    two_factor_secret VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX(email),
    INDEX(phone)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

### create_password_resets_table.sql

```sql
CREATE TABLE IF NOT EXISTS password_resets (
    email VARCHAR(255) NOT NULL,
    token VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX(email),
    INDEX(token)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

### create_otp_verifications_table.sql

```sql
CREATE TABLE IF NOT EXISTS otp_verifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    code VARCHAR(10) NOT NULL,
    channel VARCHAR(20) NOT NULL COMMENT 'email, sms, whatsapp',
    expires_at TIMESTAMP NOT NULL,
    verified_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX(user_id),
    INDEX(code),
    INDEX(expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

### create_personal_access_tokens_table.sql

```sql
CREATE TABLE IF NOT EXISTS personal_access_tokens (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    name VARCHAR(255) NOT NULL,
    token VARCHAR(64) UNIQUE NOT NULL,
    abilities TEXT,
    last_used_at TIMESTAMP NULL,
    expires_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX(user_id),
    INDEX(token)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

---

## 15. Helper Functions

Add to `src/helpers.php`:

```php
if (!function_exists('auth')) {
    /**
     * Get the auth manager or guard
     */
    function auth(?string $guard = null): mixed
    {
        $auth = app(\Packages\Authentication\Services\AuthManager::class);

        if ($guard) {
            return $auth->guard($guard);
        }

        return $auth;
    }
}
```

---

## 16. Routes (routes/auth.php)

```php
<?php

use Nexus\Http\Router;
use Packages\Authentication\Controllers\LoginController;
use Packages\Authentication\Controllers\RegisterController;
use Packages\Authentication\Controllers\PasswordResetController;
use Packages\Authentication\Controllers\OTPController;

// Note: These are example routes. In Nexus, routes are defined via attributes on controller methods.
// The middleware is applied via the #[Get/Post] attributes.

// Guest routes (login, register, etc.)
// Already defined in controllers with attributes

// Protected routes
// Use middleware: ['auth'] in your controllers
```

---

## Installation Steps

1. **Copy all files** to `packages/Authentication/` directory

2. **Run migrations**:
```bash
mysql -u username -p database_name < packages/Authentication/database/migrations/create_users_table.sql
mysql -u username -p database_name < packages/Authentication/database/migrations/create_password_resets_table.sql
mysql -u username -p database_name < packages/Authentication/database/migrations/create_otp_verifications_table.sql
mysql -u username -p database_name < packages/Authentication/database/migrations/create_personal_access_tokens_table.sql
```

3. **Configure .env**:
```env
AUTH_GUARD=web
REGISTRATION_ENABLED=true
EMAIL_VERIFICATION=true

OTP_DEFAULT_CHANNEL=email
SMS_DRIVER=twilio
TWILIO_SID=your_sid
TWILIO_AUTH_TOKEN=your_token
TWILIO_FROM=+1234567890
```

4. **Package auto-loads** on next request

## Usage Example

```php
// In any controller
use Packages\Authentication\Services\AuthManager;
use Packages\Authentication\Services\OTPService;

#[Get('/dashboard', middleware: ['auth'])]
public function dashboard(AuthManager $auth)
{
    $user = $auth->user();
    return view('dashboard', compact('user'));
}

// Send OTP
public function sendOTP(OTPService $otp)
{
    $user = auth()->user();
    $otp->send($user, 'whatsapp');
}
```

That's it! You now have a complete authentication system! 🎉
