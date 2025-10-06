<?php
session_start();
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Handle cart actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        $product_id = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
        
        switch ($_POST['action']) {
            case 'add':
                $quantity = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 1;
                // Check if product already in cart
                $stmt = $pdo->prepare("SELECT id, quantity FROM cart WHERE user_id = ? AND product_id = ?");
                $stmt->execute([$_SESSION['user_id'], $product_id]);
                $existing_item = $stmt->fetch();

                if ($existing_item) {
                    // Update quantity
                    $stmt = $pdo->prepare("UPDATE cart SET quantity = quantity + ? WHERE id = ?");
                    $stmt->execute([$quantity, $existing_item['id']]);
                } else {
                    // Add new item
                    $stmt = $pdo->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)");
                    $stmt->execute([$_SESSION['user_id'], $product_id, $quantity]);
                }
                break;

            case 'update':
                $quantity = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 1;
                if ($quantity > 0) {
                    $stmt = $pdo->prepare("UPDATE cart SET quantity = ? WHERE user_id = ? AND product_id = ?");
                    $stmt->execute([$quantity, $_SESSION['user_id'], $product_id]);
                }
                break;

            case 'remove':
                $stmt = $pdo->prepare("DELETE FROM cart WHERE user_id = ? AND product_id = ?");
                $stmt->execute([$_SESSION['user_id'], $product_id]);
                break;
        }

        // If AJAX request, return JSON response
        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
            // Get updated cart total
            $stmt = $pdo->prepare("SELECT SUM(c.quantity * p.price) as total FROM cart c JOIN products p ON c.product_id = p.id WHERE c.user_id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $total = $stmt->fetch()['total'] ?? 0;
            
            echo json_encode(['success' => true, 'total' => number_format($total, 2)]);
            exit;
        }
        
        // Redirect back to cart page
        header('Location: cart.php');
        exit;
    }
}

