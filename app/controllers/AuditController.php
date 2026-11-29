<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Response;
use App\Models\AuditLog;

final class AuditController
{
    public function index(): void
    {
        Auth::requirePermission('audit');

        $page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
        $limit = isset($_GET['limit']) ? (int) $_GET['limit'] : 20;
        $action = trim((string) ($_GET['action'] ?? 'all'));
        $search = trim((string) ($_GET['search'] ?? ''));

        Response::ok(AuditLog::paginate($page, $limit, $action, $search));
    }
}
