<?php
// Cek apakah user sudah login dan admin
if (!is_logged_in() || $_SESSION['user']['role'] !== 'admin') {
    redirect('login.php');
}

$database = new Database();
$db = $database->getConnection();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'approve') {
            $post_id = $_POST['post_id'];
            $stmt = $db->prepare("UPDATE content_posts SET status = 'approved' WHERE id = ?");
            $stmt->execute([$post_id]);
            $success = "Konten berhasil disetujui!";
        } elseif ($_POST['action'] === 'reject') {
            $post_id = $_POST['post_id'];
            $reason = sanitize_input($_POST['rejection_reason']);
            $stmt = $db->prepare("UPDATE content_posts SET status = 'rejected', rejection_reason = ? WHERE id = ?");
            $stmt->execute([$reason, $post_id]);
            $success = "Konten berhasil ditolak!";
        } elseif ($_POST['action'] === 'delete') {
            $post_id = $_POST['post_id'];
            $stmt = $db->prepare("DELETE FROM content_posts WHERE id = ?");
            $stmt->execute([$post_id]);
            $success = "Konten berhasil dihapus!";
        }
    }
}

// Get comprehensive statistics
$stats = [];

// Total users
$stmt = $db->query("SELECT COUNT(*) as total FROM users");
$stats['total_users'] = $stmt->fetch()['total'];

// Active users
$stmt = $db->query("SELECT COUNT(*) as total FROM users WHERE status = 'active'");
$stats['active_users'] = $stmt->fetch()['total'];

// Total posts
$stmt = $db->query("SELECT COUNT(*) as total FROM content_posts");
$stats['total_posts'] = $stmt->fetch()['total'];

// Posts by status
$stmt = $db->query("SELECT status, COUNT(*) as count FROM content_posts GROUP BY status");
$posts_by_status = [];
while ($row = $stmt->fetch()) {
    $posts_by_status[$row['status']] = $row['count'];
}

