<header class="bg-white shadow-sm border-b">
    <div class="container mx-auto px-4">
        <div class="flex justify-between items-center py-4">
            <!-- Logo -->
            <div class="flex items-center">
                <a href="index.php?page=<?php echo $_SESSION['user']['role'] === 'admin' ? 'admin_dashboard' : 'user_dashboard'; ?>" class="flex items-center">
                    <img src="assets/Logo Sentra Herbal.png" alt="Sentra Herbal" class="h-10">
                    <div class="ml-3 border-l-2 border-gray-300 pl-3">
                        <div class="font-bold text-lg">Content Planner</div>
                        <div class="text-sm text-gray-500">& Reschedule</div>
                    </div>
                </a>
            </div>
            
            <!-- Navigation -->
            <nav class="hidden md:flex space-x-8">
                <?php if (is_logged_in()): ?>
                    <?php if ($_SESSION['user']['role'] === 'admin'): ?>
                        <!-- Admin Navigation -->
                        <a href="index.php?page=admin_dashboard" class="text-gray-600 hover:text-gray-900 <?php echo ($page === 'admin_dashboard') ? 'text-blue-600 font-medium' : ''; ?>">
                            <i class="fas fa-home mr-1"></i> Dashboard
                        </a>
                        <a href="index.php?page=all_posts" class="text-gray-600 hover:text-gray-900 <?php echo ($page === 'all_posts') ? 'text-blue-600 font-medium' : ''; ?>">
                            <i class="fas fa-file-alt mr-1"></i> Semua Konten
                        </a>
                        <a href="index.php?page=schedule" class="text-gray-600 hover:text-gray-900 <?php echo ($page === 'schedule') ? 'text-blue-600 font-medium' : ''; ?>">
                            <i class="fas fa-clock mr-1"></i> Jadwal
                        </a>
                        <a href="index.php?page=categories" class="text-gray-600 hover:text-gray-900 <?php echo ($page === 'categories') ? 'text-blue-600 font-medium' : ''; ?>">
                            <i class="fas fa-tags mr-1"></i> Kategori
                        </a>
                        <a href="index.php?page=platforms" class="text-gray-600 hover:text-gray-900 <?php echo ($page === 'platforms') ? 'text-blue-600 font-medium' : ''; ?>">
                            <i class="fas fa-share-alt mr-1"></i> Platform
                        </a>
                        <a href="index.php?page=users" class="text-gray-600 hover:text-gray-900 <?php echo ($page === 'users') ? 'text-blue-600 font-medium' : ''; ?>">
                            <i class="fas fa-users mr-1"></i> Users
                        </a>
                    <?php else: ?>
                        <!-- User Navigation -->
                        <a href="index.php?page=user_dashboard" class="text-gray-600 hover:text-gray-900 <?php echo ($page === 'user_dashboard') ? 'text-blue-600 font-medium' : ''; ?>">
                            <i class="fas fa-home mr-1"></i> Dashboard
                        </a>
                        <a href="index.php?page=create_content" class="text-gray-600 hover:text-gray-900 <?php echo ($page === 'create_content') ? 'text-blue-600 font-medium' : ''; ?>">
                            <i class="fas fa-plus mr-1"></i> Buat Konten
                        </a>
                        <a href="index.php?page=calendar" class="text-gray-600 hover:text-gray-900 <?php echo ($page === 'calendar') ? 'text-blue-600 font-medium' : ''; ?>">
                            <i class="fas fa-calendar mr-1"></i> Kalender
                        </a>
                        <a href="index.php?page=my_posts" class="text-gray-600 hover:text-gray-900 <?php echo ($page === 'my_posts') ? 'text-blue-600 font-medium' : ''; ?>">
                            <i class="fas fa-file-alt mr-1"></i> Semua Konten
                        </a>
                        <a href="index.php?page=templates" class="text-gray-600 hover:text-gray-900 <?php echo ($page === 'templates') ? 'text-blue-600 font-medium' : ''; ?>">
                            <i class="fas fa-file-code mr-1"></i> Template
                        </a>
                    <?php endif; ?>
                <?php endif; ?>
            </nav>
            
            <!-- User Menu -->
            <div class="flex items-center space-x-4">
                <?php if (is_logged_in()): ?>
                <div class="relative">
                    <button class="flex items-center space-x-2 text-gray-600 hover:text-gray-900" onclick="toggleDropdown()">
                        <div class="w-8 h-8 bg-blue-500 rounded-full flex items-center justify-center">
                            <span class="text-white text-sm font-medium">
                                <?php echo strtoupper(substr($_SESSION['user']['full_name'], 0, 1)); ?>
                            </span>
                        </div>
                        <span class="hidden md:block"><?php echo htmlspecialchars($_SESSION['user']['full_name']); ?></span>
                        <span class="hidden md:block text-xs bg-blue-100 text-blue-800 px-2 py-1 rounded-full"><?php echo ucfirst($_SESSION['user']['role']); ?></span>
                        <i class="fas fa-chevron-down text-xs"></i>
                    </button>
                    
                    <!-- Dropdown Menu -->
                    <div id="userDropdown" class="absolute right-0 mt-2 w-48 bg-white rounded-md shadow-lg py-1 z-50 hidden">
                        <a href="index.php?page=profile" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                            <i class="fas fa-user mr-2"></i> Profil
                        </a>
                        <a href="logout.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                            <i class="fas fa-sign-out-alt mr-2"></i> Logout
                        </a>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</header>

<script>
function toggleDropdown() {
    const dropdown = document.getElementById('userDropdown');
    dropdown.classList.toggle('hidden');
}

// Close dropdown when clicking outside
document.addEventListener('click', function(event) {
    const dropdown = document.getElementById('userDropdown');
    const button = event.target.closest('button');
    
    if (!button || !button.onclick) {
        dropdown.classList.add('hidden');
    }
});
</script>
