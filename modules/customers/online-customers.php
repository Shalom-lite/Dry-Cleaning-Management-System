<?php
require_once '../../config/database.php';
requireLogin();

$pageTitle = 'Online Customers';

$search = sanitize($_GET['search'] ?? '');
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$perPage = 15;
$offset = ($page - 1) * $perPage;

$whereClause = '';
$params = [];
if (!empty($search)) {
    $whereClause = "WHERE u.name LIKE ? OR u.email LIKE ?";
    $searchTerm = "%$search%";
    $params = [$searchTerm, $searchTerm];
}

$totalResult = $conn->prepare("SELECT COUNT(*) as count FROM users u WHERE u.role = 'customer' $whereClause");
if (!empty($params)) {
    $totalResult->bind_param("ss", ...$params);
}
$totalResult->execute();
$totalCustomers = $totalResult->get_result()->fetch_assoc()['count'];
$totalPages = ceil($totalCustomers / $perPage);
$totalResult->close();

$query = "SELECT u.*, oc.phone, oc.address, oc.city,
    (SELECT COUNT(*) FROM orders WHERE customer_user_id = u.id) as order_count,
    (SELECT COALESCE(SUM(amount), 0) FROM payments p JOIN orders o ON p.order_id = o.id WHERE o.customer_user_id = u.id AND p.status = 'success') as total_spent
    FROM users u 
    LEFT JOIN online_customers oc ON u.id = oc.user_id 
    WHERE u.role = 'customer' $whereClause 
    ORDER BY u.created_at DESC 
    LIMIT $perPage OFFSET $offset";

$customers = $conn->prepare($query);
if (!empty($params)) {
    $customers->bind_param("ss", ...$params);
}
$customers->execute();
$result = $customers->get_result();
$customers->close();

if (isset($_SESSION['success'])) {
    $success = $_SESSION['success'];
    unset($_SESSION['success']);
}
if (isset($_SESSION['error'])) {
    $error = $_SESSION['error'];
    unset($_SESSION['error']);
}

include '../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="mb-0"><i class="fas fa-users me-2"></i>Online Customers</h4>
    <div class="search-box">
        <i class="fas fa-search"></i>
        <input type="text" class="form-control" id="searchInput" placeholder="Search..." value="<?php echo htmlspecialchars($search); ?>">
    </div>
</div>

<div class="row mb-4">
    <div class="col-md-4">
        <div class="stat-card primary">
            <div class="icon"><i class="fas fa-users"></i></div>
            <h3><?php echo $totalCustomers; ?></h3>
            <p>Total Customers</p>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card success">
            <div class="icon"><i class="fas fa-shopping-bag"></i></div>
            <h3><?php echo $conn->query("SELECT COUNT(*) as c FROM orders WHERE is_online_order = 1")->fetch_assoc()['c']; ?></h3>
            <p>Total Orders</p>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card warning">
            <div class="icon"><i class="fas fa-naira-sign"></i></div>
            <h3><?php echo formatCurrency($conn->query("SELECT COALESCE(SUM(p.amount), 0) as t FROM payments p JOIN orders o ON p.order_id = o.id WHERE o.is_online_order = 1 AND p.status = 'success'")->fetch_assoc()['t']); ?></h3>
            <p>Total Revenue</p>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <?php if (!empty($success)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php echo $success; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Customer</th>
                        <th>Contact</th>
                        <th>Address</th>
                        <th>Orders</th>
                        <th>Total Spent</th>
                        <th>Joined</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result->num_rows > 0): ?>
                        <?php while ($customer = $result->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="user-avatar" style="width: 35px; height: 35px; font-size: 14px;">
                                            <?php echo strtoupper(substr($customer['name'], 0, 1)); ?>
                                        </div>
                                        <div>
                                            <strong><?php echo htmlspecialchars($customer['name']); ?></strong>
                                            <small class="d-block text-muted"><?php echo htmlspecialchars($customer['email']); ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td><?php echo htmlspecialchars($customer['phone'] ?? '-'); ?></td>
                                <td><?php echo htmlspecialchars($customer['city'] ?? '-'); ?></td>
                                <td><span class="badge bg-primary"><?php echo $customer['order_count']; ?></span></td>
                                <td><?php echo formatCurrency($customer['total_spent']); ?></td>
                                <td><?php echo date('M d, Y', strtotime($customer['created_at'])); ?></td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <a href="view-online.php?id=<?php echo $customer['id']; ?>" class="btn btn-outline-primary" data-bs-toggle="tooltip" title="View">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center py-4">
                                <i class="fas fa-users fa-3x text-muted mb-3"></i>
                                <p class="text-muted mb-0">No online customers found</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <?php if ($totalPages > 1): ?>
            <nav>
                <ul class="pagination justify-content-center">
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                            <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>"><?php echo $i; ?></a>
                        </li>
                    <?php endfor; ?>
                </ul>
            </nav>
        <?php endif; ?>
    </div>
</div>

<script>
document.getElementById('searchInput').addEventListener('input', function() {
    const search = this.value;
    window.location.href = 'online-customers.php?search=' + encodeURIComponent(search);
});
</script>

<?php include '../../includes/footer.php'; ?>
