<?php

namespace App\Service\Auth;

use Illuminate\Support\Facades\Auth;

class AuthService
{
    public function attempt(string $email, string $password, bool $remember): bool
    {
        return Auth::attempt([
            'email' => $email,
            'password' => $password,
        ], $remember);
    }

    public function logout(): void
    {
        Auth::logout();
    }
}
