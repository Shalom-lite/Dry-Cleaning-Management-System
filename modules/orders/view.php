<?php
require_once '../../config/database.php';
requireLogin();

$id = (int)$_GET['id'];

$stmt = $conn->prepare("
    SELECT o.*, COALESCE(c.name, u.name) as customer_name, COALESCE(oc.phone, c.phone) as customer_phone, COALESCE(oc.address, c.address) as customer_address,
           COALESCE(st.name, u.name) as staff_name
    FROM orders o 
    LEFT JOIN customers c ON o.customer_id = c.id 
    LEFT JOIN users u ON o.customer_user_id = u.id 
    LEFT JOIN online_customers oc ON u.id = oc.user_id 
    LEFT JOIN users st ON o.user_id = st.id 
    WHERE o.id = ?
");
$stmt->bind_param("i", $id);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$order) {
    header("Location: index.php");
    exit();
}

$stmt = $conn->prepare("
    SELECT oi.*, s.service_name 
    FROM order_items oi 
    LEFT JOIN services s ON oi.service_id = s.id 
    WHERE oi.order_id = ?
");
$stmt->bind_param("i", $id);
$stmt->execute();
$items = $stmt->get_result();
$stmt->close();

$stmt = $conn->prepare("SELECT SUM(amount) as total_paid FROM payments WHERE order_id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$paymentResult = $stmt->get_result()->fetch_assoc();
$totalPaid = $paymentResult['total_paid'] ?? 0;
$balance = $order['total_price'] - $totalPaid;
$stmt->close();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $newStatus = sanitize($_POST['status']);
    $stmt = $conn->prepare("UPDATE orders SET status = ? WHERE id = ?");
    $stmt->bind_param("si", $newStatus, $id);
    
    if ($stmt->execute()) {
        $_SESSION['success'] = 'Order status updated successfully';
        header("Location: view.php?id=" . $id);
        exit();
    }
    $stmt->close();
}

$pageTitle = 'Order #' . $id;
include '../../includes/header.php';

$statuses = ['received', 'washing', 'drying', 'ironing', 'ready', 'delivered'];
$statusOrder = array_search($order['status'], $statuses);
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-1">Order #<?php echo $order['id']; ?></h4>
        <span class="text-muted">Created <?php echo date('M d, Y h:i A', strtotime($order['created_at'])); ?></span>
    </div>
    <div class="btn-group">
        <a href="invoice.php?id=<?php echo $id; ?>" class="btn btn-success">
            <i class="fas fa-print me-2"></i>Print Invoice
        </a>
        <a href="index.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left me-2"></i>Back
        </a>
    </div>
</div>

<div class="row">
    <div class="col-lg-8">
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-tshirt me-2"></i>Order Items</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Service</th>
                                <th class="text-center">Qty</th>
                                <th class="text-end">Price</th>
                                <th class="text-end">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($item = $items->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo $item['service_name']; ?></td>
                                    <td class="text-center"><?php echo $item['quantity']; ?></td>
                                    <td class="text-end"><?php echo formatCurrency($item['price']); ?></td>
                                    <td class="text-end"><?php echo formatCurrency($item['price'] * $item['quantity']); ?></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                        <tfoot>
                            <tr>
                                <th colspan="3" class="text-end">Total:</th>
                                <th class="text-end"><?php echo formatCurrency($order['total_price']); ?></th>
                            </tr>
                            <tr>
                                <th colspan="3" class="text-end">Paid:</th>
                                <th class="text-end text-success"><?php echo formatCurrency($totalPaid); ?></th>
                            </tr>
                            <tr>
                                <th colspan="3" class="text-end">Balance:</th>
                                <th class="text-end <?php echo $balance > 0 ? 'text-danger' : 'text-success'; ?>">
                                    <?php echo formatCurrency($balance); ?>
                                </th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
        
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-money-bill me-2"></i>Payment History</h5>
            </div>
            <div class="card-body">
                <?php
                $payments = $conn->query("SELECT * FROM payments WHERE order_id = $id ORDER BY created_at DESC");
                if ($payments->num_rows > 0): ?>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Amount</th>
                                    <th>Method</th>
                                    <th>Reference</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($payment = $payments->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo date('M d, Y h:i A', strtotime($payment['created_at'])); ?></td>
                                        <td class="text-success fw-bold"><?php echo formatCurrency($payment['amount']); ?></td>
                                        <td><span class="badge bg-info"><?php echo ucfirst($payment['payment_method']); ?></span></td>
                                        <td><?php echo $payment['transaction_reference'] ?: '-'; ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="text-center text-muted mb-0">No payments recorded</p>
                <?php endif; ?>
                
                <?php if ($balance > 0): ?>
                    <div class="mt-3">
                        <a href="../payments/create.php?order_id=<?php echo $id; ?>" class="btn btn-primary">
                            <i class="fas fa-plus me-2"></i>Record Payment
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="col-lg-4">
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-user me-2"></i>Customer</h5>
            </div>
            <div class="card-body">
                <h5><?php echo $order['customer_name']; ?></h5>
                <p class="mb-1"><i class="fas fa-phone me-2 text-muted"></i><?php echo $order['customer_phone']; ?></p>
                <p class="mb-0"><i class="fas fa-map-marker-alt me-2 text-muted"></i><?php echo $order['customer_address'] ?: '-'; ?></p>
            </div>
        </div>
        
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-sync-alt me-2"></i>Order Status</h5>
            </div>
            <div class="card-body">
                <div class="status-steps mb-4">
                    <?php foreach ($statuses as $index => $status): 
                        $isCompleted = $index < $statusOrder;
                        $isActive = $index === $statusOrder;
                    ?>
                        <div class="status-step <?php echo $isCompleted ? 'completed' : ''; ?> <?php echo $isActive ? 'active' : ''; ?>">
                            <div class="step-icon">
                                <?php if ($isCompleted): ?>
                                    <i class="fas fa-check"></i>
                                <?php else: ?>
                                    <i class="fas fa-circle"></i>
                                <?php endif; ?>
                            </div>
                            <div class="step-label"><?php echo ucfirst($status); ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <form method="POST" action="">
                    <input type="hidden" name="update_status" value="1">
                    <div class="mb-3">
                        <select name="status" class="form-select">
                            <?php foreach ($statuses as $status): ?>
                                <option value="<?php echo $status; ?>" <?php echo $order['status'] === $status ? 'selected' : ''; ?>>
                                    <?php echo ucfirst($status); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-save me-2"></i>Update Status
                    </button>
                </form>
            </div>
        </div>
        
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-info-circle me-2"></i>Order Info</h5>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <label class="text-muted small">Due Date</label>
                    <p class="mb-0"><?php echo $order['due_date'] ? date('M d, Y', strtotime($order['due_date'])) : '-'; ?></p>
                </div>
                <div class="mb-3">
                    <label class="text-muted small">Created By</label>
                    <p class="mb-0"><?php echo $order['staff_name']; ?></p>
                </div>
                <?php if ($order['notes']): ?>
                <div class="mb-0">
                    <label class="text-muted small">Notes</label>
                    <p class="mb-0"><?php echo $order['notes']; ?></p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>
