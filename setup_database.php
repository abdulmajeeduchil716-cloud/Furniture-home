<?php
$host = 'localhost';
$username = 'root';
$password = '';
$dbname = 'furniture_home';

try {
    // Create new PDO instance without database name
    $pdo = new PDO("mysql:host=$host", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Create the database
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbname` CHARACTER SET utf8 COLLATE utf8_general_ci");
    echo "Database created successfully!<br>";
    
    // Connect to the new database
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Create users table
    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(30) NOT NULL,
        email VARCHAR(50) NOT NULL,
        password VARCHAR(60) NOT NULL,
        role ENUM('admin', 'user') NOT NULL DEFAULT 'user',
        security_question_1 VARCHAR(100) NOT NULL,
        security_answer_1 VARCHAR(100) NOT NULL,
        security_question_2 VARCHAR(100) NOT NULL,
        security_answer_2 VARCHAR(100) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_username (username),
        UNIQUE KEY unique_email (email)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8");
    echo "Users table created successfully!<br>";
    
    // Create password_resets table
    $pdo->exec("CREATE TABLE IF NOT EXISTS password_resets (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        token VARCHAR(64) NOT NULL,
        expires_at TIMESTAMP NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_token (token),
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8");
    echo "Password resets table created successfully!<br>";
    
    // Create default admin account
    $admin_username = 'admin';
    $admin_email = 'admin@example.com';
    $admin_password = password_hash('admin123', PASSWORD_DEFAULT);
    
    $stmt = $pdo->prepare("INSERT INTO users (username, email, password, role, security_question_1, security_answer_1, security_question_2, security_answer_2) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([
        $admin_username,
        $admin_email,
        $admin_password,
        'admin',
        'What is your favorite color?',
        'blue',
        'What is your lucky number?',
        '7'
    ]);
    echo "Admin account created successfully!<br><br>";
    
    echo "Setup complete! You can now:<br>";
    echo "1. Login with these credentials:<br>";
    echo "- Email: admin@example.com<br>";
    echo "- Password: admin123<br><br>";
    echo "<a href='login.php'>Go to Login Page</a>";
    
} catch(PDOException $e) {
    die("Error: " . $e->getMessage());
}
?>
