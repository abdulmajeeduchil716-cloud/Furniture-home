<?php
session_start();
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Get user information
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

// Handle profile update
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $newPassword = trim($_POST['new_password']);
    $currentPassword = trim($_POST['current_password']);

    // Verify current password
    if (password_verify($currentPassword, $user['password'])) {
        try {
            // Start building the SQL query
            $updateFields = [];
            $params = [];

            // Add username if changed
            if ($username !== $user['username']) {
                $updateFields[] = "username = ?";
                $params[] = $username;
            }

            // Add email if changed
            if ($email !== $user['email']) {
                $updateFields[] = "email = ?";
                $params[] = $email;
            }

            // Add new password if provided
            if (!empty($newPassword)) {
                $updateFields[] = "password = ?";
                $params[] = password_hash($newPassword, PASSWORD_DEFAULT);
            }

            // Add contact and address details
            $fields = [
                'phone', 'gender', 'address_line1', 'address_line2',
                'city', 'state', 'postal_code', 'country'
            ];

            foreach ($fields as $field) {
                if (isset($_POST[$field]) && $_POST[$field] !== $user[$field]) {
                    $updateFields[] = "$field = ?";
                    $params[] = $_POST[$field];
                }
            }

            // Only update if there are changes
            if (!empty($updateFields)) {
                $sql = "UPDATE users SET " . implode(", ", $updateFields) . " WHERE id = ?";
                $params[] = $_SESSION['user_id'];

                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);

                $message = "Profile updated successfully!";
                
                // Refresh user data
                $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
                $stmt->execute([$_SESSION['user_id']]);
                $user = $stmt->fetch();
            }
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) { // Duplicate entry error
                $message = "Username or email already exists!";
            } else {
                $message = "An error occurred. Please try again.";
            }
        }
    } else {
        $message = "Current password is incorrect!";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - Furniture Home</title>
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
            padding-top: 80px;
        }

        .container {
            max-width: 800px;
            margin: 0 auto;
            padding: 2rem;
        }

        .profile-header {
            text-align: center;
            margin-bottom: 3rem;
        }

        .profile-title {
            font-family: 'Playfair Display', serif;
            font-size: 2.5rem;
            margin-bottom: 1rem;
        }

        .profile-form {
            background: white;
            padding: 2rem;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
        }

        .section-title {
            font-family: 'Playfair Display', serif;
            font-size: 1.5rem;
            margin: 2rem 0 1rem;
            color: #333;
        }

        .form-row {
            display: flex;
            gap: 1rem;
            margin-bottom: 1.5rem;
        }

        .form-group.half {
            flex: 1;
            margin-bottom: 0;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 1rem;
        }

        .form-group input:focus {
            outline: none;
            border-color: hsl(201, 65.40%, 64.90%);
        }

        .submit-btn {
            background-color: hsl(201, 65.40%, 64.90%);
            color: white;
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 4px;
            font-size: 1rem;
            cursor: pointer;
            width: 100%;
            font-weight: 500;
            transition: background-color 0.3s;
        }

        .submit-btn:hover {
            background-color: hsl(201, 65.40%, 54.90%);
        }

        .message {
            padding: 1rem;
            margin-bottom: 1rem;
            border-radius: 4px;
            text-align: center;
        }

        .success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .role-badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            background-color: #e9ecef;
            border-radius: 20px;
            font-size: 0.875rem;
            margin-bottom: 2rem;
        }

        .admin {
            background-color: #cce5ff;
            color: #004085;
        }

        .user {
            background-color: #d4edda;
            color: #155724;
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <div class="container">
        <div class="profile-header">
            <h1 class="profile-title">My Profile</h1>
            <div class="role-badge <?= $user['role'] ?>">
                <?= ucfirst(htmlspecialchars($user['role'])) ?>
            </div>
        </div>

        <?php if (!empty($message)): ?>
        <div class="message <?= strpos($message, 'successfully') !== false ? 'success' : 'error' ?>">
            <?= htmlspecialchars($message) ?>
        </div>
        <?php endif; ?>

        <form method="POST" class="profile-form">
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" value="<?= htmlspecialchars($user['username']) ?>" required>
            </div>

            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" required>
            </div>

            <div class="form-group">
                <label for="phone">Phone Number</label>
                <input type="tel" id="phone" name="phone" value="<?= htmlspecialchars($user['phone'] ?? '') ?>">
            </div>

            <div class="form-group">
                <label for="gender">Gender</label>
                <select id="gender" name="gender" class="form-select">
                    <option value="">Select Gender</option>
                    <option value="male" <?= ($user['gender'] ?? '') === 'male' ? 'selected' : '' ?>>Male</option>
                    <option value="female" <?= ($user['gender'] ?? '') === 'female' ? 'selected' : '' ?>>Female</option>
                    <option value="other" <?= ($user['gender'] ?? '') === 'other' ? 'selected' : '' ?>>Other</option>
                </select>
            </div>

            <h3 class="section-title">Address Information</h3>

            <div class="form-group">
                <label for="address_line1">Address Line 1</label>
                <input type="text" id="address_line1" name="address_line1" value="<?= htmlspecialchars($user['address_line1'] ?? '') ?>">
            </div>

            <div class="form-group">
                <label for="address_line2">Address Line 2 (Optional)</label>
                <input type="text" id="address_line2" name="address_line2" value="<?= htmlspecialchars($user['address_line2'] ?? '') ?>">
            </div>

            <div class="form-row">
                <div class="form-group half">
                    <label for="city">City</label>
                    <input type="text" id="city" name="city" value="<?= htmlspecialchars($user['city'] ?? '') ?>">
                </div>

                <div class="form-group half">
                    <label for="state">State</label>
                    <input type="text" id="state" name="state" value="<?= htmlspecialchars($user['state'] ?? '') ?>">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group half">
                    <label for="postal_code">Postal Code</label>
                    <input type="text" id="postal_code" name="postal_code" value="<?= htmlspecialchars($user['postal_code'] ?? '') ?>">
                </div>

                <div class="form-group half">
                    <label for="country">Country</label>
                    <input type="text" id="country" name="country" value="<?= htmlspecialchars($user['country'] ?? '') ?>">
                </div>
            </div>

            <h3 class="section-title">Security</h3>

            <div class="form-group">
                <label for="new_password">New Password (leave blank to keep current)</label>
                <input type="password" id="new_password" name="new_password">
            </div>

            <div class="form-group">
                <label for="current_password">Current Password (required to save changes)</label>
                <input type="password" id="current_password" name="current_password" required>
            </div>

            <button type="submit" class="submit-btn">Update Profile</button>
        </form>
    </div>
</body>
</html>
