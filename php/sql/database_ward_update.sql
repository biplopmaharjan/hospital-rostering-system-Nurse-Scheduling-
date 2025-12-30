-- Update Wards Table for Enhanced Management
-- Run this SQL to add fields for patient count and required nurses per shift

ALTER TABLE wards 
ADD COLUMN IF NOT EXISTS current_patient_count INT DEFAULT 0,
ADD COLUMN IF NOT EXISTS required_nurses_per_shift INT DEFAULT 2,
ADD COLUMN IF NOT EXISTS scheduling_priority INT DEFAULT 3;

-- Add check constraint for scheduling priority (1-5, where 1 is highest priority)
ALTER TABLE wards 
ADD CONSTRAINT chk_scheduling_priority CHECK (scheduling_priority BETWEEN 1 AND 5);

-- Update existing wards to have default values
UPDATE wards SET 
    current_patient_count = 0,
    required_nurses_per_shift = 2,
    scheduling_priority = 3
WHERE current_patient_count IS NULL;

