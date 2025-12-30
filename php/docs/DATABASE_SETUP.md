# Database Setup Guide

This guide explains how to set up the database for the Hospital Nurse Scheduling System.

## Database Options

The system supports two database types:
1. **SQLite** (default, for development)
2. **MySQL/MariaDB** (for production or XAMPP)

## SQLite Setup (Default)

### Automatic Setup
```bash
npm run init-db
```

This will:
- Create `hospital_scheduling.db` in the project root
- Create all necessary tables
- Insert sample data
- Create default admin user

### Manual Setup
Use the SQL file: `docs/DATABASE_SCHEMA.sql`

## MySQL/MariaDB Setup (XAMPP)

### Step 1: Create Database
1. Open phpMyAdmin (usually at `http://localhost/phpmyadmin`)
2. Click "New" to create a new database
3. Name it: `hospital_scheduling`
4. Choose collation: `utf8mb4_unicode_ci`
5. Click "Create"

### Step 2: Import Schema
1. In phpMyAdmin, select the `hospital_scheduling` database
2. Click the "Import" tab
3. Click "Choose File"
4. Select: `docs/DATABASE_SCHEMA_MYSQL.sql`
5. Click "Go" to import

### Step 3: Update Database Configuration

If you want to use MySQL instead of SQLite, update `config/database.js`:

```javascript
const mysql = require('mysql2/promise');

const db = mysql.createPool({
  host: 'localhost',
  user: 'root',
  password: '', // Your MySQL password (empty for XAMPP default)
  database: 'hospital_scheduling',
  waitForConnections: true,
  connectionLimit: 10,
  queueLimit: 0
});

module.exports = db;
```

### Step 4: Install MySQL Driver
```bash
npm install mysql2
```

## Key Differences: SQLite vs MySQL

| Feature | SQLite | MySQL/MariaDB |
|---------|--------|---------------|
| File | `hospital_scheduling.db` | Server-based |
| Setup | `npm run init-db` | Import SQL file |
| Auto Increment | `AUTOINCREMENT` | `AUTO_INCREMENT` |
| Data Types | `TEXT`, `INTEGER` | `VARCHAR`, `INT` |
| Foreign Keys | `PRAGMA foreign_keys = ON` | Enabled by default |
| INSERT | `INSERT OR IGNORE` | `INSERT IGNORE` |
| Boolean | `BOOLEAN` | `TINYINT(1)` |

## Default Admin Credentials

After setup, you can login with:
- **Email**: `admin@hospital.com` (or username: `admin`)
- **Password**: `admin123`

⚠️ **Important**: Change the default password in production!

## Troubleshooting

### Error: "PRAGMA foreign_keys = ON" not recognized
- **Cause**: Trying to import SQLite schema into MySQL
- **Solution**: Use `DATABASE_SCHEMA_MYSQL.sql` instead

### Error: "Table already exists"
- **Cause**: Database already initialized
- **Solution**: Drop existing tables or use a new database

### Error: "Access denied for user"
- **Cause**: Wrong MySQL credentials
- **Solution**: Check username/password in database config

### Error: "Unknown database"
- **Cause**: Database not created
- **Solution**: Create database first in phpMyAdmin

## Verification

After setup, verify the database:

### SQLite
```bash
sqlite3 hospital_scheduling.db
.tables
SELECT * FROM users;
```

### MySQL
```sql
USE hospital_scheduling;
SHOW TABLES;
SELECT * FROM users;
```

## Sample Data

The schema includes:
- 1 admin user (default credentials above)
- 3 standard shifts (Morning, Afternoon, Night)
- 5 sample wards (Emergency, ICU, General Ward A/B, Pediatrics)

## Next Steps

1. Start the server: `npm start`
2. Open browser: `http://localhost:3000`
3. Login with admin credentials
4. Create additional users and data as needed

