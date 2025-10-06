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

// Handle order status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['order_id']) && isset($_POST['order_status'])) {
    try {
        $stmt = $pdo->prepare("UPDATE orders SET order_status = ? WHERE id = ?");
        $stmt->execute([$_POST['order_status'], $_POST['order_id']]);

        // If order is marked as delivered, update payment status to paid
        if ($_POST['order_status'] === 'delivered') {
            $stmt = $pdo->prepare("UPDATE orders SET payment_status = 'paid' WHERE id = ? AND payment_method = 'cod'");
            $stmt->execute([$_POST['order_id']]);
        }

        // Log the status change
        $stmt = $pdo->prepare("
            INSERT INTO order_status_history (
                order_id, 
                status, 
                updated_by, 
                notes
            ) VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([
            $_POST['order_id'],
            $_POST['order_status'],
            $_SESSION['user_id'],
            $_POST['notes'] ?? null
        ]);

        $_SESSION['success_message'] = "Order status updated successfully!";
    } catch (PDOException $e) {
        $_SESSION['error_message'] = "Error updating order status: " . $e->getMessage();
    }

    // Redirect back to order details
    header("Location: order_details.php?id=" . $_POST['order_id']);
    exit();
}

// Get order details
if (!isset($_GET['id'])) {
    header('Location: orders.php');
    exit();
}

$order_id = $_GET['id'];
$stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ?");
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
    <title>Update Order Status - Admin</title>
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
            color: #2d3748;
            margin-bottom: 1.5rem;
            font-size: 1.5rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        label {
            display: block;
            margin-bottom: 0.5rem;
            color: #4a5568;
            font-weight: 500;
        }

        select, textarea {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #e2e8f0;
            border-radius: 4px;
            font-size: 1rem;
            margin-bottom: 1rem;
        }

        .status-select {
            background-color: white;
        }

        .btn {
            display: inline-block;
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 4px;
            font-size: 1rem;
            font-weight: 500;
            cursor: pointer;
            text-decoration: none;
            transition: background-color 0.2s;
        }

        .btn-primary {
            background-color: #4a90e2;
            color: white;
        }

        .btn-primary:hover {
            background-color: #357abd;
        }

        .btn-secondary {
            background-color: #718096;
            color: white;
            margin-left: 1rem;
        }

        .btn-secondary:hover {
            background-color: #4a5568;
        }

        .current-status {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 9999px;
            font-size: 0.875rem;
            font-weight: 500;
            color: white;
            margin-bottom: 1rem;
        }

        .status-pending { background-color: #ecc94b; }
        .status-processing { background-color: #4299e1; }
        .status-shipped { background-color: #48bb78; }
        .status-delivered { background-color: #38a169; }
        .status-cancelled { background-color: #e53e3e; }

        .message {
            padding: 1rem;
            border-radius: 4px;
            margin-bottom: 1rem;
        }

        .success {
            background-color: #c6f6d5;
            color: #2f855a;
        }

        .error {
            background-color: #fed7d7;
            color: #c53030;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Update Order Status</h1>

        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="message success">
                <?= $_SESSION['success_message'] ?>
                <?php unset($_SESSION['success_message']); ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="message error">
                <?= $_SESSION['error_message'] ?>
                <?php unset($_SESSION['error_message']); ?>
            </div>
        <?php endif; ?>

        <div class="form-group">
            <label>Current Status:</label>
            <span class="current-status status-<?= strtolower($order['order_status']) ?>">
                <?= ucfirst($order['order_status']) ?>
            </span>
        </div>

        <form method="post" action="update_order_status.php">
            <input type="hidden" name="order_id" value="<?= $order_id ?>">
            
            <div class="form-group">
                <label for="order_status">New Status:</label>
                <select name="order_status" id="order_status" class="status-select" required>
                    <option value="">Select Status</option>
                    <option value="pending" <?= $order['order_status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                    <option value="processing" <?= $order['order_status'] === 'processing' ? 'selected' : '' ?>>Processing</option>
                    <option value="shipped" <?= $order['order_status'] === 'shipped' ? 'selected' : '' ?>>Shipped</option>
                    <option value="delivered" <?= $order['order_status'] === 'delivered' ? 'selected' : '' ?>>Delivered</option>
                    <option value="cancelled" <?= $order['order_status'] === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                </select>
            </div>

            <div class="form-group">
                <label for="notes">Notes (optional):</label>
                <textarea name="notes" id="notes" rows="3" placeholder="Add any notes about this status change"></textarea>
            </div>

            <button type="submit" class="btn btn-primary">Update Status</button>
            <a href="order_details.php?id=<?= $order_id ?>" class="btn btn-secondary">Cancel</a>
        </form>
    </div>
</body>
</html>
