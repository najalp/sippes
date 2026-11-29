<?php
declare(strict_types=1);

require dirname(__DIR__, 2) . '/app/bootstrap.php';

use App\Controllers\AuthController;
use App\Controllers\CalculateController;
use App\Controllers\CriteriaController;
use App\Controllers\DashboardController;
use App\Controllers\StudentController;
use App\Core\Response;

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$path = preg_replace('#^/api/?#', '', $path) ?? '';
$segments = array_values(array_filter(explode('/', trim($path, '/')), static fn ($v) => $v !== ''));
$resource = $segments[0] ?? '';
$action = $segments[1] ?? null;

try {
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
            if ($hasId && $method === 'GET') {
                $controller->show($action);
            }
            if ($hasId && in_array($method, ['PUT', 'PATCH'], true)) {
                $controller->update($action);
            }
            if ($hasId && $method === 'DELETE') {
                $controller->destroy($action);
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

        default:
            Response::error('Endpoint tidak ditemukan.', 404);
    }
} catch (InvalidArgumentException $e) {
    Response::error($e->getMessage(), 422);
} catch (Throwable $e) {
    Response::error('Terjadi kesalahan server: ' . $e->getMessage(), 500);
}
