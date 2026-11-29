<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Response;
use App\Models\AuditLog;
use App\Models\Criteria;

final class CriteriaController
{
    public function index(): void
    {
        Auth::requireLogin();

        $config = require dirname(__DIR__) . '/config/config.php';
        Response::ok([
            'criteria' => Criteria::all(),
            'threshold' => (float) $config['eligibility']['threshold'],
        ]);
    }

    public function update(): void
    {
        Auth::requirePermission('criteria');

        $input = json_decode((string) file_get_contents('php://input'), true) ?: $_POST;
        $map = [];

        if (isset($input['items']) && is_array($input['items'])) {
            foreach ($input['items'] as $item) {
                if (!is_array($item) || !isset($item['id'], $item['bobot'])) {
                    throw new \InvalidArgumentException('Format item kriteria tidak valid.');
                }
                $map[(int) $item['id']] = $item['bobot'];
            }
        } elseif (isset($input['id'], $input['bobot'])) {
            $map[(int) $input['id']] = $input['bobot'];
        } else {
            throw new \InvalidArgumentException('Data bobot tidak ditemukan.');
        }

        $all = Criteria::all();
        $items = [];
        foreach ($all as $criterion) {
            $id = (int) $criterion['id'];
            if (!array_key_exists($id, $map)) {
                throw new \InvalidArgumentException('Lengkapi bobot untuk seluruh kriteria.');
            }
            $items[] = ['id' => $id, 'bobot' => $map[$id]];
        }

        $before = [];
        foreach ($all as $criterion) {
            $before[$criterion['nama_kriteria']] = (float) $criterion['bobot'];
        }

        Criteria::updateMany($items);

        $after = [];
        foreach (Criteria::all() as $criterion) {
            $after[$criterion['nama_kriteria']] = (float) $criterion['bobot'];
        }
        AuditLog::record('criteria_update', 'criteria', null, ['before' => $before, 'after' => $after]);

        Response::ok([
            'message' => 'Bobot kriteria berhasil diperbarui.',
            'criteria' => Criteria::all(),
        ]);
    }
}
