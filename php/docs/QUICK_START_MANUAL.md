# Quick Start Manual - Hospital Staff Rostering System

**Get started in 10 minutes!**

---

## 🚀 **Quick Setup (5 Steps)**

### **Step 1: Start XAMPP**
1. Open XAMPP Control Panel
2. Click **Start** for **Apache**
3. Click **Start** for **MySQL**

### **Step 2: Create Database**
1. Go to: `http://localhost/phpmyadmin`
2. Click **"New"** → Database name: `hospital_scheduling` → **Create**
3. Click **"Import"** → Select `php/docs/DATABASE_SCHEMA_MYSQL.sql` → **Go**

### **Step 3: Run Database Updates**
1. In phpMyAdmin, select `hospital_scheduling` database
2. Go to **SQL** tab
3. Run these files (copy-paste contents):
   - `php/database_update.sql`
   - `php/database_ward_update.sql`
   - `php/database_preference_score_update.sql`
   - `php/database_requests_update.sql`

### **Step 4: Create Admin Account**
1. In phpMyAdmin SQL tab, run:
   ```sql
   INSERT INTO users (username, email, password, full_name, role)
   VALUES ('admin', 'admin@hospital.com', MD5('admin123'), 'Admin', 'admin');
   ```

### **Step 5: Login**
1. Go to: `http://localhost/hospital%20staff%20rostering%20system/php/login.php`
2. Username: `admin`
3. Password: `admin123`
4. Click **Login**

---

## 📋 **Basic Workflow (Admin)**

### **1. Create Wards**
- **Path:** Dashboard → Ward Management → Add New Ward
- **Required:** Ward Name, Required Nurses Per Shift, Priority

### **2. Create Shifts**
- **Path:** Dashboard → Shift Templates → Add New Shift
- **Required:** Shift Name, Start Time, End Time

### **3. Approve Nurses**
- **Path:** Dashboard → Approve Nurses
- Click **"Approve"** for each nurse

### **4. Assign Nurses to Wards**
- **Path:** Dashboard → Nurse Management → Assign Wards
- **IMPORTANT:** Must do this before generating schedules!

### **5. Generate Schedule**
- **Path:** Dashboard → View Schedules → Generate Schedule
- Select date range → Click **"Generate Schedule"**

---

## 👩‍⚕️ **Basic Workflow (Nurse)**

### **1. Register**
- Go to registration page
- Fill form → Click **Register**
- Wait for admin approval

### **2. Login**
- Use username and password
- View your schedule

### **3. Request Time Off**
- Dashboard → Requests → Request Time Off
- Fill dates and reason → Submit

### **4. Request Shift Swap**
- Dashboard → Requests → Request Shift Swap
- Select your shift → Choose swap type → Submit

---

## ⚡ **Common Tasks**

### **Generate Schedule with Backtracking Algorithm:**

1. **Prerequisites:**
   - ✅ At least 1 ward created
   - ✅ At least 1 shift created
   - ✅ At least 1 nurse approved
   - ✅ Nurses assigned to wards

2. **Generate:**
   - Go to: Admin Dashboard → View Schedules
   - Click **"Generate Schedule"** button
   - Select Start Date and End Date
   - Click **"Generate"**

3. **View Results:**
   - See schedule in Calendar/List view
   - Check for conflicts
   - Review assignments

---

## 🎯 **Key Features**

| Feature | Location | Purpose |
|---------|----------|---------|
| **Generate Schedule** | View Schedules → Generate | Creates schedule using backtracking algorithm |
| **View Schedules** | View Schedules | See all generated schedules |
| **Manage Wards** | Ward Management | Add/edit wards |
| **Manage Nurses** | Nurse Management | Approve, assign wards, set preferences |
| **Handle Conflicts** | Conflicts & Issues | View and resolve scheduling problems |
| **Request Time Off** | Nurse Dashboard → Requests | Submit time-off requests |
| **Request Swap** | Nurse Dashboard → Requests | Request shift swaps |

---

## 🔧 **Troubleshooting**

### **"No nurses assigned to wards"**
→ Go to: Nurse Management → Assign Wards → Select wards → Save

### **"Failed to generate schedule"**
→ Check: Wards exist? Shifts exist? Nurses approved? Nurses assigned to wards?

### **"Blank page"**
→ Check XAMPP error logs → Verify database tables exist

### **"Can't login"**
→ Check database → Verify user exists → Reset password if needed

---

## 📚 **Full Documentation**

- **Complete Manual:** `php/USER_MANUAL.md`
- **Setup Guide:** `php/SYSTEM_SETUP_GUIDE.md`
- **Algorithm Details:** `php/MATHEMATICAL_FORMULA_IMPLEMENTATION.md`

---

**🎉 You're ready to start! Follow the Quick Setup steps above, then use the Basic Workflow to create your first schedule.**

