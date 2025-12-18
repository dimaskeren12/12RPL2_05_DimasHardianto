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
        if ($_POST['action'] === 'approve') {
            $post_id = $_POST['post_id'];
            $stmt = $db->prepare("UPDATE content_posts SET status = 'approved' WHERE id = ?");
            $stmt->execute([$post_id]);
            $success = "Konten berhasil disetujui!";
        } elseif ($_POST['action'] === 'reject') {
            $post_id = $_POST['post_id'];
            $reason = sanitize_input($_POST['rejection_reason']);
            $stmt = $db->prepare("UPDATE content_posts SET status = 'rejected', rejection_reason = ? WHERE id = ?");
            $stmt->execute([$reason, $post_id]);
            $success = "Konten berhasil ditolak!";
        } elseif ($_POST['action'] === 'delete') {
            $post_id = $_POST['post_id'];
            $stmt = $db->prepare("DELETE FROM content_posts WHERE id = ?");
            $stmt->execute([$post_id]);
            $success = "Konten berhasil dihapus!";
        }
    }
}

// Get all posts with user info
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

// DEBUG: Hapus setelah testing
// echo "<pre>Total posts found: " . count($posts) . "</pre>";
// die();

// Get categories for filter
$stmt = $db->query("SELECT * FROM content_categories ORDER BY name");
$categories = $stmt->fetchAll();

// Get users for filter
$stmt = $db->query("SELECT id, full_name FROM users ORDER BY full_name");
$users = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Semua Konten - Admin - <?php echo APP_NAME; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="bg-gray-100 min-h-screen flex flex-col">
    <?php include 'includes/header.php'; ?>
    
    <main class="flex-1 container mx-auto px-4 py-8">
        <!-- Header -->
        <div class="flex justify-between items-center mb-8">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Semua Konten</h1>
                <p class="text-gray-600 mt-2">Kelola dan review semua konten dari seluruh user</p>
            </div>
            <div class="flex space-x-4">
               <a href="/Pkl/cetak_pdf.php" class="bg-red-600 hover:bg-red-700 text-white px-6 py-3 rounded-lg transition duration-200 inline-flex items-center">
    <i class="fas fa-file-pdf mr-2"></i> Ekspor PDF
