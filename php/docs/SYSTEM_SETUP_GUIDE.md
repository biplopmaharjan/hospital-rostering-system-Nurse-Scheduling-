# Complete System Setup Guide - Step by Step

## 🚀 Quick Start Guide

Follow these steps to set up and run the Hospital Staff Rostering System.

---

## Prerequisites

- ✅ XAMPP installed (Apache + MySQL + PHP)
- ✅ Web browser (Chrome, Firefox, Edge)
- ✅ Text editor (optional, for viewing files)

---

## Step 1: Start XAMPP Services

1. **Open XAMPP Control Panel**
   - Find XAMPP in your Start Menu
   - Or navigate to: `C:\xampp\xampp-control.exe`

2. **Start Services**
   - Click **Start** next to **Apache**
   - Click **Start** next to **MySQL**
   - Both should show green (running)

3. **Verify Services**
   - Apache: Should show green
   - MySQL: Should show green
   - If errors occur, check ports (usually 80 for Apache, 3306 for MySQL)

---

## Step 2: Create Database

1. **Open phpMyAdmin**
   - Go to: `http://localhost/phpmyadmin`
   - Or click "Admin" next to MySQL in XAMPP Control Panel

2. **Create Database**
   - Click **"New"** in left sidebar
   - Database name: `hospital_scheduling`
   - Collation: `utf8mb4_unicode_ci`
   - Click **"Create"**

3. **Import Database Schema**
   - Select `hospital_scheduling` database
   - Click **"Import"** tab
   - Click **"Choose File"**
   - Select: `docs/DATABASE_SCHEMA_MYSQL.sql`
   - Click **"Go"** at bottom
   - Wait for "Import has been successfully finished" message

---

## Step 3: Configure Database Connection

1. **Open Database Config File**
   - Navigate to: `php/config/database.php`
   - Open in text editor

2. **Update Database Credentials** (if needed)
   ```php
   define('DB_HOST', 'localhost');      // Usually 'localhost'
   define('DB_USER', 'root');           // Your MySQL username
   define('DB_PASS', '');               // Your MySQL password (usually empty for XAMPP)
   define('DB_NAME', 'hospital_scheduling');
   ```

3. **Save File**
   - Default XAMPP settings should work (root, no password)
   - Only change if you've customized MySQL

---

## Step 4: Run Database Updates

Run these SQL scripts in order (in phpMyAdmin → SQL tab):

### 4.1: Basic Updates
- File: `php/sql/database_update.sql` (or `php/database_update.sql` if not moved)
- Copy contents → Paste in SQL tab → Click "Go"

### 4.2: Nurse Profile Updates
- File: `php/sql/database_nurse_profile_update_simple.sql`
- Copy contents → Paste in SQL tab → Click "Go"

### 4.3: Requests Tables
- File: `php/sql/database_requests_update.sql`
- Copy contents → Paste in SQL tab → Click "Go"

**Note:** If you see "Table already exists" errors, that's okay - skip those.

---

## Step 5: Create Admin User

1. **Access Create Admin Script**
   - Go to: `http://localhost/hospital%20staff%20rostering%20system/php/utils/create_admin.php`
   - Or: `http://localhost/hospital%20staff%20rostering%20system/php/create_admin.php` (if not moved)

2. **Run Script**
   - Page will show: "Admin user created successfully!"
   - Default credentials:
     - **Email:** `admin@hospital.com`
     - **Password:** `admin123`

3. **Verify Admin User**
   - Go to phpMyAdmin
   - Select `hospital_scheduling` database
   - Check `users` table
   - Should see admin user

---

## Step 6: Access the System

1. **Open Login Page**
   - Go to: `http://localhost/hospital%20staff%20rostering%20system/php/login.php`
   - Or: `http://localhost/hospital%20staff%20rostering%20system/php/`

2. **Login as Admin**
   - Email: `admin@hospital.com`
   - Password: `admin123`
   - Click **"Login"**

3. **You Should See**
   - Admin Dashboard
   - Statistics cards
   - Navigation menu

---

## Step 7: Initial System Setup

