<?php
require_once 'config/config.php';
require_once 'config/database.php';

$database = new Database();
$db = $database->getConnection();

echo "<h2>Test Query - All Posts</h2>";

// Query yang sama dengan all_posts.php
$stmt = $db->query("
    SELECT cp.*, 
           COALESCE(u.full_name, 'User Dihapus') as author_name, 
           COALESCE(u.email, '-') as author_email, 
           cc.name as category_name 
    FROM content_posts cp 
    LEFT JOIN users u ON cp.user_id = u.id 
    LEFT JOIN content_categories cc ON cp.category_id = cc.id 
    ORDER BY cp.created_at DESC
");
$posts = $stmt->fetchAll();

echo "<p>Total konten ditemukan: <strong>" . count($posts) . "</strong></p>";

echo "<table border='1' cellpadding='10' style='border-collapse: collapse;'>";
echo "<tr>
        <th>ID</th>
        <th>User ID</th>
        <th>Title</th>
        <th>Author</th>
        <th>Email</th>
        <th>Category</th>
        <th>Status</th>
        <th>Created At</th>
      </tr>";

foreach ($posts as $post) {
    echo "<tr>";
    echo "<td>" . htmlspecialchars($post['id']) . "</td>";
    echo "<td>" . htmlspecialchars($post['user_id']) . "</td>";
    echo "<td>" . htmlspecialchars($post['title']) . "</td>";
    echo "<td>" . htmlspecialchars($post['author_name']) . "</td>";
    echo "<td>" . htmlspecialchars($post['author_email']) . "</td>";
    echo "<td>" . htmlspecialchars($post['category_name'] ?? '-') . "</td>";
    echo "<td>" . htmlspecialchars($post['status']) . "</td>";
    echo "<td>" . htmlspecialchars($post['created_at']) . "</td>";
    echo "</tr>";
}

echo "</table>";

echo "<hr>";
echo "<h2>Test Query - Users</h2>";

$stmt = $db->query("SELECT * FROM users ORDER BY id");
$users = $stmt->fetchAll();

echo "<p>Total users: <strong>" . count($users) . "</strong></p>";

echo "<table border='1' cellpadding='10' style='border-collapse: collapse;'>";
echo "<tr><th>ID</th><th>Username</th><th>Full Name</th><th>Email</th><th>Role</th></tr>";

foreach ($users as $user) {
    echo "<tr>";
    echo "<td>" . htmlspecialchars($user['id']) . "</td>";
    echo "<td>" . htmlspecialchars($user['username']) . "</td>";
    echo "<td>" . htmlspecialchars($user['full_name']) . "</td>";
    echo "<td>" . htmlspecialchars($user['email']) . "</td>";
    echo "<td>" . htmlspecialchars($user['role']) . "</td>";
    echo "</tr>";
}

echo "</table>";
?>
