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
        if ($_POST['action'] === 'delete') {
            $post_id = $_POST['post_id'];

            // Hapus konten tanpa validasi kepemilikan
            $stmt = $db->prepare("DELETE FROM content_posts WHERE id = ?");
            $stmt->execute([$post_id]);
            $success = "Post berhasil dihapus!";
        }
    }
}

// Get all posts (tidak lagi difilter berdasarkan user_id)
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
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Semua Konten - <?php echo APP_NAME; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="bg-gray-100 flex flex-col min-h-screen">
    <?php include 'includes/header.php'; ?>
    
    <main class="flex-1">
        <div class="container mx-auto px-4 py-8">
            <div class="max-w-6xl mx-auto">
                <div class="flex justify-between items-center mb-8">
                    <div>
                        <h1 class="text-3xl font-bold text-gray-900">Semua Konten</h1>
                        <p class="text-gray-600 mt-2">Lihat dan kelola semua konten dari semua pengguna</p>
                    </div>
                    <div class="flex space-x-4">
                        <a href="cetak_pdf.php" class="bg-red-600 hover:bg-red-700 text-white px-6 py-3 rounded-lg transition duration-200 inline-flex items-center">
                            <i class="fas fa-file-pdf mr-2"></i> Ekspor PDF
                        </a>
                        <a href="index.php?page=create_content" class="btn-primary text-white px-6 py-3 rounded-lg inline-flex items-center">
                            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                            </svg>
                            Buat Konten Baru
                        </a>
                    </div>
                </div>

                <?php if (isset($success)): ?>
                    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-6">
                        <?php echo $success; ?>
                    </div>
                <?php endif; ?>

                <!-- Filter -->
                <div class="bg-white rounded-lg shadow p-6 mb-6 card-hover">
                    <div class="flex flex-wrap gap-4">
                        <select id="statusFilter" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            <option value="">Semua Status</option>
                            <option value="draft">Draft</option>
                            <option value="scheduled">Terjadwal</option>
                            <option value="published">Dipublikasi</option>
                            <option value="failed">Gagal</option>
                        </select>
                        
                        <select id="categoryFilter" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            <option value="">Semua Kategori</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?php echo $category['id']; ?>"><?php echo htmlspecialchars($category['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                        
                        <input type="text" id="searchInput" placeholder="Cari konten..." class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                    </div>
                </div>

                <!-- Posts Grid -->
                <?php if (empty($posts)): ?>
                    <div class="bg-white rounded-lg shadow p-12 text-center card-hover">
                        <svg class="mx-auto h-12 w-12 text-gray-400 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                        </svg>
                        <h3 class="text-lg font-medium text-gray-900 mb-2">Belum ada konten</h3>
                        <p class="text-gray-500 mb-6">Mulai buat konten pertama Anda!</p>
                        <a href="index.php?page=create_content" class="btn-primary text-white px-6 py-3 rounded-lg">
                            Buat Konten Pertama
                        </a>
                    </div>
                <?php else: ?>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6" id="postsGrid">
                        <?php foreach ($posts as $post): ?>
                            <div class="bg-white rounded-lg shadow post-card card-hover" 
                                 data-status="<?php echo $post['status']; ?>" 
                                 data-category="<?php echo $post['category_id']; ?>"
                                 data-title="<?php echo strtolower($post['title']); ?>">
                                
                                <!-- Post Image -->
                                <?php if ($post['image_url']): ?>
                                    <img src="<?php echo htmlspecialchars($post['image_url']); ?>" alt="<?php echo htmlspecialchars($post['title']); ?>" class="w-full h-48 object-cover rounded-t-lg">
                                <?php else: ?>
                                    <div class="w-full h-48 bg-gray-200 rounded-t-lg flex items-center justify-center">
                                        <svg class="w-12 h-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                        </svg>
                                    </div>
                                <?php endif; ?>
                                
                                <!-- Post Content -->
                                <div class="p-6">
                                    <div class="flex items-center justify-between mb-3">
                                        <span class="px-3 py-1 text-xs rounded-full 
                                            <?php 
                                            switch($post['status']) {
                                                case 'published': echo 'bg-green-100 text-green-800'; break;
                                                case 'scheduled': echo 'bg-yellow-100 text-yellow-800'; break;
                                                case 'draft': echo 'bg-gray-100 text-gray-800'; break;
                                                case 'failed': echo 'bg-red-100 text-red-800'; break;
                                                default: echo 'bg-gray-100 text-gray-800';
                                            }
                                            ?>">
                                            <?php echo ucfirst($post['status']); ?>
                                        </span>
                                        <span class="text-xs text-gray-500">
                                            <?php echo date('d M Y', strtotime($post['created_at'])); ?>
                                        </span>
                                    </div>
                                    
                                    <h3 class="text-lg font-semibold text-gray-900 mb-2"><?php echo htmlspecialchars($post['title']); ?></h3>
                                    
                                    <?php if ($post['category_name']): ?>
                                        <p class="text-sm text-blue-600 mb-2">📂 <?php echo htmlspecialchars($post['category_name']); ?></p>
                                    <?php endif; ?>
                                    
                                    <p class="text-sm text-gray-600 mb-2">
                                        <i class="fas fa-user mr-1"></i>
                                        <strong><?php echo htmlspecialchars($post['author_name']); ?></strong>
                                    </p>
                                    
                                    <p class="text-gray-600 text-sm mb-4"><?php echo htmlspecialchars(substr($post['content'], 0, 100)) . '...'; ?></p>
                                    
                                    <!-- Actions -->
                                    <div class="flex space-x-2">
                                        <a href="cetak_pdf.php?post_id=<?php echo $post['id']; ?>" class="flex-1 bg-orange-600 text-white px-3 py-2 rounded text-center text-sm hover:bg-orange-700 transition duration-200 hover-lift" target="_blank">
                                            Report PDF
                                        </a>
                                        <a href="index.php?page=edit_post&id=<?php echo $post['id']; ?>" class="flex items-center justify-center bg-blue-600 text-white px-3 py-2 rounded text-sm hover:bg-blue-700 transition duration-200 hover-lift">
                                            Edit
                                        </a>

                                        <a href="index.php?page=schedule&post_id=<?php echo $post['id']; ?>" class="flex items-center justify-center bg-green-600 text-white px-3 py-2 rounded text-sm <?php echo $post['status'] === 'draft' ? 'hover:bg-green-700' : 'opacity-50 cursor-not-allowed'; ?> transition duration-200 hover-lift" <?php echo $post['status'] !== 'draft' ? 'onclick="return false;"' : ''; ?>>
                                            Jadwalkan
                                        </a>

                                        <form method="POST" class="flex-1 flex" onsubmit="return confirm('Yakin ingin menghapus konten ini?')">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="post_id" value="<?php echo $post['id']; ?>">
                                            <button type="submit" class="flex-1 bg-red-600 text-white px-3 py-2 rounded text-center text-sm hover:bg-red-700 transition duration-200 hover-lift">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <?php include 'includes/footer.php'; ?>

    <script>
        // Filter functionality
        document.getElementById('statusFilter').addEventListener('change', filterPosts);
        document.getElementById('categoryFilter').addEventListener('change', filterPosts);
        document.getElementById('searchInput').addEventListener('input', filterPosts);

        function filterPosts() {
            const statusFilter = document.getElementById('statusFilter').value;
            const categoryFilter = document.getElementById('categoryFilter').value;
            const searchInput = document.getElementById('searchInput').value.toLowerCase();
            
            const posts = document.querySelectorAll('.post-card');
            
            posts.forEach(post => {
                const postStatus = post.getAttribute('data-status');
                const postCategory = post.getAttribute('data-category');
                const postTitle = post.getAttribute('data-title');
                
                let show = true;
                
                if (statusFilter && postStatus !== statusFilter) {
                    show = false;
                }
                
                if (categoryFilter && postCategory !== categoryFilter) {
                    show = false;
                }
                
                if (searchInput && !postTitle.includes(searchInput)) {
                    show = false;
                }
                
                post.style.display = show ? 'block' : 'none';
            });
        }
    </script>
</body>
</html>
