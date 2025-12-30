# Install Request Tables - Quick Guide

## Problem
You're seeing: "Shift swap requests feature is not available. Please contact administrator to set up the database tables."

## Solution
Run the SQL script to create the required tables.

---

## Step-by-Step Installation

### Method 1: Using phpMyAdmin (Recommended)

1. **Open phpMyAdmin**
   - Go to: `http://localhost/phpmyadmin`
   - Or click "Admin" next to MySQL in XAMPP Control Panel

2. **Select Database**
   - Click on `hospital_scheduling` in the left sidebar

3. **Open SQL Tab**
   - Click the **"SQL"** tab at the top

4. **Run the SQL Script**
   - Open the file: `php/database_requests_update.sql`
   - Copy ALL the contents
   - Paste into the SQL text area
   - Click **"Go"** button

5. **Verify Installation**
   - You should see: "MySQL returned an empty result set" or success message
   - Check if tables exist:
     - Click on `hospital_scheduling` database
     - You should see:
       - `timeoff_requests`
       - `shift_swap_requests`
       - `shift_swap_responses`

---

### Method 2: Using MySQL Command Line

1. **Open Command Prompt**
   - Press `Win + R`
   - Type `cmd` and press Enter

2. **Navigate to MySQL**
   ```bash
   cd C:\xampp\mysql\bin
   ```

3. **Login to MySQL**
   ```bash
   mysql -u root -p
   ```
   - Press Enter (no password for default XAMPP)

4. **Select Database**
   ```sql
   USE hospital_scheduling;
   ```

5. **Run SQL File**
   ```sql
   SOURCE C:/xampp/htdocs/hospital staff rostering system/php/database_requests_update.sql;
   ```
   - **Note:** Adjust the path if your folder is in a different location

6. **Verify**
   ```sql
   SHOW TABLES LIKE '%request%';
   ```
   - Should show: `timeoff_requests`, `shift_swap_requests`, `shift_swap_responses`

---

## Quick SQL Commands (Copy & Paste)

If you just want to run the SQL directly, copy this entire block:

```sql
-- TIME-OFF REQUESTS TABLE
CREATE TABLE IF NOT EXISTS timeoff_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nurse_id INT NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    reason TEXT,
    status ENUM('pending', 'approved', 'rejected', 'cancelled') DEFAULT 'pending',
    admin_notes TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (nurse_id) REFERENCES nurses(id) ON DELETE CASCADE,
    INDEX idx_timeoff_nurse (nurse_id),
    INDEX idx_timeoff_status (status),
    INDEX idx_timeoff_dates (start_date, end_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- SHIFT SWAP REQUESTS TABLE
CREATE TABLE IF NOT EXISTS shift_swap_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    requester_nurse_id INT NOT NULL,
    target_nurse_id INT NULL,
    schedule_id INT NOT NULL,
    requested_schedule_id INT NULL,
    reason TEXT,
    status ENUM('pending', 'accepted', 'rejected', 'cancelled', 'expired') DEFAULT 'pending',
    admin_notes TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    expires_at DATETIME NULL,
    FOREIGN KEY (requester_nurse_id) REFERENCES nurses(id) ON DELETE CASCADE,
    FOREIGN KEY (target_nurse_id) REFERENCES nurses(id) ON DELETE SET NULL,
    FOREIGN KEY (schedule_id) REFERENCES schedules(id) ON DELETE CASCADE,
    FOREIGN KEY (requested_schedule_id) REFERENCES schedules(id) ON DELETE SET NULL,
    INDEX idx_swap_requester (requester_nurse_id),
    INDEX idx_swap_target (target_nurse_id),
    INDEX idx_swap_status (status),
    INDEX idx_swap_schedule (schedule_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- SHIFT SWAP RESPONSES TABLE
CREATE TABLE IF NOT EXISTS shift_swap_responses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    swap_request_id INT NOT NULL,
    responding_nurse_id INT NOT NULL,
    proposed_schedule_id INT NULL,
    message TEXT,
    status ENUM('pending', 'accepted', 'rejected', 'cancelled') DEFAULT 'pending',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (swap_request_id) REFERENCES shift_swap_requests(id) ON DELETE CASCADE,
    FOREIGN KEY (responding_nurse_id) REFERENCES nurses(id) ON DELETE CASCADE,
    FOREIGN KEY (proposed_schedule_id) REFERENCES schedules(id) ON DELETE SET NULL,
    INDEX idx_response_swap (swap_request_id),
    INDEX idx_response_nurse (responding_nurse_id),
    INDEX idx_response_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

## Verify Installation

After running the SQL, verify the tables exist:

1. **In phpMyAdmin:**
   - Select `hospital_scheduling` database
   - Look for these tables:
     - ✅ `timeoff_requests`
     - ✅ `shift_swap_requests`
     - ✅ `shift_swap_responses`

2. **Or run this SQL:**
   ```sql
   SHOW TABLES LIKE '%request%';
   ```

---

## Troubleshooting

### Error: "Table already exists"
- **Solution:** This is OK! The tables are already created. You can ignore this.

### Error: "Foreign key constraint fails"
- **Solution:** Make sure the main database schema is imported first:
  - Run `docs/DATABASE_SCHEMA_MYSQL.sql` first
  - Then run `database_requests_update.sql`

### Error: "Unknown database 'hospital_scheduling'"
- **Solution:** Create the database first:
  ```sql
  CREATE DATABASE hospital_scheduling;
  USE hospital_scheduling;
  ```
  Then import the main schema, then this update.

### Still seeing the error after installation?
1. **Clear browser cache** and refresh
2. **Check table names** - they should be exactly:
   - `timeoff_requests` (not `timeoff_request`)
   - `shift_swap_requests` (not `shift_swap_request`)
   - `shift_swap_responses` (not `shift_swap_response`)
3. **Verify database name** in `config/database.php` matches your database

---

## After Installation

Once tables are created:
1. ✅ Time-off requests will work
2. ✅ Shift swap requests will work
3. ✅ Nurses can submit requests
4. ✅ Admins can manage requests

**You're all set!** 🎉
