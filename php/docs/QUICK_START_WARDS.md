# Quick Start - Ward Management

## First Time Setup

### Step 1: Update Database

Run this SQL in phpMyAdmin:
```sql
ALTER TABLE wards 
ADD COLUMN current_patient_count INT DEFAULT 0,
ADD COLUMN required_nurses_per_shift INT DEFAULT 2,
ADD COLUMN scheduling_priority INT DEFAULT 3;
```

Or use: `php/database_ward_update.sql`

### Step 2: Access Ward Management

1. Login as admin
2. Go to **Ward Management** from sidebar
3. You'll see existing wards (if any)

## Quick Actions

### Add a Ward
1. Click **"+ Add Ward"**
2. Fill form:
   - Name: "ICU"
   - Capacity: 10
   - Required Nurses/Shift: 3
   - Priority: 1 (highest)
3. Click **"Save Ward"**

### Update Patient Count
1. Click **✏️** next to patient count
2. Enter new count
3. Click **"Update Count"**

### Edit Ward
1. Click **"Edit"** button
2. Modify fields
3. Click **"Save Ward"**

## Priority Examples

- **Priority 1**: ICU, Emergency
- **Priority 2**: Critical Care, Surgery
- **Priority 3**: General Wards (default)
- **Priority 4**: Recovery, Observation
- **Priority 5**: Administrative

## Scheduling Integration

When you generate schedules:
- Wards with Priority 1 get nurses first
- Each ward gets its configured `required_nurses_per_shift`
- Higher priority = better staffing

