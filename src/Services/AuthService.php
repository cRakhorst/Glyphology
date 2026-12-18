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
}