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

// Get order ID from URL
if (!isset($_GET['id'])) {
    header('Location: orders.php');
    exit();
}

$order_id = $_GET['id'];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new_status = $_POST['payment_status'];
    $notes = $_POST['notes'];

    try {
        // Begin transaction
        $pdo->beginTransaction();

        // Update order payment status
        $stmt = $pdo->prepare("UPDATE orders SET payment_status = ? WHERE id = ?");
        $stmt->execute([$new_status, $order_id]);

        // Add to order status history
        $stmt = $pdo->prepare("INSERT INTO order_status_history (order_id, status, notes, updated_by) VALUES (?, ?, ?, ?)");
        $stmt->execute([$order_id, "Payment: " . $new_status, $notes, $_SESSION['user_id']]);

        // Commit transaction
        $pdo->commit();

        header("Location: order_details.php?id=" . $order_id . "&success=1");
        exit();
    } catch (Exception $e) {
        $pdo->rollBack();
        $error = "Error updating payment status: " . $e->getMessage();
    }
}

// Get current order details
$stmt = $pdo->prepare("SELECT payment_status, total_amount FROM orders WHERE id = ?");
$stmt->execute([$order_id]);
$order = $stmt->fetch();

if (!$order) {
    header('Location: orders.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Update Payment Status - Order #<?= str_pad($order_id, 8, '0', STR_PAD_LEFT) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            line-height: 1.6;
            color: #333;
            background-color: #f5f5f5;
            padding: 2rem;
        }

        .container {
            max-width: 600px;
            margin: 0 auto;
            background: white;
            padding: 2rem;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        h1 {
            margin-bottom: 1.5rem;
            color: #2d3748;
            font-size: 1.5rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: #4a5568;
        }

        select, textarea {
            width: 100%;
            padding: 0.5rem;
            border: 1px solid #e2e8f0;
            border-radius: 4px;
            font-size: 1rem;
        }

        textarea {
            height: 100px;
            resize: vertical;
        }

        .button-group {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
        }

        .btn {
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 4px;
            font-weight: 500;
            cursor: pointer;
            text-decoration: none;
            text-align: center;
        }

        .btn-primary {
            background-color: #4a90e2;
            color: white;
        }

        .btn-secondary {
            background-color: #718096;
            color: white;
        }

        .btn:hover {
            opacity: 0.9;
        }

        .error {
            color: #e53e3e;
            margin-bottom: 1rem;
            padding: 0.5rem;
            background-color: #fff5f5;
            border-radius: 4px;
        }

        .order-info {
            background-color: #f8fafc;
            padding: 1rem;
            border-radius: 4px;
            margin-bottom: 1.5rem;
        }

        .order-info p {
            margin-bottom: 0.5rem;
        }

        .status-badge {
            display: inline-block;
            padding: 0.25rem 0.5rem;
            border-radius: 9999px;
            font-size: 0.875rem;
            font-weight: 500;
            color: white;
        }

        .status-pending { background-color: #ed8936; }
        .status-paid { background-color: #48bb78; }
        .status-failed { background-color: #e53e3e; }
        .status-refunded { background-color: #805ad5; }
    </style>
</head>
<body>
    <div class="container">
        <h1>Update Payment Status</h1>
        
        <?php if (isset($error)): ?>
            <div class="error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <div class="order-info">
            <p><strong>Order #:</strong> <?= str_pad($order_id, 8, '0', STR_PAD_LEFT) ?></p>
            <p><strong>Current Status:</strong> 
                <span class="status-badge status-<?= strtolower($order['payment_status']) ?>">
                    <?= ucfirst($order['payment_status']) ?>
                </span>
            </p>
            <p><strong>Total Amount:</strong> $<?= number_format($order['total_amount'], 2) ?></p>
        </div>

        <form method="POST">
            <div class="form-group">
                <label for="payment_status">New Payment Status</label>
                <select name="payment_status" id="payment_status" required>
                    <option value="">Select Status</option>
                    <option value="pending" <?= $order['payment_status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                    <option value="paid" <?= $order['payment_status'] === 'paid' ? 'selected' : '' ?>>Paid</option>
                    <option value="failed" <?= $order['payment_status'] === 'failed' ? 'selected' : '' ?>>Failed</option>
                    <option value="refunded" <?= $order['payment_status'] === 'refunded' ? 'selected' : '' ?>>Refunded</option>
                </select>
            </div>

            <div class="form-group">
                <label for="notes">Notes</label>
                <textarea name="notes" id="notes" placeholder="Add any notes about this status change"></textarea>
            </div>

            <div class="button-group">
                <button type="submit" class="btn btn-primary">Update Status</button>
                <a href="order_details.php?id=<?= $order_id ?>" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </div>
</body>
</html>
