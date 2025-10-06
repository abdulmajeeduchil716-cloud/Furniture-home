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

// Handle category actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                $stmt = $pdo->prepare("INSERT INTO categories (name, description, parent_id) VALUES (?, ?, ?)");
                $stmt->execute([
                    $_POST['name'],
                    $_POST['description'],
                    !empty($_POST['parent_id']) ? $_POST['parent_id'] : null
                ]);
                break;
            
            case 'edit':
                $stmt = $pdo->prepare("UPDATE categories SET name = ?, description = ?, parent_id = ? WHERE id = ?");
                $stmt->execute([
                    $_POST['name'],
                    $_POST['description'],
                    !empty($_POST['parent_id']) ? $_POST['parent_id'] : null,
                    $_POST['category_id']
                ]);
                break;
            
            case 'delete':
                // First, update any products in this category to have no category
                $stmt = $pdo->prepare("UPDATE products SET category_id = NULL WHERE category_id = ?");
                $stmt->execute([$_POST['category_id']]);
                
                // Then delete the category
                $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
                $stmt->execute([$_POST['category_id']]);
                break;
        }
    }
}

// Get all categories with their product counts
$stmt = $pdo->query("
    SELECT 
        c.*,
        pc.name as parent_name,
        COUNT(p.id) as product_count
    FROM categories c
    LEFT JOIN categories pc ON c.parent_id = pc.id
    LEFT JOIN products p ON c.id = p.category_id
    GROUP BY c.id
    ORDER BY c.name ASC
");
$categories = $stmt->fetchAll();

// Get all parent categories for the form
$stmt = $pdo->query("SELECT id, name FROM categories WHERE parent_id IS NULL");
$parent_categories = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Categories - Furniture Home</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        /* Include the same base CSS as dashboard.php */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: #f5f5f5;
            color: #333;
        }

        .content {
            padding: 2rem;
            height: 100vh;
        }

        .main-content {
            margin-left: 250px;
            padding: 2rem;
            width: calc(100% - 250px);
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }

        .page-header h1 {
            color: hsl(201, 66.80%, 42.50%);
            margin-bottom: 0.5rem;
        }

        .btn {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 0.875rem;
            background-color: hsl(201, 65.40%, 64.90%);
            color: white;
            text-decoration: none;
        }

        .btn:hover {
            background-color: hsl(201, 66.80%, 42.50%);
        }

        .categories-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 1.5rem;
        }

        .category-card {
            background: hsl(201, 65.40%, 64.90%);
            padding: 1.5rem;
            border-radius: 10px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            display: flex;
            flex-direction: column;
            color: white;
        }

        .category-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 1rem;
        }

        .category-name {
            font-size: 1.1rem;
            font-weight: 600;
            color: white;
            margin: 0;
        }

        .parent-category {
            font-size: 0.875rem;
            color: #666;
        }

        .category-stats {
            background-color: #f8f9fa;
            padding: 1rem;
            border-radius: 5px;
            margin: 1rem 0;
        }

        .stat-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.5rem;
        }

        .stat-label {
            color: rgba(255, 255, 255, 0.8);
            font-size: 0.875rem;
            margin-bottom: 0.25rem;
        }

        .stat-value {
            color: white;
            font-weight: 600;
            font-size: 1.1rem;
        }

        .category-actions {
            display: flex;
            gap: 0.5rem;
        }

        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            align-items: center;
            justify-content: center;
        }

        .modal.active {
            display: flex;
        }

        .modal-content {
            background: white;
            padding: 2rem;
            border-radius: 10px;
            width: 100%;
            max-width: 500px;
        }

        .form-group {
            margin-bottom: 1rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: #666;
        }

        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 0.5rem;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 1rem;
        }

        .search-bar {
            margin-bottom: 2rem;
        }

        .search-input {
            width: 100%;
            max-width: 300px;
            padding: 0.75rem;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 1rem;
        }

        .sidebar {
            width: 250px;
            background: linear-gradient(180deg, hsl(201, 65.40%, 64.90%) 0%, hsl(201, 65.40%, 54.90%) 100%);
            padding: 1.5rem;
            position: fixed;
            height: 100vh;
            box-shadow: 2px 0 5px rgba(0, 0, 0, 0.1);
            display: flex;
            flex-direction: column;
            gap: 2rem;
        }

        .sidebar h1 {
            color: white;
            margin: 0;
            font-size: 1.5rem;
            padding: 0.5rem;
            border-bottom: 2px solid rgba(255, 255, 255, 0.1);
            text-align: center;
        }

        .nav-links {
            list-style: none;
            padding: 0;
            margin: 0;
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .nav-links a {
            color: white;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.75rem 1rem;
            border-radius: 8px;
            transition: all 0.3s;
            font-weight: 500;
            position: relative;
            overflow: hidden;
        }

        .nav-links a::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            height: 100%;
            width: 0;
            background: rgba(255, 255, 255, 0.1);
            transition: width 0.3s;
        }

        .nav-links a:hover::before {
            width: 100%;
        }

        .nav-links a i {
            font-size: 1.2rem;
            width: 24px;
            text-align: center;
        }

        .nav-links a.active {
            background: rgba(255, 255, 255, 0.1);
            font-weight: 600;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="sidebar">
            <h1>Admin Dashboard</h1>
            <nav class="nav-links">
                <a href="dashboard.php" class="<?= basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : '' ?>">
                    <i class="fas fa-chart-line"></i> Dashboard
                </a>
                <a href="products.php" class="<?= basename($_SERVER['PHP_SELF']) == 'products.php' ? 'active' : '' ?>">
                    <i class="fas fa-box"></i>Products
                </a>
                <a href="categories.php" class="<?= basename($_SERVER['PHP_SELF']) == 'categories.php' ? 'active' : '' ?>">
                    <i class="fas fa-tags"></i>Categories
                </a>
                <a href="orders.php" class="<?= basename($_SERVER['PHP_SELF']) == 'orders.php' ? 'active' : '' ?>">
                    <i class="fas fa-shopping-cart"></i>Orders
                </a>
                <a href="customers.php" class="<?= basename($_SERVER['PHP_SELF']) == 'customers.php' ? 'active' : '' ?>">
                    <i class="fas fa-users"></i>Customers
                
                <a href="inventory.php" class="<?= basename($_SERVER['PHP_SELF']) == 'inventory.php' ? 'active' : '' ?>">
                    <i class="fas fa-warehouse"></i> Inventory 
                </a>
                <a href="../home.php">
                    <i class="fas fa-store"></i> Back to Store
                </a>
                <a href="../logout.php">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </nav>
        </div>
                    <a href="inventory.php" class="nav-link">📉 Inventory Management</a>
                </li>
                <li class="nav-item">
                    <a href="../logout.php" class="nav-link">🚪 Logout</a>
                </li>
            </ul>
        </nav>

        <main class="main-content">
            <div class="page-header">
                <div>
                    <h1>Manage Categories</h1>
                    <p>Organize your products into categories</p>
                </div>
                <button class="btn" onclick="showAddModal()">Add New Category</button>
            </div>

            <div class="search-bar">
                <input type="text" id="categorySearch" class="search-input" placeholder="Search categories...">
            </div>

            <div class="categories-grid">
                <?php foreach ($categories as $category): ?>
                <div class="category-card">
                    <div class="category-header">
                        <div>
                            <div class="category-name"><?= htmlspecialchars($category['name']) ?></div>
                            <?php if ($category['parent_name']): ?>
                            <div class="parent-category">Parent: <?= htmlspecialchars($category['parent_name']) ?></div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <p><?= htmlspecialchars($category['description']) ?></p>

                    <div class="category-stats">
                        <div class="stat-item">
                            <span class="stat-label">Products</span>
                            <span class="stat-value"><?= $category['product_count'] ?></span>
                        </div>
                    </div>

                    <div class="category-actions">
                        <button class="btn" onclick="showEditModal(<?= $category['id'] ?>)">Edit</button>
                        <button class="btn" style="background-color: #dc3545;" 
                                onclick="deleteCategory(<?= $category['id'] ?>, <?= $category['product_count'] ?>)">
                            Delete
                        </button>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </main>
    </div>

    <!-- Add Category Modal -->
    <div id="addModal" class="modal">
        <div class="modal-content">
            <h2>Add New Category</h2>
            <form action="" method="POST">
                <input type="hidden" name="action" value="add">
                <div class="form-group">
                    <label for="name">Category Name</label>
                    <input type="text" id="name" name="name" required>
                </div>
                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea id="description" name="description" rows="3"></textarea>
                </div>
                <div class="form-group">
                    <label for="parent">Parent Category (Optional)</label>
                    <select id="parent" name="parent_id">
                        <option value="">None</option>
                        <?php foreach ($parent_categories as $parent): ?>
                        <option value="<?= $parent['id'] ?>"><?= htmlspecialchars($parent['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <button type="submit" class="btn">Add Category</button>
                    <button type="button" class="btn" onclick="hideModal('addModal')" style="background-color: #6c757d;">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Category Modal -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <h2>Edit Category</h2>
            <form action="" method="POST">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="category_id" id="edit_category_id">
                <div class="form-group">
                    <label for="edit_name">Category Name</label>
                    <input type="text" id="edit_name" name="name" required>
                </div>
                <div class="form-group">
                    <label for="edit_description">Description</label>
                    <textarea id="edit_description" name="description" rows="3"></textarea>
                </div>
                <div class="form-group">
                    <label for="edit_parent">Parent Category (Optional)</label>
                    <select id="edit_parent" name="parent_id">
                        <option value="">None</option>
                        <?php foreach ($parent_categories as $parent): ?>
                        <option value="<?= $parent['id'] ?>"><?= htmlspecialchars($parent['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <button type="submit" class="btn">Update Category</button>
                    <button type="button" class="btn" onclick="hideModal('editModal')" style="background-color: #6c757d;">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function showAddModal() {
            document.getElementById('addModal').classList.add('active');
        }

        function showEditModal(categoryId) {
            // Here you would typically fetch the category data and populate the form
            document.getElementById('edit_category_id').value = categoryId;
            document.getElementById('editModal').classList.add('active');
        }

        function hideModal(modalId) {
            document.getElementById(modalId).classList.remove('active');
        }

        function deleteCategory(categoryId, productCount) {
            if (productCount > 0) {
                if (!confirm(`This category contains ${productCount} products. These products will be uncategorized. Are you sure you want to delete this category?`)) {
                    return;
                }
            } else if (!confirm('Are you sure you want to delete this category?')) {
                return;
            }

            const form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = `
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="category_id" value="${categoryId}">
            `;
            document.body.appendChild(form);
            form.submit();
        }

        // Search functionality
        const categorySearch = document.getElementById('categorySearch');
        const categoryCards = document.querySelectorAll('.category-card');

        categorySearch.addEventListener('input', function(e) {
            const searchTerm = e.target.value.toLowerCase();

            categoryCards.forEach(card => {
                const name = card.querySelector('.category-name').textContent.toLowerCase();
                const description = card.querySelector('p').textContent.toLowerCase();

                if (name.includes(searchTerm) || description.includes(searchTerm)) {
                    card.style.display = '';
                } else {
                    card.style.display = 'none';
                }
            });
        });
    </script>
</body>
</html>
