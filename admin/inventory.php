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

// Handle inventory actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'update_stock':
                $stmt = $pdo->prepare("
                    INSERT INTO inventory_history (product_id, old_stock, new_stock, change_reason)
                    SELECT id, stock, ?, ? FROM products WHERE id = ?
                ");
                $stmt->execute([$_POST['stock'], $_POST['reason'], $_POST['product_id']]);

                $stmt = $pdo->prepare("UPDATE products SET stock = ? WHERE id = ?");
                $stmt->execute([$_POST['stock'], $_POST['product_id']]);
                break;
            
            case 'set_alert':
                $stmt = $pdo->prepare("UPDATE products SET low_stock_alert = ? WHERE id = ?");
                $stmt->execute([$_POST['threshold'], $_POST['product_id']]);
                break;
        }
    }
}

// Get all products with their inventory status
$stmt = $pdo->query("
    SELECT 
        p.*,
        c.name as category_name,
        COALESCE(SUM(oi.quantity), 0) as total_sold,
        MAX(ih.created_at) as last_updated
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    LEFT JOIN order_items oi ON p.id = oi.product_id
    LEFT JOIN inventory_history ih ON p.id = ih.product_id
    GROUP BY p.id
    ORDER BY p.stock ASC
");
$products = $stmt->fetchAll();

// Get low stock products count
$low_stock_count = count(array_filter($products, fn($p) => $p['stock'] <= ($p['low_stock_alert'] ?? 10)));
$out_of_stock_count = count(array_filter($products, fn($p) => $p['stock'] === 0));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory Management</title>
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

        .overview-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .inventory-card {
            background: hsl(201, 65.40%, 64.90%);
            padding: 1.5rem;
            border-radius: 10px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            color: white;
        }

        .detail-label {
            color: rgba(255, 255, 255, 0.8);
            font-size: 0.875rem;
            margin-bottom: 0.25rem;
        }

        .stat-card .number {
            font-size: 1.5rem;
            font-weight: 700;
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

        .inventory-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(400px, 1fr));
            gap: 1.5rem;
        }

        .product-card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            padding: 1.5rem;
        }

        .inventory-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.2);
        }

        .inventory-name {
            font-size: 1.1rem;
            font-weight: 600;
            color: white;
            margin: 0;
        }

        .category-name {
            font-size: 0.875rem;
            color: #666;
        }

        .stock-status {
            padding: 0.25rem 0.75rem;
            border-radius: 15px;
            font-size: 0.875rem;
            font-weight: 500;
        }

        .status-in-stock { background-color: #d4edda; color: #155724; }
        .status-low-stock { background-color: #fff3cd; color: #856404; }
        .status-out-of-stock { background-color: #f8d7da; color: #721c24; }

        .stock-info {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
            background-color: #f8f9fa;
            padding: 1rem;
            border-radius: 5px;
            margin: 1rem 0;
        }

        .info-item h4 {
            color: #666;
            font-size: 0.875rem;
            margin-bottom: 0.25rem;
        }

        .info-item p {
            font-weight: 700;
            color: hsl(201, 66.80%, 42.50%);
        }

        .stock-actions {
            display: flex;
            gap: 0.5rem;
            margin-top: 1rem;
        }

        .btn {
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 0.875rem;
            background-color: hsl(201, 65.40%, 64.90%);
            color: white;
        }

        .btn:hover {
            background-color: hsl(201, 66.80%, 42.50%);
        }

        .stock-input {
            width: 100px;
            padding: 0.5rem;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 0.875rem;
            text-align: center;
        }

        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            align-items: center;
            justify-content: center;
        }

        .modal.active {
            display: flex;
        }

        .modal-content {
            background: white;
            padding: 2rem;
            border-radius: 10px;
            width: 100%;
            max-width: 500px;
        }

        .form-group {
            margin-bottom: 1rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: #666;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 0.5rem;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 0.875rem;
        }

        @media print {
            .sidebar, .filters, .stock-actions {
                display: none;
            }

            .main-content {
                margin-left: 0;
                width: 100%;
            }

            .product-card {
                break-inside: avoid;
                page-break-inside: avoid;
            }
        }

        .nav-links {
            list-style: none;
            padding: 0;
            margin: 0;
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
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

        .sidebar h1 {
            color: white;
            margin: 0;
            font-size: 1.5rem;
            padding: 0.5rem;
            border-bottom: 2px solid rgba(255, 255, 255, 0.1);
            text-align: center;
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
                    <i class="fas fa-box"></i>Products
                </a>
                <a href="categories.php" class="<?= basename($_SERVER['PHP_SELF']) == 'categories.php' ? 'active' : '' ?>">
                    <i class="fas fa-tags"></i>Categories
                </a>
                <a href="orders.php" class="<?= basename($_SERVER['PHP_SELF']) == 'orders.php' ? 'active' : '' ?>">
                    <i class="fas fa-shopping-cart"></i>Orders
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
                <li class="nav-item">
                    <a href="inventory.php" class="nav-link">📉 Inventory Management</a>
                </li>
                <li class="nav-item">
                    <a href="../logout.php" class="nav-link">🚪 Logout</a>
                </li>
            </ul>
        </nav>

        <main class="main-content">
            <div class="page-header">
                <h1>Inventory Management</h1>
                <p>Monitor and manage product stock levels</p>
            </div>

            <div class="overview-grid">
                <div class="stat-card">
                    <h3>Total Products</h3>
                    <div class="number"><?= count($products) ?></div>
                </div>
                <div class="stat-card">
                    <h3>Low Stock Items</h3>
                    <div class="number"><?= $low_stock_count ?></div>
                </div>
                <div class="stat-card">
                    <h3>Out of Stock</h3>
                    <div class="number"><?= $out_of_stock_count ?></div>
                </div>
            </div>

            <div class="filters">
                <input type="text" id="productSearch" class="filter-input" placeholder="Search products...">
                <select id="categoryFilter" class="filter-input">
                    <option value="">All Categories</option>
                    <?php
                    $categories = array_unique(array_column($products, 'category_name'));
                    foreach ($categories as $category) {
                        if ($category) {
                            echo "<option value=\"" . htmlspecialchars($category) . "\">" . htmlspecialchars($category) . "</option>";
                        }
                    }
                    ?>
                </select>
                <select id="stockFilter" class="filter-input">
                    <option value="">All Stock Levels</option>
                    <option value="in-stock">In Stock</option>
                    <option value="low-stock">Low Stock</option>
                    <option value="out-of-stock">Out of Stock</option>
                </select>
                <button class="btn" onclick="window.print()">Print Inventory</button>
            </div>

            <div class="inventory-grid">
                <?php foreach ($products as $product): ?>
                <div class="product-card">
                    <div class="product-header">
                        <div>
                            <div class="product-name"><?= htmlspecialchars($product['name']) ?></div>
                            <div class="category-name"><?= htmlspecialchars($product['category_name']) ?></div>
                        </div>
                        <?php
                        $status = 'in-stock';
                        if ($product['stock'] === 0) {
                            $status = 'out-of-stock';
                        } elseif ($product['stock'] <= ($product['low_stock_alert'] ?? 10)) {
                            $status = 'low-stock';
                        }
                        ?>
                        <span class="stock-status status-<?= $status ?>">
                            <?= ucwords(str_replace('-', ' ', $status)) ?>
                        </span>
                    </div>

                    <div class="stock-info">
                        <div class="info-item">
                            <h4>Current Stock</h4>
                            <p><?= $product['stock'] ?> units</p>
                        </div>
                        <div class="info-item">
                            <h4>Low Stock Alert</h4>
                            <p><?= $product['low_stock_alert'] ?? 10 ?> units</p>
                        </div>
                        <div class="info-item">
                            <h4>Total Sold</h4>
                            <p><?= $product['total_sold'] ?> units</p>
                        </div>
                        <div class="info-item">
                            <h4>Last Updated</h4>
                            <p><?= $product['last_updated'] ? date('M d, Y', strtotime($product['last_updated'])) : 'Never' ?></p>
                        </div>
                    </div>

                    <div class="stock-actions">
                        <input type="number" class="stock-input" value="<?= $product['stock'] ?>" 
                               min="0" id="stock_<?= $product['id'] ?>">
                        <button class="btn" onclick="updateStock(<?= $product['id'] ?>)">Update Stock</button>
                        <button class="btn" onclick="setAlertThreshold(<?= $product['id'] ?>)">Set Alert</button>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </main>
    </div>

    <!-- Stock Update Modal -->
    <div id="updateModal" class="modal">
        <div class="modal-content">
            <h2>Update Stock</h2>
            <form action="" method="POST">
                <input type="hidden" name="action" value="update_stock">
                <input type="hidden" name="product_id" id="update_product_id">
                <div class="form-group">
                    <label for="stock">New Stock Level</label>
                    <input type="number" id="update_stock" name="stock" min="0" required>
                </div>
                <div class="form-group">
                    <label for="reason">Reason for Change</label>
                    <select name="reason" id="reason" required>
                        <option value="restock">Restock</option>
                        <option value="adjustment">Inventory Adjustment</option>
                        <option value="damage">Damaged/Lost</option>
                        <option value="return">Customer Return</option>
                    </select>
                </div>
                <div class="form-group">
                    <button type="submit" class="btn">Update Stock</button>
                    <button type="button" class="btn" onclick="hideModal('updateModal')" style="background-color: #6c757d;">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Alert Threshold Modal -->
    <div id="alertModal" class="modal">
        <div class="modal-content">
            <h2>Set Low Stock Alert</h2>
            <form action="" method="POST">
                <input type="hidden" name="action" value="set_alert">
                <input type="hidden" name="product_id" id="alert_product_id">
                <div class="form-group">
                    <label for="threshold">Alert Threshold (units)</label>
                    <input type="number" id="threshold" name="threshold" min="0" required>
                </div>
                <div class="form-group">
                    <button type="submit" class="btn">Set Threshold</button>
                    <button type="button" class="btn" onclick="hideModal('alertModal')" style="background-color: #6c757d;">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function updateStock(productId) {
            document.getElementById('update_product_id').value = productId;
            document.getElementById('update_stock').value = document.getElementById(`stock_${productId}`).value;
            document.getElementById('updateModal').classList.add('active');
        }

        function setAlertThreshold(productId) {
            document.getElementById('alert_product_id').value = productId;
            document.getElementById('alertModal').classList.add('active');
        }

        function hideModal(modalId) {
            document.getElementById(modalId).classList.remove('active');
        }

        function viewHistory(productId) {
            window.location.href = `inventory_history.php?id=${productId}`;
        }

        // Search and filter functionality
        const productSearch = document.getElementById('productSearch');
        const categoryFilter = document.getElementById('categoryFilter');
        const stockFilter = document.getElementById('stockFilter');
        const productCards = document.querySelectorAll('.product-card');

        function filterProducts() {
            const searchTerm = productSearch.value.toLowerCase();
            const category = categoryFilter.value.toLowerCase();
            const stockLevel = stockFilter.value;

            productCards.forEach(card => {
                const name = card.querySelector('.product-name').textContent.toLowerCase();
                const productCategory = card.querySelector('.category-name').textContent.toLowerCase();
                const status = card.querySelector('.stock-status').textContent.toLowerCase();

                let showCard = name.includes(searchTerm);

                if (category && !productCategory.includes(category)) {
                    showCard = false;
                }

                if (stockLevel && !status.includes(stockLevel)) {
                    showCard = false;
                }

                card.style.display = showCard ? '' : 'none';
            });
        }

        productSearch.addEventListener('input', filterProducts);
        categoryFilter.addEventListener('change', filterProducts);
        stockFilter.addEventListener('change', filterProducts);
    </script>
</body>
</html>
