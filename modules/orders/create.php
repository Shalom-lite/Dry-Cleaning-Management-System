<?php
require_once '../../config/database.php';
requireLogin();

$customers = $conn->query("SELECT id, name, phone FROM customers ORDER BY name");
$services = $conn->query("SELECT id, service_name, price FROM services ORDER BY service_name");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $customerId = (int)$_POST['customer_id'];
    $dueDate = sanitize($_POST['due_date'] ?? null);
    $notes = sanitize($_POST['notes'] ?? '');
    $items = json_decode($_POST['items'], true);
    
    $errors = [];
    
    if (empty($customerId)) $errors[] = 'Please select a customer';
    if (empty($items) || count($items) === 0) $errors[] = 'Please add at least one item';
    
    if (empty($errors)) {
        $totalPrice = 0;
        foreach ($items as $item) {
            $totalPrice += $item['price'] * $item['quantity'];
        }
        
        $stmt = $conn->prepare("INSERT INTO orders (customer_id, user_id, total_price, due_date, notes, payment_status) VALUES (?, ?, ?, ?, ?, 'unpaid')");
        $stmt->bind_param("iidss", $customerId, $_SESSION['user_id'], $totalPrice, $dueDate, $notes);
        
        if ($stmt->execute()) {
            $orderId = $stmt->insert_id;
            
            $stmtItems = $conn->prepare("INSERT INTO order_items (order_id, service_id, quantity, price) VALUES (?, ?, ?, ?)");
            foreach ($items as $item) {
                $stmtItems->bind_param("iiid", $orderId, $item['service_id'], $item['quantity'], $item['price']);
                $stmtItems->execute();
            }
            $stmtItems->close();
            
            $_SESSION['success'] = 'Order created successfully';
            header("Location: view.php?id=" . $orderId);
            exit();
        } else {
            $errors[] = 'Failed to create order';
        }
        $stmt->close();
    }
}

$pageTitle = 'Create Order';
include '../../includes/header.php';
?>

