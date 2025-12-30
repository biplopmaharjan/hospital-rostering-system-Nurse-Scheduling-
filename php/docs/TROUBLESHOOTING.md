# PHP Pages Not Found - Troubleshooting Guide

## Common Issues and Solutions

### Issue 1: Incorrect URL Path

Your folder name has spaces: `hospital staff rostering system`

**Try these URLs:**

1. **With URL encoding (spaces as %20):**
   ```
   http://localhost/hospital%20staff%20rostering%20system/php/login.php
   ```

2. **With underscores (if you rename folder):**
   ```
   http://localhost/hospital_staff_rostering_system/php/login.php
   ```

3. **Direct path to test:**
   ```
   http://localhost/hospital%20staff%20rostering%20system/php/test.php
   ```

### Issue 2: Apache Not Running

1. Open XAMPP Control Panel
2. Make sure **Apache** is running (green)
3. If not, click "Start" next to Apache

### Issue 3: Check Apache Error Log

1. Open XAMPP Control Panel
2. Click "Logs" next to Apache
3. Check for any errors

### Issue 4: Document Root Issue

Your files should be in:
```
C:\xampp\htdocs\hospital staff rostering system\php\
```

Verify the path exists.

### Issue 5: PHP Not Enabled

1. Check if PHP is working:
   - Go to: `http://localhost/hospital%20staff%20rostering%20system/php/test.php`
   - You should see PHP info

2. If test.php doesn't work, check:
   - PHP is installed (XAMPP includes it)
   - Apache is configured to use PHP

### Issue 6: Folder Name with Spaces

**Best Solution: Rename the folder** (recommended)

1. Close XAMPP
2. Rename folder from:
   - `hospital staff rostering system`
   - To: `hospital-staff-rostering-system` (or `hospital_staff_rostering_system`)

3. Then access:
   ```
   http://localhost/hospital-staff-rostering-system/php/login.php
   ```

### Quick Test Steps

1. **Test PHP is working:**
   ```
   http://localhost/hospital%20staff%20rostering%20system/php/test.php
   ```

2. **Test login page:**
   ```
   http://localhost/hospital%20staff%20rostering%20system/php/login.php
   ```

3. **Check Apache is running:**
   - XAMPP Control Panel → Apache should be green

4. **Check file exists:**
   - Navigate to: `C:\xampp\htdocs\hospital staff rostering system\php\login.php`
   - File should exist

## Alternative: Use Virtual Host (Advanced)

Create a virtual host to avoid path issues:

1. Edit `C:\xampp\apache\conf\extra\httpd-vhosts.conf`
2. Add:
```apache
<VirtualHost *:80>
    ServerName hospital.local
    DocumentRoot "C:/xampp/htdocs/hospital staff rostering system"
    <Directory "C:/xampp/htdocs/hospital staff rostering system">
        Options Indexes FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

3. Edit `C:\Windows\System32\drivers\etc\hosts` (as Administrator):
```
127.0.0.1 hospital.local
```

4. Access: `http://hospital.local/php/login.php`

## Still Not Working?

1. Check XAMPP is installed correctly
2. Verify PHP version: `php -v` in command prompt
3. Check Apache error logs
4. Try accessing: `http://localhost/` (should show XAMPP dashboard)
5. Verify file permissions (Windows usually handles this automatically)

