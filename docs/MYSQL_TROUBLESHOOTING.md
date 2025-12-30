# MySQL/MariaDB Troubleshooting Guide

## Common Import Errors and Solutions

### Error: "condition" is a reserved keyword

**Error Message:**
```
#1064 - You have an error in your SQL syntax... near 'condition TEXT'
```

**Cause:** `condition` is a reserved keyword in MySQL/MariaDB.

**Solution:** The schema file now uses backticks to escape the reserved keyword: `` `condition` ``

If you still encounter this error:
1. Make sure you're using the latest `DATABASE_SCHEMA_MYSQL.sql` file
2. The column is defined as `` `condition` TEXT `` (with backticks)

### Error: CHECK constraint not supported

**Error Message:**
```
#3819 - Check constraint is violated
```

**Cause:** Older MySQL versions (< 8.0.16) don't fully support CHECK constraints.

**Solution:** 
- For MySQL 8.0.16+ or MariaDB 10.2+: CHECK constraints are supported
- For older versions: Remove the CHECK constraint and enforce it in application code

To remove CHECK constraint, change:
```sql
priority INT NOT NULL CHECK(priority BETWEEN 1 AND 5),
```

To:
```sql
priority INT NOT NULL,
```

### Error: Foreign key constraint fails

**Error Message:**
```
#1215 - Cannot add foreign key constraint
```

**Causes:**
1. Referenced table doesn't exist
2. Referenced column doesn't exist
3. Data types don't match
4. Storage engine is not InnoDB

**Solution:**
1. Make sure all tables are created in the correct order
2. Verify all referenced tables exist before creating foreign keys
3. Ensure both tables use InnoDB engine
4. Check that data types match (INT to INT, not INT to VARCHAR)

### Error: Table already exists

**Error Message:**
```
#1050 - Table 'table_name' already exists
```

**Solution:**
1. Drop existing tables:
```sql
DROP TABLE IF EXISTS schedules;
DROP TABLE IF EXISTS availability;
DROP TABLE IF EXISTS patients;
DROP TABLE IF EXISTS shifts;
DROP TABLE IF EXISTS wards;
DROP TABLE IF EXISTS nurses;
DROP TABLE IF EXISTS users;
```

2. Then re-import the schema

### Error: Unknown database

**Error Message:**
```
#1049 - Unknown database 'hospital_scheduling'
```

**Solution:**
1. Create the database first:
```sql
CREATE DATABASE hospital_scheduling 
CHARACTER SET utf8mb4 
COLLATE utf8mb4_unicode_ci;
```

2. Select the database:
```sql
USE hospital_scheduling;
```

3. Then import the schema

### Error: Access denied

**Error Message:**
```
#1045 - Access denied for user
```

**Solution:**
1. Check MySQL username and password
2. Verify user has CREATE and INSERT privileges
3. For XAMPP, default user is `root` with empty password

### Error: Duplicate entry

**Error Message:**
```
#1062 - Duplicate entry for key
```

**Cause:** Trying to insert data that already exists (unique constraint violation).

**Solution:** 
- The schema uses `INSERT IGNORE` which should prevent this
- If error persists, the data might already exist - this is normal

## Reserved Keywords in MySQL

Common reserved keywords that might cause issues:
- `condition` - Use backticks: `` `condition` ``
- `date` - Usually safe, but can use backticks if needed
- `status` - Usually safe
- `order` - Reserved, avoid as column name
- `group` - Reserved, avoid as column name
- `select` - Reserved, avoid as column name

**Best Practice:** Use backticks around column names if unsure:
```sql
`condition` TEXT,
`date` DATE,
```

## Version Compatibility

### MySQL 8.0+
- ✅ Full CHECK constraint support
- ✅ All features supported

### MySQL 5.7
- ⚠️ Limited CHECK constraint support (parsed but not enforced)
- ✅ All other features supported

### MariaDB 10.2+
- ✅ Full CHECK constraint support
- ✅ All features supported

### MariaDB 10.1 and below
- ⚠️ No CHECK constraint support
- ✅ All other features supported

## Import Steps (Correct Order)

1. **Create Database:**
```sql
CREATE DATABASE hospital_scheduling 
CHARACTER SET utf8mb4 
COLLATE utf8mb4_unicode_ci;
USE hospital_scheduling;
```

2. **Import Schema:**
   - Use phpMyAdmin Import tab
   - Select `DATABASE_SCHEMA_MYSQL.sql`
   - Click "Go"

3. **Verify:**
```sql
SHOW TABLES;
SELECT COUNT(*) FROM users;
```

## Quick Fix Script

If you encounter errors, run this to clean and recreate:

```sql
-- Drop all tables (in reverse order of dependencies)
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS schedules;
DROP TABLE IF EXISTS availability;
DROP TABLE IF EXISTS patients;
DROP TABLE IF EXISTS shifts;
DROP TABLE IF EXISTS wards;
DROP TABLE IF EXISTS nurses;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

-- Then re-import DATABASE_SCHEMA_MYSQL.sql
```

## Still Having Issues?

1. Check MySQL/MariaDB version: `SELECT VERSION();`
2. Verify storage engine: `SHOW TABLE STATUS WHERE Name = 'patients';`
3. Check error log: Usually in XAMPP at `xampp/mysql/data/*.err`
4. Try importing table by table instead of all at once

