-- Hospital Nurse Scheduling System - Database Schema
-- MySQL/MariaDB Database Schema

-- Create database (uncomment if needed)
-- CREATE DATABASE IF NOT EXISTS hospital_scheduling;
-- USE hospital_scheduling;

-- Enable foreign keys (MySQL/MariaDB enables them by default, but we'll set it explicitly)
SET FOREIGN_KEY_CHECKS = 1;

-- ============================================
-- 1. USERS TABLE - Authentication
-- ============================================
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'nurse') NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 2. NURSES TABLE - Nurse Information
-- ============================================
CREATE TABLE IF NOT EXISTS nurses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNIQUE NOT NULL,
    employee_number VARCHAR(50) UNIQUE,
    phone VARCHAR(20),
    hire_date DATE,
    status ENUM('active', 'inactive', 'on_leave') DEFAULT 'active',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 3. WARDS TABLE - Hospital Wards
-- ============================================
CREATE TABLE IF NOT EXISTS wards (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) UNIQUE NOT NULL,
    capacity INT NOT NULL,
    location VARCHAR(255),
    description TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 4. PATIENTS TABLE - Patient Records
-- ============================================
CREATE TABLE IF NOT EXISTS patients (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    ward_id INT NOT NULL,
    priority INT NOT NULL,
    `condition` TEXT,
    admission_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    discharge_date DATETIME NULL,
    FOREIGN KEY (ward_id) REFERENCES wards(id) ON DELETE CASCADE,
    CONSTRAINT chk_priority CHECK (priority BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 5. SHIFTS TABLE - Shift Definitions
-- ============================================
CREATE TABLE IF NOT EXISTS shifts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) UNIQUE NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    description TEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 6. AVAILABILITY TABLE - Nurse Availability
-- ============================================
CREATE TABLE IF NOT EXISTS availability (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nurse_id INT NOT NULL,
    date DATE NOT NULL,
    shift_id INT NULL,
    available TINYINT(1) DEFAULT 1,
    reason TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (nurse_id) REFERENCES nurses(id) ON DELETE CASCADE,
    FOREIGN KEY (shift_id) REFERENCES shifts(id) ON DELETE SET NULL,
    UNIQUE KEY unique_nurse_date_shift (nurse_id, date, shift_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 7. SCHEDULES TABLE - Generated Schedules
-- ============================================
CREATE TABLE IF NOT EXISTS schedules (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nurse_id INT NOT NULL,
    ward_id INT NOT NULL,
    shift_id INT NOT NULL,
    date DATE NOT NULL,
    status ENUM('assigned', 'confirmed', 'cancelled') DEFAULT 'assigned',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (nurse_id) REFERENCES nurses(id) ON DELETE CASCADE,
    FOREIGN KEY (ward_id) REFERENCES wards(id) ON DELETE CASCADE,
    FOREIGN KEY (shift_id) REFERENCES shifts(id) ON DELETE RESTRICT,
    UNIQUE KEY unique_nurse_date_shift (nurse_id, date, shift_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- INDEXES - Performance Optimization
-- ============================================
CREATE INDEX idx_schedules_date ON schedules(date);
CREATE INDEX idx_schedules_nurse_date ON schedules(nurse_id, date);
CREATE INDEX idx_availability_nurse_date ON availability(nurse_id, date);
CREATE INDEX idx_patients_ward ON patients(ward_id);
CREATE INDEX idx_patients_discharge ON patients(discharge_date);
CREATE INDEX idx_patients_priority ON patients(priority);

-- ============================================
-- SAMPLE DATA
-- ============================================

-- Default Admin User (password: admin123)
-- Note: Password should be hashed with bcrypt in application code
-- The password hash below is a placeholder - use actual bcrypt hash from application
INSERT IGNORE INTO users (username, email, password, role, full_name) 
VALUES ('admin', 'admin@hospital.com', '$2a$10$hashed_password_here', 'admin', 'System Administrator');

-- Standard Shifts
INSERT IGNORE INTO shifts (name, start_time, end_time, description) VALUES 
    ('Morning', '06:00:00', '14:00:00', 'Morning shift: 6 AM to 2 PM'),
    ('Afternoon', '14:00:00', '22:00:00', 'Afternoon shift: 2 PM to 10 PM'),
    ('Night', '22:00:00', '06:00:00', 'Night shift: 10 PM to 6 AM');

-- Sample Wards
INSERT IGNORE INTO wards (name, capacity, location, description) VALUES 
    ('Emergency', 20, 'Building A, Floor 1', 'Emergency ward for critical patients'),
    ('ICU', 10, 'Building A, Floor 2', 'Intensive Care Unit'),
    ('General Ward A', 30, 'Building B, Floor 1', 'General medical ward'),
    ('General Ward B', 30, 'Building B, Floor 2', 'General medical ward'),
    ('Pediatrics', 25, 'Building C, Floor 1', 'Children ward');

-- ============================================
-- USEFUL QUERIES
-- ============================================

-- Get Patient Count per Ward
-- SELECT 
--     w.id,
--     w.name,
--     w.capacity,
--     COUNT(p.id) as current_patients,
--     (w.capacity - COUNT(p.id)) as available_beds
-- FROM wards w
-- LEFT JOIN patients p ON w.id = p.ward_id AND p.discharge_date IS NULL
-- GROUP BY w.id, w.name, w.capacity;

-- Get Nurse Schedule with Details
-- SELECT 
--     s.id,
--     s.date,
--     u.full_name as nurse_name,
--     w.name as ward_name,
--     sh.name as shift_name,
--     sh.start_time,
--     sh.end_time,
--     s.status
-- FROM schedules s
-- JOIN nurses n ON s.nurse_id = n.id
-- JOIN users u ON n.user_id = u.id
-- JOIN wards w ON s.ward_id = w.id
-- JOIN shifts sh ON s.shift_id = sh.id
-- WHERE s.date BETWEEN ? AND ?
-- ORDER BY s.date, sh.start_time;

-- Check Nurse Availability
-- SELECT 
--     a.date,
--     a.available,
--     a.reason,
--     sh.name as shift_name
-- FROM availability a
-- LEFT JOIN shifts sh ON a.shift_id = sh.id
-- WHERE a.nurse_id = ? 
--     AND a.date BETWEEN ? AND ?
--     AND a.available = 1
-- ORDER BY a.date;

