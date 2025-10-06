<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if we need to include the database configuration
if (!isset($pdo)) {
    require_once __DIR__ . '/../config.php';
}

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: /login.php');
    exit();
}

// Only get user information if not already set
if (!isset($user)) {
    $stmt = $pdo->prepare("SELECT username, role FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    
    if (!$user) {
        // If user not found, log them out
        session_destroy();
        header('Location: /login.php');
        exit();
    }
}
?>
<nav class="navbar">
    <div class="nav-content">
        <a href="/project/furniturehome/home.php" class="logo">🪑 Furniture Home</a>
        <form action="home.php" method="GET" class="search-container">
            <input type="text" name="search" placeholder="Search products..." class="search-input">
            <button type="submit" class="search-btn">Search</button>
        </form>
        <div class="nav-links">
            <a href="/project/furniturehome/home.php">Home</a>
            <?php if ($user['role'] === 'admin'): ?>
            <a href="/project/furniturehome/admin/dashboard.php">Admin Dashboard</a>
            <?php endif; ?>
            <a href="/project/furniturehome/profile.php"><?= htmlspecialchars($user['username']) ?></a>
            <a href="/project/furniturehome/cart.php">Cart</a>
            <a href="/project/furniturehome/logout.php">Logout</a>
        </div>
    </div>
</nav>

<style>
    .navbar {
        background-color: hsl(201, 65.40%, 64.90%);
        padding: 1rem 2rem;
        position: fixed;
        width: 100%;
        top: 0;
        z-index: 1000;
    }

    .nav-content {
        display: flex;
        justify-content: space-between;
        align-items: center;
        max-width: 1200px;
        margin: 0 auto;
    }

    .search-container {
        display: flex;
        gap: 0.5rem;
        margin: 0 2rem;
    }

    .search-input {
        padding: 0.5rem;
        border: none;
        border-radius: 4px;
        width: 200px;
    }

    .search-btn {
        padding: 0.5rem 1rem;
        background-color: white;
        color: hsl(201, 65.40%, 64.90%);
        border: none;
        border-radius: 4px;
        cursor: pointer;
        font-weight: 500;
    }

    .search-btn:hover {
        background-color: #f0f0f0;
    }

    .logo {
        color: #333;
        font-family: 'Playfair Display', serif;
        font-size: 1.5rem;
        text-decoration: none;
    }

    .nav-links {
        display: flex;
        gap: 2rem;
    }

    .nav-links a {
        color: #333;
        text-decoration: none;
        font-weight: 500;
        transition: color 0.3s;
    }

    .nav-links a:hover {
        color: #DEB887;
    }
</style>
