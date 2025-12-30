# Hospital Nurse Scheduling System - Complete Overview

## System Architecture

```
┌─────────────────────────────────────────────────────────────┐
│                    SYSTEM COMPONENTS                         │
└─────────────────────────────────────────────────────────────┘

┌──────────────┐         ┌──────────────┐         ┌──────────────┐
│   Frontend   │         │   Backend    │         │  Database    │
│              │         │              │         │              │
│ - PHP Pages  │◄───────►│ - PHP Logic  │◄───────►│ - MySQL      │
│ - HTML/CSS   │         │ - Node.js    │         │ - SQLite     │
│ - JavaScript │         │ - Express    │         │              │
└──────────────┘         └──────────────┘         └──────────────┘
```

## Complete System Flow

### 1. **User Registration & Authentication**

#### Registration Flow (Nurses)
```
Nurse fills registration form
    ↓
System validates input
    ↓
Creates user account (role: 'nurse')
    ↓
Creates nurse record (approved: 0)
    ↓
Saves qualifications, shift preferences, availability
    ↓
Status: Pending Admin Approval
    ↓
Nurse cannot login until approved
```

#### Login Flow
```
User enters email + password
    ↓
System validates credentials
    ↓
Checks if nurse is approved (if role = 'nurse')
    ↓
Creates PHP session
    ↓
Role-based redirection:
    - Admin → Admin Dashboard
    - Nurse → Nurse Home Page
```

### 2. **Admin Dashboard Workflow**

```
Admin logs in
    ↓
Views system statistics:
    - Total Nurses
    - Total Wards
    - Shift Templates
    - Active Patients
    - Upcoming Shifts
    - Pending Approvals
    ↓
Quick Actions:
    - Manage Wards
    - Manage Nurses
    - Approve Nurses
    - Shift Templates
    - View Schedules
    - Auto Schedule (Generate)
```

### 3. **Ward Management Workflow**

```
Admin → Ward Management
    ↓
View all wards (Table + Cards)
    ↓
┌─────────┬─────────┬─────────┐
│  Add    │  Edit   │ Delete  │
│  Ward   │  Ward   │  Ward   │
└────┬────┴────┬────┴────┬────┘
     │         │         │
     ▼         ▼         ▼
  Fill form  Modify   Confirm
     │         │         │
     ▼         ▼         ▼
  Save to   Update   Check for
  Database  Database  patients
```

**Ward Data Stored:**
- Name, Capacity, Location, Description
- **Current Patient Count** (manually updated)
- **Required Nurses Per Shift** (for scheduling)
- **Scheduling Priority** (1-5, for priority-based scheduling)

**Patient Count Management:**
- Manual update via quick edit button
- Calculated from patient records
- System uses maximum of both
- Shows occupancy rate and available beds

### 4. **Nurse Approval Workflow**

```
Admin → Approve Nurses
    ↓
View pending registrations:
    - Name, Email, Employee ID
    - Qualifications
    - Registration date
    ↓
┌─────────────┬─────────────┐
│   Approve   │   Reject    │
└──────┬──────┴──────┬──────┘
       │            │
       ▼            ▼
  Set approved=1  Delete
  Set status=active  record
       │
       ▼
  Nurse can now login
```

### 5. **Automatic Schedule Generation**

```
Admin → Dashboard → Auto Schedule Button
    ↓
Modal opens:
    - Select Start Date
    - Select End Date
    - Enter Nurses Per Shift (default: 2)
    ↓
Click "Generate Schedule"
    ↓
Algorithm Process:
    1. Get all approved active nurses
    2. Get all wards (sorted by priority: 1→5)
    3. Get all shift templates
    4. For each date in range:
       - For each ward (priority order):
         - For each shift:
           - Get required nurses (from ward config)
           - Find available nurses (not assigned today)
           - Sort by workload (least assigned first)
           - Assign nurses to ward/shift/date
    5. Save all assignments to database
    ↓
Success message with count
    ↓
View schedules in "View Schedules" page
```

