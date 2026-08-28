<?php
/**
 * Database Fix Script
 * Run this script once to create default users and services
 * Access: http://localhost/Dry_clean/config/fix_db.php
 */

require_once 'database.php';

$messages = [];
$errors = [];

// Create default admin user
$adminHash = password_hash('admin123', PASSWORD_DEFAULT);
$checkAdmin = $conn->query("SELECT id FROM users WHERE email = 'admin@dryclean.com'");
if ($checkAdmin->num_rows === 0) {
    $stmt = $conn->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, 'admin')");
    $name = 'Admin User';
    $email = 'admin@dryclean.com';
    $stmt->bind_param("sss", $name, $email, $adminHash);
    if ($stmt->execute()) {
        $messages[] = "Admin user created: admin@dryclean.com / admin123";
    } else {
        $errors[] = "Failed to create admin user";
    }
    $stmt->close();
} else {
    // Reset password for existing admin
    $stmt = $conn->prepare("UPDATE users SET password = ? WHERE email = 'admin@dryclean.com'");
    $stmt->bind_param("s", $adminHash);
    $stmt->execute();
    $stmt->close();
    $messages[] = "Admin password reset: admin@dryclean.com / admin123";
}

// Create default staff user
$staffHash = password_hash('admin123', PASSWORD_DEFAULT);
$checkStaff = $conn->query("SELECT id FROM users WHERE email = 'staff@dryclean.com'");
if ($checkStaff->num_rows === 0) {
    $stmt = $conn->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, 'staff')");
    $name = 'Staff User';
    $email = 'staff@dryclean.com';
    $stmt->bind_param("sss", $name, $email, $staffHash);
    if ($stmt->execute()) {
        $messages[] = "Staff user created: staff@dryclean.com / admin123";
    } else {
        $errors[] = "Failed to create staff user";
    }
    $stmt->close();
} else {
    // Reset password for existing staff
    $stmt = $conn->prepare("UPDATE users SET password = ? WHERE email = 'staff@dryclean.com'");
    $stmt->bind_param("s", $staffHash);
    $stmt->execute();
    $stmt->close();
    $messages[] = "Staff password reset: staff@dryclean.com / admin123";
}

// Create default customer
$custHash = password_hash('admin123', PASSWORD_DEFAULT);
$checkCust = $conn->query("SELECT id FROM users WHERE email = 'customer@demo.com'");
if ($checkCust->num_rows === 0) {
    $stmt = $conn->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, 'customer')");
    $name = 'Demo Customer';
    $email = 'customer@demo.com';
    $stmt->bind_param("sss", $name, $email, $custHash);
    if ($stmt->execute()) {
        $custId = $stmt->insert_id;
        $stmt->close();
        
        // Add to online_customers
        $stmt2 = $conn->prepare("INSERT INTO online_customers (user_id, phone, address, city) VALUES (?, ?, ?, ?)");
        $phone = '08012345678';
        $address = '123 Demo Street, Lagos';
        $city = 'Lagos';
        $stmt2->bind_param("isss", $custId, $phone, $address, $city);
        $stmt2->execute();
        $stmt2->close();
        
        $messages[] = "Customer user created: customer@demo.com / admin123";
    } else {
        $errors[] = "Failed to create customer user";
    }
} else {
    // Reset password for existing customer
    $stmt = $conn->prepare("UPDATE users SET password = ? WHERE email = 'customer@demo.com'");
    $stmt->bind_param("s", $custHash);
    $stmt->execute();
    $stmt->close();
    $messages[] = "Customer password reset: customer@demo.com / admin123";
}

// Check if services exist, add sample if not
$checkServices = $conn->query("SELECT COUNT(*) as c FROM services");
$serviceCount = $checkServices->fetch_assoc()['c'];

if ($serviceCount == 0) {
    $services = [
        ['Shirt', 'Regular shirt dry cleaning', 500],
        ['Trouser', 'Trouser dry cleaning', 600],
        ['Suit', 'Full suit dry cleaning', 2500],
        ['Jacket', 'Single jacket dry cleaning', 1200],
        ['Dress', 'Dress dry cleaning', 1500],
        ['Blouse', 'Blouse dry cleaning', 800],
        ['Skirt', 'Skirt dry cleaning', 700],
        ['Coat', 'Coat dry cleaning', 2000],
        ['Tie', 'Tie dry cleaning', 400],
        ['Scarf', 'Scarf dry cleaning', 350],
    ];
    
    $stmt = $conn->prepare("INSERT INTO services (service_name, description, price) VALUES (?, ?, ?)");
    foreach ($services as $s) {
        $stmt->bind_param("ssd", $s[0], $s[1], $s[2]);
        $stmt->execute();
    }
    $stmt->close();
    $messages[] = "Sample services added: $serviceCount services";
} else {
    $messages[] = "Services already exist: $serviceCount services";
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Fix - DryClean Pro</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card shadow">
                    <div class="card-header bg-primary text-white">
                        <h4 class="mb-0"><i class="fas fa-database me-2"></i>Database Fix</h4>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($messages)): ?>
                            <div class="alert alert-success">
                                <h5><i class="fas fa-check-circle me-2"></i>Success!</h5>
                                <ul class="mb-0">
                                    <?php foreach ($messages as $msg): ?>
                                        <li><?php echo htmlspecialchars($msg); ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (!empty($errors)): ?>
                            <div class="alert alert-danger">
                                <h5><i class="fas fa-exclamation-circle me-2"></i>Errors</h5>
                                <ul class="mb-0">
                                    <?php foreach ($errors as $err): ?>
                                        <li><?php echo htmlspecialchars($err); ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>
                        
                        <hr>
                        
                        <h5>Default Login Credentials:</h5>
                        <table class="table table-bordered mt-3">
                            <thead class="table-light">
                                <tr>
                                    <th>Role</th>
                                    <th>Email</th>
                                    <th>Password</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td><span class="badge bg-danger">Admin</span></td>
                                    <td>admin@dryclean.com</td>
                                    <td><code>admin123</code></td>
                                </tr>
                                <tr>
                                    <td><span class="badge bg-secondary">Staff</span></td>
                                    <td>staff@dryclean.com</td>
                                    <td><code>admin123</code></td>
                                </tr>
                                <tr>
                                    <td><span class="badge bg-primary">Customer</span></td>
                                    <td>customer@demo.com</td>
                                    <td><code>admin123</code></td>
                                </tr>
                            </tbody>
                        </table>
                        
                        <div class="mt-4">
                            <a href="../modules/auth/login.php" class="btn btn-primary">
                                <i class="fas fa-sign-in-alt me-2"></i>Go to Admin Login
                            </a>
                            <a href="../customer/auth/login.php" class="btn btn-outline-primary ms-2">
                                <i class="fas fa-user me-2"></i>Go to Customer Login
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</body>
</html>
