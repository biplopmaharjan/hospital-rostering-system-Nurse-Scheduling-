# Scheduling Data Flow - Visual Guide

## Complete Data Collection to Storage Flow

### 1. Data Collection Phase

```
┌─────────────────────────────────────────────────────────┐
│              DATA COLLECTION                            │
└─────────────────────────────────────────────────────────┘

Admin → generate_schedule.php
    │
    ├───► Get Form Input
    │     ├── startDate: '2024-01-01'
    │     ├── endDate: '2024-01-07'
    │     └── nursesPerShift: 2
    │
    ├───► Load Wards
    │     │
    │     └───► SQL Query:
    │           SELECT w.*, COUNT(p.id) as patient_count
    │           FROM wards w
    │           LEFT JOIN patients p ON w.id = p.ward_id
    │           GROUP BY w.id
    │           │
    │           Result: [
    │             {id: 1, name: 'ICU', priority: 1, 
    │              required_nurses: 3, patient_count: 8},
    │             {id: 2, name: 'General', priority: 3,
    │              required_nurses: 2, patient_count: 5}
    │           ]
    │
    ├───► Load Nurses
    │     │
    │     └───► SQL Query:
    │           SELECT n.*, u.full_name
    │           FROM nurses n
    │           JOIN users u ON n.user_id = u.id
    │           WHERE n.approved = 1 AND n.status = 'active'
    │           │
    │           Result: [
    │             {id: 1, name: 'Nurse A', max_hours: 40},
    │             {id: 2, name: 'Nurse B', max_hours: 40},
    │             {id: 3, name: 'Nurse C', max_hours: 30}
    │           ]
    │
    ├───► Load Shifts
    │     │
    │     └───► SQL Query:
    │           SELECT * FROM shifts ORDER BY start_time
    │           │
    │           Result: [
    │             {id: 1, name: 'Morning', start: '06:00'},
    │             {id: 2, name: 'Afternoon', start: '14:00'},
    │             {id: 3, name: 'Night', start: '22:00'}
    │           ]
    │
    ├───► Load Nurse Constraints
    │     │
    │     ├───► Ward Assignments
    │     │     SELECT * FROM nurse_ward_assignments
    │     │     Result: [
    │     │       {nurse_id: 1, ward_id: 1},  // Nurse A → ICU
    │     │       {nurse_id: 2, ward_id: 2},  // Nurse B → General
    │     │       {nurse_id: 3, ward_id: 1},  // Nurse C → ICU
    │     │       {nurse_id: 3, ward_id: 2}   // Nurse C → General
    │     │     ]
    │     │
    │     ├───► Shift Preferences
    │     │     SELECT * FROM nurse_shift_preferences
    │     │     Result: [
    │     │       {nurse_id: 1, shift_id: 1},  // Nurse A prefers Morning
    │     │       {nurse_id: 2, shift_id: 2}   // Nurse B prefers Afternoon
    │     │     ]
    │     │
    │     └───► Availability
    │           SELECT * FROM availability
    │           WHERE day_of_week IS NOT NULL
    │           Result: [
    │             {nurse_id: 1, day_of_week: 'Monday', available: 1},
    │             {nurse_id: 1, day_of_week: 'Tuesday', available: 1},
    │             ...
    │           ]
    │
    └───► Generate Date Range
          │
          └───► Array: ['2024-01-01', '2024-01-02', ..., '2024-01-07']
```

### 2. Algorithm Processing Phase

