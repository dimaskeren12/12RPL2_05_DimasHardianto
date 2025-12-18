<?php
require_once 'config/config.php';
require_once 'config/database.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    
    echo "<h2>Membuat Akun User Default</h2>";
    
    // Daftar user default
    $default_users = [
        [
            'username' => 'admin',
            'email' => 'admin@contentplanner.com',
            'password' => 'admin123',
            'full_name' => 'Administrator',
            'role' => 'admin',
            'bio' => 'System Administrator',
            'department' => 'IT'
        ],
        [
            'username' => 'editor1',
            'email' => 'editor1@contentplanner.com',
            'password' => 'editor123',
            'full_name' => 'Sarah Johnson',
            'role' => 'editor',
            'bio' => 'Content Editor & Social Media Manager',
            'department' => 'Marketing'
        ],
        [
            'username' => 'editor2',
            'email' => 'editor2@contentplanner.com',
            'password' => 'editor123',
            'full_name' => 'Michael Chen',
            'role' => 'editor',
            'bio' => 'Creative Content Writer',
            'department' => 'Marketing'
        ],
        [
            'username' => 'user1',
            'email' => 'user1@contentplanner.com',
            'password' => 'user123',
            'full_name' => 'Emma Wilson',
            'role' => 'user',
            'bio' => 'Digital Marketing Specialist',
            'department' => 'Marketing'
        ],
        [
            'username' => 'user2',
            'email' => 'user2@contentplanner.com',
            'password' => 'user123',
            'full_name' => 'David Rodriguez',
            'role' => 'user',
            'bio' => 'Social Media Coordinator',
            'department' => 'Marketing'
        ],
        [
            'username' => 'viewer1',
            'email' => 'viewer1@contentplanner.com',
            'password' => 'viewer123',
            'full_name' => 'Lisa Anderson',
            'role' => 'viewer',
            'bio' => 'Marketing Analyst',
            'department' => 'Analytics'
        ],
        [
            'username' => 'designer1',
            'email' => 'designer1@contentplanner.com',
            'password' => 'designer123',
            'full_name' => 'Alex Thompson',
            'role' => 'user',
            'bio' => 'Graphic Designer',
            'department' => 'Creative'
        ],
        [
            'username' => 'copywriter1',
            'email' => 'copywriter1@contentplanner.com',
            'password' => 'copywriter123',
            'full_name' => 'Jessica Brown',
            'role' => 'user',
            'bio' => 'Content Writer & Copywriter',
            'department' => 'Creative'
        ]
    ];
    
    foreach ($default_users as $user) {
        // Cek apakah user sudah ada
        $stmt = $db->prepare("SELECT COUNT(*) FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$user['username'], $user['email']]);
        
        if ($stmt->fetchColumn() == 0) {
            // Hash password
            $password_hash = password_hash($user['password'], PASSWORD_DEFAULT);
            
            // Insert user
            $stmt = $db->prepare("INSERT INTO users (username, email, password, full_name, role, bio, department, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'active')");
            $stmt->execute([
                $user['username'],
                $user['email'],
                $password_hash,
                $user['full_name'],
                $user['role'],
                $user['bio'],
                $user['department']
            ]);
            
            echo "✅ Created user: <strong>{$user['username']}</strong> ({$user['full_name']}) - Role: {$user['role']}<br>";
            echo "&nbsp;&nbsp;&nbsp;&nbsp;Email: {$user['email']} | Password: {$user['password']}<br><br>";
        } else {
            echo "⏭️ User <strong>{$user['username']}</strong> already exists<br><br>";
        }
    }
    
    echo "<h3>✅ Default users creation completed!</h3>";
    echo "<p><strong>Login Credentials:</strong></p>";
    echo "<ul>";
    echo "<li><strong>Admin:</strong> admin / admin123</li>";
    echo "<li><strong>Editors:</strong> editor1, editor2 / editor123</li>";
    echo "<li><strong>Users:</strong> user1, user2 / user123</li>";
    echo "<li><strong>Viewer:</strong> viewer1 / viewer123</li>";
    echo "<li><strong>Designer:</strong> designer1 / designer123</li>";
    echo "<li><strong>Copywriter:</strong> copywriter1 / copywriter123</li>";
    echo "</ul>";
    echo "<p><a href='login.php'>Go to Login</a> | <a href='pages/register.php'>Register New User</a></p>";
    
} catch (Exception $e) {
    echo "<h3>❌ Error: " . $e->getMessage() . "</h3>";
}
?>
