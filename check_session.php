<?php
session_start();

echo "<h2>Session Information</h2>";

if (isset($_SESSION['user_id'])) {
    echo "<p>User ID: <strong>" . $_SESSION['user_id'] . "</strong></p>";
    echo "<p>Username: <strong>" . ($_SESSION['user']['username'] ?? 'N/A') . "</strong></p>";
    echo "<p>Full Name: <strong>" . ($_SESSION['user']['full_name'] ?? 'N/A') . "</strong></p>";
    echo "<p>Role: <strong>" . ($_SESSION['user']['role'] ?? 'N/A') . "</strong></p>";
} else {
    echo "<p>Tidak ada session aktif. Silakan login terlebih dahulu.</p>";
}

echo "<hr>";
echo "<pre>";
print_r($_SESSION);
echo "</pre>";
?>
