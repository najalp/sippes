<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Criteria
{
    public static function all(): array
    {
        return Database::pdo()
            ->query('SELECT id, nama_kriteria, bobot FROM criteria ORDER BY id')
            ->fetchAll();
    }

    /**
     * @return array{0: float, 1: float} [bobot_ujian, bobot_raport]
     */
    public static function weights(): array
    {
        $rows = self::all();
        if (count($rows) < 2) {
            return [0.6, 0.4];
        }
        return [(float) $rows[0]['bobot'], (float) $rows[1]['bobot']];
    }

    /**
     * Update banyak kriteria sekaligus dan pastikan total bobot = 1.00.
     *
     * @param array<int, array{id: int|string, bobot: float|string}> $items
     */
    public static function updateMany(array $items): void
    {
        if (count($items) === 0) {
            throw new \InvalidArgumentException('Data kriteria kosong.');
        }

        $total = 0.0;
        foreach ($items as $item) {
            $bobot = (float) ($item['bobot'] ?? -1);
            if ($bobot < 0 || $bobot > 1) {
                throw new \InvalidArgumentException('Bobot harus berada di antara 0 dan 1.');
            }
            $total += $bobot;
        }
        if (abs($total - 1.0) > 0.001) {
            throw new \InvalidArgumentException(sprintf('Total bobot harus 1.00, saat ini %.2f.', $total));
        }

        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('UPDATE criteria SET bobot = :bobot WHERE id = :id');
            foreach ($items as $item) {
                $stmt->execute([
                    ':bobot' => (float) $item['bobot'],
                    ':id' => (int) $item['id'],
                ]);
            }
            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }
}
