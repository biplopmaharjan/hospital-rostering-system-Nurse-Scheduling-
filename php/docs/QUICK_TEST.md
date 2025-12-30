# Quick System Test (5 Minutes)

## Fast Verification Steps

### 1. Setup (2 minutes)
```sql
-- Run in phpMyAdmin if not done:
ALTER TABLE wards ADD COLUMN current_patient_count INT DEFAULT 0;
ALTER TABLE wards ADD COLUMN required_nurses_per_shift INT DEFAULT 2;
ALTER TABLE wards ADD COLUMN scheduling_priority INT DEFAULT 3;
ALTER TABLE nurses ADD COLUMN maximum_weekly_hours INT DEFAULT 40;
ALTER TABLE nurses ADD COLUMN qualifications TEXT;
```

### 2. Create Test Data (2 minutes)

**Create 2 Wards:**
- ICU: Priority 1, Capacity 10, Required: 3 nurses
- General: Priority 3, Capacity 20, Required: 2 nurses

**Create 3 Nurses:**
- Nurse 1: Assign to ICU only, Max 40 hours
- Nurse 2: Assign to General only, Max 40 hours  
- Nurse 3: Assign to both, Max 40 hours

### 3. Generate Schedule (1 minute)
1. Click "Auto Schedule"
2. Select: Today to +7 days
3. Click "Generate"

### 4. Verify (Quick Checks)
```sql
-- Check: Priority wards scheduled first
SELECT w.name, w.scheduling_priority, COUNT(s.id) as nurses
FROM schedules s
JOIN wards w ON s.ward_id = w.id
WHERE s.date = CURDATE()
GROUP BY w.id
ORDER BY w.scheduling_priority;

-- Check: No double shifts
SELECT nurse_id, date, COUNT(*) as shifts
FROM schedules
GROUP BY nurse_id, date
HAVING shifts > 1;

-- Check: Ward assignments correct
SELECT COUNT(*) as violations
FROM schedules s
LEFT JOIN nurse_ward_assignments nwa 
    ON s.nurse_id = nwa.nurse_id AND s.ward_id = nwa.ward_id
WHERE nwa.id IS NULL;
```

**Expected Results:**
- Priority 1 ward has nurses
- No double shifts (second query returns 0)
- No assignment violations (third query returns 0)

✅ If all pass → System working!

