# Database Design Summary - Nurse Scheduling System

## Overview

This document provides a quick reference for the database design of the Hospital Nurse Scheduling System.

## Core Tables

### 1. **users** - Authentication & User Accounts
- Stores login credentials for both admins and nurses
- Fields: id, username, email, password, role, full_name
- **Role**: 'admin' or 'nurse'

### 2. **nurses** - Nurse Information
- Extended information for nurses (linked to users)
- Fields: id, user_id, employee_number, phone, hire_date, status
- **Status**: 'active', 'inactive', 'on_leave'
- **Relationship**: 1:1 with users (via user_id)

### 3. **wards** - Hospital Wards
- Ward/department information
- Fields: id, name, capacity, location, description
- **Patient Count**: Calculated via COUNT query on patients table

### 4. **patients** - Patient Records
- Patient information with priority levels
- Fields: id, name, ward_id, priority (1-5), condition, admission_date, discharge_date
- **Priority**: 1 (highest) to 5 (lowest)
- **Relationship**: Many-to-One with wards

### 5. **shifts** - Shift Definitions
- Standard shift types and times
- Fields: id, name, start_time, end_time, description
- **Default Shifts**: Morning (06:00-14:00), Afternoon (14:00-22:00), Night (22:00-06:00)

### 6. **availability** - Nurse Availability
- Nurse availability and preferences
- Fields: id, nurse_id, date, shift_id, available, reason
- **Available**: 1 (available) or 0 (unavailable)
- **Relationship**: Many-to-One with nurses and shifts

### 7. **schedules** - Generated Schedules
- Final nurse shift assignments
- Fields: id, nurse_id, ward_id, shift_id, date, status
- **Status**: 'assigned', 'confirmed', 'cancelled'
- **Constraint**: UNIQUE(nurse_id, date, shift_id) - One shift per nurse per day

## Key Relationships

```
users (1) ──────── (1) nurses
  │
  │ (via user_id)
  │
  └──> schedules (N) ──── (1) wards
  │                    │
  │                    └─── (N) patients
  │
  └──> availability (N) ──── (1) shifts
                              │
                              └─── (N) schedules
```

## Important Queries

### Patient Count per Ward
```sql
SELECT 
    w.id, w.name, w.capacity,
    COUNT(p.id) as current_patients,
    (w.capacity - COUNT(p.id)) as available_beds
FROM wards w
LEFT JOIN patients p ON w.id = p.ward_id AND p.discharge_date IS NULL
GROUP BY w.id, w.name, w.capacity;
```

### Nurse Schedule with Details
```sql
SELECT s.*, u.full_name, w.name as ward_name, sh.name as shift_name
FROM schedules s
JOIN nurses n ON s.nurse_id = n.id
JOIN users u ON n.user_id = u.id
JOIN wards w ON s.ward_id = w.id
JOIN shifts sh ON s.shift_id = sh.id
WHERE s.date BETWEEN ? AND ?;
```

### Available Nurses for Shift
```sql
SELECT n.*, u.full_name
FROM nurses n
JOIN users u ON n.user_id = u.id
WHERE n.status = 'active'
AND NOT EXISTS (
    SELECT 1 FROM schedules s 
    WHERE s.nurse_id = n.id 
    AND s.date = ? 
    AND s.shift_id = ?
)
AND (
    SELECT available FROM availability 
    WHERE nurse_id = n.id 
    AND date = ? 
    AND (shift_id = ? OR shift_id IS NULL)
) = 1;
```

## Business Rules

1. **One Shift Per Day**: A nurse cannot be assigned to multiple shifts on the same date
2. **Availability Check**: Schedule generation must respect nurse availability
3. **Ward Capacity**: Patient count cannot exceed ward capacity
4. **Active Patients Only**: Only patients with `discharge_date IS NULL` are counted
5. **Shift Deletion**: Cannot delete a shift if schedules reference it (RESTRICT)

## Data Integrity

- **Cascade Deletes**: 
  - Delete user → deletes nurse → deletes availability & schedules
  - Delete ward → deletes patients & schedules
- **Set NULL**: Delete shift → sets availability.shift_id to NULL
- **Restrict**: Cannot delete shift if schedules exist

## Files

- `docs/DATABASE_DESIGN.md` - Complete design documentation
- `docs/DATABASE_SCHEMA.sql` - SQL schema file
- `docs/ER_DIAGRAM.md` - Visual ER diagram
- `scripts/init-db.js` - Database initialization script

