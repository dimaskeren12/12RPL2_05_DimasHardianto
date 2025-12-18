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
        if ($_POST['action'] === 'create_from_template') {
            $template_id = $_POST['template_id'];
            $title = sanitize_input($_POST['title']);
            $content = sanitize_input($_POST['content']);
            // Handle category_id properly - convert empty string to NULL
            $category_id = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null;
            
            $stmt = $db->prepare("INSERT INTO content_posts (user_id, category_id, title, content, status) VALUES (?, ?, ?, ?, 'draft')");
            $stmt->execute([$_SESSION['user_id'], $category_id, $title, $content]);
            
            $success = "Konten berhasil dibuat dari template!";
        }
    }
}

// Get templates (posts yang sudah published untuk dijadikan template)
$stmt = $db->prepare("
    SELECT cp.*, cc.name as category_name 
    FROM content_posts cp 
    LEFT JOIN content_categories cc ON cp.category_id = cc.id 
    WHERE cp.user_id = ? AND cp.status = 'published' 
    ORDER BY cp.created_at DESC
");
$stmt->execute([$_SESSION['user_id']]);
$templates = $stmt->fetchAll();

// Get categories
$stmt = $db->query("SELECT * FROM content_categories ORDER BY name");
$categories = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Template Konten - <?php echo APP_NAME; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="bg-gray-100 flex flex-col min-h-screen">
    <?php include 'includes/header.php'; ?>
    
    <main class="flex-1">
        <div class="container mx-auto px-4 py-8">
            <div class="max-w-6xl mx-auto">
                <div class="mb-8">
                    <h1 class="text-3xl font-bold text-gray-900 mb-2">Template Konten</h1>
                    <p class="text-gray-600">Gunakan konten yang sudah berhasil sebagai template untuk posting berikutnya</p>
                </div>

                <?php if (isset($success)): ?>
                    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-6">
                        <?php echo $success; ?>
                    </div>
                <?php endif; ?>

                <!-- Templates Grid -->
                <?php if (empty($templates)): ?>
                    <div class="bg-white rounded-lg shadow p-12 text-center card-hover">
                        <svg class="mx-auto h-12 w-12 text-gray-400 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                        </svg>
                        <h3 class="text-lg font-medium text-gray-900 mb-2">Belum ada template</h3>
                        <p class="text-gray-500 mb-6">Template akan tersedia setelah Anda mempublikasikan konten pertama</p>
                        <a href="index.php?page=create_content" class="btn-primary text-white px-6 py-3 rounded-lg">
                            Buat Konten Pertama
                        </a>
                    </div>
                <?php else: ?>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                        <?php foreach ($templates as $template): ?>
                            <div class="bg-white rounded-lg shadow card-hover">
                                <!-- Template Image -->
                                <?php if ($template['image_url']): ?>
                                    <img src="<?php echo htmlspecialchars($template['image_url']); ?>" alt="<?php echo htmlspecialchars($template['title']); ?>" class="w-full h-48 object-cover rounded-t-lg">
                                <?php else: ?>
                                    <div class="w-full h-48 bg-gray-200 rounded-t-lg flex items-center justify-center">
                                        <svg class="w-12 h-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                        </svg>
                                    </div>
                                <?php endif; ?>
                                
                                <!-- Template Content -->
                                <div class="p-6">
                                    <div class="flex items-center justify-between mb-3">
                                        <span class="px-3 py-1 text-xs rounded-full bg-green-100 text-green-800">
                                            Template
                                        </span>
                                        <span class="text-xs text-gray-500">
                                            <?php echo date('d M Y', strtotime($template['created_at'])); ?>
                                        </span>
                                    </div>
                                    
                                    <h3 class="text-lg font-semibold text-gray-900 mb-2"><?php echo htmlspecialchars($template['title']); ?></h3>
                                    
                                    <?php if ($template['category_name']): ?>
                                        <p class="text-sm text-blue-600 mb-2">📂 <?php echo htmlspecialchars($template['category_name']); ?></p>
                                    <?php endif; ?>
                                    
                                    <p class="text-gray-600 text-sm mb-4"><?php echo htmlspecialchars(substr($template['content'], 0, 100)) . '...'; ?></p>
                                    
                                    <!-- Use Template Button -->
                                    <button onclick="openTemplateModal(<?php echo $template['id']; ?>, '<?php echo htmlspecialchars($template['title']); ?>', '<?php echo htmlspecialchars($template['content']); ?>')" 
                                            class="w-full btn-primary text-white px-4 py-2 rounded-lg">
                                        Gunakan Template
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- Template Modal -->
    <div id="templateModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden z-50">
        <div class="flex items-center justify-center min-h-screen p-4">
            <div class="bg-white rounded-lg shadow-xl max-w-2xl w-full max-h-[90vh] overflow-y-auto modal-enter">
                <div class="p-6">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-lg font-semibold text-gray-900">Gunakan Template</h3>
                        <button onclick="closeTemplateModal()" class="text-gray-400 hover:text-gray-600">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                            </svg>
                        </button>
                    </div>
                    
                    <form method="POST">
                        <input type="hidden" name="action" value="create_from_template">
                        <input type="hidden" name="template_id" id="template_id">
                        
                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Judul</label>
                            <input type="text" name="title" id="template_title" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent" required>
                        </div>
                        
                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Kategori</label>
                            <select name="category_id" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                <option value="">Pilih Kategori</option>
                                <?php foreach ($categories as $category): ?>
                                    <option value="<?php echo $category['id']; ?>"><?php echo htmlspecialchars($category['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="mb-6">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Konten</label>
                            <textarea name="content" id="template_content" rows="8" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent" required></textarea>
                        </div>
                        
                        <div class="flex space-x-4">
                            <button type="submit" class="flex-1 btn-primary text-white px-4 py-2 rounded-lg">
                                Buat Konten Baru
                            </button>
                            <button type="button" onclick="closeTemplateModal()" class="flex-1 bg-gray-300 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-400 transition duration-200">
                                Batal
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>

    <script>
        function openTemplateModal(id, title, content) {
            document.getElementById('template_id').value = id;
            document.getElementById('template_title').value = title;
            document.getElementById('template_content').value = content;
            document.getElementById('templateModal').classList.remove('hidden');
        }

        function closeTemplateModal() {
            document.getElementById('templateModal').classList.add('hidden');
        }

        // Close modal when clicking outside
        document.getElementById('templateModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeTemplateModal();
            }
        });
    </script>
</body>
</html>
