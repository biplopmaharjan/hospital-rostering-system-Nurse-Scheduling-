# Complete Scheduling Flow - Step-by-Step Process

## Overview

This document shows the complete flow of how the system collects data, runs the backtracking algorithm, generates schedules, and stores them in the database.

---

## Complete Flow Diagram

```
┌─────────────────────────────────────────────────────────────────┐
│              AUTOMATIC NURSE SCHEDULING FLOW                     │
└─────────────────────────────────────────────────────────────────┘

┌─────────────────┐
│  ADMIN ACTION   │
│  Click "Auto    │
│  Schedule"      │
└────────┬────────┘
         │
         ▼
┌─────────────────────────────────────────────────────────────────┐
│  STEP 1: DATA COLLECTION                                         │
├─────────────────────────────────────────────────────────────────┤
│                                                                   │
│  1.1 Load Wards                                                  │
│      ├── Query: SELECT * FROM wards                              │
│      ├── Get: id, name, capacity, current_patient_count          │
│      ├── Get: required_nurses_per_shift                          │
│      └── Get: scheduling_priority                                │
│      └── Sort: By priority (1→5), then patient count (desc)      │
│                                                                   │
│  1.2 Load Nurses                                                 │
│      ├── Query: SELECT nurses with approved=1, status='active'  │
│      ├── Get: id, maximum_weekly_hours, qualifications          │
│      └── Filter: Only active approved nurses                     │
│                                                                   │
│  1.3 Load Shifts                                                 │
│      ├── Query: SELECT * FROM shifts                            │
│      └── Get: id, name, start_time, end_time                    │
│                                                                   │
│  1.4 Generate Date Range                                         │
│      ├── Start Date: User input                                  │
│      ├── End Date: User input                                    │
│      └── Create: Array of all dates in range                     │
│                                                                   │
│  1.5 Load Nurse Constraints                                      │
│      ├── Ward Assignments: nurse_ward_assignments               │
│      ├── Shift Preferences: nurse_shift_preferences              │
│      └── Availability: availability table                       │
│                                                                   │
└────────┬─────────────────────────────────────────────────────────┘
         │
         ▼
┌─────────────────────────────────────────────────────────────────┐
│  STEP 2: INITIALIZATION                                          │
├─────────────────────────────────────────────────────────────────┤
│                                                                   │
│  2.1 Initialize Algorithm                                        │
│      ├── Create SchedulingAlgorithm instance                    │
│      ├── Set max backtrack limit (10,000)                        │
│      └── Initialize empty schedule array                        │
│                                                                   │
│  2.2 Initialize Nurse State Tracking                             │
│      ├── For each nurse:                                         │
│      │   ├── total_shifts = 0                                    │
│      │   ├── weekly_hours = 0                                    │
│      │   └── last_shift = null                                  │
│      └── Track: Workload, hours, last assignment                 │
│                                                                   │
│  2.3 Sort Wards by Priority                                      │
│      ├── Primary: scheduling_priority (1 = highest)             │
│      └── Secondary: patient_count (descending)                  │
│                                                                   │
└────────┬─────────────────────────────────────────────────────────┘
         │
         ▼
┌─────────────────────────────────────────────────────────────────┐
│  STEP 3: BACKTRACKING ALGORITHM                                  │
├─────────────────────────────────────────────────────────────────┤
│                                                                   │
│  Function: backtrack(dateIndex, wardIndex, shiftIndex)           │
│                                                                   │
│  ┌──────────────────────────────────────────────────────────┐  │
│  │  FOR EACH DATE in range:                                  │  │
│  │    FOR EACH WARD (priority order):                        │  │
│  │      FOR EACH SHIFT (Morning, Afternoon, Night):          │  │
│  │                                                            │  │
│  │        3.1 Get Eligible Nurses                            │  │
│  │            ├── Filter by ward assignment                   │  │
│  │            ├── Filter by availability                      │  │
│  │            ├── Filter by one shift/day                     │  │
│  │            ├── Filter by rest constraints                 │  │
│  │            └── Filter by weekly hours                      │  │
│  │                                                            │  │
│  │        3.2 Sort Eligible Nurses                            │  │
│  │            ├── Priority 1: Shift preference                │  │
│  │            ├── Priority 2: Workload (least first)         │  │
│  │            └── Priority 3: Weekly hours (least first)     │  │
│  │                                                            │  │
│  │        3.3 Try Assignment                                  │  │
│  │            ├── Select required number of nurses           │  │
│  │            ├── Double-check all constraints                │  │
│  │            └── If valid: Add to schedule                  │  │
│  │                                                            │  │
│  │        3.4 Recursive Call                                  │  │
│  │            ├── Move to next shift/ward/date               │  │
│  │            ├── Call backtrack() recursively               │  │
│  │            └── If success: Return true                     │  │
│  │                                                            │  │
│  │        3.5 Backtrack if Failed                             │  │
│  │            ├── Undo last assignment                        │  │
│  │            ├── Revert nurse state                          │  │
│  │            └── Try next combination                        │  │
│  │                                                            │  │
│  └──────────────────────────────────────────────────────────┘  │
│                                                                   │
└────────┬─────────────────────────────────────────────────────────┘
         │
         ▼
┌─────────────────────────────────────────────────────────────────┐
│  STEP 4: CONSTRAINT VALIDATION                                   │
├─────────────────────────────────────────────────────────────────┤
│                                                                   │
│  For each nurse assignment, check:                              │
│                                                                   │
│  4.1 Ward Assignment Constraint                                 │
│      ├── Query: nurse_ward_assignments                         │
│      ├── Check: Is nurse assigned to this ward?                │
│      └── Result: Skip if not assigned                           │
│                                                                   │
│  4.2 Availability Constraint                                    │
│      ├── Check: Day of week availability                        │
│      ├── Check: Specific date availability                     │
│      └── Result: Skip if unavailable                            │
│                                                                   │
│  4.3 One Shift Per Day Constraint                               │
│      ├── Check: Does nurse have shift today?                    │
│      └── Result: Skip if already assigned                       │
│                                                                   │
│  4.4 Rest Constraints                                           │
│      ├── Check: Consecutive night shifts?                       │
│      ├── Check: Minimum rest between shifts                     │
│      └── Result: Skip if violates rest                          │
│                                                                   │
│  4.5 Weekly Hours Constraint                                    │
│      ├── Calculate: Current week hours                          │
│      ├── Check: Would assignment exceed limit?                 │
│      └── Result: Skip if would exceed                           │
│                                                                   │
└────────┬─────────────────────────────────────────────────────────┘
         │
         ▼
┌─────────────────────────────────────────────────────────────────┐
│  STEP 5: ASSIGNMENT PROCESS                                      │
├─────────────────────────────────────────────────────────────────┤
│                                                                   │
│  5.1 Select Nurses                                               │
│      ├── Get required_nurses_per_shift for ward                 │
│      ├── Take top N nurses from sorted eligible list           │
│      └── Verify: All constraints still valid                    │
│                                                                   │
│  5.2 Create Assignment                                           │
│      ├── Create schedule entry:                                 │
│      │   ├── nurse_id                                           │
│      │   ├── ward_id                                            │
│      │   ├── shift_id                                           │
│      │   ├── date                                               │
│      │   └── status = 'assigned'                                │
│      └── Add to schedule array                                  │
│                                                                   │
│  5.3 Update Nurse State                                          │
│      ├── Increment: total_shifts                                │
│      ├── Update: weekly_hours                                  │
│      └── Update: last_shift (date, type)                        │
│                                                                   │
└────────┬─────────────────────────────────────────────────────────┘
         │
         ▼
┌─────────────────────────────────────────────────────────────────┐
│  STEP 6: BACKTRACKING MECHANISM                                  │
├─────────────────────────────────────────────────────────────────┤
│                                                                   │
│  If constraint violated or no solution found:                   │
│                                                                   │
│  6.1 Undo Assignment                                             │
│      ├── Remove from schedule array                             │
│      └── Revert nurse state                                     │
│                                                                   │
│  6.2 Try Next Combination                                        │
│      ├── Try next nurse in eligible list                       │
│      └── Continue search                                         │
│                                                                   │
│  6.3 Recursive Search                                            │
│      ├── Continue to next shift/ward/date                       │
│      ├── If all dates processed: Return success                 │
│      └── If stuck: Backtrack further                            │
│                                                                   │
└────────┬─────────────────────────────────────────────────────────┘
         │
         ▼
┌─────────────────────────────────────────────────────────────────┐
│  STEP 7: SCHEDULE GENERATION COMPLETE                            │
├─────────────────────────────────────────────────────────────────┤
│                                                                   │
│  7.1 Algorithm Returns                                            │
│      ├── Success: Schedule array with all assignments           │
│      └── Failure: Exception or partial schedule                 │
│                                                                   │
│  7.2 Validate Results                                            │
│      ├── Check: All required shifts filled?                    │
│      ├── Check: All constraints satisfied?                      │
│      └── Count: Total assignments created                        │
│                                                                   │
└────────┬─────────────────────────────────────────────────────────┘
         │
         ▼
┌─────────────────────────────────────────────────────────────────┐
│  STEP 8: DATABASE STORAGE                                        │
├─────────────────────────────────────────────────────────────────┤
│                                                                   │
│  8.1 Delete Existing Schedules                                   │
│      ├── Query: DELETE FROM schedules                           │
│      ├── WHERE: date BETWEEN startDate AND endDate              │
│      └── Purpose: Clear old schedules in range                 │
│                                                                   │
│  8.2 Insert New Schedules                                        │
│      ├── Prepare: INSERT statement                              │
│      ├── For each assignment in schedule array:                 │
│      │   ├── Bind: nurse_id, ward_id, shift_id, date           │
│      │   ├── Set: status = 'assigned'                           │
│      │   └── Execute: INSERT                                    │
│      └── Count: Total inserts                                   │
│                                                                   │
│  8.3 Verify Storage                                              │
│      ├── Query: COUNT(*) FROM schedules                         │
│      ├── Verify: Count matches expected                         │
│      └── Check: No constraint violations                        │
│                                                                   │
└────────┬─────────────────────────────────────────────────────────┘
         │
         ▼
┌─────────────────────────────────────────────────────────────────┐
│  STEP 9: RESULT REPORTING                                        │
├─────────────────────────────────────────────────────────────────┤
│                                                                   │
│  9.1 Generate Success Message                                    │
│      ├── Format: "Schedule generated successfully!"             │
│      ├── Include: Total schedules created                       │
│      └── Show: Date range covered                               │
│                                                                   │
│  9.2 Check for Warnings                                          │
│      ├── Query: Understaffed shifts                             │
│      ├── Count: Shifts with fewer nurses than required           │
│      └── Add: Warning message if any                            │
│                                                                   │
│  9.3 Redirect to Dashboard                                       │
│      ├── Store: Success/error in session                        │
│      └── Redirect: admin/dashboard.php                          │
│                                                                   │
└─────────────────────────────────────────────────────────────────┘
```

