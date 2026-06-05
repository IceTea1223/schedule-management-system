-- Create Database
CREATE DATABASE IF NOT EXISTS schedule_management;
USE schedule_management;

-- Create schedules table
CREATE TABLE IF NOT EXISTS schedules (
    id INT AUTO_INCREMENT PRIMARY KEY,
    phase_title VARCHAR(100) NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Create schedule_items table
CREATE TABLE IF NOT EXISTS schedule_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    schedule_id INT NOT NULL,
    item_order INT NOT NULL,
    title VARCHAR(100) NOT NULL,
    technology VARCHAR(50) NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    FOREIGN KEY (schedule_id) REFERENCES schedules(id) ON DELETE CASCADE
);

-- Create users table
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'user') DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_login TIMESTAMP NULL,
    is_active BOOLEAN DEFAULT TRUE
);

-- Insert default admin user (password: admin123)
INSERT INTO users (username, email, password, role) VALUES 
('admin', 'admin@schedule.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');

-- Insert a regular user (password: user123)
INSERT INTO users (username, email, password, role) VALUES 
('user', 'user@schedule.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user');

-- Add created_by column to schedules table
ALTER TABLE schedules ADD COLUMN created_by INT DEFAULT 1;
ALTER TABLE schedules ADD FOREIGN KEY (created_by) REFERENCES users(id);

-- Insert sample data
INSERT INTO schedules (phase_title, start_date, end_date) VALUES
('Phase 1: Vue + Laravel Training', '2026-06-20', '2026-06-20'),
('Phase 2: Spring Boot Intensive', '2026-06-22', '2026-07-11');

INSERT INTO schedule_items (schedule_id, item_order, title, technology, start_time, end_time) VALUES
(1, 1, 'Frontend Development', 'Vue', '08:00:00', '10:00:00'),
(1, 2, 'Backend Development', 'Laravel', '22:00:00', '00:00:00'),
(2, 1, 'Frontend Development', 'Spring Boot', '08:00:00', '10:00:00'),
(2, 2, 'Backend Development', 'Spring Boot', '22:00:00', '00:00:00');