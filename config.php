<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database Credentials
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'laundry_db');

try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8", DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $e) {
    die("Database Connection Failed: " . $e->getMessage());
}

// Business Rules & Pricing Constants
define('EXPRESS_MARKUP_PERCENT', 50); // Express speed adds 50% to base service price
define('PERFUME_OPTIONS', [
    'Standard' => 0,
    'Lavender' => 2000,
    'Sakura' => 2000,
    'Vanilla' => 2000,
    'None' => 0
]);

// Initialize Cart Session
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Global Helper Functions

// 1. Currency formatter (Rupiah)
function format_rupiah($number) {
    return 'Rp ' . number_format($number, 0, ',', '.');
}

// 2. Generate Unique Order ID (LND-XXXXX where X is uppercase alphanumeric)
function generate_order_id() {
    $chars = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $order_id = 'LND-';
    for ($i = 0; $i < 5; $i++) {
        $order_id .= $chars[rand(0, strlen($chars) - 1)];
    }
    return $order_id;
}

// 3. Set Flash Message
function set_flash_message($type, $message) {
    $_SESSION['flash'] = [
        'type' => $type, // 'success', 'error', 'info', 'warning'
        'message' => $message
    ];
}

// 4. Get and Clear Flash Message
function get_flash_message() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

// 5. Clean inputs
function sanitize($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

// 6. Check if Admin is Logged In
function is_admin_logged_in() {
    return isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
}

// 7. Require Admin Login
function require_admin_login() {
    if (!is_admin_logged_in()) {
        header("Location: login.php");
        exit;
    }
}
?>
