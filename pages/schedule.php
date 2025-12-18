<?php
// Cek apakah user sudah login
if (!is_logged_in()) {
    redirect('login.php');
}

$database = new Database();
$db = $database->getConnection();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'schedule') {
            $post_id = $_POST['post_id'];
            $platform_id = $_POST['platform_id'];
            $scheduled_at = $_POST['scheduled_at'];
            
            $stmt = $db->prepare("INSERT INTO scheduled_posts (post_id, platform_id, scheduled_at) VALUES (?, ?, ?)");
            $stmt->execute([$post_id, $platform_id, $scheduled_at]);
            
            // Update post status to scheduled
            $stmt = $db->prepare("UPDATE content_posts SET status = 'scheduled' WHERE id = ? AND user_id = ?");
            $stmt->execute([$post_id, $_SESSION['user_id']]);
            
            $message = "Posting berhasil dijadwalkan!";
        } elseif ($_POST['action'] === 'cancel') {
            $schedule_id = $_POST['schedule_id'];
            $post_id = $_POST['post_id'];
            
            $stmt = $db->prepare("DELETE FROM scheduled_posts WHERE id = ?");
            $stmt->execute([$schedule_id]);
            
            // Update post status back to draft
            $stmt = $db->prepare("UPDATE content_posts SET status = 'draft' WHERE id = ? AND user_id = ?");
            $stmt->execute([$post_id, $_SESSION['user_id']]);
            
            $message = "Jadwal posting berhasil dibatalkan!";
        } elseif ($_POST['action'] === 'mark_completed') {
            $schedule_id = $_POST['schedule_id'];
            $post_id = $_POST['post_id'];
            
            // Update scheduled post status to published
            $stmt = $db->prepare("UPDATE scheduled_posts SET status = 'published', published_at = NOW() WHERE id = ?");
            $stmt->execute([$schedule_id]);
            
            // Update post status to published
            $stmt = $db->prepare("UPDATE content_posts SET status = 'published' WHERE id = ? AND user_id = ?");
            $stmt->execute([$post_id, $_SESSION['user_id']]);
            
            $message = "Posting berhasil ditandai sebagai selesai!";
        }
    }
}

// Get user's posts
$stmt = $db->prepare("SELECT * FROM content_posts WHERE user_id = ? AND status IN ('draft', 'scheduled') ORDER BY created_at DESC");
$stmt->execute([$_SESSION['user_id']]);
$posts = $stmt->fetchAll();

// Get platforms
$stmt = $db->query("SELECT * FROM content_platforms WHERE is_active = 1 ORDER BY name");
$platforms = $stmt->fetchAll();

