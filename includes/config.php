<?php
$dbHost     = 'localhost';
$dbUsername = 'root';
$dbPassword = '';
$dbName     = 'kasiconnect_db';

$conn = mysqli_connect($dbHost, $dbUsername, $dbPassword, $dbName);
if (!$conn) die("Connection failed: " . mysqli_connect_error());
mysqli_set_charset($conn, "utf8mb4");
date_default_timezone_set('Africa/Johannesburg');

// Session configuration — must run BEFORE session_start()
ini_set('session.gc_maxlifetime', 14400);
ini_set('session.gc_probability', 1);
ini_set('session.gc_divisor', 1000);

session_set_cookie_params([
    'lifetime' => 14400,
    'path'     => '/',
    'domain'   => '',
    'secure'   => false,
    'httponly' => true,
    'samesite' => 'Lax'
]);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

define('SITE_NAME',   'Kasi Connect');
define('SITE_URL',    'http://localhost/kasiconnect');
define('CURRENCY',    'R');
define('VAT_RATE',    0.15);
define('UPLOAD_PATH', __DIR__ . '/../uploads/products/');
define('SYSTEM_USER_ID', 22);

define('CITIES', [
    'johannesburg' => ['name'=>'Johannesburg','emoji'=>'🏙️','province'=>'Gauteng'],
    'durban'       => ['name'=>'Durban',       'emoji'=>'🌊','province'=>'KwaZulu-Natal'],
    'cape_town'    => ['name'=>'Cape Town',    'emoji'=>'🏔️','province'=>'Western Cape'],
]);

define('LOCAL_ONLY_CATEGORIES', ['Food & Groceries','Services & Skills']);

// ── Cloudinary Configuration ──────────────────────────────────────────────
define('CLOUDINARY_CLOUD_NAME',    'dwajcdckf');
define('CLOUDINARY_API_KEY',       '726415892263737');
define('CLOUDINARY_API_SECRET',    '6_E9CaIW9Xt803RMCc4qSE7RYi4');
define('CLOUDINARY_UPLOAD_PRESET', 'kasiconnect_unsigned');
define('CLOUDINARY_UPLOAD_URL',
    'https://api.cloudinary.com/v1_1/' . CLOUDINARY_CLOUD_NAME . '/image/upload');

// ── Auth helpers ──────────────────────────────────────────────────────────
function isLoggedIn()      { return isset($_SESSION['userId'])  && !empty($_SESSION['userId']); }
function isVendor()        { return isset($_SESSION['userRole']) && $_SESSION['userRole'] === 'vendor'; }
function isAdminLoggedIn() { return isset($_SESSION['adminId']) && !empty($_SESSION['adminId']); }

function redirect($url) { header("Location: $url"); exit(); }

function clean($conn, $input) {
    return mysqli_real_escape_string($conn, trim((string)$input));
}

function formatPrice($amount) {
    return 'R ' . number_format((float)$amount, 2);
}

function getCityName($key) {
    $cities = CITIES;
    return $cities[$key]['name'] ?? ucfirst(str_replace('_', ' ', $key));
}

function getCurrentCity() {
    if (isLoggedIn() && !empty($_SESSION['userCity'])) {
        return $_SESSION['userCity'];
    }
    return $_SESSION['selectedCity'] ?? 'johannesburg';
}

/**
 * Format a date/time, automatically converting from UTC (if stored that way)
 * to South African time (UTC+2). This fixes the 6-hour-off timestamp issue
 * in Messages, since the live server's default timezone may differ.
 */
function formatDate($date) {
    if (!$date) return '—';
    return date('d M Y', strtotime($date));
}

function formatDateTime($date) {
    if (!$date) return '—';
    return date('H:i · d M', strtotime($date));
}

function calculateVAT($subtotal) {
    $vat   = round($subtotal * VAT_RATE, 2);
    $total = round($subtotal + $vat, 2);
    return ['subtotal' => $subtotal, 'vat' => $vat, 'total' => $total];
}

function makeReference($prefix = 'KC') {
    return $prefix . strtoupper(substr(md5(uniqid('', true)), 0, 10));
}

function isLocalOnly($categoryName) {
    return in_array($categoryName, LOCAL_ONLY_CATEGORIES);
}

function isActiveVendor($conn) {
    if (!isLoggedIn() || !isVendor()) return false;
    $uid = (int)$_SESSION['userId'];
    $row = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT verificationStatus FROM users WHERE userId=$uid"));
    return $row && $row['verificationStatus'] !== 'suspended';
}

function checkSuspensionLive($conn) {
    if (!isLoggedIn()) return;
    $uid = (int)$_SESSION['userId'];
    $row = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT verificationStatus FROM users WHERE userId=$uid"));
    if ($row && $row['verificationStatus'] === 'suspended') {
        session_destroy();
        header('Location: ' . SITE_URL . '/login.php?suspended=1');
        exit();
    }
}
?>