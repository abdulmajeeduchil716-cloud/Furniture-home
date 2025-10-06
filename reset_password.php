<?php
session_start();
require_once 'config.php';

if (!isset($_GET['token'])) {
    header('Location: login.php');
    exit();
}

$token = $_GET['token'];
$error = null;
$success = null;

try {
    // Check if token exists and is valid
    $stmt = $pdo->prepare("SELECT pr.*, u.* FROM password_resets pr 
        INNER JOIN users u ON u.id = pr.user_id 
        WHERE pr.token = ? AND pr.expires_at > NOW()
        LIMIT 1");
    $stmt->execute([$token]);
    $reset = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$reset) {
        $error = "Invalid or expired reset link. Please request a new one.";
    } else if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        $password = $_POST['password'];
        $confirm_password = $_POST['confirm_password'];
        
        if (strlen($password) < 6) {
            $error = "Password must be at least 6 characters long";
        } else if ($password !== $confirm_password) {
            $error = "Passwords do not match";
        } else {
            try {
                // Start transaction
                $pdo->beginTransaction();
                
                // Update password
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $update_stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                $update_stmt->execute([$hashed_password, $reset['user_id']]);
                
                // Delete used token
                $delete_stmt = $pdo->prepare("DELETE FROM password_resets WHERE token = ?");
                $delete_stmt->execute([$token]);
                
                // Commit transaction
                $pdo->commit();
                
                // Auto login
                $_SESSION['user_id'] = $reset['id'];
                $_SESSION['username'] = $reset['username'];
                $_SESSION['role'] = $reset['role'];
                
                // Redirect based on role
                if ($reset['role'] === 'admin') {
                    header('Location: admin_dashboard.php');
                } else {
                    header('Location: user_dashboard.php');
                }
                exit();
                
            } catch(PDOException $e) {
                // Rollback transaction on error
                $pdo->rollBack();
                $error = "Error updating password. Please try again.";
                error_log($e->getMessage());
            }
        }
    }
} catch(PDOException $e) {
    $error = "System error. Please try again later.";
    error_log($e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - Furniture Home</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(rgba(255, 255, 255, 0.8), rgba(255, 255, 255, 0.8)),
                        url('https://images.unsplash.com/photo-1466781783364-36c955e42a7f?ixlib=rb-1.2.1&auto=format&fit=crop&w=1951&q=80');
            background-size: cover;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
        }
        .container {
            background-color: rgba(255, 255, 255, 0.95);
            padding: 2.5rem;
            border-radius: 15px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
            width: 100%;
            max-width: 400px;
        }
        .logo { text-align: center; margin-bottom: 2rem; color: #2d6a4f; }
        .logo h1 { font-size: 2.5rem; margin-bottom: 0.5rem; }
        .form-group { margin-bottom: 1.25rem; }
        label { display: block; margin-bottom: 0.5rem; color: #2d6a4f; }
        input {
            width: 100%;
            padding: 0.75rem;
            border: 2px solid #b7e4c7;
            border-radius: 8px;
            font-size: 1rem;
        }
        .btn {
            background-color: #2d6a4f;
            color: white;
            padding: 0.875rem 1.5rem;
            border: none;
            border-radius: 8px;
            width: 100%;
            font-size: 1rem;
            cursor: pointer;
            margin-top: 1rem;
        }
        .error {
            background-color: #fde2e2;
            color: #e02424;
            padding: 0.75rem;
            border-radius: 8px;
            margin-bottom: 1rem;
        }
        .success {
            background-color: #def7ec;
            color: #03543f;
            padding: 0.75rem;
            border-radius: 8px;
            margin-bottom: 1rem;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="logo">
            <h1>🌿 Reset Password</h1>
            <p>Create your new password</p>
        </div>
        
        <?php if ($error): ?>
            <div class="error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>

        <?php if (!$error || ($error && strpos($error, 'match') !== false)): ?>
            <form method="POST">
                <div class="form-group">
                    <label for="password">New Password</label>
                    <input type="password" id="password" name="password" required minlength="6">
                </div>
                <div class="form-group">
                    <label for="confirm_password">Confirm Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" required minlength="6">
                </div>
                <button type="submit" class="btn">Reset Password</button>
            </form>
            <div style="text-align: center; margin-top: 1rem;">
                <a href="login.php" style="color: #2d6a4f; text-decoration: none;">Back to Login</a>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
