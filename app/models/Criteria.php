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

    /** @return array{0: float, 1: float} [bobot_ujian, bobot_raport] */
    public static function weights(): array
    {
        $rows = self::all();
        if (count($rows) < 2) {
            return [0.6, 0.4];
        }
        return [(float) $rows[0]['bobot'], (float) $rows[1]['bobot']];
    }

    /**
     * Update seluruh kriteria aktif. Payload wajib berisi semua kriteria yang ada
     * dan total bobot akhir harus tepat 1.00 (mencegah bobot rusak saat partial update).
     *
     * @param array<int, array{id: int|string, bobot: float|string}> $items
     */
    public static function updateMany(array $items): void
    {
        $all = self::all();
        $known = [];
        foreach ($all as $row) {
            $known[(int) $row['id']] = $row;
        }

        if ($items === [] || count($items) !== count($known)) {
            throw new \InvalidArgumentException('Kirim seluruh kriteria yang tersedia (tidak boleh sebagian).');
        }

        $seen = [];
        $total = 0.0;
        $clean = [];
        foreach ($items as $item) {
            $id = (int) ($item['id'] ?? 0);
            if ($id <= 0 || !isset($known[$id])) {
                throw new \InvalidArgumentException('ID kriteria tidak dikenal.');
            }
            if (isset($seen[$id])) {
                throw new \InvalidArgumentException('ID kriteria ganda.');
            }
            $seen[$id] = true;

            $raw = $item['bobot'] ?? null;
            if (!is_int($raw) && !is_float($raw) && !(is_string($raw) && preg_match('/^(0|1|0\.\d{1,2})$/', trim($raw)))) {
                throw new \InvalidArgumentException('Bobot harus berupa angka desimal.');
            }
            $bobot = round((float) $raw, 2);
            if ($bobot < 0 || $bobot > 1) {
                throw new \InvalidArgumentException('Bobot harus berada di antara 0 dan 1.');
            }
            $total += $bobot;
            $clean[] = ['id' => $id, 'bobot' => $bobot];
        }

        if (abs($total - 1.0) > 0.001) {
            throw new \InvalidArgumentException(sprintf('Total bobot harus 1.00, saat ini %.2f.', $total));
        }

        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('UPDATE criteria SET bobot = :bobot WHERE id = :id');
            foreach ($clean as $item) {
                $stmt->execute([':bobot' => $item['bobot'], ':id' => $item['id']]);
            }
            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }
}
