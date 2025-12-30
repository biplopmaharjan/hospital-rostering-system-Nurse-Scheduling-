# Database Design - Nurse Scheduling System

## Entity Relationship Diagram (Text Representation)

```
┌─────────────┐         ┌─────────────┐
│    users    │────────▶│   nurses    │
│             │ 1:1     │             │
│ - id (PK)   │         │ - id (PK)   │
│ - username  │         │ - user_id   │
│ - email     │         │ - employee# │
│ - password  │         │ - phone     │
│ - role      │         │ - hire_date │
│ - full_name │         │ - status    │
└─────────────┘         └─────────────┘
                              │
                              │ 1:N
                              │
                              ▼
┌─────────────┐         ┌─────────────┐
│   wards     │         │ availability│
│             │         │             │
│ - id (PK)   │         │ - id (PK)   │
│ - name      │         │ - nurse_id  │
│ - capacity  │         │ - date      │
│ - location  │         │ - available │
└─────────────┘         │ - reason    │
      │                 └─────────────┘
      │ 1:N                    │
      │                        │
      ▼                        │
┌─────────────┐               │
│  patients   │               │
│             │               │
│ - id (PK)   │               │
│ - name      │               │
│ - ward_id   │               │
│ - priority  │               │
└─────────────┘               │
                              │
                              │
┌─────────────┐               │
│   shifts    │               │
│             │               │
│ - id (PK)   │               │
│ - name      │               │
│ - start_time│               │
│ - end_time  │               │
└─────────────┘               │
      │                        │
      │                        │
      └──────────┬─────────────┘
                 │
                 │ N:M
                 ▼
        ┌─────────────┐
        │  schedules  │
        │             │
        │ - id (PK)   │
        │ - nurse_id  │
        │ - ward_id   │
        │ - shift_id  │
        │ - date      │
        │ - status    │
        └─────────────┘
```

## Database Tables

### 1. **users** - User Authentication
Stores login credentials and basic user information for both admins and nurses.

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| id | INTEGER | PRIMARY KEY, AUTOINCREMENT | Unique user identifier |
| username | TEXT | UNIQUE, NOT NULL | Login username |
| email | TEXT | UNIQUE, NOT NULL | Email address |
| password | TEXT | NOT NULL | Hashed password (bcrypt) |
| role | TEXT | NOT NULL, CHECK('admin' OR 'nurse') | User role |
| full_name | TEXT | NOT NULL | Full name |
| created_at | DATETIME | DEFAULT CURRENT_TIMESTAMP | Account creation date |

**Relationships:**
- One-to-One with `nurses` (if role = 'nurse')

---

### 2. **nurses** - Nurse Information
Extended information for nurses (linked to users table).

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| id | INTEGER | PRIMARY KEY, AUTOINCREMENT | Unique nurse identifier |
| user_id | INTEGER | UNIQUE, NOT NULL, FOREIGN KEY | References users.id |
| employee_number | TEXT | UNIQUE | Employee ID number |
| phone | TEXT | | Contact phone number |
| hire_date | DATE | | Date of hire |
| status | TEXT | DEFAULT 'active', CHECK('active' OR 'inactive' OR 'on_leave') | Employment status |
| created_at | DATETIME | DEFAULT CURRENT_TIMESTAMP | Record creation date |

**Relationships:**
- One-to-One with `users` (user_id → users.id)
- One-to-Many with `availability` (nurse_id → nurses.id)
- One-to-Many with `schedules` (nurse_id → nurses.id)

---

### 3. **wards** - Hospital Wards
Information about hospital wards/departments.

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| id | INTEGER | PRIMARY KEY, AUTOINCREMENT | Unique ward identifier |
| name | TEXT | NOT NULL, UNIQUE | Ward name |
| capacity | INTEGER | NOT NULL | Maximum patient capacity |
| location | TEXT | | Ward location/building |
| description | TEXT | | Additional information |
| created_at | DATETIME | DEFAULT CURRENT_TIMESTAMP | Creation date |

**Relationships:**
- One-to-Many with `patients` (ward_id → wards.id)
- One-to-Many with `schedules` (ward_id → wards.id)

**Patient Count:**
- Calculated via: `SELECT COUNT(*) FROM patients WHERE ward_id = ?`

---

