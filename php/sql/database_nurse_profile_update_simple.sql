-- Simple Database Update for Nurse Profile Management
-- Use this if the above script doesn't work
-- Only adds columns that don't exist

-- Check and add maximum_weekly_hours
ALTER TABLE nurses 
ADD COLUMN maximum_weekly_hours INT DEFAULT 40;

-- Note: If qualifications already exists, skip the next line
-- Uncomment only if qualifications column doesn't exist:
-- ALTER TABLE nurses ADD COLUMN qualifications TEXT;

-- Create nurse_ward_assignments table
CREATE TABLE IF NOT EXISTS nurse_ward_assignments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nurse_id INT NOT NULL,
    ward_id INT NOT NULL,
    assigned_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (nurse_id) REFERENCES nurses(id) ON DELETE CASCADE,
    FOREIGN KEY (ward_id) REFERENCES wards(id) ON DELETE CASCADE,
    UNIQUE KEY unique_nurse_ward (nurse_id, ward_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

