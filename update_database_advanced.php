<?php
require_once 'config/config.php';
require_once 'config/database.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    
    echo "<h2>Update Database Schema</h2>";
    
    // Function to check if column exists
    function columnExists($db, $table, $column) {
        $stmt = $db->prepare("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_NAME = ? AND COLUMN_NAME = ? AND TABLE_SCHEMA = DATABASE()");
        $stmt->execute([$table, $column]);
        return $stmt->fetchColumn() > 0;
    }
    
    // Function to add column if not exists
    function addColumnIfNotExists($db, $table, $column, $definition) {
        if (!columnExists($db, $table, $column)) {
            $db->exec("ALTER TABLE {$table} ADD COLUMN {$column} {$definition}");
            echo "✅ Added column {$table}.{$column}<br>";
        } else {
            echo "⏭️ Column {$table}.{$column} already exists<br>";
        }
    }
    
    // Create new tables
    $tables = [
        'content_assignments' => "
            CREATE TABLE IF NOT EXISTS content_assignments (
                id INT PRIMARY KEY AUTO_INCREMENT,
                post_id INT NOT NULL,
                assigned_to INT NOT NULL,
                assigned_by INT NOT NULL,
                role VARCHAR(50) DEFAULT 'reviewer',
                status ENUM('pending', 'in_progress', 'completed', 'rejected') DEFAULT 'pending',
                notes TEXT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (post_id) REFERENCES content_posts(id) ON DELETE CASCADE,
                FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE CASCADE,
                FOREIGN KEY (assigned_by) REFERENCES users(id) ON DELETE CASCADE
            )
        ",
        'content_comments' => "
            CREATE TABLE IF NOT EXISTS content_comments (
                id INT PRIMARY KEY AUTO_INCREMENT,
                post_id INT NOT NULL,
                user_id INT NOT NULL,
                comment TEXT NOT NULL,
                parent_id INT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (post_id) REFERENCES content_posts(id) ON DELETE CASCADE,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                FOREIGN KEY (parent_id) REFERENCES content_comments(id) ON DELETE CASCADE
            )
        ",
        'content_mentions' => "
            CREATE TABLE IF NOT EXISTS content_mentions (
                id INT PRIMARY KEY AUTO_INCREMENT,
                post_id INT NOT NULL,
                mentioned_user_id INT NOT NULL,
                mentioned_by INT NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (post_id) REFERENCES content_posts(id) ON DELETE CASCADE,
                FOREIGN KEY (mentioned_user_id) REFERENCES users(id) ON DELETE CASCADE,
                FOREIGN KEY (mentioned_by) REFERENCES users(id) ON DELETE CASCADE
            )
        ",
        'notifications' => "
            CREATE TABLE IF NOT EXISTS notifications (
                id INT PRIMARY KEY AUTO_INCREMENT,
                user_id INT NOT NULL,
                title VARCHAR(255) NOT NULL,
                message TEXT NOT NULL,
                type ENUM('info', 'warning', 'success', 'error') DEFAULT 'info',
                is_read BOOLEAN DEFAULT FALSE,
                related_type VARCHAR(50),
                related_id INT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            )
        ",
        'content_templates' => "
            CREATE TABLE IF NOT EXISTS content_templates (
                id INT PRIMARY KEY AUTO_INCREMENT,
                user_id INT NOT NULL,
                name VARCHAR(255) NOT NULL,
                title VARCHAR(255),
                content TEXT,
                hashtags TEXT,
                category_id INT,
                image_url VARCHAR(500),
                is_public BOOLEAN DEFAULT FALSE,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                FOREIGN KEY (category_id) REFERENCES content_categories(id) ON DELETE SET NULL
            )
        "
    ];
    
    echo "<h3>Creating new tables...</h3>";
    foreach ($tables as $table_name => $sql) {
        try {
            $db->exec($sql);
            echo "✅ Created table: {$table_name}<br>";
        } catch (Exception $e) {
            echo "⏭️ Table {$table_name} already exists or error: " . $e->getMessage() . "<br>";
        }
    }
    
    echo "<h3>Updating content_posts table...</h3>";
    addColumnIfNotExists($db, 'content_posts', 'hashtags', 'TEXT');
    addColumnIfNotExists($db, 'content_posts', 'external_link', 'VARCHAR(500)');
    addColumnIfNotExists($db, 'content_posts', 'approval_status', "ENUM('pending', 'approved', 'rejected') DEFAULT 'approved'");
    addColumnIfNotExists($db, 'content_posts', 'approved_by', 'INT NULL');
    addColumnIfNotExists($db, 'content_posts', 'approved_at', 'TIMESTAMP NULL');
    addColumnIfNotExists($db, 'content_posts', 'template_id', 'INT NULL');
    
    echo "<h3>Updating users table...</h3>";
    addColumnIfNotExists($db, 'users', 'bio', 'TEXT');
    addColumnIfNotExists($db, 'users', 'avatar', 'VARCHAR(500)');
    addColumnIfNotExists($db, 'users', 'phone', 'VARCHAR(20)');
    addColumnIfNotExists($db, 'users', 'department', 'VARCHAR(100)');
    addColumnIfNotExists($db, 'users', 'notification_settings', 'JSON');
    addColumnIfNotExists($db, 'users', 'status', "ENUM('active', 'inactive') DEFAULT 'active'");
    addColumnIfNotExists($db, 'users', 'last_login', 'TIMESTAMP NULL');
    addColumnIfNotExists($db, 'users', 'login_attempts', 'INT DEFAULT 0');
    addColumnIfNotExists($db, 'users', 'locked_until', 'TIMESTAMP NULL');
    
    echo "<h3>✅ Database update completed successfully!</h3>";
    echo "<p><a href='index.php?page=dashboard'>Go to Dashboard</a></p>";
    
} catch (Exception $e) {
    echo "<h3>❌ Error: " . $e->getMessage() . "</h3>";
}
?>
