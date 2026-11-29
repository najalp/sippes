<?php
declare(strict_types=1);

namespace App\Core;

use App\Models\User;

final class Auth
{
    /** Hak akses sederhana: cukup untuk CRUD standar tanpa framework. */
    private const PERMISSIONS = [
        'admin' => ['create', 'update', 'delete', 'criteria', 'audit'],
        'guru' => ['create', 'update', 'audit'],
    ];

    public static function start(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    public static function check(): bool
    {
        self::start();
        return isset($_SESSION['user_id']);
    }

    public static function user(): ?array
    {
        self::start();
        if (!isset($_SESSION['user_id'])) {
            return null;
        }
        return [
            'id' => (int) $_SESSION['user_id'],
            'username' => (string) ($_SESSION['username'] ?? ''),
            'role' => (string) ($_SESSION['role'] ?? ''),
        ];
    }

    public static function requireLogin(): void
    {
        if (!self::check()) {
            Response::error('Sesi habis. Silakan login terlebih dahulu.', 401);
        }
    }

    public static function requireRole(string ...$roles): void
    {
        self::requireLogin();
        $user = self::user();
        if (!in_array($user['role'] ?? '', $roles, true)) {
            Response::error('Akses ditolak untuk peran Anda.', 403);
        }
    }

    public static function requirePermission(string $permission): void
    {
        self::requireLogin();
        if (!self::can($permission)) {
            Response::error('Anda tidak memiliki izin untuk aksi ini.', 403);
        }
    }

    public static function can(string $permission): bool
    {
        $user = self::user();
        if ($user === null) {
            return false;
        }
        return in_array($permission, self::PERMISSIONS[$user['role']] ?? [], true);
    }

    /** Token CSRF per sesi. Dikirim lewat header X-CSRF-Token pada POST/PUT/DELETE. */
    public static function csrfToken(): string
    {
        self::start();
        if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    public static function verifyCsrf(string $token): bool
    {
        self::start();
        $expected = (string) ($_SESSION['csrf_token'] ?? '');
        return $expected !== '' && $token !== '' && hash_equals($expected, $token);
    }

    public static function clientIp(): string
    {
        return (string) ($_SERVER['REMOTE_ADDR'] ?? '-');
    }

    public static function attempt(string $username, string $password): ?array
    {
        $user = User::findByUsername($username);
        if (!$user || !password_verify($password, (string) $user['password'])) {
            return null;
        }

        self::start();
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        unset($_SESSION['login_attempts'], $_SESSION['login_locked_until']);

        return [
            'id' => (int) $user['id'],
            'username' => $user['username'],
            'role' => $user['role'],
        ];
    }

    public static function logout(): void
    {
        self::start();
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'] ?? '',
                (bool) ($params['secure'] ?? false),
                (bool) ($params['httponly'] ?? true),
                (string) ($params['samesite'] ?? 'Lax')
            );
        }
        session_destroy();
    }
}
