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
        if ($_POST['action'] === 'create') {
            $title = sanitize_input($_POST['title']);
            $content = sanitize_input($_POST['content']);
            $category_id = $_POST['category_id'] ?? null;
            
            $stmt = $db->prepare("INSERT INTO content_posts (user_id, category_id, title, content, status) VALUES (?, ?, ?, ?, 'draft')");
            $stmt->execute([$_SESSION['user_id'], $category_id, $title, $content]);
            
            $message = "Konten berhasil dibuat!";
        } elseif ($_POST['action'] === 'update') {
            $id = $_POST['post_id'];
            $title = sanitize_input($_POST['title']);
            $content = sanitize_input($_POST['content']);
            $category_id = $_POST['category_id'] ?? null;
            $status = $_POST['status'];
            
            $stmt = $db->prepare("UPDATE content_posts SET title = ?, content = ?, category_id = ?, status = ? WHERE id = ? AND user_id = ?");
            $stmt->execute([$title, $content, $category_id, $status, $id, $_SESSION['user_id']]);
            
            $message = "Konten berhasil diperbarui!";
        } elseif ($_POST['action'] === 'delete') {
            $id = $_POST['post_id'];
            $stmt = $db->prepare("DELETE FROM content_posts WHERE id = ? AND user_id = ?");
            $stmt->execute([$id, $_SESSION['user_id']]);
            
            $message = "Konten berhasil dihapus!";
        }
    }
}

// Get categories
$stmt = $db->query("SELECT * FROM content_categories ORDER BY name");
$categories = $stmt->fetchAll();

// Get posts
$stmt = $db->prepare("SELECT cp.*, cc.name as category_name FROM content_posts cp LEFT JOIN content_categories cc ON cp.category_id = cc.id WHERE cp.user_id = ? ORDER BY cp.created_at DESC");
$stmt->execute([$_SESSION['user_id']]);
$posts = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Konten - <?php echo APP_NAME; ?></title>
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
                    <h1 class="text-3xl font-bold text-gray-800">Manajemen Konten</h1>
                    <p class="text-gray-600 mt-2">Buat dan kelola konten Anda</p>
                </div>
                <div class="flex space-x-4">
                    <a href="cetak_laporan.php" target="_blank" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded-md inline-flex items-center">
                        <i class="fas fa-print mr-2"></i> Cetak Laporan
                    </a>
                    <button onclick="openCreateModal()" class="btn-primary text-white font-bold py-2 px-4 rounded-md inline-flex items-center">
                        <i class="fas fa-plus mr-2"></i> Buat Konten Baru
                    </button>
                </div>
            </div>
            
            <?php if (isset($message)): ?>
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-6">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>
            
            <!-- Posts Table -->
            <div class="bg-white rounded-lg shadow overflow-hidden card-hover">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h2 class="text-xl font-semibold text-gray-800">Daftar Konten</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Judul</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Kategori</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tanggal Dibuat</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php foreach ($posts as $post): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($post['title']); ?></div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="text-sm text-gray-900"><?php echo htmlspecialchars($post['category_name'] ?? 'Tanpa kategori'); ?></span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium status-<?php echo $post['status']; ?>">
                                        <?php echo ucfirst($post['status']); ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?php echo format_date($post['created_at']); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                    <button onclick="editPost(<?php echo $post['id']; ?>)" class="text-blue-600 hover:text-blue-900 mr-3 hover-lift">
                                        <i class="fas fa-edit mr-1"></i>Edit
                                    </button>
                                    <button onclick="deletePost(<?php echo $post['id']; ?>)" class="text-red-600 hover:text-red-900 hover-lift">
                                        <i class="fas fa-trash mr-1"></i>Hapus
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>
    
    <!-- Create/Edit Modal -->
    <div id="postModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden">
        <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white modal-enter">
            <div class="mt-3">
                <h3 class="text-lg font-medium text-gray-900 mb-4" id="modalTitle">Buat Konten Baru</h3>
                <form id="postForm" method="POST">
                    <input type="hidden" name="action" id="formAction" value="create">
                    <input type="hidden" name="post_id" id="postId">
                    
                    <div class="mb-4">
                        <label class="block text-gray-700 text-sm font-bold mb-2">Judul</label>
                        <input type="text" name="title" id="postTitle" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    
                    <div class="mb-4">
                        <label class="block text-gray-700 text-sm font-bold mb-2">Kategori</label>
                        <select name="category_id" id="postCategory" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="">Pilih Kategori</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?php echo $category['id']; ?>"><?php echo htmlspecialchars($category['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-4">
                        <label class="block text-gray-700 text-sm font-bold mb-2">Konten</label>
                        <textarea name="content" id="postContent" rows="4" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
                    </div>
                    
                    <div class="mb-4">
                        <label class="block text-gray-700 text-sm font-bold mb-2">Status</label>
                        <select name="status" id="postStatus" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="draft">Draft</option>
                            <option value="published">Published</option>
                        </select>
                    </div>
                    
                    <div class="flex justify-end space-x-3">
                        <button type="button" onclick="closeModal()" class="bg-gray-500 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded-md transition duration-200">
                            Batal
                        </button>
                        <button type="submit" class="btn-primary text-white font-bold py-2 px-4 rounded-md">
                            Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Delete Modal -->
    <div id="deleteModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden">
        <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white modal-enter">
            <div class="mt-3 text-center">
                <h3 class="text-lg font-medium text-gray-900 mb-4">Konfirmasi Hapus</h3>
                <p class="text-gray-600 mb-6">Apakah Anda yakin ingin menghapus konten ini?</p>
                
                <form id="deleteForm" method="POST">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="post_id" id="deletePostId">
                    
                    <div class="flex justify-center space-x-3">
                        <button type="button" onclick="closeDeleteModal()" class="bg-gray-500 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded-md transition duration-200">
                            Batal
                        </button>
                        <button type="submit" class="bg-red-500 hover:bg-red-700 text-white font-bold py-2 px-4 rounded-md transition duration-200">
                            Hapus
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
    
    <script>
        function openCreateModal() {
            document.getElementById('modalTitle').textContent = 'Buat Konten Baru';
            document.getElementById('formAction').value = 'create';
            document.getElementById('postForm').reset();
            document.getElementById('postModal').classList.remove('hidden');
        }
        
        function editPost(postId) {
            document.getElementById('modalTitle').textContent = 'Edit Konten';
            document.getElementById('formAction').value = 'update';
            document.getElementById('postId').value = postId;
            document.getElementById('postModal').classList.remove('hidden');
        }
        
        function deletePost(postId) {
            document.getElementById('deletePostId').value = postId;
            document.getElementById('deleteModal').classList.remove('hidden');
        }
        
        function closeModal() {
            document.getElementById('postModal').classList.add('hidden');
        }
        
        function closeDeleteModal() {
            document.getElementById('deleteModal').classList.add('hidden');
        }
    </script>
</body>
</html>