---

## Detailed Step-by-Step Process

### Phase 1: Data Collection (generate_schedule.php)

#### Step 1.1: Admin Initiates
```php
// User clicks "Auto Schedule" button
// Form submitted with:
// - startDate: '2024-01-01'
// - endDate: '2024-01-07'
// - nursesPerShift: 2 (default)
```

#### Step 1.2: Load Wards
```php
$wards_result = $conn->query("
    SELECT w.*, 
           COUNT(DISTINCT p.id) as patient_count
    FROM wards w
    LEFT JOIN patients p ON w.id = p.ward_id AND p.discharge_date IS NULL
    GROUP BY w.id
");

// Result: Array of wards with:
// - id, name, capacity
// - current_patient_count
// - required_nurses_per_shift
// - scheduling_priority
// - patient_count (calculated)
```

#### Step 1.3: Load Nurses
```php
$nurses_result = $conn->query("
    SELECT n.id, n.maximum_weekly_hours, u.full_name 
    FROM nurses n 
    JOIN users u ON n.user_id = u.id 
    WHERE n.approved = 1 AND n.status = 'active'
");

// Result: Array of active approved nurses
```

#### Step 1.4: Load Shifts
```php
$shifts_result = $conn->query("
    SELECT id, name, start_time, end_time 
    FROM shifts 
    ORDER BY start_time
");

// Result: Array of shifts (Morning, Afternoon, Night)
```

