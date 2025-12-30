# Automatic Nurse Scheduling Workflow

## Complete Workflow Diagram

```
┌─────────────────────────────────────────────────────────────┐
│         AUTOMATIC NURSE SCHEDULING WORKFLOW                  │
└─────────────────────────────────────────────────────────────┘

ADMIN ACTION
    ↓
Click "Auto Schedule" Button
    ↓
┌─────────────────────────────────────┐
│  Schedule Generation Modal          │
│  - Start Date                       │
│  - End Date                         │
│  - Nurses Per Shift (default: 2)   │
└──────────────┬──────────────────────┘
               │
               ▼
┌─────────────────────────────────────┐
│  BACKTRACKING ALGORITHM              │
├─────────────────────────────────────┤
│                                      │
│  1. LOAD DATA                        │
│     ├── Nurses (approved, active)   │
│     ├── Wards (sorted by priority)  │
│     ├── Shifts (Morning/Afternoon/Night)│
│     └── Date Range                  │
│                                      │
│  2. INITIALIZE                       │
│     ├── Nurse state tracking        │
│     ├── Schedule array              │
│     └── Constraint tracking         │
│                                      │
│  3. BACKTRACKING LOOP                │
│     For each date:                  │
│       For each ward (priority):     │
│         For each shift:             │
│           ├── Get eligible nurses   │
│           ├── Try assignment        │
│           ├── Check constraints     │
│           ├── If valid: Continue    │
│           └── If invalid: Backtrack │
│                                      │
│  4. CONSTRAINT CHECKS                │
│     ├── Ward assignment ✓           │
│     ├── Availability ✓               │
│     ├── One shift/day ✓              │
│     ├── Rest constraints ✓           │
│     └── Weekly hours ✓               │
│                                      │
│  5. SAVE SCHEDULE                    │
│     └── Insert into database         │
│                                      │
└──────────────┬──────────────────────┘
               │
               ▼
┌─────────────────────────────────────┐
│  RESULT                              │
│  - Success message                   │
│  - Schedule count                    │
│  - Warnings (if any)                 │
└─────────────────────────────────────┘
```

## Step-by-Step Process

### Step 1: Admin Initiates Scheduling

1. Admin logs in
2. Navigates to Dashboard
3. Clicks **"Auto Schedule"** button
4. Modal opens with form

### Step 2: Configure Schedule Parameters

1. **Select Start Date**: First day of schedule period
2. **Select End Date**: Last day of schedule period
3. **Nurses Per Shift**: Default value (ward-specific takes precedence)
4. Click **"Generate Schedule"**

### Step 3: Algorithm Execution

#### 3.1 Data Loading
- Loads all approved active nurses
- Loads all wards (sorted by priority + patient count)
- Loads all shift templates
- Generates date range array

#### 3.2 Initialization
- Creates nurse state tracking structure
- Initializes schedule array
- Sets backtracking limits

#### 3.3 Backtracking Process

For each date in range:
1. **Sort Wards**: By priority (1 = highest), then patient count
2. **For Each Ward**:
   - Get required nurses per shift
   - **For Each Shift**:
     - Get eligible nurses (filter by constraints)
     - Sort by priority (preference, workload, hours)
     - Try assigning nurses
     - Check all constraints
     - If valid: Save and continue
     - If invalid: Backtrack and try next combination

#### 3.4 Constraint Validation

For each nurse assignment, checks:

1. **Ward Assignment**: 
   ```php
   Is nurse assigned to this ward? → Check nurse_ward_assignments
   ```

2. **Availability**:
   ```php
   Is nurse available on this day? → Check availability table
   ```

3. **One Shift Per Day**:
   ```php
   Does nurse already have shift today? → Check schedule array
   ```

4. **Rest Constraints**:
   ```php
   Would this be consecutive night shift? → Check last shift type
   ```

5. **Weekly Hours**:
   ```php
   Would this exceed weekly limit? → Calculate current week hours
   ```

