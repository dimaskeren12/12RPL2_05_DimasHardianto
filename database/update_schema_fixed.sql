-- Update schema untuk fitur user lengkap

-- Tabel untuk assignment dan collaboration
CREATE TABLE IF NOT EXISTS content_assignments (
    id INT PRIMARY KEY AUTO_INCREMENT,
    post_id INT NOT NULL,
    assigned_to INT NOT NULL,
    assigned_by INT NOT NULL,
    role VARCHAR(50) DEFAULT 'reviewer', -- designer, copywriter, reviewer, etc
    status ENUM('pending', 'in_progress', 'completed', 'rejected') DEFAULT 'pending',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (post_id) REFERENCES content_posts(id) ON DELETE CASCADE,
    FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (assigned_by) REFERENCES users(id) ON DELETE CASCADE
);

-- Tabel untuk komentar dan feedback
CREATE TABLE IF NOT EXISTS content_comments (
    id INT PRIMARY KEY AUTO_INCREMENT,
    post_id INT NOT NULL,
    user_id INT NOT NULL,
    comment TEXT NOT NULL,
    parent_id INT NULL, -- untuk reply
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (post_id) REFERENCES content_posts(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (parent_id) REFERENCES content_comments(id) ON DELETE CASCADE
);

-- Tabel untuk mentions
CREATE TABLE IF NOT EXISTS content_mentions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    post_id INT NOT NULL,
    mentioned_user_id INT NOT NULL,
    mentioned_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (post_id) REFERENCES content_posts(id) ON DELETE CASCADE,
    FOREIGN KEY (mentioned_user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (mentioned_by) REFERENCES users(id) ON DELETE CASCADE
);

-- Tabel untuk notifications
CREATE TABLE IF NOT EXISTS notifications (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    type ENUM('info', 'warning', 'success', 'error') DEFAULT 'info',
    is_read BOOLEAN DEFAULT FALSE,
    related_type VARCHAR(50), -- post, comment, assignment, etc
    related_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Tabel untuk templates
CREATE TABLE IF NOT EXISTS content_templates (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    name VARCHAR(255) NOT NULL,
    title VARCHAR(255),
    content TEXT,
    hashtags TEXT,
    category_id INT,
    image_url VARCHAR(500),
    is_public BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES content_categories(id) ON DELETE SET NULL
);

-- Update tabel content_posts untuk fitur baru (dengan pengecekan manual)
-- Cek apakah kolom sudah ada sebelum menambahkannya

-- Tambah kolom hashtags jika belum ada
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE TABLE_NAME = 'content_posts' 
     AND COLUMN_NAME = 'hashtags' 
     AND TABLE_SCHEMA = DATABASE()) = 0,
    'ALTER TABLE content_posts ADD COLUMN hashtags TEXT',
    'SELECT "Column hashtags already exists" as message'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Tambah kolom external_link jika belum ada
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE TABLE_NAME = 'content_posts' 
     AND COLUMN_NAME = 'external_link' 
     AND TABLE_SCHEMA = DATABASE()) = 0,
    'ALTER TABLE content_posts ADD COLUMN external_link VARCHAR(500)',
    'SELECT "Column external_link already exists" as message'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Tambah kolom approval_status jika belum ada
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE TABLE_NAME = 'content_posts' 
     AND COLUMN_NAME = 'approval_status' 
     AND TABLE_SCHEMA = DATABASE()) = 0,
    'ALTER TABLE content_posts ADD COLUMN approval_status ENUM(\'pending\', \'approved\', \'rejected\') DEFAULT \'approved\'',
    'SELECT "Column approval_status already exists" as message'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Tambah kolom approved_by jika belum ada
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE TABLE_NAME = 'content_posts' 
     AND COLUMN_NAME = 'approved_by' 
     AND TABLE_SCHEMA = DATABASE()) = 0,
    'ALTER TABLE content_posts ADD COLUMN approved_by INT NULL',
    'SELECT "Column approved_by already exists" as message'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Tambah kolom approved_at jika belum ada
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE TABLE_NAME = 'content_posts' 
     AND COLUMN_NAME = 'approved_at' 
     AND TABLE_SCHEMA = DATABASE()) = 0,
    'ALTER TABLE content_posts ADD COLUMN approved_at TIMESTAMP NULL',
    'SELECT "Column approved_at already exists" as message'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Tambah kolom template_id jika belum ada
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE TABLE_NAME = 'content_posts' 
     AND COLUMN_NAME = 'template_id' 
     AND TABLE_SCHEMA = DATABASE()) = 0,
    'ALTER TABLE content_posts ADD COLUMN template_id INT NULL',
    'SELECT "Column template_id already exists" as message'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Update tabel users untuk fitur profil