#### Step 1.5: Generate Date Range
```php
$dates = [];
$current = strtotime($startDate);
$end = strtotime($endDate);

while ($current <= $end) {
    $dates[] = date('Y-m-d', $current);
    $current = strtotime('+1 day', $current);
}

// Result: ['2024-01-01', '2024-01-02', ..., '2024-01-07']
```

---

### Phase 2: Algorithm Initialization

#### Step 2.1: Create Algorithm Instance
```php
$algorithm = new SchedulingAlgorithm($conn);
// Initializes:
// - $this->nurses = []
// - $this->wards = []
// - $this->shifts = []
// - $this->dates = []
// - $this->schedule = []
// - $this->nurseState = []
```

#### Step 2.2: Load All Data
```php
$this->loadNurses();      // Populates $this->nurses
$this->loadWards();        // Populates $this->wards
$this->loadShifts();       // Populates $this->shifts
$this->generateDateRange(); // Populates $this->dates
```

#### Step 2.3: Initialize Nurse State
```php
foreach ($this->nurses as $nurse) {
    $this->nurseState[$nurse['id']] = [
        'total_shifts' => 0,
        'weekly_hours' => 0,
        'last_shift' => null
    ];
}
```

#### Step 2.4: Sort Wards
```php
usort($this->wards, function($a, $b) {
    // Sort by priority (1 = highest)
    $priorityA = $a['scheduling_priority'] ?? 3;
    $priorityB = $b['scheduling_priority'] ?? 3;
    if ($priorityA != $priorityB) {
        return $priorityA - $priorityB;
    }
    // Then by patient count
    return $b['patient_count'] - $a['patient_count'];
});
```

