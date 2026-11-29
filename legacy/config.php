<?php
// Database configuration using SQLite
define('DB_PATH', __DIR__ . '/database/sippse.db');
define('BASE_URL', 'http://' . $_SERVER['HTTP_HOST'] . '/sippses');

// Ensure database directory exists
if (!is_dir(dirname(DB_PATH))) {
}

// Initialize SQLite database if it doesn't exist
if (!file_exists(DB_PATH)) {
    $db = new SQLite3(DB_PATH);
    $db->exec("CREATE TABLE users (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        username VARCHAR(50) UNIQUE,
        password VARCHAR(255),
        role ENUM('admin','guru'),
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");
    $db->exec("CREATE TABLE criteria (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        nama_kriteria VARCHAR(50),
        bobot DECIMAL(4,2),
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");
    $db->exec("CREATE TABLE students (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        nisn VARCHAR(20) UNIQUE,
        nama VARCHAR(100),
        nilai_ujian DECIMAL(5,2),
        nilai_raport DECIMAL(5,2),
        total_skor DECIMAL(5,2),
        status_eligible INTEGER,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");
    $db->exec("CREATE TABLE calculation_logs (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        student_id INTEGER,
        input_data JSON,
        hasil_skor DECIMAL(5,2),
        hasil_status INTEGER,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (student_id) REFERENCES students(id)
    )");
    
    // Insert default admin user
    $hashedPassword = password_hash('admin123', PASSWORD_DEFAULT);
    $stmt = $db->prepare(
        "INSERT INTO users (username, password, role) VALUES (:username, :password, 'admin')"
    );
    $stmt->bindValue(':username', 'admin');
    $stmt->bindValue(':password', $hashedPassword);
    $stmt->execute();
    
    // Insert default criteria
    $stmt = $db->prepare("INSERT INTO criteria (nama_kriteria, bobot) VALUES ('Nilai Ujian', 0.60)");
    $stmt->execute();
    $stmt = $db->prepare("INSERT INTO criteria (nama_kriteria, bobot) VALUES ('Nilai Raport', 0.40)");
    $stmt->execute();
    
    echo "Database initialized successfully.";
}
?>