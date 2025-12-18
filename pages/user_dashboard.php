<?php
// Cek apakah user sudah login
if (!is_logged_in()) {
    redirect('login.php');
}

$database = new Database();
$db = $database->getConnection();

// Get statistics untuk user
$stats = [];

// Total posts user
$stmt = $db->prepare("SELECT COUNT(*) as total FROM content_posts WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$stats['total_posts'] = $stmt->fetch()['total'];

// Published posts
$stmt = $db->prepare("SELECT COUNT(*) as total FROM content_posts WHERE user_id = ? AND status = 'published'");
$stmt->execute([$_SESSION['user_id']]);
$stats['published_posts'] = $stmt->fetch()['total'];

// Scheduled posts
$stmt = $db->prepare("SELECT COUNT(*) as total FROM content_posts WHERE user_id = ? AND status = 'scheduled'");
$stmt->execute([$_SESSION['user_id']]);
$stats['scheduled_posts'] = $stmt->fetch()['total'];

// Draft posts
$stmt = $db->prepare("SELECT COUNT(*) as total FROM content_posts WHERE user_id = ? AND status = 'draft'");
$stmt->execute([$_SESSION['user_id']]);
$stats['draft_posts'] = $stmt->fetch()['total'];

// Get recent posts
$stmt = $db->prepare("
    SELECT cp.*, cc.name as category_name 
    FROM content_posts cp 
    LEFT JOIN content_categories cc ON cp.category_id = cc.id 
    WHERE cp.user_id = ? 
    ORDER BY cp.created_at DESC 
    LIMIT 5
");
$stmt->execute([$_SESSION['user_id']]);
$recent_posts = $stmt->fetchAll();

// Get upcoming scheduled posts
$stmt = $db->prepare("
    SELECT sp.*, cp.title, cp.content, cpl.name as platform_name 
    FROM scheduled_posts sp 
    JOIN content_posts cp ON sp.post_id = cp.id 
    JOIN content_platforms cpl ON sp.platform_id = cpl.id 
    WHERE cp.user_id = ? AND sp.status = 'pending' AND sp.scheduled_at > NOW() 
    ORDER BY sp.scheduled_at ASC 
    LIMIT 5
");
$stmt->execute([$_SESSION['user_id']]);
$upcoming_posts = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - <?php echo APP_NAME; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="bg-gray-100 flex flex-col min-h-screen">
    <?php include 'includes/header.php'; ?>
    
    <main class="flex-1">
        <div class="container mx-auto px-4 py-8">
            <div class="max-w-6xl mx-auto">
                <!-- Welcome Section -->
                <div class="mb-8">
                    <h1 class="text-3xl font-bold text-gray-900 mb-2">
                        Selamat datang, <?php echo htmlspecialchars($_SESSION['user']['full_name']); ?>! 👋
                    </h1>
                    <p class="text-gray-600">Kelola konten dan jadwal posting Anda dengan mudah</p>
                </div>

                <!-- Stats Cards -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                    <!-- Total Posts -->
                    <div class="bg-white rounded-lg shadow p-6 card-hover">
                        <div class="flex items-center">
                            <div class="p-2 bg-blue-100 rounded-lg">
                                <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                </svg>
                            </div>
                            <div class="ml-4">
                                <p class="text-sm font-medium text-gray-600">Total Konten</p>
                                <p class="text-2xl font-semibold text-gray-900"><?php echo $stats['total_posts']; ?></p>
                            </div>
                        </div>
                    </div>

                    <!-- Published Posts -->
                    <div class="bg-white rounded-lg shadow p-6 card-hover">
                        <div class="flex items-center">
                            <div class="p-2 bg-green-100 rounded-lg">
                                <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                </svg>
                            </div>
                            <div class="ml-4">
                                <p class="text-sm font-medium text-gray-600">Dipublikasi</p>
                                <p class="text-2xl font-semibold text-gray-900"><?php echo $stats['published_posts']; ?></p>
                            </div>
                        </div>
                    </div>

                    <!-- Scheduled Posts -->
                    <div class="bg-white rounded-lg shadow p-6 card-hover">
                        <div class="flex items-center">
                            <div class="p-2 bg-yellow-100 rounded-lg">
                                <svg class="w-6 h-6 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                            </div>
                            <div class="ml-4">
                                <p class="text-sm font-medium text-gray-600">Terjadwal</p>
                                <p class="text-2xl font-semibold text-gray-900"><?php echo $stats['scheduled_posts']; ?></p>
                            </div>
                        </div>
                    </div>

                    <!-- Draft Posts -->
                    <div class="bg-white rounded-lg shadow p-6 card-hover">
                        <div class="flex items-center">
                            <div class="p-2 bg-gray-100 rounded-lg">
                                <svg class="w-6 h-6 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                </svg>
                            </div>
                            <div class="ml-4">
                                <p class="text-sm font-medium text-gray-600">Draft</p>
                                <p class="text-2xl font-semibold text-gray-900"><?php echo $stats['draft_posts']; ?></p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
                    <!-- Recent Posts -->
                    <div class="bg-white rounded-lg shadow p-6 card-hover">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">Konten Terbaru</h3>
                        <?php if (empty($recent_posts)): ?>
                            <p class="text-gray-500 text-center py-4">Belum ada konten</p>
                        <?php else: ?>
                            <div class="space-y-3">
                                <?php foreach ($recent_posts as $post): ?>
                                    <div class="border-l-4 border-blue-500 pl-4 py-2">
                                        <h4 class="font-medium text-gray-900"><?php echo htmlspecialchars($post['title']); ?></h4>
                                        <p class="text-sm text-gray-600"><?php echo htmlspecialchars(substr($post['content'], 0, 50)) . '...'; ?></p>
                                        <div class="flex items-center mt-1">
                                            <span class="text-xs text-gray-500"><?php echo date('d M Y', strtotime($post['created_at'])); ?></span>
                                            <span class="ml-2 px-2 py-1 text-xs rounded-full bg-gray-100 text-gray-600"><?php echo ucfirst($post['status']); ?></span>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <div class="mt-4">
                                <a href="index.php?page=my_posts" class="text-blue-600 hover:text-blue-800 text-sm">Lihat semua →</a>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Upcoming Posts -->
                    <div class="bg-white rounded-lg shadow p-6 card-hover">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">Posting Mendatang</h3>
                        <?php if (empty($upcoming_posts)): ?>
                            <p class="text-gray-500 text-center py-4">Tidak ada posting terjadwal</p>
                        <?php else: ?>
                            <div class="space-y-3">
                                <?php foreach ($upcoming_posts as $post): ?>
                                    <?php
                                    // Cek apakah jadwal sudah berakhir
                                    $now = new DateTime();
                                    $scheduled_time = new DateTime($post['scheduled_at']);
                                    $is_expired = $scheduled_time < $now;
                                    ?>
                                    <div class="flex items-center space-x-3 <?php echo $is_expired ? 'opacity-75' : ''; ?>">
                                        <div class="flex-shrink-0">
                                            <div class="w-10 h-10 <?php echo $is_expired ? 'bg-red-100' : 'bg-blue-100'; ?> rounded-full flex items-center justify-center">
                                                <i class="fas fa-share-alt <?php echo $is_expired ? 'text-red-600' : 'text-blue-600'; ?>"></i>
                                            </div>
                                        </div>
                                        <div class="flex-1 min-w-0">
                                            <p class="text-sm font-medium text-gray-900 truncate"><?php echo htmlspecialchars($post['title']); ?></p>
                                            <p class="text-sm text-gray-600"><?php echo htmlspecialchars($post['platform_name']); ?> • <?php echo date('d M Y H:i', strtotime($post['scheduled_at'])); ?></p>
                                        </div>
                                        <div class="flex-shrink-0">
                                            <?php if ($is_expired): ?>
                                                <span class="px-2 py-1 text-xs rounded-full bg-red-100 text-red-800">Berakhir</span>
                                            <?php else: ?>
                                                <span class="px-2 py-1 text-xs rounded-full bg-yellow-100 text-yellow-800">Pending</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <div class="mt-4">
                                <a href="index.php?page=schedule" class="text-blue-600 hover:text-blue-800 text-sm">Lihat semua jadwal →</a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>
    
    <?php include 'includes/footer.php'; ?>
</body>
</html>
