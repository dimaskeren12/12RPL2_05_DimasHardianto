<?php
// Cek apakah user sudah login
if (!is_logged_in()) {
    redirect('login.php');
}

// Redirect admin ke admin dashboard
if ($_SESSION['user']['role'] === 'admin') {
    redirect('index.php?page=admin_dashboard');
}

$database = new Database();
$db = $database->getConnection();

// Get statistics dengan prepared statements yang aman
$stats = [];

// Total posts
$stmt = $db->prepare("SELECT COUNT(*) as total FROM content_posts WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$stats['total_posts'] = $stmt->fetch()['total'];

// Published posts
$stmt = $db->prepare("SELECT COUNT(*) as total FROM content_posts WHERE user_id = ? AND status = 'published'");
$stmt->execute([$_SESSION['user_id']]);
$stats['published_posts'] = $stmt->fetch()['total'];

// Scheduled posts
$stmt = $db->prepare("SELECT COUNT(*) as total FROM scheduled_posts sp JOIN content_posts cp ON sp.post_id = cp.id WHERE cp.user_id = ? AND sp.status = 'pending'");
$stmt->execute([$_SESSION['user_id']]);
$stats['scheduled_posts'] = $stmt->fetch()['total'];

// Draft posts
$stmt = $db->prepare("SELECT COUNT(*) as total FROM content_posts WHERE user_id = ? AND status = 'draft'");
$stmt->execute([$_SESSION['user_id']]);
$stats['draft_posts'] = $stmt->fetch()['total'];

// Recent posts
$stmt = $db->prepare("SELECT cp.*, cc.name as category_name FROM content_posts cp LEFT JOIN content_categories cc ON cp.category_id = cc.id WHERE cp.user_id = ? ORDER BY cp.created_at DESC LIMIT 5");
$stmt->execute([$_SESSION['user_id']]);
$recent_posts = $stmt->fetchAll();

// Upcoming scheduled posts
$stmt = $db->prepare("SELECT sp.*, cp.title, cpl.name as platform_name FROM scheduled_posts sp JOIN content_posts cp ON sp.post_id = cp.id JOIN content_platforms cpl ON sp.platform_id = cpl.id WHERE cp.user_id = ? AND sp.status = 'pending' ORDER BY sp.scheduled_at ASC LIMIT 5");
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
            <!-- Welcome Section -->
            <div class="mb-8">
                <h1 class="text-3xl font-bold text-gray-800">Selamat datang, <?php echo htmlspecialchars($_SESSION['user']['full_name']); ?>!</h1>
                <p class="text-gray-600 mt-2">Kelola konten dan jadwal posting Anda dengan mudah</p>
            </div>
            
            <!-- Statistics Cards -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex items-center">
                        <div class="p-3 rounded-full bg-blue-100 text-blue-600">
                            <i class="fas fa-file-alt text-xl"></i>
                        </div>
                        <div class="ml-4">
                            <p class="text-sm font-medium text-gray-600">Total Konten</p>
                            <p class="text-2xl font-semibold text-gray-900"><?php echo $stats['total_posts']; ?></p>
                        </div>
                    </div>
                </div>
                
                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex items-center">
                        <div class="p-3 rounded-full bg-green-100 text-green-600">
                            <i class="fas fa-check-circle text-xl"></i>
                        </div>
                        <div class="ml-4">
                            <p class="text-sm font-medium text-gray-600">Dipublikasi</p>
                            <p class="text-2xl font-semibold text-gray-900"><?php echo $stats['published_posts']; ?></p>
                        </div>
                    </div>
                </div>
                
                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex items-center">
                        <div class="p-3 rounded-full bg-yellow-100 text-yellow-600">
                            <i class="fas fa-clock text-xl"></i>
                        </div>
                        <div class="ml-4">
                            <p class="text-sm font-medium text-gray-600">Terjadwal</p>
                            <p class="text-2xl font-semibold text-gray-900"><?php echo $stats['scheduled_posts']; ?></p>
                        </div>
                    </div>
                </div>
                
                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex items-center">
                        <div class="p-3 rounded-full bg-gray-100 text-gray-600">
                            <i class="fas fa-edit text-xl"></i>
                        </div>
                        <div class="ml-4">
                            <p class="text-sm font-medium text-gray-600">Draft</p>
                            <p class="text-2xl font-semibold text-gray-900"><?php echo $stats['draft_posts']; ?></p>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Quick Actions -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                <!-- Recent Posts -->
                <div class="bg-white rounded-lg shadow">
                    <div class="p-6 border-b border-gray-200">
                        <h2 class="text-xl font-semibold text-gray-800">Konten Terbaru</h2>
                    </div>
                    <div class="p-6">
                        <?php if (empty($recent_posts)): ?>
                            <p class="text-gray-500 text-center py-4">Belum ada konten. <a href="index.php?page=create_content" class="text-blue-500 hover:underline">Buat konten pertama Anda!</a></p>
                        <?php else: ?>
                            <div class="space-y-4">
                                <?php foreach ($recent_posts as $post): ?>
                                    <div class="flex items-center space-x-4">
                                        <div class="flex-shrink-0">
                                            <div class="w-10 h-10 bg-gray-200 rounded-full flex items-center justify-center">
                                                <i class="fas fa-file-alt text-gray-600"></i>
                                            </div>
                                        </div>
                                        <div class="flex-1 min-w-0">
                                            <p class="text-sm font-medium text-gray-900 truncate"><?php echo htmlspecialchars($post['title']); ?></p>
                                            <p class="text-sm text-gray-500"><?php echo htmlspecialchars($post['category_name'] ?? 'Tanpa kategori'); ?> • <?php echo time_ago($post['created_at']); ?></p>
                                        </div>
                                        <div class="flex-shrink-0">
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                                                <?php 
                                                switch($post['status']) {
                                                    case 'published': echo 'bg-green-100 text-green-800'; break;
                                                    case 'scheduled': echo 'bg-yellow-100 text-yellow-800'; break;
                                                    case 'draft': echo 'bg-gray-100 text-gray-800'; break;
                                                    default: echo 'bg-gray-100 text-gray-800';
                                                }
                                                ?>">
                                                <?php echo ucfirst($post['status']); ?>
                                            </span>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <div class="mt-4 text-center">
                                <a href="index.php?page=my_posts" class="text-blue-500 hover:underline text-sm">Lihat semua konten</a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Upcoming Posts -->
                <div class="bg-white rounded-lg shadow">
                    <div class="p-6 border-b border-gray-200">
                        <h2 class="text-xl font-semibold text-gray-800">Posting Terjadwal</h2>
                    </div>
                    <div class="p-6">
                        <?php if (empty($upcoming_posts)): ?>
                            <p class="text-gray-500 text-center py-4">Tidak ada posting yang terjadwal. <a href="index.php?page=schedule" class="text-blue-500 hover:underline">Jadwalkan posting!</a></p>
                        <?php else: ?>
                            <div class="space-y-4">
                                <?php foreach ($upcoming_posts as $scheduled): ?>
                                    <?php
                                    // Cek apakah jadwal sudah berakhir
                                    $now = new DateTime();
                                    $scheduled_time = new DateTime($scheduled['scheduled_at']);
                                    $is_expired = $scheduled_time < $now;
                                    $status_text = $is_expired ? 'Berakhir' : 'Pending';
                                    $status_class = $is_expired ? 'bg-red-100 text-red-800' : 'bg-yellow-100 text-yellow-800';
                                    ?>
                                    <div class="flex items-center space-x-4 <?php echo $is_expired ? 'opacity-75' : ''; ?>">
                                        <div class="flex-shrink-0">
                                            <div class="w-10 h-10 <?php echo $is_expired ? 'bg-red-100' : 'bg-blue-100'; ?> rounded-full flex items-center justify-center">
                                                <i class="fas fa-share-alt <?php echo $is_expired ? 'text-red-600' : 'text-blue-600'; ?>"></i>
                                            </div>
                                        </div>
                                        <div class="flex-1 min-w-0">
                                            <p class="text-sm font-medium text-gray-900 truncate"><?php echo htmlspecialchars($scheduled['title']); ?></p>
                                            <p class="text-sm text-gray-500"><?php echo htmlspecialchars($scheduled['platform_name']); ?> • <?php echo format_date($scheduled['scheduled_at']); ?></p>
                                        </div>
                                        <div class="flex-shrink-0">
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium <?php echo $status_class; ?>">
                                                <?php echo $status_text; ?>
                                            </span>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <div class="mt-4 text-center">
                                <a href="index.php?page=schedule" class="text-blue-500 hover:underline text-sm">Lihat semua jadwal</a>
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
