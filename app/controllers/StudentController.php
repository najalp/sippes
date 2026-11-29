<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Response;
use App\Models\Criteria;
use App\Models\Student;
use App\Services\EligibilityService;

final class StudentController
{
    public function index(): void
    {
        Auth::requireLogin();

        $page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
        $limit = isset($_GET['limit']) ? (int) $_GET['limit'] : 20;
        $search = trim((string) ($_GET['search'] ?? ''));
        $filter = (string) ($_GET['filter'] ?? 'all');

        Response::ok(Student::paginate($page, $limit, $search, $filter));
    }

    public function show(string $id): void
    {
        Auth::requireLogin();

        $student = Student::find((int) $id);
        if ($student === null) {
            Response::error('Siswa tidak ditemukan.', 404);
        }

        Response::ok(['student' => $student]);
    }

    public function store(): void
    {
        Auth::requireLogin();

        $input = json_decode((string) file_get_contents('php://input'), true) ?: $_POST;
        $nisn = trim((string) ($input['nisn'] ?? ''));
        $nama = trim((string) ($input['nama'] ?? ''));
        $nilaiUjian = filter_var($input['nilai_ujian'] ?? null, FILTER_VALIDATE_FLOAT);
        $nilaiRaport = filter_var($input['nilai_raport'] ?? null, FILTER_VALIDATE_FLOAT);

        if (!preg_match('/^\d{10,16}$/', $nisn)) {
            Response::error('NISN harus 10-16 digit angka.', 422);
        }
        if (mb_strlen($nama) < 3) {
            Response::error('Nama minimal 3 karakter.', 422);
        }
        if ($nilaiUjian === false || $nilaiUjian < 0 || $nilaiUjian > 100) {
            Response::error('Nilai ujian harus antara 0-100.', 422);
        }
        if ($nilaiRaport === false || $nilaiRaport < 0 || $nilaiRaport > 100) {
            Response::error('Nilai raport harus antara 0-100.', 422);
        }
        if (Student::findByNisn($nisn) !== null) {
            Response::error('NISN sudah terdaftar.', 409);
        }

        [$bobotUjian, $bobotRaport] = Criteria::weights();
        $result = (new EligibilityService())->calculate($nilaiUjian, $nilaiRaport, $bobotUjian, $bobotRaport);

        $studentId = Student::createWithLog([
            'nisn' => $nisn,
            'nama' => $nama,
            'nilai_ujian' => (float) $nilaiUjian,
            'nilai_raport' => (float) $nilaiRaport,
            'total_skor' => $result['total_skor'],
            'status_eligible' => $result['status_eligible'],
            'bobot_ujian' => $bobotUjian,
            'bobot_raport' => $bobotRaport,
        ]);

        $student = Student::find($studentId);
        if ($student !== null) {
            $student['status_eligible'] = (int) $student['status_eligible'];
        }

        Response::json([
            'success' => true,
            'message' => 'Data siswa berhasil disimpan.',
            'student' => $student,
        ], 201);
    }
}