```
┌─────────────────────────────────────────────────────────┐
│         BACKTRACKING ALGORITHM PROCESSING                │
└─────────────────────────────────────────────────────────┘

Initialize Algorithm
    │
    ├───► Sort Wards
    │     Priority 1 → Priority 2 → Priority 3
    │     Within same priority: Higher patient count first
    │
    ├───► Initialize Nurse State
    │     {
    │       nurse_1: {shifts: 0, hours: 0, last_shift: null},
    │       nurse_2: {shifts: 0, hours: 0, last_shift: null},
    │       nurse_3: {shifts: 0, hours: 0, last_shift: null}
    │     }
    │
    └───► Start Backtracking
          │
          └───► backtrack(0, 0, 0)
                │
                ├───► Date: 2024-01-01
                │     Ward: ICU (Priority 1)
                │     Shift: Morning
                │     │
                │     ├───► Get Eligible Nurses
                │     │     │
                │     │     ├───► Check Ward Assignment
                │     │     │     Nurse A: ✓ (assigned to ICU)
                │     │     │     Nurse B: ✗ (not assigned to ICU)
                │     │     │     Nurse C: ✓ (assigned to ICU)
                │     │     │
                │     │     ├───► Check Availability
                │     │     │     Nurse A: ✓ (available Monday)
                │     │     │     Nurse C: ✓ (available Monday)
                │     │     │
                │     │     ├───► Check One Shift/Day
                │     │     │     Nurse A: ✓ (no shift today)
                │     │     │     Nurse C: ✓ (no shift today)
                │     │     │
                │     │     ├───► Check Rest Constraints
                │     │     │     Nurse A: ✓ (no consecutive nights)
                │     │     │     Nurse C: ✓ (no consecutive nights)
                │     │     │
                │     │     └───► Check Weekly Hours
                │     │           Nurse A: ✓ (0 hours this week)
                │     │           Nurse C: ✓ (0 hours this week)
                │     │
                │     │     Eligible: [Nurse A, Nurse C]
                │     │
                │     ├───► Sort by Priority
                │     │     Nurse A: Has shift preference (Morning) → Priority 1
                │     │     Nurse C: No preference → Priority 2
                │     │     Sorted: [Nurse A, Nurse C]
                │     │
                │     ├───► Try Assignment
                │     │     Required: 3 nurses
                │     │     Available: 2 nurses
                │     │     Assign: [Nurse A, Nurse C] (partial - 2 of 3)
                │     │     │
                │     │     Schedule Array: [
                │     │       {nurse_id: 1, ward_id: 1, shift_id: 1, date: '2024-01-01'},
                │     │       {nurse_id: 3, ward_id: 1, shift_id: 1, date: '2024-01-01'}
                │     │     ]
                │     │     │
                │     │     Nurse State: {
                │     │       nurse_1: {shifts: 1, hours: 8, last_shift: {date: '2024-01-01', type: 'morning'}},
                │     │       nurse_3: {shifts: 1, hours: 8, last_shift: {date: '2024-01-01', type: 'morning'}}
                │     │     }
                │     │
                │     └───► Recursive Call
                │           backtrack(0, 0, 1) // Next shift
                │           │
                │           └───► Continue for all dates/wards/shifts
                │
                └───► Return Schedule Array
                      [
                        {nurse_id: 1, ward_id: 1, shift_id: 1, date: '2024-01-01'},
                        {nurse_id: 3, ward_id: 1, shift_id: 1, date: '2024-01-01'},
                        {nurse_id: 2, ward_id: 2, shift_id: 1, date: '2024-01-01'},
                        ...
                        // Total: ~42 assignments (7 days × 2 wards × 3 shifts)
                      ]
```

### 3. Database Storage Phase

```
┌─────────────────────────────────────────────────────────┐
│              DATABASE STORAGE                            │
└─────────────────────────────────────────────────────────┘

Schedule Array (from algorithm)
    │
    ├───► Delete Existing Schedules
    │     │
    │     └───► SQL: DELETE FROM schedules
    │           WHERE date BETWEEN '2024-01-01' AND '2024-01-07'
    │           │
    │           Result: Old schedules removed
    │
    ├───► Insert New Schedules
    │     │
    │     └───► For each assignment in schedule array:
    │           │
    │           ├───► Prepare Statement
    │           │     INSERT INTO schedules 
    │           │     (nurse_id, ward_id, shift_id, date, status)
    │           │     VALUES (?, ?, ?, ?, 'assigned')
    │           │
    │           ├───► Bind Parameters
    │           │     nurse_id: 1
    │           │     ward_id: 1
    │           │     shift_id: 1
    │           │     date: '2024-01-01'
    │           │
    │           └───► Execute
    │                 │
    │                 Result: Row inserted
    │
    │     Total Inserts: 42 (example)
    │
    └───► Verify Storage
          │
          └───► SQL: SELECT COUNT(*) FROM schedules
                WHERE date BETWEEN '2024-01-01' AND '2024-01-07'
                │
                Result: 42 (matches expected)
```

### 4. Result Reporting Phase

```
┌─────────────────────────────────────────────────────────┐
│              RESULT REPORTING                            │
└─────────────────────────────────────────────────────────┘

Database Storage Complete
    │
    ├───► Check for Understaffed Shifts
    │     │
    │     └───► SQL: Find shifts with fewer nurses than required
    │           │
    │           Result: 3 shifts understaffed (if any)
    │
    ├───► Generate Success Message
    │     │
    │     └───► "Schedule generated successfully! 
    │           Created 42 schedule entries."
    │
    ├───► Add Warnings (if any)
    │     │
    │     └───► "Warning: Some shifts are understaffed."
    │
    └───► Store in Session & Redirect
          │
          └───► $_SESSION['success'] = message
                redirect('dashboard.php')
                │
                └───► Dashboard displays success message
```

