<?php
namespace App\Validators;

class LoginValidator
{
    /** @return string[] list of error messages, empty if valid*/
    public function validate(array $data): array
    {
        $errors = [];
        $username = $data['username'] ?? null;
        $password = $data['password'] ?? null;

        if (!is_string($username) || trim($username) === '' || strlen($username) > 35) {
            $errors[] = 'username is required (max 35 characters).';
        }
        if (!is_string($password) || $password === '' || strlen($password) > 255) {
            $errors[] = 'Password is required (max 255 characters).';
        }

        return $errors;
    }
}