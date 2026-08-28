<?php
require_once '../../config/database.php';
requireLogin();

$pageTitle = 'Services & Pricing';

$search = sanitize($_GET['search'] ?? '');

$whereClause = '';
if (!empty($search)) {
    $whereClause = "WHERE service_name LIKE '%$search%'";
}

$services = $conn->query("SELECT * FROM services $whereClause ORDER BY service_name");

if (isset($_SESSION['success'])) {
    $success = $_SESSION['success'];
    unset($_SESSION['success']);
}
if (isset($_SESSION['error'])) {
    $error = $_SESSION['error'];
    unset($_SESSION['error']);
}

include '../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <a href="create.php" class="btn btn-primary">
            <i class="fas fa-plus me-2"></i>Add Service
        </a>
    </div>
    <div class="search-box">
        <i class="fas fa-search"></i>
        <input type="text" class="form-control" id="searchInput" placeholder="Search services..." value="<?php echo htmlspecialchars($search); ?>">
    </div>
</div>

<div class="card">
    <div class="card-body">
        <?php if (!empty($success)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php echo $success; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <div class="row">
            <?php if ($services->num_rows > 0): ?>
                <?php while ($service = $services->fetch_assoc()): ?>
                    <div class="col-md-6 col-lg-4 mb-3">
                        <div class="card h-100">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <h5 class="card-title mb-1"><?php echo $service['service_name']; ?></h5>
                                        <p class="text-muted small mb-0"><?php echo $service['description'] ?: 'No description'; ?></p>
                                    </div>
                                    <div class="dropdown">
                                        <button class="btn btn-link text-dark" type="button" data-bs-toggle="dropdown">
                                            <i class="fas fa-ellipsis-v"></i>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end">
                                            <li><a class="dropdown-item" href="edit.php?id=<?php echo $service['id']; ?>"><i class="fas fa-edit me-2"></i>Edit</a></li>
                                            <li><a class="dropdown-item text-danger" href="delete.php?id=<?php echo $service['id']; ?>" onclick="return confirm('Delete this service?')"><i class="fas fa-trash me-2"></i>Delete</a></li>
                                        </ul>
                                    </div>
                                </div>
                                <div class="mt-3">
                                    <h4 class="text-primary mb-0"><?php echo formatCurrency($service['price']); ?></h4>
                                    <small class="text-muted">per item</small>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="col-12 text-center py-5">
                    <i class="fas fa-concierge-bell fa-3x text-muted mb-3"></i>
                    <p class="text-muted mb-0">No services found</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
document.getElementById('searchInput').addEventListener('input', function() {
    const search = this.value;
    window.location.href = 'index.php?search=' + encodeURIComponent(search);
});
</script>

<?php include '../../includes/footer.php'; ?>
