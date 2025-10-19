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
