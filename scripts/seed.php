<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Database;
use App\Models\Criteria;
use App\Models\Student;
use App\Services\EligibilityService;

$pdo = Database::pdo();
$adminPassword = (string) (getenv('ADMIN_PASSWORD') ?: 'admin123');
$guruPassword = (string) (getenv('GURU_PASSWORD') ?: 'guru123');

if ((int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() === 0) {
    $stmt = $pdo->prepare('INSERT INTO users (username, password, role) VALUES (:username, :password, :role)');
    $stmt->execute([
        ':username' => 'admin',
        ':password' => password_hash($adminPassword, PASSWORD_DEFAULT),
        ':role' => 'admin',
    ]);
    $stmt->execute([
        ':username' => 'guru',
        ':password' => password_hash($guruPassword, PASSWORD_DEFAULT),
        ':role' => 'guru',
    ]);
    echo "Seed users: admin, guru (ganti password setelah login pertama)\n";
}

if ((int) $pdo->query('SELECT COUNT(*) FROM criteria')->fetchColumn() === 0) {
    $stmt = $pdo->prepare('INSERT INTO criteria (nama_kriteria, bobot) VALUES (:nama, :bobot)');
    $stmt->execute([':nama' => 'Nilai Ujian', ':bobot' => 0.60]);
    $stmt->execute([':nama' => 'Nilai Raport', ':bobot' => 0.40]);
    echo "Seed criteria: Nilai Ujian 0.60, Nilai Raport 0.40\n";
}

if (in_array('--demo', $argv, true) && (int) $pdo->query('SELECT COUNT(*) FROM students')->fetchColumn() === 0) {
    $samples = [
        ['1111111111', 'Aulia Rahma', 'SMP Negeri 1 Jakarta', 92, 95],
        ['2222222222', 'Bagas Pratama', 'SMP Negeri 2 Bandung', 88, 84],
        ['3333333333', 'Citra Dewi', 'SMP Negeri 3 Surabaya', 79, 86],
        ['4444444444', 'Dimas Saputra', 'SMP Negeri 4 Yogyakarta', 75, 78],
        ['5555555555', 'Eka Lestari', 'SMP Negeri 5 Semarang', 83, 80],
        ['6666666666', 'Fajar Nugroho', 'SMP Negeri 6 Malang', 68, 72],
        ['7777777777', 'Gita Permata', 'SMP Negeri 7 Jakarta', 90, 88],
        ['8888888888', 'Hendra Wijaya', 'SMP Negeri 8 Bandung', 65, 70],
        ['9999999999', 'Indah Sari', 'SMP Negeri 9 Surabaya', 77, 74],
        ['1010101010', 'Joko Susilo', 'SMP Negeri 10 Medan', 60, 66],
        ['1212121212', 'Kartika Ayu', 'SMP Negeri 11 Depok', 85, 91],
    ];

    // Data contoh memakai bobot & engine yang sama dengan aplikasi.
    [$bobotUjian, $bobotRaport] = Criteria::weights();
    $service = new EligibilityService();
    foreach ($samples as [$nisn, $nama, $sekolah, $ujian, $raport]) {
        $result = $service->calculate((float) $ujian, (float) $raport, $bobotUjian, $bobotRaport);
        Student::createWithLog([
            'nisn' => $nisn,
            'nama' => $nama,
            'asal_sekolah' => $sekolah,
            'nilai_ujian' => (float) $ujian,
            'nilai_raport' => (float) $raport,
            'total_skor' => $result['total_skor'],
            'status_eligible' => $result['status_eligible'],
            'bobot_ujian' => $bobotUjian,
            'bobot_raport' => $bobotRaport,
        ]);
    }
    echo 'Seed demo students: ' . count($samples) . " baris\n";
}

echo "Seed selesai.\n";
