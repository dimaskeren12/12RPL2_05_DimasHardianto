<?php
require_once 'config/config.php';
require_once 'config/database.php';

$success = false;
$error = '';

// Cek apakah database sudah ada
try {
    $database = new Database();
    $db = $database->getConnection();
    
    if ($db) {
        // Cek apakah tabel sudah ada
        $stmt = $db->query("SHOW TABLES LIKE 'users'");
        if ($stmt->rowCount() > 0) {
            $success = true;
            $message = "Database sudah terinstall!";
        } else {
            $message = "Database belum terinstall.";
        }
    }
} catch (Exception $e) {
    $error = "Error koneksi: " . $e->getMessage();
}

// Auto create database jika diminta
if (isset($_GET['create_db']) && $_GET['create_db'] == '1') {
    try {
        // Baca file schema.sql
        $sql = file_get_contents('database/schema.sql');
        
        // Split SQL commands
        $commands = explode(';', $sql);
        
        foreach ($commands as $command) {
            $command = trim($command);
            if (!empty($command)) {
                $db->exec($command);
            }
        }
        
        $success = true;
        $message = "Database berhasil dibuat!";
        
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Install - <?php echo APP_NAME; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-gray-100 min-h-screen flex items-center justify-center">
    <div class="bg-white p-8 rounded-lg shadow-md w-full max-w-md">
        <div class="text-center mb-8">
            <h1 class="text-2xl font-bold text-gray-800">Setup Database</h1>
            <p class="text-gray-600 mt-2"><?php echo APP_NAME; ?></p>
        </div>
        
        <?php if ($error): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                <i class="fas fa-exclamation-triangle mr-2"></i>
                <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                <i class="fas fa-check-circle mr-2"></i>
                <?php echo $message; ?>
            </div>
            
            <div class="text-center">
                <a href="index.php?page=login" class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded-md transition duration-200 inline-block">
                    <i class="fas fa-sign-in-alt mr-2"></i>
                    Login ke Aplikasi
                </a>
            </div>
        <?php else: ?>
            <div class="bg-yellow-100 border border-yellow-400 text-yellow-700 px-4 py-3 rounded mb-4">
                <i class="fas fa-info-circle mr-2"></i>
                <?php echo $message; ?>
            </div>
            
            <div class="text-center">
                <a href="install.php?create_db=1" class="bg-green-500 hover:bg-green-700 text-white font-bold py-2 px-4 rounded-md transition duration-200 inline-block">
                    <i class="fas fa-database mr-2"></i>
                    Buat Database Otomatis
                </a>
            </div>
            
            <div class="mt-4 text-center text-sm text-gray-600">
                <p>Atau import manual file <code>database/schema.sql</code> ke phpMyAdmin</p>
            </div>
        <?php endif; ?>
        
        <div class="mt-8 text-center text-sm text-gray-500">
            <p>Default login:</p>
            <p><strong>Username:</strong> admin</p>
            <p><strong>Password:</strong> admin123</p>
        </div>
    </div>
</body>
</html>
