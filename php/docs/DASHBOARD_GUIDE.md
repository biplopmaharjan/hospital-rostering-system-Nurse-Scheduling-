# Admin Dashboard Guide

## Overview

The Admin Dashboard provides a comprehensive interface for managing the hospital nurse scheduling system.

## Features

### 1. System Statistics

The dashboard displays real-time statistics:
- **Total Nurses**: Count of approved active nurses
- **Total Wards**: Number of hospital wards
- **Shift Templates**: Number of defined shift types
- **Active Patients**: Current patients in the system
- **Upcoming Shifts**: Schedules in the next 7 days
- **Pending Approvals**: Nurses waiting for approval

### 2. Navigation Menu

Sidebar navigation provides quick access to:
- 📊 **Dashboard**: Main overview page
- 🏥 **Ward Management**: Manage hospital wards
- 👥 **Nurse Management**: View and manage nurses
- ✅ **Approve Nurses**: Review pending registrations
- ⏰ **Shift Templates**: Configure shift types
- 📅 **View Schedules**: View and manage schedules
- 🩺 **Patient Management**: Manage patient records

### 3. Quick Actions

Action cards provide one-click access to:
- **Manage Wards**: Add, edit, or remove wards
- **Manage Nurses**: View nurse accounts
- **Approve Nurses**: Review pending registrations (shows badge if pending)
- **Shift Templates**: Configure shift types and times
- **View Schedules**: View generated schedules
- **Auto Schedule**: Generate automatic schedules (opens modal)

### 4. Automatic Scheduling

Click the "Auto Schedule" button to:
1. Open scheduling modal
2. Select date range (start and end dates)
3. Specify nurses per shift
4. Generate schedules automatically

**Parameters:**
- **Start Date**: First day of schedule period
- **End Date**: Last day of schedule period
- **Nurses Per Shift**: Number of nurses needed per ward per shift

**Algorithm Features:**
- Distributes workload evenly
- Prevents double shifts per day
- Avoids consecutive night shifts
- Respects nurse availability

## Workflow

### Typical Admin Workflow

1. **Login** → Admin Dashboard
2. **Check Statistics** → View system overview
3. **Approve Nurses** → Review pending registrations
4. **Manage Wards** → Add/edit wards as needed
5. **Configure Shifts** → Set up shift templates
6. **Generate Schedule** → Use Auto Schedule feature
7. **View Schedules** → Review generated schedules
8. **Manage Patients** → Add/edit patient records

### Scheduling Workflow

1. Click **"Auto Schedule"** button
2. Select date range (e.g., next 2 weeks)
3. Set nurses per shift (e.g., 2 nurses per ward)
4. Click **"Generate Schedule"**
5. System generates schedules automatically
6. View results in **"View Schedules"** page

## Pages

### Dashboard (`dashboard.php`)
- Statistics overview
- Quick actions
- System status

### Ward Management (`wards.php`)
- List all wards
- Add/edit/delete wards
- View ward capacity

### Nurse Management (`nurses.php`)
- List all nurses
- View nurse details
- Check approval status

### Approve Nurses (`approve_nurses.php`)
- View pending registrations
- Approve or reject nurses
- See nurse qualifications

### Shift Templates (`shifts.php`)
- View all shift types
- Add/edit shift definitions
- Configure shift times

### View Schedules (`schedules.php`)
- Filter by date range
- View all schedules
- Delete schedules if needed

### Patient Management (`patients.php`)
- List active patients
- View by priority
- Add/edit patients

## Tips

1. **Check Pending Approvals First**: Always check for pending nurse approvals
2. **Set Up Shifts Before Scheduling**: Configure shift templates before generating schedules
3. **Review Generated Schedules**: Always review auto-generated schedules before finalizing
4. **Use Date Filters**: Use date filters in schedules page to view specific periods
5. **Monitor Statistics**: Keep an eye on statistics for system health

## Keyboard Shortcuts

- **Esc**: Close modals
- **Enter**: Submit forms

## Responsive Design

The dashboard is fully responsive and works on:
- Desktop computers
- Tablets
- Mobile devices

Sidebar collapses to horizontal menu on mobile.

