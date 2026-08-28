<?php
require_once '../../config/database.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $orderId = (int)$_POST['order_id'];
    $amount = (float)$_POST['amount'];
    $method = sanitize($_POST['payment_method']);
    $reference = sanitize($_POST['reference'] ?? '');

    $order = $conn->prepare("SELECT * FROM orders WHERE id = ?");
    $order->bind_param("i", $orderId);
    $order->execute();
    $orderResult = $order->get_result();
    
    if ($orderResult->num_rows === 0) {
        $_SESSION['error'] = 'Order not found';
        header("Location: index.php");
        exit();
    }
    $orderResult->free();

    $stmt = $conn->prepare("INSERT INTO payments (order_id, amount, payment_type, transaction_reference, status) VALUES (?, ?, ?, ?, 'success')");
    $stmt->bind_param("idss", $orderId, $amount, $method, $reference);
    
    if ($stmt->execute()) {
        $updateOrder = $conn->prepare("UPDATE orders SET payment_status = 'paid' WHERE id = ?");
        $updateOrder->bind_param("i", $orderId);
        $updateOrder->execute();
        $updateOrder->close();
        
        $_SESSION['success'] = 'Payment recorded successfully';
    } else {
        $_SESSION['error'] = 'Failed to record payment';
    }
    
    $stmt->close();
}

header("Location: index.php");
exit();
