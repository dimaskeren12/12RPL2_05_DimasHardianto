<?php
require_once 'config/config.php';
require_once 'config/database.php';

$database = new Database();
$db = $database->getConnection();

echo "<h2>Debug Scheduled Posts</h2>";

// Check if scheduled_posts table exists and has data
echo "<h3>1. Scheduled Posts Table:</h3>";
try {
    $stmt = $db->query("SELECT COUNT(*) as total FROM scheduled_posts");
    $total = $stmt->fetch()['total'];
    echo "<p>Total scheduled posts: <strong>$total</strong></p>";
    
    if ($total > 0) {
        $stmt = $db->query("SELECT * FROM scheduled_posts LIMIT 5");
        $posts = $stmt->fetchAll();
        echo "<table border='1'>";
        echo "<tr><th>ID</th><th>Post ID</th><th>Platform ID</th><th>Scheduled At</th><th>Status</th></tr>";
        foreach ($posts as $post) {
            echo "<tr>";
            echo "<td>{$post['id']}</td>";
            echo "<td>{$post['post_id']}</td>";
            echo "<td>{$post['platform_id']}</td>";
            echo "<td>{$post['scheduled_at']}</td>";
            echo "<td>{$post['status']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}

echo "<h3>2. Today's Scheduled Posts Query:</h3>";
try {
    $stmt = $db->query("
        SELECT sp.*, cp.title, cpl.name as platform_name, COALESCE(u.full_name, 'User Dihapus') as full_name 
        FROM scheduled_posts sp 
        JOIN content_posts cp ON sp.post_id = cp.id 
        JOIN content_platforms cpl ON sp.platform_id = cpl.id 
        LEFT JOIN users u ON cp.user_id = u.id 
        WHERE DATE(sp.scheduled_at) = CURDATE() 
        ORDER BY sp.scheduled_at ASC
    ");
    $today_schedule = $stmt->fetchAll();
    
    echo "<p>Found <strong>" . count($today_schedule) . "</strong> posts scheduled for today</p>";
    
    if (!empty($today_schedule)) {
        echo "<table border='1'>";
        echo "<tr><th>Title</th><th>Author</th><th>Platform</th><th>Scheduled Time</th></tr>";
        foreach ($today_schedule as $schedule) {
            echo "<tr>";
            echo "<td>{$schedule['title']}</td>";
            echo "<td>{$schedule['full_name']}</td>";
            echo "<td>{$schedule['platform_name']}</td>";
            echo "<td>{$schedule['scheduled_at']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}

echo "<h3>3. Content Platforms Table:</h3>";
try {
    $stmt = $db->query("SELECT COUNT(*) as total FROM content_platforms");
    $total = $stmt->fetch()['total'];
    echo "<p>Total platforms: <strong>$total</strong></p>";
    
    if ($total > 0) {
        $stmt = $db->query("SELECT * FROM content_platforms");
        $platforms = $stmt->fetchAll();
        echo "<table border='1'>";
        echo "<tr><th>ID</th><th>Name</th><th>Status</th></tr>";
        foreach ($platforms as $platform) {
            echo "<tr>";
            echo "<td>{$platform['id']}</td>";
            echo "<td>{$platform['name']}</td>";
            echo "<td>" . ($platform['status'] ?? 'N/A') . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}

echo "<h3>4. Recent Activities (for comparison):</h3>";
$stmt = $db->query("
    SELECT 'post' as type, cp.title, COALESCE(u.full_name, 'User Dihapus') as full_name, cp.created_at 
    FROM content_posts cp 
    LEFT JOIN users u ON cp.user_id = u.id 
    ORDER BY cp.created_at DESC 
    LIMIT 5
");
$recent_activities = $stmt->fetchAll();

echo "<p>Found <strong>" . count($recent_activities) . "</strong> recent activities</p>";
echo "<table border='1'>";
echo "<tr><th>Title</th><th>Author</th><th>Created At</th></tr>";
foreach ($recent_activities as $activity) {
    echo "<tr>";
    echo "<td>{$activity['title']}</td>";
    echo "<td>{$activity['full_name']}</td>";
    echo "<td>{$activity['created_at']}</td>";
    echo "</tr>";
}
echo "</table>";

echo "<p><strong>Current Date:</strong> " . date('Y-m-d') . "</p>";
echo "<p><strong>Current DateTime:</strong> " . date('Y-m-d H:i:s') . "</p>";
?>
