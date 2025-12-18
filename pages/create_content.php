<?php
// Cek apakah user sudah login
if (!is_logged_in()) {
    redirect('login.php');
}

$database = new Database();
$db = $database->getConnection();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = sanitize_input($_POST['title']);
    $content = sanitize_input($_POST['content']);
    $hashtags = sanitize_input($_POST['hashtags']);
    $external_link = sanitize_input($_POST['external_link']);
    $category_id = $_POST['category_id'] ?? null;
    $action = $_POST['action'];
    
    // Set status based on action
    $status = 'draft';
    if ($action === 'publish') {
        $status = 'published';
    } else if ($action === 'schedule') {
        $status = 'scheduled';
    }
    
    // Handle image upload
    $image_url = null;
    if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
        $image_url = upload_image($_FILES['image']);
    }
    
    // Insert content
    $stmt = $db->prepare("INSERT INTO content_posts (user_id, category_id, title, content, hashtags, external_link, image_url, status, approval_status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending')");
    $stmt->execute([$_SESSION['user_id'], $category_id, $title, $content, $hashtags, $external_link, $image_url, $status]);
    
    $post_id = $db->lastInsertId();
    
    if ($action === 'schedule') {
        // Schedule the post
        $platform_id = $_POST['platform_id'];
        $scheduled_at = $_POST['scheduled_at'];
        
        $stmt = $db->prepare("INSERT INTO scheduled_posts (post_id, platform_id, scheduled_at) VALUES (?, ?, ?)");
        $stmt->execute([$post_id, $platform_id, $scheduled_at]);
        
        $message = "Konten berhasil dibuat dan dijadwalkan!";
    } else {
        $message = "Konten berhasil dibuat!";
    }
    
    // Handle mentions
    if (isset($_POST['mentions']) && !empty($_POST['mentions'])) {
        $mentions = explode(',', $_POST['mentions']);
        foreach ($mentions as $mention) {
            $mention = trim($mention);
            if (!empty($mention)) {
                // Find user by username
                $stmt = $db->prepare("SELECT id FROM users WHERE username = ?");
                $stmt->execute([$mention]);
                $mentioned_user = $stmt->fetch();
                
                if ($mentioned_user) {
                    $stmt = $db->prepare("INSERT INTO content_mentions (post_id, mentioned_user_id, mentioned_by) VALUES (?, ?, ?)");
                    $stmt->execute([$post_id, $mentioned_user['id'], $_SESSION['user_id']]);
                    
                    // Create notification
                    $stmt = $db->prepare("INSERT INTO notifications (user_id, title, message, type, related_type, related_id) VALUES (?, ?, ?, 'info', 'mention', ?)");
                    $stmt->execute([$mentioned_user['id'], 'Anda disebut dalam konten', 'Anda disebut dalam konten: ' . $title, $post_id]);
                }
            }
        }
    }
}

// Get categories
$stmt = $db->query("SELECT * FROM content_categories ORDER BY name");
$categories = $stmt->fetchAll();

// Get platforms
$stmt = $db->query("SELECT * FROM content_platforms WHERE is_active = 1 ORDER BY name");
$platforms = $stmt->fetchAll();