// Recent activities
$stmt = $db->query("
    SELECT 'post' as type, cp.title, COALESCE(u.full_name, 'User Dihapus') as full_name, cp.created_at 
    FROM content_posts cp 
    LEFT JOIN users u ON cp.user_id = u.id 
    ORDER BY cp.created_at DESC 
    LIMIT 10
");
$recent_activities = $stmt->fetchAll();

// Top users by post count
$stmt = $db->query("
    SELECT u.full_name, COUNT(cp.id) as post_count 
    FROM users u 
    LEFT JOIN content_posts cp ON u.id = cp.user_id 
    GROUP BY u.id, u.full_name 
    ORDER BY post_count DESC 
    LIMIT 5
");
$top_users = $stmt->fetchAll();

// Scheduled posts for today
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
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - <?php echo APP_NAME; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="assets/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="bg-gray-100 min-h-screen flex flex-col">
    <?php include 'includes/header.php'; ?>
    
    <main class="flex-1 container mx-auto px-4 py-8">
        <!-- Header -->
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900 mb-2">Admin Dashboard</h1>
            <p class="text-gray-600">Kelola dan pantau seluruh sistem Content Planner</p>
        </div>

        <!-- Stats Overview -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <!-- Total Users -->
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center">
                    <div class="p-2 bg-blue-100 rounded-lg">
                        <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.5 2.5 0 11-5 0 2.5 2.5 0 015 0z"></path>
                        </svg>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Total Users</p>
                        <p class="text-2xl font-semibold text-gray-900"><?php echo $stats['total_users']; ?></p>
                        <p class="text-xs text-green-600"><?php echo $stats['active_users']; ?> aktif</p>
                    </div>
                </div>
            </div>

            <!-- Total Posts -->
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center">
                    <div class="p-2 bg-green-100 rounded-lg">
                        <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                        </svg>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Total Konten</p>
                        <p class="text-2xl font-semibold text-gray-900"><?php echo $stats['total_posts']; ?></p>
                        <p class="text-xs text-blue-600"><?php echo ($posts_by_status['published'] ?? 0); ?> dipublikasi</p>
                    </div>
                </div>
            </div>

            <!-- Draft Posts -->
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center">
                    <div class="p-2 bg-yellow-100 rounded-lg">
                        <svg class="w-6 h-6 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                        </svg>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Draft</p>
                        <p class="text-2xl font-semibold text-gray-900"><?php echo ($posts_by_status['draft'] ?? 0); ?></p>
                        <p class="text-xs text-yellow-600">Menunggu review</p>
                    </div>
                </div>
            </div>

            <!-- Scheduled Posts -->
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center">
                    <div class="p-2 bg-purple-100 rounded-lg">
                        <svg class="w-6 h-6 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                        </svg>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Terjadwal</p>
                        <p class="text-2xl font-semibold text-gray-900"><?php echo ($posts_by_status['scheduled'] ?? 0); ?></p>
                        <p class="text-xs text-purple-600">Akan dipublikasi</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Charts and Analytics -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
            <!-- Posts Status Chart -->
            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Status Konten</h3>
                <canvas id="postsStatusChart" width="400" height="200"></canvas>
            </div>

            <!-- Top Users -->
            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Top Contributors</h3>
                <div class="space-y-4">
                    <?php foreach ($top_users as $index => $user): ?>
                        <div class="flex items-center justify-between">
                            <div class="flex items-center">
                                <div class="w-8 h-8 bg-blue-100 rounded-full flex items-center justify-center mr-3">
                                    <span class="text-blue-600 font-semibold text-sm"><?php echo $index + 1; ?></span>
                                </div>
                                <div>
                                    <p class="font-medium text-gray-900"><?php echo htmlspecialchars($user['full_name']); ?></p>
                                    <p class="text-sm text-gray-500"><?php echo $user['post_count']; ?> konten</p>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Today's Schedule and Recent Activities -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Today's Schedule -->
            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Jadwal Hari Ini</h3>
                <?php if (empty($today_schedule)): ?>
                    <p class="text-gray-500 text-center py-4">Tidak ada posting terjadwal hari ini</p>
                <?php else: ?>
                    <div class="space-y-3">
                        <?php foreach ($today_schedule as $schedule): ?>
                            <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                                <div>
                                    <p class="font-medium text-gray-900"><?php echo htmlspecialchars($schedule['title']); ?></p>
                                    <p class="text-sm text-gray-600"><?php echo htmlspecialchars($schedule['platform_name']); ?></p>
                                    <p class="text-xs text-gray-500">Oleh: <?php echo htmlspecialchars($schedule['full_name']); ?></p>
                                </div>
                                <div class="text-right">
                                    <p class="text-sm font-medium text-gray-900"><?php echo date('H:i', strtotime($schedule['scheduled_at'])); ?></p>
                                    <span class="px-2 py-1 text-xs rounded-full bg-yellow-100 text-yellow-800">
                                        <?php echo ucfirst($schedule['status']); ?>
                                    </span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Recent Activities -->
            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Aktivitas Terbaru</h3>
                <div class="space-y-3">
                    <?php foreach ($recent_activities as $activity): ?>
                        <div class="flex items-start">
                            <div class="w-2 h-2 bg-blue-500 rounded-full mt-2 mr-3"></div>
                            <div>
                                <p class="text-sm text-gray-900">
                                    <span class="font-medium"><?php echo htmlspecialchars($activity['full_name']); ?></span>
                                    membuat konten baru
                                </p>
                                <p class="text-xs text-gray-500"><?php echo htmlspecialchars($activity['title']); ?></p>
                                <p class="text-xs text-gray-400"><?php echo date('d M Y H:i', strtotime($activity['created_at'])); ?></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="mt-8 bg-white rounded-lg shadow p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">Aksi Cepat</h3>
            <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-6 gap-4">
                <a href="index.php?page=users" class="bg-blue-600 text-white p-4 rounded-lg hover:bg-blue-700 transition duration-200 text-center">
                    <svg class="w-6 h-6 mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.5 2.5 0 11-5 0 2.5 2.5 0 015 0z"></path>
                    </svg>
                    <p class="text-sm">Kelola User</p>
                </a>
                
                <a href="index.php?page=all_posts" class="bg-green-600 text-white p-4 rounded-lg hover:bg-green-700 transition duration-200 text-center">
                    <svg class="w-6 h-6 mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                    </svg>
                    <p class="text-sm">Semua Konten</p>
                </a>
                
                <a href="index.php?page=global_calendar" class="bg-purple-600 text-white p-4 rounded-lg hover:bg-purple-700 transition duration-200 text-center">
                    <svg class="w-6 h-6 mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                    </svg>
                    <p class="text-sm">Kalender Global</p>
                </a>
                
                <a href="index.php?page=analytics" class="bg-yellow-600 text-white p-4 rounded-lg hover:bg-yellow-700 transition duration-200 text-center">
                    <svg class="w-6 h-6 mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                    </svg>
                    <p class="text-sm">Analytics</p>
                </a>
                
                <a href="index.php?page=platforms" class="bg-red-600 text-white p-4 rounded-lg hover:bg-red-700 transition duration-200 text-center">
                    <svg class="w-6 h-6 mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9v-9m0-9v9"></path>
                    </svg>
                    <p class="text-sm">Platform</p>
                </a>
                
                <a href="index.php?page=settings" class="bg-gray-600 text-white p-4 rounded-lg hover:bg-gray-700 transition duration-200 text-center">
                    <svg class="w-6 h-6 mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                    </svg>
                    <p class="text-sm">Pengaturan</p>
                </a>
            </div>
        </div>
    </main>

    <?php include 'includes/footer.php'; ?>

    <script>
        // Posts Status Chart
        const ctx = document.getElementById('postsStatusChart').getContext('2d');
        new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: ['Draft', 'Scheduled', 'Published', 'Failed'],
                datasets: [{
                    data: [
                        <?php echo ($posts_by_status['draft'] ?? 0); ?>,
                        <?php echo ($posts_by_status['scheduled'] ?? 0); ?>,
                        <?php echo ($posts_by_status['published'] ?? 0); ?>,
                        <?php echo ($posts_by_status['failed'] ?? 0); ?>
                    ],
                    backgroundColor: [
                        '#F3F4F6',
                        '#8B5CF6',
                        '#10B981',
                        '#EF4444'
                    ],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });
    </script>
</body>
</html>
```

```php:pages/all_posts.php
<?php
// Cek apakah user sudah login dan admin
if (!is_logged_in() || $_SESSION['user']['role'] !== 'admin') {
    redirect('login.php');
}

$database = new Database();
$db = $database->getConnection();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'approve') {
            $post_id = $_POST['post_id'];
            $stmt = $db->prepare("UPDATE content_posts SET status = 'approved' WHERE id = ?");
            $stmt->execute([$post_id]);
            $success = "Konten berhasil disetujui!";
        } elseif ($_POST['action'] === 'reject') {
            $post_id = $_POST['post_id'];
            $reason = sanitize_input($_POST['rejection_reason']);
            $stmt = $db->prepare("UPDATE content_posts SET status = 'rejected', rejection_reason = ? WHERE id = ?");
            $stmt->execute([$reason, $post_id]);
            $success = "Konten berhasil ditolak!";
        } elseif ($_POST['action'] === 'delete') {
            $post_id = $_POST['post_id'];
            $stmt = $db->prepare("DELETE FROM content_posts WHERE id = ?");
            $stmt->execute([$post_id]);
            $success = "Konten berhasil dihapus!";
        }
    }
}

