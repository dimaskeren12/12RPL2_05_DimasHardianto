<?php
require_once 'config/config.php';
require_once 'config/database.php';
require_once 'includes/functions.php';

// Routing sederhana
$page = $_GET['page'] ?? 'dashboard';

// Cek apakah user sudah login
if (!is_logged_in() && !in_array($page, ['login', 'register'])) {
    redirect('login.php');
}

// Define allowed pages
$allowed_pages = ['schedule', 'categories', 'platforms', 'analytics', 'profile', 'edit_post'];
$admin_pages = ['users', 'admin_dashboard', 'all_posts', 'global_calendar', 'settings', 'notifications', 'audit_log', 'dashboard', 'posts'];
$user_pages = ['user_dashboard', 'create_content', 'calendar', 'templates', 'my_posts'];

// Determine which page to load
$page_to_load = null;

if (in_array($page, $allowed_pages)) {
    $page_to_load = "pages/{$page}.php";
} elseif (in_array($page, $admin_pages)) {
    // Cek apakah user adalah admin
    if (is_logged_in() && $_SESSION['user']['role'] === 'admin') {
        $page_to_load = "pages/{$page}.php";
    } else {
        redirect('index.php?page=user_dashboard');
    }
} elseif (in_array($page, $user_pages)) {
    // Halaman khusus untuk user biasa
    if (is_logged_in()) {
        $page_to_load = "pages/{$page}.php";
    } else {
        redirect('login.php');
    }
} elseif ($page === 'login') {
    $page_to_load = "pages/login.php";
} elseif ($page === 'register') {
    $page_to_load = "pages/register.php";
} else {
    // Default redirect berdasarkan role
    if (is_logged_in()) {
        if ($_SESSION['user']['role'] === 'admin') {
            $page_to_load = "pages/admin_dashboard.php";
        } else {
            $page_to_load = "pages/user_dashboard.php";
        }
    } else {
        $page_to_load = "pages/login.php";
    }
}

// Load the page with proper HTML structure
if ($page_to_load) {
    include $page_to_load;
}
?>