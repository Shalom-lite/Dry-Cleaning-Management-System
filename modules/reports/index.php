<?php
require_once '../../config/database.php';
requireLogin();

$pageTitle = 'Reports';

$reportType = sanitize($_GET['type'] ?? 'daily');
$startDate = sanitize($_GET['start_date'] ?? date('Y-m-01'));
$endDate = sanitize($_GET['end_date'] ?? date('Y-m-d'));

$whereClause = "WHERE DATE(o.created_at) BETWEEN '$startDate' AND '$endDate'";

$stats = $conn->query("
    SELECT 
        COUNT(*) as total_orders,
        COALESCE(SUM(o.total_price), 0) as total_revenue,
        (SELECT COUNT(*) FROM orders WHERE status = 'delivered' AND DATE(created_at) BETWEEN '$startDate' AND '$endDate') as completed_orders,
        (SELECT COUNT(*) FROM orders WHERE status != 'delivered' AND DATE(created_at) BETWEEN '$startDate' AND '$endDate') as pending_orders
    FROM orders o 
    $whereClause
")->fetch_assoc();

$dailyStats = $conn->query("
    SELECT DATE(o.created_at) as date, COUNT(*) as orders, COALESCE(SUM(o.total_price), 0) as revenue
    FROM orders o 
    $whereClause
    GROUP BY DATE(o.created_at)
    ORDER BY date DESC
    LIMIT 30
");

$topCustomers = $conn->query("
    SELECT c.id, c.name, COUNT(o.id) as order_count, COALESCE(SUM(o.total_price), 0) as total_spent
    FROM customers c
    LEFT JOIN orders o ON c.id = o.customer_id AND DATE(o.created_at) BETWEEN '$startDate' AND '$endDate'
    GROUP BY c.id
    ORDER BY total_spent DESC
    LIMIT 10
");

$topServices = $conn->query("
    SELECT s.service_name, COUNT(oi.id) as times_ordered, COALESCE(SUM(oi.price * oi.quantity), 0) as revenue
    FROM services s
    LEFT JOIN order_items oi ON s.id = oi.service_id
    LEFT JOIN orders o ON oi.order_id = o.id AND DATE(o.created_at) BETWEEN '$startDate' AND '$endDate'
    GROUP BY s.id
    ORDER BY revenue DESC
    LIMIT 10
");

$statusBreakdown = $conn->query("
    SELECT status, COUNT(*) as count 
    FROM orders o 
    $whereClause
    GROUP BY status
");

include '../../includes/header.php';
?>

<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-3">
                <label class="form-label">Report Type</label>
                <select class="form-select" name="type" onchange="this.form.submit()">
                    <option value="daily" <?php echo $reportType === 'daily' ? 'selected' : ''; ?>>Daily</option>
                    <option value="weekly" <?php echo $reportType === 'weekly' ? 'selected' : ''; ?>>Weekly</option>
                    <option value="monthly" <?php echo $reportType === 'monthly' ? 'selected' : ''; ?>>Monthly</option>
                    <option value="custom" <?php echo $reportType === 'custom' ? 'selected' : ''; ?>>Custom Range</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Start Date</label>
                <input type="date" class="form-control" name="start_date" value="<?php echo $startDate; ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label">End Date</label>
                <input type="date" class="form-control" name="end_date" value="<?php echo $endDate; ?>">
            </div>
            <div class="col-md-3 d-flex align-items-end">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="fas fa-filter me-2"></i>Apply Filter
                </button>
            </div>
        </form>
    </div>
</div>

<div class="stats-grid">
    <div class="stat-card primary">
        <div class="icon"><i class="fas fa-shopping-cart"></i></div>
        <h3><?php echo $stats['total_orders']; ?></h3>
        <p>Total Orders</p>
    </div>
    
    <div class="stat-card success">
        <div class="icon"><i class="fas fa-dollar-sign"></i></div>
        <h3><?php echo formatCurrency($stats['total_revenue']); ?></h3>
        <p>Total Revenue</p>
    </div>
    
    <div class="stat-card warning">
        <div class="icon"><i class="fas fa-clock"></i></div>
        <h3><?php echo $stats['pending_orders']; ?></h3>
        <p>Pending Orders</p>
    </div>
    
    <div class="stat-card danger">
        <div class="icon"><i class="fas fa-check-circle"></i></div>
        <h3><?php echo $stats['completed_orders']; ?></h3>
        <p>Completed Orders</p>
    </div>
</div>

<div class="row">
    <div class="col-lg-8">
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-chart-line me-2"></i>Daily Revenue</h5>
            </div>
            <div class="card-body">
                <?php if ($dailyStats->num_rows > 0): ?>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th class="text-center">Orders</th>
                                    <th class="text-end">Revenue</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($day = $dailyStats->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo date('M d, Y', strtotime($day['date'])); ?></td>
                                        <td class="text-center"><?php echo $day['orders']; ?></td>
                                        <td class="text-end fw-bold"><?php echo formatCurrency($day['revenue']); ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="text-center text-muted mb-0">No data for this period</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="col-lg-4">
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-users me-2"></i>Top Customers</h5>
            </div>
            <div class="card-body">
                <?php if ($topCustomers->num_rows > 0): ?>
                    <?php while ($customer = $topCustomers->fetch_assoc()): ?>
                        <?php if ($customer['order_count'] > 0): ?>
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div>
                                    <strong><?php echo $customer['name']; ?></strong>
                                    <small class="text-muted d-block"><?php echo $customer['order_count']; ?> orders</small>
                                </div>
                                <span class="text-success"><?php echo formatCurrency($customer['total_spent']); ?></span>
                            </div>
                        <?php endif; ?>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p class="text-center text-muted mb-0">No data</p>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-concierge-bell me-2"></i>Popular Services</h5>
            </div>
            <div class="card-body">
                <?php if ($topServices->num_rows > 0): ?>
                    <?php while ($service = $topServices->fetch_assoc()): ?>
                        <?php if ($service['times_ordered'] > 0): ?>
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div>
                                    <strong><?php echo $service['service_name']; ?></strong>
                                    <small class="text-muted d-block"><?php echo $service['times_ordered']; ?> times</small>
                                </div>
                                <span class="text-success"><?php echo formatCurrency($service['revenue']); ?></span>
                            </div>
                        <?php endif; ?>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p class="text-center text-muted mb-0">No data</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-tasks me-2"></i>Order Status Breakdown</h5>
            </div>
            <div class="card-body">
                <?php if ($statusBreakdown->num_rows > 0): ?>
                    <?php while ($status = $statusBreakdown->fetch_assoc()): ?>
                        <?php 
                        $percentage = $stats['total_orders'] > 0 ? ($status['count'] / $stats['total_orders']) * 100 : 0;
                        ?>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between mb-1">
                                <span><?php echo getStatusBadge($status['status']); ?></span>
                                <span><?php echo $status['count']; ?> (<?php echo round($percentage, 1); ?>%)</span>
                            </div>
                            <div class="progress" style="height: 8px;">
                                <div class="progress-bar" style="width: <?php echo $percentage; ?>%"></div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p class="text-center text-muted mb-0">No data</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="col-md-6">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="fas fa-file-export me-2"></i>Export Data</h5>
            </div>
            <div class="card-body">
                <p class="text-muted">Export your report data to CSV format for further analysis.</p>
                <a href="export.php?type=<?php echo $reportType; ?>&start=<?php echo $startDate; ?>&end=<?php echo $endDate; ?>" class="btn btn-success">
                    <i class="fas fa-download me-2"></i>Download CSV Report
                </a>
            </div>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>
