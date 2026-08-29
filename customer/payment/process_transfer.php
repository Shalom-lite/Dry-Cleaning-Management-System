<?php
require_once '../../config/database.php';
requireCustomer();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit();
}

$orderId = (int)$_POST['order_id'];
$amount = floatval($_POST['amount']);
$customerId = $_SESSION['user_id'];

$order = $conn->prepare("SELECT * FROM orders WHERE id = ? AND customer_user_id = ?");
$order->bind_param("ii", $orderId, $customerId);
$order->execute();
$orderResult = $order->get_result();

if ($orderResult->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Order not found']);
    exit();
}
$orderResult->free();

$reference = 'TRF' . time() . rand(1000, 9999);

$stmt = $conn->prepare("INSERT INTO payments (order_id, customer_id, amount, payment_method, payment_type, transaction_reference, status) VALUES (?, ?, ?, 'transfer', 'transfer', ?, 'pending')");
$stmt->bind_param("iids", $orderId, $customerId, $amount, $reference);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'reference' => $reference]);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to record payment']);
}

$stmt->close();
