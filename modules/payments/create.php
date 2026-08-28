<?php
require_once '../../config/database.php';
requireLogin();

$orderId = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;
$customers = $conn->query("SELECT id, name FROM customers ORDER BY name");

if ($orderId > 0) {
    $order = $conn->query("SELECT * FROM orders WHERE id = $orderId")->fetch_assoc();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $orderId = (int)$_POST['order_id'];
    $amount = floatval($_POST['amount']);
    $method = sanitize($_POST['payment_method']);
    $reference = sanitize($_POST['transaction_reference'] ?? '');
    
    $errors = [];
    
    if (empty($orderId)) $errors[] = 'Please select an order';
    if ($amount <= 0) $errors[] = 'Amount must be greater than 0';
    if (empty($method)) $errors[] = 'Please select payment method';
    
    if (empty($errors)) {
        $status = 'success';
        $stmt = $conn->prepare("INSERT INTO payments (order_id, amount, payment_method, transaction_reference, status) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("idsss", $orderId, $amount, $method, $reference, $status);
        
        if ($stmt->execute()) {
            $updateOrder = $conn->prepare("UPDATE orders SET payment_status = 'paid' WHERE id = ?");
            $updateOrder->bind_param("i", $orderId);
            $updateOrder->execute();
            $updateOrder->close();
            
            $_SESSION['success'] = 'Payment recorded successfully';
            header("Location: ../orders/view.php?id=" . $orderId);
            exit();
        } else {
            $errors[] = 'Failed to record payment';
        }
        $stmt->close();
    }
}

$pageTitle = 'Record Payment';
include '../../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-8 col-lg-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-money-bill-wave me-2"></i>Record Payment</h5>
            </div>
            <div class="card-body">
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            <?php foreach ($errors as $error): ?>
                                <li><?php echo $error; ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="">
                    <div class="mb-3">
                        <label for="order_id" class="form-label">Order <span class="text-danger">*</span></label>
                        <select class="form-select" id="order_id" name="order_id" required>
                            <option value="">Select Order</option>
                            <?php 
                            $orders = $conn->query("
                                SELECT o.*, c.name as customer_name 
                                FROM orders o 
                                LEFT JOIN customers c ON o.customer_id = c.id 
                                WHERE o.status != 'delivered' 
                                ORDER BY o.created_at DESC
                            ");
                            while ($ord = $orders->fetch_assoc()):
                                $paid = $conn->query("SELECT SUM(amount) as p FROM payments WHERE order_id = {$ord['id']}")->fetch_assoc()['p'] ?? 0;
                                $bal = $ord['total_price'] - $paid;
                            ?>
                                <option value="<?php echo $ord['id']; ?>" <?php echo $orderId == $ord['id'] ? 'selected' : ''; ?>>
                                    #<?php echo $ord['id']; ?> - <?php echo $ord['customer_name']; ?> (Balance: <?php echo formatCurrency($bal); ?>)
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="amount" class="form-label">Amount <span class="text-danger">*</span></label>
                                <input type="number" class="form-control" id="amount" name="amount" step="0.01" min="0.01" value="<?php echo $order['total_price'] ?? ''; ?>" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="method" class="form-label">Payment Method <span class="text-danger">*</span></label>
                                <select class="form-select" id="method" name="payment_method" required>
                                    <option value="">Select Method</option>
                                    <option value="cash">Cash</option>
                                    <option value="transfer">Bank Transfer</option>
                                    <option value="pos">POS</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="reference_number" class="form-label">Reference Number</label>
                        <input type="text" class="form-control" id="transaction_reference" name="transaction_reference" placeholder="Optional">
                    </div>
                    
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-check me-2"></i>Record Payment
                        </button>
                        <a href="index.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-left me-2"></i>Cancel
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>
