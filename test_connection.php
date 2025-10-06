<?php
require_once 'config.php';

if (isset($pdo)) {
    echo "Database connection successful!";
    echo "\nCurrent database: " . $dbname;
    
    // Test if tables exist
    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    echo "\nExisting tables: " . implode(", ", $tables);
} else {
    echo "Database connection failed!";
}
?>
