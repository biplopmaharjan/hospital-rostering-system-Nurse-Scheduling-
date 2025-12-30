# Complete System Testing Guide

## Step-by-Step Testing Process

### Phase 1: System Setup Verification

#### Step 1.1: Check Database Connection
1. Open: `http://localhost/.../php/debug_home.php`
2. Verify:
   - ✓ Database connected
   - ✓ All tables exist
   - ✓ No errors shown

#### Step 1.2: Verify Database Schema
Run in phpMyAdmin:
```sql
-- Check if all required columns exist
SHOW COLUMNS FROM wards;
SHOW COLUMNS FROM nurses;
SHOW COLUMNS FROM schedules;
SHOW COLUMNS FROM availability;
SHOW COLUMNS FROM nurse_ward_assignments;
```

**Expected:**
- `wards`: `current_patient_count`, `required_nurses_per_shift`, `scheduling_priority`
- `nurses`: `maximum_weekly_hours`, `qualifications`
- `nurse_ward_assignments`: Table exists

---

### Phase 2: User Setup

#### Step 2.1: Create Admin Account
1. Open: `http://localhost/.../php/create_admin.php`
2. Check browser output:
   - Should show "Admin user created/updated successfully"
3. Note the credentials (usually: admin@hospital.com / admin123)

#### Step 2.2: Test Admin Login
1. Go to: `http://localhost/.../php/login.php`
2. Enter admin credentials
3. **Expected**: Redirects to `admin/dashboard.php`
4. **Verify**: Dashboard shows statistics

#### Step 2.3: Register Test Nurses
1. Go to: `http://localhost/.../php/register.php`
2. Register at least 3-5 nurses with:
   - Different employee IDs
   - Different availability days
   - Different shift preferences
3. **Note**: Nurses will be "pending approval"

#### Step 2.4: Approve Nurses
1. Login as admin
2. Go to: **Approve Nurses** (from sidebar)
3. Approve all registered nurses
4. **Verify**: Status changes to "Approved"

---

### Phase 3: Ward Setup

#### Step 3.1: Create Test Wards
1. Login as admin
2. Go to: **Ward Management**
3. Create wards with different priorities:
   - **ICU**: Priority 1, Capacity 10, Required Nurses: 3
   - **Emergency**: Priority 1, Capacity 15, Required Nurses: 4
   - **General Ward A**: Priority 3, Capacity 30, Required Nurses: 2
   - **General Ward B**: Priority 3, Capacity 25, Required Nurses: 2

#### Step 3.2: Update Patient Counts
1. For each ward, click **✏️** next to patient count
2. Set different patient counts:
   - ICU: 8 patients (80% occupancy)
   - Emergency: 12 patients (80% occupancy)
   - General Ward A: 15 patients (50% occupancy)
   - General Ward B: 10 patients (40% occupancy)

#### Step 3.3: Verify Ward Display
1. Go to: `http://localhost/.../php/home.php`
2. **Expected**:
   - Wards sorted by patient count (highest first)
   - ICU and Emergency at top
   - Patient counts displayed correctly
   - Occupancy bars showing

---

### Phase 4: Nurse Profile Setup

#### Step 4.1: Configure Nurse Profiles
1. Login as admin
2. Go to: **Nurse Management**
3. For each nurse, click **"Manage Profile"**

**Configure Nurse 1 (ICU Specialist):**
- **Profile Tab**: Max Hours = 40, Status = Active
- **Qualifications**: "RN, BSN, Critical Care, ACLS"
- **Shift Preferences**: Morning, Afternoon
- **Ward Assignments**: ICU only
- **Availability**: Monday-Friday

**Configure Nurse 2 (General Nurse):**
- **Profile Tab**: Max Hours = 40, Status = Active
- **Qualifications**: "RN, BSN"
- **Shift Preferences**: All shifts
- **Ward Assignments**: General Ward A, General Ward B
- **Availability**: All days

**Configure Nurse 3 (Flexible Nurse):**
- **Profile Tab**: Max Hours = 30, Status = Active
- **Shift Preferences**: Afternoon, Night
- **Ward Assignments**: All wards
- **Availability**: All days

**Configure Nurse 4 (Part-time):**
- **Profile Tab**: Max Hours = 20, Status = Active
- **Shift Preferences**: Morning
- **Ward Assignments**: General Ward A, General Ward B
- **Availability**: Monday, Wednesday, Friday

#### Step 4.2: Verify Nurse Configuration
1. Check each nurse's profile
2. **Verify**:
   - Qualifications saved
   - Ward assignments saved
   - Shift preferences saved
   - Availability saved

---

### Phase 5: Shift Templates Setup

#### Step 5.1: Verify Shifts Exist
1. Login as admin
2. Go to: **Shift Templates**
3. **Expected**: At least 3 shifts (Morning, Afternoon, Night)
4. If missing, add them:
   - Morning: 06:00 - 14:00
   - Afternoon: 14:00 - 22:00
   - Night: 22:00 - 06:00

---

### Phase 6: Testing Backtracking Algorithm

