# 🏥 Hospital Staff Rostering System - START HERE

## Welcome! 👋

This is your complete guide to getting the system up and running.

---

## 📋 Choose Your Path

### 🚀 I Want to Get Started Fast (5 minutes)
→ Go to: **`QUICK_START_CHECKLIST.md`**

### 📖 I Want Detailed Instructions (15 minutes)
→ Go to: **`SYSTEM_SETUP_GUIDE.md`**

### 🔧 I'm Having Problems
→ Go to: **`TROUBLESHOOTING.md`**

---

## ⚡ Super Quick Start (3 Steps)

### 1️⃣ Start XAMPP
- Open XAMPP Control Panel
- Start **Apache** and **MySQL**

### 2️⃣ Setup Database
- Open phpMyAdmin: `http://localhost/phpmyadmin`
- Create database: `hospital_scheduling`
- Import: `docs/DATABASE_SCHEMA_MYSQL.sql`
- Run SQL scripts from `sql/` folder

### 3️⃣ Create Admin & Login
- Go to: `http://localhost/.../php/utils/create_admin.php`
- Login: `admin@hospital.com` / `admin123`
- Done! 🎉

---

## 🎯 What to Do Next

After initial setup:

1. **Create Wards** (Ward Management)
2. **Register Nurses** (Registration page)
3. **Approve Nurses** (Approve Nurses page)
4. **Assign Nurses to Wards** (Nurse Management → Ward Assignments)
5. **Generate Schedule** (Dashboard → Auto Schedule)
6. **View Schedule** (View Schedules page)

---

## 📚 Important Files

- **Setup Guide**: `SYSTEM_SETUP_GUIDE.md` ← **READ THIS FIRST**
- **Quick Checklist**: `QUICK_START_CHECKLIST.md`
- **Database Schema**: `docs/DATABASE_SCHEMA_MYSQL.sql`
- **Create Admin**: `utils/create_admin.php`

---

## ✅ System Checklist

Before using, ensure:

- [ ] XAMPP running (Apache + MySQL)
- [ ] Database created and imported
- [ ] Admin user created
- [ ] Can login as admin
- [ ] At least 3 wards created
- [ ] At least 5 nurses registered and approved
- [ ] Nurses assigned to wards
- [ ] Can generate schedule

---

## 🆘 Need Help?

1. Check **`TROUBLESHOOTING.md`**
2. Verify all prerequisites
3. Check error messages
4. Review setup steps

---

**Ready? Start with `SYSTEM_SETUP_GUIDE.md`!** 🚀