**Scheduling Algorithm Features:**
- **Priority-based**: Higher priority wards scheduled first
- **Ward-specific**: Each ward uses its `required_nurses_per_shift`
- **Workload balancing**: Distributes shifts evenly
- **No double shifts**: One shift per nurse per day
- **Patient-aware**: Considers ward patient count for priority

### 6. **Data Flow Diagram**

```
┌─────────────┐
│   Users     │ (Admin/Nurse accounts)
└──────┬──────┘
       │
       ├──► Nurses (Extended info, approval status)
       │         │
       │         ├──► Qualifications
       │         ├──► Shift Preferences
       │         └──► Availability
       │
       └──► Wards
              │
              ├──► Capacity
              ├──► Current Patient Count
              ├──► Required Nurses/Shift
              ├──► Scheduling Priority
              │
              └──► Patients (with priority 1-5)
                     │
                     └──► Affects ward patient count

┌─────────────┐
│   Shifts    │ (Morning, Afternoon, Night)
└──────┬──────┘
       │
       └──► Schedules
              │
              ├──► Nurse ID
              ├──► Ward ID
              ├──► Shift ID
              ├──► Date
              └──► Status
```

## Key Features

### 1. **Authentication & Authorization**
- **Login**: Email + password
- **Registration**: Complete nurse profile with admin approval
- **Sessions**: PHP sessions for authentication
- **Role-based**: Admin vs Nurse access

### 2. **Ward Management**
- **CRUD Operations**: Add, Edit, Delete wards
- **Patient Count**: Manual + automatic tracking
- **Scheduling Config**: Nurses per shift, priority
- **Visual Display**: Table + card views

### 3. **Nurse Management**
- **Registration**: Full profile with qualifications
- **Approval System**: Admin must approve before login
- **Preferences**: Shift preferences, availability
- **Status Tracking**: Active, inactive, on leave

### 4. **Automatic Scheduling**
- **Backtracking Algorithm**: Optimal assignment
- **Priority-based**: Critical wards first
- **Workload Balancing**: Even distribution
- **Constraint Handling**: No double shifts, no consecutive nights

### 5. **Patient Management**
- **Priority System**: 1 (highest) to 5 (lowest)
- **Ward Assignment**: Links to wards
- **Count Tracking**: Affects ward occupancy

## Database Structure

### Core Tables
1. **users**: Authentication (admin/nurse)
2. **nurses**: Extended nurse info + approval
3. **wards**: Ward info + scheduling config
4. **patients**: Patient records with priority
5. **shifts**: Shift templates (Morning, Afternoon, Night)
6. **availability**: Nurse availability preferences
7. **schedules**: Generated nurse assignments
8. **nurse_shift_preferences**: Nurse shift preferences

### Key Relationships
- Users ↔ Nurses (1:1)
- Wards ↔ Patients (1:N)
- Wards ↔ Schedules (1:N)
- Nurses ↔ Schedules (1:N)
- Shifts ↔ Schedules (1:N)

## User Roles & Permissions

### Admin
- ✅ Full system access
- ✅ Manage wards (add/edit/delete)
- ✅ Manage nurses (view/approve)
- ✅ Manage patients (add/edit/delete)
- ✅ Configure shifts
- ✅ Generate schedules
- ✅ View all schedules
- ✅ System statistics

### Nurse
- ✅ View own schedule
- ✅ Register account (pending approval)
- ✅ Update profile
- ❌ Cannot manage wards
- ❌ Cannot generate schedules
- ❌ Cannot approve other nurses

## Typical Workflow Scenarios

### Scenario 1: New Nurse Registration
1. Nurse visits registration page
2. Fills form (name, employee ID, email, password, qualifications, preferences, availability)
3. Submits registration
4. System creates account (pending approval)
5. Admin reviews in "Approve Nurses"
6. Admin approves
7. Nurse can now login

