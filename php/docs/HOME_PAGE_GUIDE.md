# Home Page Workflow Guide

## Overview

The home page displays all wards sorted by patient count (descending), showing patient load, capacity, and nurse staffing status for each shift.

## Features

### 1. Ward Display Order
- **Sorted by**: Patient count (highest first)
- **Secondary sort**: Scheduling priority (if patient count is equal)
- **Visual priority**: High patient load wards highlighted at top

### 2. Ward Information Display

Each ward card shows:

**Header:**
- Ward name
- Location badge
- Scheduling priority badge
- High occupancy warning (if ≥90%)
- Moderate load indicator (if ≥70%)

**Patient Count Section:**
- **Current Patients**: Large number display
- **Occupancy Bar**: Visual progress bar
  - Green: <70% occupancy
  - Yellow: 70-89% occupancy
  - Red: ≥90% occupancy
- **Total Capacity**: Maximum beds
- **Available Beds**: Remaining capacity

**Shift Staffing Section:**
- For each shift (Morning, Afternoon, Night):
  - **Assigned Nurses**: Current count (green if sufficient, red if shortage)
  - **Required Nurses**: Target count
  - **Status**: "✓ Sufficient" badge if met, or shortage warning

### 3. Summary Statistics

Top summary cards show:
- **Total Wards**: Number of wards in system
- **Total Patients**: Sum of all patients across wards
- **Wards at Capacity**: Wards with 100% occupancy
- **Nurse Shortages Today**: Total nurses needed across all shifts

## Visual Indicators

### Priority Colors
- **High Priority** (≥90% occupancy): Red border, red background tint
- **Medium Priority** (70-89% occupancy): Yellow border
- **Low Priority** (<70% occupancy): Green border

### Nurse Staffing Status
- **Sufficient**: Green number, "✓ Sufficient" badge
- **Shortage**: Red number, warning message with count needed

### Occupancy Levels
- **<70%**: Green bar, "Low Priority" styling
- **70-89%**: Yellow bar, "Moderate Load" badge
- **≥90%**: Red bar, "High Occupancy" badge, "High Priority" styling

## Data Sources

### Patient Count
- Uses maximum of:
  - Manual count (`current_patient_count`)
  - Calculated count (from `patients` table)

### Nurse Assignments
- Counts from `schedules` table
- Filters by:
  - Ward ID
  - Shift ID
  - Date (today)
  - Status (not cancelled)

### Required Nurses
- From ward's `required_nurses_per_shift` field
- Default: 2 if not set

## Workflow

### For Admins
1. Login → Home page
2. View all wards sorted by patient load
3. Identify high-priority wards (red highlighting)
4. Check nurse shortages per shift
5. Take action:
   - Generate/update schedules
   - Reassign nurses
   - Update patient counts

### For Nurses
1. Login → Home page
2. View ward overview
3. See which wards need more staff
4. Check own assignments in schedule view

## Use Cases

### Scenario 1: High Patient Load Ward
- Ward shows at top (highest patient count)
- Red border and background tint
- "High Occupancy" badge
- Red occupancy bar
- May show nurse shortages

### Scenario 2: Well-Staffed Ward
- Shows assigned = required for all shifts
- Green indicators
- "✓ Sufficient" badges
- No warnings

### Scenario 3: Understaffed Ward
- Shows assigned < required
- Red shortage warning
- Displays exact number needed
- Highlighted for attention

## Key Metrics

### Occupancy Rate
```
Occupancy = (Current Patients / Capacity) × 100%
```

### Nurse Shortage
```
Shortage = Required - Assigned
```

### Available Beds
```
Available = Capacity - Current Patients
```

## Best Practices

1. **Monitor Daily**: Check home page each morning
2. **Prioritize High Load**: Focus on wards at top (highest patient count)
3. **Address Shortages**: Immediately assign nurses to understaffed shifts
4. **Update Counts**: Keep patient counts current
5. **Review Capacity**: Watch for wards approaching 100% occupancy

## Integration

The home page integrates with:
- **Ward Management**: Uses ward configuration
- **Schedule System**: Shows current assignments
- **Patient Management**: Uses patient counts
- **Nurse Management**: Considers nurse assignments

## Responsive Design

- Works on desktop, tablet, and mobile
- Cards stack vertically on smaller screens
- Statistics grid adapts to screen size
- Touch-friendly on mobile devices