// Get all posts with user info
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

// Get categories for filter
$stmt = $db->query("SELECT * FROM content_categories ORDER BY name");
$categories = $stmt->fetchAll();

// Get users for filter
$stmt = $db->query("SELECT id, full_name FROM users ORDER BY full_name");
$users = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Semua Konten - Admin - <?php echo APP_NAME; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen flex flex-col">
    <?php include 'includes/header.php'; ?>
    
    <main class="flex-1 container mx-auto px-4 py-8">
        <!-- Header -->
        <div class="flex justify-between items-center mb-8">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Semua Konten</h1>
                <p class="text-gray-600 mt-2">Kelola dan review semua konten dari seluruh user</p>
            </div>
            <div class="flex space-x-4">
                <a href="index.php?page=admin_dashboard" class="bg-gray-600 text-white px-6 py-3 rounded-lg hover:bg-gray-700 transition duration-200">
                    ← Kembali ke Dashboard
                </a>
            </div>
        </div>

        <?php if (isset($success)): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-6">
                <?php echo $success; ?>
            </div>
        <?php endif; ?>

        <!-- Filters -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <select id="statusFilter" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                    <option value="">Semua Status</option>
                    <option value="draft">Draft</option>
                    <option value="pending_approval">Menunggu Persetujuan</option>
                    <option value="approved">Disetujui</option>
                    <option value="rejected">Ditolak</option>
                    <option value="scheduled">Terjadwal</option>
                    <option value="published">Dipublikasi</option>
                </select>
                
                <select id="categoryFilter" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                    <option value="">Semua Kategori</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?php echo $category['id']; ?>"><?php echo htmlspecialchars($category['name']); ?></option>
                    <?php endforeach; ?>
                </select>
                
                <select id="userFilter" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                    <option value="">Semua User</option>
                    <?php foreach ($users as $user): ?>
                        <option value="<?php echo $user['id']; ?>"><?php echo htmlspecialchars($user['full_name']); ?></option>
                    <?php endforeach; ?>
                </select>
                
                <input type="text" id="searchInput" placeholder="Cari konten..." class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
            </div>
        </div>

        <!-- Posts Table -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Konten</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Author</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Kategori</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tanggal</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php foreach ($posts as $post): ?>
                            <tr class="post-row" 
                                data-status="<?php echo $post['status']; ?>" 
                                data-category="<?php echo $post['category_id']; ?>"
                                data-user="<?php echo $post['user_id']; ?>"
                                data-title="<?php echo strtolower($post['title']); ?>">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex items-center">
                                        <?php if ($post['image_url']): ?>
                                            <img class="h-10 w-10 rounded-lg object-cover" src="<?php echo htmlspecialchars($post['image_url']); ?>" alt="">
                                        <?php else: ?>
                                            <div class="h-10 w-10 rounded-lg bg-gray-200 flex items-center justify-center">
                                                <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                                </svg>
                                            </div>
                                        <?php endif; ?>
                                        <div class="ml-4">
                                            <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($post['title']); ?></div>
                                            <div class="text-sm text-gray-500"><?php echo htmlspecialchars(substr($post['content'], 0, 50)) . '...'; ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm text-gray-900"><?php echo htmlspecialchars($post['author_name']); ?></div>
                                    <div class="text-sm text-gray-500"><?php echo htmlspecialchars($post['author_email']); ?></div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    <?php echo $post['category_name'] ? htmlspecialchars($post['category_name']) : '-'; ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <?php
                                    $statusColors = [
                                        'draft' => 'bg-gray-100 text-gray-800',
                                        'pending_approval' => 'bg-yellow-100 text-yellow-800',
                                        'approved' => 'bg-green-100 text-green-800',
                                        'rejected' => 'bg-red-100 text-red-800',
                                        'scheduled' => 'bg-blue-100 text-blue-800',
                                        'published' => 'bg-green-100 text-green-800'
                                    ];
                                    $statusText = [
                                        'draft' => 'Draft',
                                        'pending_approval' => 'Menunggu Approval',
                                        'approved' => 'Disetujui',
                                        'rejected' => 'Ditolak',
                                        'scheduled' => 'Terjadwal',
                                        'published' => 'Dipublikasi'
                                    ];
                                    ?>
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?php echo $statusColors[$post['status']] ?? 'bg-gray-100 text-gray-800'; ?>">
                                        <?php echo $statusText[$post['status']] ?? ucfirst($post['status']); ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?php echo date('d M Y H:i', strtotime($post['created_at'])); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                    <div class="flex space-x-2">
                                        <button onclick="viewPost(<?php echo $post['id']; ?>)" class="text-blue-600 hover:text-blue-900">Lihat</button>
                                        
                                        <?php if ($post['status'] === 'pending_approval'): ?>
                                            <form method="POST" class="inline">
                                                <input type="hidden" name="action" value="approve">
                                                <input type="hidden" name="post_id" value="<?php echo $post['id']; ?>">
                                                <button type="submit" class="text-green-600 hover:text-green-900">Setujui</button>
                                            </form>
                                            
                                            <button onclick="rejectPost(<?php echo $post['id']; ?>)" class="text-red-600 hover:text-red-900">Tolak</button>
                                        <?php endif; ?>
                                        
                                        <form method="POST" class="inline" onsubmit="return confirm('Yakin ingin menghapus konten ini?')">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="post_id" value="<?php echo $post['id']; ?>">
                                            <button type="submit" class="text-red-600 hover:text-red-900">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <!-- Rejection Modal -->
    <div id="rejectionModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden z-50">
        <div class="flex items-center justify-center min-h-screen p-4">
            <div class="bg-white rounded-lg shadow-xl max-w-md w-full">
                <div class="p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Tolak Konten</h3>
                    <form method="POST" id="rejectionForm">
                        <input type="hidden" name="action" value="reject">
                        <input type="hidden" name="post_id" id="rejectPostId">
                        
                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Alasan Penolakan</label>
                            <textarea name="rejection_reason" rows="4" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent" placeholder="Berikan alasan mengapa konten ditolak..." required></textarea>
                        </div>
                        
                        <div class="flex space-x-4">
                            <button type="submit" class="flex-1 bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700 transition duration-200">
                                Tolak Konten
                            </button>
                            <button type="button" onclick="closeRejectionModal()" class="flex-1 bg-gray-300 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-400 transition duration-200">
                                Batal
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- View Post Modal -->
    <div id="viewPostModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden z-50">
        <div class="flex items-center justify-center min-h-screen p-4">
            <div class="bg-white rounded-lg shadow-xl max-w-2xl w-full max-h-[90vh] overflow-y-auto">
                <div class="p-6">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-lg font-semibold text-gray-900">Detail Konten</h3>
                        <button onclick="closeViewModal()" class="text-gray-400 hover:text-gray-600">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                            </svg>
                        </button>
                    </div>
                    <div id="postContent">
                        <!-- Post content will be loaded here -->
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>

    <script>
        // Filter functionality
        document.getElementById('statusFilter').addEventListener('change', filterPosts);
        document.getElementById('categoryFilter').addEventListener('change', filterPosts);
        document.getElementById('userFilter').addEventListener('change', filterPosts);
        document.getElementById('searchInput').addEventListener('input', filterPosts);

        function filterPosts() {
            const statusFilter = document.getElementById('statusFilter').value;
            const categoryFilter = document.getElementById('categoryFilter').value;
            const userFilter = document.getElementById('userFilter').value;
            const searchInput = document.getElementById('searchInput').value.toLowerCase();
            
            const rows = document.querySelectorAll('.post-row');
            
            rows.forEach(row => {
                const rowStatus = row.getAttribute('data-status');
                const rowCategory = row.getAttribute('data-category');
                const rowUser = row.getAttribute('data-user');
                const rowTitle = row.getAttribute('data-title');
                
                let show = true;
                
                if (statusFilter && rowStatus !== statusFilter) {
                    show = false;
                }
                
                if (categoryFilter && rowCategory !== categoryFilter) {
                    show = false;
                }
                
                if (userFilter && rowUser !== userFilter) {
                    show = false;
                }
                
                if (searchInput && !rowTitle.includes(searchInput)) {
                    show = false;
                }
                
                row.style.display = show ? '' : 'none';
            });
        }

        function rejectPost(postId) {
            document.getElementById('rejectPostId').value = postId;
            document.getElementById('rejectionModal').classList.remove('hidden');
        }

        function closeRejectionModal() {
            document.getElementById('rejectionModal').classList.add('hidden');
            document.getElementById('rejectionForm').reset();
        }

        function viewPost(postId) {
            // In a real application, you would fetch the post content via AJAX
            // For now, we'll just show a placeholder
            document.getElementById('postContent').innerHTML = `
                <div class="text-center py-8">
                    <p class="text-gray-500">Loading post content...</p>
                    <p class="text-sm text-gray-400 mt-2">Post ID: ${postId}</p>
                </div>
            `;
            document.getElementById('viewPostModal').classList.remove('hidden');
        }

        function closeViewModal() {
            document.getElementById('viewPostModal').classList.add('hidden');
        }

        // Close modals when clicking outside
        document.getElementById('rejectionModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeRejectionModal();
            }
        });

        document.getElementById('viewPostModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeViewModal();
            }
        });
    </script>
