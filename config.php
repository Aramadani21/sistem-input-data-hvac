<?php
/**
 * Konfigurasi Sistem HVAC RESINDA PARK
 */

// Environment
define('APP_NAME', 'Sistem HVAC RESINDA PARK XXI Karawang');
define('APP_URL', 'https://hvac-resindakrw.byethost7.com');
define('APP_VERSION', '1.0.0');

// Session
define('SESSION_TIMEOUT', 3600); // 1 jam
ini_set('session.gc_maxlifetime', SESSION_TIMEOUT);
session_start();

// Database Connection
define('DB_HOST', 'sql107.byethost7.com');
define('DB_USER', 'b7_42170799');
define('DB_PASS', 'aramadani21');
define('DB_NAME', 'b7_42170799_hvacresida');
define('DB_PORT', 3306);

// Error Reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Timezone
date_default_timezone_set('Asia/Jakarta');

// CONSTANTS
define('UPLOAD_DIR', __DIR__ . '/../uploads/');
define('PDF_DIR', UPLOAD_DIR . 'pdf/');
define('TEMP_DIR', sys_get_temp_dir());

// File Upload
define('MAX_FILE_SIZE', 10 * 1024 * 1024); // 10MB
define('ALLOWED_EXTENSIONS', ['jpg', 'jpeg', 'png', 'pdf', 'xls', 'xlsx']);

// Pagination
define('ITEMS_PER_PAGE', 20);

// Function untuk redirect
function redirect($path) {
    header('Location: ' . APP_URL . '/' . ltrim($path, '/'));
    exit;
}

// Function untuk get current user
function getCurrentUser() {
    return $_SESSION['user'] ?? null;
}

// Function untuk check login
function isLoggedIn() {
    return isset($_SESSION['user']);
}

// Function untuk check role
function hasRole($role) {
    return isLoggedIn() && $_SESSION['user']['role'] === $role;
}

// Function untuk check admin
function isAdmin() {
    return hasRole('admin');
}

// Function untuk format tanggal
function formatTanggal($tanggal, $format = 'd-m-Y') {
    return date($format, strtotime($tanggal));
}

// Function untuk format jam
function formatJam($jam, $format = 'H:i') {
    return date($format, strtotime($jam));
}

// Function untuk sanitasi input
function sanitize($input) {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

// Function untuk generate CSRF token
function generateCSRFToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Function untuk verify CSRF token
function verifyCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}
