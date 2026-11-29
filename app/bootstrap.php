<?php
// Autoloader sederhana + konfigurasi session.
declare(strict_types=1);

spl_autoload_register(static function (string $class): void {
    $map = [
        'App\\Core\\' => __DIR__ . '/core/',
        'App\\Models\\' => __DIR__ . '/models/',
        'App\\Services\\' => __DIR__ . '/services/',
        'App\\Controllers\\' => __DIR__ . '/controllers/',
    ];
    foreach ($map as $prefix => $dir) {
        if (strncmp($class, $prefix, strlen($prefix)) === 0) {
            $file = $dir . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
            if (is_file($file)) {
                require $file;
            }
            return;
        }
    }
});

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}
