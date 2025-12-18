<?php
// Konfigurasi aplikasi
define('APP_NAME', 'Content Planner & Scheduler');
define('APP_URL', 'http://localhost/Pkl');
define('APP_VERSION', '1.0.0');

// Konfigurasi database
define('DB_HOST', 'localhost');
define('DB_NAME', 'content_planner');
define('DB_USER', 'root');
define('DB_PASS', '');

// Konfigurasi session
session_start();

// Timezone
date_default_timezone_set('Asia/Jakarta');

// Error reporting (disable di production)
error_reporting(E_ALL);
ini_set('display_errors', 1);
?>
