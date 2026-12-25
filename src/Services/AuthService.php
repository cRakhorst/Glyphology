<?php
namespace App\Services;

use App\Models\User;
use App\Repositories\UserRepository;

class AuthService
{
    public function __construct(private UserRepository $users) {}

    public function attempt(string $username, string $password): ?User
    {
        $user = $this->users->findByUsername($username);
        if (!$user || !password_verify($password, $user->passwordHash)) {
            return null;
        }
        return $user;
    }
    
    public function register(string $username, string $password): ?User
    {
        if ($this->usernameExists($username)) {
            return null;
        }
        
        $hash = password_hash($password, PASSWORD_DEFAULT);
        
        try {
            return $this->users->create($username, $hash);
        } catch (\PDOException $e) {
            if ($e->getcode() === '23000') {
                return null;
            }
            throw $e;
        }
        
    }
    
    private function usernameExists(string $username): bool
    {
        return $this->users->findByUsername($username) !== null;
    }
}