### 7.1: Create Wards

1. **Go to Ward Management**
   - Click **"🏥 Ward Management"** in sidebar
   - Or: `admin/wards.php`

2. **Add Wards**
   - Click **"Add New Ward"**
   - Fill in:
     - Name: `Emergency`
     - Capacity: `20`
     - Location: `Building A, Floor 1`
     - Required Nurses/Shift: `3`
     - Priority: `1` (highest)
   - Click **"Save Ward"**

3. **Add More Wards** (Recommended)
   - ICU (Capacity: 10, Required: 2, Priority: 1)
   - General Ward A (Capacity: 30, Required: 2, Priority: 2)
   - General Ward B (Capacity: 30, Required: 2, Priority: 2)
   - Pediatrics (Capacity: 25, Required: 2, Priority: 2)

### 7.2: Create Shift Templates

1. **Go to Shift Templates**
   - Click **"⏰ Shift Templates"** in sidebar
   - Or: `admin/shifts.php`

2. **Add Shifts** (if not already created)
   - Morning: 06:00 - 14:00
   - Afternoon: 14:00 - 22:00
   - Night: 22:00 - 06:00

3. **Verify Shifts**
   - Should see 3 shifts listed
   - If empty, add them manually

### 7.3: Register Nurses

1. **Go to Registration**
   - Go to: `http://localhost/.../php/register.php`
   - Or click **"Register as Nurse"** from login page

2. **Fill Registration Form**
   - Full Name: `Jane Doe`
   - Employee ID: `NURSE001`
   - Email: `jane@hospital.com`
   - Password: `password123`
   - Qualifications: `RN, BSN`
   - Select shift preferences (Morning, Afternoon)
   - Select availability days (Monday-Friday)
   - Click **"Register"**

3. **Register More Nurses** (Recommended: 5-10 nurses)
   - Use different emails
   - Vary qualifications
   - Different availability

### 7.4: Approve Nurses

1. **Go to Approve Nurses**
   - Click **"✅ Approve Nurses"** in sidebar
   - Or: `admin/approve_nurses.php`

2. **Approve Registered Nurses**
   - You'll see pending registrations
   - Click **"✓ Approve"** for each nurse
   - Nurses can now login

### 7.5: Assign Nurses to Wards

1. **Go to Nurse Management**
   - Click **"👥 Nurse Management"** in sidebar
   - Or: `admin/nurses.php`

2. **Assign Wards**
   - Click **"Manage Profile"** on a nurse
   - Go to **"Ward Assignments"** tab
   - Check boxes for wards the nurse can work in
   - Click **"Save Assignments"**

3. **Repeat for All Nurses**
   - Each nurse should be assigned to at least 1-2 wards
   - Critical: Nurses MUST be assigned to wards before scheduling!

---

## Step 8: Generate Schedule

1. **Go to Dashboard**
   - Click **"📊 Dashboard"** in sidebar

2. **Generate Schedule**
   - Click **"🤖 Auto Schedule"** card
   - Modal will open
   - Set:
     - Start Date: Today or tomorrow
     - End Date: 7 days from start
     - Nurses Per Shift: `2` (default)
   - Click **"Generate Schedule"**

3. **Wait for Processing**
   - System will run backtracking algorithm
   - May take a few seconds
   - You'll be redirected to schedules page

4. **View Generated Schedule**
   - You'll see the schedule in Calendar view
   - Check coverage indicators
   - Review assignments

---

## Step 9: Verify System is Working

### 9.1: Check Schedule Display

1. **View Schedules**
   - Click **"📅 View Schedules"** in sidebar
   - Try different view modes:
     - Calendar view
     - List view
     - By Nurse view
     - By Ward view

2. **Check Statistics**
   - Total assignments should be > 0
   - Understaffed shifts should be minimal
   - Coverage indicators should show green/yellow

### 9.2: Test Nurse Login

1. **Logout as Admin**
   - Click **"Logout"** in top right

