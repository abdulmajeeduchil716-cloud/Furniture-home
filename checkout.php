<?php
session_start();
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Get cart items
$stmt = $pdo->prepare("
    SELECT c.*, p.name, p.price, p.image_url, p.stock 
    FROM cart c 
    JOIN products p ON c.product_id = p.id 
    WHERE c.user_id = ?
");
$stmt->execute([$_SESSION['user_id']]);
$cart_items = $stmt->fetchAll();

// Calculate total
$subtotal = 0;
foreach ($cart_items as $item) {
    $subtotal += $item['price'] * $item['quantity'];
}

// Shipping cost (can be modified based on shipping method)
$shipping_cost = 10.00;
$total = $subtotal + $shipping_cost;

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Start transaction
        $pdo->beginTransaction();

        // Create order
        $stmt = $pdo->prepare("
            INSERT INTO orders (
                user_id, total_amount, shipping_address, billing_address, 
                payment_method, payment_status
            ) VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $_SESSION['user_id'],
            $total,
            $_POST['shipping_address'],
            $_POST['billing_address'],
            $_POST['payment_method'],
            'pending'
        ]);
        $order_id = $pdo->lastInsertId();

        // Add order items
        $stmt = $pdo->prepare("
            INSERT INTO order_items (order_id, product_id, quantity, price)
            VALUES (?, ?, ?, ?)
        ");

        foreach ($cart_items as $item) {
            // Check stock
            $stock_stmt = $pdo->prepare("SELECT stock FROM products WHERE id = ?");
            $stock_stmt->execute([$item['product_id']]);
            $current_stock = $stock_stmt->fetchColumn();

            if ($current_stock < $item['quantity']) {
                throw new Exception("Not enough stock for " . $item['name']);
            }

            // Add order item
            $stmt->execute([
                $order_id,
                $item['product_id'],
                $item['quantity'],
                $item['price']
            ]);

            // Update stock
            $update_stmt = $pdo->prepare("
                UPDATE products 
                SET stock = stock - ? 
                WHERE id = ?
            ");
            $update_stmt->execute([$item['quantity'], $item['product_id']]);
        }

        // Clear cart
        $stmt = $pdo->prepare("DELETE FROM cart WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);

        // Commit transaction
        $pdo->commit();

        // Redirect to order confirmation
        header("Location: order_confirmation.php?order_id=" . $order_id);
        exit();

    } catch (Exception $e) {
        $pdo->rollBack();
        $error = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - FurnitureHome</title>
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
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 1rem;
        }

        .checkout-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 2rem;
            margin-top: 2rem;
        }

        .checkout-form {
            background: white;
            padding: 2rem;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .order-summary {
            background: white;
            padding: 2rem;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            height: fit-content;
        }

        h1, h2 {
            font-family: 'Playfair Display', serif;
            margin-bottom: 1.5rem;
            color: #2c3e50;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
        }

        input[type="text"],
        input[type="email"],
        textarea,
        select {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 1rem;
        }

        .payment-methods {
            display: grid;
            gap: 1rem;
            margin: 1rem 0;
        }

        .payment-method {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 1rem;
            border: 1px solid #ddd;
            border-radius: 4px;
            cursor: pointer;
        }

        .payment-method:hover {
            border-color: #4a90e2;
        }

        .payment-method input[type="radio"] {
            margin-right: 0.5rem;
        }

        .order-items {
            margin-bottom: 1.5rem;
            border-bottom: 1px solid #ddd;
            padding-bottom: 1.5rem;
        }

        .order-item {
            display: flex;
            gap: 1rem;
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

        .item-price {
            font-weight: 500;
        }

        .order-total {
            margin-top: 1rem;
        }

        .total-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.5rem;
        }

        .total-row.final {
            font-size: 1.2rem;
            font-weight: 600;
            border-top: 2px solid #ddd;
            padding-top: 1rem;
            margin-top: 1rem;
        }

        .place-order-btn {
            display: block;
            width: 100%;
            padding: 1rem;
            background-color: #4a90e2;
            color: white;
            border: none;
            border-radius: 4px;
            font-size: 1.1rem;
            font-weight: 500;
            cursor: pointer;
            margin-top: 2rem;
        }

        .place-order-btn:hover {
            background-color: #357abd;
        }

        .error-message {
            color: #dc3545;
            padding: 1rem;
            background-color: #f8d7da;
            border-radius: 4px;
            margin-bottom: 1rem;
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <div class="container">
        <h1>Checkout</h1>

        <?php if (isset($error)): ?>
            <div class="error-message"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if (empty($cart_items)): ?>
            <p>Your cart is empty. <a href="shop.php">Continue shopping</a></p>
        <?php else: ?>
            <div class="checkout-grid">
                <div class="checkout-form">
                    <h2>Shipping & Payment</h2>
                    <form method="post" action="checkout.php">
                        <div class="form-group">
                            <label for="shipping_address">Shipping Address</label>
                            <textarea id="shipping_address" name="shipping_address" rows="4" required></textarea>
                        </div>

                        <div class="form-group">
                            <label>
                                <input type="checkbox" id="same_address" checked> 
                                Billing address same as shipping
                            </label>
                        </div>

                        <div class="form-group" id="billing_address_group" style="display: none;">
                            <label for="billing_address">Billing Address</label>
                            <textarea id="billing_address" name="billing_address" rows="4"></textarea>
                        </div>

                        <h2>Payment Method</h2>
                        <div class="payment-methods">
                            <label class="payment-method">
                                <input type="radio" name="payment_method" value="credit_card" required>
                                <span>Credit Card</span>
                            </label>
                            <label class="payment-method">
                                <input type="radio" name="payment_method" value="debit_card" required>
                                <span>Debit Card</span>
                            </label>
                            <label class="payment-method">
                                <input type="radio" name="payment_method" value="upi" required>
                                <span>UPI</span>
                            </label>
                            <label class="payment-method">
                                <input type="radio" name="payment_method" value="cod" required>
                                <span>Cash on Delivery</span>
                            </label>
                        </div>

                        <button type="submit" class="place-order-btn">Place Order</button>
                    </form>
                </div>

                <div class="order-summary">
                    <h2>Order Summary</h2>
                    <div class="order-items">
                        <?php foreach ($cart_items as $item): ?>
                            <div class="order-item">
                                <?php if (!empty($item['image_url'])): ?>
                                    <img src="<?= htmlspecialchars($item['image_url']) ?>" alt="<?= htmlspecialchars($item['name']) ?>" class="item-image">
                                <?php endif; ?>
                                <div class="item-details">
                                    <h3><?= htmlspecialchars($item['name']) ?></h3>
                                    <p>Quantity: <?= $item['quantity'] ?></p>
                                    <p class="item-price">$<?= number_format($item['price'] * $item['quantity'], 2) ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="order-total">
                        <div class="total-row">
                            <span>Subtotal</span>
                            <span>Rs.<?= number_format($subtotal, 2) ?></span>
                        </div>
                        <div class="total-row">
                            <span>Shipping</span>
                            <span>Rs.<?= number_format($shipping_cost, 2) ?></span>
                        </div>
                        <div class="total-row final">
                            <span>Total</span>
                            <span>Rs.<?= number_format($total, 2) ?></span>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <script>
        // Toggle billing address form
        document.getElementById('same_address').addEventListener('change', function() {
            const billingGroup = document.getElementById('billing_address_group');
            billingGroup.style.display = this.checked ? 'none' : 'block';
            
            if (this.checked) {
                document.getElementById('billing_address').value = document.getElementById('shipping_address').value;
            }
        });

        // Copy shipping address to billing address when checked
        document.getElementById('shipping_address').addEventListener('input', function() {
            if (document.getElementById('same_address').checked) {
                document.getElementById('billing_address').value = this.value;
            }
        });
    </script>
</body>
</html>
