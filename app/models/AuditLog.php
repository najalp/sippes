<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Auth;
use App\Core\Database;

/** Jejak aktivitas pengguna: login, CRUD siswa, perubahan bobot. */
final class AuditLog
{
    public static function record(string $action, string $entity, ?int $entityId = null, array $detail = []): void
    {
        $user = Auth::user();
        try {
            $stmt = Database::pdo()->prepare(
                'INSERT INTO audit_logs (actor_id, actor, role, action, entity, entity_id, detail, ip)
                 VALUES (:actor_id, :actor, :role, :action, :entity, :entity_id, :detail, :ip)'
            );
            $stmt->execute([
                ':actor_id' => $user['id'] ?? null,
                ':actor' => $user['username'] ?? 'sistem',
                ':role' => $user['role'] ?? '-',
                ':action' => $action,
                ':entity' => $entity,
                ':entity_id' => $entityId,
                ':detail' => json_encode($detail, JSON_UNESCAPED_UNICODE),
                ':ip' => Auth::clientIp(),
            ]);
        } catch (\Throwable $e) {
            // Audit tidak boleh menggagalkan operasi utama.
            error_log('[SIPPSES] Gagal menulis audit_logs: ' . $e->getMessage());
        }
    }

    public static function paginate(int $page, int $limit, string $action, string $search): array
    {
        $page = max(1, $page);
        $limit = max(1, min(100, $limit));
        $offset = ($page - 1) * $limit;

        $where = '1=1';
        $params = [];
        if ($action !== '' && $action !== 'all') {
            $where .= ' AND action = :action';
            $params[':action'] = $action;
        }
        if ($search !== '') {
            $where .= ' AND (actor LIKE :search OR detail LIKE :search OR entity LIKE :search)';
            $params[':search'] = '%' . $search . '%';
        }

        $pdo = Database::pdo();
        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM audit_logs WHERE $where");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $stmt = $pdo->prepare(
            "SELECT id, actor, role, action, entity, entity_id, detail, ip, created_at
             FROM audit_logs WHERE $where ORDER BY id DESC LIMIT $limit OFFSET $offset"
        );
        $stmt->execute($params);

        return [
            'logs' => $stmt->fetchAll(),
            'total' => $total,
            'page' => $page,
            'last_page' => (int) max(1, ceil($total / $limit)),
            'per_page' => $limit,
        ];
    }
}
