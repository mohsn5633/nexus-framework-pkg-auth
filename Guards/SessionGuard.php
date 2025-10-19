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