### Scenario 2: Daily Schedule Generation
1. Admin logs in
2. Checks ward patient counts (updates if needed)
3. Reviews ward priorities
4. Clicks "Auto Schedule"
5. Selects date range (e.g., next 2 weeks)
6. Sets nurses per shift (or uses ward-specific values)
7. Clicks "Generate"
8. System creates schedules for all wards/shifts
9. Admin reviews in "View Schedules"
10. Nurses can view their assignments

### Scenario 3: Ward Management
1. Admin → Ward Management
2. Adds new ward (e.g., "ICU")
3. Sets capacity: 10 beds
4. Sets required nurses: 3 per shift
5. Sets priority: 1 (highest)
6. Updates patient count daily
7. System uses this for scheduling priority

## Scheduling Priority Logic

```
Priority 1 Wards (ICU, Emergency)
    ↓ (Scheduled first)
Priority 2 Wards (Critical Care)
    ↓
Priority 3 Wards (General)
    ↓
Priority 4 Wards (Recovery)
    ↓
Priority 5 Wards (Administrative)
    ↓ (Scheduled last)
```

**Within each priority:**
- Each ward gets its `required_nurses_per_shift`
- Nurses assigned by workload (least assigned first)
- No double shifts per day
- Workload distributed evenly

## Data Integrity

### Constraints
- Unique ward names
- Unique employee IDs
- Unique email addresses
- Patient count ≤ ward capacity
- Priority between 1-5
- One shift per nurse per day

### Validations
- Email format
- Password strength (min 6 chars)
- Required fields
- Data type checks
- Foreign key constraints

## Security Features

1. **Password Hashing**: bcrypt (10 rounds)
2. **Input Sanitization**: All user inputs cleaned
3. **SQL Injection Prevention**: Prepared statements
4. **Session Management**: PHP sessions
5. **Role-based Access**: Admin vs Nurse
6. **Approval System**: Nurses can't login until approved

## System Capabilities

### What the System Can Do

✅ **User Management**
- Register nurses with full profiles
- Admin approval workflow
- Role-based authentication

✅ **Ward Management**
- Add/edit/delete wards
- Track patient counts
- Configure scheduling requirements
- Set priority levels

✅ **Scheduling**
- Automatic schedule generation
- Priority-based assignment
- Workload balancing
- Constraint handling

✅ **Patient Management**
- Add/edit patients
- Priority tracking (1-5)
- Ward assignment
- Discharge tracking

✅ **Reporting**
- System statistics
- Ward occupancy
- Schedule views
- Nurse assignments

## Current System Status

### ✅ Completed Features
- [x] User authentication (login/register)
- [x] Admin dashboard with statistics
- [x] Ward management (CRUD)
- [x] Patient count tracking
- [x] Scheduling priority system
- [x] Required nurses per shift
- [x] Nurse approval workflow
- [x] Automatic schedule generation
- [x] Role-based access control
- [x] Database schema with relationships

### 🔄 Ready to Use
- Login/Registration pages
- Admin dashboard
- Ward management
- Nurse approval
- Schedule generation
- View schedules

## Next Steps (Optional Enhancements)

- [ ] Edit/Delete functionality for schedules
- [ ] Nurse profile management
- [ ] Shift template management (add/edit)
- [ ] Patient management (add/edit/delete)
- [ ] Schedule export (PDF/Excel)
- [ ] Email notifications
- [ ] Leave management
- [ ] Advanced scheduling constraints

## How to Use the System

### For Admins:
1. **Login** → Admin Dashboard
2. **Approve Nurses** → Review pending registrations
3. **Manage Wards** → Configure wards with priorities
4. **Generate Schedule** → Auto-generate schedules
5. **View Schedules** → Review and manage

### For Nurses:
1. **Register** → Create account (wait for approval)
2. **Login** → After approval
3. **View Schedule** → See assigned shifts

The system is fully functional and ready to use!

