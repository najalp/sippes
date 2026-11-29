<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Student
{
    public static function paginate(int $page, int $limit, string $search, string $filter, string $school = ''): array
    {
        $page = max(1, $page);
        $limit = max(1, min(200, $limit));
        $offset = ($page - 1) * $limit;

        $where = '1=1';
        $params = [];
        if ($search !== '') {
            $where .= ' AND (nisn LIKE :search_nisn OR nama LIKE :search_nama)';
            $needle = '%' . $search . '%';
            $params[':search_nisn'] = $needle;
            $params[':search_nama'] = $needle;
        }
        if ($filter === 'eligible') {
            $where .= ' AND status_eligible = 1';
        } elseif ($filter === 'not_eligible') {
            $where .= ' AND status_eligible = 0';
        } elseif ($filter === 'missing_school') {
            $where .= " AND (asal_sekolah = '' OR asal_sekolah IS NULL)";
        }
        if ($school !== '') {
            $where .= ' AND asal_sekolah = :school';
            $params[':school'] = $school;
        }

        $pdo = Database::pdo();
        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM students WHERE $where");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $sql = "SELECT id, nisn, nama, asal_sekolah, nilai_ujian, nilai_raport, total_skor, status_eligible, created_at
                FROM students WHERE $where
                ORDER BY total_skor DESC, id ASC
                LIMIT $limit OFFSET $offset";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        return [
            'students' => $stmt->fetchAll(),
            'total' => $total,
            'page' => $page,
            'last_page' => (int) max(1, ceil($total / $limit)),
            'per_page' => $limit,
        ];
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM students WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function findByNisn(string $nisn): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM students WHERE nisn = :nisn LIMIT 1');
        $stmt->execute([':nisn' => $nisn]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /** Riwayat perhitungan siswa (terbaru lebih dulu). */
    public static function logs(int $id, int $limit = 20): array
    {
        $limit = max(1, min(50, $limit));
        $stmt = Database::pdo()->prepare(
            'SELECT id, input_data, hasil_skor, hasil_status, created_at
             FROM calculation_logs WHERE student_id = :id ORDER BY id DESC LIMIT ' . $limit
        );
        $stmt->execute([':id' => $id]);
        return $stmt->fetchAll();
    }

    /**
     * Simpan siswa + calculation_logs dalam satu transaksi.
     *
     * @param array{nisn:string,nama:string,asal_sekolah:string,nilai_ujian:float,nilai_raport:float,total_skor:float,status_eligible:bool,bobot_ujian:float,bobot_raport:float} $data
     */
    public static function createWithLog(array $data): int
    {
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO students (nisn, nama, asal_sekolah, nilai_ujian, nilai_raport, total_skor, status_eligible)
                 VALUES (:nisn, :nama, :asal_sekolah, :nilai_ujian, :nilai_raport, :total_skor, :status_eligible)'
            );
            $stmt->execute([
                ':nisn' => $data['nisn'],
                ':nama' => $data['nama'],
                ':asal_sekolah' => $data['asal_sekolah'],
                ':nilai_ujian' => $data['nilai_ujian'],
                ':nilai_raport' => $data['nilai_raport'],
                ':total_skor' => $data['total_skor'],
                ':status_eligible' => $data['status_eligible'] ? 1 : 0,
            ]);
            $studentId = (int) $pdo->lastInsertId();

            $log = $pdo->prepare(
                'INSERT INTO calculation_logs (student_id, input_data, hasil_skor, hasil_status)
                 VALUES (:student_id, :input_data, :hasil_skor, :hasil_status)'
            );
            $log->execute([
                ':student_id' => $studentId,
                ':input_data' => json_encode([
                    'nisn' => $data['nisn'],
                    'nama' => $data['nama'],
                    'asal_sekolah' => $data['asal_sekolah'],
                    'nilai_ujian' => $data['nilai_ujian'],
                    'nilai_raport' => $data['nilai_raport'],
                    'bobot_ujian' => $data['bobot_ujian'],
                    'bobot_raport' => $data['bobot_raport'],
                ], JSON_UNESCAPED_UNICODE),
                ':hasil_skor' => $data['total_skor'],
                ':hasil_status' => $data['status_eligible'] ? 1 : 0,
            ]);

            $pdo->commit();
            return $studentId;
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Perbarui data siswa dan simpan log perhitungan terbaru dalam satu transaksi.
     *
     * @param array{nisn:string,nama:string,asal_sekolah:string,nilai_ujian:float,nilai_raport:float,total_skor:float,status_eligible:bool,bobot_ujian:float,bobot_raport:float} $data
     */
    public static function updateWithLog(int $id, array $data): void
    {
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                'UPDATE students
                 SET nisn = :nisn, nama = :nama, asal_sekolah = :asal_sekolah,
                     nilai_ujian = :nilai_ujian, nilai_raport = :nilai_raport,
                     total_skor = :total_skor, status_eligible = :status_eligible
                 WHERE id = :id'
            );
            $stmt->execute([
                ':id' => $id,
                ':nisn' => $data['nisn'],
                ':nama' => $data['nama'],
                ':asal_sekolah' => $data['asal_sekolah'],
                ':nilai_ujian' => $data['nilai_ujian'],
                ':nilai_raport' => $data['nilai_raport'],
                ':total_skor' => $data['total_skor'],
                ':status_eligible' => $data['status_eligible'] ? 1 : 0,
            ]);

            $log = $pdo->prepare(
                'INSERT INTO calculation_logs (student_id, input_data, hasil_skor, hasil_status)
                 VALUES (:student_id, :input_data, :hasil_skor, :hasil_status)'
            );
            $log->execute([
                ':student_id' => $id,
                ':input_data' => json_encode([
                    'nisn' => $data['nisn'],
                    'nama' => $data['nama'],
                    'asal_sekolah' => $data['asal_sekolah'],
                    'nilai_ujian' => $data['nilai_ujian'],
                    'nilai_raport' => $data['nilai_raport'],
                    'bobot_ujian' => $data['bobot_ujian'],
                    'bobot_raport' => $data['bobot_raport'],
                    'updated' => true,
                ], JSON_UNESCAPED_UNICODE),
                ':hasil_skor' => $data['total_skor'],
                ':hasil_status' => $data['status_eligible'] ? 1 : 0,
            ]);

            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    /** Hapus siswa; calculation_logs ikut terhapus via ON DELETE CASCADE. */
    public static function delete(int $id): void
    {
        $stmt = Database::pdo()->prepare('DELETE FROM students WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }

    /** Daftar asal sekolah unik untuk filter dropdown. */
    public static function schools(): array
    {
        return Database::pdo()
            ->query("SELECT DISTINCT asal_sekolah FROM students WHERE asal_sekolah <> '' ORDER BY asal_sekolah")
            ->fetchAll(\PDO::FETCH_COLUMN);
    }

    public static function stats(): array
    {
        $row = Database::pdo()->query(
            "SELECT COUNT(*) AS total,
                    COALESCE(AVG(total_skor), 0) AS avg_skor,
                    COALESCE(SUM(status_eligible = 1), 0) AS eligible
             FROM students"
        )->fetch();

        $total = (int) $row['total'];
        $eligible = (int) $row['eligible'];

        return [
            'total' => $total,
            'avg_skor' => round((float) $row['avg_skor'], 2),
            'eligible' => $eligible,
            'not_eligible' => $total - $eligible,
        ];
    }

    public static function top(int $limit = 5): array
    {
        $limit = max(1, min(50, $limit));
        return Database::pdo()
            ->query("SELECT id, nisn, nama, total_skor, status_eligible FROM students ORDER BY total_skor DESC, id ASC LIMIT $limit")
            ->fetchAll();
    }
}
