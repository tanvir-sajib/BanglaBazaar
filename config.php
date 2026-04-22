<?php
// ============================================================
// BanglaBazaar - config.php (SECURED)
// ============================================================

// Set to false on live server
define('DEV_MODE', true);

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'ecommerce');
define('SITE_NAME', 'BanglaBazaar');
define('SITE_URL',  'http://localhost/BanglaBazaar%20(UI)');
define('CURRENCY',  '৳');

// Hide errors from users on production
if (DEV_MODE) {
    ini_set('display_errors', 1);
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', 0);
    error_reporting(0);
    ini_set('log_errors', 1);
    ini_set('error_log', __DIR__ . '/logs/php_errors.log');
}

// Database connection
$db = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($db->connect_error) {
    if (DEV_MODE) {
        die("Connection failed: " . $db->connect_error);
    } else {
        die("Service temporarily unavailable. Please try again later.");
    }
}
$db->set_charset("utf8mb4");

// Hardened session
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 86400,
        'path'     => '/',
        'secure'   => !DEV_MODE,
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
    session_start();
}

// Prevent session fixation
if (!isset($_SESSION['_initiated'])) {
    session_regenerate_id(true);
    $_SESSION['_initiated'] = true;
}

// CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function verify_csrf($token) {
    if (!isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(403);
        die("Invalid request. Please go back and try again.");
    }
}

function sanitize_input($data) {
    return htmlspecialchars(strip_tags(trim($data)), ENT_QUOTES, 'UTF-8');
}

// Brute force rate limiting
function check_rate_limit($key, $max = 5, $window = 300) {
    $file = sys_get_temp_dir() . '/bb_rl_' . md5($key) . '.json';
    $now  = time();
    $data = file_exists($file) ? json_decode(file_get_contents($file), true) : ['count' => 0, 'start' => $now];
    if ($now - $data['start'] > $window) {
        $data = ['count' => 0, 'start' => $now];
    }
    $data['count']++;
    file_put_contents($file, json_encode($data));
    return $data['count'] <= $max;
}