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
        if ($_POST['action'] === 'toggle') {
            $id = $_POST['platform_id'];
            $is_active = $_POST['is_active'];
            
            $stmt = $db->prepare("UPDATE content_platforms SET is_active = ? WHERE id = ?");
            $stmt->execute([$is_active, $id]);
            
            $message = "Status platform berhasil diperbarui!";
        }
    }
}

// Get platforms
$stmt = $db->query("SELECT * FROM content_platforms ORDER BY name");
$platforms = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Platform Media Sosial - <?php echo APP_NAME; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="bg-gray-100 flex flex-col min-h-screen">
    <?php include 'includes/header.php'; ?>
    
    <main class="flex-1">
        <div class="container mx-auto px-4 py-8">
            <div class="flex justify-between items-center mb-8">
                <h1 class="text-3xl font-bold text-gray-800">Platform Media Sosial</h1>
                <p class="text-gray-600">Kelola platform yang akan digunakan untuk posting</p>
            </div>
            
            <?php if (isset($message)): ?>
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>
            
            <!-- Platforms Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php foreach ($platforms as $platform): ?>
                    <div class="bg-white rounded-lg shadow p-6">
                        <div class="flex items-center justify-between mb-4">
                            <div class="flex items-center">
                                <div class="w-12 h-12 bg-blue-100 rounded-full flex items-center justify-center mr-4">
                                    <i class="fas fa-share-alt text-blue-600 text-xl"></i>
                                </div>
                                <div>
                                    <h3 class="text-lg font-semibold text-gray-900"><?php echo htmlspecialchars($platform['name']); ?></h3>
                                    <p class="text-sm text-gray-500"><?php echo htmlspecialchars($platform['base_url']); ?></p>
                                </div>
                            </div>
                            <div class="flex items-center">
                                <form method="POST" class="inline">
                                    <input type="hidden" name="action" value="toggle">
                                    <input type="hidden" name="platform_id" value="<?php echo $platform['id']; ?>">
                                    <input type="hidden" name="is_active" value="<?php echo $platform['is_active'] ? '0' : '1'; ?>">
                                    <button type="submit" class="relative inline-flex flex-shrink-0 h-6 w-11 border-2 border-transparent rounded-full cursor-pointer transition-colors ease-in-out duration-200 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 <?php echo $platform['is_active'] ? 'bg-blue-600' : 'bg-gray-200'; ?>">
                                        <span class="sr-only">Toggle platform</span>
                                        <span class="translate-x-0 pointer-events-none inline-block h-5 w-5 rounded-full bg-white shadow transform ring-0 transition ease-in-out duration-200 <?php echo $platform['is_active'] ? 'translate-x-5' : 'translate-x-0'; ?>"></span>
                                    </button>
                                </form>
                            </div>
                        </div>
                        
                        <div class="flex items-center justify-between">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium <?php echo $platform['is_active'] ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'; ?>">
                                <?php echo $platform['is_active'] ? 'Aktif' : 'Nonaktif'; ?>
                            </span>
                            <a href="<?php echo $platform['base_url']; ?>" target="_blank" class="text-blue-600 hover:text-blue-900 text-sm">
                                <i class="fas fa-external-link-alt mr-1"></i> Kunjungi
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </main>
    
    <?php include 'includes/footer.php'; ?>
</body>
</html>
