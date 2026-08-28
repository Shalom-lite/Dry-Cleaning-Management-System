<?php
require_once '../../config/database.php';
requireAdmin();

$id = (int)$_GET['id'];

if ($id === $_SESSION['user_id']) {
    $_SESSION['error'] = 'You cannot delete your own account';
    header("Location: index.php");
    exit();
}

$stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
$stmt->bind_param("i", $id);

if ($stmt->execute()) {
    $_SESSION['success'] = 'User deleted successfully';
} else {
    $_SESSION['error'] = 'Failed to delete user';
}

$stmt->close();
header("Location: index.php");
exit();
