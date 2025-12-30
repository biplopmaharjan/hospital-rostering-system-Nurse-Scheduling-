# Admin Login Credentials

## Default Admin Account

**Email:** `admin@hospital.com`  
**Password:** `admin123`  
**Username:** `admin`

## If Login Doesn't Work

If the default password doesn't work (especially if you imported the MySQL schema), you need to create/reset the admin password.

### Option 1: Use Create Admin Script (Easiest)

1. Access: `http://localhost/.../php/create_admin.php`
2. This will create or update the admin user with the correct password hash
3. Then login with:
   - Email: `admin@hospital.com`
   - Password: `admin123`

### Option 2: Create Admin via SQL

Run this SQL in phpMyAdmin:

```sql
-- Delete existing admin if exists
DELETE FROM users WHERE email = 'admin@hospital.com' OR username = 'admin';

-- Create new admin (password: admin123)
-- Note: This hash is for 'admin123'
INSERT INTO users (username, email, password, role, full_name) 
VALUES (
    'admin', 
    'admin@hospital.com', 
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 
    'admin', 
    'System Administrator'
);
```

**Note:** The hash above is a placeholder. Use `create_admin.php` for correct bcrypt hash.

### Option 3: Generate Password Hash Manually

If you want a different password, use this PHP code:

```php
<?php
echo password_hash('your_password_here', PASSWORD_BCRYPT, ['cost' => 10]);
?>
```

Then update the database:

```sql
UPDATE users 
SET password = 'generated_hash_here' 
WHERE email = 'admin@hospital.com';
```

## Security Note

⚠️ **Important:** Change the default password after first login in production!

## Quick Test

1. Go to: `http://localhost/.../php/create_admin.php`
2. You should see "Admin user created successfully!"
3. Go to: `http://localhost/.../php/login.php`
4. Login with:
   - Email: `admin@hospital.com`
   - Password: `admin123`

