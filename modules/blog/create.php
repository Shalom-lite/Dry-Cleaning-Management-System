<?php
require_once '../../config/database.php';
requireAdmin();

$errors = [];
$post = null;

if (isset($_GET['id'])) {
    $postId = (int)$_GET['id'];
    $post = $conn->prepare("SELECT * FROM blog_posts WHERE id = ?");
    $post->bind_param("i", $postId);
    $post->execute();
    $result = $post->get_result();
    $post = $result->fetch_assoc();
    $result->free();
    
    if (!$post) {
        header("Location: index.php");
        exit();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = sanitize($_POST['title'] ?? '');
    $content = $_POST['content'] ?? '';
    $status = sanitize($_POST['status'] ?? 'draft');
    
    if (empty($title)) $errors[] = 'Title is required';
    if (empty($content)) $errors[] = 'Content is required';
    
    $imagePath = $post['image'] ?? '';
    if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
        $uploadDir = '../../assets/images/blog/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        
        $fileName = time() . '_' . basename($_FILES['image']['name']);
        $targetPath = $uploadDir . $fileName;
        
        if (move_uploaded_file($_FILES['image']['tmp_name'], $targetPath)) {
            $imagePath = 'assets/images/blog/' . $fileName;
        }
    }
    
    if (empty($errors)) {
        if (isset($_GET['id'])) {
            $stmt = $conn->prepare("UPDATE blog_posts SET title = ?, content = ?, image = ?, status = ? WHERE id = ?");
            $stmt->bind_param("ssssi", $title, $content, $imagePath, $status, $postId);
        } else {
            $stmt = $conn->prepare("INSERT INTO blog_posts (title, content, image, status, author_id) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("ssssi", $title, $content, $imagePath, $status, $_SESSION['user_id']);
        }
        
        if ($stmt->execute()) {
            $_SESSION['success'] = 'Post saved successfully';
            header("Location: index.php");
            exit();
        } else {
            $errors[] = 'Failed to save post';
        }
        $stmt->close();
    }
}

$pageTitle = isset($_GET['id']) ? 'Edit Post' : 'New Post';
include '../../includes/header.php';
?>

<div class="card">
    <div class="card-header">
        <h5 class="mb-0">
            <i class="fas fa-blog me-2"></i>
            <?php echo isset($_GET['id']) ? 'Edit Post' : 'Create New Post'; ?>
        </h5>
    </div>
    <div class="card-body">
        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <ul class="mb-0">
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo $error; ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">
            <div class="row">
                <div class="col-md-8">
                    <div class="mb-3">
                        <label class="form-label">Title</label>
                        <input type="text" class="form-control" name="title" value="<?php echo htmlspecialchars($post['title'] ?? ''); ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Content</label>
                        <textarea class="form-control" name="content" id="contentEditor" rows="15" required><?php echo $post['content'] ?? ''; ?></textarea>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <select class="form-select" name="status">
                            <option value="draft" <?php echo ($post['status'] ?? '') === 'draft' ? 'selected' : ''; ?>>Draft</option>
                            <option value="published" <?php echo ($post['status'] ?? '') === 'published' ? 'selected' : ''; ?>>Published</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Featured Image</label>
                        <?php if (!empty($post['image'])): ?>
                            <div class="mb-2">
                                <img src="/Dry_clean/<?php echo $post['image']; ?>" alt="" class="img-thumbnail" style="max-height: 150px;">
                            </div>
                        <?php endif; ?>
                        <input type="file" class="form-control" name="image" accept="image/*">
                        <small class="text-muted">Recommended size: 1200x600px</small>
                    </div>

                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i>Save Post
                        </button>
                        <a href="index.php" class="btn btn-secondary">
                            <i class="fas fa-times me-2"></i>Cancel
                        </a>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<link href="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-bs4.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-bs4.min.js"></script>
<script>
    $(document).ready(function() {
        $('#contentEditor').summernote({
            height: 400,
            toolbar: [
                ['style', ['style']],
                ['font', ['bold', 'italic', 'underline', 'clear']],
                ['color', ['color']],
                ['para', ['ul', 'ol', 'paragraph']],
                ['insert', ['link', 'picture']],
                ['view', ['fullscreen', 'codeview']]
            ]
        });
    });
</script>

<?php include '../../includes/footer.php'; ?>