<div class="card">
    <div class="card-header">
        <h5 class="mb-0"><i class="fas fa-plus-circle me-2"></i>Create New Order</h5>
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
        
        <form method="POST" id="orderForm">
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label for="customer_id" class="form-label">Customer <span class="text-danger">*</span></label>
                        <select class="form-select" id="customer_id" name="customer_id" required>
                            <option value="">Select Customer</option>
                            <?php while ($customer = $customers->fetch_assoc()): ?>
                                <option value="<?php echo $customer['id']; ?>">
                                    <?php echo $customer['name'] . ' - ' . $customer['phone']; ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-3">
                        <label for="due_date" class="form-label">Due Date</label>
                        <input type="date" class="form-control" id="due_date" name="due_date" value="<?php echo date('Y-m-d', strtotime('+3 days')); ?>">
                    </div>
                </div>
            </div>
            
            <div class="mb-3">
                <label for="notes" class="form-label">Notes</label>
                <textarea class="form-control" id="notes" name="notes" rows="2" placeholder="Special instructions..."></textarea>
            </div>
            
            <hr>
            
            <h6 class="mb-3"><i class="fas fa-tshirt me-2"></i>Order Items</h6>
            
            <div class="row mb-3">
                <div class="col-md-5">
                    <select class="form-select" id="serviceSelect">
                        <option value="">Select Service</option>
                        <?php while ($service = $services->fetch_assoc()): ?>
                            <option value="<?php echo $service['id']; ?>" data-price="<?php echo $service['price']; ?>">
                                <?php echo $service['service_name'] . ' - ' . formatCurrency($service['price']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <input type="number" class="form-control" id="itemQuantity" value="1" min="1" placeholder="Quantity">
                </div>
                <div class="col-md-2">
                    <button type="button" class="btn btn-primary w-100" onclick="addOrderItem()">
                        <i class="fas fa-plus"></i> Add
                    </button>
                </div>
            </div>
            
            <div id="orderItems" class="mb-3">
            </div>
            
            <input type="hidden" name="items" id="itemsData">
            
            <div class="total-section">
                <div class="row align-items-center">
                    <div class="col">
                        <h4 class="mb-0">Total Amount:</h4>
                    </div>
                    <div class="col-auto">
                        <h3 class="mb-0" id="totalAmount">₦0.00</h3>
                        <input type="hidden" id="hiddenTotal" name="total_price" value="0">
                    </div>
                </div>
            </div>
            
            <div class="mt-4">
                <button type="submit" class="btn btn-primary btn-lg" onclick="prepareSubmit(event)">
                    <i class="fas fa-save me-2"></i>Create Order
                </button>
                <a href="index.php" class="btn btn-secondary btn-lg ms-2">
                    <i class="fas fa-times me-2"></i>Cancel
                </a>
            </div>
        </form>
    </div>
</div>

<script>
const orderItems = [];

function addOrderItem() {
    const serviceSelect = document.getElementById('serviceSelect');
    const quantity = parseInt(document.getElementById('itemQuantity').value) || 1;
    
    const selectedOption = serviceSelect.options[serviceSelect.selectedIndex];
    if (!selectedOption.value) {
        alert('Please select a service');
        return;
    }
    
    const serviceId = selectedOption.value;
    const serviceName = selectedOption.text.split(' - ')[0];
    const price = parseFloat(selectedOption.dataset.price);
    
    const existingIndex = orderItems.findIndex(item => item.service_id == serviceId);
    if (existingIndex >= 0) {
        orderItems[existingIndex].quantity += quantity;
    } else {
        orderItems.push({
            service_id: serviceId,
            service_name: serviceName,
            price: price,
            quantity: quantity
        });
    }
    
    renderItems();
    serviceSelect.value = '';
    document.getElementById('itemQuantity').value = '1';
}

function renderItems() {
    const container = document.getElementById('orderItems');
    container.innerHTML = orderItems.map((item, index) => `
        <div class="order-item-row">
            <div class="mb-3 mb-md-0">
                <label class="form-label">Service</label>
                <input type="text" class="form-control" value="${item.service_name}" readonly>
            </div>
            <div class="mb-3 mb-md-0">
                <label class="form-label">Price</label>
                <input type="text" class="form-control" value="${formatCurrency(item.price)}" readonly>
            </div>
            <div class="mb-3 mb-md-0">
                <label class="form-label">Quantity</label>
                <input type="number" class="form-control" value="${item.quantity}" min="1" 
                       onchange="updateQuantity(${index}, this.value)">
            </div>
            <div class="mb-3 mb-md-0">
                <label class="form-label">Subtotal</label>
                <input type="text" class="form-control" value="${formatCurrency(item.price * item.quantity)}" readonly>
            </div>
            <div>
                <label class="form-label">&nbsp;</label>
                <button type="button" class="btn btn-danger w-100" onclick="removeItem(${index})">
                    <i class="fas fa-trash"></i>
                </button>
            </div>
        </div>
    `).join('');
    
    updateTotal();
}

function updateQuantity(index, quantity) {
    if (quantity > 0) {
        orderItems[index].quantity = parseInt(quantity);
        renderItems();
    }
}

function removeItem(index) {
    orderItems.splice(index, 1);
    renderItems();
}

function updateTotal() {
    const total = orderItems.reduce((sum, item) => sum + (item.price * item.quantity), 0);
    document.getElementById('totalAmount').textContent = formatCurrency(total);
    document.getElementById('hiddenTotal').value = total;
}

function prepareSubmit(event) {
    if (orderItems.length === 0) {
        event.preventDefault();
        alert('Please add at least one item to the order');
        return;
    }
    document.getElementById('itemsData').value = JSON.stringify(orderItems);
}
</script>

<?php include '../../includes/footer.php'; ?>
