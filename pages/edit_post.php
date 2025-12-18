<?php
// Cek apakah user sudah login
if (!is_logged_in()) {
    redirect('login.php');
}

$database = new Database();
$db = $database->getConnection();

// Get post ID from URL
$post_id = $_GET['id'] ?? null;
if (!$post_id) {
    redirect('index.php?page=my_posts');
}

// Get post data
$stmt = $db->prepare("SELECT * FROM content_posts WHERE id = ?");
$stmt->execute([$post_id]);
$post = $stmt->fetch();

if (!$post) {
    redirect('index.php?page=my_posts');
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = sanitize_input($_POST['title']);
    $content = sanitize_input($_POST['content']);
    $hashtags = sanitize_input($_POST['hashtags']);
    $external_link = sanitize_input($_POST['external_link']);
    $category_id = $_POST['category_id'] ?? null;

    // Handle image upload
    $image_url = $post['image_url']; // Keep existing
    if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
        $image_url = upload_image($_FILES['image']);
    }

    // Get status from form
    $status = $_POST['status'] ?? 'draft';

    // Update content including status
    $stmt = $db->prepare("UPDATE content_posts SET category_id = ?, title = ?, content = ?, hashtags = ?, external_link = ?, image_url = ?, status = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
    $stmt->execute([$category_id, $title, $content, $hashtags, $external_link, $image_url, $status, $post_id]);

    $message = "Konten berhasil diperbarui!";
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
    <title>Edit Konten - <?php echo APP_NAME; ?></title>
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
                    <h1 class="text-3xl font-bold text-gray-800">Edit Konten</h1>
                    <p class="text-gray-600 mt-2">Edit dan perbarui konten Anda</p>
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
                                    <input type="text" name="title" required value="<?php echo htmlspecialchars($post['title']); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" placeholder="Masukkan judul konten">
                                </div>

                                <div class="mb-4">
                                    <label class="block text-gray-700 text-sm font-bold mb-2">Kategori</label>
                                    <select name="category_id" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                                        <option value="">Pilih Kategori</option>
                                        <?php foreach ($categories as $category): ?>
                                            <option value="<?php echo $category['id']; ?>" <?php echo $post['category_id'] == $category['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($category['name']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="mb-4">
                                    <label class="block text-gray-700 text-sm font-bold mb-2">Konten/Caption</label>
                                    <textarea name="content" rows="6" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" placeholder="Tulis konten atau caption untuk posting..."><?php echo htmlspecialchars($post['content']); ?></textarea>
                                </div>

                                <div class="mb-4">
                                    <label class="block text-gray-700 text-sm font-bold mb-2">Hashtags</label>
                                    <input type="text" name="hashtags" value="<?php echo htmlspecialchars($post['hashtags']); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" placeholder="#marketing #socialmedia #content">
                                    <p class="text-xs text-gray-500 mt-1">Pisahkan hashtag dengan spasi</p>
                                </div>

                                <div class="mb-4">
                                    <label class="block text-gray-700 text-sm font-bold mb-2">Link Eksternal (opsional)</label>
                                    <input type="url" name="external_link" value="<?php echo htmlspecialchars($post['external_link']); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" placeholder="https://example.com">
                                </div>

                                <div class="mb-4">
                                    <label class="block text-gray-700 text-sm font-bold mb-2">Gambar/Video</label>
                                    <input type="file" name="image" accept="image/*,video/*" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    <?php if ($post['image_url']): ?>
                                        <p class="text-xs text-gray-500 mt-1">Gambar saat ini: <a href="<?php echo htmlspecialchars($post['image_url']); ?>" target="_blank">Lihat</a></p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <!-- Right Column -->
                        <div class="space-y-6">
                            <!-- Status Info -->
                            <div>
                                <h2 class="text-xl font-semibold text-gray-800 mb-4">Status Konten</h2>
                                <div class="mb-4">
                                    <label class="block text-gray-700 text-sm font-bold mb-2">Ubah Status</label>
                                    <select name="status" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                                        <option value="draft" class="bg-yellow-100 text-yellow-800" <?php echo $post['status'] === 'draft' ? 'selected' : ''; ?>>Draft</option>
                                        <option value="published" class="bg-green-100 text-green-800" <?php echo $post['status'] === 'published' ? 'selected' : ''; ?>>Publish Sekarang</option>
                                        <option value="scheduled" class="bg-blue-100 text-blue-800" <?php echo $post['status'] === 'scheduled' ? 'selected' : ''; ?>>Dijadwalkan</option>
                                    </select>
                                    <p class="text-xs text-gray-500 mt-1">Pilih status yang diinginkan</p>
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
                                    <p class="text-sm text-gray-700" id="previewContent"><?php echo htmlspecialchars($post['content']); ?></p>
                                    <p class="text-sm text-blue-600 mt-2" id="previewHashtags"><?php echo htmlspecialchars($post['hashtags']); ?></p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="mt-8 flex justify-end space-x-4">
                        <a href="index.php?page=my_posts" class="bg-gray-500 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded-md transition duration-200">
                            Batal
                        </a>
                        <button type="submit" class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded-md transition duration-200">
                            <i class="fas fa-save mr-2"></i> Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </main>

    <?php include 'includes/footer.php'; ?>

    <script>
        // Live preview
        document.querySelector('textarea[name="content"]').addEventListener('input', function() {
            document.getElementById('previewContent').textContent = this.value || 'Konten akan muncul di sini...';
        });

        document.querySelector('input[name="hashtags"]').addEventListener('input', function() {
            document.getElementById('previewHashtags').textContent = this.value;
        });
    </script>
</body>
</html>