# Backtracking Algorithm Usage in the System

This document shows **exactly where** the backtracking algorithm is implemented and used throughout the system.

---

## 📍 **Main Implementation File**

### **`php/includes/scheduling_algorithm.php`**
**This is the core backtracking algorithm implementation.**

#### Key Components:

1. **Class Definition** (Line 15)
   ```php
   class SchedulingAlgorithm {
       private $conn;
       private $nurses;
       private $wards;
       private $shifts;
       private $dates;
       private $schedule;
       private $nurseState;
       private $constraints;
       private $backtrackCount;
       private $maxBacktracks;
   ```

2. **Main Entry Point** (Line 38)
   ```php
   public function generateSchedule($startDate, $endDate) {
       // Loads data, initializes state, then calls backtrack()
       // ...
       $success = $this->backtrack(0, 0, 0);
       // ...
   }
   ```

3. **Core Backtracking Function** (Line 86)
   ```php
   private function backtrack($dateIndex, $wardIndex, $shiftIndex) {
       // This is the recursive backtracking function
       // Tries assignments, recursively explores, backtracks on failure
   }
   ```

4. **Backtracking Mechanism** (Line 136-137)
   ```php
   // Backtrack: undo this assignment
   $this->undoAssignment($nurseGroup, $currentDate, $currentShift);
   ```

5. **Fallback Greedy Algorithm** (Line 563)
   ```php
   private function generateGreedySchedule() {
       // Used if backtracking fails completely
   }
   ```

---

## 📍 **Where It's Called/Used**

### **1. Admin Schedule Generation Page**
**File:** `php/admin/generate_schedule.php`

**Lines 4, 61-62:**
```php
require_once '../includes/scheduling_algorithm.php';

// Inside POST handler:
$algorithm = new SchedulingAlgorithm($conn);
$schedule = $algorithm->generateSchedule($startDate, $endDate);
```

**Flow:**
1. Admin submits form with date range
2. System validates prerequisites (nurses, wards, shifts exist)
3. **Creates SchedulingAlgorithm instance**
4. **Calls `generateSchedule()` which triggers backtracking**
5. Saves generated schedule to database
6. Redirects to schedules view

---

### **2. Test/Development Page**
**File:** `php/admin/test_scheduling.php`

**Lines 8, 49-50:**
```php
require_once '../includes/scheduling_algorithm.php';

$algorithm = new SchedulingAlgorithm($conn);
$schedule = $algorithm->generateSchedule($startDate, $endDate);
```

**Purpose:** Testing and verification of the backtracking algorithm

---

## 🔄 **Complete Execution Flow**

```
┌─────────────────────────────────────────────────────────────┐
│ 1. ADMIN ACCESSES: php/admin/generate_schedule.php         │
└───────────────────────┬─────────────────────────────────────┘
                        │
                        ▼
┌─────────────────────────────────────────────────────────────┐
│ 2. ADMIN SUBMITS FORM (start date, end date)               │
└───────────────────────┬─────────────────────────────────────┘
                        │
                        ▼
┌─────────────────────────────────────────────────────────────┐
│ 3. SYSTEM VALIDATES:                                         │
│    - Nurses exist and are active                            │
│    - Wards exist                                            │
│    - Shifts exist                                           │
│    - Nurses are assigned to wards                           │
└───────────────────────┬─────────────────────────────────────┘
                        │
                        ▼
┌─────────────────────────────────────────────────────────────┐
│ 4. CREATES ALGORITHM INSTANCE:                              │
│    $algorithm = new SchedulingAlgorithm($conn);             │
└───────────────────────┬─────────────────────────────────────┘
                        │
                        ▼
┌─────────────────────────────────────────────────────────────┐
│ 5. CALLS: $algorithm->generateSchedule($start, $end)       │
│    ┌───────────────────────────────────────────────────┐   │
│    │ Inside generateSchedule():                        │   │
│    │  - Loads nurses, wards, shifts                    │   │
│    │  - Generates date range                           │   │
│    │  - Initializes nurse state tracking              │   │
│    │  - Sorts wards by priority                        │   │
│    │  - STARTS BACKTRACKING:                           │   │
│    │    $this->backtrack(0, 0, 0)                      │   │
│    └───────────────────────────────────────────────────┘   │
└───────────────────────┬─────────────────────────────────────┘
                        │
                        ▼
┌─────────────────────────────────────────────────────────────┐
│ 6. BACKTRACKING RECURSIVE FUNCTION:                         │
│    ┌───────────────────────────────────────────────────┐   │
│    │ backtrack($dateIndex, $wardIndex, $shiftIndex)   │   │
│    │                                                    │   │
│    │ For each date/ward/shift combination:              │   │
│    │  1. Get eligible nurses                           │   │
│    │  2. Generate nurse combinations                   │   │
│    │  3. Try assigning nurses                          │   │
│    │  4. If valid:                                     │   │
│    │     - Recursively call backtrack() for next       │   │
│    │     - If successful: return true                   │   │
│    │  5. If invalid:                                    │   │
│    │     - UNDO assignment (backtrack)                 │   │
│    │     - Try next combination                        │   │
│    └───────────────────────────────────────────────────┘   │
└───────────────────────┬─────────────────────────────────────┘
                        │
                        ▼
┌─────────────────────────────────────────────────────────────┐
│ 7. IF BACKTRACKING FAILS:                                   │
│    - Falls back to greedy algorithm                        │
│    - Generates partial schedule                            │
└───────────────────────┬─────────────────────────────────────┘
                        │
                        ▼
┌─────────────────────────────────────────────────────────────┐
│ 8. RETURNS SCHEDULE ARRAY:                                  │
│    [                                                        │
│      ['nurse_id' => 1, 'ward_id' => 2, ...],              │
│      ['nurse_id' => 3, 'ward_id' => 1, ...],              │
│      ...                                                    │
│    ]                                                        │
└───────────────────────┬─────────────────────────────────────┘
                        │
                        ▼
┌─────────────────────────────────────────────────────────────┐
│ 9. SAVES TO DATABASE:                                       │
│    INSERT INTO schedules (nurse_id, ward_id, ...)          │
└───────────────────────┬─────────────────────────────────────┘
                        │
                        ▼
┌─────────────────────────────────────────────────────────────┐
│ 10. REDIRECTS TO: schedules.php (view generated schedule)   │
└─────────────────────────────────────────────────────────────┘
```

