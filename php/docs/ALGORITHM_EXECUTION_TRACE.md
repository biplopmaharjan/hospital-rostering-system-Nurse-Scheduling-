# Backtracking Algorithm Execution Trace

## Detailed Step-by-Step Execution Example

### Scenario Setup
- **Wards**: ICU (Priority 1, 3 nurses/shift), General (Priority 3, 2 nurses/shift)
- **Nurses**: A (ICU only, 40h), B (General only, 40h), C (Both, 30h)
- **Shifts**: Morning, Afternoon, Night
- **Date Range**: 2024-01-01 to 2024-01-03 (3 days)

---

## Execution Trace

### Initialization

```
Step 0: Initialize
├── Wards: [ICU (priority:1), General (priority:3)]
├── Nurses: [A, B, C]
├── Shifts: [Morning, Afternoon, Night]
├── Dates: ['2024-01-01', '2024-01-02', '2024-01-03']
└── Schedule: []
```

---

### Day 1: 2024-01-01 (Monday)

#### ICU - Morning Shift

```
backtrack(0, 0, 0) // dateIndex=0, wardIndex=0, shiftIndex=0
│
├── Current: Date=2024-01-01, Ward=ICU, Shift=Morning
│
├── Get Eligible Nurses:
│   ├── Nurse A: 
│   │   ├── Ward assignment? ✓ (assigned to ICU)
│   │   ├── Available? ✓ (Monday available)
│   │   ├── Has shift today? ✗ (no)
│   │   ├── Rest constraints? ✓ (no consecutive nights)
│   │   └── Weekly hours? ✓ (0/40)
│   │   Result: ELIGIBLE
│   │
│   ├── Nurse B:
│   │   ├── Ward assignment? ✗ (not assigned to ICU)
│   │   Result: NOT ELIGIBLE
│   │
│   └── Nurse C:
│       ├── Ward assignment? ✓ (assigned to ICU)
│       ├── Available? ✓ (Monday available)
│       ├── Has shift today? ✗ (no)
│       ├── Rest constraints? ✓
│       └── Weekly hours? ✓ (0/30)
│       Result: ELIGIBLE
│
├── Eligible: [A, C]
├── Required: 3 nurses
├── Available: 2 nurses
│
├── Sort by Priority:
│   ├── Nurse A: Has Morning preference → Priority 1
│   └── Nurse C: No preference → Priority 2
│   Sorted: [A, C]
│
├── Try Assignment:
│   ├── Assign: [A, C] (2 of 3 required - partial)
│   ├── Schedule: [
│   │     {nurse: A, ward: ICU, shift: Morning, date: 2024-01-01},
│   │     {nurse: C, ward: ICU, shift: Morning, date: 2024-01-01}
│   │   ]
│   └── State: {
│         A: {shifts: 1, hours: 8, last: {date: 2024-01-01, type: morning}},
│         C: {shifts: 1, hours: 8, last: {date: 2024-01-01, type: morning}}
│       }
│
└── Recursive Call: backtrack(0, 0, 1) // Next shift
```

#### ICU - Afternoon Shift

```
backtrack(0, 0, 1) // dateIndex=0, wardIndex=0, shiftIndex=1
│
├── Current: Date=2024-01-01, Ward=ICU, Shift=Afternoon
│
├── Get Eligible Nurses:
│   ├── Nurse A:
│   │   ├── Has shift today? ✓ (Morning assigned)
│   │   Result: NOT ELIGIBLE (one shift per day)
│   │
│   └── Nurse C:
│       ├── Has shift today? ✓ (Morning assigned)
│       Result: NOT ELIGIBLE
│
├── Eligible: [] (empty!)
├── Required: 3 nurses
│
├── Problem: No eligible nurses
│
└── Backtrack: Return false
    │
    └── Parent call (Morning) receives false
        │
        └── Undo Morning assignment
            ├── Remove A, C from schedule
            └── Revert state
```

**Backtracking occurs** - No solution with current assignment

#### ICU - Morning Shift (Retry)

```
backtrack(0, 0, 0) // Retry
│
├── Try different approach:
│   └── Assign only 1 nurse (if partial allowed)
│       OR
│   └── Try different nurse combination
│
└── Continue...
```

#### General - Morning Shift

