<?php
require_once 'config.php';

try {
    // First create table without foreign keys
    $sql = "CREATE TABLE IF NOT EXISTS order_status_history (
        id INT AUTO_INCREMENT PRIMARY KEY,
        order_id INT NOT NULL,
        status VARCHAR(50) NOT NULL,
        notes TEXT,
        updated_by INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8";
    
    $pdo->exec($sql);
    
    // Then add foreign keys
    $sql = "ALTER TABLE order_status_history 
            ADD CONSTRAINT fk_order_status_history_order 
            FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE";
    $pdo->exec($sql);
    
    $sql = "ALTER TABLE order_status_history 
            ADD CONSTRAINT fk_order_status_history_user 
            FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL";
    $pdo->exec($sql);
    
    echo "Table order_status_history created successfully with foreign keys";
} catch(PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
