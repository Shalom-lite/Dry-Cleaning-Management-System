<?php
require_once '../../config/database.php';
requireLogin();

$id = (int)$_GET['id'];

$stmt = $conn->prepare("SELECT * FROM customers WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$customer = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$customer) {
    header("Location: index.php");
    exit();
}

$stmt = $conn->prepare("SELECT * FROM orders WHERE customer_id = ? ORDER BY created_at DESC");
$stmt->bind_param("i", $id);
$stmt->execute();
$orders = $stmt->get_result();
$stmt->close();

$totalSpent = $conn->prepare("SELECT COALESCE(SUM(total_price), 0) as total FROM orders WHERE customer_id = ? AND status = 'delivered'");
$totalSpent->bind_param("i", $id);
$totalSpent->execute();
$totalAmount = $totalSpent->get_result()->fetch_assoc()['total'];
$totalSpent->close();

$pageTitle = 'Customer Details';
include '../../includes/header.php';
?>

<div class="row">
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-user me-2"></i>Customer Information</h5>
            </div>
            <div class="card-body">
                <div class="text-center mb-4">
                    <div class="user-avatar mx-auto" style="width: 80px; height: 80px; font-size: 32px;">
                        <?php echo strtoupper(substr($customer['name'], 0, 1)); ?>
                    </div>
                    <h4 class="mt-3 mb-1"><?php echo $customer['name']; ?></h4>
                </div>
                
                <div class="mb-3">
                    <label class="text-muted small">Phone</label>
                    <p class="mb-0"><?php echo $customer['phone']; ?></p>
                </div>
                
                <div class="mb-3">
                    <label class="text-muted small">Address</label>
                    <p class="mb-0"><?php echo $customer['address'] ?: '-'; ?></p>
                </div>
                
                <div class="mb-3">
                    <label class="text-muted small">Customer Since</label>
                    <p class="mb-0"><?php echo date('M d, Y', strtotime($customer['created_at'])); ?></p>
                </div>
                
                <div class="mb-3">
                    <label class="text-muted small">Total Spent</label>
                    <p class="mb-0 fw-bold text-success"><?php echo formatCurrency($totalAmount); ?></p>
                </div>
                
                <hr>
                
                <div class="d-flex gap-2">
                    <a href="edit.php?id=<?php echo $id; ?>" class="btn btn-primary flex-grow-1">
                        <i class="fas fa-edit me-2"></i>Edit
                    </a>
                    <a href="delete.php?id=<?php echo $id; ?>" class="btn btn-danger" onclick="return confirm('Are you sure you want to delete this customer?')">
                        <i class="fas fa-trash"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-shopping-bag me-2"></i>Order History</h5>
            </div>
            <div class="card-body">
                <?php if ($orders->num_rows > 0): ?>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Order ID</th>
                                    <th>Date</th>
                                    <th>Items</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($order = $orders->fetch_assoc()): ?>
                                    <?php 
                                    $itemCount = $conn->prepare("SELECT COUNT(*) as count FROM order_items WHERE order_id = ?");
                                    $itemCount->bind_param("i", $order['id']);
                                    $itemCount->execute();
                                    $count = $itemCount->get_result()->fetch_assoc()['count'];
                                    $itemCount->close();
                                    ?>
                                    <tr>
                                        <td>#<?php echo $order['id']; ?></td>
                                        <td><?php echo date('M d, Y', strtotime($order['created_at'])); ?></td>
                                        <td><?php echo $count; ?> items</td>
                                        <td><?php echo formatCurrency($order['total_price']); ?></td>
                                        <td><?php echo getStatusBadge($order['status']); ?></td>
                                        <td>
                                            <a href="../orders/view.php?id=<?php echo $order['id']; ?>" class="btn btn-sm btn-outline-primary">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="text-center text-muted mb-0">No orders found for this customer</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>