---

## 🔍 **Key Backtracking Functions**

### **In `scheduling_algorithm.php`:**

| Function | Line | Purpose |
|----------|------|---------|
| `generateSchedule()` | 38 | Main entry point, calls backtrack() |
| `backtrack()` | 86 | **Core recursive backtracking function** |
| `getEligibleNurses()` | 173 | Filters nurses based on constraints |
| `generateCombinations()` | 237 | Creates nurse combinations to try |
| `tryAssignNurses()` | 250 | Attempts assignment, checks constraints |
| `undoAssignment()` | 286 | **Undoes assignment when backtracking** |
| `revertNurseState()` | 450 | Reverts nurse state after backtrack |
| `generateGreedySchedule()` | 563 | Fallback if backtracking fails |

---

## 📊 **Backtracking Constraints Enforced**

The algorithm enforces these constraints (checked in `getEligibleNurses()` and `tryAssignNurses()`):

1. **Ward Assignment** (Line 179)
   - Nurse must be assigned to the ward

2. **Availability** (Line 184)
   - Nurse must be available on that day/day-of-week

3. **One Shift Per Day** (Line 189)
   - Nurse cannot have multiple shifts on same day

4. **Rest Constraints** (Line 194)
   - No consecutive night shifts
   - Minimum rest between shifts

5. **Weekly Hours Limit** (Line 199)
   - Cannot exceed maximum weekly hours

6. **Ward Priority** (Line 49-59)
   - Higher priority wards scheduled first

7. **Required Nurses Per Shift** (Line 101)
   - Each ward requires specific number of nurses per shift

---

## 🎯 **How to Trigger Backtracking**

### **Method 1: Admin Panel**
1. Login as admin
2. Go to: `http://localhost/hospital%20staff%20rostering%20system/php/admin/generate_schedule.php`
3. Select date range
4. Click "Generate Schedule"
5. **Backtracking algorithm runs automatically**

### **Method 2: Test Page**
1. Go to: `http://localhost/hospital%20staff%20rostering%20system/php/admin/test_scheduling.php`
2. Enter dates and click "Test Algorithm"
3. **Backtracking algorithm runs and shows results**

---

## 📝 **Code Snippets**

### **Creating and Using the Algorithm:**

```php
// 1. Include the file
require_once '../includes/scheduling_algorithm.php';

// 2. Get database connection
$conn = getDBConnection();

// 3. Create algorithm instance
$algorithm = new SchedulingAlgorithm($conn);

// 4. Generate schedule (triggers backtracking)
$schedule = $algorithm->generateSchedule('2024-01-01', '2024-01-31');

// 5. Use the schedule
foreach ($schedule as $assignment) {
    // Save to database, display, etc.
}
```

---

## 🔗 **Related Files**

| File | Purpose |
|------|---------|
| `php/includes/scheduling_algorithm.php` | **Main algorithm implementation** |
| `php/admin/generate_schedule.php` | **Primary usage point** |
| `php/admin/test_scheduling.php` | Testing/verification |
| `php/admin/SCHEDULING_ALGORITHM_GUIDE.md` | Documentation |
| `php/admin/SCHEDULING_WORKFLOW.md` | Workflow documentation |
| `php/admin/ALGORITHM_EXECUTION_TRACE.md` | Execution trace examples |

---

## ✅ **Summary**

**The backtracking algorithm is used in:**

1. ✅ **`php/includes/scheduling_algorithm.php`** - Implementation
2. ✅ **`php/admin/generate_schedule.php`** - Primary usage (admin schedule generation)
3. ✅ **`php/admin/test_scheduling.php`** - Testing/development

**The algorithm is triggered when:**
- Admin generates a schedule via the admin panel
- Test page is used to verify algorithm functionality

**The backtracking happens inside:**
- `SchedulingAlgorithm::backtrack()` method (recursive function)
- Called from `SchedulingAlgorithm::generateSchedule()`

---

**🎯 Main Entry Point:** `php/admin/generate_schedule.php` (Line 61-62)  
**🔧 Core Algorithm:** `php/includes/scheduling_algorithm.php` (Line 86 - `backtrack()` function)

