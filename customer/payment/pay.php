<?php
require_once '../../config/database.php';
requireCustomer();

if (!isset($_GET['order_id'])) {
    header("Location: /Dry_clean/customer/orders.php");
    exit();
}

$orderId = (int)$_GET['order_id'];
$customerId = $_SESSION['user_id'];

$order = $conn->prepare("SELECT o.*, 
    (SELECT SUM(oi.quantity * oi.price) FROM order_items oi WHERE oi.order_id = o.id) as total
    FROM orders o 
    WHERE o.id = ? AND o.customer_user_id = ?");
$order->bind_param("ii", $orderId, $customerId);
$order->execute();
$orderResult = $order->get_result();

if ($orderResult->num_rows === 0) {
    header("Location: /Dry_clean/customer/orders.php");
    exit();
}

$orderData = $orderResult->fetch_assoc();
$orderResult->free();

if ($orderData === null || $orderData['payment_status'] === 'paid') {
    header("Location: /Dry_clean/customer/orders.php?success=already_paid");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment - DryClean Pro</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="/Dry_clean/assets/css/style.css">
    <link rel="stylesheet" href="/Dry_clean/assets/css/customer.css">
    <script src="https://js.paystack.co/v1/inline.js"></script>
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
                <div class="navbar-user">
                    <a href="/Dry_clean/customer/orders.php" class="btn btn-outline-primary btn-sm">
                        <i class="fas fa-arrow-left me-1"></i>Back to Orders
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <div class="customer-content">
        <div class="container">
            <div class="welcome-section">
                <h1>Complete Payment</h1>
                <p>Order #<?php echo $orderId; ?></p>
            </div>

            <div class="row justify-content-center">
                <div class="col-lg-6">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="fas fa-credit-card me-2"></i>Payment Details</h5>
                        </div>
                        <div class="card-body">
                            <div class="text-center mb-4">
                                <h2 class="text-primary"><?php echo formatCurrency($orderData['total']); ?></h2>
                                <p class="text-muted">Total Amount</p>
                            </div>

                            <div class="mb-4">
                                <h6>Order Summary</h6>
                                <hr>
                                <div class="d-flex justify-content-between mb-2">
                                    <span>Order ID</span>
                                    <strong>#<?php echo $orderId; ?></strong>
                                </div>
                                <div class="d-flex justify-content-between mb-2">
                                    <span>Pickup Date</span>
                                    <span><?php echo $orderData['pickup_date'] ? date('M d, Y', strtotime($orderData['pickup_date'])) : '-'; ?></span>
                                </div>
                                <div class="d-flex justify-content-between">
                                    <span>Status</span>
                                    <span><?php echo getStatusBadge($orderData['status']); ?></span>
                                </div>
                            </div>

                            <div class="mb-4">
                                <label class="form-label">Payment Method</label>
                                <div class="row">
                                    <div class="col-6">
                                        <div class="form-check payment-option" onclick="selectPaymentMethod('paystack')">
                                            <input class="form-check-input" type="radio" name="payment_method" id="paystack" value="paystack" checked>
                                            <label class="form-check-label" for="paystack">
                                                <i class="fas fa-credit-card me-2"></i>Paystack
                                            </label>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="form-check payment-option" onclick="selectPaymentMethod('transfer')">
                                            <input class="form-check-input" type="radio" name="payment_method" id="transfer" value="transfer">
                                            <label class="form-check-label" for="transfer">
                                                <i class="fas fa-university me-2"></i>Bank Transfer
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div id="paystack-section">
                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle me-2"></i>
                                    Payment is processed securely via Paystack. You can pay with your card, bank transfer, or USSD.
                                </div>

                                <button type="button" class="btn btn-primary btn-lg w-100" onclick="payWithPaystack()">
                                    <i class="fas fa-lock me-2"></i>Pay Now with Paystack
                                </button>
                            </div>

                            <div id="transfer-section" style="display: none;">
                                <div class="alert alert-success">
                                    <h6><i class="fas fa-university me-2"></i>Bank Transfer Details</h6>
                                    <hr>
                                    <p class="mb-1"><strong>Bank Name:</strong> Access Bank</p>
                                    <p class="mb-1"><strong>Account Number:</strong> 2321234532</p>
                                    <p class="mb-0"><strong>Account Name:</strong> DryClean Pro</p>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Upload Payment Proof</label>
                                    <input type="file" class="form-control" id="payment_proof" accept="image/*,.pdf">
                                </div>
                                <button type="button" class="btn btn-success btn-lg w-100" onclick="confirmBankTransfer()">
                                    <i class="fas fa-check me-2"></i>I Have Made Payment
                                </button>
                            </div>

                            <div class="text-center mt-4">
                                <small class="text-muted">
                                    <i class="fas fa-shield-alt me-1"></i>
                                    Secured by Paystack
                                </small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        let selectedMethod = 'paystack';
        
        function selectPaymentMethod(method) {
            selectedMethod = method;
            document.getElementById('paystack').checked = (method === 'paystack');
            document.getElementById('transfer').checked = (method === 'transfer');
            
            if (method === 'paystack') {
                document.getElementById('paystack-section').style.display = 'block';
                document.getElementById('transfer-section').style.display = 'none';
            } else {
                document.getElementById('paystack-section').style.display = 'none';
                document.getElementById('transfer-section').style.display = 'block';
            }
        }

        function confirmBankTransfer() {
            const proofInput = document.getElementById('payment_proof');
            if (!proofInput.files.length) {
                alert('Please upload your payment proof (screenshot or receipt)');
                return;
            }
            
            const formData = new FormData();
            formData.append('order_id', orderId);
            formData.append('amount', <?php echo $orderData['total']; ?>);
            formData.append('payment_method', 'transfer');
            formData.append('payment_type', 'transfer');
            formData.append('payment_proof', proofInput.files[0]);
            
            fetch('process_transfer.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    window.location.href = 'transfer_success.php?order_id=' + orderId;
                } else {
                    alert(data.message || 'Failed to submit payment');
                }
            })
            .catch(error => {
                alert('Error submitting payment');
            });
        }

        const orderId = <?php echo $orderId; ?>;
        const amount = <?php echo $orderData['total'] * 100; ?>;
        const email = '<?php echo $_SESSION['email']; ?>';
        const callbackUrl = '<?php echo PAYSTACK_CALLBACK_URL; ?>';

        function payWithPaystack() {
            const handler = PaystackPop.setup({
                key: '<?php echo PAYSTACK_PUBLIC_KEY; ?>',
                email: email,
                amount: amount,
                currency: 'NGN',
                ref: 'DC' + Math.floor((Math.random() * 1000000000) + 1),
                metadata: {
                    order_id: orderId,
                    custom_fields: [
                        {
                            display_name: "Order ID",
                            variable_name: "order_id",
                            value: orderId
                        }
                    ]
                },
                callback: function(response) {
                    window.location.href = 'verify.php?reference=' + response.reference + '&order_id=' + orderId;
                },
                onClose: function() {
                    alert('Payment was not completed.');
                }
            });
            handler.openIframe();
        }
    </script>
</body>
</html>