### 4. **patients** - Patient Records
Patient information with priority levels.

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| id | INTEGER | PRIMARY KEY, AUTOINCREMENT | Unique patient identifier |
| name | TEXT | NOT NULL | Patient name |
| ward_id | INTEGER | NOT NULL, FOREIGN KEY | References wards.id |
| priority | INTEGER | NOT NULL, CHECK(1-5) | Priority level (1=highest, 5=lowest) |
| condition | TEXT | | Medical condition |
| admission_date | DATETIME | DEFAULT CURRENT_TIMESTAMP | Admission date |
| discharge_date | DATETIME | | Discharge date (NULL if active) |

**Relationships:**
- Many-to-One with `wards` (ward_id → wards.id)

**Patient Count per Ward:**
```sql
SELECT w.id, w.name, COUNT(p.id) as patient_count, w.capacity
FROM wards w
LEFT JOIN patients p ON w.id = p.ward_id AND p.discharge_date IS NULL
GROUP BY w.id, w.name, w.capacity;
```

---

### 5. **shifts** - Shift Definitions
Standard shift types and their time ranges.

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| id | INTEGER | PRIMARY KEY, AUTOINCREMENT | Unique shift identifier |
| name | TEXT | NOT NULL, UNIQUE | Shift name (e.g., 'Morning', 'Afternoon', 'Night') |
| start_time | TIME | NOT NULL | Shift start time (HH:MM:SS) |
| end_time | TIME | NOT NULL | Shift end time (HH:MM:SS) |
| description | TEXT | | Shift description |

**Relationships:**
- One-to-Many with `schedules` (shift_id → shifts.id)

**Sample Data:**
- Morning: 06:00 - 14:00
- Afternoon: 14:00 - 22:00
- Night: 22:00 - 06:00

---

### 6. **availability** - Nurse Availability
Nurse availability and preferences for scheduling.

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| id | INTEGER | PRIMARY KEY, AUTOINCREMENT | Unique availability record |
| nurse_id | INTEGER | NOT NULL, FOREIGN KEY | References nurses.id |
| date | DATE | NOT NULL | Date of availability |
| shift_id | INTEGER | FOREIGN KEY | References shifts.id (NULL = all shifts) |
| available | BOOLEAN | DEFAULT 1 | Available (1) or unavailable (0) |
| reason | TEXT | | Reason if unavailable |
| created_at | DATETIME | DEFAULT CURRENT_TIMESTAMP | Record creation date |

**Relationships:**
- Many-to-One with `nurses` (nurse_id → nurses.id)
- Many-to-One with `shifts` (shift_id → shifts.id)

**Unique Constraint:**
- UNIQUE(nurse_id, date, shift_id) - One availability record per nurse/date/shift

---

### 7. **schedules** - Generated Schedules
Final nurse assignments to shifts and wards.

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| id | INTEGER | PRIMARY KEY, AUTOINCREMENT | Unique schedule identifier |
| nurse_id | INTEGER | NOT NULL, FOREIGN KEY | References nurses.id |
| ward_id | INTEGER | NOT NULL, FOREIGN KEY | References wards.id |
| shift_id | INTEGER | NOT NULL, FOREIGN KEY | References shifts.id |
| date | DATE | NOT NULL | Schedule date |
| status | TEXT | DEFAULT 'assigned', CHECK('assigned' OR 'confirmed' OR 'cancelled') | Schedule status |
| created_at | DATETIME | DEFAULT CURRENT_TIMESTAMP | Assignment creation date |
| updated_at | DATETIME | DEFAULT CURRENT_TIMESTAMP | Last update date |

**Relationships:**
- Many-to-One with `nurses` (nurse_id → nurses.id)
- Many-to-One with `wards` (ward_id → wards.id)
- Many-to-One with `shifts` (shift_id → shifts.id)

**Unique Constraint:**
- UNIQUE(nurse_id, date, shift_id) - One shift per nurse per day

**Business Rules:**
- A nurse cannot be assigned to multiple shifts on the same date
- A nurse cannot be assigned if marked unavailable in `availability` table
- Schedule generation should respect ward capacity and patient count

---

## Relationships Summary

1. **users ↔ nurses**: One-to-One
   - Each nurse has one user account
   - Each user with role='nurse' can have one nurse record