---

## Complete Flow Summary

```
┌──────────────┐
│ ADMIN ACTION │
└──────┬───────┘
       │
       ▼
┌──────────────────┐
│ 1. DATA COLLECT   │
│    - Wards        │
│    - Nurses       │
│    - Shifts       │
│    - Constraints  │
│    - Date Range   │
└──────┬───────────┘
       │
       ▼
┌──────────────────┐
│ 2. INITIALIZE     │
│    - Sort Wards   │
│    - Init State   │
│    - Setup Algo   │
└──────┬───────────┘
       │
       ▼
┌──────────────────┐
│ 3. BACKTRACK      │
│    - For each     │
│      date/ward/   │
│      shift:       │
│    - Get eligible │
│    - Check constr │
│    - Assign       │
│    - Backtrack    │
└──────┬───────────┘
       │
       ▼
┌──────────────────┐
│ 4. VALIDATE       │
│    - All constr   │
│      satisfied    │
│    - Count        │
│      assignments  │
└──────┬───────────┘
       │
       ▼
┌──────────────────┐
│ 5. STORE DB       │
│    - Delete old   │
│    - Insert new   │
│    - Verify       │
└──────┬───────────┘
       │
       ▼
┌──────────────────┐
│ 6. REPORT         │
│    - Success msg  │
│    - Warnings     │
│    - Redirect     │
└──────────────────┘
```

---

## Key Data Structures

### Ward Data Structure
```php
[
    'id' => 1,
    'name' => 'ICU',
    'capacity' => 10,
    'current_patient_count' => 8,
    'required_nurses_per_shift' => 3,
    'scheduling_priority' => 1,
    'patient_count' => 8
]
```

### Nurse Data Structure
```php
[
    'id' => 1,
    'full_name' => 'Nurse A',
    'maximum_weekly_hours' => 40,
    'qualifications' => 'RN, BSN, Critical Care'
]
```

### Schedule Entry Structure
```php
[
    'nurse_id' => 1,
    'ward_id' => 1,
    'shift_id' => 1,
    'date' => '2024-01-01',
    'status' => 'assigned'
]
```

### Nurse State Structure
```php
[
    'nurse_1' => [
        'total_shifts' => 5,
        'weekly_hours' => 40,
        'last_shift' => [
            'date' => '2024-01-03',
            'type' => 'afternoon'
        ]
    ]
]
```

---

## Execution Timeline

```
Time    | Action
--------|--------------------------------------------------
00:00   | Admin clicks "Auto Schedule"
00:01   | Form submitted, data collection starts
00:02   | Wards loaded (0.1s)
00:02   | Nurses loaded (0.1s)
00:02   | Shifts loaded (0.05s)
00:02   | Constraints loaded (0.2s)
00:03   | Algorithm initialized
00:03   | Backtracking starts
00:05   | First assignments made
00:10   | All dates processed
00:11   | Schedule array complete (42 entries)
00:12   | Database delete executed
00:13   | Database inserts executed (42 rows)
00:14   | Verification complete
00:15   | Success message displayed
```

**Total Time**: ~15 seconds for 7 days, 2 wards, 3 nurses

---

## Verification Queries

After generation, run these to verify:

```sql
-- 1. Check total schedules created
SELECT COUNT(*) as total 
FROM schedules 
WHERE date BETWEEN '2024-01-01' AND '2024-01-07';

-- 2. Check ward priority respected
SELECT w.name, w.scheduling_priority, COUNT(s.id) as nurses
FROM schedules s
JOIN wards w ON s.ward_id = w.id
WHERE s.date = '2024-01-01'
GROUP BY w.id
ORDER BY w.scheduling_priority;

-- 3. Check no double shifts
SELECT nurse_id, date, COUNT(*) as shifts
FROM schedules
GROUP BY nurse_id, date
HAVING shifts > 1;

-- 4. Check ward assignments
SELECT COUNT(*) as violations
FROM schedules s
LEFT JOIN nurse_ward_assignments nwa 
    ON s.nurse_id = nwa.nurse_id AND s.ward_id = nwa.ward_id
WHERE nwa.id IS NULL;
```

All queries should return expected results confirming the algorithm works correctly!

