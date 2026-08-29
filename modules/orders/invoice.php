<?php
require_once '../../config/database.php';
requireLogin();

$id = (int)$_GET['id'];

$stmt = $conn->prepare("
    SELECT o.*, COALESCE(c.name, u.name) as customer_name, COALESCE(oc.phone, c.phone) as customer_phone, COALESCE(oc.address, c.address) as customer_address,
           st.name as staff_name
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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice #<?php echo $id; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="../../assets/css/style.css">
    <style>
        body { background: white !important; }
        .invoice { max-width: 800px; margin: 0 auto; padding: 20px; }
        @media print {
            .no-print { display: none !important; }
            body { padding: 0 !important; }
        }
    </style>
</head>
<body>
    <div class="invoice">
        <div class="no-print mb-4 text-center">
            <button onclick="window.print()" class="btn btn-primary">
                <i class="fas fa-print me-2"></i>Print Invoice
            </button>
            <a href="view.php?id=<?php echo $id; ?>" class="btn btn-secondary">
                <i class="fas fa-arrow-left me-2"></i>Back to Order
            </a>
        </div>
        
        <div class="invoice-header">
            <div>
                <h2 class="mb-1"><i class="fas fa-tshirt text-primary"></i> DryClean Pro</h2>
                <p class="mb-0 text-muted">Professional Dry Cleaning Services</p>
                <p class="mb-0 text-muted">123 Cleaning Street, Lagos</p>
                <p class="mb-0 text-muted">Phone: 0801-234-5678</p>
            </div>
            <div class="text-end">
                <h3 class="text-primary">INVOICE</h3>
                <p class="mb-0"><strong>#INV-<?php echo str_pad($order['id'], 5, '0', STR_PAD_LEFT); ?></strong></p>
                <p class="text-muted mb-0"><?php echo date('M d, Y', strtotime($order['created_at'])); ?></p>
            </div>
        </div>
        
        <div class="invoice-body">
            <div class="row mb-4">
                <div class="col-6">
                    <h6 class="text-muted mb-2">BILL TO</h6>
                    <h5 class="mb-1"><?php echo $order['customer_name']; ?></h5>
                    <p class="mb-0"><?php echo $order['customer_phone']; ?></p>
                    <p class="mb-0"><?php echo $order['customer_address'] ?: ''; ?></p>
                </div>
                <div class="col-6 text-end">
                    <h6 class="text-muted mb-2">ORDER DETAILS</h6>
                    <p class="mb-0"><strong>Order #:</strong> <?php echo $order['id']; ?></p>
                    <p class="mb-0"><strong>Date:</strong> <?php echo date('M d, Y', strtotime($order['created_at'])); ?></p>
                    <p class="mb-0"><strong>Due Date:</strong> <?php echo $order['due_date'] ? date('M d, Y', strtotime($order['due_date'])) : '-'; ?></p>
                    <p class="mb-0"><strong>Status:</strong> <?php echo getStatusBadge($order['status']); ?></p>
                </div>
            </div>
            
            <table class="table table-bordered invoice-table">
                <thead class="table-light">
                    <tr>
                        <th>Service</th>
                        <th class="text-center">Quantity</th>
                        <th class="text-end">Unit Price</th>
                        <th class="text-end">Amount</th>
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
            </table>
            
            <div class="row justify-content-end mt-4">
                <div class="col-md-5">
                    <table class="table">
                        <tr>
                            <th class="text-end">Subtotal:</th>
                            <td class="text-end"><?php echo formatCurrency($order['total_price']); ?></td>
                        </tr>
                        <?php
                        $payments = $conn->query("SELECT SUM(amount) as paid FROM payments WHERE order_id = $id")->fetch_assoc();
                        $paid = $payments['paid'] ?? 0;
                        if ($paid > 0):
                        ?>
                        <tr>
                            <th class="text-end">Paid:</th>
                            <td class="text-end text-success">-<?php echo formatCurrency($paid); ?></td>
                        </tr>
                        <?php endif; ?>
                        <tr class="table-primary">
                            <th class="text-end fs-5">TOTAL:</th>
                            <td class="text-end fs-5 fw-bold"><?php echo formatCurrency($order['total_price']); ?></td>
                        </tr>
                        <?php if ($paid < $order['total_price']): ?>
                        <tr>
                            <th class="text-end">Balance Due:</th>
                            <td class="text-end text-danger fw-bold"><?php echo formatCurrency($order['total_price'] - $paid); ?></td>
                        </tr>
                        <?php endif; ?>
                    </table>
                </div>
            </div>
        </div>
        
        <div class="invoice-footer text-center">
            <p class="text-muted mb-1">Thank you for choosing DryClean Pro!</p>
            <p class="text-muted small mb-0">Please collect your items within 7 days of being notified.</p>
        </div>
    </div>
</body>
</html>
