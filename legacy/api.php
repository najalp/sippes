<?php
// API routes for the SNBP Sistem Informasi
header('Content-Type: application/json');

// Include config and database
require_once __DIR__ . '/config.php';
$db = new SQLite3(DB_PATH);

// Handle CORS
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

// Handle OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Get the API endpoint
$uri = $_SERVER['REQUEST_URI'] ?? '/';
$uri = parse_url($uri, PHP_URL_PATH);

// Remove /sippses prefix if present
$uri = str_replace('/sippses', '', $uri);

// Get method
$method = $_SERVER['REQUEST_METHOD'];

// Default to GET if not set
if (!$method) $method = 'GET';

// Parse potential ID from URI
$parts = explode('/', trim($uri, '/'));
$endpoint = $parts[1] ?? '';
$id = $parts[2] ?? null;

// ========== AUTH API ==========

// GET /api/auth/status - Check authentication
if ($endpoint === 'auth' && $method === 'GET') {
    session_start();
    $authenticated = isset($_SESSION['user_id']);
    $username = $authenticated ? $_SESSION['username'] : '';
    $role = $authenticated ? $_SESSION['role'] : '';
    
    echo json_encode([
        'authenticated' => $authenticated,
        'username' => $username,
        'role' => $role
    ]);
    exit;
}

// POST /api/auth/login - Login
if ($endpoint === 'auth' && $method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true) ?? [];
    $username = $data['username'] ?? '';
    $password = $data['password'] ?? '';
    
    $stmt = $db->prepare("SELECT * FROM users WHERE username = :username");
    $stmt->bindValue(':username', $username, SQLITE3_TEXT);
    $res = $stmt->execute();
    $row = $stmt->fetchArray(SQLITE3_ASSOC);
    
    if ($row && password_verify($password, $row['password'])) {
        session_start();
        $_SESSION['user_id'] = $row['id'];
        $_SESSION['username'] = $row['username'];
        $_SESSION['role'] = $row['role'];
        
        echo json_encode([
            'success' => true,
            'username' => $row['username'],
            'role' => $row['role']
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Username atau password salah'
        ]);
    }
    exit;
}

// POST /api/auth/logout - Logout
if ($endpoint === 'auth' && $method === 'POST') {
    session_start();
    session_unset();
    session_destroy();
    
    echo json_encode(['success' => true]);
    exit;
}

// ========== STUDENTS API ==========

// GET /api/students - Get all students (with pagination and filtering)
if ($endpoint === 'students' && $method === 'GET') {
    $page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
    $limit = isset($_GET['limit']) ? max(1, (int)$_GET['limit']) : 20;
    $offset = ($page - 1) * $limit;
    $search = $_GET['search'] ?? '';
    $filter = $_GET['filter'] ?? 'all';
    
    $query = "SELECT * FROM students WHERE 1";
    $params = [];
    
    if ($search) {
        $query .= " AND (nisn LIKE :search OR nama LIKE :search)";
        $params[':search'] = "%$search%";
    }
    
    if ($filter === 'eligible') {
        $query .= " AND status_eligible = 1";
    } elseif ($filter === 'not_eligible') {
        $query .= " AND status_eligible = 0";
    }
    
    $query .= " ORDER BY total_skor DESC LIMIT :limit OFFSET :offset";
    $stmt = $db->prepare($query);
    $stmt->bindValue(':limit', $limit, SQLITE3_INTEGER);
    $stmt->bindValue(':offset', $offset, SQLITE3_INTEGER);
    
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value, SQLITE3_TEXT);
    }
    
    $res = $stmt->execute();
    $students = [];
    while ($row = $res->fetchArray(SQLITE3_ASSOC)) {
        $students[] = $row;
    }
    
    // Get total count for pagination
    $countQuery = "SELECT COUNT(*) FROM students WHERE 1";
    $countStmt = $db->prepare($countQuery);
    if ($search) {
        $countQuery .= " AND (nisn LIKE :search OR nama LIKE :search)";
        $countStmt->bindValue(':search', "%$search%", SQLITE3_TEXT);
    }
    if ($filter === 'eligible') {
        $countQuery .= " AND status_eligible = 1";
    } elseif ($filter === 'not_eligible') {
        $countQuery .= " AND status_eligible = 0";
    }
    $countRes = $countStmt->execute();
    $total = $countRes->fetchArray(SQLITE3_ASSOC)[0];
    
    echo json_encode([
        'students' => $students,
        'total' => $total,
        'page' => $page,
        'last_page' => ceil($total / $limit),
        'per_page' => $limit
    ]);
    exit;
}

