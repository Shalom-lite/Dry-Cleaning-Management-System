<?php
require_once '../../config/database.php';
requireCustomer();

if (!isset($_GET['reference']) || !isset($_GET['order_id'])) {
    header("Location: /Dry_clean/customer/orders.php");
    exit();
}

$reference = sanitize($_GET['reference']);
$orderId = (int)$_GET['order_id'];
$customerId = $_SESSION['user_id'];

$verifyUrl = 'https://api.paystack.co/transaction/verify/' . $reference;
$ch = curl_init();
curl_setopt_array($ch, [
    CURLOPT_URL => $verifyUrl,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => [
        'Authorization: Bearer ' . PAYSTACK_SECRET_KEY
    ]
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

$result = json_decode($response, true);
$success = false;
$message = 'Payment verification failed';

if ($httpCode === 200 && $result['status'] === true) {
    $data = $result['data'];
    
    if ($data['status'] === 'success') {
        $conn->begin_transaction();
        try {
            $stmt = $conn->prepare("UPDATE orders SET payment_status = 'paid' WHERE id = ? AND customer_user_id = ?");
            $stmt->bind_param("ii", $orderId, $customerId);
            $stmt->execute();
            $stmt->close();

            $amount = $data['amount'] / 100;
            $stmt = $conn->prepare("INSERT INTO payments (order_id, customer_id, amount, payment_type, transaction_reference, status, gateway_response) VALUES (?, ?, ?, 'paystack', ?, 'success', ?)");
            $responseJson = json_encode($data);
            $stmt->bind_param("iidss", $orderId, $customerId, $amount, $reference, $responseJson);
            $stmt->execute();
            $stmt->close();

            $conn->commit();
            $success = true;
            $message = 'Payment successful! Your order has been confirmed.';
        } catch (Exception $e) {
            $conn->rollback();
            $message = 'Payment verified but failed to update order. Please contact support.';
        }
    } else {
        $message = 'Payment was not successful.';
    }
} else {
    $message = $result['message'] ?? 'Could not verify payment';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Result - DryClean Pro</title>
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
                            <?php if ($success): ?>
                                <div class="success-icon mb-4">
                                    <i class="fas fa-check-circle text-success" style="font-size: 80px;"></i>
                                </div>
                                <h2 class="text-success mb-3">Payment Successful!</h2>
                                <p class="text-muted mb-4"><?php echo $message; ?></p>
                                <div class="alert alert-light">
                                    <p class="mb-1"><strong>Reference:</strong> <?php echo htmlspecialchars($reference); ?></p>
                                    <p class="mb-0"><strong>Order ID:</strong> #<?php echo $orderId; ?></p>
                                </div>
                                <div class="mt-4">
                                    <a href="/Dry_clean/customer/orders.php" class="btn btn-primary btn-lg">
                                        <i class="fas fa-list me-2"></i>View My Orders
                                    </a>
                                    <a href="/Dry_clean/customer/dashboard.php" class="btn btn-outline-primary btn-lg ms-2">
                                        <i class="fas fa-home me-2"></i>Dashboard
                                    </a>
                                </div>
                            <?php else: ?>
                                <div class="error-icon mb-4">
                                    <i class="fas fa-times-circle text-danger" style="font-size: 80px;"></i>
                                </div>
                                <h2 class="text-danger mb-3">Payment Failed</h2>
                                <p class="text-muted mb-4"><?php echo htmlspecialchars($message); ?></p>
                                <div class="alert alert-light">
                                    <p class="mb-1"><strong>Reference:</strong> <?php echo htmlspecialchars($reference); ?></p>
                                    <p class="mb-0"><strong>Order ID:</strong> #<?php echo $orderId; ?></p>
                                </div>
                                <div class="mt-4">
                                    <a href="/Dry_clean/customer/payment/pay.php?order_id=<?php echo $orderId; ?>" class="btn btn-primary btn-lg">
                                        <i class="fas fa-redo me-2"></i>Try Again
                                    </a>
                                    <a href="/Dry_clean/customer/orders.php" class="btn btn-outline-secondary btn-lg ms-2">
                                        <i class="fas fa-list me-2"></i>View Orders
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
