<?php
// Cek apakah user sudah login
if (!is_logged_in()) {
    redirect('login.php');
}

$database = new Database();
$db = $database->getConnection();

// Get statistics
$stats = [];

// Total posts by status
$stmt = $db->prepare("SELECT status, COUNT(*) as count FROM content_posts WHERE user_id = ? GROUP BY status");
$stmt->execute([$_SESSION['user_id']]);
$status_stats = $stmt->fetchAll();

// Posts by category
$stmt = $db->prepare("SELECT cc.name, COUNT(cp.id) as count FROM content_categories cc LEFT JOIN content_posts cp ON cc.id = cp.category_id AND cp.user_id = ? GROUP BY cc.id, cc.name ORDER BY count DESC");
$stmt->execute([$_SESSION['user_id']]);
$category_stats = $stmt->fetchAll();

// Posts by month (last 6 months)
$stmt = $db->prepare("SELECT DATE_FORMAT(created_at, '%Y-%m') as month, COUNT(*) as count FROM content_posts WHERE user_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH) GROUP BY DATE_FORMAT(created_at, '%Y-%m') ORDER BY month");
$stmt->execute([$_SESSION['user_id']]);
$monthly_stats = $stmt->fetchAll();

// Scheduled posts by platform
$stmt = $db->prepare("SELECT cpl.name, COUNT(sp.id) as count FROM content_platforms cpl LEFT JOIN scheduled_posts sp ON cpl.id = sp.platform_id LEFT JOIN content_posts cp ON sp.post_id = cp.id AND cp.user_id = ? WHERE sp.status = 'pending' GROUP BY cpl.id, cpl.name ORDER BY count DESC");
$stmt->execute([$_SESSION['user_id']]);
$platform_stats = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analytics - <?php echo APP_NAME; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="assets/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="bg-gray-100 flex flex-col min-h-screen">
    <?php include 'includes/header.php'; ?>
    
    <main class="flex-1">
        <div class="container mx-auto px-4 py-8">
            <h1 class="text-3xl font-bold text-gray-800 mb-8">Analytics & Statistik</h1>
            
            <!-- Status Overview -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                <?php 
                $status_colors = ['draft' => 'gray', 'scheduled' => 'yellow', 'published' => 'green'];
                foreach ($status_colors as $status => $color): 
                    $count = 0;
                    foreach ($status_stats as $stat) {
                        if ($stat['status'] === $status) {
                            $count = $stat['count'];
                            break;
                        }
                    }
                ?>
                    <div class="bg-white rounded-lg shadow p-6">
                        <div class="flex items-center">
                            <div class="p-3 rounded-full bg-<?php echo $color; ?>-100 text-<?php echo $color; ?>-600">
                                <i class="fas fa-<?php echo $status === 'draft' ? 'edit' : ($status === 'scheduled' ? 'clock' : 'check-circle'); ?> text-xl"></i>
                            </div>
                            <div class="ml-4">
                                <p class="text-sm font-medium text-gray-600"><?php echo ucfirst($status); ?></p>
                                <p class="text-2xl font-semibold text-gray-900"><?php echo $count; ?></p>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <!-- Charts Row -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
                <!-- Posts by Category -->
                <div class="bg-white rounded-lg shadow p-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Konten per Kategori</h3>
                    <canvas id="categoryChart" width="400" height="200"></canvas>
                </div>
                
                <!-- Posts by Platform -->
                <div class="bg-white rounded-lg shadow p-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Jadwal per Platform</h3>
                    <canvas id="platformChart" width="400" height="200"></canvas>
                </div>
            </div>
            
            <!-- Monthly Activity -->
            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="text-lg font-semibold text-gray-800 mb-4">Aktivitas Bulanan</h3>
                <canvas id="monthlyChart" width="800" height="300"></canvas>
            </div>
        </div>
    </main>
    
    <?php include 'includes/footer.php'; ?>
    
    <script>
        // Category Chart
        const categoryCtx = document.getElementById('categoryChart').getContext('2d');
        const categoryData = <?php echo json_encode($category_stats); ?>;
        
        new Chart(categoryCtx, {
            type: 'doughnut',
            data: {
                labels: categoryData.map(item => item.name),
                datasets: [{
                    data: categoryData.map(item => item.count),
                    backgroundColor: [
                        '#3B82F6',
                        '#EF4444',
                        '#10B981',
                        '#F59E0B',
                        '#8B5CF6',
                        '#EC4899'
                    ]
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false
            }
        });
        
        // Platform Chart
        const platformCtx = document.getElementById('platformChart').getContext('2d');
        const platformData = <?php echo json_encode($platform_stats); ?>;
        
        new Chart(platformCtx, {
            type: 'bar',
            data: {
                labels: platformData.map(item => item.name),
                datasets: [{
                    label: 'Jadwal Tersisa',
                    data: platformData.map(item => item.count),
                    backgroundColor: '#3B82F6'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
        
        // Monthly Chart
        const monthlyCtx = document.getElementById('monthlyChart').getContext('2d');
        const monthlyData = <?php echo json_encode($monthly_stats); ?>;
        
        new Chart(monthlyCtx, {
            type: 'line',
            data: {
                labels: monthlyData.map(item => item.month),
                datasets: [{
                    label: 'Konten Dibuat',
                    data: monthlyData.map(item => item.count),
                    borderColor: '#3B82F6',
                    backgroundColor: 'rgba(59, 130, 246, 0.1)',
                    tension: 0.1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
    </script>
</body>
</html>