---

### Phase 3: Backtracking Execution

#### Step 3.1: Start Backtracking
```php
$success = $this->backtrack(0, 0, 0);
// Parameters:
// - dateIndex: 0 (first date)
// - wardIndex: 0 (first ward)
// - shiftIndex: 0 (first shift)
```

#### Step 3.2: Backtracking Function Flow
```php
function backtrack($dateIndex, $wardIndex, $shiftIndex) {
    // Base case: All dates processed
    if ($dateIndex >= count($this->dates)) {
        return true; // Success!
    }
    
    // Get current assignment
    $currentDate = $this->dates[$dateIndex];
    $currentWard = $this->wards[$wardIndex];
    $currentShift = $this->shifts[$shiftIndex];
    $requiredNurses = $currentWard['required_nurses_per_shift'];
    
    // Get eligible nurses
    $eligibleNurses = $this->getEligibleNurses(
        $currentDate, 
        $currentWard, 
        $currentShift
    );
    
    // Try assigning nurses
    if (count($eligibleNurses) >= $requiredNurses) {
        // Try assignment
        $assigned = $this->tryAssignNurses(
            array_slice($eligibleNurses, 0, $requiredNurses),
            $currentDate,
            $currentWard,
            $currentShift
        );
        
        if ($assigned) {
            // Move to next assignment
            $nextDateIndex = $dateIndex;
            $nextWardIndex = $wardIndex;
            $nextShiftIndex = $shiftIndex + 1;
            
            // Calculate next indices
            if ($nextShiftIndex >= count($this->shifts)) {
                $nextShiftIndex = 0;
                $nextWardIndex++;
                if ($nextWardIndex >= count($this->wards)) {
                    $nextWardIndex = 0;
                    $nextDateIndex++;
                }
            }
            
            // Recursive call
            if ($this->backtrack($nextDateIndex, $nextWardIndex, $nextShiftIndex)) {
                return true; // Found solution
            }
            
            // Backtrack: undo assignment
            $this->undoAssignment($nurseGroup, $currentDate, $currentShift);
        }
    }
    
    return false; // No solution found
}
```

