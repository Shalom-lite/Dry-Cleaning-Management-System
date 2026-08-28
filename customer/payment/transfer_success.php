<?php
require_once '../../config/database.php';
requireCustomer();

if (!isset($_GET['order_id'])) {
    header("Location: /Dry_clean/customer/orders.php");
    exit();
}

$orderId = (int)$_GET['order_id'];
$customerId = $_SESSION['user_id'];

$order = $conn->prepare("SELECT * FROM orders WHERE id = ? AND customer_user_id = ?");
$order->bind_param("ii", $orderId, $customerId);
$order->execute();
$orderResult = $order->get_result();

if ($orderResult->num_rows === 0) {
    header("Location: /Dry_clean/customer/orders.php");
    exit();
}

$orderData = $orderResult->fetch_assoc();
$orderResult->free();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Submitted - DryClean Pro</title>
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
                    <li><a href="/Dry_clean/customer/dashboard.php"><i class="fas fa-home"></i> Dashboard</a></li>
                    <li><a href="/Dry_clean/customer/orders.php"><i class="fas fa-list"></i> My Orders</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="customer-content">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-6">
                    <div class="card text-center">
                        <div class="card-body py-5">
                            <div class="mb-4">
                                <i class="fas fa-check-circle text-success" style="font-size: 4rem;"></i>
                            </div>
                            <h3>Payment Submitted!</h3>
                            <p class="text-muted">Your bank transfer payment is being verified.</p>
                            
                            <div class="alert alert-warning mt-4">
                                <i class="fas fa-clock me-2"></i>
                                <strong>Please wait for confirmation.</strong><br>
                                Our staff will verify your payment and update your order status.
                            </div>
                            
                            <div class="mt-4">
                                <a href="/Dry_clean/customer/order-details.php?id=<?php echo $orderId; ?>" class="btn btn-primary">
                                    <i class="fas fa-eye me-2"></i>View Order
                                </a>
                                <a href="/Dry_clean/customer/orders.php" class="btn btn-outline-secondary">
                                    <i class="fas fa-list me-2"></i>My Orders
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
