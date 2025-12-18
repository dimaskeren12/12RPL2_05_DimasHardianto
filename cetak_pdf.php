<?php
// Start output buffering
ob_start();

// Include configuration
require_once __DIR__ . '/config/config.php';

// Enable all error reporting
ini_set('display_errors', 0); // Disable display errors to prevent output
ini_set('display_startup_errors', 0);
error_reporting(E_ALL);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/php_error.log');

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if vendor/autoload.php exists
$autoloadPath = __DIR__ . '/vendor/autoload.php';
if (!file_exists($autoloadPath)) {
    die('File autoload.php tidak ditemukan. Pastikan Anda telah menjalankan "composer install"');
}
require $autoloadPath;

use Dompdf\Dompdf;
use Dompdf\Options;

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    // Clear any output before sending headers
    ob_clean();
    header('HTTP/1.1 401 Unauthorized');
    die('Anda harus login untuk mengakses halaman ini');
}

// Database connection
$configPath = __DIR__ . '/config/database.php';
if (!file_exists($configPath)) {
    die('File konfigurasi database tidak ditemukan');
}

require_once $configPath;

try {
    $database = new Database();
    $db = $database->getConnection();

    if (!$db) {
        throw new Exception('Gagal terhubung ke database');
    }

    // Test query
    $testQuery = "SELECT 1";
    $testStmt = $db->query($testQuery);
    if ($testQuery === false) {
        throw new Exception('Query test gagal: ' . implode(' ', $db->errorInfo()));
    }

// Ambil data konten
if (isset($_GET['post_id'])) {
    $query = "SELECT cp.*, u.full_name, cc.name as category_name
              FROM content_posts cp
              LEFT JOIN users u ON cp.user_id = u.id
              LEFT JOIN content_categories cc ON cp.category_id = cc.id
              WHERE cp.id = ?
              ORDER BY cp.created_at DESC";
    $stmt = $db->prepare($query);
    $stmt->execute([$_GET['post_id']]);
} else {
    $query = "SELECT cp.*, u.full_name, cc.name as category_name
              FROM content_posts cp
              LEFT JOIN users u ON cp.user_id = u.id
              LEFT JOIN content_categories cc ON cp.category_id = cc.id
              ORDER BY cp.created_at DESC";
    $stmt = $db->prepare($query);
    $stmt->execute();
}
$posts = $stmt->fetchAll(PDO::FETCH_ASSOC);

$logoPath = __DIR__ . '/assets/Logo Sentra Herbal.png';
$logoData = '';
if (file_exists($logoPath)) {
    $logoContents = @file_get_contents($logoPath);
    if ($logoContents !== false) {
        $logoData = 'data:image/png;base64,' . base64_encode($logoContents);
    }
}

// Buat HTML untuk PDF
ob_start();
?>
<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Laporan Konten - <?= APP_NAME ?></title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; line-height: 1.5; color: #333; }
        .header { text-align: center; margin-bottom: 20px; border-bottom: 2px solid #eee; padding-bottom: 15px; }
        .header h1 { margin: 0; color: #2c3e50; font-size: 24px; }
        .header p { margin: 5px 0 0; color: #7f8c8d; }
        .content-card { 
            border: 1px solid #e0e0e0; 
            border-radius: 5px;
            padding: 15px; 
            margin-bottom: 15px; 
            page-break-inside: avoid;
            background: #fff;
        }
        .content-card h3 { 
            margin: 0 0 10px 0; 
            color: #2c3e50;
            font-size: 16px;
            border-bottom: 1px solid #eee;
            padding-bottom: 8px;
        }
        .meta { 
            font-size: 11px; 
            color: #7f8c8d; 
            margin-bottom: 10px; 
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }
        .meta span { 
            display: flex;
            align-items: center;
            gap: 3px;
        }
        .status { 
            padding: 2px 10px; 
            border-radius: 10px; 
            font-size: 10px; 
            font-weight: bold;
            text-transform: capitalize;
        }
        .status-published { background: #d4edda; color: #155724; }
        .status-draft { background: #fff3cd; color: #856404; }
        .status-archived { background: #f8d7da; color: #721c24; }
        .content-body { 
            margin-top: 10px; 
            font-size: 12px;
            line-height: 1.6;
            color: #333;
        }
        .footer {
            text-align: center;
            font-size: 10px;
            color: #7f8c8d;
            margin-top: 20px;
            padding-top: 10px;
            border-top: 1px solid #eee;
        }
        @page {
            margin: 1cm;
            size: A4;
        }
        @page :first {
            margin-top: 2cm;
        }
    </style>
</head>
<body>
    <!-- Kop Surat -->
    <div style="width: 100%; margin-bottom: 30px; border-bottom: 3px solid #000; padding-bottom: 10px;">
        <table style="width: 100%; border-collapse: collapse;">
            <tr>
                <td style="width: 100px; vertical-align: top; padding-right: 15px;">
                    <?php if ($logoData): ?>
                        <img src="<?= $logoData ?>" alt="Logo Sentra Herbal" style="height: 80px; width: auto; max-width: 100px;">
                    <?php else: ?>
                        <div style="font-size: 12px; font-weight: bold; text-align: center;">Logo</div>
                    <?php endif; ?>
                </td>
                <td style="vertical-align: top;">
                    <div style="text-align: center;">
                        <h2 style="margin: 0; font-size: 18px; font-weight: bold;">SENTRA HERBAL</h2>
                        <p style="margin: 5px 0; font-size: 14px;">Jl. Contoh No. 123, Kota Bandung</p>
                        <p style="margin: 5px 0; font-size: 14px;">Telp: (022) 1234567 | Email: info@sentraherbal.com</p>
                    </div>
                </td>
            </tr>
        </table>
    </div>
    
    <?php if (count($posts) > 0): ?>
        <?php foreach ($posts as $post): ?>
        <div class="content-card">
            <h3><?= htmlspecialchars($post['title']) ?></h3>
            <div class="meta">
                <span><strong>Penulis:</strong> <?= htmlspecialchars($post['full_name']) ?></span>
                <span>•</span>
                <span><strong>Kategori:</strong> <?= $post['category_name'] ?: 'Tidak Berkategori' ?></span>
                <span>•</span>
                <span><strong>Dibuat:</strong> <?= date('d M Y H:i', strtotime($post['created_at'])) ?></span>
                <span>•</span>
                <span class="status status-<?= $post['status'] ?>">
                    <?= ucfirst($post['status']) ?>
                </span>
            </div>
            <div class="content-body">
                <?= nl2br(htmlspecialchars($post['content'])) ?>
            </div>
        </div>
        <?php endforeach; ?>
        
        <div class="footer">
            Laporan ini dibuat secara otomatis oleh sistem <?= APP_NAME ?>
        </div>
    <?php else: ?>
        <div style="text-align: center; padding: 40px 0; color: #7f8c8d;">
            <p style="font-size: 16px; margin-bottom: 10px;">Tidak ada konten yang ditemukan</p>
            <p>Belum ada data konten yang tersedia untuk dicetak.</p>
        </div>
    <?php endif; ?>
</body>
</html>
<?php
// Get the HTML and clean the output buffer
$html = ob_get_clean();

if (empty($html)) {
    throw new Exception('Gagal menghasilkan konten HTML');
}

    // Konfigurasi PDF
    $options = new Options();
    $options->set('isHtml5ParserEnabled', true);
    $options->set('isRemoteEnabled', true);
    $options->set('defaultFont', 'Arial');
    $options->set('isPhpEnabled', true);
    $options->set('isFontSubsettingEnabled', true);
    $options->set('isRemoteEnabled', true);
    $options->set('isHtml5ParserEnabled', true);

    $dompdf = new Dompdf($options);
    
    // Load HTML content
    $dompdf->loadHtml($html, 'UTF-8');
    
    // Set paper size and orientation
    $dompdf->setPaper('A4', 'portrait');
    
    // Render the HTML as PDF
    $dompdf->render();
    
    if ($dompdf->getCanvas() === null) {
        throw new Exception('Gagal merender PDF: Canvas tidak dibuat');
    }

    // Clear any previous output
    ob_clean();
    
    // Output PDF for preview in browser
    $dompdf->stream(
        'laporan_konten_' . date('Y-m-d') . '.pdf', 
        [
            'Attachment' => false,  // Open in browser
            'isRemoteEnabled' => true
        ]
    );
    
    // Exit to prevent any additional output
    exit();
} catch (\Exception $e) {
    // Log error
    error_log('PDF Generation Error: ' . $e->getMessage());
    
    // Tampilkan error di browser untuk debugging
    if (strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'text/html') !== false) {
        echo '<h2>Error saat membuat PDF</h2>';
        echo '<p>Pesan Error: ' . htmlspecialchars($e->getMessage()) . '</p>';
        echo '<p>File: ' . htmlspecialchars($e->getFile()) . ' on line ' . $e->getLine() . '</p>';
        echo '<pre>' . htmlspecialchars($e->getTraceAsString()) . '</pre>';
    } else {
        header('Content-Type: application/json');
        echo json_encode([
            'error' => true,
            'message' => 'Gagal membuat PDF',
            'detail' => $e->getMessage()
        ]);
    }
}
