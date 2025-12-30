-- Database Updates for Nurse Profile Management
-- Run this SQL to add fields for comprehensive nurse profile management
-- This script safely handles existing columns

-- Add maximum_weekly_hours column if it doesn't exist
SET @dbname = DATABASE();
SET @tablename = 'nurses';
SET @columnname = 'maximum_weekly_hours';
SET @preparedStatement = (SELECT IF(
  (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE
      (table_name = @tablename)
      AND (table_schema = @dbname)
      AND (column_name = @columnname)
  ) > 0,
  'SELECT 1',
  CONCAT('ALTER TABLE ', @tablename, ' ADD COLUMN ', @columnname, ' INT DEFAULT 40')
));
PREPARE alterIfNotExists FROM @preparedStatement;
EXECUTE alterIfNotExists;
DEALLOCATE PREPARE alterIfNotExists;

-- Add qualifications column if it doesn't exist
SET @columnname = 'qualifications';
SET @preparedStatement = (SELECT IF(
  (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE
      (table_name = @tablename)
      AND (table_schema = @dbname)
      AND (column_name = @columnname)
  ) > 0,
  'SELECT 1',
  CONCAT('ALTER TABLE ', @tablename, ' ADD COLUMN ', @columnname, ' TEXT')
));
PREPARE alterIfNotExists FROM @preparedStatement;
EXECUTE alterIfNotExists;
DEALLOCATE PREPARE alterIfNotExists;

-- Create nurse_ward_assignments table if it doesn't exist
CREATE TABLE IF NOT EXISTS nurse_ward_assignments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nurse_id INT NOT NULL,
    ward_id INT NOT NULL,
    assigned_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (nurse_id) REFERENCES nurses(id) ON DELETE CASCADE,
    FOREIGN KEY (ward_id) REFERENCES wards(id) ON DELETE CASCADE,
    UNIQUE KEY unique_nurse_ward (nurse_id, ward_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create indexes for better performance (only if they don't exist)
CREATE INDEX IF NOT EXISTS idx_nurse_max_hours ON nurses(maximum_weekly_hours);
CREATE INDEX IF NOT EXISTS idx_nurse_ward_assignments ON nurse_ward_assignments(nurse_id);
