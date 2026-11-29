<?php
require_once __DIR__ . '/BaseController.php';

class DashboardController extends BaseController {
    public function index() {
        $this->requireLogin('/login');
        $this->requireRole(['admin', 'guru']);
        
        $db = new SQLite3(DB_PATH);
        
        // Get total students
        $res = $db->query("SELECT COUNT(*) AS total FROM students");
        $row = $res->fetchArray(SQLITE3_ASSOC);
        $totalStudents = $row['total'];
        
        // Get average score
        $res = $db->query("SELECT AVG(total_skor) AS avg_score FROM students WHERE total_skor IS NOT NULL");
        $row = $res->fetchArray(SQLITE3_ASSOC);
        $avgScore = $row['avg_score'] !== false ? number_format($row['avg_score'], 2, ',', '') : '0,00';
        
        // Get eligible count
        $res = $db->query("SELECT COUNT(*) AS eligible FROM students WHERE status_eligible = 1");
        $row = $res->fetchArray(SQLITE3_ASSOC);
        $eligibleCount = $row['eligible'];
        
        // Get today's count
        $today = date('Y-m-d');
        $res = $db->query("SELECT COUNT(*) AS today_count FROM students WHERE created_at LIKE '$today%'");
        $row = $res->fetchArray(SQLITE3_ASSOC);
        $todayCount = $row['today_count'];
        
        // Get top 5 students
        $res = $db->query("SELECT * FROM students ORDER BY total_skor DESC LIMIT 5");
        $topStudents = [];
        while ($row = $res->fetchArray(SQLITE3_ASSOC)) {
            $topStudents[] = $row;
        }
        
        require_once __DIR__ . '/../views/dashboard.php';
    }
}