<?php
require_once '../config/database.php';
requireCustomer();

if (!isset($_GET['id'])) {
    header("Location: orders.php");
    exit();
}

$orderId = (int)$_GET['id'];
$customerId = $_SESSION['user_id'];

$order = $conn->prepare("SELECT o.*, o.payment_status as payment_status,
    (SELECT SUM(oi.quantity * oi.price) FROM order_items oi WHERE oi.order_id = o.id) as total
    FROM orders o 
    WHERE o.id = ? AND o.customer_user_id = ?");
$order->bind_param("ii", $orderId, $customerId);
$order->execute();
$result = $order->get_result();

if ($result->num_rows === 0) {
    header("Location: orders.php");
    exit();
}

$orderData = $result->fetch_assoc();
$result->free();

$items = $conn->query("SELECT oi.*, s.service_name 
    FROM order_items oi 
    JOIN services s ON oi.service_id = s.id 
    WHERE oi.order_id = $orderId");

$payment = $conn->query("SELECT * FROM payments WHERE order_id = $orderId ORDER BY created_at DESC")->fetch_assoc();

$statuses = ['received', 'washing', 'drying', 'ironing', 'ready', 'delivered'];
$currentIndex = array_search($orderData['status'], $statuses);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order #<?php echo $orderId; ?> - DryClean Pro</title>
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
            <nav aria-label="breadcrumb" class="mb-4">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="orders.php">My Orders</a></li>
                    <li class="breadcrumb-item active">Order #<?php echo $orderId; ?></li>
                </ol>
            </nav>

            <div class="row">
                <div class="col-lg-8">
                    <div class="card mb-4">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="mb-0"><i class="fas fa-list me-2"></i>Order Details</h5>
                            <?php echo getStatusBadge($orderData['status']); ?>
                        </div>
                        <div class="card-body">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Service</th>
                                        <th>Quantity</th>
                                        <th>Price</th>
                                        <th>Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($item = $items->fetch_assoc()): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($item['service_name']); ?></td>
                                            <td><?php echo $item['quantity']; ?></td>
                                            <td><?php echo formatCurrency($item['price']); ?></td>
                                            <td><?php echo formatCurrency($item['price'] * $item['quantity']); ?></td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <th colspan="3" class="text-end">Total:</th>
                                        <th><?php echo formatCurrency($orderData['total']); ?></th>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>

                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="fas fa-truck me-2"></i>Pickup Information</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <p class="mb-2"><strong>Date:</strong> <?php echo $orderData['pickup_date'] ? date('F d, Y', strtotime($orderData['pickup_date'])) : '-'; ?></p>
                                    <p class="mb-0"><strong>Time:</strong> <?php echo $orderData['pickup_time'] ? date('h:i A', strtotime($orderData['pickup_time'])) : '-'; ?></p>
                                </div>
                                <div class="col-md-6">
                                    <p class="mb-2"><strong>Address:</strong> <?php echo htmlspecialchars($orderData['pickup_address'] ?? '-'); ?></p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <?php if ($orderData['notes']): ?>
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="fas fa-sticky-note me-2"></i>Notes</h5>
                        </div>
                        <div class="card-body">
                            <p class="mb-0"><?php echo htmlspecialchars($orderData['notes']); ?></p>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>

                <div class="col-lg-4">
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="fas fa-exchange-alt me-2"></i>Order Status</h5>
                        </div>
                        <div class="card-body">
                            <div class="tracking-timeline">
                                <?php foreach ($statuses as $index => $status): ?>
                                    <?php 
                                        $isCompleted = $index < $currentIndex;
                                        $isActive = $index === $currentIndex;
                                    ?>
                                    <div class="tracking-step <?php echo $isCompleted ? 'completed' : ''; ?> <?php echo $isActive ? 'active' : ''; ?>">
                                        <div class="d-flex justify-content-between">
                                            <div>
                                                <strong><?php echo ucfirst($status); ?></strong>
                                                <?php if ($isCompleted): ?>
                                                    <span class="text-success"><i class="fas fa-check-circle"></i></span>
                                                <?php elseif ($isActive): ?>
                                                    <span class="text-primary"><i class="fas fa-spinner fa-spin"></i></span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>

                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="fas fa-credit-card me-2"></i>Payment</h5>
                        </div>
                        <div class="card-body">
                            <div class="d-flex justify-content-between mb-3">
                                <span>Total:</span>
                                <strong class="text-primary fs-5"><?php echo formatCurrency($orderData['total']); ?></strong>
                            </div>
                            <div class="d-flex justify-content-between mb-3">
                                <span>Status:</span>
                                <?php echo getPaymentStatusBadge($orderData['payment_status']); ?>
                            </div>
                            <?php if ($payment): ?>
                                <hr>
                                <small class="text-muted">
                                    <div>Method: <?php echo ucfirst($payment['payment_type']); ?></div>
                                    <?php if ($payment['transaction_reference']): ?>
                                        <div>Ref: <?php echo htmlspecialchars($payment['transaction_reference']); ?></div>
                                    <?php endif; ?>
                                </small>
                            <?php endif; ?>
                            <?php if ($orderData['payment_status'] !== 'paid'): ?>
                                <hr>
                                <a href="payment/pay.php?order_id=<?php echo $orderId; ?>" class="btn btn-success w-100">
                                    <i class="fas fa-credit-card me-2"></i>Pay Now
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-body text-center">
                            <small class="text-muted">
                                <div>Order ID: #<?php echo $orderId; ?></div>
                                <div>Created: <?php echo date('M d, Y h:i A', strtotime($orderData['created_at'])); ?></div>
                            </small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