// Get scheduled posts (both pending, expired, and published)
$stmt = $db->prepare("SELECT sp.*, cp.title as post_title, cpl.name as platform_name FROM scheduled_posts sp JOIN content_posts cp ON sp.post_id = cp.id JOIN content_platforms cpl ON sp.platform_id = cpl.id WHERE cp.user_id = ? ORDER BY sp.scheduled_at ASC");
$stmt->execute([$_SESSION['user_id']]);
$scheduled_posts = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Penjadwalan Posting - <?php echo APP_NAME; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="bg-gray-100 flex flex-col min-h-screen">
    <?php include 'includes/header.php'; ?>
    
    <main class="flex-1">
        <div class="container mx-auto px-4 py-8">
            <div class="flex justify-between items-center mb-8">
                <div>
                    <h1 class="text-3xl font-bold text-gray-800">Penjadwalan Posting</h1>
                    <p class="text-gray-600 mt-2">Jadwalkan konten Anda untuk dipublikasi otomatis</p>
                </div>
                <button onclick="openScheduleModal()" class="btn-primary text-white font-bold py-2 px-4 rounded-md">
                    <i class="fas fa-calendar-plus mr-2"></i> Jadwalkan Posting
                </button>
            </div>
            
            <?php if (isset($message)): ?>
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-6">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>
            
            <!-- Scheduled Posts -->
            <div class="bg-white rounded-lg shadow overflow-hidden card-hover mb-8">
                <div class="p-6 border-b border-gray-200">
                    <h2 class="text-xl font-semibold text-gray-800">Posting Terjadwal</h2>
                </div>
                <div class="p-6">
                    <?php if (empty($scheduled_posts)): ?>
                        <p class="text-gray-500 text-center py-4">Belum ada posting yang terjadwal.</p>
                    <?php else: ?>
                        <div class="space-y-4">
                            <?php foreach ($scheduled_posts as $scheduled): ?>
                                <?php
                                // Cek status jadwal
                                $now = new DateTime();
                                $scheduled_time = new DateTime($scheduled['scheduled_at']);
                                $is_expired = $scheduled_time < $now && $scheduled['status'] === 'pending';
                                $is_completed = $scheduled['status'] === 'published';
                                
                                // Tentukan status dan styling
                                if ($is_completed) {
                                    $status_text = 'Selesai';
                                    $status_class = 'bg-green-100 text-green-800';
                                    $bg_class = 'bg-green-50';
                                } elseif ($is_expired) {
                                    $status_text = 'Berakhir';
                                    $status_class = 'bg-red-100 text-red-800';
                                    $bg_class = 'bg-red-50';
                                } else {
                                    $status_text = 'Pending';
                                    $status_class = 'bg-yellow-100 text-yellow-800';
                                    $bg_class = '';
                                }
                                ?>
                                <div class="flex items-center justify-between p-4 border border-gray-200 rounded-lg <?php echo $bg_class; ?>">
                                    <div class="flex-1">
                                        <h3 class="text-lg font-medium text-gray-900"><?php echo htmlspecialchars($scheduled['post_title']); ?></h3>
                                        <p class="text-sm text-gray-500"><?php echo htmlspecialchars($scheduled['platform_name']); ?> • <?php echo format_date($scheduled['scheduled_at']); ?></p>
                                        <?php if ($is_completed && $scheduled['published_at']): ?>
                                            <p class="text-xs text-green-600 mt-1">
                                                <i class="fas fa-check-circle mr-1"></i>Dipublikasi: <?php echo format_date($scheduled['published_at']); ?>
                                            </p>
                                        <?php endif; ?>
                                    </div>
                                    <div class="flex items-center space-x-2">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium <?php echo $status_class; ?>">
                                            <?php echo $status_text; ?>
                                        </span>
                                        <?php if (!$is_completed): ?>
                                            <button onclick="cancelSchedule(<?php echo $scheduled['id']; ?>, <?php echo $scheduled['post_id']; ?>)" class="text-red-600 hover:text-red-900 hover-lift" title="Batalkan Jadwal">
                                                <i class="fas fa-times"></i>
                                            </button>
                                        <?php endif; ?>
                                        <?php if ($is_expired): ?>
                                            <button onclick="markCompleted(<?php echo $scheduled['id']; ?>, <?php echo $scheduled['post_id']; ?>)" class="text-green-600 hover:text-green-900 hover-lift" title="Tandai sebagai Selesai">
                                                <i class="fas fa-check"></i>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Available Posts -->
            <div class="bg-white rounded-lg shadow overflow-hidden card-hover">
                <div class="p-6 border-b border-gray-200">
                    <h2 class="text-xl font-semibold text-gray-800">Konten Tersedia</h2>
                </div>
                <div class="p-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                        <?php foreach ($posts as $post): ?>
                            <div class="border border-gray-200 rounded-lg p-4 card-hover">
                                <h3 class="text-lg font-medium text-gray-900 mb-2"><?php echo htmlspecialchars($post['title']); ?></h3>
                                <p class="text-sm text-gray-500 mb-4"><?php echo substr(htmlspecialchars($post['content']), 0, 100) . '...'; ?></p>
                                <div class="flex justify-between items-center">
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
                                    <?php if ($post['status'] !== 'scheduled'): ?>
                                        <button onclick="schedulePost(<?php echo $post['id']; ?>, '<?php echo htmlspecialchars($post['title']); ?>')" class="btn-primary text-white text-xs font-bold py-1 px-3 rounded">
                                            Jadwalkan
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>
    
    <!-- Schedule Modal -->
    <div id="scheduleModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden">
        <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
            <div class="mt-3">
                <h3 class="text-lg font-medium text-gray-900 mb-4">Jadwalkan Posting</h3>
                <form id="scheduleForm" method="POST">
                    <input type="hidden" name="action" value="schedule">
                    <input type="hidden" name="post_id" id="schedulePostId">
                    
                    <div class="mb-4">
                        <label class="block text-gray-700 text-sm font-bold mb-2">Konten</label>
                        <input type="text" id="schedulePostTitle" readonly class="w-full px-3 py-2 border border-gray-300 rounded-md bg-gray-100">
                    </div>
                    
                    <div class="mb-4">
                        <label class="block text-gray-700 text-sm font-bold mb-2">Platform</label>
                        <select name="platform_id" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="">Pilih Platform</option>
                            <?php foreach ($platforms as $platform): ?>
                                <option value="<?php echo $platform['id']; ?>"><?php echo htmlspecialchars($platform['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-4">
                        <label class="block text-gray-700 text-sm font-bold mb-2">Tanggal & Waktu</label>
                        <input type="datetime-local" name="scheduled_at" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" min="<?php echo date('Y-m-d\TH:i'); ?>">
                    </div>
                    
                    <div class="flex justify-end space-x-3">
                        <button type="button" onclick="closeScheduleModal()" class="bg-gray-500 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded-md transition duration-200">
                            Batal
                        </button>
                        <button type="submit" class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded-md transition duration-200">
                            Jadwalkan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Cancel Modal -->
    <div id="cancelModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden">
        <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
            <div class="mt-3 text-center">
                <h3 class="text-lg font-medium text-gray-900 mb-4">Batalkan Jadwal</h3>
                <p class="text-gray-600 mb-6">Apakah Anda yakin ingin membatalkan jadwal posting ini?</p>
                
                <form id="cancelForm" method="POST">
                    <input type="hidden" name="action" value="cancel">
                    <input type="hidden" name="schedule_id" id="cancelScheduleId">
                    <input type="hidden" name="post_id" id="cancelPostId">
                    
                    <div class="flex justify-center space-x-3">
                        <button type="button" onclick="closeCancelModal()" class="bg-gray-500 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded-md transition duration-200">
                            Batal
                        </button>
                        <button type="submit" class="bg-red-500 hover:bg-red-700 text-white font-bold py-2 px-4 rounded-md transition duration-200">
                            Ya, Batalkan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Mark Completed Modal -->
    <div id="completedModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden">
        <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
            <div class="mt-3 text-center">
                <h3 class="text-lg font-medium text-gray-900 mb-4">Tandai sebagai Selesai</h3>
                <p class="text-gray-600 mb-6">Apakah Anda yakin posting ini sudah berhasil dipublikasi?</p>
                
                <form id="completedForm" method="POST">
                    <input type="hidden" name="action" value="mark_completed">
                    <input type="hidden" name="schedule_id" id="completedScheduleId">
                    <input type="hidden" name="post_id" id="completedPostId">
                    
                    <div class="flex justify-center space-x-3">
                        <button type="button" onclick="closeCompletedModal()" class="bg-gray-500 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded-md transition duration-200">
                            Batal
                        </button>
                        <button type="submit" class="bg-green-500 hover:bg-green-700 text-white font-bold py-2 px-4 rounded-md transition duration-200">
                            <i class="fas fa-check mr-2"></i>Ya, Selesai
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
</body>
</html>