</body>
</html>
```

```php:pages/settings.php
<?php
// Cek apakah user sudah login dan admin
if (!is_logged_in() || $_SESSION['user']['role'] !== 'admin') {
    redirect('login.php');
}

$database = new Database();
$db = $database->getConnection();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'reschedule') {
            $schedule_id = $_POST['schedule_id'];
            $new_date = $_POST['new_date'];
            $new_time = $_POST['new_time'];
            $new_datetime = $new_date . ' ' . $new_time;
            
            $stmt = $db->prepare("UPDATE scheduled_posts SET scheduled_at = ? WHERE id = ?");
            $stmt->execute([$new_datetime, $schedule_id]);
            $success = "Jadwal berhasil diubah!";
        } elseif ($_POST['action'] === 'delete_schedule') {
            $schedule_id = $_POST['schedule_id'];
            $stmt = $db->prepare("DELETE FROM scheduled_posts WHERE id = ?");
            $stmt->execute([$schedule_id]);
            $success = "Jadwal berhasil dihapus!";
        }
    }
}

// Get current month and year
$current_month = $_GET['month'] ?? date('n');
$current_year = $_GET['year'] ?? date('Y');

// Get scheduled posts for the month
$stmt = $db->prepare("
    SELECT sp.*, cp.title, cp.content, cpl.name as platform_name, 
           COALESCE(u.full_name, 'User Dihapus') as author_name, 
           u.id as user_id
    FROM scheduled_posts sp 
    JOIN content_posts cp ON sp.post_id = cp.id 
    JOIN content_platforms cpl ON sp.platform_id = cpl.id 
    LEFT JOIN users u ON cp.user_id = u.id 
    WHERE MONTH(sp.scheduled_at) = ? AND YEAR(sp.scheduled_at) = ?
    ORDER BY sp.scheduled_at ASC
");
$stmt->execute([$current_month, $current_year]);
$scheduled_posts = $stmt->fetchAll();

// Get all users for filter
$stmt = $db->query("SELECT id, full_name FROM users ORDER BY full_name");
$users = $stmt->fetchAll();

// Get all platforms
$stmt = $db->query("SELECT id, name FROM content_platforms ORDER BY name");
$platforms = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kalender Global - Admin - <?php echo APP_NAME; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.css">
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.js"></script>
</head>
<body class="bg-gray-100 min-h-screen flex flex-col">
    <?php include 'includes/header.php'; ?>
    
    <main class="flex-1 container mx-auto px-4 py-8">
        <!-- Header -->
        <div class="flex justify-between items-center mb-8">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Kalender Global</h1>
                <p class="text-gray-600 mt-2">Kelola jadwal posting dari seluruh user</p>
            </div>
            <div class="flex space-x-4">
                <a href="index.php?page=admin_dashboard" class="bg-gray-600 text-white px-6 py-3 rounded-lg hover:bg-gray-700 transition duration-200">
                    ← Kembali ke Dashboard
                </a>
            </div>
        </div>

        <?php if (isset($success)): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-6">
                <?php echo $success; ?>
            </div>
        <?php endif; ?>

        <!-- Filters -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <select id="userFilter" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                    <option value="">Semua User</option>
                    <?php foreach ($users as $user): ?>
                        <option value="<?php echo $user['id']; ?>"><?php echo htmlspecialchars($user['full_name']); ?></option>
                    <?php endforeach; ?>
                </select>
                
                <select id="platformFilter" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                    <option value="">Semua Platform</option>
                    <?php foreach ($platforms as $platform): ?>
                        <option value="<?php echo $platform['id']; ?>"><?php echo htmlspecialchars($platform['name']); ?></option>
                    <?php endforeach; ?>
                </select>
                
                <select id="statusFilter" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                    <option value="">Semua Status</option>
                    <option value="pending">Pending</option>
                    <option value="published">Published</option>
                    <option value="failed">Failed</option>
                </select>
                
                <div class="flex space-x-2">
                    <button onclick="previousMonth()" class="px-4 py-2 bg-gray-300 text-gray-700 rounded-lg hover:bg-gray-400 transition duration-200">
                        ←
                    </button>
                    <span id="currentMonth" class="px-4 py-2 bg-blue-600 text-white rounded-lg">
                        <?php echo date('F Y', mktime(0, 0, 0, $current_month, 1, $current_year)); ?>
                    </span>
                    <button onclick="nextMonth()" class="px-4 py-2 bg-gray-300 text-gray-700 rounded-lg hover:bg-gray-400 transition duration-200">
                        →
                    </button>
                </div>
            </div>
        </div>

        <!-- Calendar -->
        <div class="bg-white rounded-lg shadow p-6">
            <div id="calendar"></div>
        </div>

        <!-- Schedule List -->
        <div class="mt-8 bg-white rounded-lg shadow p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">Daftar Jadwal Bulan Ini</h3>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Konten</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Author</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Platform</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Jadwal</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php foreach ($scheduled_posts as $schedule): ?>
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($schedule['title']); ?></div>
                                    <div class="text-sm text-gray-500"><?php echo htmlspecialchars(substr($schedule['content'], 0, 50)) . '...'; ?></div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    <?php echo htmlspecialchars($schedule['author_name']); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    <?php echo htmlspecialchars($schedule['platform_name']); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    <?php echo date('d M Y H:i', strtotime($schedule['scheduled_at'])); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                        <?php 
                                        switch($schedule['status']) {
                                            case 'pending': echo 'bg-yellow-100 text-yellow-800'; break;
                                            case 'published': echo 'bg-green-100 text-green-800'; break;
                                            case 'failed': echo 'bg-red-100 text-red-800'; break;
                                            default: echo 'bg-gray-100 text-gray-800';
                                        }
                                        ?>">
                                        <?php echo ucfirst($schedule['status']); ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                    <div class="flex space-x-2">
                                        <button onclick="reschedulePost(<?php echo $schedule['id']; ?>, '<?php echo date('Y-m-d', strtotime($schedule['scheduled_at'])); ?>', '<?php echo date('H:i', strtotime($schedule['scheduled_at'])); ?>')" 
                                                class="text-blue-600 hover:text-blue-900">Edit</button>
                                        <form method="POST" class="inline" onsubmit="return confirm('Yakin ingin menghapus jadwal ini?')">
                                            <input type="hidden" name="action" value="delete_schedule">
                                            <input type="hidden" name="schedule_id" value="<?php echo $schedule['id']; ?>">
                                            <button type="submit" class="text-red-600 hover:text-red-900">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <!-- Reschedule Modal -->
    <div id="rescheduleModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden z-50">
        <div class="flex items-center justify-center min-h-screen p-4">
            <div class="bg-white rounded-lg shadow-xl max-w-md w-full">
                <div class="p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Ubah Jadwal</h3>
                    <form method="POST" id="rescheduleForm">
                        <input type="hidden" name="action" value="reschedule">
                        <input type="hidden" name="schedule_id" id="rescheduleId">
                        
                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Tanggal</label>
                            <input type="date" name="new_date" id="newDate" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent" required>
                        </div>
                        
                        <div class="mb-6">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Waktu</label>
                            <input type="time" name="new_time" id="newTime" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent" required>
                        </div>
                        
                        <div class="flex space-x-4">
                            <button type="submit" class="flex-1 bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition duration-200">
                                Simpan Perubahan
                            </button>
                            <button type="button" onclick="closeRescheduleModal()" class="flex-1 bg-gray-300 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-400 transition duration-200">
                                Batal
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>

    <script>
        let currentMonth = <?php echo $current_month; ?>;
        let currentYear = <?php echo $current_year; ?>;

        // Calendar events data
        const events = [
            <?php foreach ($scheduled_posts as $schedule): ?>
            {
                id: <?php echo $schedule['id']; ?>,
                title: '<?php echo addslashes($schedule['title']); ?>',
                start: '<?php echo date('Y-m-d\TH:i:s', strtotime($schedule['scheduled_at'])); ?>',
                backgroundColor: '<?php echo $schedule['status'] === 'published' ? '#10B981' : ($schedule['status'] === 'failed' ? '#EF4444' : '#8B5CF6'); ?>',
                borderColor: '<?php echo $schedule['status'] === 'published' ? '#10B981' : ($schedule['status'] === 'failed' ? '#EF4444' : '#8B5CF6'); ?>',
                extendedProps: {
                    author: '<?php echo addslashes($schedule['author_name']); ?>',
                    platform: '<?php echo addslashes($schedule['platform_name']); ?>',
                    status: '<?php echo $schedule['status']; ?>'
                }
            },
            <?php endforeach; ?>
        ];

        // Initialize calendar
        document.addEventListener('DOMContentLoaded', function() {
            const calendarEl = document.getElementById('calendar');
            const calendar = new FullCalendar.Calendar(calendarEl, {
                initialView: 'dayGridMonth',
                initialDate: new Date(currentYear, currentMonth - 1, 1),
                events: events,
                eventClick: function(info) {
                    const event = info.event;
                    alert(`Konten: ${event.title}\nAuthor: ${event.extendedProps.author}\nPlatform: ${event.extendedProps.platform}\nStatus: ${event.extendedProps.status}`);
                },
                headerToolbar: {
                    left: 'prev,next today',
                    center: 'title',
                    right: 'dayGridMonth,timeGridWeek,timeGridDay'
                },
                locale: 'id'
            });
            calendar.render();
        });

        function previousMonth() {
            currentMonth--;
            if (currentMonth < 1) {
                currentMonth = 12;
                currentYear--;
            }
            window.location.href = `?month=${currentMonth}&year=${currentYear}`;
        }

        function nextMonth() {
            currentMonth++;
            if (currentMonth > 12) {
                currentMonth = 1;
                currentYear++;
            }
            window.location.href = `?month=${currentMonth}&year=${currentYear}`;
        }

        function reschedulePost(scheduleId, currentDate, currentTime) {
            document.getElementById('rescheduleId').value = scheduleId;
            document.getElementById('newDate').value = currentDate;
            document.getElementById('newTime').value = currentTime;
            document.getElementById('rescheduleModal').classList.remove('hidden');
        }

        function closeRescheduleModal() {
            document.getElementById('rescheduleModal').classList.add('hidden');
        }

        // Close modal when clicking outside
        document.getElementById('rescheduleModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeRescheduleModal();
            }
        });
    </script>
</body>
</html>
```
