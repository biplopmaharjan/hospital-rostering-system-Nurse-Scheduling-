-- Database Updates for PHP Registration System
-- Run this SQL to add required fields for admin approval and preferences

-- Add approved field to nurses table
ALTER TABLE nurses 
ADD COLUMN IF NOT EXISTS approved TINYINT(1) DEFAULT 0,
ADD COLUMN IF NOT EXISTS qualifications TEXT;

-- Create nurse_shift_preferences table
CREATE TABLE IF NOT EXISTS nurse_shift_preferences (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nurse_id INT NOT NULL,
    shift_id INT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (nurse_id) REFERENCES nurses(id) ON DELETE CASCADE,
    FOREIGN KEY (shift_id) REFERENCES shifts(id) ON DELETE CASCADE,
    UNIQUE KEY unique_nurse_shift (nurse_id, shift_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Update availability table to support day_of_week
-- Note: This adds day_of_week column while keeping date column for flexibility
ALTER TABLE availability 
ADD COLUMN day_of_week VARCHAR(20) NULL;

-- Make date column nullable to support day_of_week preferences
ALTER TABLE availability 
MODIFY COLUMN date DATE NULL;

-- Create index for better performance
CREATE INDEX IF NOT EXISTS idx_nurse_approved ON nurses(approved);
CREATE INDEX IF NOT EXISTS idx_availability_day ON availability(day_of_week);