// POST /api/students - Create new student
if ($endpoint === 'students' && $method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true) ?? [];
    $nisn = $data['nisn'] ?? '';
    $nama = $data['nama'] ?? '';
    $nilai_ujian = $data['nilai_ujian'] ?? 0;
    $nilai_raport = $data['nilai_raport'] ?? 0;
    
    // Validate
    if (!$nisn || !$nama) {
        echo json_encode(['success' => false, 'message' => 'NISN dan nama wajib diisi']);
        exit;
    }
    
    // Check for duplicate NISN
    $stmt = $db->prepare("SELECT id FROM students WHERE nisn = :nisn");
    $stmt->bindValue(':nisn', $nisn, SQLITE3_TEXT);
    $res = $stmt->execute();
    if ($res->fetchArray(SQLITE3_ASSOC)) {
        echo json_encode(['success' => false, 'message' => 'NISN sudah terdaftar']);
        exit;
    }
    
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
        echo json_encode(['success' => false, 'message' => 'Python calculation failed: ' . implode("\n", $output)]);
        exit;
    }
    
    $result = json_decode(implode("\n", $output), true);
    
    if (isset($result['error'])) {
        echo json_encode(['success' => false, 'message' => $result['error']]);
        exit;
    }
    
    $total_skor = $result['total_skor'] ?? 0;
    $status_eligible = $result['status_eligible'] ?? false;
    
    // Save to database
    $stmt = $db->prepare(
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
    $logStmt = $db->prepare(
        "INSERT INTO calculation_logs (student_id, input_data, hasil_skor, hasil_status) 
         VALUES (:student_id, :input_data, :hasil_skor, :hasil_status)"
    );
    $logStmt->bindValue(':student_id', $db->lastInsertRowID(), SQLITE3_INTEGER);
    $logStmt->bindValue(':input_data', $inputJson, SQLITE3_TEXT);
    $logStmt->bindValue(':hasil_skor', $total_skor, SQLITE3_FLOAT);
    $logStmt->bindValue(':hasil_status', $status_eligible ? 1 : 0, SQLITE3_INTEGER);
    $logStmt->execute();
    
    echo json_encode([
        'success' => true,
        'student' => [
            'id' => $db->lastInsertRowID(),
            'nisn' => $nisn,
            'nama' => $nama,
            'nilai_ujian' => $nilai_ujian,
            'nilai_raport' => $nilai_raport,
            'total_skor' => $total_skor,
            'status_eligible' => $status_eligible
        ]
    ]);
    exit;
}

// GET /api/students/{id} - Get single student
if ($endpoint === 'students' && $method === 'GET' && $id) {
    $stmt = $db->prepare("SELECT * FROM students WHERE id = :id");
    $stmt->bindValue(':id', $id, SQLITE3_INTEGER);
    $res = $stmt->execute();
    $row = $res->fetchArray(SQLITE3_ASSOC);
    
    if ($row) {
        echo json_encode(['success' => true, 'student' => $row]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Siswa tidak ditemukan']);
    }
    exit;
}

// ========== CRITERIA API ==========

// GET /api/criteria - Get all criteria
if ($endpoint === 'criteria' && $method === 'GET') {
    $res = $db->query("SELECT * FROM criteria");
    $criteria = [];
    while ($row = $res->fetchArray(SQLITE3_ASSOC)) {
        $criteria[] = $row;
    }
    
    echo json_encode(['success' => true, 'criteria' => $criteria]);
    exit;
}

// POST /api/criteria - Update criteria
if ($endpoint === 'criteria' && $method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true) ?? [];
    $id = $data['id'] ?? 0;
    $bobot = $data['bobot'] ?? 0;
    
    if (!$id || $bobot < 0 || $bobot > 1) {
        echo json_encode(['success' => false, 'message' => 'ID kriteria dan bobot valid wajib diisi']);
        exit;
    }
    
    // Check if total bobot = 1.00 when updating
    if ($id) {
        $res = $db->query("SELECT bobot FROM criteria");
        $total = 0;
        $criteria = [];
        while ($row = $res->fetchArray(SQLITE3_ASSOC)) {
            $criteria[] = $row['bobot'];
            $total += $row['bobot'];
        }
        
        // If this is the only criteria being updated, check total
        $stmt = $db->prepare("SELECT * FROM criteria WHERE id = :id");
        $stmt->bindValue(':id', $id, SQLITE3_INTEGER);
        $stmtRes = $stmt->execute();
        $row = $stmtRes->fetchArray(SQLITE3_ASSOC);
        
        if ($row) {
            $newTotal = $total - $row['bobot'] + $bobot;
            if (abs($newTotal - 1.0) > 0.001) {
                echo json_encode(['success' => false, 'message' => 'Total bobot harus sama dengan 1.00']);
                exit;
            }
        }
    }
    
    $stmt = $db->prepare("UPDATE criteria SET bobot = :bobot WHERE id = :id");
    $stmt->bindValue(':bobot', $bobot, SQLITE3_FLOAT);
    $stmt->bindValue(':id', $id, SQLITE3_INTEGER);
    $stmt->execute();
    
    echo json_encode(['success' => true]);
    exit;
}

// ========== CALCULATE API ==========

// POST /api/calculate - Calculate eligibility
if ($endpoint === 'calculate' && $method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true) ?? [];
    $nilai_ujian = $data['nilai_ujian'] ?? 0;
    $nilai_raport = $data['nilai_raport'] ?? 0;
    $bobot_ujian = $data['bobot_ujian'] ?? 0.6;
    $bobot_raport = $data['bobot_raport'] ?? 0.4;
    
    // Run Python calculation
    $pythonScript = __DIR__ . '/calculate_eligibility.py';
    $inputJson = json_encode([
        'nilai_ujian' => $nilai_ujian,
        'nilai_raport' => $nilai_raport,
        'bobot_ujian' => $bobot_ujian,
        'bobot_raport' => $bobot_raport
    ]);
    
    $command = "python3 $pythonScript '$inputJson'";
    $output = [];
    $returnCode = 0;
    
    exec($command, $output, $returnCode);
    
    if ($returnCode !== 0) {
        echo json_encode(['success' => false, 'message' => 'Python calculation failed: ' . implode("\n", $output)]);
        exit;
    }
    
    $result = json_decode(implode("\n", $output), true);
    
    if (isset($result['error'])) {
        echo json_encode(['success' => false, 'message' => $result['error']]);
        exit;
    }
    
    echo json_encode([
        'success' => true,
        'total_skor' => $result['total_skor'] ?? 0,
        'status_eligible' => $result['status_eligible'] ?? false
    ]);
    exit;
}

// 404
http_response_code(404);
echo json_encode(['error' => 'Endpoint not found']);