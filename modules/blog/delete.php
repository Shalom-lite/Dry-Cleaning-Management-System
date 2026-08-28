<?php
require_once '../../config/database.php';
requireAdmin();

if (!isset($_GET['id'])) {
    header("Location: index.php");
    exit();
}

$postId = (int)$_GET['id'];

$stmt = $conn->prepare("DELETE FROM blog_posts WHERE id = ?");
$stmt->bind_param("i", $postId);

if ($stmt->execute()) {
    $_SESSION['success'] = 'Post deleted successfully';
} else {
    $_SESSION['error'] = 'Failed to delete post';
}

$stmt->close();
header("Location: index.php");
exit();
