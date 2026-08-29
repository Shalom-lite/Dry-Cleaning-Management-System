<?php
require_once '../../config/database.php';
requireLogin();

$id = (int)$_GET['id'];

$stmt = $conn->prepare("DELETE FROM customers WHERE id = ?");
$stmt->bind_param("i", $id);

if ($stmt->execute()) {
    $_SESSION['success'] = 'Customer deleted successfully';
} else {
    $_SESSION['error'] = 'Failed to delete customer';
}

$stmt->close();
header("Location: index.php");
exit();
