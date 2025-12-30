# Conflict Resolution Workflow

## Overview

Complete workflow for detecting, displaying, and resolving scheduling conflicts including unfilled shifts and constraint violations.

---

## Complete Workflow Diagram

```
┌─────────────────────────────────────────────────────────────┐
│         CONFLICT DETECTION & RESOLUTION FLOW                │
└─────────────────────────────────────────────────────────────┘

SCHEDULE GENERATION
    ↓
Algorithm Completes
    ↓
┌─────────────────────────────────────┐
│  CONFLICT DETECTION                 │
├─────────────────────────────────────┤
│                                      │
│  1. Detect Unfilled Shifts           │
│     ├── Compare assigned vs required │
│     ├── Identify shortages           │
│     └── Find reasons                 │
│                                      │
│  2. Detect Constraint Violations    │
│     ├── Double shifts                │
│     ├── Wrong ward assignments       │
│     ├── Hours exceeded               │
│     └── Consecutive nights           │
│                                      │
│  3. Detect Warnings                  │
│     ├── High workload                │
│     └── Consistently understaffed    │
│                                      │
└──────────────┬──────────────────────┘
               │
               ▼
┌─────────────────────────────────────┐
│  CONFLICT DISPLAY                    │
├─────────────────────────────────────┤
│                                      │
│  Summary Cards:                      │
│  ├── Critical Issues Count           │
│  ├── Unfilled Shifts Count           │
│  ├── Violations Count                │
│  └── Warnings Count                  │
│                                      │
│  Detailed Lists:                     │
│  ├── Unfilled Shifts (with reasons)  │
│  ├── Constraint Violations           │
│  └── Warnings                        │
│                                      │
└──────────────┬──────────────────────┘
               │
               ▼
┌─────────────────────────────────────┐
│  RESOLUTION OPTIONS                  │
├─────────────────────────────────────┤
│                                      │
│  Option 1: Re-run Scheduler          │
│  ├── Click "Re-run Scheduler"        │
│  ├── Algorithm runs again             │
│  └── New conflicts detected          │
│                                      │
│  Option 2: Manual Assignment          │
│  ├── Click "Manual Assignment"       │
│  ├── Select nurse, ward, shift, date │
│  ├── System checks constraints       │
│  ├── Show warnings if any            │
│  ├── Option to force (override)      │
│  └── Assignment saved                │
│                                      │
│  Option 3: Delete Violations          │
│  ├── Click "Delete Assignment"       │
│  ├── Confirm deletion                │
│  └── Assignment removed              │
│                                      │
│  Option 4: Adjust Configuration      │
│  ├── Manage Nurses (assign to wards) │
│  ├── Manage Wards (adjust requirements)│
│  └── Update availability/hours      │
│                                      │
└─────────────────────────────────────┘
```

---

## Step-by-Step Process

### Phase 1: Conflict Detection

#### Step 1.1: After Schedule Generation
```
Schedule Generated
    ↓
Redirect to Conflicts Page
    ↓
ConflictDetector initialized
    ↓
detectAll() called
```

#### Step 1.2: Detect Unfilled Shifts
```
For each ward/shift/date combination:
    ├── Get required_nurses_per_shift
    ├── Count assigned nurses
    ├── Compare: assigned < required?
    └── If yes:
        ├── Calculate shortage
        ├── Find reasons (why unfilled)
        └── Add to conflicts['unfilled_shifts']
```

**Reasons Analyzed:**
- No nurses assigned to ward
- All nurses already assigned today
- All nurses unavailable
- All nurses at weekly hours limit
- Not enough eligible nurses

#### Step 1.3: Detect Constraint Violations
```
Check for:
├── Double Shifts
│   └── Same nurse, same day, multiple shifts
│
├── Wrong Ward Assignments
│   └── Nurse assigned to ward they're not eligible for
│
├── Hours Exceeded
│   └── Nurse exceeds maximum_weekly_hours
│
└── Consecutive Nights
    └── Nurse has night shift on consecutive days
```

#### Step 1.4: Detect Warnings
```
Check for:
├── High Workload
│   └── Nurse has >20 shifts in date range
│
└── Consistently Understaffed
    └── Ward has >5 understaffed shifts
```

---

### Phase 2: Conflict Display

