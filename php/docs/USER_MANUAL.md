# Hospital Staff Rostering System - Complete User Manual

**Step-by-Step Guide to Using the System**

---

## 📋 **Table of Contents**

1. [System Setup](#1-system-setup)
2. [Admin Guide](#2-admin-guide)
3. [Nurse Guide](#3-nurse-guide)
4. [Generating Schedules with Backtracking Algorithm](#4-generating-schedules-with-backtracking-algorithm)
5. [Troubleshooting](#5-troubleshooting)

---

## 1. System Setup

### **Step 1.1: Install XAMPP**

1. Download XAMPP from: https://www.apachefriends.org/
2. Install XAMPP (default location: `C:\xampp`)
3. Start **Apache** and **MySQL** from XAMPP Control Panel

### **Step 1.2: Setup Database**

1. **Open phpMyAdmin:**
   - Go to: `http://localhost/phpmyadmin`
   - Or click "Admin" next to MySQL in XAMPP Control Panel

2. **Create Database:**
   - Click "New" in left sidebar
   - Database name: `hospital_scheduling`
   - Collation: `utf8mb4_unicode_ci`
   - Click "Create"

3. **Import Database Schema:**
   - Select `hospital_scheduling` database
   - Click "Import" tab
   - Click "Choose File"
   - Select: `php/docs/DATABASE_SCHEMA_MYSQL.sql` (or your main schema file)
   - Click "Go"

4. **Run Additional Updates:**
   - Go to SQL tab
   - Run these files in order:
     - `php/database_update.sql`
     - `php/database_ward_update.sql`
     - `php/database_preference_score_update.sql` (for satisfaction score formula)
     - `php/database_requests_update.sql` (for time-off and swap requests)

### **Step 1.3: Configure Database Connection**

1. Open: `php/config/database.php`
2. Verify database settings:
   ```php
   $host = 'localhost';
   $dbname = 'hospital_scheduling';
   $username = 'root';
   $password = ''; // Empty for default XAMPP
   ```

### **Step 1.4: Access the System**

1. Open browser
2. Go to: `http://localhost/hospital%20staff%20rostering%20system/php/`
3. You should see the login page

---

## 2. Admin Guide

### **Step 2.1: Login as Admin**

1. Go to login page: `http://localhost/hospital%20staff%20rostering%20system/php/login.php`
2. Enter admin credentials (or create admin account first)
3. Click "Login"
4. You'll be redirected to Admin Dashboard

---

### **Step 2.2: Create Admin Account (First Time)**

If no admin exists, create one:

1. **Option A: Direct Database Insert**
   ```sql
   INSERT INTO users (username, email, password, full_name, role)
   VALUES ('admin', 'admin@hospital.com', MD5('admin123'), 'System Administrator', 'admin');
   ```

2. **Option B: Use Registration Page**
   - Register normally
   - Update role in database: `UPDATE users SET role = 'admin' WHERE username = 'your_username';`

---

### **Step 2.3: Manage Wards**

**Path:** Admin Dashboard → Wards Management

1. **Create Ward:**
   - Click "Add New Ward"
   - Fill in:
     - Ward Name (e.g., "ICU", "Emergency")
     - Required Nurses Per Shift (e.g., 2)
     - Scheduling Priority (1 = highest, 5 = lowest)
   - Click "Save"

2. **Edit Ward:**
   - Click "Edit" next to ward name
   - Modify details
   - Click "Update"

3. **Delete Ward:**
   - Click "Delete" next to ward name
   - Confirm deletion

---

### **Step 2.4: Manage Shifts**

**Path:** Admin Dashboard → Shifts Management

1. **Create Shift:**
   - Click "Add New Shift"
   - Fill in:
     - Shift Name (e.g., "Morning", "Afternoon", "Night")
     - Start Time (e.g., 08:00)
     - End Time (e.g., 16:00)
   - Click "Save"

2. **Edit/Delete:** Similar to wards

---

### **Step 2.5: Manage Nurses**

**Path:** Admin Dashboard → Nurse Management

1. **View All Nurses:**
   - See list of registered nurses
   - See approval status

2. **Approve Nurse:**
   - Click "Approve" next to nurse name
   - Nurse can now be scheduled

3. **Edit Nurse Profile:**
   - Click "Edit" next to nurse name
   - Update:
     - Maximum Weekly Hours (default: 40)
     - Qualifications
     - Status (active/inactive)
   - Click "Save"

4. **Assign Nurse to Wards:**
   - Click "Assign Wards" next to nurse name
   - Check boxes for wards nurse can work in
   - Click "Save Assignments"
   - **Important:** Nurses must be assigned to wards before scheduling!

5. **Set Shift Preferences:**
   - Click "Set Preferences" next to nurse name
   - Check preferred shifts
   - Set preference scores (1.0 = default, higher = more preferred)
   - Click "Save Preferences"

---

### **Step 2.6: Set Nurse Availability**

**Path:** Admin Dashboard → Nurse Management → Edit Nurse → Availability

1. **Day-of-Week Availability:**
   - Select days nurse is available (Monday-Sunday)
   - Mark unavailable days

2. **Specific Date Availability:**
   - Add specific dates nurse is unavailable
   - Useful for holidays, time-off requests

---

### **Step 2.7: Generate Schedule (Using Backtracking Algorithm)**

**Path:** Admin Dashboard → Generate Schedule

1. **Select Date Range:**
   - Start Date: First day of schedule
   - End Date: Last day of schedule
   - Click "Generate Schedule"

2. **System Process:**
   - Validates prerequisites (nurses, wards, shifts exist)
   - Checks nurse-ward assignments
   - Runs backtracking algorithm
   - Calculates satisfaction score: **Σ(i=1 to n) Σ(j=1 to m) xij.pij**
   - Generates optimal schedule

3. **View Results:**
   - Redirected to Schedules page
   - View in Calendar, List, By Nurse, or By Ward format

---

### **Step 2.8: View Generated Schedules**

**Path:** Admin Dashboard → View Schedules

1. **Calendar View:**
   - See schedule in calendar format
   - Filter by ward, shift, nurse
   - See coverage indicators

2. **List View:**
   - See all assignments in table
   - Sort by date, ward, shift, nurse

3. **By Nurse View:**
   - See each nurse's schedule
   - View weekly hours per nurse

4. **By Ward View:**
   - See ward coverage
   - Identify understaffed shifts

---

### **Step 2.9: Handle Scheduling Conflicts**

**Path:** Admin Dashboard → Conflicts

1. **View Conflicts:**
   - See unfilled shifts
   - See constraint violations
   - See warnings

2. **Resolve Conflicts:**
   - **Option 1:** Re-run scheduler
   - **Option 2:** Manually assign nurses
   - **Option 3:** Adjust nurse availability/assignments

---

### **Step 2.10: Manage Nurse Requests**

**Path:** Admin Dashboard → Requests

1. **Time-Off Requests:**
   - View pending requests
   - Approve/Reject requests
   - Add admin notes

2. **Shift Swap Requests:**
   - View swap requests
   - Approve/Reject swaps
   - See swap details

---

## 3. Nurse Guide

### **Step 3.1: Register as Nurse**

1. Go to: `http://localhost/hospital%20staff%20rostering%20system/php/register.php`
2. Fill in registration form:
   - Username
   - Email
   - Password
   - Full Name
   - Select "Nurse" role
3. Click "Register"
4. Wait for admin approval

---

### **Step 3.2: Login as Nurse**

1. Go to login page
2. Enter username and password
3. Click "Login"
4. Redirected to Nurse Dashboard

---

### **Step 3.3: View Your Schedule**

**Path:** Nurse Dashboard → My Schedule

1. **Calendar View:**
   - See your assigned shifts
   - Color-coded by shift type
   - See ward assignments

2. **List View:**
   - See all your shifts in table
   - Filter by date range
   - See shift details (ward, time, date)

---

### **Step 3.4: View Weekly Hours**

**Path:** Nurse Dashboard → Home

1. See total hours for current week
2. See hours breakdown by shift type
3. Check if approaching maximum weekly hours

---

### **Step 3.5: View Ward Details**

**Path:** Nurse Dashboard → Home

1. See wards you're assigned to
2. View ward information
3. See patient counts (if available)

---

### **Step 3.6: Request Time Off**

**Path:** Nurse Dashboard → Requests → Request Time Off

1. **Fill Form:**
   - Start Date
   - End Date
   - Reason (optional)
2. Click "Submit Request"
3. Wait for admin approval
4. Check status in "My Requests" page

---

### **Step 3.7: Request Shift Swap**

**Path:** Nurse Dashboard → Requests → Request Shift Swap

1. **Select Your Shift:**
   - Choose shift you want to swap
   - See shift details

2. **Choose Swap Type:**
   - **Open Swap:** Anyone can accept
   - **Specific Swap:** Request specific nurse

3. **For Specific Swap:**
   - Select target nurse
   - Select their shift to swap with
   - System shows available shifts automatically

4. **Add Reason (Optional):**
   - Explain why you need swap

5. Click "Submit Request"
6. Wait for response/approval

---

### **Step 3.8: View Your Requests**

**Path:** Nurse Dashboard → Requests → My Requests

1. See all your time-off requests
2. See all your shift swap requests
3. Check status (pending, approved, rejected)
4. View admin notes (if any)

---

## 4. Generating Schedules with Backtracking Algorithm

### **Step 4.1: Prerequisites**

Before generating schedules, ensure:

1. ✅ **Wards Created:**
   - At least one ward exists
   - Wards have required_nurses_per_shift set

2. ✅ **Shifts Created:**
   - At least one shift exists (Morning, Afternoon, Night)

3. ✅ **Nurses Approved:**
   - At least one nurse is approved and active
   - Nurses have maximum_weekly_hours set

4. ✅ **Nurses Assigned to Wards:**
   - Each nurse must be assigned to at least one ward
   - Go to: Nurse Management → Assign Wards

5. ✅ **Nurse Availability Set:**
   - Nurses have availability configured
   - Either day-of-week or specific dates

---

### **Step 4.2: Set Preference Scores (Optional but Recommended)**

To maximize satisfaction score: **Σ(i=1 to n) Σ(j=1 to m) xij.pij**

1. **Via Admin Panel:**
   - Go to: Nurse Management → Set Preferences
   - Select preferred shifts
   - Set preference scores (higher = more preferred)

2. **Via Database (Advanced):**
   ```sql
   -- Example: Nurse 1 prefers shift 1 with score 2.5
   INSERT INTO nurse_shift_preferences (nurse_id, shift_id, preference_score)
   VALUES (1, 1, 2.5)
   ON DUPLICATE KEY UPDATE preference_score = 2.5;
   
   -- Example: Nurse 2 prefers shift 2 with score 1.5
   INSERT INTO nurse_shift_preferences (nurse_id, shift_id, preference_score)
   VALUES (2, 2, 1.5)
   ON DUPLICATE KEY UPDATE preference_score = 1.5;
   ```

---

### **Step 4.3: Generate Schedule**

1. **Go to Generate Schedule Page:**
   - Path: Admin Dashboard → Generate Schedule

2. **Select Date Range:**
   - Start Date: First day (e.g., 2024-01-01)
   - End Date: Last day (e.g., 2024-01-31)
   - Click "Generate Schedule"

3. **System Process:**
   ```
   Step 1: Validates prerequisites
   Step 2: Loads nurses, wards, shifts
   Step 3: Loads preference scores (pij)
   Step 4: Runs backtracking algorithm
   Step 5: Calculates satisfaction score for each solution
   Step 6: Selects best schedule (highest satisfaction score)
   Step 7: Saves to database
   ```

4. **View Results:**
   - Redirected to Schedules page
   - See generated schedule
   - Check for conflicts/warnings

---

### **Step 4.4: Understanding the Algorithm**

**What the Backtracking Algorithm Does:**

1. **Hard Constraints (Must Satisfy):**
   - Each shift gets required number of nurses
   - No nurse works multiple shifts same day
   - No consecutive night shifts
   - Weekly hours limit not exceeded
   - Nurse assigned to correct ward
   - Nurse available on that day

2. **Soft Constraint (Maximize):**
   - Satisfaction Score = **Σ(i=1 to n) Σ(j=1 to m) xij.pij**
   - Algorithm tries to maximize this score
   - Higher preference scores = better assignments

3. **Backtracking Process:**
   - Tries different nurse combinations
   - If constraint violated, backtracks
   - Explores all valid solutions
   - Selects best solution (highest satisfaction score)

---

### **Step 4.5: Verify Satisfaction Score**

After generating schedule, you can check satisfaction score:

1. **Via Code (Advanced):**
   ```php
   $algorithm = new SchedulingAlgorithm($conn);
   $schedule = $algorithm->generateSchedule($startDate, $endDate);
   $score = $algorithm->getSatisfactionScore();
   echo "Satisfaction Score: " . $score;
   ```

2. **Manual Calculation:**
   - For each assignment in schedule:
     - Get nurse_id (ei) and shift_id (sj)
     - Get preference_score (pij) from database
     - Sum all pij values
   - Result = Satisfaction Score

---

## 5. Troubleshooting

### **Problem: "No nurses are assigned to wards"**

**Solution:**
1. Go to: Nurse Management
2. Click "Assign Wards" for each nurse
3. Select at least one ward
4. Click "Save Assignments"
5. Try generating schedule again

---

### **Problem: "Failed to generate schedule"**

**Solutions:**
1. **Check Prerequisites:**
   - Wards exist? → Create wards
   - Shifts exist? → Create shifts
   - Nurses approved? → Approve nurses
   - Nurses assigned to wards? → Assign nurses

2. **Check Availability:**
   - Nurses have availability set?
   - Not all marked unavailable?

3. **Check Constraints:**
   - Enough nurses for required shifts?
   - Weekly hours limits reasonable?
   - No conflicting assignments?

---

### **Problem: "Understaffed shifts"**

**Solutions:**
1. **Assign More Nurses to Wards:**
   - More nurses = more coverage options

2. **Adjust Required Nurses:**
   - Reduce required_nurses_per_shift if too high

3. **Check Availability:**
   - Ensure nurses are available on those days

4. **Manual Override:**
   - Manually assign nurses to understaffed shifts

---

### **Problem: "Satisfaction score is 0"**

**Solution:**
1. **Set Preference Scores:**
   - Go to: Nurse Management → Set Preferences
   - Set preference scores for shifts
   - Default is 1.0 if preference exists, 0 if not

2. **Verify Database:**
   ```sql
   -- Check if preference_score column exists
   SHOW COLUMNS FROM nurse_shift_preferences LIKE 'preference_score';
   
   -- If not, run:
   SOURCE php/database_preference_score_update.sql;
   ```

---

### **Problem: "Can't login"**

**Solutions:**
1. **Check Database:**
   - Database exists?
   - Users table exists?

2. **Check Credentials:**
   - Username correct?
   - Password correct? (case-sensitive)

3. **Reset Password:**
   ```sql
   UPDATE users 
   SET password = MD5('newpassword') 
   WHERE username = 'your_username';
   ```

---

### **Problem: "Blank page after login"**

**Solutions:**
1. **Check Error Logs:**
   - XAMPP → Apache → Logs
   - Look for PHP errors

2. **Check Database Tables:**
   - All required tables exist?
   - Run missing SQL files

3. **Check File Permissions:**
   - Files readable?
   - Database connection working?

---

## 📊 **Quick Reference**

### **Admin Tasks Checklist:**

- [ ] Create wards
- [ ] Create shifts
- [ ] Approve nurses
- [ ] Assign nurses to wards
- [ ] Set nurse availability
- [ ] Set preference scores (optional)
- [ ] Generate schedule
- [ ] Review and resolve conflicts
- [ ] Approve/reject nurse requests

### **Nurse Tasks Checklist:**

- [ ] Register account
- [ ] Wait for admin approval
- [ ] Login
- [ ] View schedule
- [ ] Check weekly hours
- [ ] Request time off (if needed)
- [ ] Request shift swap (if needed)
- [ ] View request status

---

## 🎯 **Best Practices**

1. **Before Generating Schedule:**
   - Ensure all nurses are assigned to wards
   - Set nurse availability
   - Set preference scores for better results

2. **After Generating Schedule:**
   - Review conflicts/warnings
   - Check understaffed shifts
   - Manually adjust if needed

3. **Regular Maintenance:**
   - Update nurse availability regularly
   - Handle time-off requests promptly
   - Review and approve shift swaps

---

## 📞 **Support**

For issues or questions:
1. Check this manual
2. Check `php/TROUBLESHOOTING.md`
3. Check `php/SYSTEM_SETUP_GUIDE.md`
4. Review error logs in XAMPP

---

**🎉 You're all set! Start by setting up the database, then create wards, shifts, and nurses. Once everything is configured, generate your first schedule using the backtracking algorithm!**

