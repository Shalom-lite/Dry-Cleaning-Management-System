<?php
require_once 'config/database.php';

$services = $conn->query("SELECT * FROM services WHERE is_active = 1 ORDER BY service_name");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Our Services - DryClean Pro</title>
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
                    <li><a href="/Dry_clean/services.php" class="active"><i class="fas fa-concierge-bell"></i> Services</a></li>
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

    <section class="public-hero" style="padding: 60px 0;">
        <div class="container text-center">
            <h1>Our Services</h1>
            <p>Professional cleaning solutions tailored to your needs</p>
        </div>
    </section>

    <section style="padding: 80px 0;">
        <div class="container">
            <div class="row">
                <?php while ($service = $services->fetch_assoc()): ?>
                    <div class="col-lg-4 col-md-6 mb-4">
                        <div class="service-card h-100">
                            <div class="icon">
                                <i class="fas fa-tshirt"></i>
                            </div>
                            <h4><?php echo htmlspecialchars($service['service_name']); ?></h4>
                            <p class="text-muted"><?php echo htmlspecialchars($service['description'] ?? 'Professional cleaning service for your garments.'); ?></p>
                            <div class="price"><?php echo formatCurrency($service['price']); ?></div>
                            <small class="text-muted d-block mb-3">per item</small>
                            <?php if (isset($_SESSION['user_id']) && $_SESSION['role'] === 'customer'): ?>
                                <a href="/Dry_clean/customer/book.php" class="btn btn-primary">
                                    <i class="fas fa-calendar-plus me-2"></i>Book Now
                                </a>
                            <?php else: ?>
                                <a href="/Dry_clean/customer/auth/register.php" class="btn btn-outline-primary">
                                    <i class="fas fa-user-plus me-2"></i>Sign Up to Book
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>

            <?php if ($services->num_rows === 0): ?>
                <div class="text-center py-5">
                    <i class="fas fa-concierge-bell fa-4x text-muted mb-4"></i>
                    <h3>No services available</h3>
                    <p class="text-muted">Please check back later for our services.</p>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <section style="background: #f8fafc; padding: 80px 0;">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-8 text-center">
                    <h2>Why Choose Us?</h2>
                    <p class="text-muted mb-5">We're committed to providing the best laundry experience</p>
                </div>
            </div>
            <div class="row">
                <div class="col-md-4 mb-4">
                    <div class="text-center">
                        <div class="icon mb-3 mx-auto" style="background: rgba(37, 99, 235, 0.1); width: 80px; height: 80px; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                            <i class="fas fa-truck" style="font-size: 32px; color: #2563eb;"></i>
                        </div>
                        <h5>Free Pickup & Delivery</h5>
                        <p class="text-muted">We come to you. Free pickup and delivery within our service area.</p>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="text-center">
                        <div class="icon mb-3 mx-auto" style="background: rgba(16, 185, 129, 0.1); width: 80px; height: 80px; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                            <i class="fas fa-award" style="font-size: 32px; color: #10b981;"></i>
                        </div>
                        <h5>Premium Quality</h5>
                        <p class="text-muted">Expert care for all your garments using the best cleaning methods.</p>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="text-center">
                        <div class="icon mb-3 mx-auto" style="background: rgba(245, 158, 11, 0.1); width: 80px; height: 80px; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                            <i class="fas fa-clock" style="font-size: 32px; color: #f59e0b;"></i>
                        </div>
                        <h5>Fast Turnaround</h5>
                        <p class="text-muted">Quick turnaround time. Most orders ready within 24-48 hours.</p>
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
</body>
</html>
