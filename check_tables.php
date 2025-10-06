<?php
require_once 'config.php';

try {
    // Check if orders table exists
    $stmt = $pdo->query("SHOW TABLES LIKE 'orders'");
    $ordersExists = $stmt->rowCount() > 0;
    
    if (!$ordersExists) {
        echo "Creating orders table...<br>";
        // Create orders table first
        $sql = "CREATE TABLE IF NOT EXISTS orders (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            total_amount DECIMAL(10,2) NOT NULL,
            status ENUM('pending', 'processing', 'shipped', 'delivered', 'cancelled') NOT NULL DEFAULT 'pending',
            shipping_address TEXT NOT NULL,
            billing_address TEXT NOT NULL,
            payment_method VARCHAR(50) NOT NULL,
            payment_status ENUM('pending', 'paid', 'failed', 'refunded') NOT NULL DEFAULT 'pending',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8";
        $pdo->exec($sql);
        echo "Orders table created.<br>";
    } else {
        echo "Orders table exists.<br>";
    }

    // Now create order_status_history table
    echo "Creating order_status_history table...<br>";
    $sql = "CREATE TABLE IF NOT EXISTS order_status_history (
        id INT AUTO_INCREMENT PRIMARY KEY,
        order_id INT NOT NULL,
        status VARCHAR(50) NOT NULL,
        notes TEXT,
        updated_by INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8";
    $pdo->exec($sql);
    echo "Basic table created.<br>";

    // Add foreign keys
    echo "Adding foreign keys...<br>";
    try {
        $sql = "ALTER TABLE order_status_history 
                ADD CONSTRAINT fk_order_status_history_order 
                FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE";
        $pdo->exec($sql);
        echo "Added order_id foreign key.<br>";
    } catch (PDOException $e) {
        echo "Error adding order_id foreign key: " . $e->getMessage() . "<br>";
    }

    try {
        $sql = "ALTER TABLE order_status_history 
                ADD CONSTRAINT fk_order_status_history_user 
                FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL";
        $pdo->exec($sql);
        echo "Added updated_by foreign key.<br>";
    } catch (PDOException $e) {
        echo "Error adding updated_by foreign key: " . $e->getMessage() . "<br>";
    }

    echo "Process completed.";
} catch(PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