</a>
                <a href="index.php?page=admin_dashboard" class="bg-gray-600 text-white px-6 py-3 rounded-lg hover:bg-gray-700 transition duration-200 inline-flex items-center">
                    <i class="fas fa-arrow-left mr-2"></i> Kembali ke Dashboard
                </a>
            </div>
        </div>

        <?php if (isset($success)): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-6">
                <?php echo $success; ?>
            </div>
        <?php endif; ?>

        <!-- Filters -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <select id="statusFilter" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                    <option value="">Semua Status</option>
                    <option value="draft">Draft</option>
                    <option value="pending_approval">Menunggu Persetujuan</option>
                    <option value="approved">Disetujui</option>
                    <option value="rejected">Ditolak</option>
                    <option value="scheduled">Terjadwal</option>
                    <option value="published">Dipublikasi</option>
                </select>
                
                <select id="categoryFilter" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                    <option value="">Semua Kategori</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?php echo $category['id']; ?>"><?php echo htmlspecialchars($category['name']); ?></option>
                    <?php endforeach; ?>
                </select>
                
                <select id="userFilter" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                    <option value="">Semua User</option>
                    <?php foreach ($users as $user): ?>
                        <option value="<?php echo $user['id']; ?>"><?php echo htmlspecialchars($user['full_name']); ?></option>
                    <?php endforeach; ?>
                </select>
                
                <input type="text" id="searchInput" placeholder="Cari konten..." class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
            </div>
        </div>

        <!-- Posts Table -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Konten</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Author</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Kategori</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tanggal</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php foreach ($posts as $post): ?>
                            <tr class="post-row" 
                                data-status="<?php echo $post['status']; ?>" 
                                data-category="<?php echo $post['category_id']; ?>"
                                data-user="<?php echo $post['user_id']; ?>"
                                data-title="<?php echo strtolower($post['title']); ?>">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex items-center">
                                        <?php if ($post['image_url']): ?>
                                            <img class="h-10 w-10 rounded-lg object-cover" src="<?php echo htmlspecialchars($post['image_url']); ?>" alt="">
                                        <?php else: ?>
                                            <div class="h-10 w-10 rounded-lg bg-gray-200 flex items-center justify-center">
                                                <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                                </svg>
                                            </div>
                                        <?php endif; ?>
                                        <div class="ml-4">
                                            <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($post['title']); ?></div>
                                            <div class="text-sm text-gray-500"><?php echo htmlspecialchars(substr($post['content'], 0, 50)) . '...'; ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm text-gray-900"><?php echo htmlspecialchars($post['author_name']); ?></div>
                                    <div class="text-sm text-gray-500"><?php echo htmlspecialchars($post['author_email']); ?></div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    <?php echo $post['category_name'] ? htmlspecialchars($post['category_name']) : '-'; ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <?php
                                    $statusColors = [
                                        'draft' => 'bg-gray-100 text-gray-800',
                                        'pending_approval' => 'bg-yellow-100 text-yellow-800',
                                        'approved' => 'bg-green-100 text-green-800',
                                        'rejected' => 'bg-red-100 text-red-800',
                                        'scheduled' => 'bg-blue-100 text-blue-800',
                                        'published' => 'bg-green-100 text-green-800'
                                    ];
                                    $statusText = [
                                        'draft' => 'Draft',
                                        'pending_approval' => 'Menunggu Approval',
                                        'approved' => 'Disetujui',
                                        'rejected' => 'Ditolak',
                                        'scheduled' => 'Terjadwal',
                                        'published' => 'Dipublikasi'
                                    ];
                                    ?>
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?php echo $statusColors[$post['status']] ?? 'bg-gray-100 text-gray-800'; ?>">
                                        <?php echo $statusText[$post['status']] ?? ucfirst($post['status']); ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?php echo date('d M Y H:i', strtotime($post['created_at'])); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                    <div class="flex space-x-2">
                                        <button onclick="viewPost(<?php echo $post['id']; ?>)" class="text-blue-600 hover:text-blue-900">Lihat</button>
                                        
                                        <?php if ($post['status'] === 'pending_approval'): ?>
                                            <form method="POST" class="inline">
                                                <input type="hidden" name="action" value="approve">
                                                <input type="hidden" name="post_id" value="<?php echo $post['id']; ?>">
                                                <button type="submit" class="text-green-600 hover:text-green-900">Setujui</button>
                                            </form>
                                            
                                            <button onclick="rejectPost(<?php echo $post['id']; ?>)" class="text-red-600 hover:text-red-900">Tolak</button>
                                        <?php endif; ?>
                                        
                                        <form method="POST" class="inline" onsubmit="return confirm('Yakin ingin menghapus konten ini?')">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="post_id" value="<?php echo $post['id']; ?>">
                                            <button type="submit" class="text-red-600 hover:text-red-900">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <!-- Rejection Modal -->
    <div id="rejectionModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden z-50">
        <div class="flex items-center justify-center min-h-screen p-4">
            <div class="bg-white rounded-lg shadow-xl max-w-md w-full">
                <div class="p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Tolak Konten</h3>
                    <form method="POST" id="rejectionForm">
                        <input type="hidden" name="action" value="reject">
                        <input type="hidden" name="post_id" id="rejectPostId">
                        
                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Alasan Penolakan</label>
                            <textarea name="rejection_reason" rows="4" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent" placeholder="Berikan alasan mengapa konten ditolak..." required></textarea>
                        </div>
                        
                        <div class="flex space-x-4">
                            <button type="submit" class="flex-1 bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700 transition duration-200">
                                Tolak Konten
                            </button>
                            <button type="button" onclick="closeRejectionModal()" class="flex-1 bg-gray-300 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-400 transition duration-200">
                                Batal
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- View Post Modal -->
    <div id="viewPostModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden z-50">
        <div class="flex items-center justify-center min-h-screen p-4">
            <div class="bg-white rounded-lg shadow-xl max-w-2xl w-full max-h-[90vh] overflow-y-auto">
                <div class="p-6">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-lg font-semibold text-gray-900">Detail Konten</h3>
                        <button onclick="closeViewModal()" class="text-gray-400 hover:text-gray-600">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                            </svg>
                        </button>
                    </div>
                    <div id="postContent">
                        <!-- Post content will be loaded here -->
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>

    <script>
        // Filter functionality
        document.getElementById('statusFilter').addEventListener('change', filterPosts);
        document.getElementById('categoryFilter').addEventListener('change', filterPosts);
        document.getElementById('userFilter').addEventListener('change', filterPosts);
        document.getElementById('searchInput').addEventListener('input', filterPosts);

        function filterPosts() {
            const statusFilter = document.getElementById('statusFilter').value;
            const categoryFilter = document.getElementById('categoryFilter').value;
            const userFilter = document.getElementById('userFilter').value;
            const searchInput = document.getElementById('searchInput').value.toLowerCase();
            
            const rows = document.querySelectorAll('.post-row');
            
            rows.forEach(row => {
                const rowStatus = row.getAttribute('data-status');
                const rowCategory = row.getAttribute('data-category');
                const rowUser = row.getAttribute('data-user');
                const rowTitle = row.getAttribute('data-title');
                
                let show = true;
                
                if (statusFilter && rowStatus !== statusFilter) {
                    show = false;
                }
                
                if (categoryFilter && rowCategory !== categoryFilter) {
                    show = false;
                }
                
                if (userFilter && rowUser !== userFilter) {
                    show = false;
                }
                
                if (searchInput && !rowTitle.includes(searchInput)) {
                    show = false;
                }
                
                row.style.display = show ? '' : 'none';
            });
        }

        function rejectPost(postId) {
            document.getElementById('rejectPostId').value = postId;
            document.getElementById('rejectionModal').classList.remove('hidden');
        }

        function closeRejectionModal() {
            document.getElementById('rejectionModal').classList.add('hidden');
            document.getElementById('rejectionForm').reset();
        }

        function viewPost(postId) {
            // In a real application, you would fetch the post content via AJAX
            // For now, we'll just show a placeholder
            document.getElementById('postContent').innerHTML = `
                <div class="text-center py-8">
                    <p class="text-gray-500">Loading post content...</p>
                    <p class="text-sm text-gray-400 mt-2">Post ID: ${postId}</p>
                </div>
            `;
            document.getElementById('viewPostModal').classList.remove('hidden');
        }

        function closeViewModal() {
            document.getElementById('viewPostModal').classList.add('hidden');
        }

        // Close modals when clicking outside
        document.getElementById('rejectionModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeRejectionModal();
            }
        });

        document.getElementById('viewPostModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeViewModal();
            }
        });
    </script>
</body>
</html>
```

```

