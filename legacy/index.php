<?php
require_once __DIR__ . '/config.php';

// Check if this is an API request
$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$uri = str_replace('/sippses', '', $uri);
$uri = trim($uri, '/');

// API routes
if (strpos($uri, '/api/') === 0) {
    require_once __DIR__ . '/api.php';
    exit;
}

// Web routes
$uri = str_replace('/sippses', '', $uri);
$uri = trim($uri, '/');

// Default route
if ($uri === '' || $uri === '/') {
    $uri = '/login';
}

// Include controller based on route
$controller = ucfirst(basename($uri)) . 'Controller.php';
$controllerPath = __DIR__ . '/controllers/' . $controller;

if (file_exists($controllerPath)) {
    require_once $controllerPath;
    $controllerObj = new basename($controller, 'Controller.php');
    
    // Handle methods
    $method = 'index';
    if (isset($_GET['action'])) {
        $method = $_GET['action'];
    } elseif (isset($_POST['action'])) {
        $method = $_POST['action'];
    }
    
    if (method_exists($controllerObj, $method)) {
        $controllerObj->$method();
    } else {
        echo "Method $method not found";
    }
} else {
    echo "Controller not found: $controller";
}