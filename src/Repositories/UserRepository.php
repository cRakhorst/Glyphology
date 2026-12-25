<?php

namespace App\Repositories;

use App\Models\User;
use PDO;

class UserRepository
{
    public function __construct(private PDO $pdo){}

    public function findById(int $userId): ?User
    {
        $stmt = $this->pdo->prepare(
            'SELECT user_id, username, password_hash FROM users WHERE user_id = :user_id LIMIT 1'
        );
        $stmt->execute(['user_id' => $userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ? $this->hydrateUser($row) : null;
    }

    public function findByUsername(string $username): ?User
    {
        $stmt = $this->pdo->prepare(
            'SELECT user_id, username, password_hash FROM users WHERE username = :username LIMIT 1'
        );
        $stmt->execute(['username' => $username]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ? $this->hydrateUser($row) : null;
    }

    public function create(string $username, string $passwordHash): ?User
    {
        $stmt = $this->pdo->prepare('INSERT INTO users (username, password_hash) VALUES (:username, :password_hash)');
        $stmt->execute([
            'username' => $username,
            'password_hash' => $passwordHash,
        ]);
        
        $userId = $this->pdo->lastInsertId();
        return new User($userId, $username, $passwordHash);
    }
    
    
    private function hydrateUser(array $row): User
    {
        return new User(
            (int)$row['user_id'],
            $row['username'],
            $row['password_hash']
        );
    }
}
