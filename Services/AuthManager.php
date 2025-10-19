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
