<?php
session_start();
require_once '../config.php';

// Get order ID from URL
if (!isset($_GET['id'])) {
    header('Location: orders.php');
    exit();
}

$order_id = $_GET['id'];

// Get order details with user information
$stmt = $pdo->prepare("
    SELECT 
        o.*,
        u.username,
        u.email,
        u.phone,
        u.created_at as user_created_at
    FROM orders o
    JOIN users u ON o.user_id = u.id
    WHERE o.id = ?
");
$stmt->execute([$order_id]);
$order = $stmt->fetch();

if (!$order) {
    header('Location: orders.php');
    exit();
}

// Get order items
$stmt = $pdo->prepare("
    SELECT 
        oi.*,
        p.name as product_name,
        p.image_url
    FROM order_items oi
    JOIN products p ON oi.product_id = p.id
    WHERE oi.order_id = ?
");
$stmt->execute([$order_id]);
$order_items = $stmt->fetchAll();

// Calculate order summary
$total_items = array_sum(array_column($order_items, 'quantity'));
$subtotal = array_sum(array_map(function($item) {
    return $item['price'] * $item['quantity'];
}, $order_items));
?>
<?php require_once 'includes/header.php'; ?>
    <style>

        .card h2 {
            color: #2d3748;
            font-size: 1.25rem;
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid #e2e8f0;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
        }

        .info-item {
            margin-bottom: 0.75rem;
        }

        .info-label {
            font-size: 0.875rem;
            color: #718096;
            margin-bottom: 0.25rem;
        }

        .info-value {
            font-weight: 500;
            color: #2d3748;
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

        /* Payment status colors */
        .status-pending { background-color: #ed8936; }
        .status-paid { background-color: #48bb78; }
        .status-failed { background-color: #e53e3e; }
        .status-refunded { background-color: #805ad5; }

        .items-list {
            list-style: none;
        }

        .item-card {
            display: flex;
            gap: 1rem;
            padding: 1rem;
            border: 1px solid #e2e8f0;
            border-radius: 4px;
            margin-bottom: 1rem;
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

        .item-name {
            font-weight: 600;
            color: #2d3748;
            margin-bottom: 0.25rem;
        }

        .item-meta {
            font-size: 0.875rem;
            color: #718096;
        }

        .item-price {
            text-align: right;
            font-weight: 500;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.5rem;
            padding: 0.5rem 0;
            border-bottom: 1px solid #e2e8f0;
        }

        .summary-row:last-child {
            border-bottom: none;
            font-weight: 600;
            font-size: 1.125rem;
            margin-top: 1rem;
        }

        .address-box {
            background-color: #f8fafc;
            padding: 1rem;
            border-radius: 4px;
            margin-top: 0.5rem;
        }

        .timeline {
            list-style: none;
            position: relative;
            padding-left: 2rem;
        }

        .timeline::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 2px;
            background-color: #e2e8f0;
        }

        .timeline-item {
            position: relative;
            padding-bottom: 1.5rem;
        }

        .timeline-item::before {
            content: '';
            position: absolute;
            left: -2rem;
            top: 0.25rem;
            width: 1rem;
            height: 1rem;
            border-radius: 50%;
            background-color: #4a90e2;
            border: 2px solid white;
        }

        .timeline-date {
            font-size: 0.875rem;
            color: #718096;
        }

        .update-status {
            margin-top: 1rem;
            padding-top: 1rem;
            border-top: 1px solid #e2e8f0;
        }

        .status-select {
            width: 100%;
            padding: 0.5rem;
            border: 1px solid #e2e8f0;
            border-radius: 4px;
            margin-bottom: 0.5rem;
        }

        .update-btn {
            width: 100%;
            padding: 0.75rem;
            background-color: #4a90e2;
            color: white;
            border: none;
            border-radius: 4px;
            font-weight: 500;
            cursor: pointer;
        }

        .update-status {
            margin-top: 1.5rem;
            padding-top: 1.5rem;
            border-top: 1px solid #e2e8f0;
            display: flex;
            gap: 1rem;
        }

        .update-btn {
            flex: 1;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 0.75rem;
            background-color: #4a90e2;
            color: white;
            text-decoration: none;
            border-radius: 4px;
            font-weight: 500;
            transition: background-color 0.2s;
            text-align: center;
        }

        .update-btn i {
            font-size: 0.875rem;
        }

        .update-btn:hover {
            background-color: #357abd;
        }

        @media print {
            .back-button, .update-status {
                display: none;
            }

            .card {
                box-shadow: none;
                border: 1px solid #e2e8f0;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <main class="main-content">
            <div class="page-header">
                <h1 class="page-title">Order Details #<?= str_pad($order_id, 8, '0', STR_PAD_LEFT) ?></h1>
                <a href="orders.php" class="back-button">
                    <i class="fas fa-arrow-left"></i> Back to Orders
                </a>
            </div>

            <div class="order-grid">
                <div class="left-column">
                    <div class="card">
                        <h2>Customer Information</h2>
                        <div class="info-grid">
                            <div class="info-item">
                                <div class="info-label">Username</div>
                                <div class="info-value"><?= htmlspecialchars($order['username']) ?></div>
                            </div>
                            <div class="info-item">
                                <div class="info-label">Email</div>
                                <div class="info-value"><?= htmlspecialchars($order['email']) ?></div>
                            </div>
                            <div class="info-item">
                                <div class="info-label">Phone</div>
                                <div class="info-value"><?= htmlspecialchars($order['phone'] ?? 'Not provided') ?></div>
                            </div>
                            <div class="info-item">
                                <div class="info-label">Customer Since</div>
                                <div class="info-value"><?= date('F j, Y', strtotime($order['user_created_at'])) ?></div>
                            </div>
                        </div>
                    </div>

                    <div class="card">
                        <h2>Order Items</h2>
                        <ul class="items-list">
                            <?php foreach ($order_items as $item): ?>
                                <li class="item-card">
                                    <?php if ($item['image_url']): ?>
                                        <img src="<?= htmlspecialchars($item['image_url']) ?>" alt="<?= htmlspecialchars($item['product_name']) ?>" class="item-image">
                                    <?php endif; ?>
                                    <div class="item-details">
                                        <div class="item-name"><?= htmlspecialchars($item['product_name']) ?></div>
                                        <div class="item-meta">
                
                                            Quantity: <?= $item['quantity'] ?>
                                        </div>
                                    </div>
                                    <div class="item-price">
                                        Rs.<?= number_format($item['price'], 2) ?><br>
                                        <small>Total: Rs.<?= number_format($item['price'] * $item['quantity'], 2) ?></small>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>

                <div class="right-column">
                    <div class="card">
                        <h2>Order Summary</h2>
                        <div class="summary-row">
                            <span>Order Date</span>
                            <span><?= date('F j, Y g:i A', strtotime($order['created_at'])) ?></span>
                        </div>
                        <div class="summary-row">
                            <span>Order Status</span>
                            <span class="status-badge status-<?= strtolower($order['order_status']) ?>">
                                <?= ucfirst($order['order_status']) ?>
                            </span>
                        </div>
                        <div class="summary-row">
                            <span>Payment Method</span>
                            <span><?= ucwords(str_replace('_', ' ', $order['payment_method'])) ?></span>
                        </div>
                        <div class="summary-row">
                            <span>Payment Status</span>
                            <span class="status-badge status-<?= strtolower($order['payment_status']) ?>">
                                <?= ucfirst($order['payment_status'] ?? 'pending') ?>
                            </span>
                        </div>
                        <div class="summary-row">
                            <span>Total Items</span>
                            <span><?= $total_items ?></span>
                        </div>
                        <div class="summary-row">
                            <span>Subtotal</span>
                            <span>Rs.<?= number_format($subtotal, 2) ?></span>
                        </div>
                        <div class="summary-row">
                            <span>Total Amount</span>
                            <span>Rs.<?= number_format($order['total_amount'], 2) ?></span>
                        </div>

                        <?php if (isset($_SESSION['user_id'])): 
                            $stmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
                            $stmt->execute([$_SESSION['user_id']]);
                            $current_user = $stmt->fetch();
                            if ($current_user['role'] === 'admin'): ?>
                            <div class="update-status">
                                <a href="update_order_status.php?id=<?= $order_id ?>" class="update-btn">
                                    <i class="fas fa-box"></i> Update Order Status
                                </a>
                                <a href="update_payment_status.php?id=<?= $order_id ?>" class="update-btn">
                                    <i class="fas fa-money-bill-wave"></i> Update Payment Status
                                </a>
                            </div>
                        <?php endif; endif; ?>
                        <?php if (isset($_GET['success'])): ?>
                            <div class="success-message" style="margin-top: 1rem; padding: 0.5rem; background-color: #c6f6d5; color: #2f855a; border-radius: 4px;">
                                Status updated successfully!
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="card">
                        <h2>Shipping Address</h2>
                        <div class="address-box">
                            <?= nl2br(htmlspecialchars($order['shipping_address'])) ?>
                        </div>
                    </div>

                    <div class="card">
                        <h2>Billing Address</h2>
                        <div class="address-box">
                            <?= nl2br(htmlspecialchars($order['billing_address'])) ?>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
<?php require_once 'includes/footer.php'; ?>
