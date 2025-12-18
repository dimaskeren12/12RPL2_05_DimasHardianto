<?php
require_once 'config/config.php';
require_once 'config/database.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Update tabel users
    $db->exec("ALTER TABLE users ADD COLUMN status ENUM('active', 'inactive') DEFAULT 'active'");
    $db->exec("ALTER TABLE users ADD COLUMN last_login TIMESTAMP NULL");
    $db->exec("ALTER TABLE users ADD COLUMN login_attempts INT DEFAULT 0");
    $db->exec("ALTER TABLE users ADD COLUMN locked_until TIMESTAMP NULL");
    
    echo "Database berhasil diupdate!";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
