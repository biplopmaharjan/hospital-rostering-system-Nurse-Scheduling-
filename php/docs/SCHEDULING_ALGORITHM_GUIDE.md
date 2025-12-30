# Automatic Nurse Scheduling - Backtracking Algorithm Guide

## Overview

The system uses a **backtracking algorithm** to automatically generate optimal nurse schedules that satisfy all constraints while prioritizing wards with higher patient loads.

## Algorithm Workflow

```
┌─────────────────────────────────────────────────────────────┐
│           BACKTRACKING SCHEDULING ALGORITHM                  │
└─────────────────────────────────────────────────────────────┘

1. INITIALIZATION
   ├── Load nurses (approved, active)
   ├── Load wards (sorted by priority + patient count)
   ├── Load shifts (Morning, Afternoon, Night)
   ├── Generate date range
   └── Initialize nurse state tracking

2. BACKTRACKING PROCESS
   ├── For each date in range:
   │   ├── For each ward (priority order):
   │   │   ├── For each shift:
   │   │   │   ├── Get eligible nurses
   │   │   │   ├── Try assigning nurses
   │   │   │   ├── Check constraints
   │   │   │   ├── If valid: Continue to next
   │   │   │   └── If invalid: Backtrack
   │   │   └──
   │   └──
   └──

3. CONSTRAINT CHECKING
   ├── Ward Assignment (nurse must be eligible)
   ├── Availability (day of week, specific dates)
   ├── One shift per day
   ├── Rest constraints (no consecutive nights)
   ├── Weekly hours limit
   └── Shift preferences (prioritized)

4. BACKTRACKING
   ├── If constraint violated:
   │   ├── Undo last assignment
   │   ├── Try next combination
   │   └── Continue searching
   └── If all combinations fail:
       └── Allow partial staffing (soft constraint)
```

## Constraints Enforced

### 1. Ward Patient Priority
- **Rule**: Higher priority wards scheduled first
- **Implementation**: 
  - Wards sorted by `scheduling_priority` (1 = highest)
  - Secondary sort by patient count (descending)
- **Result**: Critical wards (ICU, Emergency) always get nurses first

### 2. Nurse Availability
- **Day of Week**: Checks `availability` table for general weekly availability
- **Specific Dates**: Checks for date-specific availability/unavailability
- **Rule**: Nurse must be available on the day
- **Implementation**: Skips nurses marked unavailable

### 3. Qualifications (Ward Assignments)
- **Rule**: Nurse must be assigned to ward in `nurse_ward_assignments`
- **Implementation**: Only considers nurses eligible for the ward
- **Result**: Specialized nurses (ICU) only work in their assigned wards

### 4. Rest Constraints
- **Consecutive Night Shifts**: Prevents nurse from working night shift on consecutive days
- **Minimum Rest**: Ensures adequate rest between shifts
- **Rule**: No consecutive night shifts
- **Implementation**: Tracks last shift type and date

### 5. Maximum Working Hours
- **Rule**: Nurse cannot exceed `maximum_weekly_hours` per week
- **Calculation**: Counts shifts in current week × 8 hours per shift
- **Implementation**: Checks before assignment, prevents if would exceed

### 6. One Shift Per Day
- **Rule**: Nurse can only work one shift per day
- **Implementation**: Checks if nurse already assigned on date

### 7. Required Nurses Per Shift
- **Rule**: Each ward must have `required_nurses_per_shift` nurses
- **Implementation**: Tries to assign required number
- **Soft Constraint**: If not enough nurses, assigns available ones (partial staffing)

## Backtracking Process

### How It Works

1. **Try Assignment**: Attempts to assign nurses to a shift
2. **Check Constraints**: Validates all constraints
3. **If Valid**: 
   - Save assignment
   - Move to next shift/ward/date
   - Continue recursively
4. **If Invalid**:
   - Undo assignment (backtrack)
   - Try next combination
   - Continue searching

### Example Backtracking

