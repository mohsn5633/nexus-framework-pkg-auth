# Authentication Package - Complete Implementation Guide

This guide contains all the code needed to implement the authentication package. Create each file as specified below.

## Directory Structure

```
packages/Authentication/
├── Package.php                          # Main package class
├── config/
│   └── auth.php                         # Configuration (already created)
├── Services/
│   ├── AuthManager.php                  # Main authentication manager
│   ├── AuthService.php                  # High-level auth service
│   ├── OTPService.php                   # OTP generation and verification
│   └── PasswordResetService.php         # Password reset logic
├── Guards/
│   ├── GuardInterface.php               # Guard contract
│   ├── SessionGuard.php                 # Session-based authentication
│   └── TokenGuard.php                   # API token authentication
├── Providers/
│   └── UserProvider.php                 # User retrieval logic
├── Models/
│   ├── User.php                         # User model
│   ├── OTPVerification.php              # OTP model
│   └── PersonalAccessToken.php          # API token model
├── Controllers/
│   ├── LoginController.php              # Login logic
│   ├── RegisterController.php           # Registration logic
│   ├── PasswordResetController.php      # Password reset
│   └── OTPController.php                # OTP verification
├── Middleware/
│   ├── AuthMiddleware.php               # Authentication middleware
│   └── GuestMiddleware.php              # Guest-only middleware
├── Notifications/
│   ├── OTPNotification.php              # OTP notification
│   └── PasswordResetNotification.php    # Password reset email
├── database/
│   └── migrations/
│       ├── create_users_table.sql
│       ├── create_password_resets_table.sql
│       ├── create_otp_verifications_table.sql
│       └── create_personal_access_tokens_table.sql
├── routes/
│   └── auth.php                         # Authentication routes
└── views/
    ├── login.blade.php
    ├── register.blade.php
    ├── forgot-password.blade.php
    ├── reset-password.blade.php
    └── verify-otp.blade.php
```

---

## 1. Package.php

```php
<?php

namespace Packages\Authentication;

use Nexus\Core\Package as BasePackage;
use Packages\Authentication\Services\AuthManager;
use Packages\Authentication\Middleware\AuthMiddleware;
use Packages\Authentication\Middleware\GuestMiddleware;

class Package extends BasePackage
{
    public function register(): void
    {
        // Register AuthManager as singleton
        $this->app->singleton(AuthManager::class, function($app) {
            return new AuthManager($app->make('config'), $app);
        });

        // Register alias
        $this->app->alias(AuthManager::class, 'auth');

        // Merge config
        $this->mergeConfigFrom(__DIR__ . '/config/auth.php', 'auth');
    }

    public function boot(): void
    {
        // Register routes
        $this->loadRoutes();

        // Register middleware
        $this->registerMiddleware();

        // Publish migrations
        $this->loadMigrations();
    }

    protected function loadRoutes(): void
    {
        if (file_exists(__DIR__ . '/routes/auth.php')) {
            require __DIR__ . '/routes/auth.php';
        }
    }

    protected function registerMiddleware(): void
    {
        $router = $this->app->make(\Nexus\Http\Router::class);
        $router->middleware('auth', AuthMiddleware::class);
        $router->middleware('guest', GuestMiddleware::class);
    }

    protected function loadMigrations(): void
    {
        // Migration loading logic
    }

    protected function mergeConfigFrom(string $path, string $key): void
    {
        $config = $this->app->make('config');
        $existing = $config->get($key, []);
        $package = require $path;
        $config->set($key, array_merge($package, $existing));
    }
}
```

---

## 2. Services/AuthManager.php