### Step 4: Backtracking When Constraints Violated

When a constraint is violated:

1. **Undo Assignment**: Remove from schedule array
2. **Revert State**: Update nurse state tracking
3. **Try Next**: Attempt next nurse combination
4. **Continue**: Proceed with search

### Step 5: Save Results

1. **Insert Schedules**: Save all valid assignments to database
2. **Check Understaffing**: Identify any shifts with fewer nurses than required
3. **Generate Report**: Success message with count and warnings

## Constraint Priority

### Hard Constraints (Must Satisfy)
1. ✅ Ward assignment (nurse must be eligible)
2. ✅ Availability (nurse must be available)
3. ✅ One shift per day
4. ✅ Weekly hours limit
5. ✅ No consecutive night shifts

### Soft Constraints (Optimize)
1. ⭐ Shift preferences (prioritized but not required)
2. ⭐ Workload balance (even distribution)
3. ⭐ Ward priority (higher priority first)

## Example Scenario

### Input
- **Date Range**: Jan 1-7, 2024
- **Wards**: ICU (Priority 1), General (Priority 3)
- **Nurses**: 10 active nurses
- **Shifts**: Morning, Afternoon, Night

### Process

**Day 1 (Jan 1) - ICU - Morning**
- Eligible nurses: 8 (2 not assigned to ICU)
- Try: Nurse A, Nurse B
- Check: ✓ All constraints satisfied
- Assign: ✓ Saved

**Day 1 (Jan 1) - ICU - Afternoon**
- Eligible nurses: 6 (2 already assigned today)
- Try: Nurse C, Nurse D
- Check: Nurse C exceeds weekly hours ✗
- Backtrack: Try Nurse E instead
- Try: Nurse E, Nurse D
- Check: ✓ All constraints satisfied
- Assign: ✓ Saved

**Day 1 (Jan 1) - ICU - Night**
- Eligible nurses: 4
- Try: Nurse F, Nurse G
- Check: Nurse F worked night yesterday ✗
- Backtrack: Try Nurse H instead
- Try: Nurse H, Nurse G
- Check: ✓ All constraints satisfied
- Assign: ✓ Saved

**Continue for all dates/wards/shifts...**

### Output
- **Total Assignments**: 126 (7 days × 2 wards × 3 shifts × 3 nurses)
- **Status**: Success
- **Warnings**: None

## Algorithm Benefits

### 1. Optimal Solutions
- Finds best possible assignment
- Satisfies all hard constraints
- Optimizes soft constraints

### 2. Flexibility
- Handles complex constraints
- Adapts to different scenarios
- Allows partial staffing if needed

### 3. Fairness
- Distributes workload evenly
- Respects nurse preferences
- Considers all constraints

### 4. Efficiency
- Backtracking prevents invalid states
- Early termination when solution found
- Maximum iteration limit prevents infinite loops

## Monitoring & Review

### After Generation

1. **Check Success Message**: Confirms generation
2. **Review Schedule**: View in "View Schedules" page
3. **Check Warnings**: Address understaffed shifts
4. **Verify Constraints**: Ensure all met
5. **Adjust if Needed**: Regenerate or manual edits

### Common Issues

**Understaffed Shifts**:
- Cause: Not enough eligible nurses
- Solution: Assign more nurses to wards, adjust constraints

**Generation Fails**:
- Cause: Too many constraints, not enough nurses
- Solution: Reduce date range, simplify constraints

**Long Generation Time**:
- Cause: Large date range, many constraints
- Solution: Generate weekly, optimize constraints

## Best Practices

1. **Generate Weekly**: Easier to manage and adjust
2. **Review Before Finalizing**: Check for issues
3. **Set Realistic Constraints**: Don't over-constrain
4. **Monitor Weekly Hours**: Ensure nurses not overloaded
5. **Update Regularly**: Regenerate as conditions change

The backtracking algorithm ensures optimal, constraint-satisfying schedules!

