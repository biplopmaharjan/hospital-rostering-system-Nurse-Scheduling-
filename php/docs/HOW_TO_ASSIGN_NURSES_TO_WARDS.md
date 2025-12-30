# How to Assign Nurses to Wards - Step by Step Guide

## Quick Steps

1. **Login as Admin**
2. **Go to Nurse Management**
3. **Click "Manage Profile" on a nurse**
4. **Go to "Ward Assignments" tab**
5. **Select wards**
6. **Click "Save Assignments"**

---

## Detailed Instructions

### Step 1: Ensure Database Table Exists

**First, make sure the `nurse_ward_assignments` table exists:**

1. Open **phpMyAdmin**
2. Select your database (usually `hospital_scheduling`)
3. Go to **SQL** tab
4. Run this SQL:

```sql
CREATE TABLE IF NOT EXISTS nurse_ward_assignments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nurse_id INT NOT NULL,
    ward_id INT NOT NULL,
    assigned_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (nurse_id) REFERENCES nurses(id) ON DELETE CASCADE,
    FOREIGN KEY (ward_id) REFERENCES wards(id) ON DELETE CASCADE,
    UNIQUE KEY unique_nurse_ward (nurse_id, ward_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

**OR** run the file: `php/database_nurse_profile_update_simple.sql`

---

### Step 2: Access Nurse Management

1. **Login** to the system as Admin
2. In the **Admin Dashboard**, click **"👥 Nurse Management"** (or go to `admin/nurses.php`)
3. You'll see a list of all nurses

---

### Step 3: Open Nurse Profile

1. Find the nurse you want to assign to wards
2. Click the **"Manage Profile"** button next to their name
3. A modal window will open with tabs

---

### Step 4: Assign Wards

1. Click on the **"Ward Assignments"** tab in the modal
2. You'll see a list of all available wards with checkboxes
3. **Check the boxes** for the wards this nurse can work in
   - Example: Check "ICU" and "Emergency" if the nurse is qualified for both
4. Click **"Save Assignments"** button
5. You should see a success message: "Ward assignments updated successfully"

---

### Step 5: Verify Assignment

1. Close the modal
2. Open the nurse's profile again
3. Go to "Ward Assignments" tab
4. The selected wards should be **checked** (showing they're assigned)

---

## Visual Guide

```
Admin Dashboard
    ↓
Nurse Management Page
    ↓
Click "Manage Profile" on a nurse
    ↓
Modal Opens
    ├── Profile Tab
    ├── Qualifications Tab
    ├── Shift Preferences Tab
    ├── Ward Assignments Tab ← CLICK HERE
    └── Availability Tab
    ↓
Ward Assignments Tab
    ├── [ ] ICU
    ├── [ ] Emergency
    ├── [✓] General Ward A  ← Check this
    ├── [✓] General Ward B  ← Check this
    └── [ ] Pediatrics
    ↓
Click "Save Assignments"
    ↓
Success! ✅
```

---

## Important Notes

### ✅ What This Does

- **Assigns nurses to specific wards** they're qualified to work in
- **Required for scheduling** - Only nurses assigned to a ward can be scheduled there
- **Prevents wrong assignments** - Algorithm won't assign nurse to unassigned ward

### ⚠️ Requirements

1. **Wards must exist** - Create wards first in Ward Management
2. **Nurse must be approved** - Only approved nurses can be assigned
3. **Table must exist** - Run the SQL script if you see an error

### 💡 Best Practices

- **Assign multiple wards** if nurse is qualified (e.g., ICU + Emergency)
- **Review qualifications** before assigning to specialized wards
- **Update assignments** when nurse gets new certifications
- **Check assignments** before generating schedules

---

## Troubleshooting

### Problem: "Database Table Missing" Error

**Solution:**
- Run the SQL script: `php/database_nurse_profile_update_simple.sql`
- Or manually create the table (see Step 1 above)

### Problem: No Wards Showing

**Solution:**
- Go to **Ward Management** and create wards first
- Then return to Nurse Management

### Problem: Assignments Not Saving

**Check:**
1. Are you logged in as Admin?
2. Is the nurse approved?
3. Does the table exist?
4. Check browser console for JavaScript errors

### Problem: Can't See "Ward Assignments" Tab

**Solution:**
- Make sure you clicked "Manage Profile" button
- The tab should be visible in the modal
- If not, refresh the page

---

## Example Workflow

**Scenario:** Assign Nurse "Sarah Johnson" to ICU and Emergency wards

1. Login as Admin
2. Go to Nurse Management
3. Find "Sarah Johnson" in the list
4. Click "Manage Profile"
5. Click "Ward Assignments" tab
6. Check boxes for:
   - ☑ ICU
   - ☑ Emergency
7. Click "Save Assignments"
8. See success message
9. Done! ✅

Now Sarah can be scheduled for ICU and Emergency shifts.

---

## Quick Checklist

- [ ] Database table exists (`nurse_ward_assignments`)
- [ ] Wards are created
- [ ] Nurse is approved
- [ ] Logged in as Admin
- [ ] Selected wards in "Ward Assignments" tab
- [ ] Clicked "Save Assignments"
- [ ] Saw success message

If all checked, assignments are working! 🎯

