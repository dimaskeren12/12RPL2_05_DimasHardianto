<?php
// Cek apakah user sudah login
if (!is_logged_in()) {
    redirect('login.php');
}

$database = new Database();
$db = $database->getConnection();

// Get current month and year
$current_month = $_GET['month'] ?? date('m');
$current_year = $_GET['year'] ?? date('Y');

// Get posts for the month with platform information
$stmt = $db->prepare("SELECT 
    cp.*, 
    sp.scheduled_at, 
    cpl.name as platform_name,
    sp.platform_id as platform_id
FROM content_posts cp 
LEFT JOIN scheduled_posts sp ON cp.id = sp.post_id 
LEFT JOIN content_platforms cpl ON sp.platform_id = cpl.id
WHERE cp.user_id = ? 
AND (
    (sp.id IS NOT NULL AND MONTH(sp.scheduled_at) = ? AND YEAR(sp.scheduled_at) = ?) 
    OR 
    (sp.id IS NULL AND MONTH(cp.created_at) = ? AND YEAR(cp.created_at) = ?)
)");
$stmt->execute([$_SESSION['user_id'], $current_month, $current_year, $current_month, $current_year]);
$posts = $stmt->fetchAll();

// Group posts by date
$posts_by_date = [];
foreach ($posts as $post) {
    $date = $post['scheduled_at'] ? date('Y-m-d', strtotime($post['scheduled_at'])) : date('Y-m-d', strtotime($post['created_at']));
    $posts_by_date[$date][] = $post;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kalender Konten - <?php echo APP_NAME; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="bg-gray-100 flex flex-col min-h-screen">
    <?php include 'includes/header.php'; ?>
    
    <main class="flex-1">
        <div class="container mx-auto px-4 py-8">
            <div class="mb-8">
                <div class="flex justify-between items-center">
                    <h1 class="text-3xl font-bold text-gray-800">Kalender Konten</h1>
                    <div class="flex space-x-4">
                        <a href="index.php?page=create_content" class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded-md transition duration-200">
                            <i class="fas fa-plus mr-2"></i> Buat Konten
                        </a>
                        <select id="viewFilter" class="px-3 py-2 border border-gray-300 rounded-md">
                            <option value="all">Semua Status</option>
                            <option value="draft">Draft</option>
                            <option value="scheduled">Terjadwal</option>
                            <option value="published">Dipublikasi</option>
                        </select>
                    </div>
                </div>
            </div>
            
            <!-- Calendar Navigation -->
            <div class="bg-white rounded-lg shadow mb-6">
                <div class="p-4 border-b border-gray-200">
                    <div class="flex justify-between items-center">
                        <button onclick="changeMonth(-1)" class="p-2 hover:bg-gray-100 rounded-md">
                            <i class="fas fa-chevron-left"></i>
                        </button>
                        <h2 class="text-xl font-semibold text-gray-800">
                            <?php echo date('F Y', mktime(0, 0, 0, $current_month, 1, $current_year)); ?>
                        </h2>
                        <button onclick="changeMonth(1)" class="p-2 hover:bg-gray-100 rounded-md">
                            <i class="fas fa-chevron-right"></i>
                        </button>
                    </div>
                </div>
                
                <!-- Calendar Grid -->
                <div class="p-4">
                    <div class="grid grid-cols-7 gap-1 mb-2">
                        <?php
                        $days = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
                        foreach ($days as $day): ?>
                            <div class="text-center text-sm font-medium text-gray-500 py-2">
                                <?php echo $day; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <div class="grid grid-cols-7 gap-1">
                        <?php
                        $first_day = mktime(0, 0, 0, $current_month, 1, $current_year);
                        $last_day = mktime(0, 0, 0, $current_month + 1, 0, $current_year);
                        $days_in_month = date('t', $first_day);
                        $start_day = date('N', $first_day) - 1; // Monday = 0
                        
                        // Previous month days
                        for ($i = $start_day; $i > 0; $i--): ?>
                            <div class="h-24 border border-gray-200 bg-gray-50"></div>
                        <?php endfor;
                        
                        // Current month days
                        for ($day = 1; $day <= $days_in_month; $day++):
                            $date = sprintf('%04d-%02d-%02d', $current_year, $current_month, $day);
                            $is_today = $date === date('Y-m-d');
                            $day_posts = $posts_by_date[$date] ?? [];
                        ?>
                            <div class="h-24 border border-gray-200 p-1 <?php echo $is_today ? 'bg-blue-50' : ''; ?>">
                                <div class="text-sm font-medium text-gray-900 mb-1"><?php echo $day; ?></div>
                                <div class="space-y-1">
                                    <?php foreach (array_slice($day_posts, 0, 3) as $post): ?>
                                        <div class="text-xs p-1 rounded truncate
                                            <?php
                                            $status = $post['status'];
                                            if ($status === 'scheduled' && isset($post['scheduled_at']) && strtotime($post['scheduled_at']) > time()) {
                                                $status = 'scheduled';
                                            } elseif ($status === 'published' && isset($post['scheduled_at']) && strtotime($post['scheduled_at']) > time()) {
                                                $status = 'scheduled';
                                            }
                                            switch($status) {
                                                case 'published': echo 'bg-green-100 text-green-800'; break;
                                                case 'scheduled': echo 'bg-blue-100 text-blue-800'; break;
                                                case 'draft': echo 'bg-yellow-100 text-yellow-800'; break;
                                                default: echo 'bg-gray-100 text-gray-800';
                                            }
                                            ?>">
                                            <?php echo htmlspecialchars(substr($post['title'], 0, 15)) . '...'; ?>
                                        </div>
                                    <?php endforeach; ?>
                                    <?php if (count($day_posts) > 3): ?>
                                        <div class="text-xs text-gray-500">
                                            +<?php echo count($day_posts) - 3; ?> lainnya
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endfor; ?>
                    </div>
                </div>
            </div>
            
            <!-- Daily View -->
            <div class="bg-white rounded-lg shadow">
                <div class="p-6 border-b border-gray-200">
                    <h2 class="text-xl font-semibold text-gray-800">Detail Hari Ini</h2>
                </div>
                <div class="p-6">
                    <?php
                    $today = date('Y-m-d');
                    $today_posts = $posts_by_date[$today] ?? [];
                    ?>
                    
                    <?php if (empty($today_posts)): ?>
                        <p class="text-gray-500 text-center py-4">Tidak ada konten untuk hari ini.</p>
                    <?php else: ?>
                        <div class="space-y-4">
                            <?php foreach ($today_posts as $post): ?>
                                <div class="flex items-center justify-between p-4 border border-gray-200 rounded-lg">
                                    <div class="flex-1">
                                        <h3 class="text-lg font-medium text-gray-900"><?php echo htmlspecialchars($post['title']); ?></h3>
                                        <p class="text-sm text-gray-500">
                                            <?php if ($post['platform_name']): ?>
                                                <?php echo htmlspecialchars($post['platform_name']); ?> • 
                                            <?php endif; ?>
                                            <?php echo format_date($post['scheduled_at'] ?: $post['created_at']); ?>
                                        </p>
                                    </div>
                                    <div class="flex items-center space-x-2">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                                            <?php
                                            $status = $post['status'];
                                            if ($status === 'scheduled' && isset($post['scheduled_at']) && strtotime($post['scheduled_at']) > time()) {
                                                $status = 'scheduled';
                                            } elseif ($status === 'published' && isset($post['scheduled_at']) && strtotime($post['scheduled_at']) > time()) {
                                                $status = 'scheduled';
                                            }
                                            switch($status) {
                                                case 'published': echo 'bg-green-100 text-green-800'; break;
                                                case 'scheduled': echo 'bg-blue-100 text-blue-800'; break;
                                                case 'draft': echo 'bg-yellow-100 text-yellow-800'; break;
                                                default: echo 'bg-gray-100 text-gray-800';
                                            }
                                            ?>">
                                            <?php echo ucfirst($post['status']); ?>
                                        </span>
                                        <a href="index.php?page=edit_content&id=<?php echo $post['id']; ?>" class="text-blue-600 hover:text-blue-900">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>
    
    <?php include 'includes/footer.php'; ?>
    
    <script>
        function changeMonth(direction) {
            const currentMonth = <?php echo $current_month; ?>;
            const currentYear = <?php echo $current_year; ?>;
            
            let newMonth = currentMonth + direction;
            let newYear = currentYear;
            
            if (newMonth > 12) {
                newMonth = 1;
                newYear++;
            } else if (newMonth < 1) {
                newMonth = 12;
                newYear--;
            }
            
            window.location.href = `index.php?page=calendar&month=${newMonth}&year=${newYear}`;
        }
        
        // Filter functionality
        document.getElementById('viewFilter').addEventListener('change', function() {
            const selectedStatus = this.value;
            const calendarGrid = document.querySelector('.grid-cols-7');
            const dayCells = calendarGrid.children;
            
            dayCells.forEach(cell => {
                const dayNumber = cell.querySelector('.text-sm').textContent;
                const dayDate = `${currentYear}-${currentMonth}-${dayNumber}`;
                const dayPosts = posts_by_date[dayDate] || [];
                
                let shouldShow = true;
                if (selectedStatus === 'draft') {
                    shouldShow = dayPosts.some(post => post.status === 'draft');
                } else if (selectedStatus === 'scheduled') {
                    shouldShow = dayPosts.some(post => post.status === 'scheduled');
                } else if (selectedStatus === 'published') {
                    shouldShow = dayPosts.some(post => post.status === 'published');
                }
                
                cell.style.display = shouldShow ? 'grid' : 'none';
            });
        });
    </script>
</body>
</html>
