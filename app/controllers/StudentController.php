<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Response;
use App\Models\AuditLog;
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
        $school = trim((string) ($_GET['school'] ?? ''));

        Response::ok(array_merge(
            Student::paginate($page, $limit, $search, $filter, $school),
            ['all_schools' => Student::schools()]
        ));
    }

    public function show(string $id): void
    {
        Auth::requireLogin();

        $student = $this->findOrFail($id);
        Response::ok(['student' => $student]);
    }

    public function logs(string $id): void
    {
        Auth::requireLogin();

        $student = $this->findOrFail($id);
        Response::ok([
            'student_id' => (int) $student['id'],
            'logs' => Student::logs((int) $student['id']),
        ]);
    }

    public function store(): void
    {
        Auth::requirePermission('create');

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

        AuditLog::record('student_create', 'student', $studentId, [
            'nisn' => $data['nisn'],
            'nama' => $data['nama'],
            'total_skor' => $result['total_skor'],
        ]);

        Response::json([
            'success' => true,
            'message' => 'Data siswa berhasil disimpan.',
            'student' => $this->present(Student::find($studentId)),
        ], 201);
    }

    public function update(string $id): void
    {
        Auth::requirePermission('update');

        $before = $this->findOrFail($id);
        $studentId = (int) $before['id'];
        $data = $this->validate($this->input(), $studentId);
        [$bobotUjian, $bobotRaport] = Criteria::weights();
        $result = (new EligibilityService())->calculate(
            $data['nilai_ujian'],
            $data['nilai_raport'],
            $bobotUjian,
            $bobotRaport
        );

        Student::updateWithLog($studentId, array_merge($data, [
            'total_skor' => $result['total_skor'],
            'status_eligible' => $result['status_eligible'],
            'bobot_ujian' => $bobotUjian,
            'bobot_raport' => $bobotRaport,
        ]));

        AuditLog::record('student_update', 'student', $studentId, [
            'nisn' => $data['nisn'],
            'before' => [
                'nama' => $before['nama'],
                'asal_sekolah' => $before['asal_sekolah'],
                'nilai_ujian' => (float) $before['nilai_ujian'],
                'nilai_raport' => (float) $before['nilai_raport'],
                'total_skor' => (float) $before['total_skor'],
            ],
            'after' => [
                'nama' => $data['nama'],
                'asal_sekolah' => $data['asal_sekolah'],
                'nilai_ujian' => $data['nilai_ujian'],
                'nilai_raport' => $data['nilai_raport'],
                'total_skor' => $result['total_skor'],
            ],
        ]);

        Response::ok([
            'message' => 'Data siswa berhasil diperbarui.',
            'student' => $this->present(Student::find($studentId)),
        ]);
    }

    public function destroy(string $id): void
    {
        Auth::requirePermission('delete');

        $student = $this->findOrFail($id);
        AuditLog::record('student_delete', 'student', (int) $student['id'], [
            'nisn' => $student['nisn'],
            'nama' => $student['nama'],
        ]);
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

    /** @return array{nisn:string,nama:string,asal_sekolah:string,nilai_ujian:float,nilai_raport:float} */
    private function validate(array $input, ?int $excludeId): array
    {
        $nisn = trim((string) ($input['nisn'] ?? ''));
        $nama = trim((string) ($input['nama'] ?? ''));
        $asalSekolah = trim((string) ($input['asal_sekolah'] ?? ''));
        $nilaiUjian = $this->score($input['nilai_ujian'] ?? null);
        $nilaiRaport = $this->score($input['nilai_raport'] ?? null);

        if (!preg_match('/^\d{10,16}$/', $nisn)) {
            Response::error('NISN harus 10-16 digit angka.', 422);
        }
        if (mb_strlen($nama) < 3 || mb_strlen($nama) > 100) {
            Response::error('Nama harus 3-100 karakter.', 422);
        }
        if (mb_strlen($asalSekolah) < 3 || mb_strlen($asalSekolah) > 150) {
            Response::error('Asal sekolah harus 3-150 karakter.', 422);
        }
        if ($nilaiUjian === null) {
            Response::error('Nilai ujian harus berupa angka antara 0-100.', 422);
        }
        if ($nilaiRaport === null) {
            Response::error('Nilai raport harus berupa angka antara 0-100.', 422);
        }

        $existing = Student::findByNisn($nisn);
        if ($existing !== null && (int) $existing['id'] !== $excludeId) {
            Response::error('NISN sudah terdaftar.', 409);
        }

        return [
            'nisn' => $nisn,
            'nama' => $nama,
            'asal_sekolah' => $asalSekolah,
            'nilai_ujian' => $nilaiUjian,
            'nilai_raport' => $nilaiRaport,
        ];
    }

    /** Terima angka atau string angka desimal; tolak teks, notasi ilmiah, dan di luar 0-100. */
    private function score(mixed $value): ?float
    {
        if (is_int($value) || is_float($value)) {
            $number = (float) $value;
        } else {
            $text = trim((string) $value);
            if ($text === '' || !preg_match('/^\d{1,3}(\.\d{1,2})?$/', $text)) {
                return null;
            }
            $number = (float) $text;
        }
        return $number >= 0 && $number <= 100 ? $number : null;
    }

    private function present(?array $student): ?array
    {
        if ($student !== null) {
            $student['status_eligible'] = (int) $student['status_eligible'];
        }
        return $student;
    }
}