```
backtrack(0, 1, 0) // dateIndex=0, wardIndex=1, shiftIndex=0
│
├── Current: Date=2024-01-01, Ward=General, Shift=Morning
│
├── Get Eligible Nurses:
│   ├── Nurse A: ✗ (not assigned to General)
│   ├── Nurse B: ✓ (assigned to General, available)
│   └── Nurse C: ✓ (assigned to General, available)
│
├── Eligible: [B, C]
├── Required: 2 nurses
├── Available: 2 nurses ✓
│
├── Sort: [B, C] (both equal priority)
│
├── Assign: [B, C]
│   ├── Schedule: [
│   │     {nurse: B, ward: General, shift: Morning, date: 2024-01-01},
│   │     {nurse: C, ward: General, shift: Morning, date: 2024-01-01}
│   │   ]
│   └── State: {
│         B: {shifts: 1, hours: 8},
│         C: {shifts: 2, hours: 16} // Already had ICU shift
│       }
│
└── Continue...
```

---

### Complete Execution Path

```
backtrack(0,0,0) → ICU Morning
    ├── Assign A, C
    └── backtrack(0,0,1) → ICU Afternoon
        ├── No eligible (A, C already assigned today)
        └── Backtrack: Undo Morning assignment
    
backtrack(0,1,0) → General Morning
    ├── Assign B, C
    └── backtrack(0,1,1) → General Afternoon
        ├── Eligible: [B] (C already assigned)
        ├── Assign B (partial: 1 of 2)
        └── Continue...
    
... (continues for all shifts/wards/dates)
```

---

## Key Backtracking Moments

### Moment 1: Constraint Violation
```
Situation: ICU Afternoon needs 3 nurses, but only 2 available
           (A and C already assigned to Morning)

Action: Backtrack
├── Undo: Morning assignment
├── Try: Different combination
└── Continue: Search for valid solution
```

### Moment 2: Partial Staffing
```
Situation: General Afternoon needs 2 nurses, only 1 available
           (C already assigned to Morning)

Action: Accept partial
├── Assign: 1 nurse (B)
├── Continue: Next assignment
└── Note: Will show as understaffed in results
```

### Moment 3: Weekly Hours Limit
```
Situation: Nurse C has 32 hours this week, max is 30
           Next shift would add 8 hours = 40 total

Action: Skip nurse
├── Check: Would exceed limit
├── Result: NOT ELIGIBLE
└── Continue: Try other nurses
```

---

## Final Schedule Array

After complete execution:

```php
[
    // Day 1
    {nurse_id: 1, ward_id: 1, shift_id: 1, date: '2024-01-01'}, // A - ICU Morning
    {nurse_id: 3, ward_id: 1, shift_id: 1, date: '2024-01-01'}, // C - ICU Morning
    {nurse_id: 2, ward_id: 2, shift_id: 1, date: '2024-01-01'}, // B - General Morning
    {nurse_id: 3, ward_id: 2, shift_id: 1, date: '2024-01-01'}, // C - General Morning
    {nurse_id: 1, ward_id: 1, shift_id: 2, date: '2024-01-01'}, // A - ICU Afternoon
    {nurse_id: 2, ward_id: 2, shift_id: 2, date: '2024-01-01'}, // B - General Afternoon
    // ... (continues for all shifts)
    
    // Day 2
    // ... (similar pattern)
    
    // Day 3
    // ... (similar pattern)
]

Total: ~18 assignments (3 days × 2 wards × 3 shifts × ~1-2 nurses)
```

---

## Database Storage Process

```
Schedule Array (18 entries)
    │
    ├── DELETE existing schedules
    │   WHERE date BETWEEN '2024-01-01' AND '2024-01-03'
    │   Result: 0 rows deleted (or old ones removed)
    │
    ├── INSERT new schedules
    │   For each of 18 entries:
    │   ├── Prepare: INSERT INTO schedules VALUES (?, ?, ?, ?, 'assigned')
    │   ├── Bind: nurse_id, ward_id, shift_id, date
    │   └── Execute
    │
    └── Verify
        SELECT COUNT(*) FROM schedules
        WHERE date BETWEEN '2024-01-01' AND '2024-01-03'
        Result: 18 ✓
```

---

## Success Indicators

✅ **Algorithm Working If:**
1. Schedule array populated
2. All hard constraints satisfied
3. Priority wards scheduled first
4. No double shifts
5. No hours exceeded
6. Database storage successful
7. Count matches expected

This trace shows exactly how the backtracking algorithm processes each assignment! 🎯

