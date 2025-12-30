# Fix "Invalid email or password" Error

## Quick Fix Steps

### Step 1: Run Debug Script
1. Go to: `http://localhost/.../php/debug_login.php`
2. This will show you exactly what's wrong

### Step 2: Create/Reset Admin User
1. Go to: `http://localhost/.../php/create_admin.php`
2. This will create the admin user with correct password hash
3. You should see: "✅ Admin user created successfully!"

### Step 3: Try Login Again
1. Go to: `http://localhost/.../php/login.php`
2. Use:
   - **Email:** `admin@hospital.com`
   - **Password:** `admin123`

## Common Causes

### 1. Admin User Doesn't Exist
**Solution:** Run `create_admin.php`

### 2. Password Hash is Wrong/Placeholder
**Solution:** Run `create_admin.php` to generate correct hash

### 3. Database Not Connected
**Check:** `php/config/database.php` has correct credentials

### 4. Users Table Doesn't Exist
**Solution:** Import the database schema first

## Step-by-Step Fix

1. **Check Database Connection:**
   ```
   http://localhost/.../php/debug_login.php
   ```

2. **Create Admin User:**
   ```
   http://localhost/.../php/create_admin.php
   ```

3. **Verify Admin Exists:**
   - Check `debug_login.php` output
   - Should show admin user with correct password hash

4. **Login:**
   ```
   http://localhost/.../php/login.php
   Email: admin@hospital.com
   Password: admin123
   ```

## Still Not Working?

### Check Database Credentials
Edit `php/config/database.php`:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');        // Your MySQL username
define('DB_PASS', '');            // Your MySQL password (empty for XAMPP default)
define('DB_NAME', 'hospital_scheduling');
```

### Verify Database Exists
1. Open phpMyAdmin
2. Check if `hospital_scheduling` database exists
3. Check if `users` table exists
4. Check if admin user exists

### Manual SQL Fix
Run this in phpMyAdmin:
```sql
-- Delete existing admin
DELETE FROM users WHERE email = 'admin@hospital.com';

-- Create admin with correct password hash for 'admin123'
INSERT INTO users (username, email, password, role, full_name) 
VALUES (
    'admin', 
    'admin@hospital.com', 
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 
    'admin', 
    'System Administrator'
);
```

**Note:** The hash above is a placeholder. Use `create_admin.php` for correct hash.

