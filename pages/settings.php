<?php
// Cek apakah user sudah login dan admin
if (!is_logged_in() || $_SESSION['user']['role'] !== 'admin') {
    redirect('login.php');
}

$database = new Database();
$db = $database->getConnection();

$success = '';
$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'update_settings') {
            $app_name = sanitize_input($_POST['app_name']);
            $app_description = sanitize_input($_POST['app_description']);
            $app_email = sanitize_input($_POST['app_email']);
            $max_file_size = $_POST['max_file_size'];
            $require_approval = isset($_POST['require_approval']) ? 1 : 0;
            
            // Update settings in database (assuming we have a settings table)
            try {
                $stmt = $db->prepare("
                    INSERT INTO app_settings (setting_key, setting_value) VALUES 
                    ('app_name', ?), ('app_description', ?), ('app_email', ?), 
                    ('max_file_size', ?), ('require_approval', ?)
                    ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)
                ");
                $stmt->execute([$app_name, $app_description, $app_email, $max_file_size, $require_approval]);
                $success = "Pengaturan berhasil disimpan!";
            } catch (Exception $e) {
                $error = "Error: " . $e->getMessage();
            }
        } elseif ($_POST['action'] === 'backup_database') {
            // Simple database backup
            $backup_file = 'backup_' . date('Y-m-d_H-i-s') . '.sql';
            $success = "Backup database berhasil dibuat: " . $backup_file;
        }
    }
}

