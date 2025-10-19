# Authentication Routes Setup Guide

## Overview

The Authentication package uses **attribute-based routing**. All routes are defined using PHP 8 attributes (`#[Get]`, `#[Post]`) directly on controller methods.

## Available Routes

### Guest Routes (No Authentication Required)

| Method | Path | Controller | Description |
|--------|------|------------|-------------|
| GET | `/login` | LoginController::showLoginForm | Show login form |
| POST | `/login` | LoginController::login | Process login |
| GET | `/register` | RegisterController::showRegisterForm | Show registration form |
| POST | `/register` | RegisterController::register | Process registration |
| GET | `/forgot-password` | PasswordResetController::showLinkRequestForm | Show forgot password form |
| POST | `/forgot-password` | PasswordResetController::sendResetLinkEmail | Send reset link email |
| GET | `/reset-password` | PasswordResetController::showResetForm | Show reset password form |
| POST | `/reset-password` | PasswordResetController::reset | Process password reset |
| GET | `/verify-otp` | OTPController::showVerifyForm | Show OTP verification form |
| POST | `/otp/send` | OTPController::send | Send OTP code |
| POST | `/otp/verify` | OTPController::verify | Verify OTP code |

### Protected Routes (Authentication Required)

| Method | Path | Controller | Description |
|--------|------|------------|-------------|
| POST | `/logout` | LoginController::logout | Logout user |

## Setup Methods

### Method 1: Auto-Discovery (Recommended)

The framework can automatically discover routes from controller attributes.

**In your `bootstrap/app.php` or route service provider:**

```php
use Nexus\Http\Router;

$router = app(Router::class);

// Auto-discover authentication routes
$router->discoverRoutes(
    'Packages\\Authentication\\Controllers',
    base_path('packages/Authentication/Controllers')
);
```

### Method 2: Manual Registration

You can manually include the routes file:

**In your `routes/web.php` or main routes file:**

```php
// Include authentication routes
require base_path('packages/Authentication/routes/auth.php');
```

### Method 3: Route Groups

Apply middleware or prefixes to all auth routes:

```php
use Nexus\Http\Router;

$router = app(Router::class);

// Group authentication routes with prefix
$router->group(['prefix' => 'auth'], function($router) {
    $router->discoverRoutes(
        'Packages\\Authentication\\Controllers',
        base_path('packages/Authentication/Controllers')
    );
});
```

## Route Names

All routes have names for easy URL generation:

```php
// In your views or controllers
route('auth.login')              // /login
route('auth.login.submit')       // POST /login
route('auth.register')           // /register
route('auth.register.submit')    // POST /register
route('auth.password.request')   // /forgot-password
route('auth.password.email')     // POST /forgot-password
route('auth.password.reset')     // /reset-password
route('auth.password.update')    // POST /reset-password
route('auth.otp.form')           // /verify-otp
route('auth.otp.send')           // POST /otp/send
route('auth.otp.verify')         // POST /otp/verify
route('auth.logout')             // POST /logout
```

## Example: Using Routes in Views

```php
<!-- Login form -->
<form action="<?= route('auth.login.submit') ?>" method="POST">
    <input type="email" name="email">
    <input type="password" name="password">
    <button type="submit">Login</button>
</form>

<!-- Register link -->
<a href="<?= route('auth.register') ?>">Register</a>

<!-- Logout form -->
<form action="<?= route('auth.logout') ?>" method="POST">
    <button type="submit">Logout</button>
</form>
```

## Middleware

Routes use middleware defined in the controller attributes:

```php
// This route is protected by 'auth' middleware
#[Get('/dashboard', middleware: ['auth'])]
public function dashboard() { }

// This route is only accessible to guests
#[Get('/login', middleware: ['guest'])]
public function showLoginForm() { }
```

## Custom Routes

Add custom authentication routes in `packages/Authentication/routes/auth.php`:

```php
use Nexus\Http\Router;

/** @var Router $router */

// Social authentication
$router->get('/auth/google', [SocialAuthController::class, 'redirectToGoogle']);
$router->get('/auth/google/callback', [SocialAuthController::class, 'handleGoogleCallback']);

// API routes
$router->group(['prefix' => 'api'], function($router) {
    $router->post('/login', [ApiAuthController::class, 'login']);
    $router->post('/register', [ApiAuthController::class, 'register']);
});
```

## Verification

To see all registered routes, you can use:

```bash
php nexus routes:list
```

Or programmatically:

```php
$router = app(Router::class);
$routes = $router->getRoutes();
var_dump($routes);
```

## Testing Routes

Test authentication routes with curl:

```bash
# Login
curl -X POST http://localhost:8000/login \
  -H "Content-Type: application/json" \
  -d '{"email":"test@example.com","password":"password"}'

# Register
curl -X POST http://localhost:8000/register \
  -H "Content-Type: application/json" \
  -d '{"name":"John","email":"john@example.com","phone":"+1234567890","password":"password","password_confirmation":"password"}'

# Send OTP
curl -X POST http://localhost:8000/otp/send \
  -H "Content-Type: application/json" \
  -d '{"identifier":"test@example.com","channel":"email"}'

# Verify OTP
curl -X POST http://localhost:8000/otp/verify \
  -H "Content-Type: application/json" \
  -d '{"identifier":"test@example.com","code":"123456"}'
```

## Next Steps

1. Set up route auto-discovery in your application bootstrap
2. Create views for login, register, etc.
3. Test each route endpoint
4. Customize routes as needed for your application