// Get users for mentions
$stmt = $db->query("SELECT username, full_name FROM users WHERE status = 'active' ORDER BY full_name");
$users = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buat Konten - <?php echo APP_NAME; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="bg-gray-100 flex flex-col min-h-screen">
    <?php include 'includes/header.php'; ?>
    
    <main class="flex-1">
        <div class="container mx-auto px-4 py-8">
            <div class="max-w-4xl mx-auto">
                <div class="mb-8">
                    <h1 class="text-3xl font-bold text-gray-800">Buat Konten Baru</h1>
                    <p class="text-gray-600 mt-2">Buat dan kelola konten untuk media sosial Anda</p>
                </div>
                
                <?php if (isset($message)): ?>
                    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                        <?php echo $message; ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST" enctype="multipart/form-data" class="bg-white rounded-lg shadow p-6">
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                        <!-- Left Column -->
                        <div class="space-y-6">
                            <!-- Basic Info -->
                            <div>
                                <h2 class="text-xl font-semibold text-gray-800 mb-4">Informasi Dasar</h2>
                                
                                <div class="mb-4">
                                    <label class="block text-gray-700 text-sm font-bold mb-2">Judul Konten</label>
                                    <input type="text" name="title" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" placeholder="Masukkan judul konten">
                                </div>
                                
                                <div class="mb-4">
                                    <label class="block text-gray-700 text-sm font-bold mb-2">Kategori</label>
                                    <select name="category_id" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                                        <option value="">Pilih Kategori</option>
                                        <?php foreach ($categories as $category): ?>
                                            <option value="<?php echo $category['id']; ?>"><?php echo htmlspecialchars($category['name']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="mb-4">
                                    <label class="block text-gray-700 text-sm font-bold mb-2">Konten/Caption</label>
                                    <textarea name="content" rows="6" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" placeholder="Tulis konten atau caption untuk posting..."></textarea>
                                </div>
                                
                                <div class="mb-4">
                                    <label class="block text-gray-700 text-sm font-bold mb-2">Hashtags</label>
                                    <input type="text" name="hashtags" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" placeholder="#marketing #socialmedia #content">
                                    <p class="text-xs text-gray-500 mt-1">Pisahkan hashtag dengan spasi</p>
                                </div>
                                
                                <div class="mb-4">
                                    <label class="block text-gray-700 text-sm font-bold mb-2">Link Eksternal (opsional)</label>
                                    <input type="url" name="external_link" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" placeholder="https://example.com">
                                </div>
                                
                                <div class="mb-4">
                                    <label class="block text-gray-700 text-sm font-bold mb-2">Gambar/Video</label>
                                    <input type="file" name="image" accept="image/*,video/*" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                                </div>
                            </div>
                        </div>
                        
                        <!-- Right Column -->
                        <div class="space-y-6">
                            <!-- Scheduling -->
                            <div>
                                <h2 class="text-xl font-semibold text-gray-800 mb-4">Penjadwalan</h2>
                                
                                <div class="mb-4">
                                    <label class="block text-gray-700 text-sm font-bold mb-2">Status</label>
                                    <select name="status" id="statusSelect" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                                        <option value="draft">Draft</option>
                                        <option value="published">Publish Sekarang</option>
                                        <option value="scheduled">Jadwalkan</option>
                                    </select>
                                </div>
                                
                                <div class="mb-4">
                                    <label class="block text-gray-700 text-sm font-bold mb-2">Tanggal & Waktu</label>
                                    <div class="mb-2 p-2 bg-gray-100 rounded text-sm">
                                        <span class="font-medium">Waktu Sekarang: </span>
                                        <span id="currentDateTime"><?php echo date('d F Y H:i'); ?></span>
                                    </div>
                                    <input type="datetime-local" name="scheduled_at" id="dateTimeInput"
                                           class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" 
                                           value="<?php echo date('Y-m-d\TH:i'); ?>"
                                           min="<?php echo date('Y-m-d\TH:i'); ?>">
                                </div>

                                <div id="platformField" class="mb-4" style="display: none;">
                                    <label class="block text-gray-700 text-sm font-bold mb-2">Platform</label>
                                    <select name="platform_id" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                                        <option value="">Pilih Platform</option>
                                        <?php foreach ($platforms as $platform): ?>
                                            <option value="<?php echo $platform['id']; ?>"><?php echo htmlspecialchars($platform['name']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            
                            <!-- Collaboration -->
                            <div>
                                <h2 class="text-xl font-semibold text-gray-800 mb-4">Kolaborasi</h2>
                                
                                <div class="mb-4">
                                    <label class="block text-gray-700 text-sm font-bold mb-2">Mention User (opsional)</label>
                                    <input type="text" name="mentions" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" placeholder="@username1, @username2">
                                    <p class="text-xs text-gray-500 mt-1">Pisahkan username dengan koma</p>
                                </div>
                            </div>
                            
                            <!-- Preview -->
                            <div>
                                <h2 class="text-xl font-semibold text-gray-800 mb-4">Preview</h2>
                                <div class="border border-gray-300 rounded-lg p-4 bg-gray-50">
                                    <div class="flex items-center space-x-3 mb-3">
                                        <div class="w-8 h-8 bg-blue-500 rounded-full flex items-center justify-center">
                                            <span class="text-white text-sm font-medium"><?php echo strtoupper(substr($_SESSION['user']['full_name'], 0, 1)); ?></span>
                                        </div>
                                        <div>
                                            <p class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($_SESSION['user']['full_name']); ?></p>
                                            <p class="text-xs text-gray-500">Sekarang</p>
                                        </div>
                                    </div>
                                    <p class="text-sm text-gray-700" id="previewContent">Konten akan muncul di sini...</p>
                                    <p class="text-sm text-blue-600 mt-2" id="previewHashtags"></p>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Action Buttons -->
                    <div class="mt-8 flex justify-end space-x-4">
                        <a href="index.php?page=user_dashboard" class="bg-gray-500 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded-md transition duration-200">
                            Batal
                        </a>
                        <button type="submit" name="action" value="draft" class="bg-yellow-500 hover:bg-yellow-700 text-white font-bold py-2 px-4 rounded-md transition duration-200">
                            <i class="fas fa-save mr-2"></i> Simpan Draft
                        </button>
                        <button type="submit" name="action" value="publish" class="bg-green-500 hover:bg-green-700 text-white font-bold py-2 px-4 rounded-md transition duration-200">
                            <i class="fas fa-share mr-2"></i> Publish
                        </button>
                        <button type="submit" name="action" value="schedule" class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded-md transition duration-200">
                            <i class="fas fa-clock mr-2"></i> Jadwalkan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </main>
    
    <?php include 'includes/footer.php'; ?>
    
    <script>
        // Update current date time every second
        function updateCurrentDateTime() {
            const now = new Date();
            const options = { 
                day: '2-digit', 
                month: 'long', 
                year: 'numeric',
                hour: '2-digit', 
                minute: '2-digit',
                hour12: false
            };
            document.getElementById('currentDateTime').textContent = now.toLocaleDateString('id-ID', options);
        }
        
        // Update time immediately and then every second
        updateCurrentDateTime();
        setInterval(updateCurrentDateTime, 60000); // Update every minute
        
        // Update min datetime when page loads
        document.addEventListener('DOMContentLoaded', function() {
            const now = new Date();
            const minDateTime = now.toISOString().slice(0, 16);
            document.querySelector('input[type="datetime-local"]').min = minDateTime;
        });
        
        // Toggle platform field based on status
        function toggleFields() {
            const statusSelect = document.getElementById('statusSelect');
            const platformField = document.getElementById('platformField');
            const dateTimeInput = document.getElementById('dateTimeInput');

            // Show platform field only for scheduled posts
            platformField.style.display = (statusSelect.value === 'scheduled') ? 'block' : 'none';

            // Make datetime required for publish and schedule
            dateTimeInput.required = (statusSelect.value !== 'draft');

            // Update min datetime
            updateMinDateTime();

            // Disable buttons based on selected status
            const draftBtn = document.querySelector('button[value="draft"]');
            const publishBtn = document.querySelector('button[value="publish"]');
            const scheduleBtn = document.querySelector('button[value="schedule"]');

            // Reset all buttons
            draftBtn.disabled = false;
            draftBtn.classList.remove('opacity-50', 'cursor-not-allowed');
            publishBtn.disabled = false;
            publishBtn.classList.remove('opacity-50', 'cursor-not-allowed');
            scheduleBtn.disabled = false;
            scheduleBtn.classList.remove('opacity-50', 'cursor-not-allowed');

            if (statusSelect.value === 'draft') {
                publishBtn.disabled = true;
                publishBtn.classList.add('opacity-50', 'cursor-not-allowed');
                scheduleBtn.disabled = true;
                scheduleBtn.classList.add('opacity-50', 'cursor-not-allowed');
            } else if (statusSelect.value === 'published') {
                draftBtn.disabled = true;
                draftBtn.classList.add('opacity-50', 'cursor-not-allowed');
                scheduleBtn.disabled = true;
                scheduleBtn.classList.add('opacity-50', 'cursor-not-allowed');
            } else if (statusSelect.value === 'scheduled') {
                draftBtn.disabled = true;
                draftBtn.classList.add('opacity-50', 'cursor-not-allowed');
                publishBtn.disabled = true;
                publishBtn.classList.add('opacity-50', 'cursor-not-allowed');
            }
        }
        
        // Update min datetime to current time
        function updateMinDateTime() {
            const now = new Date();
            const timezoneOffset = now.getTimezoneOffset() * 60000; // Convert minutes to milliseconds
            const localISOTime = (new Date(now - timezoneOffset)).toISOString().slice(0, 16);
            const datetimeInput = document.getElementById('dateTimeInput');
            
            if (datetimeInput) {
                datetimeInput.min = localISOTime;
                // Only update value if it's in the past
                if (datetimeInput.value < localISOTime) {
                    datetimeInput.value = localISOTime;
                }
            }
        }
        
        // Initialize and add event listeners
        document.addEventListener('DOMContentLoaded', function() {
            toggleFields(); // Set initial state
            document.getElementById('statusSelect').addEventListener('change', toggleFields);
            updateMinDateTime(); // Set initial datetime
        });
        
        // Live preview
        document.querySelector('textarea[name="content"]').addEventListener('input', function() {
            document.getElementById('previewContent').textContent = this.value || 'Konten akan muncul di sini...';
        });
        
        document.querySelector('input[name="hashtags"]').addEventListener('input', function() {
            document.getElementById('previewHashtags').textContent = this.value;
        });
        
        // Form submission handling
        document.querySelectorAll('button[type="submit"]').forEach(button => {
            button.addEventListener('click', function(e) {
                const form = this.closest('form');
                const action = this.getAttribute('value');
                
                // Set the action value in a hidden input
                let actionInput = form.querySelector('input[name="action"]');
                if (!actionInput) {
                    actionInput = document.createElement('input');
                    actionInput.type = 'hidden';
                    actionInput.name = 'action';
                    form.appendChild(actionInput);
                }
                actionInput.value = action;
                
                // Validate schedule fields if scheduling
                if (action === 'schedule') {
                    const platformId = form.querySelector('select[name="platform_id"]').value;
                    const scheduledAt = form.querySelector('input[name="scheduled_at"]').value;
                    
                    if (!platformId || !scheduledAt) {
                        e.preventDefault();
                        alert('Harap pilih platform dan tanggal jadwal untuk menjadwalkan posting!');
                        return;
                    }
                }
            });
        });
    </script>
</body>
</html>