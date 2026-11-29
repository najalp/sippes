<?php
declare(strict_types=1);

require dirname(__DIR__, 2) . '/app/bootstrap.php';

use App\Controllers\AuditController;
use App\Controllers\AuthController;
use App\Controllers\CalculateController;
use App\Controllers\CriteriaController;
use App\Controllers\DashboardController;
use App\Controllers\StudentController;
use App\Core\Auth;
use App\Core\Response;

// Aplikasi ini same-origin. CORS hanya dibuka jika ALLOWED_ORIGIN di-set eksplisit.
$allowedOrigin = (string) (getenv('ALLOWED_ORIGIN') ?: '');
$origin = (string) ($_SERVER['HTTP_ORIGIN'] ?? '');
if ($allowedOrigin !== '' && $origin !== '' && hash_equals($allowedOrigin, $origin)) {
    header('Access-Control-Allow-Origin: ' . $allowedOrigin);
    header('Access-Control-Allow-Credentials: true');
    header('Access-Control-Allow-Headers: Content-Type, X-CSRF-Token');
    header('Vary: Origin');
}
header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
if ($method === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$path = preg_replace('#^/api/?#', '', $path) ?? '';
$segments = array_values(array_filter(explode('/', trim($path, '/')), static fn ($v) => $v !== ''));
$resource = $segments[0] ?? '';
$action = $segments[1] ?? null;
$extra = $segments[2] ?? null;

try {
    // Semua metode yang mengubah data wajib membawa token CSRF dari /api/auth/status.
    if (!in_array($method, ['GET', 'HEAD'], true) && !Auth::verifyCsrf((string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''))) {
        Response::error('Token keamanan tidak valid. Muat ulang halaman lalu coba lagi.', 403);
    }

    switch ($resource) {
        case 'auth':
            $controller = new AuthController();
            if ($method === 'GET' && $action === 'status') {
                $controller->status();
            }
            if ($method === 'POST' && $action === 'login') {
                $controller->login();
            }
            if ($method === 'POST' && $action === 'logout') {
                $controller->logout();
            }
            Response::error('Endpoint auth tidak ditemukan.', 404);
            break;

        case 'students':
            $controller = new StudentController();
            $hasId = $action !== null && ctype_digit($action);
            if ($hasId && $action !== null) {
                if ($method === 'GET' && $extra === null) {
                    $controller->show($action);
                }
                if ($method === 'GET' && $extra === 'logs') {
                    $controller->logs($action);
                }
                if (in_array($method, ['PUT', 'PATCH'], true) && $extra === null) {
                    $controller->update($action);
                }
                if ($method === 'DELETE' && $extra === null) {
                    $controller->destroy($action);
                }
            }
            if (!$hasId && $method === 'GET') {
                $controller->index();
            }
            if (!$hasId && $method === 'POST') {
                $controller->store();
            }
            Response::error('Metode tidak didukung.', 405);
            break;

        case 'criteria':
            $controller = new CriteriaController();
            if ($method === 'GET') {
                $controller->index();
            }
            if ($method === 'POST') {
                $controller->update();
            }
            Response::error('Metode tidak didukung.', 405);
            break;

        case 'calculate':
            if ($method !== 'POST') {
                Response::error('Metode tidak didukung.', 405);
            }
            (new CalculateController())->calculate();
            break;

        case 'dashboard':
            if ($method !== 'GET') {
                Response::error('Metode tidak didukung.', 405);
            }
            (new DashboardController())->index();
            break;

        case 'audit':
            $controller = new AuditController();
            if ($method === 'GET' && $action === null) {
                $controller->index();
            }
            Response::error('Endpoint audit tidak ditemukan.', 404);
            break;

        default:
            Response::error('Endpoint tidak ditemukan.', 404);
    }
} catch (InvalidArgumentException $e) {
    // Pesan validasi berasal dari aplikasi sendiri, aman untuk ditampilkan.
    Response::error($e->getMessage(), 422);
} catch (Throwable $e) {
    Response::serverError($e);
}
