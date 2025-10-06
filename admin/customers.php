<?php
session_start();
require_once '../config.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

$stmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

if ($user['role'] !== 'admin') {
    header('Location: ../home.php');
    exit();
}

// Handle customer actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'update_status':
                $stmt = $pdo->prepare("UPDATE users SET status = ? WHERE id = ? AND role != 'admin'");
                $stmt->execute([$_POST['status'], $_POST['user_id']]);
                break;
            
            case 'delete':
                // First, check if customer has any orders
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE user_id = ?");
                $stmt->execute([$_POST['user_id']]);
                $order_count = $stmt->fetchColumn();

                if ($order_count > 0) {
                    // If customer has orders, just deactivate the account
                    $stmt = $pdo->prepare("UPDATE users SET status = 'inactive' WHERE id = ? AND role != 'admin'");
                    $stmt->execute([$_POST['user_id']]);
                } else {
                    // If no orders, can safely delete
                    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ? AND role != 'admin'");
                    $stmt->execute([$_POST['user_id']]);
                }
                break;
        }
    }
}

// Get all customers with their order statistics
$stmt = $pdo->query("
    SELECT 
        u.*,
        COUNT(DISTINCT o.id) as total_orders,
        COALESCE(SUM(o.total_amount), 0) as total_spent,
        MAX(o.created_at) as last_order_date,
        GROUP_CONCAT(DISTINCT c.name) as favorite_categories
    FROM users u
    LEFT JOIN orders o ON u.id = o.user_id
    LEFT JOIN order_items oi ON o.id = oi.order_id
    LEFT JOIN products p ON oi.product_id = p.id
    LEFT JOIN categories c ON p.category_id = c.id
    WHERE u.role = 'user'
    GROUP BY u.id
    ORDER BY u.created_at DESC
");
$customers = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Customers</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: #f5f5f5;
            color: #333;
        }

        .content {
            padding: 2rem;
            height: 100vh;
        }

        .main-content {
            margin-left: 250px;
            padding: 2rem;
            width: calc(100% - 250px);
        }

        .page-header {
            margin-bottom: 2rem;
        }

        .page-header h1 {
            color: hsl(201, 66.80%, 42.50%);
            margin-bottom: 0.5rem;
        }

        .filters {
            display: flex;
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .filter-input {
            padding: 0.75rem;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 0.875rem;
        }

        .customers-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(400px, 1fr));
            gap: 1.5rem;
        }

        .customer-card {
            background: hsl(201, 65.40%, 64.90%);
            padding: 1.5rem;
            border-radius: 10px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            color: white;
        }

        .customer-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.2);
        }

        .customer-name {
            font-size: 1.25rem;
            font-weight: 700;
            color: white;
        }

        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 15px;
            font-size: 0.875rem;
            font-weight: 500;
        }

        .status-active { background-color: #d4edda; color: #155724; }
        .status-inactive { background-color: #f8d7da; color: #721c24; }

        .customer-info h3 {
            margin: 0;
            color: white;
        }

        .info-group {
            margin-bottom: 0.75rem;
        }

        .info-group h4 {
            color: #666;
            font-size: 0.875rem;
            margin-bottom: 0.25rem;
        }

        .customer-stats {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
            margin-top: 1rem;
            padding-top: 1rem;
            border-top: 1px solid rgba(255, 255, 255, 0.2);
        }

        .stat-item h4 {
            color: #666;
            font-size: 0.875rem;
            margin-bottom: 0.25rem;
        }

        .stat-item p {
            font-weight: 700;
            color: hsl(201, 66.80%, 42.50%);
        }

        .customer-actions {
            display: flex;
            gap: 0.5rem;
        }

        .btn {
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 0.875rem;
            background-color: hsl(201, 65.40%, 64.90%);
            color: white;
            text-decoration: none;
        }

        .btn:hover {
            background-color: hsl(201, 66.80%, 42.50%);
        }

        .btn-danger {
            background-color: #dc3545;
        }

        .btn-danger:hover {
            background-color: #c82333;
        }

        .favorite-categories {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            margin-top: 0.5rem;
        }

        .category-tag {
            background-color: #e9ecef;
            padding: 0.25rem 0.5rem;
            border-radius: 15px;
            font-size: 0.75rem;
            color: #495057;
        }

        .nav-links {
            list-style: none;
            padding: 0;
            margin: 0;
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .nav-links a {
            color: white;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.75rem 1rem;
            border-radius: 8px;
            transition: all 0.3s;
            font-weight: 500;
            position: relative;
            overflow: hidden;
        }

        .nav-links a::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            height: 100%;
            width: 0;
            background: rgba(255, 255, 255, 0.1);
            transition: width 0.3s;
        }

        .nav-links a:hover::before {
            width: 100%;
        }

        .nav-links a i {
            font-size: 1.2rem;
            width: 24px;
            text-align: center;
        }

        .nav-links a.active {
            background: rgba(255, 255, 255, 0.1);
            font-weight: 600;
        }

        .sidebar {
            width: 250px;
            background: linear-gradient(180deg, hsl(201, 65.40%, 64.90%) 0%, hsl(201, 65.40%, 54.90%) 100%);
            padding: 1.5rem;
            position: fixed;
            height: 100vh;
            box-shadow: 2px 0 5px rgba(0, 0, 0, 0.1);
            display: flex;
            flex-direction: column;
            gap: 2rem;
        }

        .sidebar h1 {
            color: white;
            margin: 0;
            font-size: 1.5rem;
            padding: 0.5rem;
            border-bottom: 2px solid rgba(255, 255, 255, 0.1);
            text-align: center;
        }

        @media print {
            .sidebar, .filters, .customer-actions {
                display: none;
            }

            .main-content {
                margin-left: 0;
                width: 100%;
            }

            .customer-card {
                break-inside: avoid;
                page-break-inside: avoid;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="sidebar">
            <h1>Admin Dashboard</h1>
            <nav class="nav-links">
                <a href="dashboard.php" class="<?= basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : '' ?>">
                    <i class="fas fa-chart-line"></i> Dashboard
                </a>
                <a href="products.php" class="<?= basename($_SERVER['PHP_SELF']) == 'products.php' ? 'active' : '' ?>">
                    <i class="fas fa-box"></i> Products
                </a> 
                <a href="categories.php" class="<?= basename($_SERVER['PHP_SELF']) == 'categories.php' ? 'active' : '' ?>">
                    <i class="fas fa-tags"></i>Categories
                </a>
                <a href="orders.php" class="<?= basename($_SERVER['PHP_SELF']) == 'orders.php' ? 'active' : '' ?>">
                    <i class="fas fa-shopping-cart"></i> Orders
                </a>
                <a href="customers.php" class="<?= basename($_SERVER['PHP_SELF']) == 'customers.php' ? 'active' : '' ?>">
                    <i class="fas fa-users"></i>Customers
                </a>
                <a href="inventory.php" class="<?= basename($_SERVER['PHP_SELF']) == 'inventory.php' ? 'active' : '' ?>">
                    <i class="fas fa-warehouse"></i> Inventory
                </a>
                <a href="../home.php">
                    <i class="fas fa-store"></i> Back to Store
                </a>
                <a href="../logout.php">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </nav>
        </div>
                    <a href="inventory.php" class="nav-link">📉 Inventory Management</a>
                </li>
                <li class="nav-item">
                    <a href="../logout.php" class="nav-link">🚪 Logout</a>
                </li>
            </ul>
        </nav>

        <main class="main-content">
            <div class="page-header">
                <h1>Manage Customers</h1>
                <p>View and manage customer accounts</p>
            </div>

            <div class="filters">
                <input type="text" id="customerSearch" class="filter-input" placeholder="Search customers...">
                <select id="statusFilter" class="filter-input">
                    <option value="">All Statuses</option>
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                </select>
                <select id="orderFilter" class="filter-input">
                    <option value="">All Customers</option>
                    <option value="with-orders">With Orders</option>
                    <option value="no-orders">No Orders</option>
                </select>
                <button class="btn" onclick="window.print()">Print List</button>
            </div>

            <div class="customers-grid">
                <?php foreach ($customers as $customer): ?>
                <div class="customer-card">
                    <div class="customer-header">
                        <div class="customer-name"><?= htmlspecialchars($customer['username']) ?></div>
                        <span class="status-badge status-<?= $customer['status'] ?? 'active' ?>">
                            <?= ucfirst($customer['status'] ?? 'active') ?>
                        </span>
                    </div>

                    <div class="customer-info">
                        <div class="info-group">
                            <h4>Email</h4>
                            <p><?= htmlspecialchars($customer['email']) ?></p>
                        </div>
                        <div class="info-group">
                            <h4>Member Since</h4>
                            <p><?= date('F j, Y', strtotime($customer['created_at'])) ?></p>
                        </div>
                        <?php if ($customer['favorite_categories']): ?>
                        <div class="info-group">
                            <h4>Favorite Categories</h4>
                            <div class="favorite-categories">
                                <?php foreach (explode(',', $customer['favorite_categories']) as $category): ?>
                                <span class="category-tag"><?= htmlspecialchars($category) ?></span>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>

                    <div class="stats-grid">
                        <div class="stat-item">
                            <h4>Total Orders</h4>
                            <p><?= number_format($customer['total_orders']) ?></p>
                        </div>
                        <div class="stat-item">
                            <h4>Total Spent</h4>
                            <p>Rs.<?= number_format($customer['total_spent'], 2) ?></p>
                        </div>
                        <div class="stat-item">
                            <h4>Last Order</h4>
                            <p><?= $customer['last_order_date'] ? date('M d, Y', strtotime($customer['last_order_date'])) : 'Never' ?></p>
                        </div>
                        <div class="stat-item">
                            <h4>Average Order Value</h4>
                            <p>Rs.<?= $customer['total_orders'] ? number_format($customer['total_spent'] / $customer['total_orders'], 2) : '0.00' ?></p>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </main>
    </div>

    <script>
        function deleteCustomer(userId, orderCount) {
            let message = 'Are you sure you want to delete this customer?';
            if (orderCount > 0) {
                message = `This customer has ${orderCount} orders. The account will be deactivated instead of deleted. Continue?`;
            }
            
            if (confirm(message)) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="user_id" value="${userId}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }

        // Search and filter functionality
        const customerSearch = document.getElementById('customerSearch');
        const statusFilter = document.getElementById('statusFilter');
        const orderFilter = document.getElementById('orderFilter');
        const customerCards = document.querySelectorAll('.customer-card');

        function filterCustomers() {
            const searchTerm = customerSearch.value.toLowerCase();
            const status = statusFilter.value.toLowerCase();
            const orderStatus = orderFilter.value;

            customerCards.forEach(card => {
                const customerText = card.textContent.toLowerCase();
                const customerStatus = card.querySelector('.status-badge').textContent.toLowerCase().trim();
                const orderCount = parseInt(card.querySelector('.stat-item p').textContent);

                let showCard = customerText.includes(searchTerm);

                if (status && customerStatus !== status) {
                    showCard = false;
                }

                if (orderStatus) {
                    switch (orderStatus) {
                        case 'with-orders':
                            if (orderCount === 0) showCard = false;
                            break;
                        case 'no-orders':
                            if (orderCount > 0) showCard = false;
                            break;
                    }
                }

                card.style.display = showCard ? '' : 'none';
            });
        }

        customerSearch.addEventListener('input', filterCustomers);
        statusFilter.addEventListener('change', filterCustomers);
        orderFilter.addEventListener('change', filterCustomers);
    </script>
</body>
</html>