-- Tambah kolom bio jika belum ada
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE TABLE_NAME = 'users' 
     AND COLUMN_NAME = 'bio' 
     AND TABLE_SCHEMA = DATABASE()) = 0,
    'ALTER TABLE users ADD COLUMN bio TEXT',
    'SELECT "Column bio already exists" as message'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Tambah kolom avatar jika belum ada
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE TABLE_NAME = 'users' 
     AND COLUMN_NAME = 'avatar' 
     AND TABLE_SCHEMA = DATABASE()) = 0,
    'ALTER TABLE users ADD COLUMN avatar VARCHAR(500)',
    'SELECT "Column avatar already exists" as message'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Tambah kolom phone jika belum ada
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE TABLE_NAME = 'users' 
     AND COLUMN_NAME = 'phone' 
     AND TABLE_SCHEMA = DATABASE()) = 0,
    'ALTER TABLE users ADD COLUMN phone VARCHAR(20)',
    'SELECT "Column phone already exists" as message'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Tambah kolom department jika belum ada
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE TABLE_NAME = 'users' 
     AND COLUMN_NAME = 'department' 
     AND TABLE_SCHEMA = DATABASE()) = 0,
    'ALTER TABLE users ADD COLUMN department VARCHAR(100)',
    'SELECT "Column department already exists" as message'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Tambah kolom notification_settings jika belum ada
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE TABLE_NAME = 'users' 
     AND COLUMN_NAME = 'notification_settings' 
     AND TABLE_SCHEMA = DATABASE()) = 0,
    'ALTER TABLE users ADD COLUMN notification_settings JSON',
    'SELECT "Column notification_settings already exists" as message'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Tambah kolom status jika belum ada
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE TABLE_NAME = 'users' 
     AND COLUMN_NAME = 'status' 
     AND TABLE_SCHEMA = DATABASE()) = 0,
    'ALTER TABLE users ADD COLUMN status ENUM(\'active\', \'inactive\') DEFAULT \'active\'',
    'SELECT "Column status already exists" as message'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Tambah kolom last_login jika belum ada
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE TABLE_NAME = 'users' 
     AND COLUMN_NAME = 'last_login' 
     AND TABLE_SCHEMA = DATABASE()) = 0,
    'ALTER TABLE users ADD COLUMN last_login TIMESTAMP NULL',
    'SELECT "Column last_login already exists" as message'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Tambah kolom login_attempts jika belum ada
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE TABLE_NAME = 'users' 
     AND COLUMN_NAME = 'login_attempts' 
     AND TABLE_SCHEMA = DATABASE()) = 0,
    'ALTER TABLE users ADD COLUMN login_attempts INT DEFAULT 0',
    'SELECT "Column login_attempts already exists" as message'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Tambah kolom locked_until jika belum ada
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE TABLE_NAME = 'users' 
     AND COLUMN_NAME = 'locked_until' 
     AND TABLE_SCHEMA = DATABASE()) = 0,
    'ALTER TABLE users ADD COLUMN locked_until TIMESTAMP NULL',
    'SELECT "Column locked_until already exists" as message'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
