<nav class="sidebar">
    <div class="brand">
        <i class="fas fa-tshirt fa-2x" style="color: #60a5fa;"></i>
        <h4>DryClean Pro</h4>
        <span>Management System</span>
    </div>
    
    <ul class="nav flex-column">
        <li class="nav-item">
            <a href="/Dry_clean/index.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>">
                <i class="fas fa-home"></i>
                <span>Dashboard</span>
            </a>
        </li>
        
        <li class="section-title">Management</li>
        
        <li class="nav-item">
            <a href="/Dry_clean/modules/customers/index.php" class="nav-link <?php echo strpos($_SERVER['PHP_SELF'], '/customers') !== false && strpos($_SERVER['PHP_SELF'], 'online') === false ? 'active' : ''; ?>">
                <i class="fas fa-users"></i>
                <span>Walk-in Customers</span>
            </a>
        </li>
        
        <?php if (isAdmin()): ?>
        <li class="nav-item">
            <a href="/Dry_clean/modules/customers/online-customers.php" class="nav-link <?php echo strpos($_SERVER['PHP_SELF'], 'online-customers') !== false ? 'active' : ''; ?>">
                <i class="fas fa-user-friends"></i>
                <span>Online Customers</span>
            </a>
        </li>
        <?php endif; ?>
        
        <li class="nav-item">
            <a href="/Dry_clean/modules/orders/index.php" class="nav-link <?php echo strpos($_SERVER['PHP_SELF'], '/orders') !== false ? 'active' : ''; ?>">
                <i class="fas fa-shopping-cart"></i>
                <span>Orders</span>
            </a>
        </li>
        
        <li class="nav-item">
            <a href="/Dry_clean/modules/payments/index.php" class="nav-link <?php echo strpos($_SERVER['PHP_SELF'], '/payments') !== false ? 'active' : ''; ?>">
                <i class="fas fa-money-bill-wave"></i>
                <span>Payments</span>
            </a>
        </li>
        
        <li class="nav-item">
            <a href="/Dry_clean/modules/services/index.php" class="nav-link <?php echo strpos($_SERVER['PHP_SELF'], '/services') !== false ? 'active' : ''; ?>">
                <i class="fas fa-concierge-bell"></i>
                <span>Services</span>
            </a>
        </li>
        
        <li class="section-title">Reports</li>
        
        <li class="nav-item">
            <a href="/Dry_clean/modules/reports/index.php" class="nav-link <?php echo strpos($_SERVER['PHP_SELF'], '/reports') !== false ? 'active' : ''; ?>">
                <i class="fas fa-chart-bar"></i>
                <span>Reports</span>
            </a>
        </li>
        
        <?php if (isAdmin()): ?>
        <li class="section-title">Administration</li>
        
        <li class="nav-item">
            <a href="/Dry_clean/modules/users/index.php" class="nav-link <?php echo strpos($_SERVER['PHP_SELF'], '/users') !== false ? 'active' : ''; ?>">
                <i class="fas fa-user-cog"></i>
                <span>User Management</span>
            </a>
        </li>
        
        <li class="nav-item">
            <a href="/Dry_clean/modules/blog/index.php" class="nav-link <?php echo strpos($_SERVER['PHP_SELF'], '/blog') !== false ? 'active' : ''; ?>">
                <i class="fas fa-blog"></i>
                <span>Blog</span>
            </a>
        </li>
        <?php endif; ?>
        
        <li class="nav-item mt-3">
            <a href="/Dry_clean/modules/auth/logout.php" class="nav-link text-danger">
                <i class="fas fa-sign-out-alt"></i>
                <span>Logout</span>
            </a>
        </li>
    </ul>
</nav>
