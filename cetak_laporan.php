<?php
// Start session and check login
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Include database connection
require_once 'config/database.php';

// Create database connection
$database = new Database();
$db = $database->getConnection();

// Get all posts with user and category information
$query = "SELECT cp.*, u.full_name, cc.name as category_name 
          FROM content_posts cp 
          LEFT JOIN users u ON cp.user_id = u.id 
          LEFT JOIN content_categories cc ON cp.category_id = cc.id 
          ORDER BY cp.created_at DESC";
$stmt = $db->prepare($query);
$stmt->execute();
$posts = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Set header for download
header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Konten - <?php echo isset($site_name) ? $site_name : 'Sistem Manajemen Konten'; ?></title>
    <style>
        /* Base Styles */
        @import url('https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap');
        
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        
        body { 
            font-family: 'Roboto', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6; 
            color: #2d3748; 
            margin: 0; 
            padding: 0;
            font-size: 14px;
            background-color: #f8fafc;
        }
        
        /* Header */
        .header { 
            text-align: center; 
            margin: 0 auto 25px; 
            padding: 20px 0; 
            border-bottom: 2px solid #e2e8f0;
            max-width: 900px;
            position: relative;
        }
        .header h1 { 
            margin: 0 0 8px 0; 
            color: #1a365d; 
            font-size: 2em;
            font-weight: 600;
            letter-spacing: -0.5px;
        }
        .header p { 
            margin: 0; 
            color: #4a5568; 
            font-size: 1.1em;
            font-weight: 400;
        }
        
        /* Info Section */
        .info { 
            margin: 0 auto 25px; 
            padding: 15px 20px;
            background-color: #ffffff;
            border-radius: 8px;
            font-size: 0.9em;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
            border: 1px solid #e2e8f0;
            max-width: 900px;
        }
        
        .info .flex {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        /* Content Cards */
        .content-wrapper {
            max-width: 900px;
            margin: 0 auto 30px;
        }
        
        .content-card { 
            margin-bottom: 20px; 
            padding: 20px; 
            border: 1px solid #e2e8f0; 
            border-radius: 8px; 
            background-color: #ffffff;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
            page-break-inside: avoid;
        }
        
        .content-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        .content-title { 
            color: #2d3748; 
            margin: 0 0 12px 0;
            font-size: 1.4em;
            font-weight: 600;
            border-bottom: 1px solid #edf2f7;
            padding-bottom: 10px;
            line-height: 1.4;
        }
        
        /* Meta Information */
        .meta { 
            display: flex; 
            justify-content: space-between; 
            font-size: 0.9em; 
            color: #4a5568;
            margin-bottom: 15px;
            flex-wrap: wrap;
            border-bottom: 1px solid #edf2f7;
            padding-bottom: 12px;
        }
        .meta > div {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
        }
        .meta span { 
            display: inline-flex;
            align-items: center;
            margin-bottom: 5px;
            line-height: 1.5;
        }
        .meta strong {
            color: #4a5568;
            font-weight: 500;
            margin-right: 5px;
        }
        
        /* Content Body */
        .content-body { 
            margin-top: 15px; 
            color: #4a5568;
            line-height: 1.7;
            font-size: 1.05em;
        }
        
        .content-body p {
            margin-bottom: 1em;
        }
        
        .content-body p:last-child {
            margin-bottom: 0;
        }
        
        /* Status Badges */
        .status {
            display: inline-flex;
            align-items: center;
            padding: 4px 12px;
            border-radius: 9999px;
            font-size: 0.75em;
            font-weight: 600;
            text-transform: capitalize;
            letter-spacing: 0.3px;
            margin-left: 8px;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
        }
        .status-published { 
            background-color: #f0fdf4;
            color: #166534;
            border: 1px solid #bbf7d0;
        }
        .status-draft { 
            background-color: #fffbeb;
            color: #854d0e;
            border: 1px solid #fde68a;
        }
        .status-archived { 
            background-color: #fef2f2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }
        .status-pending_approval { 
            background-color: #eff6ff;
            color: #1e40af;
            border: 1px solid #bfdbfe;
        }
        
        /* Print Styles */
        @page {
            size: A4;
            margin: 2cm 1.5cm;
            
            @top-center {
                content: "Laporan Konten";
                font-size: 12px;
                color: #718096;
            }
            
            @bottom-right {
                content: "Halaman " counter(page) " dari " counter(pages);
                font-size: 11px;
                color: #a0aec0;
            }
        }
        
        @media print {
            body { 
                padding: 0; 
                font-size: 11pt;
                line-height: 1.5;
                color: #2d3748;
                background: none;
            }
            
            .no-print { 
                display: none !important; 
            }
            
            .content-wrapper {
                margin: 0;
                max-width: 100%;
            }
            
            .content-card { 
                border: 1px solid #e2e8f0;
                margin-bottom: 20px;
                page-break-inside: avoid;
                box-shadow: none;
            }
            
            .header {
                margin: 0 0 20px 0;
                padding: 0 0 15px 0;
                border-bottom: 1px solid #e2e8f0;
            }
            
            .header h1 {
                font-size: 18pt;
                color: #1a365d;
            }
            
            .header p {
                font-size: 11pt;
                color: #4a5568;
            }
            
            .info {
                margin: 0 0 20px 0;
                padding: 12px 15px;
                border: 1px solid #e2e8f0;
                background: #f8fafc;
                box-shadow: none;
            }
            
            .content-title {
                font-size: 13pt;
                border-bottom: 1px solid #e2e8f0;
            }
            
            .content-body {
                font-size: 11pt;
                line-height: 1.6;
            }
            
            .meta {
                font-size: 10pt;
                padding-bottom: 10px;
                border-bottom: 1px solid #e2e8f0;
            }
            
            .status {
                font-size: 9pt;
                padding: 2px 8px;
            }
        }
        
        /* Print Button */
        .print-button {
            position: fixed;
            top: 25px;
            right: 25px;
            background: #2563eb;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 500;
            z-index: 1000;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            transition: all 0.2s ease-in-out;
        }
        
        .print-button i {
            margin-right: 8px;
            font-size: 15px;
        }
        
        .print-button:hover {
            background: #1d4ed8;
            transform: translateY(-2px);
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
        }
        
        .print-button:active {
            transform: translateY(0);
            box-shadow: 0 2px 4px -1px rgba(0, 0, 0, 0.1);
        }
        
        /* Utility Classes */
        .flex {
            display: flex;
        }
        
        .justify-between {
            justify-content: space-between;
        }
        
        .items-center {
            align-items: center;
        }
    </style>
</head>
<body>
    <button onclick="window.print()" class="print-button no-print">
        <i class="fas fa-print"></i> Cetak Laporan
    </button>

    <div class="header">
        <h1>Laporan Seluruh Konten</h1>
        <p>Dibuat pada: <span class="text-blue-600"><?php echo date('d F Y, H:i:s'); ?></span></p>
    </div>

    <div class="info">
        <div class="flex justify-between">
            <div class="flex items-center">
                <div class="mr-4">
                    <strong>Total Konten:</strong> 
                    <span class="font-semibold text-blue-700"><?php echo count($posts); ?> Konten</span>
                </div>
                <?php if (isset($posts[0]['status'])): ?>
                <div class="flex items-center">
                    <span class="status status-<?php echo $posts[0]['status']; ?>">
                        <?php 
                        $statusText = [
                            'published' => 'Diterbitkan',
                            'draft' => 'Draf',
                            'archived' => 'Diarsipkan',
                            'pending_approval' => 'Menunggu Persetujuan'
                        ];
                        echo $statusText[$posts[0]['status']] ?? ucfirst($posts[0]['status']);
                        ?>
                    </span>
                </div>
                <?php endif; ?>
            </div>
            <div class="text-sm text-gray-600">
                <strong>Dicetak:</strong> <?php echo date('d M Y, H:i'); ?>
            </div>
        </div>
    </div>

    <?php if (count($posts) > 0): ?>
        <div class="content-wrapper">
        <?php foreach ($posts as $post): ?>
            <div class="content-card">
                <h2 class="content-title"><?php echo htmlspecialchars($post['title']); ?></h2>
                
                <div class="meta">
                    <div>
                        <span><strong>👤 Penulis:</strong> <?php echo htmlspecialchars($post['full_name']); ?></span>
                        <span><strong>🏷️ Kategori:</strong> <?php echo $post['category_name'] ? htmlspecialchars($post['category_name']) : 'Tidak Berkategori'; ?></span>
                        <span><strong>📅 Dibuat:</strong> <?php echo date('d M Y H:i', strtotime($post['created_at'])); ?></span>
                        <?php if ($post['updated_at'] && $post['updated_at'] !== $post['created_at']): ?>
                            <span><strong>🔄 Diperbarui:</strong> <?php echo date('d M Y H:i', strtotime($post['updated_at'])); ?></span>
                        <?php endif; ?>
                    </div>
                    <span class="status status-<?php echo $post['status']; ?>">
                        <?php 
                        $statusText = [
                            'published' => 'Diterbitkan',
                            'draft' => 'Draf',
                            'archived' => 'Diarsipkan'
                        ];
                        echo $statusText[$post['status']] ?? ucfirst($post['status']);
                        ?>
                    </span>
                </div>

                <div class="content-body">
                    <?php 
                    // Convert newlines to <br> and preserve other HTML
                    $content = nl2br(htmlspecialchars($post['content']));
                    // Make URLs clickable
                    $content = preg_replace('!(((f|ht)tp(s)?://)[-a-zA-Zа-яА-Я()0-9@:%_\+.,~#?&;//=]+)!i', '<a href="$1" target="_blank">$1</a>', $content);
                    echo $content;
                    ?>
                </div>

                <?php if (!empty($post['image_url'])): ?>
                    <div class="mt-3">
                        <img src="<?php echo htmlspecialchars($post['image_url']); ?>" alt="Gambar Konten" style="max-width: 100%; height: auto;">
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="text-center py-10">
            <div class="text-gray-400 mb-4">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-16 w-16 mx-auto" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <h3 class="text-lg font-medium text-gray-700">Tidak ada konten yang ditemukan</h3>
            <p class="text-gray-500 mt-1">Tidak ada data konten yang tersedia untuk ditampilkan.</p>
        </div>
    <?php endif; ?>

    <script>
        // Auto-print when page loads (optional)
        document.addEventListener('DOMContentLoaded', function() {
            // You can uncomment the line below to auto-print when the page loads
            // window.print();
        });
    </script>
</body>
</html>