```php
<?php

namespace Packages\Authentication\Services;

use Nexus\Core\Config;
use Nexus\Core\Application;
use Packages\Authentication\Guards\GuardInterface;
use Packages\Authentication\Guards\SessionGuard;
use Packages\Authentication\Guards\TokenGuard;
use Packages\Authentication\Providers\UserProvider;

class AuthManager
{
    protected array $guards = [];
    protected ?string $defaultGuard = null;

    public function __construct(
        protected Config $config,
        protected Application $app
    ) {
        $this->defaultGuard = $config->get('auth.default', 'web');
    }

    /**
     * Get a guard instance
     */
    public function guard(?string $name = null): GuardInterface
    {
        $name = $name ?? $this->defaultGuard;

        if (!isset($this->guards[$name])) {
            $this->guards[$name] = $this->createGuard($name);
        }

        return $this->guards[$name];
    }

    /**
     * Create a guard instance
     */
    protected function createGuard(string $name): GuardInterface
    {
        $config = $this->config->get("auth.guards.{$name}");

        if (!$config) {
            throw new \InvalidArgumentException("Auth guard [{$name}] is not defined.");
        }

        $provider = $this->createUserProvider($config['provider']);

        return match($config['driver']) {
            'session' => new SessionGuard($provider, $this->app->make('session')),
            'token' => new TokenGuard($provider, $this->app->make('config')),
            default => throw new \InvalidArgumentException("Unsupported guard driver [{$config['driver']}]")
        };
    }

    /**
     * Create user provider
     */
    protected function createUserProvider(string $name): UserProvider
    {
        $config = $this->config->get("auth.providers.{$name}");

        if (!$config) {
            throw new \InvalidArgumentException("User provider [{$name}] is not defined.");
        }

        return new UserProvider($config, $this->app->make('database'));
    }

    /**
     * Get current user
     */
    public function user(): ?array
    {
        return $this->guard()->user();
    }

    /**
     * Get user ID
     */
    public function id(): ?int
    {
        return $this->guard()->id();
    }

    /**
     * Check if user is authenticated
     */
    public function check(): bool
    {
        return $this->guard()->check();
    }

    /**
     * Check if user is guest
     */
    public function guest(): bool
    {
        return !$this->check();
    }

    /**
     * Attempt to authenticate
     */
    public function attempt(array $credentials, bool $remember = false): bool
    {
        return $this->guard()->attempt($credentials, $remember);
    }

    /**
     * Login user
     */
    public function login(array $user, bool $remember = false): void
    {
        $this->guard()->login($user, $remember);
    }

    /**
     * Logout user
     */
    public function logout(): void
    {
        $this->guard()->logout();
    }

    /**
     * Dynamically pass to default guard
     */
    public function __call(string $method, array $parameters): mixed
    {
        return $this->guard()->$method(...$parameters);
    }
}
```

---

## 3. Guards/GuardInterface.php

```php
<?php

namespace Packages\Authentication\Guards;

interface GuardInterface
{
    public function user(): ?array;
    public function id(): ?int;
    public function check(): bool;
    public function guest(): bool;
    public function attempt(array $credentials, bool $remember = false): bool;
    public function login(array $user, bool $remember = false): void;
    public function logout(): void;
}
```

---

## 4. Guards/SessionGuard.php

```php
<?php

namespace Packages\Authentication\Guards;

use Nexus\Session\SessionManager;
use Packages\Authentication\Providers\UserProvider;

class SessionGuard implements GuardInterface
{
    protected ?array $user = null;

    public function __construct(
        protected UserProvider $provider,
        protected SessionManager $session
    ) {
        $this->loadUserFromSession();
    }

    public function user(): ?array
    {
        return $this->user;
    }

    public function id(): ?int
    {
        return $this->user['id'] ?? null;
    }

    public function check(): bool
    {
        return $this->user !== null;
    }

    public function guest(): bool
    {
        return !$this->check();
    }

    public function attempt(array $credentials, bool $remember = false): bool
    {
        $user = $this->provider->retrieveByCredentials($credentials);

        if (!$user) {
            return false;
        }

        if (!$this->provider->validateCredentials($user, $credentials)) {
            return false;
        }

        $this->login($user, $remember);

        return true;
    }

    public function login(array $user, bool $remember = false): void
    {
        $this->user = $user;
        $this->session->put('auth_user_id', $user['id']);
        $this->session->regenerate();

        if ($remember) {
            $this->createRememberToken($user);
        }
    }

    public function logout(): void
    {
        $this->user = null;
        $this->session->forget('auth_user_id');
        $this->session->regenerate();
    }

    protected function loadUserFromSession(): void
    {
        $userId = $this->session->get('auth_user_id');

        if ($userId) {
            $this->user = $this->provider->retrieveById($userId);
        }
    }

    protected function createRememberToken(array $user): void
    {
        $token = bin2hex(random_bytes(32));
        $this->provider->updateRememberToken($user['id'], $token);

        // Set cookie for 30 days
        setcookie('remember_token', $token, time() + (30 * 24 * 60 * 60), '/', '', true, true);
    }
}
```

