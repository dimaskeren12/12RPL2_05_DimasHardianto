<?php
require_once 'config/config.php';
require_once 'config/database.php';

$step = $_GET['step'] ?? '1';
$message = '';
$error = '';

if ($step == '2' && isset($_POST['setup_db'])) {
    try {
        // Baca file schema.sql
        $sql = file_get_contents('database/schema.sql');
        
        // Split SQL commands
        $commands = explode(';', $sql);
        
        $database = new Database();
        $db = $database->getConnection();
        
        foreach ($commands as $command) {
            $command = trim($command);
            if (!empty($command)) {
                $db->exec($command);
            }
        }
        
        $message = "Database berhasil dibuat! Silakan login.";
        $step = '3';
        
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
    <title>Setup - <?php echo APP_NAME; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-gray-100 min-h-screen flex items-center justify-center">
    <div class="bg-white p-8 rounded-lg shadow-md w-full max-w-md">
        <div class="text-center mb-8">
            <h1 class="text-2xl font-bold text-gray-800">Setup Aplikasi</h1>
            <p class="text-gray-600 mt-2"><?php echo APP_NAME; ?></p>
        </div>
        
        <?php if ($step == '1'): ?>
            <div class="text-center">
                <div class="mb-4">
                    <i class="fas fa-database text-4xl text-blue-500 mb-4"></i>
                </div>
                <h2 class="text-lg font-semibold mb-4">Setup Database</h2>
                <p class="text-gray-600 mb-6">Klik tombol di bawah untuk membuat database dan tabel secara otomatis.</p>
                
                <form method="POST" action="setup.php?step=2">
                    <button type="submit" name="setup_db" class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-6 rounded-md transition duration-200">
                        <i class="fas fa-play mr-2"></i>
                        Mulai Setup
                    </button>
                </form>
            </div>
            
        <?php elseif ($step == '2'): ?>
            <div class="text-center">
                <div class="mb-4">
                    <i class="fas fa-spinner fa-spin text-4xl text-blue-500 mb-4"></i>
                </div>
                <h2 class="text-lg font-semibold mb-4">Setup Database</h2>
                <p class="text-gray-600 mb-6">Sedang membuat database dan tabel...</p>
            </div>
            
        <?php elseif ($step == '3'): ?>
            <div class="text-center">
                <div class="mb-4">
                    <i class="fas fa-check-circle text-4xl text-green-500 mb-4"></i>
                </div>
                <h2 class="text-lg font-semibold mb-4">Setup Selesai!</h2>
                <p class="text-gray-600 mb-6">Database berhasil dibuat. Silakan login ke aplikasi.</p>
                
                <a href="login.php" class="bg-green-500 hover:bg-green-700 text-white font-bold py-2 px-6 rounded-md transition duration-200 inline-block">
                    <i class="fas fa-sign-in-alt mr-2"></i>
                    Login Sekarang
                </a>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4 mt-4">
                <i class="fas fa-exclamation-triangle mr-2"></i>
                <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <div class="mt-8 text-center text-sm text-gray-500">
            <p>Default login setelah setup:</p>
            <p><strong>Username:</strong> admin</p>
            <p><strong>Password:</strong> admin123</p>
        </div>
    </div>
</body>
</html>
