<?php
session_start();
require_once 'config.php';
require_once 'includes/add_to_cart_button.php';

// Handle search
// Get categories
$stmt = $pdo->query("SELECT * FROM categories");
$categories = $stmt->fetchAll();

// Get products based on category or show featured products
$products_to_display = [];
if (isset($_GET['category'])) {
    $stmt = $pdo->prepare("SELECT p.*, c.name as category_name 
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.id 
        WHERE p.status = 'active' AND p.category_id = ?");
    $stmt->execute([$_GET['category']]);
    $products_to_display = $stmt->fetchAll();
    
    // Get category name for heading
    $stmt = $pdo->prepare("SELECT name FROM categories WHERE id = ?");
    $stmt->execute([$_GET['category']]);
    $category = $stmt->fetch();
} else {
    // Get featured products
    $stmt = $pdo->prepare("SELECT p.*, c.name as category_name 
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.id 
        WHERE p.status = 'active' 
        ORDER BY p.created_at DESC LIMIT 4");
    $stmt->execute();
    $products_to_display = $stmt->fetchAll();
}

// Handle search
$search_results = [];
if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search_term = '%' . trim($_GET['search']) . '%';
    $stmt = $pdo->prepare("SELECT p.*, c.name as category_name 
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.id 
        WHERE (LOWER(p.name) LIKE LOWER(?) OR LOWER(p.description) LIKE LOWER(?)) 
        AND p.status = 'active'");
    try {
        $stmt->execute([$search_term, $search_term]);
        $search_results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        // Debug info
        echo '<!-- Search term: ' . htmlspecialchars($search_term) . ' -->';
        echo '<!-- Number of results: ' . count($search_results) . ' -->';
    } catch (PDOException $e) {
        echo '<!-- Search error: ' . htmlspecialchars($e->getMessage()) . ' -->';
    }
}

// Get 4 random featured products
$stmt = $pdo->query("
    SELECT p.*, c.name as category_name 
    FROM products p 
    INNER JOIN categories c ON p.category_id = c.id 
    WHERE p.status = 'active' 
    ORDER BY RAND() 
    LIMIT 4");
$featured_products = $stmt->fetchAll();

// Get user information if logged in
$user = null;
if (isset($_SESSION['user_id'])) {
    $stmt = $pdo->prepare("SELECT username, role FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Furniture Home - Welcome</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Roboto:wght@300;400;500&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Roboto', sans-serif;
            margin: 0;
            padding: 0;
            line-height: 1.6;
            color: #333;
        }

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

        .hero {
            background: linear-gradient(rgba(0, 0, 0, 0.5), rgba(0, 0, 0, 0.5)), url('https://images.unsplash.com/photo-1618221195710-dd6b41faaea6?ixlib=rb-1.2.1&auto=format&fit=crop&w=2000&q=80');
            background-size: cover;
            background-position: center;
            height: 80vh;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            text-align: center;
            margin-top: 60px;
        }

        .hero-content h1 {
            font-family: 'Playfair Display', serif;
            font-size: 3.5rem;
            margin-bottom: 1rem;
        }

        .hero-content p {
            font-size: 1.2rem;
            margin-bottom: 2rem;
        }

        .btn {
            display: inline-block;
            padding: 1rem 2rem;
            background-color: #4a90e2;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            transition: background-color 0.3s;
        }

        .btn:hover {
            background-color: #357abd;
        }

        .featured {
            padding: 4rem 2rem;
            max-width: 1200px;
            margin: 0 auto;
        }

        .section-title {
            font-family: 'Playfair Display', serif;
            font-size: 2.5rem;
            text-align: center;
            margin-bottom: 3rem;
            color: #333;
        }

        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
        }

        .product-card {
            background: white;
            border-radius: 8px;
            padding: 1rem;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            transition: transform 0.2s;
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .product-image {
            width: 100%;
            height: 200px;
            overflow: hidden;
            border-radius: 4px;
            margin-bottom: 0.5rem;
        }

        .product-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .product-card:hover {
            transform: translateY(-5px);
        }

        .product-info {
            padding: 1.5rem;
        }

        .product-info h3 {
            font-family: 'Playfair Display', serif;
            margin-bottom: 0.5rem;
        }

        .product-info p {
            color: #666;
            margin-bottom: 1rem;
        }

        .add-to-cart-form {
            margin-top: 1rem;
        }

        .quantity-wrapper {
            display: flex;
            gap: 0.5rem;
            align-items: center;
        }

        .quantity-input {
            width: 60px;
            padding: 0.5rem;
            border: 1px solid #ddd;
            border-radius: 4px;
            text-align: center;
        }

        .add-to-cart-btn {
            padding: 0.5rem 1rem;
            background-color: #4a90e2;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 500;
        }

        .add-to-cart-btn:hover {
            background-color: #357abd;
        }

        .out-of-stock {
            color: #dc3545;
            font-weight: 500;
            margin-top: 1rem;
        }

        .price {
            font-weight: bold;
            color: #333;
            font-size: 1.2rem;
        }

        .categories {
            background-color: #f9f9f9;
            padding: 4rem 2rem;
        }

        .categories-grid {
            max-width: 1200px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 2rem;
            text-align: center;
        }

        .category-card {
            background: white;
            padding: 2rem;
            border-radius: 8px;
            text-align: center;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            transition: all 0.3s;
            text-decoration: none;
            color: inherit;
            display: block;
        }

        .category-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
        }

        .category-card img {
            width: 64px;
            height: 64px;
            margin-bottom: 1rem;
            transition: transform 0.3s;
        }

        .category-card:hover img {
            transform: scale(1.1);
        }

        .category-card h3 {
            margin-bottom: 0.5rem;
            color: #333;
        }

        .category-description {
            font-size: 0.9rem;
            color: #666;
            margin-top: 0.5rem;
        }

        .category-card:hover {
            transform: translateY(-5px);
        }

        .about {
            padding: 4rem 2rem;
            max-width: 1200px;
            margin: 0 auto;
        }

        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 2rem;
        }

        .feature-card {
            padding: 2rem;
            background: white;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        .feature-icon {
            font-size: 2rem;
            margin-bottom: 1rem;
        }

        footer {
            background-color: #333;
            color: white;
            padding: 3rem 2rem;
            margin-top: 4rem;
        }

        .footer-grid {
            max-width: 1200px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 2rem;
        }

        .footer-title {
            font-family: 'Playfair Display', serif;
            margin-bottom: 1rem;
        }

        .footer-links {
            list-style: none;
        }

        .footer-link {
            color: #DEB887;
            text-decoration: none;
            margin-bottom: 0.5rem;
        }

        .copyright {
            text-align: center;
            margin-top: 2rem;
            padding-top: 2rem;
            border-top: 1px solid #555;
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <?php if (!isset($_GET['search']) || empty($_GET['search'])): ?>
    <section class="hero">
        <div class="hero-content">
            <h1>Welcome to FurnitureHome</h1>
            <p>Discover our collection of elegant and comfortable furniture</p>
        </div>
    </section>
    <?php endif; ?>

    <section class="featured" id="products">
        <div class="container">
            <div class="section-title">
                <?php if (isset($_GET['search']) && !empty($_GET['search'])): ?>
                    <h2>Search Results for "<?= htmlspecialchars($_GET['search']) ?>"</h2>
                    <?php if (empty($search_results)): ?>
                        <p>No products found matching your search.</p>
                    <?php else: ?>
                        <p>Found <?= count($search_results) ?> product(s)</p>
                    <?php endif; ?>
                <?php else: ?>
                    <h2>Featured Products</h2>
                <?php endif; ?>
            </div>

            <?php if (!(isset($_GET['search']) && !empty($_GET['search'])) || !empty($search_results)): ?>
            <div class="products-grid">
                <?php 
                $products_to_show = isset($_GET['search']) && !empty($_GET['search']) ? $search_results : $products_to_display;
                foreach ($products_to_show as $product): 
                ?>
                <div class="product-card">
                    <?php if (!empty($product['image_url'])): ?>
                    <div class="product-image">
                        <img src="/project/furniturehome/<?= htmlspecialchars($product['image_url']) ?>" alt="<?= htmlspecialchars($product['name']) ?>">
                    </div>
                    <?php endif; ?>
                    <div class="product-info">
                        <h3><?= htmlspecialchars($product['name']) ?></h3>
                        <p class="price">Rs.<?= number_format($product['price'], 2) ?></p>
                        <p class="description"><?= htmlspecialchars($product['description']) ?></p>
                        <?php renderAddToCartButton($product['id'], $product['stock']); ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </section>

    <section class="categories" id="categories">
        <h2 class="section-title">Shop by Category</h2>
        <div class="categories-grid">
            <?php foreach ($categories as $category): 
                $icon = '';
                switch(strtolower($category['name'])) {
                    case 'living room':
                        $icon = "M20 8h-3V4H7v4H4c-1.1 0-2 .9-2 2v10h20V10c0-1.1-.9-2-2-2zm-8 0h-4V6h4v2z";
                        break;

                    case 'dining room':
                        $icon = "M20 2H4c-1.1 0-2 .9-2 2v16c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2zm-9 14H4v-2h7v2zm9-4H4v-2h16v2zm0-4H4V6h16v2z";
                        break;
                    case 'office':
                        $icon = "M4 10v7h3v-7H4zm6 0v7h3v-7h-3zM2 22h19v-3H2v3zm14-12v7h3v-7h-3zm-4.5-9L2 6v2h19V6l-9.5-5z";
                        break;
                    case 'kitchen':
                        $icon = "M18 2.01L6 2c-1.1 0-2 .89-2 2v16c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V4c0-1.11-.9-1.99-2-1.99zM18 20H6v-9.02h12V20zm0-11H6V4h12v5zM8 5h2v3H8zm0 7h2v5H8z";
                        break;

                    default:
                        $icon = "M19 5v14H5V5h14m0-2H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2z";
                }
            ?>
            <a href="/project/furniturehome/category.php?id=<?= $category['id'] ?>" class="category-card">
                <img src="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='%238B4513'><path d='<?= $icon ?>'/></svg>" alt="<?= htmlspecialchars($category['name']) ?>" width="64" height="64">
                <h3><?= htmlspecialchars($category['name']) ?></h3>
                <?php if (!empty($category['description'])): ?>
                <p class="category-description"><?= htmlspecialchars($category['description']) ?></p>
                <?php endif; ?>
            </a>
            <?php endforeach; ?>
        </div>
    </section>

    <footer>
        <div class="container">
            <div class="footer-grid">
                <div>
                    <h3 class="footer-title">FurnitureHome</h3>
                    <p>Furniture Home is your go-to destination for stylish,high-quality furniture that brings comfort and elegance to every space.
                    We're committed to making your shopping experience easy,affordable and satisfying.</p>
                </div>
                <div>
                    <h3 class="footer-title">Contact Us</h3>
                    <ul class="footer-links">
                        <li><a href="mailto:hello@furniturehome.com" class="footer-link">hello@furniturehome.com</a></li>
                        <li><a href="tel:+1234567890" class="footer-link">+91 7795377511</a></li>
                        <li class="footer-link">Karnataka,Udupi</li>
                        <li class="footer-link">India</li>
                    </ul>
                </div>
                <div>
                    <h3 class="footer-title">Follow Us</h3>
                    <ul class="footer-links">
                        <li><a href="#" class="footer-link">Facebook</a></li>
                        <li><a href="#" class="footer-link">Instagram</a></li>
                        <li><a href="#" class="footer-link">Twitter</a></li>
                        <li><a href="#" class="footer-link">LinkedIn</a></li>
                    </ul>
                </div>
            </div>
            <div class="copyright">
                <p>&copy; <?= date('Y') ?> FurnitureHome. All rights reserved.</p>
            </div>
        </div>
    </footer>
</body>
</html>