#### Step 6.1: Prepare Test Scenario
**Setup:**
- 4 wards (2 Priority 1, 2 Priority 3)
- 4-5 nurses with different configurations
- Date range: Next 7 days
- Different constraints to test

#### Step 6.2: Generate Schedule
1. Login as admin
2. Go to: **Dashboard**
3. Click **"Auto Schedule"** button
4. Fill form:
   - **Start Date**: Today's date
   - **End Date**: 7 days from today
   - **Nurses Per Shift**: 2 (default, ward-specific takes precedence)
5. Click **"Generate Schedule"**

#### Step 6.3: Check Generation Results
**Expected Output:**
- Success message: "Schedule generated successfully! Created X schedule entries."
- No errors shown

**If Error:**
- Check error message
- Verify nurses are assigned to wards
- Check nurse availability

---

### Phase 7: Verify Backtracking Algorithm Constraints

#### Step 7.1: Test Ward Priority Constraint
**Check:**
1. Go to: **View Schedules**
2. Filter by date range
3. **Verify**:
   - Priority 1 wards (ICU, Emergency) have nurses assigned first
   - Priority 3 wards filled after Priority 1

**SQL Check:**
```sql
SELECT w.name, w.scheduling_priority, s.date, sh.name as shift, COUNT(*) as nurses
FROM schedules s
JOIN wards w ON s.ward_id = w.id
JOIN shifts sh ON s.shift_id = sh.id
WHERE s.date = CURDATE()
GROUP BY w.id, s.date, sh.id
ORDER BY w.scheduling_priority, sh.start_time;
```

**Expected**: Priority 1 wards show up first in results

#### Step 7.2: Test Ward Assignment Constraint
**Check:**
1. View schedules for ICU ward
2. **Verify**: Only nurses assigned to ICU are scheduled there
3. View schedules for General Ward
4. **Verify**: Only nurses assigned to General Ward are scheduled there

**SQL Check:**
```sql
-- Check if any nurse is scheduled to ward they're not assigned to
SELECT s.nurse_id, s.ward_id, w.name as ward_name
FROM schedules s
JOIN wards w ON s.ward_id = w.id
LEFT JOIN nurse_ward_assignments nwa ON s.nurse_id = nwa.nurse_id AND s.ward_id = nwa.ward_id
WHERE nwa.id IS NULL
LIMIT 10;
```

**Expected**: No results (all nurses assigned to correct wards)

#### Step 7.3: Test One Shift Per Day Constraint
**Check:**
1. View schedules
2. **Verify**: No nurse has multiple shifts on same day

**SQL Check:**
```sql
SELECT nurse_id, date, COUNT(*) as shift_count
FROM schedules
GROUP BY nurse_id, date
HAVING shift_count > 1;
```

**Expected**: No results (each nurse has max 1 shift per day)

#### Step 7.4: Test Weekly Hours Limit
**Check:**
1. For each nurse, calculate weekly hours
2. **Verify**: No nurse exceeds their `maximum_weekly_hours`

**SQL Check:**
```sql
SELECT 
    n.id,
    u.full_name,
    n.maximum_weekly_hours,
    COUNT(s.id) * 8 as hours_this_week
FROM nurses n
JOIN users u ON n.user_id = u.id
LEFT JOIN schedules s ON n.id = s.nurse_id 
    AND s.date >= DATE_SUB(CURDATE(), INTERVAL DAYOFWEEK(CURDATE())-2 DAY)
    AND s.date < DATE_ADD(CURDATE(), INTERVAL 8-DAYOFWEEK(CURDATE()) DAY)
GROUP BY n.id
HAVING hours_this_week > n.maximum_weekly_hours;
```

**Expected**: No results (no nurse exceeds limit)

#### Step 7.5: Test Availability Constraint
**Check:**
1. Check nurse availability settings
2. View schedules
3. **Verify**: Nurses only scheduled on available days

**SQL Check:**
```sql
-- Check if nurses scheduled on unavailable days
SELECT s.nurse_id, s.date, DAYNAME(s.date) as day_name
FROM schedules s
LEFT JOIN availability a ON s.nurse_id = a.nurse_id 
    AND (a.day_of_week = DAYNAME(s.date) OR a.date = s.date)
    AND a.available = 1
WHERE a.id IS NULL
LIMIT 10;
```

**Expected**: No results (or only nurses with no availability records, which is allowed)

#### Step 7.6: Test Rest Constraints (No Consecutive Nights)
**Check:**
1. View schedules
2. **Verify**: No nurse has consecutive night shifts

**SQL Check:**
```sql
SELECT 
    s1.nurse_id,
    s1.date as night1_date,
    s2.date as night2_date,
    DATEDIFF(s2.date, s1.date) as days_apart
FROM schedules s1
JOIN schedules s2 ON s1.nurse_id = s2.nurse_id
JOIN shifts sh1 ON s1.shift_id = sh1.id
JOIN shifts sh2 ON s2.shift_id = sh2.id
WHERE LOWER(sh1.name) LIKE '%night%'
    AND LOWER(sh2.name) LIKE '%night%'
    AND s2.date = DATE_ADD(s1.date, INTERVAL 1 DAY);
```

**Expected**: No results (no consecutive night shifts)

