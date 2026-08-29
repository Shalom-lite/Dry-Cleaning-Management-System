<?php
require_once 'config/database.php';

$services = $conn->query("SELECT * FROM services WHERE is_active = 1 ORDER BY service_name LIMIT 6");
$recentPosts = $conn->query("SELECT * FROM blog_posts WHERE status = 'published' ORDER BY created_at DESC LIMIT 3");
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DryClean Pro - Professional Dry Cleaning Services</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="/Dry_clean/assets/css/style.css">
    <link rel="stylesheet" href="/Dry_clean/assets/css/customer.css">
</head>

<body>
    <nav class="customer-navbar">
        <div class="container">
            <div class="navbar-content">
                <a href="/" class="navbar-brand">
                    <i class="fas fa-tshirt"></i> DryClean Pro
                </a>
                <ul class="navbar-menu">
                    <li><a href="/" class="active"><i class="fas fa-home"></i> Home</a></li>
                    <li><a href="/Dry_clean/services.php"><i class="fas fa-concierge-bell"></i> Services</a></li>
                    <li><a href="/Dry_clean/blog/"><i class="fas fa-blog"></i> Blog</a></li>
                    <?php if (isset($_SESSION['user_id']) && $_SESSION['role'] === 'customer'): ?>
                        <li><a href="/Dry_clean/customer/dashboard.php"><i class="fas fa-user"></i> My Account</a></li>
                    <?php else: ?>
                        <li><a href="/Dry_clean/customer/auth/login.php"><i class="fas fa-sign-in-alt"></i> Login</a></li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <section class="public-hero">
        <div class="container text-center">
            <h1>Professional Dry Cleaning Services</h1>
            <p>Experience the best laundry and dry cleaning services in town. We pick up, clean, and deliver your clothes with care.</p>
            <div class="mt-4">
                <?php if (isset($_SESSION['user_id']) && $_SESSION['role'] === 'customer'): ?>
                    <a href="/Dry_clean/customer/book.php" class="btn btn-light btn-lg me-3">
                        <i class="fas fa-calendar-plus me-2"></i>Book a Service
                    </a>
                <?php else: ?>
                    <a href="/Dry_clean/customer/auth/register.php" class="btn btn-light btn-lg me-3">
                        <i class="fas fa-user-plus me-2"></i>Create Account
                    </a>
                <?php endif; ?>
                <a href="/Dry_clean/services.php" class="btn btn-outline-light btn-lg">
                    <i class="fas fa-concierge-bell me-2"></i>View Services
                </a>
            </div>
        </div>
    </section>

    <section style="padding: 80px 0;">
        <div class="container">
            <div class="text-center mb-5">
                <h2>Our Services</h2>
                <p class="text-muted">Professional cleaning solutions for all your garments</p>
            </div>

            <div class="services-grid">
                <?php while ($service = $services->fetch_assoc()): ?>
                    <div class="service-card">
                        <div class="icon">
                            <i class="fas fa-tshirt"></i>
                        </div>
                        <h4><?php echo htmlspecialchars($service['service_name']); ?></h4>
                        <p class="text-muted"><?php echo htmlspecialchars($service['description'] ?? ''); ?></p>
                        <div class="price"><?php echo formatCurrency($service['price']); ?></div>
                        <small class="text-muted">per item</small>
                    </div>
                <?php endwhile; ?>
            </div>

            <div class="text-center mt-5">
                <a href="/Dry_clean/services.php" class="btn btn-primary btn-lg">
                    View All Services <i class="fas fa-arrow-right ms-2"></i>
                </a>
            </div>
        </div>
    </section>

    <section style="background: #f8fafc; padding: 80px 0;">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6">
                    <h2>How It Works</h2>
                    <p class="text-muted mb-4">Book your laundry service in 3 simple steps</p>

                    <div class="d-flex gap-4 mb-4">
                        <div class="step-number">1</div>
                        <div>
                            <h5>Book Online</h5>
                            <p class="text-muted mb-0">Select your services and schedule a pickup time that works for you.</p>
                        </div>
                    </div>

                    <div class="d-flex gap-4 mb-4">
                        <div class="step-number">2</div>
                        <div>
                            <h5>We Pick Up</h5>
                            <p class="text-muted mb-0">Our team will come to your location to collect your clothes.</p>
                        </div>
                    </div>

                    <div class="d-flex gap-4">
                        <div class="step-number">3</div>
                        <div>
                            <h5>We Deliver</h5>
                            <p class="text-muted mb-0">Get your freshly cleaned clothes delivered to your doorstep.</p>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6 text-center mt-4 mt-lg-0">
                    <img src="https://via.placeholder.com/500x400?text=How+It+Works" alt="How It Works" class="img-fluid rounded-4 shadow">
                </div>
            </div>
        </div>
    </section>

    <?php if ($recentPosts->num_rows > 0): ?>
        <section style="padding: 80px 0;">
            <div class="container">
                <div class="text-center mb-5">
                    <h2>Latest from Our Blog</h2>
                    <p class="text-muted">Tips and updates from the DryClean Pro team</p>
                </div>

                <div class="row">
                    <?php while ($post = $recentPosts->fetch_assoc()): ?>
                        <div class="col-lg-4 mb-4">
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
                                    <h4><a href="/Dry_clean/blog/view.php?id=<?php echo $post['id']; ?>"><?php echo htmlspecialchars($post['title']); ?></a></h4>
                                    <p><?php echo substr(strip_tags($post['content']), 0, 80); ?>...</p>
                                    <a href="/Dry_clean/blog/view.php?id=<?php echo $post['id']; ?>" class="btn btn-sm btn-primary">
                                        Read More <i class="fas fa-arrow-right ms-1"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <section style="background: linear-gradient(135deg, #2563eb, #0ea5e9); color: white; padding: 80px 0;">
        <div class="container text-center">
            <h2>Ready to Get Started?</h2>
            <p class="mb-4" style="opacity: 0.9;">Create an account today and enjoy convenient laundry services.</p>
            <?php if (isset($_SESSION['user_id']) && $_SESSION['role'] === 'customer'): ?>
                <a href="/Dry_clean/customer/book.php" class="btn btn-light btn-lg">
                    <i class="fas fa-calendar-plus me-2"></i>Book Now
                </a>
            <?php else: ?>
                <a href="/Dry_clean/customer/auth/register.php" class="btn btn-light btn-lg">
                    <i class="fas fa-user-plus me-2"></i>Create Free Account
                </a>
            <?php endif; ?>
        </div>
    </section>

    <footer style="background: #1e293b; color: white; padding: 40px 0;">
        <div class="container">
            <div class="row">
                <div class="col-md-4 mb-4 mb-md-0">
                    <h5><i class="fas fa-tshirt me-2"></i>DryClean Pro</h5>
                    <p class="mb-0">Professional dry cleaning and laundry services. Quality care for your garments.</p>
                </div>
                <div class="col-md-4 mb-4 mb-md-0">
                    <h6>Quick Links</h6>
                    <ul class="list-unstyled">
                        <li><a href="/Dry_clean/services.php" class="text-white">Services</a></li>
                        <li><a href="/Dry_clean/blog/" class="text-white">Blog</a></li>
                        <li><a href="/Dry_clean/customer/auth/login.php" class="text-white">Login</a></li>
                    </ul>
                </div>
                <div class="col-md-4">
                    <h6>Contact Us</h6>
                    <ul class="list-unstyled">
                        <li><i class="fas fa-phone me-2"></i>0800 DRYCLEAN</li>
                        <li><i class="fas fa-envelope me-2"></i>info@drycleanpro.com</li>
                    </ul>
                </div>
            </div>
            <hr class="my-4" style="border-color: #374151;">
            <div class="text-center">
                <p class="mb-0">&copy; <?php echo date('Y'); ?> DryClean Pro. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <style>
        .step-number {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, #2563eb, #0ea5e9);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            font-weight: 700;
            flex-shrink: 0;
        }
    </style>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>