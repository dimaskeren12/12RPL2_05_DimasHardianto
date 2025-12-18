<?php
// Cek apakah user sudah login dan admin
if (!is_logged_in() || $_SESSION['user']['role'] !== 'admin') {
    redirect('login.php');
}

$database = new Database();
$db = $database->getConnection();

// Handle user actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'delete':
                $user_id = $_POST['user_id'];
                if ($user_id != $_SESSION['user_id']) { // Prevent self-deletion
                    $stmt = $db->prepare("DELETE FROM users WHERE id = ?");
                    $stmt->execute([$user_id]);
                    $message = "User berhasil dihapus.";
                } else {
                    $error = "Anda tidak dapat menghapus akun sendiri.";
                }
                break;
                
            case 'toggle_status':
                $user_id = $_POST['user_id'];
                if ($user_id != $_SESSION['user_id']) { // Prevent self-status change
                    $stmt = $db->prepare("SELECT status FROM users WHERE id = ?");
                    $stmt->execute([$user_id]);
                    $user = $stmt->fetch();
                    
                    if ($user) {
                        $new_status = $user['status'] === 'active' ? 'inactive' : 'active';
                        $stmt = $db->prepare("UPDATE users SET status = ? WHERE id = ?");
                        $stmt->execute([$new_status, $user_id]);
                        $message = "Status user berhasil diubah.";
                    }
                } else {
                    $error = "Anda tidak dapat mengubah status akun sendiri.";
                }
                break;
        }
    }
}

// Get all users
$stmt = $db->query("SELECT * FROM users ORDER BY created_at DESC");
$users = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen User - <?php echo APP_NAME; ?></title>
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
                    <h1 class="text-3xl font-bold text-gray-800">Manajemen User</h1>
                    <p class="text-gray-600 mt-2">Kelola semua pengguna dalam sistem</p>
                </div>
                
                <?php if (isset($message)): ?>
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-6">
                    <?php echo htmlspecialchars($message); ?>
                </div>
                <?php endif; ?>
                
                <?php if (isset($error)): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-6">
                    <?php echo htmlspecialchars($error); ?>
                </div>
                <?php endif; ?>
                
                <!-- Users Grid -->
                <div class="bg-white rounded-lg shadow overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-200">
                        <h2 class="text-xl font-semibold text-gray-800">Daftar User</h2>
                    </div>
                    <div class="p-6">
                        <?php if (empty($users)): ?>
                            <p class="text-gray-500 text-center py-4">Belum ada user dalam sistem.</p>
                        <?php else: ?>
                            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                                <?php foreach ($users as $user): ?>
                                    <div class="border border-gray-200 rounded-lg p-4 card-hover">
                                        <div class="flex items-start justify-between">
                                            <div class="flex items-center">
                                                <div class="flex-shrink-0 h-12 w-12">
                                                    <div class="h-12 w-12 rounded-full bg-gray-200 flex items-center justify-center">
                                                        <i class="fas fa-user text-gray-600"></i>
                                                    </div>
                                                </div>
                                                <div class="ml-4">
                                                    <h3 class="text-lg font-medium text-gray-900"><?php echo htmlspecialchars($user['full_name']); ?></h3>
                                                    <p class="text-sm text-gray-500">@<?php echo htmlspecialchars($user['username']); ?></p>
                                                </div>
                                            </div>
                                            <?php if ($user['id'] != $_SESSION['user_id']): // Show options for other users ?>
                                                <div class="relative">
                                                    <button onclick="toggleUserMenu(<?php echo $user['id']; ?>)" class="text-gray-400 hover:text-gray-600">
                                                        <i class="fas fa-ellipsis-v"></i>
                                                    </button>
                                                    <div id="user-menu-<?php echo $user['id']; ?>" class="absolute right-0 mt-2 w-48 bg-white rounded-md shadow-lg py-1 z-10 hidden">
                                                        <form method="POST" class="inline">
                                                            <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                            <input type="hidden" name="action" value="toggle_status">
                                                            <button type="submit" class="block w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                                                                <?php echo $user['status'] === 'active' ? 'Nonaktifkan' : 'Aktifkan'; ?>
                                                            </button>
                                                        </form>
                                                        <form method="POST" class="inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus user ini?')">
                                                            <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                            <input type="hidden" name="action" value="delete">
                                                            <button type="submit" class="block w-full text-left px-4 py-2 text-sm text-red-600 hover:bg-gray-100">
                                                                Hapus
                                                            </button>
                                                        </form>
                                                    </div>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <div class="mt-4">
                                            <p class="text-sm text-gray-600 truncate">
                                                <i class="fas fa-envelope mr-2"></i><?php echo htmlspecialchars($user['email']); ?>
                                            </p>
                                            
                                            <div class="flex items-center mt-3">
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                                                    <?php echo $user['role'] === 'admin' ? 'bg-purple-100 text-purple-800' : 'bg-blue-100 text-blue-800'; ?>">
                                                    <?php echo ucfirst($user['role']); ?>
                                                </span>
                                                
                                                <span class="ml-2 inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                                                    <?php echo $user['status'] === 'active' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'; ?>">
                                                    <?php echo $user['status'] === 'active' ? 'Active' : 'Inactive'; ?>
                                                </span>
                                            </div>
                                            
                                            <p class="text-xs text-gray-500 mt-3">
                                                <i class="fas fa-calendar-alt mr-2"></i><?php echo format_date($user['created_at']); ?>
                                            </p>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>
    
    <?php include 'includes/footer.php'; ?>
    
    <script>
        function toggleUserMenu(userId) {
            const menu = document.getElementById('user-menu-' + userId);
            const isOpen = !menu.classList.contains('hidden');
            
            // Close all menus
            document.querySelectorAll('[id^="user-menu-"]').forEach(el => {
                el.classList.add('hidden');
            });
            
            // Open clicked menu if it was closed
            if (!isOpen) {
                menu.classList.remove('hidden');
            }
        }
        
        // Close menus when clicking outside
        document.addEventListener('click', function(event) {
            if (!event.target.closest('[id^="user-menu-"]') && !event.target.closest('button')) {
                document.querySelectorAll('[id^="user-menu-"]').forEach(el => {
                    el.classList.add('hidden');
                });
            }
        });
    </script>
</body>
</html>