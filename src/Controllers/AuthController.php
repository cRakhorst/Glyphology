<?php

namespace App\Controllers;

use App\Services\AuthService;
use App\Validators\LoginValidator;
use App\Validators\RegisterValidator;

class AuthController
{
    public function __construct(
        private AuthService $auth,
        private LoginValidator $validator,
        private RegisterValidator $register_validator
    ) {}

    public function login(): void
    {
        $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
        $errors = $this->validator->validate($input);
        if ($errors) {
            $this->json(['success' => false, 'message' => $errors[0]], 422);
            return;
        }

        $user = $this->auth->attempt(trim($input['username']), $input['password']);
        if (!$user) {
            $this->json([
                'success' => false,
                'message' => 'Invalid username or password'
            ], 401);
            return;
        }

        session_regenerate_id(true);
        $_SESSION['user_id'];
        $_SESSION['username'];

        $this->json([
            'success' => true,
            'message' => 'logged in succesfully'
        ], 200);
    }
    
    public function register(): void
    {
        $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
        $errors = $this->register_validator->validate($input);
        if ($errors) {
            $this->json(['success' => false, 'message' => $errors[0]], 422);
            return;
        }
        
        $user = $this->auth->register(trim($input['username']), $input['password']);
        if (!$user) {
            $this->json([
               'success' => false,
               'message' => 'Username already taken'
            ], 409);
            return;
        }
        
        session_regenerate_id(true);
        $_SESSION['user_id'];
        $_SESSION['username'];
        $this->json([
            'success' => true,
            'message' => 'registered successfully',
        ], 201);
    }

    private function json(array $data, int $status = 200): void
    {
        http_response_code($status);
        echo json_encode($data);
    }
}