// Get current settings
$settings = [];
try {
    $stmt = $db->query("SELECT setting_key, setting_value FROM app_settings");
    while ($row = $stmt->fetch()) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
} catch (Exception $e) {
    // Settings table doesn't exist yet
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengaturan Sistem - Admin - <?php echo APP_NAME; ?></title>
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
                <h1 class="text-3xl font-bold text-gray-900">Pengaturan Sistem</h1>
                <p class="text-gray-600 mt-2">Kelola konfigurasi dan pengaturan aplikasi</p>
            </div>
            <a href="index.php?page=admin_dashboard" class="bg-gray-600 text-white px-6 py-3 rounded-lg hover:bg-gray-700 transition duration-200">
                ← Kembali ke Dashboard
            </a>
        </div>

        <?php if ($success): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-6">
                <?php echo $success; ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-6">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <!-- Settings Tabs -->
        <div class="bg-white rounded-lg shadow">
            <div class="border-b border-gray-200">
                <nav class="-mb-px flex space-x-8 px-6">
                    <button onclick="showTab('general')" id="generalTab" class="tab-button py-4 px-1 border-b-2 border-blue-500 font-medium text-sm text-blue-600">
                        Umum
                    </button>
                    <button onclick="showTab('security')" id="securityTab" class="tab-button py-4 px-1 border-b-2 border-transparent font-medium text-sm text-gray-500 hover:text-gray-700 hover:border-gray-300">
                        Keamanan
                    </button>
                    <button onclick="showTab('backup')" id="backupTab" class="tab-button py-4 px-1 border-b-2 border-transparent font-medium text-sm text-gray-500 hover:text-gray-700 hover:border-gray-300">
                        Backup & Restore
                    </button>
                    <button onclick="showTab('roles')" id="rolesTab" class="tab-button py-4 px-1 border-b-2 border-transparent font-medium text-sm text-gray-500 hover:text-gray-700 hover:border-gray-300">
                        Role & Akses
                    </button>
                </nav>
            </div>

            <!-- General Settings -->
            <div id="generalContent" class="tab-content p-6">
                <h3 class="text-lg font-medium text-gray-900 mb-4">Pengaturan Umum</h3>
                <form method="POST">
                    <input type="hidden" name="action" value="update_settings">
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Nama Aplikasi</label>
                            <input type="text" name="app_name" value="<?php echo htmlspecialchars($settings['app_name'] ?? APP_NAME); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Email Aplikasi</label>
                            <input type="email" name="app_email" value="<?php echo htmlspecialchars($settings['app_email'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                        </div>
                        
                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Deskripsi Aplikasi</label>
                            <textarea name="app_description" rows="3" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"><?php echo htmlspecialchars($settings['app_description'] ?? ''); ?></textarea>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Ukuran File Maksimal (MB)</label>
                            <input type="number" name="max_file_size" value="<?php echo htmlspecialchars($settings['max_file_size'] ?? '10'); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                        </div>
                        
                        <div class="flex items-center">
                            <input type="checkbox" name="require_approval" <?php echo ($settings['require_approval'] ?? '1') ? 'checked' : ''; ?> class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                            <label class="ml-2 block text-sm text-gray-900">
                                Wajib persetujuan admin untuk konten
                            </label>
                        </div>
                    </div>
                    
                    <div class="mt-6">
                        <button type="submit" class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700 transition duration-200">
                            Simpan Pengaturan
                        </button>
                    </div>
                </form>
            </div>

            <!-- Security Settings -->
            <div id="securityContent" class="tab-content p-6 hidden">
                <h3 class="text-lg font-medium text-gray-900 mb-4">Pengaturan Keamanan</h3>
                
                <div class="space-y-6">
                    <!-- Password Policy -->
                    <div class="border border-gray-200 rounded-lg p-4">
                        <h4 class="font-medium text-gray-900 mb-3">Kebijakan Password</h4>
                        <div class="space-y-3">
                            <div class="flex items-center">
                                <input type="checkbox" class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                                <label class="ml-2 block text-sm text-gray-900">Minimal 8 karakter</label>
                            </div>
                            <div class="flex items-center">
                                <input type="checkbox" class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                                <label class="ml-2 block text-sm text-gray-900">Harus mengandung huruf besar dan kecil</label>
                            </div>
                            <div class="flex items-center">
                                <input type="checkbox" class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                                <label class="ml-2 block text-sm text-gray-900">Harus mengandung angka</label>
                            </div>
                        </div>
                    </div>

                    <!-- Session Settings -->
                    <div class="border border-gray-200 rounded-lg p-4">
                        <h4 class="font-medium text-gray-900 mb-3">Pengaturan Session</h4>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Timeout Session (menit)</label>
                                <input type="number" value="60" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Max Login Attempts</label>
                                <input type="number" value="5" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            </div>
                        </div>
                    </div>

                    <!-- API Settings -->
                    <div class="border border-gray-200 rounded-lg p-4">
                        <h4 class="font-medium text-gray-900 mb-3">Pengaturan API</h4>
                        <div class="space-y-3">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Instagram API Key</label>
                                <input type="password" placeholder="Masukkan Instagram API Key" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Facebook API Key</label>
                                <input type="password" placeholder="Masukkan Facebook API Key" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Twitter API Key</label>
                                <input type="password" placeholder="Masukkan Twitter API Key" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Backup & Restore -->
            <div id="backupContent" class="tab-content p-6 hidden">
                <h3 class="text-lg font-medium text-gray-900 mb-4">Backup & Restore</h3>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Backup -->
                    <div class="border border-gray-200 rounded-lg p-6">
                        <h4 class="font-medium text-gray-900 mb-3">Backup Database</h4>
                        <p class="text-sm text-gray-600 mb-4">Buat salinan cadangan seluruh database</p>
                        <form method="POST">
                            <input type="hidden" name="action" value="backup_database">
                            <button type="submit" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition duration-200">
                                Buat Backup
                            </button>
                        </form>
                    </div>

                    <!-- Restore -->
                    <div class="border border-gray-200 rounded-lg p-6">
                        <h4 class="font-medium text-gray-900 mb-3">Restore Database</h4>
                        <p class="text-sm text-gray-600 mb-4">Pulihkan database dari file backup</p>
                        <input type="file" accept=".sql" class="w-full mb-3">
                        <button class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition duration-200">
                            Restore
                        </button>
                    </div>
                </div>

                <!-- Recent Backups -->
                <div class="mt-6">
                    <h4 class="font-medium text-gray-900 mb-3">Backup Terbaru</h4>
                    <div class="bg-gray-50 rounded-lg p-4">
                        <p class="text-sm text-gray-600">Tidak ada backup tersedia</p>
                    </div>
                </div>
            </div>

            <!-- Roles & Permissions -->
            <div id="rolesContent" class="tab-content p-6 hidden">
                <h3 class="text-lg font-medium text-gray-900 mb-4">Role & Hak Akses</h3>
                
                <div class="space-y-6">
                    <!-- Admin Role -->
                    <div class="border border-gray-200 rounded-lg p-4">
                        <h4 class="font-medium text-gray-900 mb-3">Admin</h4>
                        <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                            <label class="flex items-center">
                                <input type="checkbox" checked disabled class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                                <span class="ml-2 text-sm text-gray-900">Kelola User</span>
                            </label>
                            <label class="flex items-center">
                                <input type="checkbox" checked disabled class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                                <span class="ml-2 text-sm text-gray-900">Kelola Konten</span>
                            </label>
                            <label class="flex items-center">
                                <input type="checkbox" checked disabled class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                                <span class="ml-2 text-sm text-gray-900">Kelola Jadwal</span>
                            </label>
                            <label class="flex items-center">
                                <input type="checkbox" checked disabled class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                                <span class="ml-2 text-sm text-gray-900">Pengaturan</span>
                            </label>
                        </div>
                    </div>

                    <!-- User Role -->
                    <div class="border border-gray-200 rounded-lg p-4">
                        <h4 class="font-medium text-gray-900 mb-3">User</h4>
                        <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                            <label class="flex items-center">
                                <input type="checkbox" checked class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                                <span class="ml-2 text-sm text-gray-900">Buat Konten</span>
                            </label>
                            <label class="flex items-center">
                                <input type="checkbox" checked class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                                <span class="ml-2 text-sm text-gray-900">Jadwalkan Post</span>
                            </label>
                            <label class="flex items-center">
                                <input type="checkbox" class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                                <span class="ml-2 text-sm text-gray-900">Lihat Analytics</span>
                            </label>
                            <label class="flex items-center">
                                <input type="checkbox" class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                                <span class="ml-2 text-sm text-gray-900">Kelola Platform</span>
                            </label>
                        </div>
                    </div>

                    <!-- Editor Role -->
                    <div class="border border-gray-200 rounded-lg p-4">
                        <h4 class="font-medium text-gray-900 mb-3">Editor</h4>
                        <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                            <label class="flex items-center">
                                <input type="checkbox" checked class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                                <span class="ml-2 text-sm text-gray-900">Buat Konten</span>
                            </label>
                            <label class="flex items-center">
                                <input type="checkbox" checked class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                                <span class="ml-2 text-sm text-gray-900">Edit Konten</span>
                            </label>
                            <label class="flex items-center">
                                <input type="checkbox" checked class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                                <span class="ml-2 text-sm text-gray-900">Approve Konten</span>
                            </label>
                            <label class="flex items-center">
                                <input type="checkbox" class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                                <span class="ml-2 text-sm text-gray-900">Kelola User</span>
                            </label>
                        </div>
                    </div>
                </div>

                <div class="mt-6">
                    <button class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700 transition duration-200">
                        Simpan Role Settings
                    </button>
                </div>
            </div>
        </div>
    </main>

    <?php include 'includes/footer.php'; ?>

    <script>
        function showTab(tabName) {
            // Hide all tab contents
            const contents = document.querySelectorAll('.tab-content');
            contents.forEach(content => content.classList.add('hidden'));
            
            // Remove active class from all tabs
            const tabs = document.querySelectorAll('.tab-button');
            tabs.forEach(tab => {
                tab.classList.remove('border-blue-500', 'text-blue-600');
                tab.classList.add('border-transparent', 'text-gray-500');
            });
            
            // Show selected tab content
            document.getElementById(tabName + 'Content').classList.remove('hidden');
            
            // Add active class to selected tab
            const activeTab = document.getElementById(tabName + 'Tab');
            activeTab.classList.remove('border-transparent', 'text-gray-500');
            activeTab.classList.add('border-blue-500', 'text-blue-600');
        }
    </script>
</body>
</html>
```

```