---

## 5. Guards/TokenGuard.php

```php
<?php

namespace Packages\Authentication\Guards;

use Nexus\Core\Config;
use Packages\Authentication\Providers\UserProvider;

class TokenGuard implements GuardInterface
{
    protected ?array $user = null;
    protected ?string $token = null;

    public function __construct(
        protected UserProvider $provider,
        protected Config $config
    ) {
        $this->token = $this->getTokenFromRequest();

        if ($this->token) {
            $this->loadUserFromToken();
        }
    }

    public function user(): ?array
    {
        return $this->user;
    }

    public function id(): ?int
    {
        return $this->user['id'] ?? null;
    }

    public function check(): bool
    {
        return $this->user !== null;
    }

    public function guest(): bool
    {
        return !$this->check();
    }

    public function attempt(array $credentials, bool $remember = false): bool
    {
        // Token guard doesn't support attempt
        return false;
    }

    public function login(array $user, bool $remember = false): void
    {
        $this->user = $user;
    }

    public function logout(): void
    {
        if ($this->token) {
            $this->provider->revokeToken($this->token);
        }

        $this->user = null;
        $this->token = null;
    }

    protected function getTokenFromRequest(): ?string
    {
        // Get from Authorization header
        if (isset($_SERVER['HTTP_AUTHORIZATION'])) {
            $auth = $_SERVER['HTTP_AUTHORIZATION'];
            if (str_starts_with($auth, 'Bearer ')) {
                return substr($auth, 7);
            }
        }

        // Get from query parameter
        if (isset($_GET['api_token'])) {
            return $_GET['api_token'];
        }

        return null;
    }

    protected function loadUserFromToken(): void
    {
        $this->user = $this->provider->retrieveByToken($this->token);
    }
}
```

---

## 6. Providers/UserProvider.php

```php
<?php

namespace Packages\Authentication\Providers;

use Nexus\Database\Database;

class UserProvider
{
    protected string $table;
    protected string $model;

    public function __construct(
        protected array $config,
        protected Database $db
    ) {
        $this->table = $config['table'];
        $this->model = $config['model'] ?? null;
    }

    public function retrieveById(int $id): ?array
    {
        return $this->db->table($this->table)
            ->where('id', '=', $id)
            ->first();
    }

    public function retrieveByCredentials(array $credentials): ?array
    {
        $query = $this->db->table($this->table);

        foreach ($credentials as $key => $value) {
            if ($key !== 'password') {
                $query->where($key, '=', $value);
            }
        }

        return $query->first();
    }

    public function retrieveByToken(string $token): ?array
    {
        $tokenRecord = $this->db->table('personal_access_tokens')
            ->where('token', '=', hash('sha256', $token))
            ->where('expires_at', '>', date('Y-m-d H:i:s'))
            ->orWhereNull('expires_at')
            ->first();

        if (!$tokenRecord) {
            return null;
        }

        return $this->retrieveById($tokenRecord['user_id']);
    }

    public function validateCredentials(array $user, array $credentials): bool
    {
        return password_verify($credentials['password'], $user['password']);
    }

    public function updateRememberToken(int $userId, string $token): void
    {
        $this->db->table($this->table)
            ->where('id', '=', $userId)
            ->update(['remember_token' => $token]);
    }

    public function revokeToken(string $token): void
    {
        $this->db->table('personal_access_tokens')
            ->where('token', '=', hash('sha256', $token))
            ->delete();
    }
}
```

---

## 7. Services/OTPService.php

```php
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

        $url = "https://api.twilio.com/2010-04-01/Accounts/{$sid}/Messages.json";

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

        $url = "https://api.twilio.com/2010-04-01/Accounts/{$sid}/Messages.json";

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
```

---

*This is Part 1 of the implementation guide. The file continues with Controllers, Middleware, Models, Migrations, Routes, and Views in the next section.*

---

## Continue in IMPLEMENTATION_GUIDE_PART2.md...
