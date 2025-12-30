# Folder Reorganization Guide

## Current Issues
- SQL files scattered in root
- Documentation files mixed with code
- Utility/test files in root
- No clear organization

## New Structure

```
php/
├── index.php, login.php, register.php, logout.php, home.php  (ROOT - Keep these)
├── README.md  (ROOT - Keep this)
│
├── config/          (Configuration)
├── includes/        (Core PHP classes)
├── assets/          (CSS, JS, images)
├── admin/           (Admin pages)
├── nurse/           (Nurse pages)
├── api/             (API endpoints)
├── sql/             (ALL SQL scripts) ← NEW
├── utils/           (Utility/test scripts) ← NEW
└── docs/            (Documentation) ← NEW
```

## Manual Reorganization Steps

### Step 1: Create Folders
Create these folders in `php/`:
- `sql/`
- `docs/`
- `utils/`
- `admin/docs/`
- `nurse/docs/`

### Step 2: Move SQL Files
Move all `*.sql` files to `sql/`:
- `database_update.sql` → `sql/database_update.sql`
- `database_nurse_profile_update.sql` → `sql/database_nurse_profile_update.sql`
- `database_nurse_profile_update_simple.sql` → `sql/database_nurse_profile_update_simple.sql`
- `database_ward_update.sql` → `sql/database_ward_update.sql`
- `database_requests_update.sql` → `sql/database_requests_update.sql`
- `fix_availability_table.sql` → `sql/fix_availability_table.sql`

### Step 3: Move Documentation
Move all `*.md` files (except README.md) to `docs/`:
- `INSTALLATION.md` → `docs/INSTALLATION.md`
- `TROUBLESHOOTING.md` → `docs/TROUBLESHOOTING.md`
- `TESTING_GUIDE.md` → `docs/TESTING_GUIDE.md`
- `QUICK_START.md` → `docs/QUICK_START.md`
- `QUICK_TEST.md` → `docs/QUICK_TEST.md`
- `HOME_PAGE_GUIDE.md` → `docs/HOME_PAGE_GUIDE.md`
- `FIX_LOGIN.md` → `docs/FIX_LOGIN.md`
- `FIX_REGISTRATION_ERROR.md` → `docs/FIX_REGISTRATION_ERROR.md`
- `ADMIN_CREDENTIALS.md` → `docs/ADMIN_CREDENTIALS.md`
- `INSTALL_REQUESTS_TABLES.md` → `docs/INSTALL_REQUESTS_TABLES.md`
- `FOLDER_STRUCTURE.md` → `docs/FOLDER_STRUCTURE.md`
- `REORGANIZATION_GUIDE.md` → `docs/REORGANIZATION_GUIDE.md`

### Step 4: Move Utility Files
Move utility/test files to `utils/`:
- `create_admin.php` → `utils/create_admin.php`
- `debug_home.php` → `utils/debug_home.php`
- `debug_login.php` → `utils/debug_login.php`
- `test.php` → `utils/test.php`
- `test_home.php` → `utils/test_home.php`
- `install_requests_tables.php` → `utils/install_requests_tables.php`

### Step 5: Move Admin Documentation
Move `admin/*.md` to `admin/docs/`:
- All `.md` files in `admin/` → `admin/docs/`

### Step 6: Move Nurse Documentation
Move `nurse/*.md` to `nurse/docs/`:
- All `.md` files in `nurse/` → `nurse/docs/`

## Path Updates Needed

After moving files, update these references:

### SQL Script References
If any PHP files reference SQL scripts, update paths:
- `database_update.sql` → `sql/database_update.sql`

### Utility Script References
If any files reference utility scripts:
- `create_admin.php` → `utils/create_admin.php`

## Files That Stay in Root

✅ **Keep these in root:**
- `index.php`
- `login.php`
- `register.php`
- `logout.php`
- `home.php`
- `README.md`
- `.htaccess`

## Verification

After reorganization, verify:
1. All SQL files are in `sql/`
2. All docs (except README.md) are in `docs/`
3. All utility files are in `utils/`
4. Admin docs are in `admin/docs/`
5. Nurse docs are in `nurse/docs/`
6. Root only has essential files

