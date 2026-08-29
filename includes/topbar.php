<div class="top-bar">
    <div class="d-flex align-items-center">
        <button class="btn btn-link text-dark me-3 mobile-toggle d-md-none" onclick="toggleSidebar()" style="display: none;">
            <i class="fas fa-bars fa-lg"></i>
        </button>
        <h5 class="mb-0"><?php echo isset($pageTitle) ? $pageTitle : 'Dashboard'; ?></h5>
    </div>
    
    <div class="d-flex align-items-center gap-3">
        <div class="dropdown">
            <button class="btn btn-light dropdown-toggle d-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown">
                <div class="user-avatar">
                    <?php echo strtoupper(substr($_SESSION['name'] ?? 'U', 0, 1)); ?>
                </div>
                <span class="d-none d-md-inline"><?php echo $_SESSION['name'] ?? 'User'; ?></span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li><span class="dropdown-item-text text-muted"><?php echo ucfirst($_SESSION['role'] ?? 'staff'); ?></span></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item" href="/Dry_clean/modules/auth/profile.php"><i class="fas fa-user me-2"></i>Profile</a></li>
                <li><a class="dropdown-item text-danger" href="/Dry_clean/modules/auth/logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
            </ul>
        </div>
    </div>
</div>
