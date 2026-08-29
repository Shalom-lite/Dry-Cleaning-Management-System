<?php
require_once '../config/database.php';
requireCustomer();

$customerId = $_SESSION['user_id'];
$status = sanitize($_GET['status'] ?? '');

$whereClause = "WHERE o.customer_user_id = $customerId";
if (!empty($status)) {
    $whereClause .= " AND o.status = '$status'";
}

$orders = $conn->query("SELECT o.*, 
    (SELECT SUM(oi.quantity * oi.price) FROM order_items oi WHERE oi.order_id = o.id) as total,
    (SELECT COUNT(*) FROM order_items oi WHERE oi.order_id = o.id) as item_count
    FROM orders o 
    $whereClause
    ORDER BY o.created_at DESC");

$statuses = ['received', 'washing', 'drying', 'ironing', 'ready', 'delivered'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders - DryClean Pro</title>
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
                    <li><a href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a></li>
                    <li><a href="book.php"><i class="fas fa-calendar-plus"></i> Book Service</a></li>
                    <li><a href="orders.php" class="active"><i class="fas fa-list"></i> My Orders</a></li>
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
                <h1>My Orders</h1>
                <p>Track and manage your service orders</p>
            </div>

            <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
                <a href="book.php" class="btn btn-primary">
                    <i class="fas fa-plus me-2"></i>Book New Service
                </a>
                <div class="d-flex gap-2">
                    <select class="form-select" style="width: auto;" onchange="filterByStatus(this.value)">
                        <option value="">All Status</option>
                        <?php foreach ($statuses as $s): ?>
                            <option value="<?php echo $s; ?>" <?php echo $status === $s ? 'selected' : ''; ?>><?php echo ucfirst($s); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
            <?php endif; ?>

            <div class="row">
                <?php if ($orders->num_rows > 0): ?>
                    <?php while ($order = $orders->fetch_assoc()): ?>
                        <div class="col-lg-6 mb-4">
                            <div class="card">
                                <div class="card-header d-flex justify-content-between align-items-center">
                                    <div>
                                        <strong>Order #<?php echo $order['id']; ?></strong>
                                        <span class="ms-2"><?php echo getStatusBadge($order['status']); ?></span>
                                        <?php if ($order['payment_status'] !== 'paid'): ?>
                                            <span class="ms-2 badge bg-danger"><?php echo ucfirst($order['payment_status']); ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <small class="text-muted"><?php echo date('M d, Y', strtotime($order['created_at'])); ?></small>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-6">
                                            <small class="text-muted">Items</small>
                                            <p class="mb-2"><?php echo $order['item_count']; ?> services</p>
                                            
                                            <small class="text-muted">Pickup Date</small>
                                            <p class="mb-0"><?php echo $order['pickup_date'] ? date('M d, Y', strtotime($order['pickup_date'])) : '-'; ?></p>
                                        </div>
                                        <div class="col-6 text-end">
                                            <small class="text-muted">Total</small>
                                            <h4 class="mb-2 text-primary"><?php echo formatCurrency($order['total'] ?? 0); ?></h4>
                                            <?php if ($order['payment_status'] !== 'paid'): ?>
                                                <a href="payment/pay.php?order_id=<?php echo $order['id']; ?>" class="btn btn-sm btn-success">
                                                    <i class="fas fa-credit-card me-1"></i>Pay Now
                                                </a>
                                            <?php else: ?>
                                                <span class="badge bg-success"><i class="fas fa-check me-1"></i>Paid</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <hr>
                                    <div class="d-flex justify-content-between align-items-center">
                                        <small class="text-muted">
                                            <i class="fas fa-map-marker-alt me-1"></i><?php echo $order['pickup_address'] ?: '-'; ?>
                                        </small>
                                        <a href="order-details.php?id=<?php echo $order['id']; ?>" class="btn btn-sm btn-outline-primary">
                                            View Details
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="col-12">
                        <div class="card">
                            <div class="card-body text-center py-5">
                                <i class="fas fa-inbox fa-4x text-muted mb-4"></i>
                                <h4>No Orders Found</h4>
                                <p class="text-muted mb-4">You haven't placed any orders yet.</p>
                                <a href="book.php" class="btn btn-primary">
                                    <i class="fas fa-plus me-2"></i>Book Your First Service
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function filterByStatus(status) {
            window.location.href = 'orders.php' + (status ? '?status=' + status : '');
        }
    </script>
</body>
</html>