// Get cart items
$stmt = $pdo->prepare("
    SELECT c.*, p.name, p.price, p.image_url, p.stock 
    FROM cart c 
    JOIN products p ON c.product_id = p.id 
    WHERE c.user_id = ?
    ORDER BY c.created_at DESC
");
$stmt->execute([$_SESSION['user_id']]);
$cart_items = $stmt->fetchAll();

// Calculate total
$total = 0;
foreach ($cart_items as $item) {
    $total += $item['price'] * $item['quantity'];
}

// Get user's orders
if (isset($_SESSION['user_id'])) {
    $stmt = $pdo->prepare("
        SELECT 
            o.*,
            GROUP_CONCAT(CONCAT(oi.quantity, 'x ', p.name) SEPARATOR ', ') as items
        FROM orders o
        JOIN order_items oi ON o.id = oi.order_id
        JOIN products p ON oi.product_id = p.id
        WHERE o.user_id = ?
        GROUP BY o.id
        ORDER BY o.created_at DESC
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $orders = $stmt->fetchAll();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shopping Cart - FurnitureHome</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Roboto:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        /* Reuse existing styles from home.php */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Roboto', sans-serif;
            line-height: 1.6;
            color: #333;
            padding-top: 80px;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem;
        }

        .cart-title {
            font-family: 'Playfair Display', serif;
            font-size: 2.5rem;
            margin-bottom: 2rem;
            text-align: center;
        }

        .cart-empty {
            text-align: center;
            padding: 3rem;
            font-size: 1.2rem;
            color: #666;
        }

        .cart-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 2rem;
        }

        .cart-table th,
        .cart-table td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }

        .cart-table th {
            background-color: #f9f9f9;
            font-weight: 500;
        }

        .product-img {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 4px;
        }

        .quantity-input {
            width: 60px;
            padding: 0.5rem;
            border: 1px solid #ddd;
            border-radius: 4px;
            text-align: center;
        }

        .remove-btn {
            background: none;
            border: none;
            color: #dc3545;
            cursor: pointer;
            padding: 0.5rem;
        }

        .remove-btn:hover {
            text-decoration: underline;
        }

        .cart-summary {
            background-color: #f9f9f9;
            padding: 2rem;
            border-radius: 8px;
            margin-top: 2rem;
        }

        .cart-total {
            font-size: 1.5rem;
            margin-bottom: 1rem;
            text-align: right;
        }

        .checkout-btn {
            display: block;
            width: 100%;
            padding: 1rem;
            background-color: #4a90e2;
            color: white;
            text-align: center;
            text-decoration: none;
            border-radius: 4px;
            font-weight: 500;
            margin-top: 1rem;
        }

        .checkout-btn:hover {
            background-color: #357abd;
        }

        .continue-shopping {
            display: inline-block;
            margin-top: 1rem;
            color: #4a90e2;
            text-decoration: none;
        }

        .continue-shopping:hover {
            text-decoration: underline;
        }

        .page-tabs {
            display: flex;
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .tab-btn {
            padding: 0.75rem 1.5rem;
            border: none;
            background: #e2e8f0;
            color: #4a5568;
            font-weight: 600;
            border-radius: 0.5rem;
            cursor: pointer;
            transition: all 0.2s;
        }

        .tab-btn.active {
            background: #4a90e2;
            color: white;
        }

        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
        }

        .orders-grid {
            display: grid;
            gap: 1.5rem;
        }

        .order-card {
            background: white;
            border-radius: 8px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            padding: 1.5rem;
        }

        .order-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid #e2e8f0;
        }

        .order-id {
            font-weight: 600;
            color: #2d3748;
        }

        .order-date {
            color: #718096;
            font-size: 0.875rem;
        }

        .status-badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 9999px;
            font-size: 0.875rem;
            font-weight: 500;
            color: white;
        }

        .status-pending { background-color: #ecc94b; }
        .status-processing { background-color: #4299e1; }
        .status-shipped { background-color: #48bb78; }
        .status-delivered { background-color: #38a169; }
        .status-cancelled { background-color: #e53e3e; }

        .order-items {
            margin: 1rem 0;
            color: #4a5568;
        }

        .order-total {
            font-weight: 600;
            color: #2d3748;
            text-align: right;
        }

        .timeline {
            margin-top: 1rem;
            padding-top: 1rem;
            border-top: 1px solid #e2e8f0;
        }

        .timeline-item {
            display: flex;
            align-items: center;
            color: #4a5568;
            font-size: 0.875rem;
        }

        .timeline-item i {
            margin-right: 0.5rem;
            color: #4a90e2;
        }

        .timeline-date {
            margin-left: auto;
            color: #718096;
        }

        .empty-orders {
            text-align: center;
            padding: 3rem;
            background: white;
            border-radius: 8px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        }

        .empty-orders i {
            font-size: 3rem;
            color: #a0aec0;
            margin-bottom: 1rem;
        }
    </style>
    <script>
    function showTab(tabName) {
        // Hide all tabs
        document.querySelectorAll('.tab-content').forEach(tab => {
            tab.classList.remove('active');
        });
        document.querySelectorAll('.tab-btn').forEach(btn => {
            btn.classList.remove('active');
        });

        // Show selected tab
        document.getElementById(tabName + '-tab').classList.add('active');
        document.querySelector(`[onclick="showTab('${tabName}')"]`).classList.add('active');
    }
    </script>
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <div class="container">
        <div class="page-tabs">
            <button class="tab-btn active" onclick="showTab('cart')">Shopping Cart</button>
            <?php if (isset($_SESSION['user_id'])): ?>
            <button class="tab-btn" onclick="showTab('orders')">My Orders</button>
            <?php endif; ?>
        </div>
        </div>

        <div id="cart-tab" class="tab-content active">
        <h1 class="cart-title">Shopping Cart</h1>

        <?php if (empty($cart_items)): ?>
            <div class="cart-empty">
                <p>Your cart is empty</p>
                <a href="home.php" class="continue-shopping">Continue Shopping</a>
            </div>
        <?php else: ?>
            <table class="cart-table">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Price</th>
                        <th>Quantity</th>
                        <th>Total</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($cart_items as $item): ?>
                        <tr>
                            <td>
                                <div style="display: flex; align-items: center; gap: 1rem;">
                                    <?php if (!empty($item['image_url'])): ?>
                                        <img src="/project/furniturehome/<?= htmlspecialchars($item['image_url']) ?>" alt="<?= htmlspecialchars($item['name']) ?>" class="product-img">
                                    <?php endif; ?>
                                    <div>
                                        <h3><?= htmlspecialchars($item['name']) ?></h3>
                                    </div>
                                </div>
                            </td>
                            <td>Rs.<?= number_format($item['price'], 2) ?></td>
                            <td>
                                <form method="post" style="display: flex; align-items: center; gap: 0.5rem;">
                                    <input type="hidden" name="action" value="update">
                                    <input type="hidden" name="product_id" value="<?= $item['product_id'] ?>">
                                    <input type="number" name="quantity" value="<?= $item['quantity'] ?>" min="1" max="<?= $item['stock'] ?>" class="quantity-input">
                                    <button type="submit" style="display: none;">Update</button>
                                </form>
                            </td>
                            <td>Rs.<?= number_format($item['price'] * $item['quantity'], 2) ?></td>
                            <td>
                                <form method="post" style="display: inline;">
                                    <input type="hidden" name="action" value="remove">
                                    <input type="hidden" name="product_id" value="<?= $item['product_id'] ?>">
                                    <button type="submit" class="remove-btn">Remove</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <div class="cart-summary">
                <div class="cart-total">
                    Total: Rs.<?= number_format($total, 2) ?>
                </div>
                <a href="checkout.php" class="checkout-btn">Proceed to Checkout</a>
            </div>
        <?php endif; ?>
    </div>

    <?php if (isset($_SESSION['user_id'])): ?>
    <div id="orders-tab" class="tab-content">
        <h2>My Orders</h2>
        <?php if (empty($orders)): ?>
            <div class="empty-orders">
                <i class="fas fa-shopping-bag"></i>
                <p>You haven't placed any orders yet.</p>
            </div>
        <?php else: ?>
            <div class="orders-grid">
                <?php foreach ($orders as $order): ?>
                    <div class="order-card">
                        <div class="order-header">
                            <div>
                                <div class="order-id">Order #<?= str_pad($order['id'], 8, '0', STR_PAD_LEFT) ?></div>
                                <div class="order-date">Placed on <?= date('F j, Y', strtotime($order['created_at'])) ?></div>
                            </div>
                            <span class="status-badge status-<?= strtolower($order['order_status']) ?>">
                                <?= ucfirst($order['order_status']) ?>
                            </span>
                        </div>

                        <div class="order-items">
                            <strong>Items:</strong> <?= htmlspecialchars($order['items']) ?>
                        </div>

                        <div class="order-total">
                            Total: Rs.<?= number_format($order['total_amount'], 2) ?>
                        </div>

                        <div class="timeline">
                            <div class="timeline-item">
                                <i class="fas fa-circle"></i>
                                <span><?= ucfirst($order['order_status']) ?></span>
                                <span class="timeline-date">
                                    <?= date('M j, Y g:i A', strtotime($order['created_at'])) ?>
                                </span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <script>
        // Auto-update quantities when changed
        document.querySelectorAll('.quantity-input').forEach(input => {
            input.addEventListener('change', function() {
                this.closest('form').submit();
            });
        });
    </script>
</body>
</html>
