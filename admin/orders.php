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

// Handle order status updates


// Get all orders with customer details
$stmt = $pdo->query("
    SELECT 
        o.*,
        u.username,
        u.email,
        COUNT(oi.id) as item_count,
        GROUP_CONCAT(CONCAT(p.name, ' (', oi.quantity, ')') SEPARATOR ', ') as items
    FROM orders o
    JOIN users u ON o.user_id = u.id
    LEFT JOIN order_items oi ON o.id = oi.order_id
    LEFT JOIN products p ON oi.product_id = p.id
    GROUP BY o.id
    ORDER BY o.created_at DESC
");
$orders = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Orders</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', sans-serif;
        }

        body {
            background: #f4f6f8;
            min-height: 100vh;
        }

        .container {
            display: flex;
            min-height: 100vh;
        }

        .sidebar {
            width: 250px;
            background: linear-gradient(180deg, hsl(201, 65.40%, 64.90%) 0%, hsl(201, 65.40%, 54.90%) 100%);
            padding: 2rem;
            position: fixed;
            height: 100vh;
            color: white;
            left: 0;
            top: 0;
            z-index: 10;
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

        .main-content {
            flex: 1;
            margin-left: 250px;
            padding: 2rem;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .content-wrapper {
            width: 100%;
            max-width: 1000px;
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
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

        .orders-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 1.5rem;
            width: 100%;
            background: white;
            padding: 1.5rem;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
        }

        .order-card {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 1.5rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
            transition: transform 0.2s;
        }

        .order-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 3px 6px rgba(0, 0, 0, 0.1);
        }

        .order-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-bottom: 1rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.2);
        }

        .order-id {
            font-weight: 600;
            color: #333;
        }

        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 500;
            color: white;
        }

        .status-pending {
            background-color: #ed8936;
        }

        .status-processing {
            background-color: #4299e1;
        }

        .status-shipped {
            background-color: #48bb78;
        }

        .status-delivered {
            background-color: #38a169;
        }

        .status-cancelled {
            background-color: #e53e3e;
        }

        .order-details {
            margin-bottom: 1rem;
        }

        .detail-group {
            margin-bottom: 0.75rem;
        }

        .detail-group h4 {
            color: #666;
            font-size: 0.875rem;
            margin-bottom: 0.25rem;
        }

        .order-date {
            color: rgba(255, 255, 255, 0.8);
            font-size: 0.9rem;
        }

        .items-list {
            background-color: #f8f9fa;
            padding: 1rem;
            border-radius: 5px;
            margin-bottom: 1rem;
            font-size: 0.875rem;
        }

        .order-actions {
            margin-top: 1.5rem;
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
        }

        .btn {
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 4px;
            font-size: 0.875rem;
            cursor: pointer;
            transition: background-color 0.2s;
        }

        .btn-primary {
            background-color: #3182ce;
            color: white;
        }

        .btn-primary:hover {
            background-color: #2c5282;
        }

        .btn-secondary {
            background-color: #718096;
            color: white;
        }

        .btn-secondary:hover {
            background-color: #4a5568;
        }

        .btn:hover {
            background-color: hsl(201, 66.80%, 42.50%);
        }

        @media print {
            .sidebar, .filters, .order-actions {
                display: none;
            }

            .main-content {
                margin-left: 0;
                width: 100%;
            }

            .order-card {
                break-inside: avoid;
                page-break-inside: avoid;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <nav class="sidebar">
            <h2>Admin Panel</h2>
            <div class="nav-links">
                <a href="dashboard.php">
                    <i class="fas fa-home"></i> Dashboard
                </a>
                <a href="products.php">
                    <i class="fas fa-box"></i> Products
                </a>
                <a href="customers.php">
                    <i class="fas fa-users"></i> Customers
                </a>
                <a href="orders.php">
                    <i class="fas fa-shopping-cart"></i> Orders
                </a>
                <a href="categories.php">
                    <i class="fas fa-tags"></i> Categories
                </a>
                <a href="inventory.php">
                    <i class="fas fa-warehouse"></i> Inventory
                </a>
                <a href="../home.php">
                    <i class="fas fa-store"></i> Back to Store
                </a>
                <a href="../logout.php">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </nav>

        <main class="main-content">
            <div class="content-wrapper">
                <div class="page-header">
                    <h1 class="page-title">Manage Orders</h1>
                </div>

                <div class="filters">
                    <input type="text" id="orderSearch" placeholder="Search orders..." class="search-input">
                    <select id="statusFilter" class="filter-select">
                        <option value="">All Statuses</option>
                        <option value="pending">Pending</option>
                        <option value="processing">Processing</option>
                        <option value="shipped">Shipped</option>
                        <option value="delivered">Delivered</option>
                        <option value="cancelled">Cancelled</option>
                    </select>
                </div>

                <div class="orders-grid">
                    <?php foreach ($orders as $order): ?>
                    <div class="order-card">
                        <div class="order-header">
                            <h3>Order #<?= $order['id'] ?></h3>
                            <span class="status-badge status-<?= strtolower($order['order_status']) ?>">
                                <?= ucfirst($order['order_status']) ?>
                            </span>
                        </div>
                        <div class="order-details">
                            <p><strong>Customer:</strong> <?= htmlspecialchars($order['username']) ?></p>
                            <p><strong>Email:</strong> <?= htmlspecialchars($order['email']) ?></p>
                            <p><strong>Date:</strong> <?= date('F j, Y g:i A', strtotime($order['created_at'])) ?></p>
                            <p><strong>Total:</strong> Rs.<?= number_format($order['total_amount'], 2) ?></p>
                        </div>
                        <div class="order-actions">
                            <button class="btn btn-primary" onclick="viewOrderDetails(<?= $order['id'] ?>)">View Details</button>
                            <button class="btn" onclick="printOrder(<?= $order['id'] ?>)">Print</button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </main>
    </div>

    <script>
        function viewOrderDetails(orderId) {
            window.location.href = `order_details.php?id=${orderId}`;
        }

        function printOrder(orderId) {
            // You could either print the current view or redirect to a print-friendly version
            window.print();
        }

        // Search and filter functionality
        const orderSearch = document.getElementById('orderSearch');
        const statusFilter = document.getElementById('statusFilter');
        const orderCards = document.querySelectorAll('.order-card');

        function filterOrders() {
            const searchTerm = orderSearch.value.toLowerCase();
            const status = statusFilter.value.toLowerCase();

            orderCards.forEach(card => {
                const orderText = card.textContent.toLowerCase();
                const orderStatus = card.querySelector('.status-badge').classList.toString().match(/status-([a-z]+)/)?.[1] || '';

                const matchesSearch = orderText.includes(searchTerm);
                const matchesStatus = !status || orderStatus === status;

                card.style.display = matchesSearch && matchesStatus ? '' : 'none';
            });
        }

        orderSearch.addEventListener('input', filterOrders);
        statusFilter.addEventListener('change', filterOrders);
    </script>
</body>
</html>
