<?php

use Nexus\Http\Router;
use Packages\Authentication\Controllers\LoginController;
use Packages\Authentication\Controllers\RegisterController;
use Packages\Authentication\Controllers\PasswordResetController;
use Packages\Authentication\Controllers\OTPController;

/**
 * Authentication Routes
 *
 * Note: These routes are defined using attributes in the controller methods.
 * The routes are auto-discovered by the framework.
 *
 * This file can be used for additional route configuration or manual registration.
 */

/** @var Router $router */

// Guest routes (accessible when not authenticated)
// These are already defined via attributes in controllers:
// - GET  /login
// - POST /login
// - GET  /register
// - POST /register
// - GET  /forgot-password
// - POST /forgot-password
// - GET  /reset-password
// - POST /reset-password
// - GET  /verify-otp
// - POST /otp/send
// - POST /otp/verify

// Protected routes (require authentication)
// - POST /logout (defined in LoginController with attribute)

// You can manually register additional routes here if needed:
// $router->get('/auth/callback', [SocialAuthController::class, 'callback']);
