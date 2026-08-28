<?php
require_once '../../config/database.php';
requireLogin();

$pageTitle = 'Customers';

$search = sanitize($_GET['search'] ?? '');
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$perPage = 10;
$offset = ($page - 1) * $perPage;

$whereClause = '';
$params = [];
if (!empty($search)) {
    $whereClause = "WHERE name LIKE ? OR phone LIKE ?";
    $searchTerm = "%$search%";
    $params = [$searchTerm, $searchTerm];
}

$totalResult = $conn->prepare("SELECT COUNT(*) as count FROM customers $whereClause");
if (!empty($params)) {
    $totalResult->bind_param("ss", ...$params);
}
$totalResult->execute();
$totalCustomers = $totalResult->get_result()->fetch_assoc()['count'];
$totalPages = ceil($totalCustomers / $perPage);
$totalResult->close();

$query = "SELECT * FROM customers $whereClause ORDER BY created_at DESC LIMIT $perPage OFFSET $offset";
$customers = $conn->prepare($query);
if (!empty($params)) {
    $customers->bind_param("ss", ...$params);
}
$customers->execute();
$result = $customers->get_result();
$customers->close();

include '../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <a href="create.php" class="btn btn-primary">
            <i class="fas fa-plus me-2"></i>Add Customer
        </a>
    </div>
    <div class="search-box">
        <i class="fas fa-search"></i>
        <input type="text" class="form-control" id="searchInput" placeholder="Search customers..." value="<?php echo htmlspecialchars($search); ?>">
    </div>
</div>

<div class="card">
    <div class="card-body">
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <div class="table-responsive">
            <table class="table" id="customersTable">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Phone</th>
                        <th>Address</th>
                        <th>Orders</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result->num_rows > 0): ?>
                        <?php while ($customer = $result->fetch_assoc()): ?>
                            <?php 
                            $orderCount = $conn->prepare("SELECT COUNT(*) as count FROM orders WHERE customer_id = ?");
                            $orderCount->bind_param("i", $customer['id']);
                            $orderCount->execute();
                            $count = $orderCount->get_result()->fetch_assoc()['count'];
                            $orderCount->close();
                            ?>
                            <tr>
                                <td>#<?php echo $customer['id']; ?></td>
                                <td>
                                    <strong><?php echo $customer['name']; ?></strong>
                                </td>
                                <td><?php echo $customer['phone']; ?></td>
                                <td><?php echo $customer['address'] ?? '-'; ?></td>
                                <td><span class="badge bg-primary"><?php echo $count; ?></span></td>
                                <td>
                                    <a href="view.php?id=<?php echo $customer['id']; ?>" class="btn btn-sm btn-outline-primary" data-bs-toggle="tooltip" title="View">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="edit.php?id=<?php echo $customer['id']; ?>" class="btn btn-sm btn-outline-secondary" data-bs-toggle="tooltip" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="delete.php?id=<?php echo $customer['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Are you sure you want to delete this customer?')" data-bs-toggle="tooltip" title="Delete">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center">No customers found</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <?php if ($totalPages > 1): ?>
            <nav>
                <ul class="pagination justify-content-center">
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                            <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>"><?php echo $i; ?></a>
                        </li>
                    <?php endfor; ?>
                </ul>
            </nav>
        <?php endif; ?>
    </div>
</div>

<script>
document.getElementById('searchInput').addEventListener('input', function() {
    const search = this.value;
    window.location.href = 'index.php?search=' + encodeURIComponent(search);
});
</script>

<?php include '../../includes/footer.php'; ?>
