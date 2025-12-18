<?php
// Aktifkan error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/php_error.log');

// Cek login
session_start();
if (!isset($_SESSION['user_id'])) {
    die('Anda harus login terlebih dahulu');
}

// Include konfigurasi database
require_once __DIR__ . '/config/database.php';

// Buat koneksi database
$database = new Database();
$db = $database->getConnection();

if (!$db) {
    die('Gagal terhubung ke database');
}

// Ambil data konten
try {
    $query = "SELECT cp.*, u.full_name, cc.name as category_name 
              FROM content_posts cp 
              LEFT JOIN users u ON cp.user_id = u.id 
              LEFT JOIN content_categories cc ON cp.category_id = cc.id 
              ORDER BY cp.created_at DESC";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $posts = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die('Error mengambil data: ' . $e->getMessage());
}

// Buat HTML sederhana terlebih dahulu untuk testing
$html = '<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Laporan Konten</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; }
        .content { border: 1px solid #ddd; margin: 10px 0; padding: 10px; }
        .meta { color: #666; font-size: 11px; margin-bottom: 5px; }
    </style>
</head>
<body>';

if (count($posts) > 0) {
    foreach ($posts as $post) {
        $html .= '
        <div class="content">
            <h3>' . htmlspecialchars($post['title']) . '</h3>
            <div class="meta">
                Penulis: ' . htmlspecialchars($post['full_name']) . ' | 
                Kategori: ' . ($post['category_name'] ?: 'Tidak Berkategori') . ' | 
                Dibuat: ' . date('d M Y H:i', strtotime($post['created_at'])) . ' | 
                Status: ' . ucfirst($post['status']) . '
            </div>
            <div class="body">' . nl2br(htmlspecialchars($post['content'])) . '</div>
        </div>';
    }
} else {
    $html .= '<p>Tidak ada konten yang tersedia untuk dicetak.</p>';
}

$html .= '
</body>
</html>';

// Coba gunakan DomPDF jika tersedia
try {
    if (file_exists(__DIR__ . '/vendor/autoload.php')) {
        require __DIR__ . '/vendor/autoload.php';
        
        $options = new \Dompdf\Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isPhpEnabled', true);
        
        $dompdf = new \Dompdf\Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();
        
        $dompdf->stream('laporan_konten_' . date('Y-m-d') . '.pdf', [
            'Attachment' => true
        ]);
        exit;
    } else {
        // Jika DomPDF tidak tersedia, tampilkan HTML biasa
        header('Content-Type: text/html; charset=utf-8');
        echo $html;
    }
} catch (Exception $e) {
    // Jika terjadi error saat membuat PDF, tampilkan HTML biasa
    header('Content-Type: text/html; charset=utf-8');
    echo '<h2>Gagal membuat PDF</h2>';
    echo '<p>Error: ' . htmlspecialchars($e->getMessage()) . '</p>';
    echo '<hr>';
    echo $html;
}
