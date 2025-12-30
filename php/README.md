# Hospital Staff Rostering System

PHP-based hospital nurse scheduling system with automatic schedule generation using backtracking algorithm.

## Quick Links

- 📖 **[User Manual](docs/USER_MANUAL.md)** - Complete step-by-step guide
- 🚀 **[Quick Start](docs/QUICK_START_MANUAL.md)** - Get started in 10 minutes
- 🔧 **[Setup Guide](docs/SYSTEM_SETUP_GUIDE.md)** - Installation instructions
- 📐 **[Algorithm](docs/MATHEMATICAL_FORMULA_IMPLEMENTATION.md)** - Backtracking algorithm documentation
- 🐛 **[Troubleshooting](docs/TROUBLESHOOTING.md)** - Common issues and fixes

## Features

- ✅ User authentication (Admin/Nurse roles)
- ✅ Ward management with priority scheduling
- ✅ Shift template management
- ✅ Nurse profile management
- ✅ Automatic scheduling using **backtracking algorithm**
- ✅ Satisfaction score optimization: `Σ(i=1 to n) Σ(j=1 to m) xij.pij`
- ✅ Conflict detection and resolution
- ✅ Time-off and shift swap requests
- ✅ Multiple schedule views (Calendar, List, By Nurse, By Ward)

## Folder Structure

```
php/
├── index.php           # Entry point
├── login.php           # Login page
├── register.php        # Registration
├── admin/              # Admin panel pages
├── nurse/              # Nurse portal pages
├── api/                # API endpoints
├── assets/css/         # Stylesheets
├── config/             # Database configuration
├── includes/           # Shared PHP (algorithm here!)
├── sql/                # SQL scripts
├── docs/               # Documentation
└── utils/              # Utility scripts
```

## Quick Start

### 1. Start XAMPP
- Start Apache and MySQL

### 2. Create Database
```sql
CREATE DATABASE hospital_scheduling;
```

### 3. Import Schema
- Run `sql/DATABASE_SCHEMA_MYSQL.sql` in phpMyAdmin
- Run additional updates from `sql/` folder

### 4. Access System
- URL: `http://localhost/hospital%20staff%20rostering%20system/php/`

## Key Files

| File | Description |
|------|-------------|
| `includes/scheduling_algorithm.php` | **Backtracking algorithm** |
| `admin/generate_schedule.php` | Schedule generation |
| `config/database.php` | Database connection |
| `sql/DATABASE_SCHEMA_MYSQL.sql` | Database schema |

## Algorithm

The system uses a **backtracking algorithm** with satisfaction score maximization:

```
SatisfactionScore = Σ(i=1 to n) Σ(j=1 to m) xij.pij
```

Where:
- `xij` = 1 if nurse `ei` is assigned to shift `sj`
- `pij` = preference score of nurse `ei` for shift `sj`

See [Mathematical Formula Implementation](docs/MATHEMATICAL_FORMULA_IMPLEMENTATION.md) for details.

## Default Credentials

After setup, create admin account:
```sql
INSERT INTO users (username, email, password, full_name, role)
VALUES ('admin', 'admin@hospital.com', MD5('admin123'), 'Admin', 'admin');
```

## Documentation

All documentation is in the `docs/` folder:

- **Setup**: `SYSTEM_SETUP_GUIDE.md`, `INSTALLATION.md`
- **Usage**: `USER_MANUAL.md`, `QUICK_START_MANUAL.md`
- **Algorithm**: `MATHEMATICAL_FORMULA_IMPLEMENTATION.md`, `SCHEDULING_*.md`
- **Troubleshooting**: `TROUBLESHOOTING.md`, `FIX_*.md`

## License

Educational project for hospital staff scheduling.