```
Date: 2024-01-01, Ward: ICU, Shift: Morning
├── Try: Nurse A, Nurse B
│   ├── Check constraints: ✓ Valid
│   ├── Assign
│   └── Continue to next shift
│
Date: 2024-01-01, Ward: ICU, Shift: Afternoon
├── Try: Nurse C, Nurse D
│   ├── Check: Nurse C exceeds weekly hours ✗
│   ├── Backtrack: Try Nurse E instead
│   ├── Try: Nurse E, Nurse D
│   ├── Check constraints: ✓ Valid
│   └── Assign
│
Date: 2024-01-01, Ward: ICU, Shift: Night
├── Try: Nurse F, Nurse G
│   ├── Check: Nurse F worked night yesterday ✗
│   ├── Backtrack: Try Nurse H instead
│   ├── Try: Nurse H, Nurse G
│   ├── Check constraints: ✓ Valid
│   └── Assign
```

## Nurse Selection Priority

When multiple nurses are eligible, the algorithm prioritizes:

1. **Shift Preference**: Nurses who prefer this shift type
2. **Workload Balance**: Nurses with fewer total shifts assigned
3. **Weekly Hours**: Nurses with fewer hours in current week
4. **Random**: If all equal (for even distribution)

## Algorithm Features

### 1. Constraint Satisfaction
- All hard constraints must be satisfied
- Soft constraints (preferences) are optimized

### 2. Optimal Assignment
- Distributes workload evenly
- Respects nurse preferences when possible
- Prioritizes critical wards

### 3. Backtracking Efficiency
- Maximum backtrack limit prevents infinite loops
- Tries most promising combinations first
- Falls back to partial staffing if needed

### 4. State Tracking
- Tracks nurse assignments
- Monitors weekly hours
- Records last shift for rest constraints

## Usage

### From Admin Dashboard

1. Click **"Auto Schedule"** button
2. Select date range
3. Click **"Generate Schedule"**
4. Algorithm runs automatically
5. Results saved to database

### Algorithm Output

- **Success**: Complete schedule generated
- **Partial**: Some shifts understaffed (warning shown)
- **Failure**: Cannot generate schedule (error shown)

## Performance Considerations

### Optimization Strategies

1. **Early Termination**: Stops when solution found
2. **Constraint Ordering**: Checks cheapest constraints first
3. **Nurse Sorting**: Prioritizes best candidates
4. **State Caching**: Tracks state to avoid recalculation

### Complexity

- **Time Complexity**: O(n! × m × d × s) where:
  - n = number of nurses
  - m = number of wards
  - d = number of days
  - s = number of shifts
- **Space Complexity**: O(n × d × s) for state tracking

### Practical Limits

- **Date Range**: Recommended max 4 weeks
- **Nurses**: Works well with 10-50 nurses
- **Wards**: Handles 5-20 wards efficiently
- **Backtrack Limit**: 10,000 iterations (prevents infinite loops)

## Troubleshooting

### Schedule Generation Fails

**Possible Causes:**
1. Not enough nurses
2. Too many constraints
3. Nurses not assigned to wards
4. All nurses unavailable

**Solutions:**
1. Check nurse ward assignments
2. Review availability settings
3. Reduce date range
4. Increase maximum weekly hours if needed

### Understaffed Shifts

**Causes:**
- Not enough eligible nurses
- All nurses at weekly limit
- Availability constraints too strict

**Solutions:**
- Assign more nurses to wards
- Adjust weekly hours limits
- Review availability settings

### Long Generation Time

**Causes:**
- Large date range
- Many nurses/wards
- Complex constraints

**Solutions:**
- Reduce date range
- Generate weekly schedules
- Simplify constraints

## Best Practices

1. **Set Realistic Constraints**:
   - Don't over-constrain the problem
   - Allow some flexibility

2. **Monitor Weekly Hours**:
   - Set appropriate limits
   - Review nurse capacity

3. **Ward Assignments**:
   - Assign nurses to appropriate wards
   - Match qualifications

4. **Availability**:
   - Set realistic availability
   - Don't mark everyone unavailable

5. **Regular Generation**:
   - Generate weekly schedules
   - Review and adjust as needed

## Integration

The algorithm integrates with:
- **Ward Management**: Uses ward priorities and requirements
- **Nurse Management**: Uses qualifications, availability, hours
- **Schedule System**: Saves to schedules table
- **Home Page**: Displays generated schedules

## Advanced Features

### Future Enhancements

- **Machine Learning**: Learn from past schedules
- **Optimization**: Minimize total cost/distance
- **Fairness**: Ensure equal opportunities
- **Preferences**: Weight nurse shift preferences
- **Skills Matching**: Match nurse skills to patient needs

The backtracking algorithm ensures optimal, constraint-satisfying schedules!

