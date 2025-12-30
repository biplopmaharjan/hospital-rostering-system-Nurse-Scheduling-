# Hospital Staff Rostering System

Complete PHP-based hospital nurse scheduling system with automatic schedule generation using backtracking algorithm.

## 🚀 Quick Start

**See:** `SYSTEM_SETUP_GUIDE.md` for complete step-by-step setup instructions.

**Quick Checklist:** `QUICK_START_CHECKLIST.md` for 5-minute setup.

## Features

- **Authentication**: Role-based login (Admin/Nurse)
- **Nurse Registration**: Complete registration with qualifications, preferences, availability
- **Admin Dashboard**: System statistics and management
- **Ward Management**: Create and manage hospital wards with patient counts
- **Nurse Management**: Profile management, ward assignments, availability
- **Automatic Scheduling**: Backtracking algorithm for optimal schedule generation
- **Dynamic Schedule View**: Multiple view modes (Calendar, List, By Nurse, By Ward)
- **Conflict Detection**: Automatic detection of understaffed shifts and violations
- **Request Management**: Time-off and shift swap requests
- **Real-time Analytics**: Coverage statistics, workload tracking, visual indicators

## System Requirements

- XAMPP (Apache + MySQL + PHP 8.2+)
- Web browser (Chrome, Firefox, Edge)
- MySQL/MariaDB database

## Quick Setup (5 Minutes)

1. **Start XAMPP** → Start Apache & MySQL
2. **Create Database** → Import `docs/DATABASE_SCHEMA_MYSQL.sql`
3. **Run Updates** → Run SQL scripts in `sql/` folder
4. **Create Admin** → Access `utils/create_admin.php`
5. **Login** → `admin@hospital.com` / `admin123`

## File Structure

```
php/
├── index.php, login.php, register.php, logout.php, home.php  (Root)
├── config/          → Database configuration
├── includes/        → Core PHP classes (algorithm, functions)
├── assets/          → CSS stylesheets
├── admin/           → Admin pages (dashboard, management)
├── nurse/           → Nurse pages (home, requests)
├── api/             → API endpoints
├── sql/             → SQL scripts
├── utils/           → Utility scripts
└── docs/            → Documentation
```

## Access URLs

- **Login**: `http://localhost/hospital%20staff%20rostering%20system/php/login.php`
- **Admin Dashboard**: `http://localhost/.../php/admin/dashboard.php`
- **Nurse Home**: `http://localhost/.../php/nurse/home.php`

## Default Credentials

- **Admin Email**: `admin@hospital.com`
- **Admin Password**: `admin123`

## Documentation

- **Complete Setup**: `SYSTEM_SETUP_GUIDE.md`
- **Quick Checklist**: `QUICK_START_CHECKLIST.md`
- **Troubleshooting**: `TROUBLESHOOTING.md`
- **Testing Guide**: `TESTING_GUIDE.md`

## Registration Workflow

1. Nurse fills out registration form
2. System creates user account with `role = 'nurse'`
3. System creates nurse record with `approved = 0` (pending)
4. System saves qualifications, shift preferences, and availability
5. Admin reviews and approves/rejects registration
6. Once approved, nurse can login

## Admin Approval

Admins can approve or reject nurse registrations:
- Access: `php/admin/approve_nurses.php`
- View pending registrations
- Approve: Sets `approved = 1` and `status = 'active'`
- Reject: Removes the nurse registration

## Security Features

- Password hashing using `password_hash()` with bcrypt
- Input sanitization
- Email validation
- SQL injection prevention (prepared statements)
- Session management
- Role-based access control

## Database Schema Updates

The system requires these additional fields/tables:

```sql
-- nurses table additions
approved TINYINT(1) DEFAULT 0
qualifications TEXT

-- New table
nurse_shift_preferences (nurse_id, shift_id)

-- availability table addition
day_of_week VARCHAR(20)
```

## Notes

- Nurses cannot login until `approved = 1`
- Shift preferences are stored in `nurse_shift_preferences` table
- Availability is stored as days of week in `availability` table
- All passwords are hashed using bcrypt (cost: 10)

## Integration with Node.js System

This PHP system can work alongside the Node.js API:
- PHP handles initial registration and login
- Node.js API can be used for other features
- Both use the same MySQL database
- Session management is separate (PHP sessions vs JWT tokens)

