<?php
require_once __DIR__ . '/BaseController.php';

class AuthController extends BaseController {
    public function index() {
        if ($this->user) {
            header("Location: /dashboard");
            exit;
        }
        
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $username = $_POST['username'] ?? '';
            $password = $_POST['password'] ?? '';
            
            $db = new SQLite3(DB_PATH);
            $stmt = $db->prepare("SELECT * FROM users WHERE username = :username");
            $stmt->bindValue(':username', $username, SQLITE3_TEXT);
            $res = $stmt->execute();
            $row = $stmt->fetchArray(SQLITE3_ASSOC);
            
            if ($row && password_verify($password, $row['password'])) {
                session_start();
                $_SESSION['user_id'] = $row['id'];
                $_SESSION['username'] = $row['username'];
                $_SESSION['role'] = $row['role'];
                header("Location: /dashboard");
                exit;
            } else {
                echo "<div class='alert alert-danger'>Username atau password salah.</div>";
            }
        }
        
        // Login page
        require_once __DIR__ . '/../views/login.php';
    }
    
    public function logout() {
        $this->logout();
    }
}