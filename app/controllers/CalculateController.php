<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Response;
use App\Models\Criteria;
use App\Services\EligibilityService;

final class CalculateController
{
    public function calculate(): void
    {
        Auth::requireLogin();

        $input = json_decode((string) file_get_contents('php://input'), true) ?: $_POST;
        $nilaiUjian = filter_var($input['nilai_ujian'] ?? null, FILTER_VALIDATE_FLOAT);
        $nilaiRaport = filter_var($input['nilai_raport'] ?? null, FILTER_VALIDATE_FLOAT);

        if ($nilaiUjian === false || $nilaiUjian < 0 || $nilaiUjian > 100) {
            Response::error('Nilai ujian harus antara 0-100.', 422);
        }
        if ($nilaiRaport === false || $nilaiRaport < 0 || $nilaiRaport > 100) {
            Response::error('Nilai raport harus antara 0-100.', 422);
        }

        [$bobotUjian, $bobotRaport] = Criteria::weights();
        $result = (new EligibilityService())->calculate($nilaiUjian, $nilaiRaport, $bobotUjian, $bobotRaport);

        Response::ok([
            'total_skor' => $result['total_skor'],
            'status_eligible' => $result['status_eligible'],
            'bobot_ujian' => $bobotUjian,
            'bobot_raport' => $bobotRaport,
        ]);
    }
}
