<?php
$current_page = basename($_SERVER['PHP_SELF']);
?>
<nav class="sidebar">
    <h1>Admin Panel</h1>
    <nav class="nav-links">
        <a href="dashboard.php" class="<?= $current_page == 'dashboard.php' ? 'active' : '' ?>">
            <i class="fas fa-chart-line"></i> Dashboard
        </a>
        <a href="products.php" class="<?= $current_page == 'products.php' ? 'active' : '' ?>">
            <i class="fas fa-box"></i> Products
        </a>
        <a href="categories.php" class="<?= $current_page == 'categories.php' ? 'active' : '' ?>">
            <i class="fas fa-tags"></i> Categories
        </a>
        <a href="orders.php" class="<?= $current_page == 'orders.php' ? 'active' : '' ?>">
            <i class="fas fa-shopping-cart"></i> Orders
        </a>
        <a href="customers.php" class="<?= $current_page == 'customers.php' ? 'active' : '' ?>">
            <i class="fas fa-users"></i> Customers
        </a>
        <a href="inventory.php" class="<?= $current_page == 'inventory.php' ? 'active' : '' ?>">
            <i class="fas fa-warehouse"></i> Inventory
        </a>
        <a href="../home.php">
            <i class="fas fa-store"></i> Back to Store
        </a>
        <a href="../logout.php">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a>
    </nav>
</nav>
