<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Response;
use App\Models\Criteria;

final class CriteriaController
{
    public function index(): void
    {
        Auth::requireLogin();
        Response::ok(['criteria' => Criteria::all()]);
    }

    public function update(): void
    {
        Auth::requireLogin();
        $user = Auth::user();
        if (($user['role'] ?? '') !== 'admin') {
            Response::error('Hanya admin yang dapat mengubah bobot kriteria.', 403);
        }

        $input = json_decode((string) file_get_contents('php://input'), true) ?: $_POST;
        $items = $input['items'] ?? null;

        if (!is_array($items) || count($items) === 0) {
            if (isset($input['id'], $input['bobot'])) {
                $items = [];
                foreach (Criteria::all() as $criterion) {
                    $items[] = [
                        'id' => (int) $criterion['id'],
                        'bobot' => (int) $criterion['id'] === (int) $input['id']
                            ? (float) $input['bobot']
                            : (float) $criterion['bobot'],
                    ];
                }
            } else {
                Response::error('Format update kriteria tidak valid.', 422);
            }
        }

        try {
            Criteria::updateMany($items);
        } catch (\InvalidArgumentException $e) {
            Response::error($e->getMessage(), 422);
        }

        Response::ok([
            'message' => 'Bobot kriteria berhasil diperbarui.',
            'criteria' => Criteria::all(),
        ]);
    }
}
