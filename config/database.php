<?php
session_start();

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'dry_clean_db');

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$conn->set_charset("utf8");

define('PAYSTACK_PUBLIC_KEY', 'pk_test_');
define('PAYSTACK_SECRET_KEY', 'sk_test_');
define('PAYSTACK_CALLBACK_URL', '/Dry_clean/customer/payment/callback.php');

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function isCustomer() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'customer';
}

function requireLogin() {
    if (!isLoggedIn()) {
        if (isCustomerPortal()) {
            header("Location: /Dry_clean/customer/auth/login.php");
        } else {
            header("Location: /Dry_clean/modules/auth/login.php");
        }
        exit();
    }
}

function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        header("Location: /Dry_clean/modules/orders/index.php");
        exit();
    }
}

function requireCustomer() {
    requireLogin();
    if (!isCustomer()) {
        header("Location: /Dry_clean/");
        exit();
    }
}

function isCustomerPortal() {
    $uri = $_SERVER['REQUEST_URI'] ?? '';
    return strpos($uri, '/customer/') !== false;
}

function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

function formatCurrency($amount) {
    return '₦' . number_format($amount, 2);
}

function getStatusBadge($status) {
    $badges = [
        'received' => 'bg-primary',
        'washing' => 'bg-info',
        'drying' => 'bg-secondary',
        'ironing' => 'bg-warning',
        'ready' => 'bg-success',
        'delivered' => 'bg-dark'
    ];
    return '<span class="badge ' . ($badges[$status] ?? 'bg-secondary') . '">' . ucfirst($status) . '</span>';
}

function getPaymentStatusBadge($status) {
    $badges = [
        'unpaid' => 'bg-danger',
        'partial' => 'bg-warning',
        'paid' => 'bg-success'
    ];
    return '<span class="badge ' . ($badges[$status] ?? 'bg-secondary') . '">' . ucfirst($status) . '</span>';
}

function getPaymentBadge($status) {
    $badges = [
        'pending' => 'bg-warning',
        'success' => 'bg-success',
        'failed' => 'bg-danger'
    ];
    return '<span class="badge ' . ($badges[$status] ?? 'bg-secondary') . '">' . ucfirst($status) . '</span>';
}
?>
