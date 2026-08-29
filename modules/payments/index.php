<?php
require_once '../../config/database.php';
requireLogin();

$pageTitle = 'Payments';

if (isset($_SESSION['success'])) {
    $success = $_SESSION['success'];
    unset($_SESSION['success']);
}
if (isset($_SESSION['error'])) {
    $error = $_SESSION['error'];
    unset($_SESSION['error']);
}

$search = sanitize($_GET['search'] ?? '');
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$perPage = 15;
$offset = ($page - 1) * $perPage;

$whereClause = '';
$params = [];
if (!empty($search)) {
    $whereClause = "WHERE (c.name LIKE ? OR u.name LIKE ? OR p.transaction_reference LIKE ?)";
    $searchTerm = "%$search%";
    $params = [$searchTerm, $searchTerm, $searchTerm];
}

$countQuery = "SELECT COUNT(*) as count FROM payments p 
    LEFT JOIN orders o ON p.order_id = o.id 
    LEFT JOIN customers c ON o.customer_id = c.id 
    LEFT JOIN users u ON o.customer_user_id = u.id 
    $whereClause";
$countStmt = $conn->prepare($countQuery);
if (!empty($params)) {
    $countStmt->bind_param("sss", ...$params);
}
$countStmt->execute();
$totalPayments = $countStmt->get_result()->fetch_assoc()['count'];
$totalPages = ceil($totalPayments / $perPage);
$countStmt->close();

$query = "SELECT p.*, c.name as customer_name, u.name as online_customer_name, o.id as order_id 
          FROM payments p 
          LEFT JOIN orders o ON p.order_id = o.id 
          LEFT JOIN customers c ON o.customer_id = c.id 
          LEFT JOIN users u ON o.customer_user_id = u.id 
          $whereClause 
          ORDER BY p.created_at DESC 
          LIMIT $perPage OFFSET $offset";

$payments = $conn->prepare($query);
if (!empty($params)) {
    $payments->bind_param("sss", ...$params);
}
$payments->execute();
$result = $payments->get_result();
$payments->close();

$totalAmount = $conn->query("SELECT COALESCE(SUM(amount), 0) as total FROM payments WHERE status = 'success'")->fetch_assoc()['total'];

$unpaidOrders = $conn->query("SELECT o.*, u.name as customer_name, c.name as walkin_customer,
    (SELECT SUM(oi.quantity * oi.price) FROM order_items oi WHERE oi.order_id = o.id) as total
    FROM orders o 
    LEFT JOIN users u ON o.customer_user_id = u.id 
    LEFT JOIN customers c ON o.customer_id = c.id 
    WHERE o.payment_status != 'paid' AND o.is_online_order = 1
    ORDER BY o.created_at DESC LIMIT 10");

include '../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <div class="stat-card success d-inline-block" style="padding: 15px 25px;">
            <h3 class="mb-0"><?php echo formatCurrency($totalAmount); ?></h3>
            <p class="mb-0 small">Total Received</p>
        </div>
        <?php if (isAdmin()): ?>
        <button class="btn btn-primary ms-3" data-bs-toggle="modal" data-bs-target="#recordPaymentModal">
            <i class="fas fa-plus me-2"></i>Record Payment
        </button>
        <?php endif; ?>
    </div>
    <div class="search-box">
        <i class="fas fa-search"></i>
        <input type="text" class="form-control" id="searchInput" placeholder="Search payments..." value="<?php echo htmlspecialchars($search); ?>">
    </div>
</div>

<div class="row">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-receipt me-2"></i>Payment History</h5>
            </div>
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
                                <th>ID</th>
                                <th>Date</th>
                                <th>Customer</th>
                                <th>Order</th>
                                <th>Amount</th>
                                <th>Method</th>
                                <th>Status</th>
                                <th>Reference</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($result->num_rows > 0): ?>
                                <?php while ($payment = $result->fetch_assoc()): ?>
                                    <?php $customerName = $payment['online_customer_name'] ?? $payment['customer_name'] ?? 'Walk-in'; ?>
                                    <tr>
                                        <td>#<?php echo $payment['id']; ?></td>
                                        <td><?php echo date('M d, Y', strtotime($payment['created_at'])); ?></td>
                                        <td><?php echo htmlspecialchars($customerName); ?></td>
                                        <td><a href="../orders/view.php?id=<?php echo $payment['order_id']; ?>">#<?php echo $payment['order_id']; ?></a></td>
                                        <td class="text-success fw-bold"><?php echo formatCurrency($payment['amount']); ?></td>
                                        <td><span class="badge bg-secondary"><?php echo ucfirst($payment['payment_type']); ?></span></td>
                                        <td><?php echo getPaymentBadge($payment['status']); ?></td>
                                        <td><small><?php echo $payment['transaction_reference'] ?: '-'; ?></small></td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8" class="text-center py-4">
                                        <i class="fas fa-receipt fa-3x text-muted mb-3"></i>
                                        <p class="text-muted mb-0">No payments found</p>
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
    </div>
    
    <?php if (isAdmin() && $unpaidOrders->num_rows > 0): ?>
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-exclamation-circle me-2"></i>Pending Payments</h5>
            </div>
            <div class="card-body p-0">
                <?php while ($order = $unpaidOrders->fetch_assoc()): ?>
                    <?php $custName = $order['online_customer_name'] ?? $order['walkin_customer'] ?? 'Unknown'; ?>
                    <div class="p-3 border-bottom">
                        <div class="d-flex justify-content-between">
                            <div>
                                <strong>#<?php echo $order['id']; ?></strong>
                                <small class="d-block text-muted"><?php echo htmlspecialchars($custName); ?></small>
                            </div>
                            <div class="text-end">
                                <strong><?php echo formatCurrency($order['total'] ?? 0); ?></strong>
                                <button class="btn btn-sm btn-outline-success d-block mt-1" onclick="recordOfflinePayment(<?php echo $order['id']; ?>, <?php echo $order['total'] ?? 0; ?>)">
                                    Record
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php if (isAdmin()): ?>
<div class="modal fade" id="recordPaymentModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="record.php">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-money-bill me-2"></i>Record Payment</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Order ID</label>
                        <input type="number" class="form-control" name="order_id" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Amount</label>
                        <input type="number" class="form-control" name="amount" step="0.01" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Payment Method</label>
                        <select class="form-select" name="payment_method" required>
                            <option value="cash">Cash</option>
                            <option value="transfer">Bank Transfer</option>
                            <option value="pos">POS</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Reference (Optional)</label>
                        <input type="text" class="form-control" name="reference" placeholder="Transaction reference">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Record Payment</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
document.getElementById('searchInput').addEventListener('input', function() {
    const search = this.value;
    window.location.href = 'index.php?search=' + encodeURIComponent(search);
});

function recordOfflinePayment(orderId, amount) {
    document.querySelector('input[name="order_id"]').value = orderId;
    document.querySelector('input[name="amount"]').value = amount;
    new bootstrap.Modal(document.getElementById('recordPaymentModal')).show();
}
</script>

<?php include '../../includes/footer.php'; ?>
