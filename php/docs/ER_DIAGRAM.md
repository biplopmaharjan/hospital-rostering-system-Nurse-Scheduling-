# Entity Relationship Diagram - Nurse Scheduling System

## Visual ER Diagram (ASCII Art)

```
┌─────────────────────────────────────────────────────────────────────────┐
│                         DATABASE SCHEMA                                 │
└─────────────────────────────────────────────────────────────────────────┘

┌──────────────┐
│    users     │
├──────────────┤
│ id (PK)      │──┐
│ username     │  │
│ email        │  │ 1:1
│ password     │  │
│ role         │  │
│ full_name    │  │
│ created_at   │  │
└──────────────┘  │
                  │
                  │
┌──────────────┐  │
│   nurses     │◄─┘
├──────────────┤
│ id (PK)      │──┐
│ user_id (FK) │  │
│ employee#    │  │ 1:N
│ phone        │  │
│ hire_date    │  │
│ status       │  │
└──────────────┘  │
                  │
                  │
┌──────────────┐  │         ┌──────────────┐
│ availability │◄─┘         │   shifts     │
├──────────────┤            ├──────────────┤
│ id (PK)      │            │ id (PK)      │──┐
│ nurse_id(FK) │            │ name         │  │
│ date         │            │ start_time   │  │
│ shift_id(FK) │────────────│ end_time     │  │ 1:N
│ available    │            │ description  │  │
│ reason       │            └──────────────┘  │
└──────────────┘                              │
                                               │
┌──────────────┐                              │
│   wards      │                              │
├──────────────┤                              │
│ id (PK)      │──┐                           │
│ name         │  │                           │
│ capacity     │  │ 1:N                       │
│ location     │  │                           │
│ description  │  │                           │
└──────────────┘  │                           │
                  │                           │
                  │                           │
┌──────────────┐  │                           │
│  patients    │◄─┘                           │
├──────────────┤                              │
│ id (PK)      │                              │
│ name         │                              │
│ ward_id (FK) │                              │
│ priority     │                              │
│ condition    │                              │
│ admission    │                              │
│ discharge    │                              │
└──────────────┘                              │
                                               │
┌──────────────┐                              │
│  schedules   │◄──────────────────────────────┘
├──────────────┤
│ id (PK)      │
│ nurse_id(FK) │──┐
│ ward_id (FK) │  │
│ shift_id(FK) │──┘
│ date         │
│ status       │
│ created_at   │
│ updated_at   │
└──────────────┘
```

## Relationship Details

### 1. users ↔ nurses (1:1)
- **Relationship**: One-to-One
- **Description**: Each nurse has exactly one user account for authentication
- **Foreign Key**: `nurses.user_id` → `users.id`
- **Constraint**: `nurses.user_id` is UNIQUE
- **Cascade**: DELETE CASCADE (deleting user deletes nurse record)

### 2. nurses ↔ availability (1:N)
- **Relationship**: One-to-Many
- **Description**: A nurse can have multiple availability records
- **Foreign Key**: `availability.nurse_id` → `nurses.id`
- **Cascade**: DELETE CASCADE

### 3. nurses ↔ schedules (1:N)
- **Relationship**: One-to-Many
- **Description**: A nurse can have multiple schedule assignments
- **Foreign Key**: `schedules.nurse_id` → `nurses.id`
- **Cascade**: DELETE CASCADE
- **Constraint**: UNIQUE(nurse_id, date, shift_id) - One shift per nurse per day

### 4. wards ↔ patients (1:N)
- **Relationship**: One-to-Many
- **Description**: A ward can have multiple patients
- **Foreign Key**: `patients.ward_id` → `wards.id`
- **Cascade**: DELETE CASCADE
- **Note**: Patient count per ward calculated via COUNT query

### 5. wards ↔ schedules (1:N)
- **Relationship**: One-to-Many
- **Description**: A ward can have multiple schedule assignments
- **Foreign Key**: `schedules.ward_id` → `wards.id`
- **Cascade**: DELETE CASCADE

### 6. shifts ↔ schedules (1:N)
- **Relationship**: One-to-Many
- **Description**: A shift type can have multiple schedule assignments
- **Foreign Key**: `schedules.shift_id` → `shifts.id`
- **Cascade**: DELETE RESTRICT (cannot delete shift if schedules exist)

### 7. shifts ↔ availability (1:N)
- **Relationship**: One-to-Many
- **Description**: A shift can be referenced in multiple availability records
- **Foreign Key**: `availability.shift_id` → `shifts.id`
- **Cascade**: DELETE SET NULL (if shift deleted, availability.shift_id becomes NULL)

## Key Constraints

### Primary Keys
- All tables have `id` as PRIMARY KEY (AUTOINCREMENT)

### Unique Constraints
- `users.username` - UNIQUE
- `users.email` - UNIQUE
- `nurses.user_id` - UNIQUE (one-to-one with users)
- `nurses.employee_number` - UNIQUE
- `wards.name` - UNIQUE
- `shifts.name` - UNIQUE
- `schedules(nurse_id, date, shift_id)` - UNIQUE (one shift per nurse per day)
- `availability(nurse_id, date, shift_id)` - UNIQUE

### Check Constraints
- `users.role` IN ('admin', 'nurse')
- `nurses.status` IN ('active', 'inactive', 'on_leave')
- `patients.priority` BETWEEN 1 AND 5
- `schedules.status` IN ('assigned', 'confirmed', 'cancelled')
- `availability.available` BOOLEAN (0 or 1)

## Data Flow

### Creating a Schedule
1. Check `nurses` table for active nurses
2. Check `availability` table for nurse availability on target date/shift
3. Check `schedules` table to ensure nurse not already assigned
4. Check `wards` table for ward capacity
5. Check `patients` table for patient count per ward
6. Insert into `schedules` table

### Patient Count per Ward
- Calculated dynamically: `COUNT(patients WHERE ward_id = X AND discharge_date IS NULL)`
- Stored in `wards.capacity` (maximum capacity)
- Available beds = `capacity - current_patients`

### Nurse Availability
- Stored in `availability` table
- Can be shift-specific (`shift_id` specified) or general (`shift_id` NULL)
- Used during schedule generation to filter available nurses

## Indexes

For performance optimization:
- `idx_schedules_date` - Fast date range queries
- `idx_schedules_nurse_date` - Fast nurse schedule lookups
- `idx_availability_nurse_date` - Fast availability checks
- `idx_patients_ward` - Fast patient count per ward
- `idx_patients_discharge` - Filter active patients
- `idx_patients_priority` - Sort by priority

