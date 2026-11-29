<?php
declare(strict_types=1);

namespace App\Core;

final class Response
{
    public static function json(array $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    public static function ok(array $data = []): void
    {
        self::json(array_merge(['success' => true], $data));
    }

    public static function error(string $message, int $status = 400): void
    {
        self::json(['success' => false, 'message' => $message], $status);
    }

    /**
     * Error 500: detail hanya masuk log server, klien menerima pesan umum + request_id.
     */
    public static function serverError(\Throwable $e): void
    {
        $ref = strtoupper(bin2hex(random_bytes(4)));
        error_log(sprintf(
            '[SIPPSES %s] %s: %s at %s:%d',
            $ref,
            get_class($e),
            $e->getMessage(),
            $e->getFile(),
            $e->getLine()
        ));
        self::json([
            'success' => false,
            'message' => 'Terjadi kesalahan server. Silakan coba lagi atau laporkan kode error ini.',
            'request_id' => $ref,
        ], 500);
    }
}
