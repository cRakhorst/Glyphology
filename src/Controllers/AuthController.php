<?php

namespace App\Controllers;

use App\Services\AuthService;
use App\Validators\LoginValidator;

class AuthController
{
    public function __construct(
        private AuthService $auth,
        private LoginValidator $validator
    ) {}

    public function login(): void
    {
        $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
        $errors = $this->validator->validate($input);
        if ($errors) {
            $this->json(['success' => false, 'message' => $errors[0], 422]);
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

    private function json(array $data, int $status = 200): void
    {
        http_response_code($status);
        echo json_encode($data);
    }
}
