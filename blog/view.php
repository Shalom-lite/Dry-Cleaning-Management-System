<?php
require_once '../config/database.php';

if (!isset($_GET['id'])) {
    header("Location: index.php");
    exit();
}

$postId = (int)$_GET['id'];
$stmt = $conn->prepare("SELECT bp.*, u.name as author_name 
    FROM blog_posts bp 
    LEFT JOIN users u ON bp.author_id = u.id 
    WHERE bp.id = ? AND bp.status = 'published'");
$stmt->bind_param("i", $postId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header("Location: index.php");
    exit();
}

$postData = $result->fetch_assoc();
$result->free();

$recentPosts = $conn->query("SELECT * FROM blog_posts WHERE status = 'published' AND id != $postId ORDER BY created_at DESC LIMIT 3");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($postData['title']); ?> - DryClean Pro Blog</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="/Dry_clean/assets/css/style.css">
    <link rel="stylesheet" href="/Dry_clean/assets/css/customer.css">
</head>
<body>
    <nav class="customer-navbar">
        <div class="container">
            <div class="navbar-content">
                <a href="/Dry_clean/" class="navbar-brand">
                    <i class="fas fa-tshirt"></i> DryClean Pro
                </a>
                <ul class="navbar-menu">
                    <li><a href="/Dry_clean/"><i class="fas fa-home"></i> Home</a></li>
                    <li><a href="/Dry_clean/services.php"><i class="fas fa-concierge-bell"></i> Services</a></li>
                    <li><a href="/Dry_clean/blog/" class="active"><i class="fas fa-blog"></i> Blog</a></li>
                    <?php if (isset($_SESSION['user_id']) && $_SESSION['role'] === 'customer'): ?>
                        <li><a href="/Dry_clean/customer/dashboard.php"><i class="fas fa-user"></i> My Account</a></li>
                    <?php else: ?>
                        <li><a href="/Dry_clean/customer/auth/login.php"><i class="fas fa-sign-in-alt"></i> Login</a></li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <section style="background: #f8fafc; padding: 40px 0;">
        <div class="container">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="/Dry_clean/">Home</a></li>
                    <li class="breadcrumb-item"><a href="/Dry_clean/blog/">Blog</a></li>
                    <li class="breadcrumb-item active"><?php echo htmlspecialchars(substr($postData['title'], 0, 30)); ?>...</li>
                </ol>
            </nav>
        </div>
    </section>

    <section style="padding: 60px 0;">
        <div class="container">
            <div class="row">
                <div class="col-lg-8">
                    <article class="bg-white rounded-4 shadow-sm p-5">
                        <?php if ($postData['image']): ?>
                            <img src="/Dry_clean/<?php echo $postData['image']; ?>" alt="<?php echo htmlspecialchars($postData['title']); ?>" class="img-fluid rounded mb-4" style="width: 100%; height: 400px; object-fit: cover;">
                        <?php endif; ?>
                        
                        <h1 class="mb-3"><?php echo htmlspecialchars($postData['title']); ?></h1>
                        
                        <div class="d-flex gap-4 text-muted mb-4">
                            <span><i class="far fa-calendar me-1"></i><?php echo date('F d, Y', strtotime($postData['created_at'])); ?></span>
                            <span><i class="far fa-user me-1"></i><?php echo htmlspecialchars($postData['author_name'] ?? 'Admin'); ?></span>
                        </div>
                        
                        <div class="blog-content">
                            <?php echo $postData['content']; ?>
                        </div>
                        
                        <hr class="my-5">
                        
                        <div class="d-flex justify-content-between align-items-center">
                            <a href="/Dry_clean/blog/" class="btn btn-outline-secondary">
                                <i class="fas fa-arrow-left me-2"></i>Back to Blog
                            </a>
                            <?php if (isset($_SESSION['user_id']) && $_SESSION['role'] === 'customer'): ?>
                                <a href="/Dry_clean/customer/book.php" class="btn btn-primary">
                                    Book a Service <i class="fas fa-arrow-right ms-2"></i>
                                </a>
                            <?php endif; ?>
                        </div>
                    </article>
                </div>
                
                <div class="col-lg-4">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="fas fa-clock me-2"></i>Recent Posts</h5>
                        </div>
                        <div class="card-body">
                            <?php while ($recent = $recentPosts->fetch_assoc()): ?>
                                <div class="d-flex gap-3 mb-3 pb-3 border-bottom">
                                    <?php if ($recent['image']): ?>
                                        <img src="/Dry_clean/<?php echo $recent['image']; ?>" alt="" style="width: 60px; height: 60px; object-fit: cover; border-radius: 8px;">
                                    <?php else: ?>
                                        <div style="width: 60px; height: 60px; background: #f1f5f9; border-radius: 8px; display: flex; align-items: center; justify-content: center;">
                                            <i class="fas fa-blog text-muted"></i>
                                        </div>
                                    <?php endif; ?>
                                    <div>
                                        <h6 class="mb-1" style="font-size: 14px;">
                                            <a href="view.php?id=<?php echo $recent['id']; ?>" class="text-decoration-none text-dark">
                                                <?php echo htmlspecialchars(substr($recent['title'], 0, 40)); ?>...
                                            </a>
                                        </h6>
                                        <small class="text-muted"><?php echo date('M d, Y', strtotime($recent['created_at'])); ?></small>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    </div>
                    
                    <div class="card mt-4">
                        <div class="card-body text-center" style="background: linear-gradient(135deg, #2563eb, #0ea5e9); color: white; border-radius: 12px;">
                            <i class="fas fa-concierge-bell fa-2x mb-3"></i>
                            <h5>Need Our Services?</h5>
                            <p class="mb-3" style="opacity: 0.9;">Book a pickup today and get your clothes professionally cleaned.</p>
                            <?php if (isset($_SESSION['user_id']) && $_SESSION['role'] === 'customer'): ?>
                                <a href="/Dry_clean/customer/book.php" class="btn btn-light">Book Now</a>
                            <?php else: ?>
                                <a href="/Dry_clean/customer/auth/register.php" class="btn btn-light">Create Account</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <footer style="background: #1e293b; color: white; padding: 40px 0;">
        <div class="container">
            <div class="text-center">
                <p class="mb-0">&copy; <?php echo date('Y'); ?> DryClean Pro. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <style>
        .blog-content p { margin-bottom: 1.5rem; line-height: 1.8; }
        .blog-content h2, .blog-content h3 { margin-top: 2rem; margin-bottom: 1rem; }
        .blog-content img { max-width: 100%; height: auto; border-radius: 8px; margin: 1.5rem 0; }
    </style>
</body>
</html>
