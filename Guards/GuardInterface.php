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
