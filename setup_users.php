<?php
require_once 'config/config.php';
require_once 'config/database.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    
    echo "<h2>Setup Database Users</h2>";
    
    // Cek apakah tabel users sudah ada
    $stmt = $db->query("SHOW TABLES LIKE 'users'");
    if ($stmt->rowCount() == 0) {
        echo "<p style='color: red;'>Tabel users belum ada. Silakan jalankan database/schema.sql terlebih dahulu.</p>";
        exit;
    }
    
    // Cek apakah sudah ada user admin
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM users WHERE username = ?");
    $stmt->execute(['admin']);
    $result = $stmt->fetch();
    
    if ($result['count'] > 0) {
        echo "<p style='color: green;'>✓ User admin sudah ada. Username: admin, Password: admin123</p>";
    } else {
        // Insert admin user
        $stmt = $db->prepare("INSERT INTO users (username, email, password, full_name, role) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute(['admin', 'admin@contentplanner.com', password_hash('admin123', PASSWORD_DEFAULT), 'Administrator', 'admin']);
        echo "<p style='color: green;'>✓ User admin berhasil dibuat. Username: admin, Password: admin123</p>";
    }
    
    // Insert sample users
    $users = [
        ['john_doe', 'john@example.com', 'John Doe', 'user'],
        ['jane_smith', 'jane@example.com', 'Jane Smith', 'user'],
        ['bob_wilson', 'bob@example.com', 'Bob Wilson', 'user'],
        ['alice_brown', 'alice@example.com', 'Alice Brown', 'user']
    ];
    
    $created_users = 0;
    foreach ($users as $user) {
        // Cek apakah user sudah ada
        $stmt = $db->prepare("SELECT COUNT(*) as count FROM users WHERE username = ?");
        $stmt->execute([$user[0]]);
        $result = $stmt->fetch();
        
        if ($result['count'] == 0) {
            $stmt = $db->prepare("INSERT INTO users (username, email, password, full_name, role) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$user[0], $user[1], password_hash('user123', PASSWORD_DEFAULT), $user[2], $user[3]]);
            echo "<p style='color: green;'>✓ User {$user[0]} berhasil dibuat. Password: user123</p>";
            $created_users++;
        } else {
            echo "<p style='color: orange;'>⚠ User {$user[0]} sudah ada.</p>";
        }
    }
    
    // Insert default categories
    $categories = [
        ['Pendidikan', 'Konten edukatif dan informatif', '#3B82F6'],
        ['Hiburan', 'Konten untuk hiburan dan entertainment', '#EF4444'],
        ['Bisnis', 'Konten terkait bisnis dan entrepreneurship', '#10B981'],
        ['Teknologi', 'Konten teknologi dan inovasi', '#8B5CF6'],
        ['Lifestyle', 'Konten gaya hidup dan tips', '#F59E0B']
    ];
    
    $created_categories = 0;
    foreach ($categories as $category) {
        $stmt = $db->prepare("SELECT COUNT(*) as count FROM content_categories WHERE name = ?");
        $stmt->execute([$category[0]]);
        $result = $stmt->fetch();
        
        if ($result['count'] == 0) {
            $stmt = $db->prepare("INSERT INTO content_categories (name, description, color) VALUES (?, ?, ?)");
            $stmt->execute($category);
            echo "<p style='color: green;'>✓ Kategori {$category[0]} berhasil dibuat.</p>";
            $created_categories++;
        } else {
            echo "<p style='color: orange;'>⚠ Kategori {$category[0]} sudah ada.</p>";
        }
    }
    
    // Insert default platforms
    $platforms = [
        ['Instagram', 'instagram.svg', 'https://instagram.com'],
        ['Facebook', 'facebook.svg', 'https://facebook.com'],
        ['Twitter', 'twitter.svg', 'https://twitter.com'],
        ['LinkedIn', 'linkedin.svg', 'https://linkedin.com'],
        ['TikTok', 'tiktok.svg', 'https://tiktok.com'],
        ['YouTube', 'youtube.svg', 'https://youtube.com']
    ];
    
    $created_platforms = 0;
    foreach ($platforms as $platform) {
        $stmt = $db->prepare("SELECT COUNT(*) as count FROM content_platforms WHERE name = ?");
        $stmt->execute([$platform[0]]);
        $result = $stmt->fetch();
        
        if ($result['count'] == 0) {
            $stmt = $db->prepare("INSERT INTO content_platforms (name, icon, base_url, is_active) VALUES (?, ?, ?, ?)");
            $stmt->execute([$platform[0], $platform[1], $platform[2], 1]);
            echo "<p style='color: green;'>✓ Platform {$platform[0]} berhasil dibuat.</p>";
            $created_platforms++;
        } else {
            echo "<p style='color: orange;'>⚠ Platform {$platform[0]} sudah ada.</p>";
        }
    }
    
    // Insert default tags
    $tags = [
        ['Trending', '#EF4444'],
        ['Viral', '#F59E0B'],
        ['Tips', '#10B981'],
        ['Review', '#3B82F6'],
        ['Tutorial', '#8B5CF6'],
        ['News', '#6B7280'],
        ['Inspirasi', '#EC4899'],
        ['Motivasi', '#F97316']
    ];
    
    $created_tags = 0;
    foreach ($tags as $tag) {
        $stmt = $db->prepare("SELECT COUNT(*) as count FROM content_tags WHERE name = ?");
        $stmt->execute([$tag[0]]);
        $result = $stmt->fetch();
        
        if ($result['count'] == 0) {
            $stmt = $db->prepare("INSERT INTO content_tags (name, color) VALUES (?, ?)");
            $stmt->execute($tag);
            echo "<p style='color: green;'>✓ Tag {$tag[0]} berhasil dibuat.</p>";
            $created_tags++;
        } else {
            echo "<p style='color: orange;'>⚠ Tag {$tag[0]} sudah ada.</p>";
        }
    }
    
    echo "<hr>";
    echo "<h3>📊 Ringkasan Setup:</h3>";
    echo "<ul>";
    echo "<li>✓ Admin user: Tersedia</li>";
    echo "<li>✓ Sample users: {$created_users} user baru dibuat</li>";
    echo "<li>✓ Kategori: {$created_categories} kategori baru dibuat</li>";
    echo "<li>✓ Platform: {$created_platforms} platform baru dibuat</li>";
    echo "<li>✓ Tag: {$created_tags} tag baru dibuat</li>";
    echo "</ul>";
    
    echo "<h3> Akun yang Tersedia:</h3>";
    echo "<div style='background: #f0f9ff; padding: 15px; border-radius: 8px; margin: 10px 0;'>";
    echo "<p><strong>👑 Admin:</strong></p>";
    echo "<ul>";
    echo "<li>Username: <code>admin</code></li>";
    echo "<li>Password: <code>admin123</code></li>";
    echo "<li>Akses: Full access ke semua fitur</li>";
    echo "</ul>";
    echo "</div>";
    
    echo "<div style='background: #f0fdf4; padding: 15px; border-radius: 8px; margin: 10px 0;'>";
    echo "<p><strong> User Accounts:</strong></p>";
    echo "<ul>";
    echo "<li>Username: <code>john_doe</code> | Password: <code>user123</code></li>";
    echo "<li>Username: <code>jane_smith</code> | Password: <code>user123</code></li>";
    echo "<li>Username: <code>bob_wilson</code> | Password: <code>user123</code></li>";
    echo "<li>Username: <code>alice_brown</code> | Password: <code>user123</code></li>";
    echo "</ul>";
    echo "</div>";
    
    echo "<p style='color: green; font-weight: bold;'>✅ Setup selesai! Anda bisa login menggunakan akun di atas.</p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}
?>