#### Step 2.1: Summary Cards
```
Display:
├── Critical Issues: Count of critical conflicts
├── Unfilled Shifts: Total understaffed shifts
├── Violations: Total constraint violations
└── Warnings: Total warnings
```

#### Step 2.2: Detailed Conflict Lists

**Unfilled Shifts:**
- Ward name, Shift name, Date
- Assigned vs Required count
- Shortage number
- Severity badge (Critical/High/Medium)
- Reasons list
- Action buttons

**Constraint Violations:**
- Violation type
- Nurse name, Date, Ward (if applicable)
- Description
- Reason
- Severity badge
- Delete button (if applicable)

**Warnings:**
- Warning type
- Affected entity (nurse/ward)
- Description
- Reason

---

### Phase 3: Resolution Actions

#### Option 1: Re-run Scheduler

**Workflow:**
```
1. Admin clicks "Re-run Scheduler"
    ↓
2. Form submitted with action=rerun_scheduler
    ↓
3. Date range stored in session
    ↓
4. Redirect to generate_schedule.php
    ↓
5. Algorithm runs again with same parameters
    ↓
6. New schedule generated
    ↓
7. Redirect back to conflicts page
    ↓
8. New conflicts detected and displayed
```

**When to Use:**
- After adjusting nurse/ward configurations
- After updating availability
- When many conflicts exist
- To try different assignment combinations

#### Option 2: Manual Assignment

**Workflow:**
```
1. Admin clicks "Assign Nurse" or "Manual Assignment"
    ↓
2. Modal opens with form
    ↓
3. Admin selects:
   ├── Nurse
   ├── Ward
   ├── Shift
   └── Date
    ↓
4. System checks constraints:
   ├── Double shift? → Warning
   ├── Ward assignment? → Warning
   ├── Weekly hours? → Warning
   └── Availability? → Warning
    ↓
5. If violations:
   ├── Show warnings
   ├── Option to force (override)
   └── Admin can proceed or cancel
    ↓
6. If valid or forced:
   ├── Assignment saved
   ├── Conflicts refreshed
   └── Success message shown
```

**Constraint Checks:**
- ✅ One shift per day
- ✅ Ward assignment
- ✅ Weekly hours limit
- ⚠️ Availability (soft constraint)

#### Option 3: Delete Violations

**Workflow:**
```
1. Admin sees violation
    ↓
2. Clicks "Delete Assignment"
    ↓
3. Confirmation dialog
    ↓
4. If confirmed:
   ├── Assignment deleted
   ├── Conflicts refreshed
   └── Success message
```

**When to Use:**
- Remove incorrect assignments
- Fix constraint violations
- Clear problematic schedules

#### Option 4: Adjust Configuration

**Workflow:**
```
1. Admin identifies root cause
    ↓
2. Navigates to:
   ├── Nurse Management (assign to wards)
   ├── Ward Management (adjust requirements)
   └── Nurse Profiles (update availability/hours)
    ↓
3. Makes adjustments
    ↓
4. Returns to Conflicts page
    ↓
5. Re-runs scheduler
    ↓
6. Conflicts resolved
```

---

## Conflict Types & Resolutions

### Type 1: Unfilled Shifts

**Detection:**
- Required: 3 nurses
- Assigned: 1 nurse
- Shortage: 2 nurses

**Reasons Shown:**
- "No nurses assigned to this ward"
- "All nurses already assigned today"
- "All nurses at weekly hours limit"
- "Only 1 eligible nurse available (need 3)"

**Resolution Options:**
1. **Assign more nurses to ward** → Re-run scheduler
2. **Manual assignment** → Add nurses directly
3. **Adjust requirements** → Reduce required nurses
4. **Update availability** → Make more nurses available

### Type 2: Double Shifts

**Detection:**
- Same nurse, same day, multiple shifts

**Reason:**
- "Constraint violation: One shift per nurse per day"

**Resolution:**
- Delete one of the assignments
- Or delete both and re-assign correctly

### Type 3: Wrong Ward Assignment

**Detection:**
- Nurse assigned to ward not in nurse_ward_assignments

**Reason:**
- "Nurse not assigned to this ward"

**Resolution:**
1. Assign nurse to ward (Nurse Management)
2. Delete incorrect assignment
3. Re-run scheduler

