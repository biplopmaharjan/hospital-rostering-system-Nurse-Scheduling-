# Hospital Staff Rostering System

A comprehensive web-based system for managing hospital nurse schedules with authentication, role-based access control, ward management, patient priority tracking, and automatic nurse rostering using a **backtracking algorithm**.

---

## 📁 Project Structure

This project contains two implementations:

### **PHP Application** (Primary) 
Located in: `php/`

The main application using PHP + MySQL. **Use this for the complete system.**

### **Node.js Application** (Reference)
Located in: Root folder (`server.js`, `routes/`, etc.)

A Node.js/Express reference implementation. Optional.

---

## 🚀 Quick Start (PHP)

### 1. Start XAMPP
- Start **Apache** and **MySQL**

### 2. Create Database
```sql
CREATE DATABASE hospital_scheduling;
```

### 3. Import Schema
- In phpMyAdmin, import: `php/sql/DATABASE_SCHEMA_MYSQL.sql`

### 4. Access System
- URL: `http://localhost/hospital%20staff%20rostering%20system/php/`

### 5. Create Admin Account
```sql
INSERT INTO users (username, email, password, full_name, role)
VALUES ('admin', 'admin@hospital.com', MD5('admin123'), 'Admin', 'admin');
```

---

## 📂 Folder Structure

```
hospital staff rostering system/
│
├── php/                         # 🟢 MAIN PHP APPLICATION
│   ├── index.php                # Entry point
│   ├── login.php                # Login page
│   ├── register.php             # Registration
│   ├── admin/                   # Admin panel pages
│   ├── nurse/                   # Nurse portal pages
│   ├── api/                     # API endpoints
│   ├── assets/css/              # Stylesheets
│   ├── config/                  # Database configuration
│   ├── includes/                # Shared PHP (algorithm here!)
│   │   └── scheduling_algorithm.php  # ⭐ BACKTRACKING ALGORITHM
│   ├── sql/                     # SQL scripts
│   ├── docs/                    # Documentation
│   └── utils/                   # Utility scripts
│
├── docs/                        # Shared documentation
│   ├── DATABASE_SCHEMA_MYSQL.sql
│   └── *.md
│
├── public/                      # Node.js frontend (optional)
├── routes/                      # Node.js API routes (optional)
├── config/                      # Node.js config (optional)
├── utils/                       # Node.js utilities (optional)
├── server.js                    # Node.js server (optional)
├── package.json                 # Node.js dependencies (optional)
│
└── README.md                    # This file
```

---

## ✨ Features

### Core Features
- ✅ User authentication (Admin/Nurse roles)
- ✅ Ward management with priority scheduling
- ✅ Shift template management
- ✅ Nurse profile management with qualifications
- ✅ Patient management with priority levels

### Scheduling Features
- ✅ **Automatic scheduling using backtracking algorithm**
- ✅ Satisfaction score optimization: `Σ(i=1 to n) Σ(j=1 to m) xij.pij`
- ✅ Constraint enforcement (weekly hours, consecutive shifts, etc.)
- ✅ Conflict detection and resolution
- ✅ Multiple schedule views (Calendar, List, By Nurse, By Ward)

### Request Management
- ✅ Time-off requests
- ✅ Shift swap requests
- ✅ Request approval workflow

---

## 📐 Backtracking Algorithm

The system uses a **constraint-based backtracking algorithm** to generate optimal schedules.

### Mathematical Formulation

**Decision Variable:**
- `xij` = 1 if employee `ei` is assigned to shift `sj`, 0 otherwise

**Hard Constraints:**
- Each shift must have required nurses
- No nurse works multiple shifts per day
- No consecutive night shifts
- Weekly hours limit not exceeded
- Nurse must be assigned to ward
- Nurse must be available

**Soft Constraint (Maximize):**
```
SatisfactionScore = Σ(i=1 to n) Σ(j=1 to m) xij.pij
```
Where `pij` = preference score of nurse `ei` for shift `sj`

### Backtracking Approach
```
Select ei ∈ Valid Candidates (s)
xij = 1
If all shifts assigned → evaluate roster (calculate satisfaction score)
Else → Again (sj+1)
If dead end → backtrack xij = 0
```

---

## 📚 Documentation

All documentation is in `php/docs/`:

| Document | Description |
|----------|-------------|
| **USER_MANUAL.md** | Complete step-by-step user guide |
| **QUICK_START_MANUAL.md** | Quick start in 10 minutes |
| **SYSTEM_SETUP_GUIDE.md** | Detailed setup instructions |
| **MATHEMATICAL_FORMULA_IMPLEMENTATION.md** | Algorithm documentation |
| **FOLDER_STRUCTURE_FINAL.md** | File organization details |
| **TROUBLESHOOTING.md** | Common issues and fixes |

---

## 🔧 SQL Scripts

All SQL files are in `php/sql/`:

| Script | Purpose |
|--------|---------|
| `DATABASE_SCHEMA_MYSQL.sql` | Main database schema |
| `database_update.sql` | Nurse preferences |
| `database_ward_update.sql` | Ward priority |
| `database_preference_score_update.sql` | Satisfaction score |
| `database_requests_update.sql` | Request tables |

---

## 🔑 Default Credentials

After setup:
- **Username:** `admin`
- **Password:** `admin123`

---

## 📞 Troubleshooting

See `php/docs/TROUBLESHOOTING.md` for common issues.

---

## 📄 License

Educational project for hospital staff scheduling.
