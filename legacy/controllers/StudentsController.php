<?php
require_once __DIR__ . '/BaseController.php';

class StudentsController extends BaseController {
    public function create() {
        $this->requireLogin('/login');
        $this->requireRole(['admin', 'guru']);
        
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $nisn = $_POST['nisn'] ?? '';
            $nama = $_POST['nama'] ?? '';
            $nilai_ujian = $_POST['nilai_ujian'] ?? 0;
            $nilai_raport = $_POST['nilai_raport'] ?? 0;
            
            // Validate
            $errors = [];
            
            if (!$nisn || !preg_match('/^\d{10,16}$/', $nisn)) {
                $errors['nisn'] = 'NISN harus 10-16 digit angka';
            }
            
            if ($this->nisnExists($nisn)) {
                $errors['nisn_duplicate'] = 'NISN sudah terdaftar';
            }
            
            if (!$nama || strlen($nama) < 3) {
                $errors['nama'] = 'Nama minimal 3 karakter';
            }
            
            if (!is_numeric($nilai_ujian) || $nilai_ujian < 0 || $nilai_ujian > 100) {
                $errors['nilai_ujian'] = 'Nilai ujian harus 0-100';
            }
            
            if (!is_numeric($nilai_raport) || $nilai_raport < 0 || $nilai_raport > 100) {
                $errors['nilai_raport'] = 'Nilai raport harus 0-100';
            }
            
            if (empty($errors)) {
                // Run Python calculation
                $pythonScript = __DIR__ . '/calculate_eligibility.py';
                $inputJson = json_encode([
                    'nisn' => $nisn,
                    'nama' => $nama,
                    'nilai_ujian' => $nilai_ujian,
                    'nilai_raport' => $nilai_raport,
                    'bobot_ujian' => 0.6,
                    'bobot_raport' => 0.4
                ]);
                
                $command = "python3 $pythonScript '$inputJson'";
                $output = [];
                $returnCode = 0;
                
                exec($command, $output, $returnCode);
                
                if ($returnCode !== 0) {
                    echo "<div class='alert alert-danger'>Perhitungan gagal: " . implode("\n", $output) . "</div>";
                    return;
                }
                
                $result = json_decode(implode("\n", $output), true);
                
                if (isset($result['error'])) {
                    echo "<div class='alert alert-danger'>" . $result['error'] . "</div>";
                    return;
                }
                
                $total_skor = $result['total_skor'] ?? 0;
                $status_eligible = $result['status_eligible'] ?? false;
                
                // Save to database
                $stmt = $this->db->prepare(
                    "INSERT INTO students (nisn, nama, nilai_ujian, nilai_raport, total_skor, status_eligible) 
                     VALUES (:nisn, :nama, :nilai_ujian, :nilai_raport, :total_skor, :status_eligible)"
                );
                $stmt->bindValue(':nisn', $nisn, SQLITE3_TEXT);
                $stmt->bindValue(':nama', $nama, SQLITE3_TEXT);
                $stmt->bindValue(':nilai_ujian', $nilai_ujian, SQLITE3_FLOAT);
                $stmt->bindValue(':nilai_raport', $nilai_raport, SQLITE3_FLOAT);
                $stmt->bindValue(':total_skor', $total_skor, SQLITE3_FLOAT);
                $stmt->bindValue(':status_eligible', $status_eligible ? 1 : 0, SQLITE3_INTEGER);
                $stmt->execute();
                
                // Save calculation log
                $logStmt = $this->db->prepare(
                    "INSERT INTO calculation_logs (student_id, input_data, hasil_skor, hasil_status) 
                     VALUES (:student_id, :input_data, :hasil_skor, :hasil_status)"
                );
                $logStmt->bindValue(':student_id', $this->db->lastInsertRowID(), SQLITE3_INTEGER);
                $logStmt->bindValue(':input_data', $inputJson, SQLITE3_TEXT);
                $logStmt->bindValue(':hasil_skor', $total_skor, SQLITE3_FLOAT);
                $logStmt->bindValue(':hasil_status', $status_eligible ? 1 : 0, SQLITE3_INTEGER);
                $logStmt->execute();
                
                // Return success via JSON and redirect
                echo json_encode([
                    'success' => true,
                    'message' => 'Data siswa berhasil disimpan',
                    'total_skor' => $total_skor,
                    'status_eligible' => $status_eligible
                ]);
            } else {
                echo "<div class='alert alert-danger'>" . array_values($errors)[0] . "</div>";
            }
        }
        
        // Show create form
        require_once __DIR__ . '/../views/students/create.php';
    }
    
    private function nisnExists($nisn) {
        $stmt = $this->db->prepare("SELECT id FROM students WHERE nisn = :nisn");
        $stmt->bindValue(':nisn', $nisn, SQLITE3_TEXT);
        $res = $stmt->execute();
        return $res->fetchArray(SQLITE3_ASSOC) ? true : false;
    }
}