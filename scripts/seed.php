<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Database;

$pdo = Database::pdo();

if ((int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() === 0) {
    $stmt = $pdo->prepare('INSERT INTO users (username, password, role) VALUES (:username, :password, :role)');
    $stmt->execute([
        ':username' => 'admin',
        ':password' => password_hash('admin123', PASSWORD_DEFAULT),
        ':role' => 'admin',
    ]);
    $stmt->execute([
        ':username' => 'guru',
        ':password' => password_hash('guru123', PASSWORD_DEFAULT),
        ':role' => 'guru',
    ]);
    echo "Seed users: admin/admin123, guru/guru123\n";
}

if ((int) $pdo->query('SELECT COUNT(*) FROM criteria')->fetchColumn() === 0) {
    $stmt = $pdo->prepare('INSERT INTO criteria (nama_kriteria, bobot) VALUES (:nama, :bobot)');
    $stmt->execute([':nama' => 'Nilai Ujian', ':bobot' => 0.60]);
    $stmt->execute([':nama' => 'Nilai Raport', ':bobot' => 0.40]);
    echo "Seed criteria: Nilai Ujian 0.60, Nilai Raport 0.40\n";
}

if (in_array('--demo', $argv, true) && (int) $pdo->query('SELECT COUNT(*) FROM students')->fetchColumn() === 0) {
    $samples = [
        ['1111111111', 'Aulia Rahma', 92, 95],
        ['2222222222', 'Bagas Pratama', 88, 84],
        ['3333333333', 'Citra Dewi', 79, 86],
        ['4444444444', 'Dimas Saputra', 75, 78],
        ['5555555555', 'Eka Lestari', 83, 80],
        ['6666666666', 'Fajar Nugroho', 68, 72],
        ['7777777777', 'Gita Permata', 90, 88],
        ['8888888888', 'Hendra Wijaya', 65, 70],
        ['9999999999', 'Indah Sari', 77, 74],
        ['1010101010', 'Joko Susilo', 60, 66],
        ['1212121212', 'Kartika Ayu', 85, 91],
    ];
    $stmt = $pdo->prepare(
        'INSERT INTO students (nisn, nama, nilai_ujian, nilai_raport, total_skor, status_eligible)
         VALUES (:nisn, :nama, :ujian, :raport, :total, :status)'
    );
    foreach ($samples as [$nisn, $nama, $ujian, $raport]) {
        $total = round(($ujian * 0.6) + ($raport * 0.4), 2);
        $stmt->execute([
            ':nisn' => $nisn,
            ':nama' => $nama,
            ':ujian' => $ujian,
            ':raport' => $raport,
            ':total' => $total,
            ':status' => $total >= 70 ? 1 : 0,
        ]);
    }
    echo 'Seed demo students: ' . count($samples) . " baris\n";
}

echo "Seed selesai.\n";
