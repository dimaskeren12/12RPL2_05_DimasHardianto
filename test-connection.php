<?php
require_once 'config/config.php';
require_once 'config/database.php';

echo "<h2>Test Koneksi Database</h2>";

try {
    $database = new Database();
    $db = $database->getConnection();
    
    if ($db) {
        echo "<p style='color: green;'>✅ Koneksi database berhasil!</p>";
        
        // Test query
        $stmt = $db->query("SELECT VERSION() as version");
        $version = $stmt->fetch();
        echo "<p>MySQL Version: " . $version['version'] . "</p>";
        
        // Cek database
        $stmt = $db->query("SELECT DATABASE() as db_name");
        $db_name = $stmt->fetch();
        echo "<p>Database: " . $db_name['db_name'] . "</p>";
        
        // Cek tabel
        $stmt = $db->query("SHOW TABLES");
        $tables = $stmt->fetchAll();
        
        if (count($tables) > 0) {
            echo "<p style='color: green;'>✅ Tabel ditemukan:</p>";
            echo "<ul>";
            foreach ($tables as $table) {
                echo "<li>" . $table[0] . "</li>";
            }
            echo "</ul>";
        } else {
            echo "<p style='color: orange;'>⚠️ Belum ada tabel. Silakan jalankan install.php</p>";
        }
        
    } else {
        echo "<p style='color: red;'>❌ Gagal koneksi ke database</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}
?>
