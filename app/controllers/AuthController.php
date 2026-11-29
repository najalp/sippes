<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Response;

final class AuthController
{
    public function status(): void
    {
        $user = Auth::user();
        Response::ok([
            'authenticated' => $user !== null,
            'username' => $user['username'] ?? '',
            'role' => $user['role'] ?? '',
            'user' => $user,
        ]);
    }

    public function login(): void
    {
        $input = json_decode((string) file_get_contents('php://input'), true) ?: $_POST;
        $username = trim((string) ($input['username'] ?? ''));
        $password = (string) ($input['password'] ?? '');

        if ($username === '' || $password === '') {
            Response::error('Username dan password wajib diisi.', 422);
        }

        $user = Auth::attempt($username, $password);
        if ($user === null) {
            Response::error('Username atau password salah.', 401);
        }

        Response::ok([
            'message' => 'Login berhasil.',
            'username' => $user['username'],
            'role' => $user['role'],
            'user' => $user,
        ]);
    }

    public function logout(): void
    {
        Auth::logout();
        Response::ok(['message' => 'Logout berhasil.']);
    }
}
