-- Hospital Nurse Scheduling System - Database Schema
-- SQLite Database Schema
-- 
-- NOTE: For MySQL/MariaDB, use DATABASE_SCHEMA_MYSQL.sql instead
--
-- Enable foreign keys
PRAGMA foreign_keys = ON;

-- ============================================
-- 1. USERS TABLE - Authentication
-- ============================================
CREATE TABLE IF NOT EXISTS users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    username TEXT UNIQUE NOT NULL,
    email TEXT UNIQUE NOT NULL,
    password TEXT NOT NULL,
    role TEXT NOT NULL CHECK(role IN ('admin', 'nurse')),
    full_name TEXT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- ============================================
-- 2. NURSES TABLE - Nurse Information
-- ============================================
CREATE TABLE IF NOT EXISTS nurses (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER UNIQUE NOT NULL,
    employee_number TEXT UNIQUE,
    phone TEXT,
    hire_date DATE,
    status TEXT DEFAULT 'active' CHECK(status IN ('active', 'inactive', 'on_leave')),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ============================================
-- 3. WARDS TABLE - Hospital Wards
-- ============================================
CREATE TABLE IF NOT EXISTS wards (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT UNIQUE NOT NULL,
    capacity INTEGER NOT NULL,
    location TEXT,
    description TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- ============================================
-- 4. PATIENTS TABLE - Patient Records
-- ============================================
CREATE TABLE IF NOT EXISTS patients (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    ward_id INTEGER NOT NULL,
    priority INTEGER NOT NULL CHECK(priority BETWEEN 1 AND 5),
    condition TEXT,
    admission_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    discharge_date DATETIME,
    FOREIGN KEY (ward_id) REFERENCES wards(id) ON DELETE CASCADE
);

-- ============================================
-- 5. SHIFTS TABLE - Shift Definitions
-- ============================================
CREATE TABLE IF NOT EXISTS shifts (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT UNIQUE NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    description TEXT
);

-- ============================================
-- 6. AVAILABILITY TABLE - Nurse Availability
-- ============================================
CREATE TABLE IF NOT EXISTS availability (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nurse_id INTEGER NOT NULL,
    date DATE NOT NULL,
    shift_id INTEGER,
    available BOOLEAN DEFAULT 1,
    reason TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (nurse_id) REFERENCES nurses(id) ON DELETE CASCADE,
    FOREIGN KEY (shift_id) REFERENCES shifts(id) ON DELETE SET NULL,
    UNIQUE(nurse_id, date, shift_id)
);

-- ============================================
-- 7. SCHEDULES TABLE - Generated Schedules
-- ============================================
CREATE TABLE IF NOT EXISTS schedules (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nurse_id INTEGER NOT NULL,
    ward_id INTEGER NOT NULL,
    shift_id INTEGER NOT NULL,
    date DATE NOT NULL,
    status TEXT DEFAULT 'assigned' CHECK(status IN ('assigned', 'confirmed', 'cancelled')),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (nurse_id) REFERENCES nurses(id) ON DELETE CASCADE,
    FOREIGN KEY (ward_id) REFERENCES wards(id) ON DELETE CASCADE,
    FOREIGN KEY (shift_id) REFERENCES shifts(id) ON DELETE RESTRICT,
    UNIQUE(nurse_id, date, shift_id)
);

-- ============================================
-- INDEXES - Performance Optimization
-- ============================================
CREATE INDEX IF NOT EXISTS idx_schedules_date ON schedules(date);
CREATE INDEX IF NOT EXISTS idx_schedules_nurse_date ON schedules(nurse_id, date);
CREATE INDEX IF NOT EXISTS idx_availability_nurse_date ON availability(nurse_id, date);
CREATE INDEX IF NOT EXISTS idx_patients_ward ON patients(ward_id);
CREATE INDEX IF NOT EXISTS idx_patients_discharge ON patients(discharge_date);
CREATE INDEX IF NOT EXISTS idx_patients_priority ON patients(priority);

-- ============================================
-- SAMPLE DATA
-- ============================================

-- Default Admin User (password: admin123)
-- Note: Password should be hashed with bcrypt in application code
INSERT OR IGNORE INTO users (username, email, password, role, full_name) 
VALUES ('admin', 'admin@hospital.com', '$2a$10$hashed_password_here', 'admin', 'System Administrator');

-- Standard Shifts
INSERT OR IGNORE INTO shifts (name, start_time, end_time, description) VALUES 
    ('Morning', '06:00:00', '14:00:00', 'Morning shift: 6 AM to 2 PM'),
    ('Afternoon', '14:00:00', '22:00:00', 'Afternoon shift: 2 PM to 10 PM'),
    ('Night', '22:00:00', '06:00:00', 'Night shift: 10 PM to 6 AM');

-- Sample Wards
INSERT OR IGNORE INTO wards (name, capacity, location, description) VALUES 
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