#### Step 7.7: Test Shift Preferences
**Check:**
1. View schedules
2. **Verify**: Nurses with shift preferences are prioritized for those shifts

**SQL Check:**
```sql
-- Count how many nurses got their preferred shifts
SELECT 
    COUNT(*) as total_assignments,
    SUM(CASE WHEN nsp.id IS NOT NULL THEN 1 ELSE 0 END) as preferred_assignments,
    ROUND(SUM(CASE WHEN nsp.id IS NOT NULL THEN 1 ELSE 0 END) * 100.0 / COUNT(*), 2) as preference_rate
FROM schedules s
LEFT JOIN nurse_shift_preferences nsp ON s.nurse_id = nsp.nurse_id AND s.shift_id = nsp.shift_id;
```

**Expected**: High preference_rate (nurses get preferred shifts when possible)

#### Step 7.8: Test Workload Balancing
**Check:**
1. View schedules
2. **Verify**: Shifts distributed evenly among nurses

**SQL Check:**
```sql
SELECT 
    n.id,
    u.full_name,
    COUNT(s.id) as total_shifts,
    COUNT(s.id) * 8 as total_hours
FROM nurses n
JOIN users u ON n.user_id = u.id
LEFT JOIN schedules s ON n.id = s.nurse_id
GROUP BY n.id
ORDER BY total_shifts;
```

**Expected**: Similar shift counts across nurses (within reasonable range)

---

### Phase 8: Test Edge Cases

#### Step 8.1: Test Insufficient Nurses
**Scenario**: More shifts needed than nurses available
1. Create many wards with high nurse requirements
2. Have fewer nurses than needed
3. Generate schedule
4. **Expected**: Partial staffing with warnings

#### Step 8.2: Test All Nurses Unavailable
**Scenario**: All nurses marked unavailable on a day
1. Mark all nurses unavailable on a specific day
2. Generate schedule
3. **Expected**: That day has no assignments (or minimal)

#### Step 8.3: Test High Priority Ward
**Scenario**: ICU needs more nurses
1. Set ICU to require 5 nurses per shift
2. Generate schedule
3. **Expected**: ICU gets nurses first, even if other wards are understaffed

---

### Phase 9: Visual Verification

#### Step 9.1: Check Home Page
1. Go to: `http://localhost/.../php/home.php`
2. **Verify**:
   - Wards displayed in descending order by patient count
   - High-priority wards highlighted
   - Required vs assigned nurses shown per shift
   - Color coding working (red for shortages, green for sufficient)

#### Step 9.2: Check Schedule View
1. Login as admin
2. Go to: **View Schedules**
3. **Verify**:
   - All dates show schedules
   - Nurses assigned correctly
   - Wards and shifts displayed

#### Step 9.3: Check Nurse View
1. Login as a nurse
2. **Verify**: Can see own schedule (if nurse home page exists)

---

### Phase 10: Performance Testing

#### Step 10.1: Test Large Date Range
1. Generate schedule for 30 days
2. **Measure**: Generation time
3. **Expected**: Completes within reasonable time (< 30 seconds)

#### Step 10.2: Test Many Nurses/Wards
1. Add 20+ nurses, 10+ wards
2. Generate schedule
3. **Verify**: Algorithm handles scale

---

## Quick Verification Checklist

### ✅ System Setup
- [ ] Database connected
- [ ] All tables exist
- [ ] All required columns exist

### ✅ Users
- [ ] Admin account created
- [ ] Admin can login
- [ ] Nurses registered
- [ ] Nurses approved

### ✅ Configuration
- [ ] Wards created with priorities
- [ ] Patient counts set
- [ ] Nurse profiles configured
- [ ] Ward assignments set
- [ ] Shift preferences set
- [ ] Availability set

### ✅ Schedule Generation
- [ ] Schedule generates successfully
- [ ] No errors shown
- [ ] Schedules saved to database

### ✅ Constraints Verified
- [ ] Ward priority respected
- [ ] Ward assignments correct
- [ ] One shift per day
- [ ] Weekly hours not exceeded
- [ ] Availability respected
- [ ] No consecutive night shifts
- [ ] Shift preferences prioritized
- [ ] Workload balanced

### ✅ Visual Display
- [ ] Home page shows wards correctly
- [ ] Schedules viewable
- [ ] Statistics accurate

---

## Troubleshooting

### Schedule Generation Fails
**Check:**
1. Are nurses assigned to wards?
2. Are nurses available?
3. Are there enough nurses?
4. Check error message

### Constraints Not Working
**Check:**
1. Database columns exist?
2. Data configured correctly?
3. Run SQL verification queries above

### Blank Pages
**Check:**
1. PHP errors in logs
2. Database connection
3. Session started
4. Use debug_home.php

---

## Success Criteria

The system is working correctly if:
1. ✅ Schedule generates without errors
2. ✅ All hard constraints satisfied (ward assignment, hours, one shift/day)
3. ✅ Priority wards scheduled first
4. ✅ Workload distributed evenly
5. ✅ No consecutive night shifts
6. ✅ Visual displays show correct data

If all checks pass, the backtracking algorithm is working properly! 🎉

