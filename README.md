# Nexus Authentication Package

A comprehensive authentication package for Nexus Framework with advanced features including multi-factor authentication, OTP verification, and multi-channel delivery (Email, SMS, WhatsApp).

## Features

✅ **User Authentication**
- Login / Logout
- Registration with email verification
- Remember Me functionality
- Multi-guard support (web, API, admin)

✅ **Password Management**
- Forgot password
- Reset password via email
- Password strength validation
- Secure password hashing (bcrypt)

✅ **OTP (One-Time Password)**
- 6-digit OTP generation
- Multi-channel delivery:
  - Email
  - SMS (Twilio, Nexmo)
  - WhatsApp
- Configurable expiration
- Rate limiting

✅ **Two-Factor Authentication (2FA)**
- Optional or required 2FA
- Multiple delivery channels
- Backup codes

✅ **API Authentication**
- Token-based auth
- Personal access tokens
- Token expiration
- Token abilities/scopes

✅ **Security Features**
- CSRF protection
- Session fixation prevention
- Rate limiting
- Account lockout
- IP whitelisting/blacklisting

✅ **Advanced Features**
- Multiple authentication guards
- Role-based access control ready
- Social login ready
- Account verification
- Audit logging

## Installation

### 1. Package is Auto-Discovered

The package is automatically loaded from `packages/Authentication/`.

### 2. Run Migrations

```bash
php nexus migrate:auth
```

This creates:
- `users` table
- `password_resets` table
- `otp_verifications` table
- `personal_access_tokens` table

### 3. Configure Environment

Add to `.env`:

```env
# Authentication
AUTH_GUARD=web
REGISTRATION_ENABLED=true
EMAIL_VERIFICATION=true

# OTP Settings
OTP_DEFAULT_CHANNEL=email
OTP_EMAIL_FROM=noreply@yourapp.com

# SMS (Twilio)
SMS_DRIVER=twilio
TWILIO_SID=your_account_sid
TWILIO_AUTH_TOKEN=your_auth_token
TWILIO_FROM=+1234567890

# WhatsApp (Twilio)
WHATSAPP_DRIVER=twilio
WHATSAPP_FROM=whatsapp:+1234567890

# Two-Factor Authentication
TWO_FACTOR_ENABLED=true
TWO_FACTOR_REQUIRED=false
```

### 4. Publish Configuration (Optional)

```bash
php nexus vendor:publish --tag=auth-config
```

## Quick Start

### Register a User

```php
use Packages\Authentication\Services\AuthService;

$auth = app(AuthService::class);

$user = $auth->register([
    'name' => 'John Doe',
    'email' => 'john@example.com',
    'password' => 'SecurePassword123!',
    'phone' => '+1234567890',
]);
```

### Login

```php
$success = $auth->attempt([
    'email' => 'john@example.com',
    'password' => 'SecurePassword123!',
], $remember = true);

if ($success) {
    // User is logged in
    $user = auth()->user();
}
```

### Send OTP

```php
use Packages\Authentication\Services\OTPService;

$otp = app(OTPService::class);

// Send via email
$otp->send($user, 'email');

// Send via SMS
$otp->send($user, 'sms');

// Send via WhatsApp
$otp->send($user, 'whatsapp');
```

### Verify OTP

```php
$valid = $otp->verify($user, '123456');

if ($valid) {
    // OTP is correct
}
```

### Password Reset

```php
// Send reset link
$auth->sendPasswordResetLink('john@example.com');

// Reset password with token
$auth->resetPassword([
    'token' => $token,
    'email' => 'john@example.com',
    'password' => 'NewPassword123!',
    'password_confirmation' => 'NewPassword123!',
]);
```

## Usage in Controllers

### Login Controller

```php
use Packages\Authentication\Services\AuthService;
use Nexus\Http\Request;
use Nexus\Http\Response;

class LoginController
{
    public function login(Request $request, AuthService $auth)
    {
        $credentials = validate($request->all(), [
            'email' => 'required|email',
            'password' => 'required',
        ]);

        if ($auth->attempt($credentials, $request->has('remember'))) {
            return Response::json([
                'success' => true,
                'user' => auth()->user(),
            ]);
        }

        return Response::json([
            'error' => 'Invalid credentials'
        ], 401);
    }
}
```

### OTP Verification Controller

