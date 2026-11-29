<?php
require_once __DIR__ . '/BaseController.php';

class RankingController extends BaseController {
    public function index() {
        $this->requireLogin('/login');
        $this->requireRole(['admin', 'guru']);
        
        $db = new SQLite3(DB_PATH);
        
        // Get filter and search from query string
        $search = $_GET['search'] ?? '';
        $filter = $_GET['filter'] ?? 'all';
        $page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
        $limit = 20;
        $offset = ($page - 1) * $limit;
        
        // Build query with filters
        $query = "SELECT * FROM students WHERE 1";
        $countQuery = "SELECT COUNT(*) FROM students WHERE 1";
        $params = [];
        $typeParams = [];
        
        if ($search) {
            $query .= " AND (nisn LIKE :search OR nama LIKE :search)";
            $countQuery .= " AND (nisn LIKE :search OR nama LIKE :search)";
            $typeParams[':search'] = "%$search%";
        }
        
        if ($filter === 'eligible') {
            $query .= " AND status_eligible = 1";
            $countQuery .= " AND status_eligible = 1";
        } elseif ($filter === 'not_eligible') {
            $query .= " AND status_eligible = 0";
            $countQuery .= " AND status_eligible = 0";
        }
        
        $query .= " ORDER BY total_skor DESC LIMIT :limit OFFSET :offset";
        
        $stmt = $db->prepare($query);
        foreach ($typeParams as $key => $value) {
            $stmt->bindValue($key, $value, SQLITE3_TEXT);
        }
        $stmt->bindValue(':limit', $limit, SQLITE3_INTEGER);
        $stmt->bindValue(':offset', $offset, SQLITE3_INTEGER);
        
        $res = $stmt->execute();
        $students = [];
        while ($row = $res->fetchArray(SQLITE3_ASSOC)) {
            $students[] = $row;
        }
        
        // Get total count
        $countStmt = $db->prepare($countQuery);
        foreach ($typeParams as $key => $value) {
            $countStmt->bindValue($key, $typeParams[$key], SQLITE3_TEXT);
        }
        $countRes = $countStmt->execute();
        $total = $countRes->fetchArray(SQLITE3_ASSOC)[0];
        $totalPages = ceil($total / $limit);
        if ($page > $totalPages) $page = $totalPages;
        
        // Get criteria for display
        $criteriaRes = $db->query("SELECT * FROM criteria");
        $criteria = [];
        while ($row = $criteriaRes->fetchArray(SQLITE3_ASSOC)) {
            $criteria[] = $row;
        }
        
        // Calculate bobot display
        $ujianBobot = 0.6;
        $raportBobot = 0.4;
        foreach ($criteria as $c) {
            if (strtolower($c['nama_kriteria']) === 'nilai ujian') $ujianBobot = $c['bobot'];
            if (strtolower($c['nama_kriteria']) === 'nilai raport') $raportBobot = $c['bobot'];
        }
        
        require_once __DIR__ . '/../views/ranking.php';
    }
}