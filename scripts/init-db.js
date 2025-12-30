const db = require('../config/database');

// Create tables
db.serialize(() => {
  // Users table - Authentication and basic user info
  db.run(`CREATE TABLE IF NOT EXISTS users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    username TEXT UNIQUE NOT NULL,
    email TEXT UNIQUE NOT NULL,
    password TEXT NOT NULL,
    role TEXT NOT NULL CHECK(role IN ('admin', 'nurse')),
    full_name TEXT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
  )`);

  // Nurses table - Extended nurse information (linked to users)
  db.run(`CREATE TABLE IF NOT EXISTS nurses (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER UNIQUE NOT NULL,
    employee_number TEXT UNIQUE,
    phone TEXT,
    hire_date DATE,
    status TEXT DEFAULT 'active' CHECK(status IN ('active', 'inactive', 'on_leave')),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
  )`);

  // Wards table - Hospital wards/departments
  db.run(`CREATE TABLE IF NOT EXISTS wards (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT UNIQUE NOT NULL,
    capacity INTEGER NOT NULL,
    location TEXT,
    description TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
  )`);

  // Patients table - Patient records with priority
  db.run(`CREATE TABLE IF NOT EXISTS patients (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    ward_id INTEGER NOT NULL,
    priority INTEGER NOT NULL CHECK(priority BETWEEN 1 AND 5),
    condition TEXT,
    admission_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    discharge_date DATETIME,
    FOREIGN KEY (ward_id) REFERENCES wards(id) ON DELETE CASCADE
  )`);

  // Shifts table - Shift definitions (morning, afternoon, night)
  db.run(`CREATE TABLE IF NOT EXISTS shifts (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT UNIQUE NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    description TEXT
  )`);

  // Availability table - Nurse availability and preferences
  db.run(`CREATE TABLE IF NOT EXISTS availability (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nurse_id INTEGER NOT NULL,
    date DATE NOT NULL,
    shift_id INTEGER,
    available BOOLEAN DEFAULT 1,
    reason TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (nurse_id) REFERENCES nurses(id) ON DELETE CASCADE,
    FOREIGN KEY (shift_id) REFERENCES shifts(id) ON DELETE SET NULL,
    UNIQUE(nurse_id, date, shift_id)
  )`);

  // Schedules table - Generated nurse assignments
  db.run(`CREATE TABLE IF NOT EXISTS schedules (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nurse_id INTEGER NOT NULL,
    ward_id INTEGER NOT NULL,
    shift_id INTEGER NOT NULL,
    date DATE NOT NULL,
    status TEXT DEFAULT 'assigned' CHECK(status IN ('assigned', 'confirmed', 'cancelled')),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (nurse_id) REFERENCES nurses(id) ON DELETE CASCADE,
    FOREIGN KEY (ward_id) REFERENCES wards(id) ON DELETE CASCADE,
    FOREIGN KEY (shift_id) REFERENCES shifts(id) ON DELETE RESTRICT,
    UNIQUE(nurse_id, date, shift_id)
  )`);

  // Create indexes for performance
  db.run(`CREATE INDEX IF NOT EXISTS idx_schedules_date ON schedules(date)`);
  db.run(`CREATE INDEX IF NOT EXISTS idx_schedules_nurse_date ON schedules(nurse_id, date)`);
  db.run(`CREATE INDEX IF NOT EXISTS idx_availability_nurse_date ON availability(nurse_id, date)`);
  db.run(`CREATE INDEX IF NOT EXISTS idx_patients_ward ON patients(ward_id)`);
  db.run(`CREATE INDEX IF NOT EXISTS idx_patients_discharge ON patients(discharge_date)`);

  console.log('Database tables created successfully');

  // Create default admin user (password: admin123)
  const bcrypt = require('bcryptjs');
  const hashedPassword = bcrypt.hashSync('admin123', 10);
  
  db.run(`INSERT OR IGNORE INTO users (username, email, password, role, full_name) 
    VALUES (?, ?, ?, ?, ?)`,
    ['admin', 'admin@hospital.com', hashedPassword, 'admin', 'System Administrator'],
    function(err) {
      if (err) {
        console.error('Error creating admin user:', err);
      } else {
        console.log('Default admin user created (username: admin, password: admin123)');
      }
    }
  );

  // Create standard shifts
  db.run(`INSERT OR IGNORE INTO shifts (name, start_time, end_time, description) VALUES 
    ('Morning', '06:00:00', '14:00:00', 'Morning shift: 6 AM to 2 PM'),
    ('Afternoon', '14:00:00', '22:00:00', 'Afternoon shift: 2 PM to 10 PM'),
    ('Night', '22:00:00', '06:00:00', 'Night shift: 10 PM to 6 AM')`,
    (err) => {
      if (err) {
        console.error('Error creating shifts:', err);
      } else {
        console.log('Standard shifts created');
      }
    }
  );

  // Create sample wards
  db.run(`INSERT OR IGNORE INTO wards (name, capacity, location, description) VALUES 
    ('Emergency', 20, 'Building A, Floor 1', 'Emergency ward for critical patients'),
    ('ICU', 10, 'Building A, Floor 2', 'Intensive Care Unit'),
    ('General Ward A', 30, 'Building B, Floor 1', 'General medical ward'),
    ('General Ward B', 30, 'Building B, Floor 2', 'General medical ward'),
    ('Pediatrics', 25, 'Building C, Floor 1', 'Children ward')`,
    (err) => {
      if (err) {
        console.error('Error creating sample wards:', err);
      } else {
        console.log('Sample wards created');
      }
    }
  );
});

db.close((err) => {
  if (err) {
    console.error('Error closing database:', err);
  } else {
    console.log('Database initialization complete');
  }
});

