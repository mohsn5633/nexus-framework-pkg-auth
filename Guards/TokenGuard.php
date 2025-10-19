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