2. **Login as Nurse**
   - Email: `jane@hospital.com` (or any approved nurse)
   - Password: `password123` (or nurse's password)
   - Click **"Login"**

3. **Verify Nurse Home**
   - Should see "My Schedule" page
   - Shows assigned shifts
   - Shows weekly hours
   - Shows assigned wards

### 9.3: Test Schedule Generation

1. **Login as Admin Again**
   - Use admin credentials

2. **Generate New Schedule**
   - Use different date range
   - Verify schedules are created
   - Check coverage

---

## Step 10: System Usage Workflow

### Daily Workflow

1. **Morning Check**
   - Login as admin
   - Check dashboard statistics
   - Review pending approvals
   - Check for conflicts

2. **Generate Weekly Schedule**
   - Click "Auto Schedule"
   - Set date range (usually Monday-Sunday)
   - Review generated schedule
   - Check conflicts page if needed

3. **Manage Requests**
   - Approve/reject time-off requests
   - Handle shift swap requests
   - Adjust schedules manually if needed

4. **Monitor Coverage**
   - View schedules page
   - Check understaffed shifts
   - Manually assign if needed

---

## Troubleshooting

### Problem: "Cannot connect to database"

**Solution:**
- Check MySQL is running in XAMPP
- Verify database name in `config/database.php`
- Check MySQL username/password

### Problem: "Table doesn't exist"

**Solution:**
- Run database schema import again
- Run all SQL update scripts
- Check database name is correct

### Problem: "Invalid email or password"

**Solution:**
- Run `utils/create_admin.php` to create admin
- Verify admin user exists in database
- Check password hash is correct

### Problem: "No schedules generated"

**Solution:**
- Check nurses are approved
- Verify nurses are assigned to wards
- Check nurses have availability set
- Ensure wards have required_nurses_per_shift set

### Problem: "Page not found (404)"

**Solution:**
- Check URL has `%20` for spaces in folder name
- Or rename folder to remove spaces
- Verify Apache is running
- Check file paths are correct

---

## Quick Reference

### Important URLs

- **Login:** `http://localhost/hospital%20staff%20rostering%20system/php/login.php`
- **Admin Dashboard:** `http://localhost/.../php/admin/dashboard.php`
- **Nurse Home:** `http://localhost/.../php/nurse/home.php`
- **phpMyAdmin:** `http://localhost/phpmyadmin`

### Default Credentials

- **Admin Email:** `admin@hospital.com`
- **Admin Password:** `admin123`

### Key Files

- **Database Config:** `php/config/database.php`
- **Database Schema:** `docs/DATABASE_SCHEMA_MYSQL.sql`
- **Create Admin:** `php/utils/create_admin.php`

---

## System Checklist

Before using the system, ensure:

- [ ] XAMPP Apache is running
- [ ] XAMPP MySQL is running
- [ ] Database `hospital_scheduling` exists
- [ ] Database schema imported
- [ ] All SQL update scripts run
- [ ] Admin user created
- [ ] At least 3 wards created
- [ ] At least 3 shifts created
- [ ] At least 5 nurses registered
- [ ] All nurses approved
- [ ] All nurses assigned to wards
- [ ] Can login as admin
- [ ] Can login as nurse
- [ ] Can generate schedule
- [ ] Can view schedules

---

## Next Steps After Setup

1. **Customize System**
   - Add more wards
   - Add more nurses
   - Adjust shift times if needed
   - Set ward priorities

2. **Generate First Schedule**
   - Use "Auto Schedule" feature
   - Review generated schedule
   - Check for conflicts

3. **Train Users**
   - Show nurses how to view schedules
   - Show nurses how to request time-off
   - Show nurses how to request swaps

4. **Monitor System**
   - Check daily for conflicts
   - Review weekly schedules
   - Adjust as needed

---

## Support

If you encounter issues:

1. Check error messages carefully
2. Verify all prerequisites are met
3. Check database connection
4. Review troubleshooting section
5. Check file paths and permissions

**System is ready when:**
- ✅ Can login as admin
- ✅ Can login as nurse
- ✅ Can generate schedules
- ✅ Can view schedules in all modes
- ✅ Statistics show correctly

---

**🎉 Congratulations! Your system is set up and ready to use!**

