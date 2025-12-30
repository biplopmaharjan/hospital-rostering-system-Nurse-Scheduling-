# Ward Management Workflow Guide

## Overview

The Ward Management system allows admins to manage hospital wards with comprehensive features for scheduling priority calculation.

## Features

### 1. Ward Information
- **Name**: Unique ward name
- **Capacity**: Maximum number of beds
- **Location**: Physical location (building, floor)
- **Description**: Additional information

### 2. Patient Count Management
- **Current Patient Count**: Manually updated patient count
- **Actual Patient Count**: Calculated from patient records
- **Available Beds**: Capacity - Current Patients
- **Occupancy Rate**: Percentage of capacity used

### 3. Scheduling Configuration
- **Required Nurses Per Shift**: Number of nurses needed per shift
- **Scheduling Priority**: Priority level (1-5) for automatic scheduling
  - Priority 1: Highest (e.g., ICU, Emergency)
  - Priority 2: High (e.g., Critical care)
  - Priority 3: Medium (default)
  - Priority 4: Low
  - Priority 5: Lowest

## Workflow

### Adding a New Ward

1. Click **"+ Add Ward"** button
2. Fill in the form:
   - **Ward Name**: e.g., "ICU", "Emergency Ward"
   - **Capacity**: Maximum number of beds
   - **Current Patients**: Initial patient count (default: 0)
   - **Required Nurses/Shift**: Number of nurses per shift (default: 2)
   - **Scheduling Priority**: Select priority level (1-5)
   - **Location**: Building and floor
   - **Description**: Additional details
3. Click **"Save Ward"**

### Editing a Ward

1. Click **"Edit"** button on any ward
2. Modify the fields as needed
3. Click **"Save Ward"**

### Updating Patient Count

**Method 1: Quick Update**
1. Click the **✏️** icon next to patient count in the table
2. Enter new patient count
3. Click **"Update Count"**

**Method 2: From Ward Card**
1. Click **"Update Patients"** button on ward card
2. Enter new patient count
3. Click **"Update Count"**

**Note**: Patient count cannot exceed ward capacity.

### Deleting a Ward

1. Click **"Delete"** button
2. Confirm deletion
3. **Warning**: Cannot delete wards with active patients

## Scheduling Priority Logic

The scheduling algorithm uses ward priority to determine assignment order:

1. **Priority 1 wards** are scheduled first
2. **Priority 2 wards** are scheduled next
3. And so on...

This ensures critical wards (ICU, Emergency) always have adequate staffing.

## Patient Count Calculation

The system tracks patient count in two ways:

1. **Manual Count**: Updated by admin via "Update Patient Count"
2. **Actual Count**: Calculated from patient records table

The system uses the **maximum** of these two values for display and calculations.

## Ward Cards View

Each ward is displayed as a card showing:
- Ward name and priority badge
- Capacity and current patients
- Available beds (color-coded: green if >5, yellow if <5)
- Occupancy percentage
- Required nurses per shift
- Location
- Quick action buttons

## Best Practices

1. **Set Appropriate Priorities**: 
   - ICU, Emergency → Priority 1
   - Critical care → Priority 2
   - General wards → Priority 3-4
   - Administrative → Priority 5

2. **Update Patient Counts Regularly**: 
   - Update daily or as patients are admitted/discharged
   - Keep counts accurate for scheduling

3. **Configure Nurses Per Shift**:
   - ICU/Emergency: 3-4 nurses per shift
   - General wards: 2-3 nurses per shift
   - Low activity wards: 1-2 nurses per shift

4. **Monitor Occupancy**:
   - High occupancy (>90%) may need more nurses
   - Low occupancy (<30%) may need fewer nurses

## Database Fields

The wards table includes:
- `name`: Ward name (unique)
- `capacity`: Maximum beds
- `current_patient_count`: Manual patient count
- `required_nurses_per_shift`: Nurses needed per shift
- `scheduling_priority`: Priority level (1-5)
- `location`: Physical location
- `description`: Additional info

## Integration with Scheduling

When generating schedules:
1. Wards are sorted by `scheduling_priority` (ascending)
2. Each ward gets `required_nurses_per_shift` nurses per shift
3. Higher priority wards are scheduled first
4. Patient count and occupancy are considered for workload distribution

## Troubleshooting

### Cannot delete ward
- **Cause**: Ward has active patients
- **Solution**: Discharge or transfer all patients first

### Patient count exceeds capacity
- **Cause**: Manual count set too high
- **Solution**: Update patient count to valid value

### Scheduling not prioritizing correctly
- **Cause**: Priority not set or all wards have same priority
- **Solution**: Set appropriate priorities (1-5)

