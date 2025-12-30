# Quick Start Checklist - Hospital Staff Rostering System

## ⚡ 5-Minute Quick Setup

### Step 1: Start Services (1 minute)
- [ ] Open XAMPP Control Panel
- [ ] Start Apache (click Start)
- [ ] Start MySQL (click Start)
- [ ] Both show green ✓

### Step 2: Create Database (2 minutes)
- [ ] Open phpMyAdmin: `http://localhost/phpmyadmin`
- [ ] Create database: `hospital_scheduling`
- [ ] Import: `docs/DATABASE_SCHEMA_MYSQL.sql`
- [ ] Run: `php/sql/database_update.sql`
- [ ] Run: `php/sql/database_nurse_profile_update_simple.sql`
- [ ] Run: `php/sql/database_requests_update.sql`

### Step 3: Create Admin (1 minute)
- [ ] Go to: `http://localhost/.../php/utils/create_admin.php`
- [ ] See "Admin user created successfully!"
- [ ] Default: `admin@hospital.com` / `admin123`

### Step 4: Login & Setup (1 minute)
- [ ] Login: `http://localhost/.../php/login.php`
- [ ] Email: `admin@hospital.com`
- [ ] Password: `admin123`
- [ ] You're in! ✓

---

## 🎯 Initial Configuration (10 minutes)

### Create Wards
- [ ] Go to: Ward Management
- [ ] Add: Emergency (Capacity: 20, Required: 3, Priority: 1)
- [ ] Add: ICU (Capacity: 10, Required: 2, Priority: 1)
- [ ] Add: General Ward A (Capacity: 30, Required: 2, Priority: 2)

### Verify Shifts
- [ ] Go to: Shift Templates
- [ ] Should see: Morning, Afternoon, Night
- [ ] If empty, add them

### Register & Approve Nurses
- [ ] Go to: Registration page
- [ ] Register 5 nurses with different emails
- [ ] Go to: Approve Nurses
- [ ] Approve all registered nurses

### Assign Nurses to Wards
- [ ] Go to: Nurse Management
- [ ] For each nurse: Manage Profile → Ward Assignments
- [ ] Assign each nurse to 2-3 wards
- [ ] **CRITICAL:** Must do this before scheduling!

---

## 🚀 Generate First Schedule (2 minutes)

1. **Go to Dashboard**
   - Click "🤖 Auto Schedule"

2. **Set Date Range**
   - Start: Today or tomorrow
   - End: 7 days from start
   - Click "Generate Schedule"

3. **View Results**
   - Automatically redirected to schedules page
   - See calendar view with assignments
   - Check coverage indicators

---

## ✅ Verification Checklist

- [ ] Can login as admin ✓
- [ ] Can login as nurse ✓
- [ ] Dashboard shows statistics ✓
- [ ] Can create wards ✓
- [ ] Can approve nurses ✓
- [ ] Can assign nurses to wards ✓
- [ ] Can generate schedule ✓
- [ ] Can view schedules in all modes ✓
- [ ] Coverage indicators work ✓
- [ ] System is ready! 🎉

---

## 📝 Common First-Time Tasks

1. **Create Admin User** → `utils/create_admin.php`
2. **Create Wards** → Ward Management
3. **Register Nurses** → Registration page
4. **Approve Nurses** → Approve Nurses page
5. **Assign Wards** → Nurse Management → Ward Assignments tab
6. **Generate Schedule** → Dashboard → Auto Schedule
7. **View Schedule** → View Schedules page

---

## 🆘 Quick Troubleshooting

| Problem | Solution |
|---------|----------|
| Can't connect to database | Check MySQL is running |
| Table doesn't exist | Run SQL scripts in phpMyAdmin |
| Invalid login | Run `create_admin.php` |
| No schedules generated | Assign nurses to wards first |
| Page not found | Use `%20` for spaces in URL |

---

**Ready? Start with Step 1!** 🚀

