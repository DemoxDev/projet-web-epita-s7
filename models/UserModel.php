<?php

namespace App\Models;

use function App\Config\getDbConnection;

class UserModel
{
    public function findByEmail(string $email): ?array
    {
        $stmt = getDbConnection()->prepare('SELECT * FROM users WHERE email = :email');
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch();
        return $user ?: null;
    }

    public function findById(int $id): ?array
    {
        $stmt = getDbConnection()->prepare('SELECT id, name, email, role, bio FROM users WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $user = $stmt->fetch();
        return $user ?: null;
    }

    public function create(array $data): int
    {
        $stmt = getDbConnection()->prepare('INSERT INTO users (name, email, password, role, bio, created_at, verification_token) VALUES (:name, :email, :password, :role, :bio, NOW(), :token)');
        $stmt->execute([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'role' => $data['role'],
            'bio' => $data['bio'] ?? null,
            'token' => $data['verification_token'],
        ]);

        return (int) getDbConnection()->lastInsertId();
    }

    public function findByRole(string $role): array
    {
        $stmt = getDbConnection()->prepare('SELECT id, name, email, role, bio FROM users WHERE role = :role');
        $stmt->execute(['role' => $role]);
        return $stmt->fetchAll();
    }

    public function updateToken(int $userId, ?string $token): void
    {
        $stmt = getDbConnection()->prepare('UPDATE users SET verification_token = :token WHERE id = :id');
        $stmt->execute(['token' => $token, 'id' => $userId]);
    }
}
