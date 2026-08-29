<?php
require_once '../config/database.php';
requireCustomer();

$customerId = $_SESSION['user_id'];

$recentOrders = $conn->query("SELECT o.*, 
    (SELECT SUM(oi.quantity * oi.price) FROM order_items oi WHERE oi.order_id = o.id) as total,
    (SELECT COUNT(*) FROM order_items oi WHERE oi.order_id = o.id) as item_count
    FROM orders o 
    WHERE o.customer_user_id = $customerId 
    ORDER BY o.created_at DESC LIMIT 5");

$stats = $conn->query("SELECT 
    COUNT(*) as total_orders,
    SUM(CASE WHEN payment_status = 'paid' THEN 1 ELSE 0 END) as paid_orders,
    SUM(CASE WHEN payment_status = 'unpaid' THEN 1 ELSE 0 END) as unpaid_orders
    FROM orders WHERE customer_user_id = $customerId")->fetch_assoc();

$services = $conn->query("SELECT * FROM services WHERE is_active = 1 ORDER BY service_name LIMIT 6");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Dashboard - DryClean Pro</title>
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
                    <li><a href="dashboard.php" class="active"><i class="fas fa-home"></i> Dashboard</a></li>
                    <li><a href="book.php"><i class="fas fa-calendar-plus"></i> Book Service</a></li>
                    <li><a href="orders.php"><i class="fas fa-list"></i> My Orders</a></li>
                    <li><a href="/Dry_clean/blog/"><i class="fas fa-blog"></i> Blog</a></li>
                </ul>
                <div class="navbar-user">
                    <div class="dropdown">
                        <button class="btn btn-link dropdown-toggle" type="button" data-bs-toggle="dropdown">
                            <div class="user-avatar-sm"><?php echo strtoupper(substr($_SESSION['name'], 0, 1)); ?></div>
                            <?php echo $_SESSION['name']; ?>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="profile.php"><i class="fas fa-user me-2"></i>Profile</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="auth/logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <div class="customer-content">
        <div class="container">
            <div class="welcome-section">
                <h1>Welcome back, <?php echo $_SESSION['name']; ?>!</h1>
                <p>Manage your laundry services and track your orders</p>
            </div>

            <div class="row mb-4">
                <div class="col-md-4">
                    <div class="stat-card primary">
                        <div class="icon"><i class="fas fa-shopping-bag"></i></div>
                        <h3><?php echo $stats['total_orders'] ?? 0; ?></h3>
                        <p>Total Orders</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stat-card success">
                        <div class="icon"><i class="fas fa-check-circle"></i></div>
                        <h3><?php echo $stats['paid_orders'] ?? 0; ?></h3>
                        <p>Paid Orders</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stat-card warning">
                        <div class="icon"><i class="fas fa-clock"></i></div>
                        <h3><?php echo $stats['unpaid_orders'] ?? 0; ?></h3>
                        <p>Pending Payment</p>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-lg-8">
                    <div class="card mb-4">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="mb-0"><i class="fas fa-history me-2"></i>Recent Orders</h5>
                            <a href="orders.php" class="btn btn-sm btn-primary">View All</a>
                        </div>
                        <div class="card-body">
                            <?php if ($recentOrders->num_rows > 0): ?>
                                <div class="table-responsive">
                                    <table class="table">
                                        <thead>
                                            <tr>
                                                <th>Order ID</th>
                                                <th>Items</th>
                                                <th>Total</th>
                                                <th>Status</th>
                                                <th>Date</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php while ($order = $recentOrders->fetch_assoc()): ?>
                                                <tr>
                                                    <td><strong>#<?php echo $order['id']; ?></strong></td>
                                                    <td><?php echo $order['item_count']; ?> items</td>
                                                    <td><?php echo formatCurrency($order['total'] ?? 0); ?></td>
                                                    <td><?php echo getStatusBadge($order['status']); ?></td>
                                                    <td><?php echo date('M d', strtotime($order['created_at'])); ?></td>
                                                </tr>
                                            <?php endwhile; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php else: ?>
                                <div class="text-center py-4">
                                    <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                                    <p class="text-muted">No orders yet. <a href="book.php">Book your first service</a></p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-4">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="fas fa-bolt me-2"></i>Quick Actions</h5>
                        </div>
                        <div class="card-body">
                            <a href="book.php" class="btn btn-primary w-100 mb-3">
                                <i class="fas fa-plus me-2"></i>Book New Service
                            </a>
                            <a href="orders.php" class="btn btn-outline-primary w-100 mb-3">
                                <i class="fas fa-list me-2"></i>View All Orders
                            </a>
                            <a href="/Dry_clean/blog/" class="btn btn-outline-secondary w-100">
                                <i class="fas fa-blog me-2"></i>Read Our Blog
                            </a>
                        </div>
                    </div>

                    <div class="card mt-4">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="fas fa-star me-2"></i>Popular Services</h5>
                        </div>
                        <div class="card-body">
                            <?php while ($service = $services->fetch_assoc()): ?>
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span><?php echo $service['service_name']; ?></span>
                                    <span class="badge bg-primary"><?php echo formatCurrency($service['price']); ?></span>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