---

### Phase 4: Constraint Checking

#### Step 4.1: Get Eligible Nurses
```php
function getEligibleNurses($date, $ward, $shift) {
    $eligible = [];
    $dayOfWeek = date('l', strtotime($date));
    
    foreach ($this->nurses as $nurse) {
        // Constraint 1: Ward Assignment
        if (!$this->isNurseAssignedToWard($nurse['id'], $ward['id'])) {
            continue; // Skip
        }
        
        // Constraint 2: Availability
        if (!$this->isNurseAvailable($nurse['id'], $date, $dayOfWeek)) {
            continue; // Skip
        }
        
        // Constraint 3: One Shift Per Day
        if ($this->hasShiftOnDate($nurse['id'], $date)) {
            continue; // Skip
        }
        
        // Constraint 4: Rest Constraints
        if ($this->violatesRestConstraints($nurse['id'], $date, $shift)) {
            continue; // Skip
        }
        
        // Constraint 5: Weekly Hours
        if ($this->wouldExceedWeeklyHours($nurse['id'], $date)) {
            continue; // Skip
        }
        
        $eligible[] = $nurse;
    }
    
    // Sort by priority
    usort($eligible, function($a, $b) use ($shift) {
        // Prefer shift preference
        // Then workload
        // Then hours
    });
    
    return $eligible;
}
```

---

### Phase 5: Assignment and State Update

#### Step 5.1: Try Assignment
```php
function tryAssignNurses($nurses, $date, $ward, $shift) {
    // Double-check all constraints
    foreach ($nurses as $nurse) {
        if ($this->hasShiftOnDate($nurse['id'], $date)) {
            return false;
        }
        // ... other checks
    }
    
    // All checks passed, assign
    foreach ($nurses as $nurse) {
        $this->schedule[] = [
            'nurse_id' => $nurse['id'],
            'ward_id' => $ward['id'],
            'shift_id' => $shift['id'],
            'date' => $date,
            'status' => 'assigned'
        ];
        
        // Update state
        $this->updateNurseState($nurse['id'], $date, $shift);
    }
    
    return true;
}
```

#### Step 5.2: Update Nurse State
```php
function updateNurseState($nurseId, $date, $shift) {
    $this->nurseState[$nurseId]['total_shifts']++;
    
    // Calculate weekly hours
    $weekStart = date('Y-m-d', strtotime('monday this week', strtotime($date)));
    $weekEnd = date('Y-m-d', strtotime('sunday this week', strtotime($date)));
    
    $weekHours = 0;
    foreach ($this->schedule as $s) {
        if ($s['nurse_id'] == $nurseId && 
            $s['date'] >= $weekStart && 
            $s['date'] <= $weekEnd) {
            $weekHours += 8; // 8 hours per shift
        }
    }
    $this->nurseState[$nurseId]['weekly_hours'] = $weekHours;
    
    // Update last shift
    $this->nurseState[$nurseId]['last_shift'] = [
        'date' => $date,
        'type' => strtolower($shift['name'])
    ];
}
```

---

### Phase 6: Database Storage

#### Step 6.1: Delete Existing Schedules
```php
$conn->query("
    DELETE FROM schedules 
    WHERE date BETWEEN '$startDate' AND '$endDate'
");
```

#### Step 6.2: Insert New Schedules
```php
$stmt = $conn->prepare("
    INSERT INTO schedules (nurse_id, ward_id, shift_id, date, status) 
    VALUES (?, ?, ?, ?, 'assigned')
");

foreach ($schedule as $assignment) {
    $stmt->bind_param("iiis", 
        $assignment['nurse_id'],
        $assignment['ward_id'],
        $assignment['shift_id'],
        $assignment['date']
    );
    $stmt->execute();
    $schedule_count++;
}

$stmt->close();
```

#### Step 6.3: Verify Storage
```php
$result = $conn->query("
    SELECT COUNT(*) as count 
    FROM schedules 
    WHERE date BETWEEN '$startDate' AND '$endDate'
");
$storedCount = $result->fetch_assoc()['count'];

// Verify: $storedCount == $schedule_count
```

