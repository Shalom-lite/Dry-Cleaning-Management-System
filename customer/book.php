<?php
require_once '../config/database.php';
requireCustomer();

$services = $conn->query("SELECT * FROM services WHERE is_active = 1 ORDER BY service_name");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pickupDate = sanitize($_POST['pickup_date'] ?? '');
    $pickupTime = sanitize($_POST['pickup_time'] ?? '');
    $address = sanitize($_POST['address'] ?? '');
    $city = sanitize($_POST['city'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $notes = sanitize($_POST['notes'] ?? '');
    $items = json_decode($_POST['items'] ?? '[]', true);
    
    $errors = [];
    
    if (empty($pickupDate)) $errors[] = 'Please select pickup date';
    if (empty($pickupTime)) $errors[] = 'Please select pickup time';
    if (empty($address)) $errors[] = 'Please enter pickup address';
    if (empty($city)) $errors[] = 'Please enter city';
    if (empty($phone)) $errors[] = 'Please enter phone number';
    if (empty($items) || count($items) === 0) $errors[] = 'Please select at least one service';
    
    if (empty($errors)) {
        $totalPrice = 0;
        foreach ($items as $item) {
            $totalPrice += $item['price'] * $item['quantity'];
        }
        
        $stmt = $conn->prepare("INSERT INTO orders (customer_user_id, total_price, pickup_date, pickup_time, pickup_address, notes, status, is_online_order, payment_status) VALUES (?, ?, ?, ?, ?, ?, 'received', 1, 'unpaid')");
        $fullAddress = $address . ', ' . $city;
        $stmt->bind_param("idssss", $_SESSION['user_id'], $totalPrice, $pickupDate, $pickupTime, $fullAddress, $notes);
        
        if ($stmt->execute()) {
            $orderId = $stmt->insert_id;
            
            $stmtItems = $conn->prepare("INSERT INTO order_items (order_id, service_id, quantity, price) VALUES (?, ?, ?, ?)");
            foreach ($items as $item) {
                $stmtItems->bind_param("iiid", $orderId, $item['service_id'], $item['quantity'], $item['price']);
                $stmtItems->execute();
            }
            $stmtItems->close();
            
            header("Location: /Dry_clean/customer/payment/pay.php?order_id=" . $orderId);
            exit();
        } else {
            $errors[] = 'Failed to create order';
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Service - DryClean Pro</title>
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
                    <li><a href="book.php" class="active"><i class="fas fa-calendar-plus"></i> Book Service</a></li>
                    <li><a href="orders.php"><i class="fas fa-list"></i> My Orders</a></li>
                    <li><a href="/Dry_clean/blog/"><i class="fas fa-blog"></i> Blog</a></li>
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
            <div class="welcome-section">
                <h1>Book a Service</h1>
                <p>Schedule a pickup and get your clothes cleaned</p>
            </div>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo $error; ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <div class="booking-form">
                <form method="POST" id="bookingForm">
                    <div class="row">
                        <div class="col-lg-8">
                            <h4 class="mb-4"><i class="fas fa-tshirt me-2"></i>Select Services</h4>
                            
                            <div class="mb-4">
                                <select class="form-select mb-3" id="serviceSelect">
                                    <option value="">Choose a service...</option>
                                    <?php while ($service = $services->fetch_assoc()): ?>
                                        <option value="<?php echo $service['id']; ?>" data-price="<?php echo $service['price']; ?>" data-name="<?php echo $service['service_name']; ?>">
                                            <?php echo $service['service_name']; ?> - <?php echo formatCurrency($service['price']); ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                                <div class="row g-3">
                                    <div class="col-md-4">
                                        <input type="number" class="form-control" id="itemQuantity" value="1" min="1" placeholder="Quantity">
                                    </div>
                                    <div class="col-md-4">
                                        <button type="button" class="btn btn-primary w-100" onclick="addService()">
                                            <i class="fas fa-plus me-2"></i>Add Service
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <div id="selectedServices" class="mb-4"></div>

                            <h4 class="mb-4"><i class="fas fa-calendar me-2"></i>Pickup Details</h4>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Pickup Date</label>
                                    <input type="date" class="form-control" name="pickup_date" id="pickup_date" min="<?php echo date('Y-m-d'); ?>" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Pickup Time</label>
                                    <select class="form-select" name="pickup_time" required>
                                        <option value="">Select time...</option>
                                        <option value="08:00:00">8:00 AM - 10:00 AM</option>
                                        <option value="10:00:00">10:00 AM - 12:00 PM</option>
                                        <option value="12:00:00">12:00 PM - 2:00 PM</option>
                                        <option value="14:00:00">2:00 PM - 4:00 PM</option>
                                        <option value="16:00:00">4:00 PM - 6:00 PM</option>
                                    </select>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-8 mb-3">
                                    <label class="form-label">Pickup Address</label>
                                    <input type="text" class="form-control" name="address" placeholder="Street address" required>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">City</label>
                                    <input type="text" class="form-control" name="city" placeholder="City" required>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Phone Number</label>
                                    <input type="tel" class="form-control" name="phone" placeholder="08012345678" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Notes (Optional)</label>
                                    <input type="text" class="form-control" name="notes" placeholder="Special instructions...">
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-4">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="mb-0"><i class="fas fa-shopping-cart me-2"></i>Order Summary</h5>
                                </div>
                                <div class="card-body">
                                    <div id="orderSummary">
                                        <p class="text-muted text-center">No services selected</p>
                                    </div>
                                </div>
                                <div class="card-footer">
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <strong>Total:</strong>
                                        <h3 class="mb-0 text-primary" id="totalAmount">₦0.00</h3>
                                    </div>
                                    <input type="hidden" name="items" id="itemsData">
                                    <button type="submit" class="btn btn-primary w-100 btn-lg" onclick="prepareSubmit(event)">
                                        <i class="fas fa-credit-card me-2"></i>Proceed to Payment
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const selectedItems = [];

        function addService() {
            const select = document.getElementById('serviceSelect');
            const quantity = parseInt(document.getElementById('itemQuantity').value) || 1;
            
            if (!select.value) {
                alert('Please select a service');
                return;
            }

            const serviceId = select.value;
            const serviceName = select.options[select.selectedIndex].dataset.name;
            const price = parseFloat(select.options[select.selectedIndex].dataset.price);

            const existing = selectedItems.find(item => item.service_id == serviceId);
            if (existing) {
                existing.quantity += quantity;
            } else {
                selectedItems.push({
                    service_id: serviceId,
                    service_name: serviceName,
                    price: price,
                    quantity: quantity
                });
            }

            renderItems();
            select.value = '';
            document.getElementById('itemQuantity').value = '1';
        }

        function renderItems() {
            const container = document.getElementById('selectedServices');
            const summaryContainer = document.getElementById('orderSummary');

            if (selectedItems.length === 0) {
                container.innerHTML = '';
                summaryContainer.innerHTML = '<p class="text-muted text-center">No services selected</p>';
                document.getElementById('totalAmount').textContent = '₦0.00';
                return;
            }

            container.innerHTML = selectedItems.map((item, index) => `
                <div class="d-flex justify-content-between align-items-center p-3 bg-light rounded mb-2">
                    <div>
                        <strong>${item.service_name}</strong>
                        <small class="d-block text-muted">${item.quantity} x ₦${item.price.toLocaleString()}</small>
                    </div>
                    <div class="d-flex align-items-center gap-3">
                        <input type="number" class="form-control form-control-sm" style="width: 70px;" value="${item.quantity}" min="1" onchange="updateQty(${index}, this.value)">
                        <span class="fw-bold">₦${(item.price * item.quantity).toLocaleString()}</span>
                        <button type="button" class="btn btn-sm btn-danger" onclick="removeItem(${index})">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>
            `).join('');

            summaryContainer.innerHTML = selectedItems.map(item => `
                <div class="d-flex justify-content-between mb-2">
                    <span>${item.service_name} (${item.quantity})</span>
                    <span>₦${(item.price * item.quantity).toLocaleString()}</span>
                </div>
            `).join('');

            const total = selectedItems.reduce((sum, item) => sum + (item.price * item.quantity), 0);
            document.getElementById('totalAmount').textContent = '₦' + total.toLocaleString();
        }

        function updateQty(index, qty) {
            if (qty > 0) {
                selectedItems[index].quantity = parseInt(qty);
                renderItems();
            }
        }

        function removeItem(index) {
            selectedItems.splice(index, 1);
            renderItems();
        }

        function prepareSubmit(event) {
            if (selectedItems.length === 0) {
                event.preventDefault();
                alert('Please select at least one service');
                return;
            }
            document.getElementById('itemsData').value = JSON.stringify(selectedItems);
        }
    </script>
</body>
</html>