```php
use Packages\Authentication\Services\OTPService;

class OTPController
{
    public function send(Request $request, OTPService $otp)
    {
        $data = validate($request->all(), [
            'phone' => 'required',
            'channel' => 'required|in:email,sms,whatsapp',
        ]);

        $user = User::where('phone', $data['phone'])->first();

        if (!$user) {
            return Response::json(['error' => 'User not found'], 404);
        }

        $otp->send($user, $data['channel']);

        return Response::json([
            'success' => true,
            'message' => 'OTP sent successfully',
        ]);
    }

    public function verify(Request $request, OTPService $otp)
    {
        $data = validate($request->all(), [
            'phone' => 'required',
            'code' => 'required|digits:6',
        ]);

        $user = User::where('phone', $data['phone'])->first();

        if ($otp->verify($user, $data['code'])) {
            // Mark phone as verified
            $user->update(['phone_verified_at' => date('Y-m-d H:i:s')]);

            return Response::json([
                'success' => true,
                'message' => 'Phone verified successfully',
            ]);
        }

        return Response::json([
            'error' => 'Invalid OTP'
        ], 400);
    }
}
```

## Middleware

### Protect Routes

```php
// In routes
#[Get('/dashboard', middleware: ['auth'])]
public function dashboard() {
    return view('dashboard');
}

// Using specific guard
#[Get('/admin', middleware: ['auth:admin'])]
public function admin() {
    return view('admin');
}

// API routes
#[Get('/api/profile', middleware: ['auth:api'])]
public function profile() {
    return Response::json(auth()->user());
}
```

## Helper Functions

```php
// Get authenticated user
$user = auth()->user();

// Check if authenticated
if (auth()->check()) {
    // User is logged in
}

// Get user ID
$userId = auth()->id();

// Login user
auth()->login($user);

// Logout user
auth()->logout();

// Attempt login
auth()->attempt(['email' => '...', 'password' => '...']);
```

## Guards

### Web Guard (Session-based)

Default for web applications.

```php
auth('web')->attempt($credentials);
```

### API Guard (Token-based)

For API authentication.

```php
// Generate token
$token = $user->createToken('api-token');

// Authenticate with token
// Add header: Authorization: Bearer {token}

// In controller
$user = auth('api')->user();
```

### Custom Guard

Define in `config/auth.php`:

```php
'guards' => [
    'custom' => [
        'driver' => 'session',
        'provider' => 'users',
    ],
],
```

## OTP Channels

### Email

```php
$otp->send($user, 'email');
```

### SMS (Twilio)

```php
$otp->send($user, 'sms');
```

Requires Twilio configuration:

```env
SMS_DRIVER=twilio
TWILIO_SID=ACxxxxx
TWILIO_AUTH_TOKEN=xxxxx
TWILIO_FROM=+1234567890
```

### WhatsApp (Twilio)

```php
$otp->send($user, 'whatsapp');
```

Requires WhatsApp-enabled Twilio number:

```env
WHATSAPP_DRIVER=twilio
WHATSAPP_FROM=whatsapp:+1234567890
```

## Database Schema

### Users Table

```sql
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    phone VARCHAR(20),
    email_verified_at TIMESTAMP NULL,
    phone_verified_at TIMESTAMP NULL,
    password VARCHAR(255) NOT NULL,
    remember_token VARCHAR(100),
    two_factor_enabled BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
```

### OTP Verifications Table

```sql
CREATE TABLE otp_verifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    code VARCHAR(10) NOT NULL,
    channel VARCHAR(20) NOT NULL,
    expires_at TIMESTAMP NOT NULL,
    verified_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
```

## Security Best Practices

1. **HTTPS Only**: Always use HTTPS in production
2. **Strong Passwords**: Enforce minimum 8 characters with complexity
3. **Rate Limiting**: Limit login attempts and OTP requests
4. **Email Verification**: Verify email addresses before granting full access
5. **2FA**: Enable two-factor authentication for sensitive accounts
6. **Session Security**: Use secure, httpOnly cookies with SameSite
7. **Token Rotation**: Rotate API tokens regularly
8. **Audit Logging**: Log authentication events

## Events

The package dispatches events you can listen to:

```php
// User registered
Event::listen('auth.registered', function($user) {
    // Send welcome email
});

// User logged in
Event::listen('auth.login', function($user) {
    // Log activity
});

// Password reset requested
Event::listen('auth.password.reset.requested', function($user) {
    // Send notification
});

// OTP sent
Event::listen('auth.otp.sent', function($user, $channel) {
    // Log OTP send
});
```

## API Documentation

Full API endpoints are available at `/api/docs` after installation.

## Testing

```bash
# Run authentication tests
php nexus test --filter=AuthenticationTest
```

## Contributing

Contributions are welcome! Please read our contributing guidelines.

## License

Same as Nexus Framework

## Support

For issues and feature requests, please open an issue on GitHub.
