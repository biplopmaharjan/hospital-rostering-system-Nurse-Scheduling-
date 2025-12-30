-- Fix availability table to allow NULL dates for day_of_week preferences
-- Run this SQL in phpMyAdmin if you get "Column 'date' cannot be null" error

-- Make date column nullable
ALTER TABLE availability 
MODIFY COLUMN date DATE NULL;

-- Verify the change
DESCRIBE availability;

