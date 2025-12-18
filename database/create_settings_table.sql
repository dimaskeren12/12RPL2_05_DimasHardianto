-- Create settings table
CREATE TABLE IF NOT EXISTS app_settings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Insert default settings
INSERT INTO app_settings (setting_key, setting_value) VALUES
('app_name', 'Content Planner & Scheduler'),
('app_description', 'Aplikasi untuk mengelola konten dan jadwal posting media sosial'),
('app_email', 'admin@contentplanner.com'),
('max_file_size', '10'),
('require_approval', '1'),
('password_min_length', '8'),
('session_timeout', '60'),
('max_login_attempts', '5')
ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value);
