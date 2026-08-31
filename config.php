<?php
define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');
define('DB_NAME', getenv('DB_NAME') ?: 'inventory_system');
define('SITE_NAME', 'StockGenius');
define('CURRENCY', '₹');

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);
$conn->set_charset("utf8mb4");

if (session_status() == PHP_SESSION_NONE) session_start();

function isLoggedIn() { return isset($_SESSION['user_id']); }
function requireLogin() { if (!isLoggedIn()) { header("Location: login.php"); exit(); } }
function sanitize($data) { global $conn; return $conn->real_escape_string(htmlspecialchars($data)); }
function formatCurrency($amount) { return CURRENCY . number_format($amount, 2); }
function redirect($url) { header("Location: $url"); exit(); }
function setMessage($type, $msg) { $_SESSION['flash'] = ['type'=>$type, 'msg'=>$msg]; }
function getMessage() { if (isset($_SESSION['flash'])) { $m=$_SESSION['flash']; unset($_SESSION['flash']); return $m; } return null; }
?>
