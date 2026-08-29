<?php
require_once '../../config/database.php';
requireLogin();

$id = (int)$_GET['id'];

$stmt = $conn->prepare("SELECT * FROM services WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$service = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$service) {
    header("Location: index.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $serviceName = sanitize($_POST['service_name'] ?? '');
    $price = floatval($_POST['price'] ?? 0);
    $description = sanitize($_POST['description'] ?? '');
    
    $errors = [];
    
    if (empty($serviceName)) $errors[] = 'Service name is required';
    if ($price <= 0) $errors[] = 'Price must be greater than 0';
    
    if (empty($errors)) {
        $stmt = $conn->prepare("UPDATE services SET service_name = ?, price = ?, description = ? WHERE id = ?");
        $stmt->bind_param("sdsi", $serviceName, $price, $description, $id);
        
        if ($stmt->execute()) {
            $_SESSION['success'] = 'Service updated successfully';
            header("Location: index.php");
            exit();
        } else {
            $errors[] = 'Failed to update service';
        }
        $stmt->close();
    }
}

$pageTitle = 'Edit Service';
include '../../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-8 col-lg-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-edit me-2"></i>Edit Service</h5>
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
                        <label for="service_name" class="form-label">Service Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="service_name" name="service_name" value="<?php echo $service['service_name']; ?>" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="price" class="form-label">Price (₦) <span class="text-danger">*</span></label>
                        <input type="number" class="form-control" id="price" name="price" step="0.01" min="0.01" value="<?php echo $service['price']; ?>" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="description" class="form-label">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="3"><?php echo $service['description']; ?></textarea>
                    </div>
                    
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i>Update Service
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
