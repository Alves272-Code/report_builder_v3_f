<?php
// config.php - Global configuration and bootstrapping
define('BASE_URL', '/report_builder_v2/');

// Database connection
$ligaBD_path = __DIR__ . '/../ligaBD.php';
if (file_exists($ligaBD_path)) {
    require_once $ligaBD_path;
} else {
    die('Ficheiro ligaBD.php não encontrado.');
}

if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

function rb_current_user() {
    return isset($_SESSION['UtilizadorEmail']) ? trim((string)$_SESSION['UtilizadorEmail']) : '';
}

function rb_require_auth() {
    $user = rb_current_user();
    if ($user === '') {
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'message' => 'Não autenticado']);
        exit;
    }
    return $user;
}

function rb_json($data, $code = 200) {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function rb_log($msg) {
    error_log('[RBv2] ' . $msg);
}

// Load translations and core analytics engine
$translation = require_once __DIR__ . '/translation.php';
require_once __DIR__ . '/report_engine.php';
?>