<?php
require_once '../config/database.php';
requireCustomer();

$customerId = $_SESSION['user_id'];

$customer = $conn->query("SELECT u.*, oc.phone, oc.address, oc.city 
    FROM users u 
    LEFT JOIN online_customers oc ON u.id = oc.user_id 
    WHERE u.id = $customerId")->fetch_assoc();

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize($_POST['name'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $address = sanitize($_POST['address'] ?? '');
    $city = sanitize($_POST['city'] ?? '');
    
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    
    if (empty($name)) $errors[] = 'Name is required';
    if (empty($phone)) $errors[] = 'Phone is required';
    
    if (empty($errors)) {
        $stmt = $conn->prepare("UPDATE users SET name = ? WHERE id = ?");
        $stmt->bind_param("si", $name, $customerId);
        $stmt->execute();
        $stmt->close();
        
        $_SESSION['name'] = $name;
        
        $stmt = $conn->prepare("UPDATE online_customers SET phone = ?, address = ?, city = ? WHERE user_id = ?");
        $stmt->bind_param("sssi", $phone, $address, $city, $customerId);
        $stmt->execute();
        $stmt->close();
        
        $success = 'Profile updated successfully';
        $customer['name'] = $name;
        $customer['phone'] = $phone;
        $customer['address'] = $address;
        $customer['city'] = $city;
    }
    
    if (!empty($currentPassword)) {
        if (password_verify($currentPassword, $customer['password'])) {
            if (strlen($newPassword) >= 6) {
                if ($newPassword === $confirmPassword) {
                    $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
                    $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                    $stmt->bind_param("si", $hashedPassword, $customerId);
                    $stmt->execute();
                    $stmt->close();
                    $success = 'Password changed successfully';
                } else {
                    $errors[] = 'New passwords do not match';
                }
            } else {
                $errors[] = 'New password must be at least 6 characters';
            }
        } else {
            $errors[] = 'Current password is incorrect';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - DryClean Pro</title>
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
                <h1>My Profile</h1>
                <p>Manage your account information</p>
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

            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>

            <div class="row">
                <div class="col-lg-8">
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="fas fa-user me-2"></i>Personal Information</h5>
                        </div>
                        <div class="card-body">
                            <form method="POST">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Full Name</label>
                                        <input type="text" class="form-control" name="name" value="<?php echo htmlspecialchars($customer['name']); ?>" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Email</label>
                                        <input type="email" class="form-control" value="<?php echo htmlspecialchars($customer['email']); ?>" disabled>
                                        <small class="text-muted">Email cannot be changed</small>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Phone Number</label>
                                        <input type="tel" class="form-control" name="phone" value="<?php echo htmlspecialchars($customer['phone'] ?? ''); ?>" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">City</label>
                                        <input type="text" class="form-control" name="city" value="<?php echo htmlspecialchars($customer['city'] ?? ''); ?>">
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Address</label>
                                    <textarea class="form-control" name="address" rows="2"><?php echo htmlspecialchars($customer['address'] ?? ''); ?></textarea>
                                </div>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save me-2"></i>Save Changes
                                </button>
                            </form>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="fas fa-key me-2"></i>Change Password</h5>
                        </div>
                        <div class="card-body">
                            <form method="POST">
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Current Password</label>
                                        <input type="password" class="form-control" name="current_password">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">New Password</label>
                                        <input type="password" class="form-control" name="new_password">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Confirm Password</label>
                                        <input type="password" class="form-control" name="confirm_password">
                                    </div>
                                </div>
                                <button type="submit" class="btn btn-outline-primary">
                                    <i class="fas fa-key me-2"></i>Change Password
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="card">
                        <div class="card-body text-center">
                            <div class="user-avatar-lg mx-auto mb-3">
                                <?php echo strtoupper(substr($customer['name'], 0, 1)); ?>
                            </div>
                            <h4><?php echo htmlspecialchars($customer['name']); ?></h4>
                            <p class="text-muted"><?php echo htmlspecialchars($customer['email']); ?></p>
                            <span class="badge bg-primary">Customer</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <style>
        .user-avatar-lg {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            background: linear-gradient(135deg, #2563eb, #0ea5e9);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 40px;
            font-weight: 600;
        }
    </style>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
