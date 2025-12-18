<?php
session_start();
require_once 'config/config.php';
require_once 'config/database.php';
require_once 'includes/functions.php';

$database = new Database();
$db = $database->getConnection();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Diagnostic Tool - Content Planner</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        h2 { color: #333; border-bottom: 2px solid #007bff; padding-bottom: 10px; }
        table { border-collapse: collapse; width: 100%; margin: 20px 0; }
        th, td { border: 1px solid #ddd; padding: 12px; text-align: left; }
        th { background-color: #007bff; color: white; }
        tr:nth-child(even) { background-color: #f2f2f2; }
        .info { background-color: #d1ecf1; padding: 15px; border-radius: 5px; margin: 20px 0; }
        .success { background-color: #d4edda; padding: 15px; border-radius: 5px; margin: 20px 0; }
        .error { background-color: #f8d7da; padding: 15px; border-radius: 5px; margin: 20px 0; }
    </style>
</head>
<body>
    <h1>🔍 Diagnostic Tool - Content Planner</h1>
    
    <!-- Session Info -->
    <h2>1. Session Information</h2>
    <div class="info">
        <?php if (isset($_SESSION['user_id'])): ?>
            <p><strong>✅ User Logged In</strong></p>
            <ul>
                <li><strong>User ID:</strong> <?php echo $_SESSION['user_id']; ?></li>
                <li><strong>Username:</strong> <?php echo $_SESSION['user']['username'] ?? 'N/A'; ?></li>
                <li><strong>Full Name:</strong> <?php echo $_SESSION['user']['full_name'] ?? 'N/A'; ?></li>
                <li><strong>Email:</strong> <?php echo $_SESSION['user']['email'] ?? 'N/A'; ?></li>
                <li><strong>Role:</strong> <?php echo $_SESSION['user']['role'] ?? 'N/A'; ?></li>
            </ul>
        <?php else: ?>
            <p><strong>❌ No Active Session</strong> - Please login first</p>
        <?php endif; ?>
    </div>

    <!-- All Users -->
    <h2>2. All Users in Database</h2>
    <?php
    $stmt = $db->query("SELECT id, username, full_name, email, role, status FROM users ORDER BY id");
    $users = $stmt->fetchAll();
    ?>
    <p>Total Users: <strong><?php echo count($users); ?></strong></p>
    <table>
        <tr>
            <th>ID</th>
            <th>Username</th>
            <th>Full Name</th>
            <th>Email</th>
            <th>Role</th>
            <th>Status</th>
        </tr>
        <?php foreach ($users as $user): ?>
        <tr>
            <td><?php echo $user['id']; ?></td>
            <td><?php echo htmlspecialchars($user['username']); ?></td>
            <td><?php echo htmlspecialchars($user['full_name']); ?></td>
            <td><?php echo htmlspecialchars($user['email']); ?></td>
            <td><strong><?php echo strtoupper($user['role']); ?></strong></td>
            <td><?php echo $user['status'] ?? 'N/A'; ?></td>
        </tr>
        <?php endforeach; ?>
    </table>

    <!-- All Content Posts -->
    <h2>3. All Content Posts (Query dari all_posts.php)</h2>
    <?php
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
    $all_posts = $stmt->fetchAll();
    ?>
    <div class="success">
        <p><strong>Query Result:</strong> Found <strong><?php echo count($all_posts); ?></strong> total posts</p>
    </div>
    <table>
        <tr>
            <th>ID</th>
            <th>User ID</th>
            <th>Title</th>
            <th>Content (preview)</th>
            <th>Author</th>
            <th>Category</th>
            <th>Status</th>
            <th>Created</th>
        </tr>
        <?php foreach ($all_posts as $post): ?>
        <tr>
            <td><?php echo $post['id']; ?></td>
            <td><?php echo $post['user_id']; ?></td>
            <td><strong><?php echo htmlspecialchars($post['title']); ?></strong></td>
            <td><?php echo htmlspecialchars(substr($post['content'], 0, 30)) . '...'; ?></td>
            <td><?php echo htmlspecialchars($post['author_name']); ?></td>
            <td><?php echo htmlspecialchars($post['category_name'] ?? '-'); ?></td>
            <td><?php echo $post['status']; ?></td>
            <td><?php echo date('d M Y H:i', strtotime($post['created_at'])); ?></td>
        </tr>
        <?php endforeach; ?>
    </table>

    <!-- Current User's Posts -->
    <h2>4. Current User's Posts (Query dari my_posts.php)</h2>
    <?php if (isset($_SESSION['user_id'])): ?>
        <?php
        $stmt = $db->prepare("
            SELECT cp.*, cc.name as category_name 
            FROM content_posts cp 
            LEFT JOIN content_categories cc ON cp.category_id = cc.id 
            WHERE cp.user_id = ? 
            ORDER BY cp.created_at DESC
        ");
        $stmt->execute([$_SESSION['user_id']]);
        $user_posts = $stmt->fetchAll();
        ?>
        <div class="success">
            <p><strong>Query Result:</strong> User ID <?php echo $_SESSION['user_id']; ?> has <strong><?php echo count($user_posts); ?></strong> posts</p>
        </div>
        <table>
            <tr>
                <th>ID</th>
                <th>Title</th>
                <th>Category</th>
                <th>Status</th>
                <th>Created</th>
            </tr>
            <?php foreach ($user_posts as $post): ?>
            <tr>
                <td><?php echo $post['id']; ?></td>
                <td><strong><?php echo htmlspecialchars($post['title']); ?></strong></td>
                <td><?php echo htmlspecialchars($post['category_name'] ?? '-'); ?></td>
                <td><?php echo $post['status']; ?></td>
                <td><?php echo date('d M Y H:i', strtotime($post['created_at'])); ?></td>
            </tr>
            <?php endforeach; ?>
        </table>
    <?php else: ?>
        <div class="error">
            <p>❌ Cannot retrieve user posts - No active session</p>
        </div>
    <?php endif; ?>

    <!-- Posts by User -->
    <h2>5. Posts Distribution by User</h2>
    <?php
    $stmt = $db->query("
        SELECT u.id, u.username, u.full_name, COUNT(cp.id) as post_count
        FROM users u
        LEFT JOIN content_posts cp ON u.id = cp.user_id
        GROUP BY u.id, u.username, u.full_name
        ORDER BY post_count DESC
    ");
    $distribution = $stmt->fetchAll();
    ?>
    <table>
        <tr>
            <th>User ID</th>
            <th>Username</th>
            <th>Full Name</th>
            <th>Post Count</th>
        </tr>
        <?php foreach ($distribution as $dist): ?>
        <tr>
            <td><?php echo $dist['id']; ?></td>
            <td><?php echo htmlspecialchars($dist['username']); ?></td>
            <td><?php echo htmlspecialchars($dist['full_name']); ?></td>
            <td><strong><?php echo $dist['post_count']; ?></strong></td>
        </tr>
        <?php endforeach; ?>
    </table>

    <!-- Raw Query Test -->
    <h2>6. Raw Database Check</h2>
    <?php
    $stmt = $db->query("SELECT COUNT(*) as total FROM content_posts");
    $total_in_db = $stmt->fetch()['total'];
    ?>
    <div class="info">
        <p><strong>Direct count from content_posts table:</strong> <?php echo $total_in_db; ?> records</p>
    </div>

    <hr>
    <p><em>Diagnostic completed at <?php echo date('Y-m-d H:i:s'); ?></em></p>
</body>
</html>
