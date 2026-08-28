<?php
require_once '../../config/database.php';
requireAdmin();

if (!isset($_GET['id'])) {
    header("Location: index.php");
    exit();
}

$postId = (int)$_GET['id'];

$stmt = $conn->prepare("UPDATE blog_posts SET status = 'published' WHERE id = ?");
$stmt->bind_param("i", $postId);

if ($stmt->execute()) {
    $_SESSION['success'] = 'Post published successfully';
} else {
    $_SESSION['error'] = 'Failed to publish post';
}

$stmt->close();
header("Location: index.php");
exit();
