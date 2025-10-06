<?php
session_start();
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Get order details
if (!isset($_GET['order_id'])) {
    header('Location: home.php');
    exit();
}

$order_id = $_GET['order_id'];

// Get order information
$stmt = $pdo->prepare("
    SELECT o.*, u.email 
    FROM orders o 
    JOIN users u ON o.user_id = u.id 
    WHERE o.id = ? AND o.user_id = ?
");
$stmt->execute([$order_id, $_SESSION['user_id']]);
$order = $stmt->fetch();

if (!$order) {
    header('Location: home.php');
    exit();
}

// Get order items
$stmt = $pdo->prepare("
    SELECT oi.*, p.name, p.image_url 
    FROM order_items oi 
    JOIN products p ON oi.product_id = p.id 
    WHERE oi.order_id = ?
");
$stmt->execute([$order_id]);
$order_items = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Confirmation - FurnitureHome</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Roboto:wght@300;400;500&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Roboto', sans-serif;
            line-height: 1.6;
            color: #333;
            background-color: #f5f5f5;
            padding-top: 2rem;
        }

        .container {
            max-width: 800px;
            margin: 0 auto;
            padding: 0 1rem;
        }

        .confirmation-card {
            background: white;
            padding: 2rem;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            margin-bottom: 2rem;
        }

        .success-message {
            text-align: center;
            margin-bottom: 2rem;
        }

        .success-icon {
            color: #28a745;
            font-size: 4rem;
            margin-bottom: 1rem;
        }

        h1, h2 {
            font-family: 'Playfair Display', serif;
            margin-bottom: 1.5rem;
            color: #2c3e50;
        }

        .order-details {
            margin-bottom: 2rem;
        }

        .detail-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.5rem;
            padding: 0.5rem 0;
            border-bottom: 1px solid #eee;
        }

        .order-items {
            margin-top: 2rem;
        }

        .order-item {
            display: flex;
            gap: 1rem;
            margin-bottom: 1rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid #eee;
        }

        .item-image {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 4px;
        }

        .item-details {
            flex: 1;
        }

        .continue-shopping {
            display: inline-block;
            padding: 0.75rem 1.5rem;
            background-color: #4a90e2;
            color: white;
            text-decoration: none;
            border-radius: 4px;
            margin-top: 1rem;
        }

        .continue-shopping:hover {
            background-color: #357abd;
        }

        .payment-status {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 4px;
            font-weight: 500;
            text-transform: capitalize;
        }

        .payment-status.pending {
            background-color: #ffeeba;
            color: #856404;
        }

        .payment-status.paid {
            background-color: #d4edda;
            color: #155724;
        }

        .payment-status.failed {
            background-color: #f8d7da;
            color: #721c24;
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <div class="container">
        <div class="confirmation-card">
            <div class="success-message">
                <div class="success-icon">✓</div>
                <h1>Order Confirmed!</h1>
                <p>Thank you for your order. We'll send you an email confirmation shortly.</p>
            </div>

            <div class="order-details">
                <h2>Order Details</h2>
                <div class="detail-row">
                    <span>Order Number:</span>
                    <span>#<?= str_pad($order['id'], 8, '0', STR_PAD_LEFT) ?></span>
                </div>
                <div class="detail-row">
                    <span>Order Date:</span>
                    <span><?= date('F j, Y', strtotime($order['created_at'])) ?></span>
                </div>
                <div class="detail-row">
                    <span>Payment Method:</span>
                    <span><?= ucwords(str_replace('_', ' ', $order['payment_method'])) ?></span>
                </div>
                <div class="detail-row">
                    <span>Payment Status:</span>
                    <span class="payment-status <?= $order['payment_status'] ?>">
                        <?= ucfirst($order['payment_status']) ?>
                    </span>
                </div>
                <div class="detail-row">
                    <span>Shipping Address:</span>
                    <span><?= nl2br(htmlspecialchars($order['shipping_address'])) ?></span>
                </div>
            </div>

            <div class="order-items">
                <h2>Order Items</h2>
                <?php foreach ($order_items as $item): ?>
                    <div class="order-item">
                        <?php if (!empty($item['image_url'])): ?>
                            <img src="<?= htmlspecialchars($item['image_url']) ?>" alt="<?= htmlspecialchars($item['name']) ?>" class="item-image">
                        <?php endif; ?>
                        <div class="item-details">
                            <h3><?= htmlspecialchars($item['name']) ?></h3>
                            <p>Quantity: <?= $item['quantity'] ?></p>
                            <p>Price: Rs.<?= number_format($item['price'], 2) ?></p>
                            <p>Total: Rs.<?= number_format($item['price'] * $item['quantity'], 2) ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>

                <div class="detail-row">
                    <strong>Total Amount:</strong>
                    <strong>Rs.<?= number_format($order['total_amount'], 2) ?></strong>
                </div>
            </div>

            <a href="home.php" class="continue-shopping">Continue Shopping</a>
        </div>
    </div>
</body>
</html>
