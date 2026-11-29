<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Response;
use App\Models\AuditLog;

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
            'csrf_token' => Auth::csrfToken(),
            'can' => [
                'create' => Auth::can('create'),
                'update' => Auth::can('update'),
                'delete' => Auth::can('delete'),
                'criteria' => Auth::can('criteria'),
                'audit' => Auth::can('audit'),
            ],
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

        Auth::start();
        $lockedUntil = (int) ($_SESSION['login_locked_until'] ?? 0);
        if ($lockedUntil > time()) {
            $sisa = $lockedUntil - time();
            Response::error("Terlalu banyak percobaan login. Coba lagi dalam {$sisa} detik.", 429);
        }

        $user = Auth::attempt($username, $password);
        if ($user === null) {
            $attempts = (int) ($_SESSION['login_attempts'] ?? 0) + 1;
            $_SESSION['login_attempts'] = $attempts;
            AuditLog::record('login_failed', 'auth', null, ['username' => $username]);
            if ($attempts >= 5) {
                $_SESSION['login_locked_until'] = time() + 60;
                unset($_SESSION['login_attempts']);
                Response::error('Terlalu banyak percobaan login. Akun dikunci 60 detik.', 429);
            }
            Response::error('Username atau password salah.', 401);
        }

        AuditLog::record('login', 'auth', (int) $user['id'], ['username' => $user['username']]);
        Response::ok([
            'message' => 'Login berhasil.',
            'username' => $user['username'],
            'role' => $user['role'],
            'user' => $user,
        ]);
    }

    public function logout(): void
    {
        $user = Auth::user();
        if ($user !== null) {
            AuditLog::record('logout', 'auth', (int) $user['id'], ['username' => $user['username']]);
        }
        Auth::logout();
        Response::ok(['message' => 'Logout berhasil.']);
    }
}
