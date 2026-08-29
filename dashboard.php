<?php
require_once 'config/database.php';
requireLogin();

$pageTitle = 'Dashboard';

$totalOrders = $conn->query("SELECT COUNT(*) as count FROM orders")->fetch_assoc()['count'];
$pendingOrders = $conn->query("SELECT COUNT(*) as count FROM orders WHERE status != 'delivered'")->fetch_assoc()['count'];
$completedOrders = $conn->query("SELECT COUNT(*) as count FROM orders WHERE status = 'delivered'")->fetch_assoc()['count'];
$totalRevenue = $conn->query("SELECT COALESCE(SUM(total_price), 0) as total FROM orders WHERE status = 'delivered'")->fetch_assoc()['total'];

$recentOrders = $conn->query("
    SELECT o.*, c.name as customer_name 
    FROM orders o 
    LEFT JOIN customers c ON o.customer_id = c.id 
    ORDER BY o.created_at DESC 
    LIMIT 10
");

$readyOrders = $conn->query("SELECT COUNT(*) as count FROM orders WHERE status = 'ready'")->fetch_assoc()['count'];
$todayOrders = $conn->query("SELECT COUNT(*) as count FROM orders WHERE DATE(created_at) = CURDATE()")->fetch_assoc()['count'];

include 'includes/header.php';
?>

<div class="stats-grid">
    <div class="stat-card primary">
        <div class="icon"><i class="fas fa-shopping-cart"></i></div>
        <h3><?php echo $totalOrders; ?></h3>
        <p>Total Orders</p>
    </div>

    <div class="stat-card warning">
        <div class="icon"><i class="fas fa-clock"></i></div>
        <h3><?php echo $pendingOrders; ?></h3>
        <p>Pending Orders</p>
    </div>

    <div class="stat-card success">
        <div class="icon"><i class="fas fa-check-circle"></i></div>
        <h3><?php echo $completedOrders; ?></h3>
        <p>Completed Orders</p>
    </div>

    <div class="stat-card danger">
        <div class="icon"><i class="fas fa-dollar-sign"></i></div>
        <h3><?php echo formatCurrency($totalRevenue); ?></h3>
        <p>Total Revenue</p>
    </div>
</div>

<div class="row">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="fas fa-list me-2"></i>Recent Orders</h5>
                <a href="modules/orders/index.php" class="btn btn-sm btn-primary">View All</a>
            </div>
            <div class="card-body">
                <?php if ($recentOrders->num_rows > 0): ?>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Order ID</th>
                                    <th>Customer</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($order = $recentOrders->fetch_assoc()): ?>
                                    <tr>
                                        <td>#<?php echo $order['id']; ?></td>
                                        <td><?php echo $order['customer_name']; ?></td>
                                        <td><?php echo formatCurrency($order['total_price']); ?></td>
                                        <td><?php echo getStatusBadge($order['status']); ?></td>
                                        <td><?php echo date('M d, Y', strtotime($order['created_at'])); ?></td>
                                        <td>
                                            <a href="modules/orders/view.php?id=<?php echo $order['id']; ?>" class="btn btn-sm btn-outline-primary">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="text-center text-muted mb-0">No orders found</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-bolt me-2"></i>Quick Stats</h5>
            </div>
            <div class="card-body">
                <div class="d-flex justify-content-between mb-3">
                    <span><i class="fas fa-tshirt me-2 text-primary"></i>Ready for Pickup</span>
                    <strong class="text-success"><?php echo $readyOrders; ?></strong>
                </div>
                <div class="d-flex justify-content-between mb-3">
                    <span><i class="fas fa-calendar-day me-2 text-info"></i>Orders Today</span>
                    <strong><?php echo $todayOrders; ?></strong>
                </div>
                <div class="d-flex justify-content-between">
                    <span><i class="fas fa-users me-2 text-warning"></i>Total Customers</span>
                    <strong><?php echo $conn->query("SELECT COUNT(*) as count FROM customers")->fetch_assoc()['count']; ?></strong>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-plus-circle me-2"></i>Quick Actions</h5>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <a href="modules/orders/create.php" class="btn btn-primary">
                        <i class="fas fa-plus me-2"></i>New Order
                    </a>
                    <a href="modules/customers/index.php" class="btn btn-outline-secondary">
                        <i class="fas fa-user-plus me-2"></i>Add Customer
                    </a>
                    <a href="modules/reports/index.php" class="btn btn-outline-secondary">
                        <i class="fas fa-chart-line me-2"></i>View Reports
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>