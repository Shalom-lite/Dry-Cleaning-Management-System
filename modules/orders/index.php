<?php
require_once '../../config/database.php';
requireLogin();

$pageTitle = 'Orders';

$search = sanitize($_GET['search'] ?? '');
$status = sanitize($_GET['status'] ?? '');
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$perPage = 15;
$offset = ($page - 1) * $perPage;

$whereConditions = [];
$params = [];

if (!empty($search)) {
    $whereConditions[] = "(c.name LIKE ? OR u.name LIKE ? OR o.id = ?)";
    $searchTerm = "%$search%";
    $params[] = &$searchTerm;
    $params[] = &$searchTerm;
    $params[] = &$search;
}

if (!empty($status)) {
    $whereConditions[] = "o.status = ?";
    $params[] = &$status;
}

$whereClause = '';
if (!empty($whereConditions)) {
    $whereClause = 'WHERE ' . implode(' AND ', $whereConditions);
}

$countQuery = "SELECT COUNT(*) as count FROM orders o LEFT JOIN customers c ON o.customer_id = c.id LEFT JOIN users u ON o.customer_user_id = u.id $whereClause";
$countStmt = $conn->prepare($countQuery);
if (!empty($params)) {
    $types = str_repeat('s', count($params));
    $countStmt->bind_param($types, ...$params);
}
$countStmt->execute();
$totalOrders = $countStmt->get_result()->fetch_assoc()['count'];
$totalPages = ceil($totalOrders / $perPage);
$countStmt->close();

$query = "SELECT o.*, COALESCE(c.name, u.name) as customer_name, COALESCE(oc.phone, c.phone) as customer_phone,
          (SELECT COUNT(*) FROM order_items WHERE order_id = o.id) as item_count
          FROM orders o 
          LEFT JOIN customers c ON o.customer_id = c.id 
          LEFT JOIN users u ON o.customer_user_id = u.id 
          LEFT JOIN online_customers oc ON u.id = oc.user_id 
          $whereClause 
          ORDER BY o.created_at DESC 
          LIMIT $perPage OFFSET $offset";

$orders = $conn->prepare($query);
if (!empty($params)) {
    $types = str_repeat('s', count($params));
    $orders->bind_param($types, ...$params);
}
$orders->execute();
$result = $orders->get_result();
$orders->close();

$statuses = ['received', 'washing', 'drying', 'ironing', 'ready', 'delivered'];

include '../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
    <div>
        <a href="create.php" class="btn btn-primary">
            <i class="fas fa-plus me-2"></i>New Order
        </a>
    </div>
    
    <div class="d-flex gap-2 flex-wrap">
        <select class="form-select" id="statusFilter" style="width: auto;" onchange="filterByStatus(this.value)">
            <option value="">All Status</option>
            <?php foreach ($statuses as $s): ?>
                <option value="<?php echo $s; ?>" <?php echo $status === $s ? 'selected' : ''; ?>><?php echo ucfirst($s); ?></option>
            <?php endforeach; ?>
        </select>
        
        <div class="search-box">
            <i class="fas fa-search"></i>
            <input type="text" class="form-control" id="searchInput" placeholder="Search..." value="<?php echo htmlspecialchars($search); ?>">
        </div>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <div class="table-responsive">
            <table class="table" id="ordersTable">
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Customer</th>
                        <th>Items</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Due Date</th>
                        <th>Created</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result->num_rows > 0): ?>
                        <?php while ($order = $result->fetch_assoc()): ?>
                            <tr>
                                <td><strong>#<?php echo $order['id']; ?></strong></td>
                                <td>
                                    <div><?php echo $order['customer_name']; ?></div>
                                    <small class="text-muted"><?php echo $order['customer_phone']; ?></small>
                                </td>
                                <td><?php echo $order['item_count']; ?> items</td>
                                <td><strong><?php echo formatCurrency($order['total_price']); ?></strong></td>
                                <td><?php echo getStatusBadge($order['status']); ?></td>
                                <td><?php echo $order['due_date'] ? date('M d, Y', strtotime($order['due_date'])) : '-'; ?></td>
                                <td><?php echo date('M d, Y', strtotime($order['created_at'])); ?></td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <a href="view.php?id=<?php echo $order['id']; ?>" class="btn btn-outline-primary" data-bs-toggle="tooltip" title="View">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="invoice.php?id=<?php echo $order['id']; ?>" class="btn btn-outline-success" data-bs-toggle="tooltip" title="Invoice">
                                            <i class="fas fa-file-invoice"></i>
                                        </a>
                                        <a href="delete.php?id=<?php echo $order['id']; ?>" class="btn btn-outline-danger" onclick="return confirm('Are you sure?')" data-bs-toggle="tooltip" title="Delete">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="text-center py-4">
                                <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                                <p class="text-muted mb-0">No orders found</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <?php if ($totalPages > 1): ?>
            <nav>
                <ul class="pagination justify-content-center">
                    <?php 
                    $baseUrl = '?page=';
                    $queryParams = [];
                    if ($search) $queryParams['search'] = $search;
                    if ($status) $queryParams['status'] = $status;
                    if (!empty($queryParams)) $baseUrl .= '&' . http_build_query($queryParams) . '&';
                    ?>
                    
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                            <a class="page-link" href="<?php echo $baseUrl . $i; ?>"><?php echo $i; ?></a>
                        </li>
                    <?php endfor; ?>
                </ul>
            </nav>
        <?php endif; ?>
    </div>
</div>

<script>
function filterByStatus(status) {
    const search = document.getElementById('searchInput').value;
    let url = 'index.php?';
    if (status) url += 'status=' + encodeURIComponent(status) + '&';
    if (search) url += 'search=' + encodeURIComponent(search);
    window.location.href = url;
}

document.getElementById('searchInput').addEventListener('input', function() {
    const status = document.getElementById('statusFilter').value;
    const search = this.value;
    let url = 'index.php?';
    if (status) url += 'status=' + encodeURIComponent(status) + '&';
    if (search) url += 'search=' + encodeURIComponent(search);
    window.location.href = url;
});
</script>

<?php include '../../includes/footer.php'; ?>