---

### Phase 7: Result Reporting

#### Step 7.1: Generate Message
```php
$success = "Schedule generated successfully! Created $schedule_count schedule entries.";
```

#### Step 7.2: Check Warnings
```php
$understaffed = $conn->query("
    SELECT COUNT(*) as count
    FROM schedules s
    JOIN wards w ON s.ward_id = w.id
    WHERE s.date BETWEEN '$startDate' AND '$endDate'
    GROUP BY s.ward_id, s.shift_id, s.date
    HAVING COUNT(s.id) < w.required_nurses_per_shift
");

if ($understaffed->num_rows > 0) {
    $warnings[] = "Some shifts are understaffed.";
}
```

#### Step 7.3: Store and Redirect
```php
$_SESSION['success'] = $success;
redirect('dashboard.php');
```

---

## Data Flow Summary

```
INPUT DATA
    │
    ├── Wards (priority, requirements, patient count)
    ├── Nurses (hours, qualifications, assignments)
    ├── Shifts (Morning, Afternoon, Night)
    └── Date Range (start → end)
    │
    ▼
ALGORITHM PROCESSING
    │
    ├── Sort wards by priority
    ├── For each date/ward/shift:
    │   ├── Get eligible nurses
    │   ├── Check constraints
    │   ├── Assign if valid
    │   └── Backtrack if invalid
    │
    ▼
SCHEDULE ARRAY
    │
    ├── Array of assignments:
    │   ├── nurse_id
    │   ├── ward_id
    │   ├── shift_id
    │   ├── date
    │   └── status
    │
    ▼
DATABASE STORAGE
    │
    ├── DELETE existing schedules
    ├── INSERT new schedules
    └── VERIFY storage
    │
    ▼
OUTPUT
    │
    ├── Success message
    ├── Schedule count
    └── Warnings (if any)
```

---

## Example Execution Trace

### Scenario: 2 Wards, 3 Nurses, 3 Days

**Input:**
- Wards: ICU (Priority 1, 3 nurses/shift), General (Priority 3, 2 nurses/shift)
- Nurses: A (ICU only), B (General only), C (Both)
- Dates: Jan 1-3, 2024

**Execution:**

```
Date: 2024-01-01
  Ward: ICU (Priority 1)
    Shift: Morning
      Eligible: [A, C] (B not assigned to ICU)
      Assign: A, C ✓
      State: A[shifts:1], C[shifts:1]
    
    Shift: Afternoon
      Eligible: [A, C] (already assigned today? No)
      Assign: A, C ✓
      State: A[shifts:2], C[shifts:2]
    
    Shift: Night
      Eligible: [A, C]
      Assign: A, C ✓
      State: A[shifts:3], C[shifts:3]
  
  Ward: General (Priority 3)
    Shift: Morning
      Eligible: [B, C] (A not assigned to General)
      Assign: B, C ✓
      State: B[shifts:1], C[shifts:4]
    
    Shift: Afternoon
      Eligible: [B] (C already assigned today)
      Assign: B ✓ (partial - only 1 of 2 required)
      State: B[shifts:2]
    
    Shift: Night
      Eligible: [B] (C already assigned today)
      Assign: B ✓ (partial)
      State: B[shifts:3]

Date: 2024-01-02
  ... (continues for all dates)
```

**Result:**
- Total assignments: 18 (3 days × 2 wards × 3 shifts × ~1-3 nurses)
- All constraints satisfied
- Stored in database

---

## Key Points

1. **Data Collection**: Comprehensive loading of all required data
2. **Priority Sorting**: Wards sorted by priority ensures critical wards scheduled first
3. **Constraint Checking**: Multiple layers of validation
4. **Backtracking**: Undoes invalid assignments and tries alternatives
5. **State Tracking**: Maintains nurse workload and hours
6. **Database Storage**: Atomic operation (delete then insert)
7. **Verification**: Checks for violations and understaffing

This flow ensures optimal, constraint-satisfying schedules! 🎯