### Type 4: Hours Exceeded

**Detection:**
- Nurse scheduled 45 hours, limit is 40

**Reason:**
- "Scheduled 45 hours, limit is 40"

**Resolution:**
1. Delete some assignments
2. Increase weekly hours limit
3. Re-run scheduler with adjusted limits

### Type 5: Consecutive Nights

**Detection:**
- Nurse has night shift on Jan 1 and Jan 2

**Reason:**
- "Rest constraint violation: No consecutive night shifts"

**Resolution:**
1. Delete one night shift
2. Re-assign to different shift
3. Re-run scheduler

---

## User Interface Flow

### Conflict Page Layout

```
┌─────────────────────────────────────────┐
│  Header: Scheduling Conflicts            │
│  Date Range Filter                       │
└─────────────────────────────────────────┘
         │
         ▼
┌─────────────────────────────────────────┐
│  Summary Cards (4 cards)                 │
│  - Critical Issues                       │
│  - Unfilled Shifts                       │
│  - Violations                            │
│  - Warnings                              │
└─────────────────────────────────────────┘
         │
         ▼
┌─────────────────────────────────────────┐
│  Quick Actions                           │
│  - Re-run Scheduler                      │
│  - Manual Assignment                     │
│  - Manage Nurses                         │
│  - Manage Wards                          │
└─────────────────────────────────────────┘
         │
         ▼
┌─────────────────────────────────────────┐
│  Unfilled Shifts Section                 │
│  ┌─────────────────────────────────────┐ │
│  │ Conflict Item 1                     │ │
│  │ - Details                           │ │
│  │ - Reasons                           │ │
│  │ - Actions                           │ │
│  └─────────────────────────────────────┘ │
│  ┌─────────────────────────────────────┐ │
│  │ Conflict Item 2                     │ │
│  └─────────────────────────────────────┘ │
└─────────────────────────────────────────┘
         │
         ▼
┌─────────────────────────────────────────┐
│  Constraint Violations Section          │
│  ┌─────────────────────────────────────┐ │
│  │ Violation Item 1                    │ │
│  │ - Type, Severity                     │ │
│  │ - Reason                             │ │
│  │ - Delete button                      │ │
│  └─────────────────────────────────────┘ │
└─────────────────────────────────────────┘
         │
         ▼
┌─────────────────────────────────────────┐
│  Warnings Section                        │
│  ┌─────────────────────────────────────┐ │
│  │ Warning Item 1                     │ │
│  └─────────────────────────────────────┘ │
└─────────────────────────────────────────┘
```

---

## Resolution Strategies

### Strategy 1: Fix Root Cause
```
1. Identify root cause from reasons
2. Fix configuration:
   - Assign nurses to wards
   - Update availability
   - Adjust hours limits
3. Re-run scheduler
4. Conflicts resolved
```

### Strategy 2: Manual Override
```
1. Identify specific conflicts
2. Use manual assignment
3. Force if necessary (override constraints)
4. Save assignments
5. Conflicts reduced
```

### Strategy 3: Hybrid Approach
```
1. Fix major issues (root cause)
2. Re-run scheduler
3. Manually fix remaining conflicts
4. Final schedule complete
```

---

## Best Practices

1. **Review Conflicts First**: Understand all issues before resolving
2. **Fix Root Causes**: Address configuration issues first
3. **Use Re-run When Possible**: Let algorithm fix most issues
4. **Manual Override Sparingly**: Only when necessary
5. **Verify After Resolution**: Check conflicts page again
6. **Document Overrides**: Note why manual assignments were made

---

## Integration Points

### With Schedule Generation
- Automatically redirects to conflicts page after generation
- Shows warnings in success message
- Stores date range for analysis

### With Nurse Management
- Quick link to assign nurses to wards
- Shows which nurses need assignments

### With Ward Management
- Quick link to adjust requirements
- Shows which wards have issues

### With Schedule View
- Can navigate to conflicts from schedules page
- Conflicts link in sidebar

---

## Success Criteria

✅ **System Working If:**
1. All conflicts detected accurately
2. Reasons shown clearly
3. Resolution options available
4. Manual assignment works
5. Re-run scheduler works
6. Conflicts update after resolution

This workflow ensures all scheduling issues are identified and resolved! 🎯

