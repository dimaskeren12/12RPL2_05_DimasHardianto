<?php
require_once 'config/config.php';
require_once 'config/database.php';
require_once 'includes/functions.php';

$database = new Database();
$db = $database->getConnection();

echo "<h2>Debug Dashboard Data</h2>";

// Posts by status
echo "<h3>Posts by Status:</h3>";
$stmt = $db->query("SELECT status, COUNT(*) as count FROM content_posts GROUP BY status");
$posts_by_status = [];
while ($row = $stmt->fetch()) {
    $posts_by_status[$row['status']] = $row['count'];
    echo "<p>{$row['status']}: {$row['count']}</p>";
}

echo "<h3>Posts by Status Array:</h3>";
echo "<pre>";
print_r($posts_by_status);
echo "</pre>";

// Top users by post count
echo "<h3>Top Users Query:</h3>";
$stmt = $db->query("
    SELECT u.full_name, COUNT(cp.id) as post_count 
    FROM users u 
    LEFT JOIN content_posts cp ON u.id = cp.user_id 
    GROUP BY u.id, u.full_name 
    ORDER BY post_count DESC 
    LIMIT 5
");
$top_users = $stmt->fetchAll();

echo "<p>Found " . count($top_users) . " users:</p>";
foreach ($top_users as $user) {
    echo "<p>{$user['full_name']}: {$user['post_count']} posts</p>";
}

echo "<h3>Top Users Array:</h3>";
echo "<pre>";
print_r($top_users);
echo "</pre>";

// Raw content_posts data
echo "<h3>Raw content_posts data:</h3>";
$stmt = $db->query("SELECT id, user_id, title, status FROM content_posts ORDER BY id");
$all_posts = $stmt->fetchAll();
echo "<table border='1'>";
echo "<tr><th>ID</th><th>User ID</th><th>Title</th><th>Status</th></tr>";
foreach ($all_posts as $post) {
    echo "<tr>";
    echo "<td>{$post['id']}</td>";
    echo "<td>{$post['user_id']}</td>";
    echo "<td>{$post['title']}</td>";
    echo "<td>{$post['status']}</td>";
    echo "</tr>";
}
echo "</table>";
?>
