<?php
class BaseController {
    protected $db;
    protected $user = null;
    protected $role = null;
    
    public function __construct() {
        $this->db = new SQLite3(DB_PATH);
        $this->checkAuth();
    }
    
    protected function checkAuth() {
        session_start();
        
        if (!isset($_SESSION['user_id'])) {
            // Not logged in, show login page or redirect
            $this->user = null;
            $this->role = null;
            return;
        }
        
        $stmt = $this->db->prepare("SELECT * FROM users WHERE id = :id");
        $stmt->bindValue(':id', $_SESSION['user_id'], SQLITE3_INTEGER);
        $res = $stmt->execute();
        $row = $stmt->fetchArray(SQLITE3_ASSOC);
        
        if ($row) {
            $this->user = $row['username'];
            $this->role = $row['role'];
        } else {
            unset($_SESSION['user_id']);
            $this->user = null;
            $this->role = null;
        }
    }
    
    protected function requireLogin($redirect = '/login') {
        if (!$this->user) {
            header("Location: $redirect");
            exit;
        }
    }
    
    protected function requireRole($allowedRoles) {
        if (!in_array($this->role, $allowedRoles, true)) {
            echo "Akses ditolak. Hanya admin yang dapat mengakses halaman ini.";
            exit;
        }
    }
    
    protected function logout() {
        session_start();
        session_unset();
        session_destroy();
        header("Location: /login");
        exit;
    }
}