2. **nurses ↔ availability**: One-to-Many
   - A nurse can have multiple availability records
   - Each availability record belongs to one nurse

3. **nurses ↔ schedules**: One-to-Many
   - A nurse can have multiple schedule assignments
   - Each schedule belongs to one nurse

4. **wards ↔ patients**: One-to-Many
   - A ward can have multiple patients
   - Each patient belongs to one ward

5. **wards ↔ schedules**: One-to-Many
   - A ward can have multiple schedule assignments
   - Each schedule is for one ward

6. **shifts ↔ schedules**: One-to-Many
   - A shift type can have multiple schedule assignments
   - Each schedule is for one shift type

7. **shifts ↔ availability**: One-to-Many
   - A shift can have multiple availability records
   - Each availability can specify a shift preference

---

## Key Queries

### Get Patient Count per Ward
```sql
SELECT 
    w.id,
    w.name,
    w.capacity,
    COUNT(p.id) as current_patients,
    (w.capacity - COUNT(p.id)) as available_beds
FROM wards w
LEFT JOIN patients p ON w.id = p.ward_id AND p.discharge_date IS NULL
GROUP BY w.id, w.name, w.capacity;
```

### Get Nurse Schedule with Details
```sql
SELECT 
    s.id,
    s.date,
    n.user_id,
    u.full_name as nurse_name,
    w.name as ward_name,
    sh.name as shift_name,
    sh.start_time,
    sh.end_time,
    s.status
FROM schedules s
JOIN nurses n ON s.nurse_id = n.id
JOIN users u ON n.user_id = u.id
JOIN wards w ON s.ward_id = w.id
JOIN shifts sh ON s.shift_id = sh.id
WHERE s.date BETWEEN ? AND ?
ORDER BY s.date, sh.start_time;
```

### Check Nurse Availability
```sql
SELECT 
    a.date,
    a.available,
    a.reason,
    sh.name as shift_name
FROM availability a
LEFT JOIN shifts sh ON a.shift_id = sh.id
WHERE a.nurse_id = ? 
    AND a.date BETWEEN ? AND ?
    AND a.available = 1
ORDER BY a.date;
```

### Get Nurses Available for a Specific Shift
```sql
SELECT 
    n.id,
    u.full_name,
    n.employee_number
FROM nurses n
JOIN users u ON n.user_id = u.id
LEFT JOIN availability a ON n.id = a.nurse_id 
    AND a.date = ? 
    AND (a.shift_id = ? OR a.shift_id IS NULL)
WHERE n.status = 'active'
    AND (a.available = 1 OR a.id IS NULL)
    AND NOT EXISTS (
        SELECT 1 FROM schedules s 
        WHERE s.nurse_id = n.id 
        AND s.date = ? 
        AND s.shift_id = ?
    );
```

---

## Indexes (Recommended)

```sql
-- Performance indexes
CREATE INDEX idx_schedules_date ON schedules(date);
CREATE INDEX idx_schedules_nurse_date ON schedules(nurse_id, date);
CREATE INDEX idx_availability_nurse_date ON availability(nurse_id, date);
CREATE INDEX idx_patients_ward ON patients(ward_id);
CREATE INDEX idx_patients_discharge ON patients(discharge_date);
```

---

## Data Integrity Rules

1. **Cascade Deletes:**
   - Deleting a user (nurse) → deletes nurse record, availability, and schedules
   - Deleting a ward → deletes patients and schedules
   - Deleting a shift → prevents deletion if schedules exist (or set to NULL)

2. **Check Constraints:**
   - User role must be 'admin' or 'nurse'
   - Patient priority must be 1-5
   - Nurse status must be 'active', 'inactive', or 'on_leave'
   - Schedule status must be 'assigned', 'confirmed', or 'cancelled'

3. **Unique Constraints:**
   - One nurse per shift per date
   - One availability record per nurse/date/shift
   - Unique usernames and emails
   - Unique employee numbers

---

## Migration Notes

When updating from the current schema:
1. Create new `nurses` table and migrate nurse data from `users`
2. Create `shifts` table with standard shift definitions
3. Create `availability` table
4. Update `schedules` to use `shift_id` instead of `shift_type`
5. Add `status` fields where needed
6. Add indexes for performance

