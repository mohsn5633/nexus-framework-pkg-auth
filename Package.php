<?php

namespace Packages\Authentication;

use Nexus\Core\Package as BasePackage;
use Nexus\Core\Application;
use Packages\Authentication\Services\AuthManager;
use Packages\Authentication\Middleware\AuthMiddleware;
use Packages\Authentication\Middleware\GuestMiddleware;

class Package extends BasePackage
{
    public function register(Application $app): void
    {
        // Register AuthManager as singleton
        $app->singleton(AuthManager::class, function($app) {
            return new AuthManager($app->make('config'), $app);
        });

        // Register alias
        $app->alias(AuthManager::class, 'auth');

        // Merge config
        $this->mergeConfigFrom($app, __DIR__ . '/config/auth.php', 'auth');
    }

    public function boot(Application $app): void
    {
        // Register routes - Auto-discover from controller attributes
        $this->loadRoutes($app);

        // Register middleware
        $this->registerMiddleware($app);

        // Publish migrations
        $this->loadMigrations();
    }

    protected function loadRoutes(Application $app): void
    {
        /** @var \Nexus\Http\Router $router */
        $router = $app->make(\Nexus\Http\Router::class);

        // Auto-discover routes from controller attributes
        $router->discoverRoutes(
            'Packages\\Authentication\\Controllers',
            __DIR__ . '/Controllers'
        );

        // Also load manual routes if file exists
        if (file_exists(__DIR__ . '/routes/auth.php')) {
            require __DIR__ . '/routes/auth.php';
        }
    }

    protected function registerMiddleware(Application $app): void
    {
        $router = $app->make(\Nexus\Http\Router::class);
        $router->middleware('auth', AuthMiddleware::class);
        $router->middleware('guest', GuestMiddleware::class);
    }

    protected function loadMigrations(): void
    {
        // Migration loading logic
    }

    protected function mergeConfigFrom(Application $app, string $path, string $key): void
    {
        $config = $app->make('config');
        $existing = $config->get($key, []);
        $package = require $path;
        $config->set($key, array_merge($package, $existing));
    }
}
