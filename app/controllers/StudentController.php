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

        $student = $this->findOrFail($id);
        Response::ok(['student' => $student]);
    }

    public function store(): void
    {
        Auth::requireLogin();

        $data = $this->validate($this->input(), null);
        [$bobotUjian, $bobotRaport] = Criteria::weights();
        $result = (new EligibilityService())->calculate(
            $data['nilai_ujian'],
            $data['nilai_raport'],
            $bobotUjian,
            $bobotRaport
        );

        $studentId = Student::createWithLog(array_merge($data, [
            'total_skor' => $result['total_skor'],
            'status_eligible' => $result['status_eligible'],
            'bobot_ujian' => $bobotUjian,
            'bobot_raport' => $bobotRaport,
        ]));

        Response::json([
            'success' => true,
            'message' => 'Data siswa berhasil disimpan.',
            'student' => $this->present(Student::find($studentId)),
        ], 201);
    }

    public function update(string $id): void
    {
        Auth::requireLogin();

        $studentId = $this->findOrFail($id)['id'];
        $data = $this->validate($this->input(), (int) $studentId);
        [$bobotUjian, $bobotRaport] = Criteria::weights();
        $result = (new EligibilityService())->calculate(
            $data['nilai_ujian'],
            $data['nilai_raport'],
            $bobotUjian,
            $bobotRaport
        );

        Student::updateWithLog((int) $studentId, array_merge($data, [
            'total_skor' => $result['total_skor'],
            'status_eligible' => $result['status_eligible'],
            'bobot_ujian' => $bobotUjian,
            'bobot_raport' => $bobotRaport,
        ]));

        Response::ok([
            'message' => 'Data siswa berhasil diperbarui.',
            'student' => $this->present(Student::find((int) $studentId)),
        ]);
    }

    public function destroy(string $id): void
    {
        Auth::requireLogin();

        $student = $this->findOrFail($id);
        Student::delete((int) $student['id']);

        Response::ok([
            'message' => 'Data siswa berhasil dihapus.',
            'id' => (int) $student['id'],
        ]);
    }

    private function input(): array
    {
        $raw = (string) file_get_contents('php://input');
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : $_POST;
    }

    private function findOrFail(string $id): array
    {
        $student = ctype_digit($id) ? Student::find((int) $id) : null;
        if ($student === null) {
            Response::error('Siswa tidak ditemukan.', 404);
        }
        return $student;
    }

    /** @return array{nisn:string,nama:string,nilai_ujian:float,nilai_raport:float} */
    private function validate(array $input, ?int $excludeId): array
    {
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

        $existing = Student::findByNisn($nisn);
        if ($existing !== null && (int) $existing['id'] !== $excludeId) {
            Response::error('NISN sudah terdaftar.', 409);
        }

        return [
            'nisn' => $nisn,
            'nama' => $nama,
            'nilai_ujian' => (float) $nilaiUjian,
            'nilai_raport' => (float) $nilaiRaport,
        ];
    }

    private function present(?array $student): ?array
    {
        if ($student !== null) {
            $student['status_eligible'] = (int) $student['status_eligible'];
        }
        return $student;
    }
}
