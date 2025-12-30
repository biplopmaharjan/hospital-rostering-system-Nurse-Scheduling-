# PHP Login & Registration System - Installation Guide

## Quick Setup Steps

### 1. Database Setup

Run the database update script in phpMyAdmin:

1. Open phpMyAdmin (`http://localhost/phpmyadmin`)
2. Select `hospital_scheduling` database
3. Go to "SQL" tab
4. Copy and paste contents of `php/database_update.sql`
5. Click "Go"

This will add:
- `approved` and `qualifications` fields to `nurses` table
- `nurse_shift_preferences` table
- `day_of_week` column to `availability` table

### 2. Configure Database Connection

Edit `php/config/database.php`:

```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');        // Your MySQL username
define('DB_PASS', '');            // Your MySQL password
define('DB_NAME', 'hospital_scheduling');
```

### 3. File Permissions

Ensure PHP can write to session directory (usually automatic in XAMPP).

### 4. Access the System

- **Login**: `http://localhost/hospital-staff-rostering-system/php/login.php`
- **Register**: `http://localhost/hospital-staff-rostering-system/php/register.php`
- **Admin Approval**: `http://localhost/hospital-staff-rostering-system/php/admin/approve_nurses.php`

## Testing

### Test Registration

1. Go to register page
2. Fill in:
   - Full Name: "Jane Doe"
   - Employee ID: "NURSE001"
   - Email: "jane@hospital.com"
   - Password: "password123"
   - Qualifications: "RN, BSN"
   - Select shift preferences
   - Select availability days
3. Submit form
4. You should see: "Registration successful! Your account is pending admin approval."

### Test Admin Approval

1. Login as admin (default: admin@hospital.com / admin123)
2. Go to approve_nurses.php
3. You should see pending registrations
4. Click "Approve" for a nurse
5. Nurse can now login

### Test Nurse Login

1. After approval, nurse can login with their email and password
2. They will be redirected to nurse home page

## Troubleshooting

### Error: "Table doesn't exist"
- Run `database_update.sql` first

### Error: "Access denied"
- Check database credentials in `config/database.php`

### Error: "Column doesn't exist"
- Make sure you ran the database update script

### Registration not working
- Check PHP error logs
- Verify all required fields are filled
- Check that shifts table has data

## Default Admin Account

If you haven't set up admin yet, create one:

```sql
INSERT INTO users (username, email, password, role, full_name) 
VALUES ('admin', 'admin@hospital.com', '$2y$10$hashed_password', 'admin', 'Admin User');
```

Or use the Node.js system to create admin accounts.

