# Fix "Column 'date' cannot be null" Error

## Problem
The `availability` table has `date DATE NOT NULL`, but registration tries to insert NULL when storing day_of_week preferences.

## Quick Fix

### Option 1: Run SQL Fix (Recommended)

Run this SQL in phpMyAdmin:

```sql
ALTER TABLE availability 
MODIFY COLUMN date DATE NULL;
```

Or use the file: `php/fix_availability_table.sql`

### Option 2: Update database_update.sql

The `database_update.sql` file has been updated. If you haven't run it yet:

1. Go to phpMyAdmin
2. Select `hospital_scheduling` database
3. Go to SQL tab
4. Copy and paste the updated `php/database_update.sql` content
5. Click "Go"

## Why This Happens

The `availability` table was designed for specific dates, but we're using it for general day-of-week preferences during registration. Making `date` nullable allows:
- `date` = NULL + `day_of_week` = "Monday" → General availability preference
- `date` = "2024-01-15" + `day_of_week` = NULL → Specific date availability

## After Fixing

1. Run the SQL fix above
2. Try registration again
3. It should work now!

## Alternative Solution

If you don't want to modify the table, we can use a placeholder date (like '2099-12-31') for day_of_week preferences, but making date nullable is the better solution.

