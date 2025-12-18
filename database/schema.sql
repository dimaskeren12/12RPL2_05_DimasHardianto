-- Database untuk Content Planner & Scheduler
CREATE DATABASE IF NOT EXISTS content_planner;
USE content_planner;

-- Tabel Users
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    avatar VARCHAR(255) DEFAULT NULL,
    role ENUM('admin', 'user') DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Tabel Content Categories
CREATE TABLE content_categories (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    color VARCHAR(7) DEFAULT '#3B82F6', -- hex color
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Tabel Content Platforms
CREATE TABLE content_platforms (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(50) NOT NULL,
    icon VARCHAR(100), -- nama file icon
    base_url VARCHAR(255),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Tabel Content Tags
CREATE TABLE content_tags (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(50) UNIQUE NOT NULL,
    color VARCHAR(7) DEFAULT '#6B7280', -- hex color
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabel Content Posts
CREATE TABLE content_posts (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    category_id INT,
    title VARCHAR(255) NOT NULL,
    content TEXT NOT NULL,
    image_url VARCHAR(500),
    status ENUM('draft', 'scheduled', 'published', 'failed') DEFAULT 'draft',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES content_categories(id) ON DELETE SET NULL
);

-- Tabel Post Tags (Many-to-Many relationship)
CREATE TABLE post_tags (
    post_id INT NOT NULL,
    tag_id INT NOT NULL,
    PRIMARY KEY (post_id, tag_id),
    FOREIGN KEY (post_id) REFERENCES content_posts(id) ON DELETE CASCADE,
    FOREIGN KEY (tag_id) REFERENCES content_tags(id) ON DELETE CASCADE
);

-- Tabel Scheduled Posts
CREATE TABLE scheduled_posts (
    id INT PRIMARY KEY AUTO_INCREMENT,
    post_id INT NOT NULL,
    platform_id INT NOT NULL,
    scheduled_at DATETIME NOT NULL,
    status ENUM('pending', 'published', 'failed') DEFAULT 'pending',
    published_at DATETIME NULL,
    error_message TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (post_id) REFERENCES content_posts(id) ON DELETE CASCADE,
    FOREIGN KEY (platform_id) REFERENCES content_platforms(id) ON DELETE CASCADE
);

-- Insert default data
-- Default categories
INSERT INTO content_categories (name, description, color) VALUES
('Pendidikan', 'Konten edukatif dan informatif', '#3B82F6'),
('Hiburan', 'Konten untuk hiburan dan entertainment', '#EF4444'),
('Bisnis', 'Konten terkait bisnis dan entrepreneurship', '#10B981'),
('Teknologi', 'Konten teknologi dan inovasi', '#8B5CF6'),
('Lifestyle', 'Konten gaya hidup dan tips', '#F59E0B');

-- Default platforms
INSERT INTO content_platforms (name, icon, base_url, is_active) VALUES
('Instagram', 'instagram.svg', 'https://instagram.com', TRUE),
('Facebook', 'facebook.svg', 'https://facebook.com', TRUE),
('Twitter', 'twitter.svg', 'https://twitter.com', TRUE),
('LinkedIn', 'linkedin.svg', 'https://linkedin.com', TRUE),
('TikTok', 'tiktok.svg', 'https://tiktok.com', TRUE),
('YouTube', 'youtube.svg', 'https://youtube.com', TRUE);

-- Default tags
INSERT INTO content_tags (name, color) VALUES
('Trending', '#EF4444'),
('Viral', '#F59E0B'),
('Tips', '#10B981'),
('Review', '#3B82F6'),
('Tutorial', '#8B5CF6'),
('News', '#6B7280'),
('Inspirasi', '#EC4899'),
('Motivasi', '#F97316');

-- Default admin user (password: admin123)
INSERT INTO users (username, email, password, full_name, role) VALUES
('admin', 'admin@contentplanner.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrator', 'admin');
