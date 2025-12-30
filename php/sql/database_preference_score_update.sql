-- Add preference_score column to nurse_shift_preferences table
-- This enables the satisfaction score formula: Σ(i=1 to n) Σ(j=1 to m) xij.pij

ALTER TABLE nurse_shift_preferences 
ADD COLUMN IF NOT EXISTS preference_score DECIMAL(5,2) DEFAULT 1.0 
COMMENT 'Preference score (pij) for satisfaction score calculation';

-- Update existing preferences to have default score of 1.0
UPDATE nurse_shift_preferences 
SET preference_score = 1.0 
WHERE preference_score IS NULL;

-- Add index for better performance
CREATE INDEX IF NOT EXISTS idx_preference_score ON nurse_shift_preferences(preference_score);

