<?php
require_once __DIR__ . '/BaseController.php';

class CriteriaController extends BaseController {
    public function index() {
        $this->requireLogin('/login');
        $this->requireRole(['admin']);
        
        $db = new SQLite3(DB_PATH);
        
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Handle bobot update
            if (isset($_POST['update_bobot'])) {
                $id = $_POST['criteria_id'] ?? 0;
                $bobot = $_POST['bobot'] ?? 0;
                
                if ($id && is_numeric($bobot) && $bobot >= 0 && $bobot <= 1) {
                    // Check total bobot
                    $res = $db->query("SELECT bobot FROM criteria");
                    $total = 0;
                    while ($row = $res->fetchArray(SQLITE3_ASSOC)) {
                        $total += $row['bobot'];
                    }
                    $total = $total - ($db->query("SELECT bobot FROM criteria WHERE id = $id")->fetchArray(SQLITE3_ASSOC)['bobot'] ?? 0) + $bobot;
                    
                    if (abs($total - 1.0) > 0.001) {
                        echo "<div class='alert alert-danger'>Total bobot harus sama dengan 1.00. Total saat ini: " . number_format($total, 2, ',', '') . "</div>";
                    } else {
                        $stmt = $db->prepare("UPDATE criteria SET bobot = :bobot WHERE id = :id");
                        $stmt->bindValue(':bobot', $bobot, SQLITE3_FLOAT);
                        $stmt->bindValue(':id', $id, SQLITE3_INTEGER);
                        $stmt->execute();
                        echo "<div class='alert alert-success'>Bobot kriteria berhasil diperbarui.</div>";
                    }
                } else {
                    echo "<div class='alert alert-danger'>Bobot tidak valid.</div>";
                }
            }
            
            // Handle add criteria
            if (isset($_POST['add_criteria'])) {
                $nama = $_POST['nama_kriteria'] ?? '';
                $bobot = $_POST['bobot'] ?? 0;
                
                if ($nama && is_numeric($bobot) && $bobot >= 0 && $bobot <= 1) {
                    // Check if already exists
                    $res = $db->query("SELECT * FROM criteria WHERE nama_kriteria = '$nama'");
                    if ($res->fetchArray(SQLITE3_ASSOC)) {
                        echo "<div class='alert alert-danger'>Kriteria sudah ada.</div>";
                    } else {
                        $stmt = $db->prepare("INSERT INTO criteria (nama_kriteria, bobot) VALUES (:nama, :bobot)");
                        $stmt->bindValue(':nama', $nama, SQLITE3_TEXT);
                        $stmt->bindValue(':bobot', $bobot, SQLITE3_FLOAT);
                        $stmt->execute();
                        echo "<div class='alert alert-success'>Kriteria berhasil ditambahkan.</div>";
                    }
                } else {
                    echo "<div class='alert alert-danger'>Nama dan bobot wajib diisi.</div>";
                }
            }
            
            // Refresh and display
            $this->renderForm();
            return;
        }
        
        // GET request - show the form
        $this->renderForm();
    }
    
    private function renderForm() {
        $res = $db->query("SELECT * FROM criteria ORDER BY id");
        $criteria = [];
        while ($row = $res->fetchArray(SQLITE3_ASSOC)) {
            $criteria[] = $row;
        }
        
        // Calculate total bobot
        $totalBobot = 0;
        $criteriaRows = '';
        foreach ($criteria as $c) {
            $totalBobot += $c['bobot'];
            $criteriaRows .= '<tr data-id="' . $c['id'] . '">';
            $criteriaRows .= '<td>' . ($criteria.indexOf($c) + 1) . '</td>';
            $criteriaRows .= '<td>' . htmlspecialchars($c['nama_kriteria']) . '</td>';
            $criteriaRows .= '<td><input type="number" class="form-control bobot-input" min="0" max="1" step="0.05" value="' . number_format($c['bobot'], 2, ',', '') . '" style="width:120px" aria-label="Bobot ' . htmlspecialchars($c['nama_kriteria']) . '"></td>';
            $criteriaRows .= '<td><button class="btn btn-sm btn-outline-danger delete-criteria" title="Hapus"><i class="bi bi-trash"></i></button></td>';
            $criteriaRows .= '</tr>';
        }
        
        $valid = abs($totalBobot - 1) < 0.001;
        
        echo '
        <div class="card mt-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Daftar Kriteria</span>
                <button class="btn btn-accent btn-sm" id="addCriteriaBtn"><i class="bi bi-plus-lg me-1"></i>Tambah Kriteria</button>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0" id="criteriaTable">
                    <thead>
                        <tr>
                            <th style="width:60px">No</th>
                            <th>Nama Kriteria</th>
                            <th style="width:180px">Bobot</th>
                            <th style="width:140px">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        ' . $criteriaRows . '
                    </tbody>
                </table>
            </div>
            <div class="card-body border-top d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>Total Bobot: <span class="total-indicator" id="totalBobot">' . number_format($totalBobot, 2, ',', '') . '</span> <span id="validLabel" class="ms-1"></span>
                    <div class="form-text">Perubahan berlaku untuk perhitungan berikutnya.</div>
                </div>
                <button class="btn btn-primary" id="saveCriteria" disabled><i class="bi bi-check2-circle me-1"></i>Simpan Semua Perubahan</button>
            </div>
        </div>';
    }
}