<?php
// Cek apakah user sudah login dan admin
if (!is_logged_in() || $_SESSION['user']['role'] !== 'admin') {
    redirect('login.php');
}

$database = new Database();
$db = $database->getConnection();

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
                <div class="space-y-3">
                    <div class="flex justify-between items-center">
                        <div class="flex items-center">
                            <div class="w-4 h-4 bg-gray-300 rounded mr-2"></div>
                            <span class="text-sm text-gray-600">Draft</span>
                        </div>
                        <span class="font-semibold"><?php echo ($posts_by_status['draft'] ?? 0); ?></span>
                    </div>
                    <div class="flex justify-between items-center">
                        <div class="flex items-center">
                            <div class="w-4 h-4 bg-purple-500 rounded mr-2"></div>
                            <span class="text-sm text-gray-600">Scheduled</span>
                        </div>
                        <span class="font-semibold"><?php echo ($posts_by_status['scheduled'] ?? 0); ?></span>
                    </div>
                    <div class="flex justify-between items-center">
                        <div class="flex items-center">
                            <div class="w-4 h-4 bg-green-500 rounded mr-2"></div>
                            <span class="text-sm text-gray-600">Published</span>
                        </div>
                        <span class="font-semibold"><?php echo ($posts_by_status['published'] ?? 0); ?></span>
                    </div>
                    <div class="flex justify-between items-center">
                        <div class="flex items-center">
                            <div class="w-4 h-4 bg-red-500 rounded mr-2"></div>
                            <span class="text-sm text-gray-600">Failed</span>
                        </div>
                        <span class="font-semibold"><?php echo ($posts_by_status['failed'] ?? 0); ?></span>
                    </div>
                </div>
            </div>

            <!-- Top Users -->
            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Top Contributors</h3>
                <div class="space-y-4">
                    <?php if (empty($top_users)): ?>
                        <p class="text-gray-500 text-center py-4">Tidak ada data kontributor</p>
                        <!-- Debug info -->
                        <div class="text-xs text-red-500">
                            Debug: <?php echo count($top_users); ?> users found
                        </div>
                    <?php else: ?>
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
                    <?php endif; ?>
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

    </main>

    <?php include 'includes/footer.php'; ?>

    <script>
        console.log('Admin Dashboard loaded successfully');
    </script>
</body>
</html>
