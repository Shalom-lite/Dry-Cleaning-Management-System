<?php
require_once '../config/database.php';

$posts = $conn->query("SELECT bp.*, u.name as author_name 
    FROM blog_posts bp 
    LEFT JOIN users u ON bp.author_id = u.id 
    WHERE bp.status = 'published' 
    ORDER BY bp.created_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blog - DryClean Pro</title>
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

    <section class="public-hero" style="padding: 60px 0;">
        <div class="container text-center">
            <h1>Our Blog</h1>
            <p>Tips, news, and updates from DryClean Pro</p>
        </div>
    </section>

    <section style="padding: 60px 0;">
        <div class="container">
            <?php if ($posts->num_rows > 0): ?>
                <div class="row">
                    <?php while ($post = $posts->fetch_assoc()): ?>
                        <div class="col-lg-4 col-md-6 mb-4">
                            <div class="blog-card">
                                <?php if ($post['image']): ?>
                                    <img src="/Dry_clean/<?php echo $post['image']; ?>" alt="<?php echo htmlspecialchars($post['title']); ?>">
                                <?php else: ?>
                                    <img src="https://via.placeholder.com/400x200?text=DryClean+Pro" alt="Blog">
                                <?php endif; ?>
                                <div class="content">
                                    <span class="date">
                                        <i class="far fa-calendar me-1"></i>
                                        <?php echo date('M d, Y', strtotime($post['created_at'])); ?>
                                    </span>
                                    <h4><a href="view.php?id=<?php echo $post['id']; ?>"><?php echo htmlspecialchars($post['title']); ?></a></h4>
                                    <p><?php echo substr(strip_tags($post['content']), 0, 100); ?>...</p>
                                    <a href="view.php?id=<?php echo $post['id']; ?>" class="btn btn-sm btn-primary">
                                        Read More <i class="fas fa-arrow-right ms-1"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="text-center py-5">
                    <i class="fas fa-blog fa-4x text-muted mb-4"></i>
                    <h3>No posts yet</h3>
                    <p class="text-muted">Check back soon for updates!</p>
                </div>
            <?php endif; ?>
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
</body>
</html>
