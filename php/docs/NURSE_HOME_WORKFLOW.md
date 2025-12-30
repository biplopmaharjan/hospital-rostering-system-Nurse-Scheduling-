# Nurse Home Workflow

## Overview

Complete workflow for nurses to view their schedules, track hours, view ward details, and submit time-off and shift swap requests.

---

## Complete Workflow Diagram

```
┌─────────────────────────────────────────────────────────────┐
│              NURSE HOME WORKFLOW                            │
└─────────────────────────────────────────────────────────────┘

NURSE LOGIN
    ↓
┌─────────────────────────────────────┐
│  NURSE HOME PAGE                    │
├─────────────────────────────────────┤
│                                      │
│  1. View Assigned Shifts            │
│     ├── Current week                │
│     ├── Upcoming shifts             │
│     └── Shift details               │
│                                      │
│  2. View Weekly Hours                │
│     ├── Current hours               │
│     ├── Maximum hours               │
│     └── Progress bar                │
│                                      │
│  3. View Ward Details                │
│     ├── Assigned wards              │
│     ├── Ward locations              │
│     └── Ward capacity               │
│                                      │
│  4. Quick Actions                    │
│     ├── Request Time-Off             │
│     ├── Request Shift Swap          │
│     └── View Requests               │
│                                      │
└──────────────┬──────────────────────┘
               │
               ▼
┌─────────────────────────────────────┐
│  REQUEST TIME-OFF                     │
├─────────────────────────────────────┤
│                                      │
│  1. Select Date Range                │
│     ├── Start date                  │
│     └── End date                    │
│                                      │
│  2. Provide Reason                   │
│     └── Text explanation             │
│                                      │
│  3. System Checks                    │
│     ├── No conflicting shifts       │
│     └── Valid date range            │
│                                      │
│  4. Submit Request                   │
│     └── Status: Pending             │
│                                      │
└──────────────┬──────────────────────┘
               │
               ▼
┌─────────────────────────────────────┐
│  REQUEST SHIFT SWAP                  │
├─────────────────────────────────────┤
│                                      │
│  1. Select Shift to Swap             │
│     └── From assigned shifts        │
│                                      │
│  2. Choose Swap Type                 │
│     ├── Open (anyone can accept)    │
│     └── Specific nurse               │
│                                      │
│  3. Provide Reason                   │
│     └── Text explanation             │
│                                      │
│  4. Submit Request                   │
│     └── Status: Pending             │
│                                      │
└──────────────┬──────────────────────┘
               │
               ▼
┌─────────────────────────────────────┐
│  VIEW REQUESTS                        │
├─────────────────────────────────────┤
│                                      │
│  Time-Off Requests:                  │
│  ├── Pending                         │
│  ├── Approved                        │
│  ├── Rejected                        │
│  └── Cancelled                       │
│                                      │
│  Shift Swap Requests:                │
│  ├── Pending                         │
│  ├── Accepted                        │
│  ├── Rejected                        │
│  └── Expired                         │
│                                      │
└─────────────────────────────────────┘
```

---

## Step-by-Step Process

### Phase 1: Nurse Home Page

#### Step 1.1: Access Home Page
```
Nurse logs in
    ↓
Redirect to nurse/home.php
    ↓
Load nurse profile
    ↓
Display dashboard
```

#### Step 1.2: Display Statistics
```
Calculate:
├── Weekly hours (current week)
├── Shifts count (this week)
├── Upcoming shifts (next 7 days)
└── Assigned wards count
```

#### Step 1.3: Display Current Week Shifts
```
Query: schedules WHERE nurse_id = ? 
       AND date BETWEEN week_start AND week_end
    ↓
Display:
├── Date and day
├── Shift name and time
├── Ward name and location
└── Status
```

#### Step 1.4: Display Upcoming Shifts
```
Query: schedules WHERE nurse_id = ? 
       AND date > today 
       AND date <= next_week
    ↓
Display with "Request Swap" button
```

#### Step 1.5: Display Assigned Wards
```
Query: wards JOIN nurse_ward_assignments
    ↓
Display:
├── Ward name
├── Location
├── Description
└── Capacity
```

---

### Phase 2: Request Time-Off

#### Step 2.1: Access Request Form
```
Click "Request Time-Off" button
    ↓
Navigate to request_timeoff.php
    ↓
Display form
```

#### Step 2.2: Fill Form
```
Enter:
├── Start date (required, >= today)
├── End date (required, >= start date)
└── Reason (required, text)
```

#### Step 2.3: Validation
```
System checks:
├── Start date >= today ✓
├── End date >= start date ✓
└── No conflicting shifts ✓
```

#### Step 2.4: Conflict Check
```
Query: schedules WHERE nurse_id = ?
       AND date BETWEEN start_date AND end_date
    ↓
If conflicts found:
    → Show error: "You have X scheduled shift(s) during this period"
    → Suggest: "Please request a shift swap instead"
    ↓
If no conflicts:
    → Proceed to submit
```

#### Step 2.5: Submit Request
```
INSERT INTO timeoff_requests:
├── nurse_id
├── start_date
├── end_date
├── reason
└── status = 'pending'
    ↓
Success message
    ↓
Redirect or clear form
```

---

### Phase 3: Request Shift Swap

#### Step 3.1: Access Request Form
```
Click "Request Shift Swap" button
    OR
Click "Request Swap" on specific shift
    ↓
Navigate to request_swap.php
    ↓
Display form (pre-filled if shift selected)
```

#### Step 3.2: Select Shift to Swap
```
Load nurse's upcoming shifts
    ↓
Display dropdown:
├── Date - Ward - Shift
└── Select shift to swap
```

#### Step 3.3: Choose Swap Type
```
Option 1: Open Request
    ├── Anyone can accept
    └── No target nurse needed

Option 2: Specific Nurse
    ├── Select target nurse
    └── Select their shift (optional)
```

#### Step 3.4: Provide Reason
```
Enter reason text:
├── Why swap needed
└── Any special requests
```

#### Step 3.5: Submit Request
```
INSERT INTO shift_swap_requests:
├── requester_nurse_id
├── target_nurse_id (NULL if open)
├── schedule_id
├── requested_schedule_id (optional)
├── reason
├── expires_at (7 days from now)
└── status = 'pending'
    ↓
Success message
```

---

### Phase 4: View Requests

#### Step 4.1: Access Requests Page
```
Click "My Requests" button
    ↓
Navigate to requests.php
    ↓
Display tabs: Time-Off | Shift Swaps
```

#### Step 4.2: View Time-Off Requests
```
Query: timeoff_requests WHERE nurse_id = ?
    ↓
Display:
├── Period (start - end)
├── Reason
├── Status (badge)
├── Admin notes (if any)
└── Submitted date
```

#### Step 4.3: View Shift Swap Requests
```
Query: shift_swap_requests WHERE requester_nurse_id = ?
    ↓
Display:
├── Shift details (ward, shift, date)
├── Swap type (open/specific)
├── Target nurse (if specific)
├── Reason
├── Status (badge)
├── Expiration date
└── Admin notes (if any)
```

---

## Features

### 1. Weekly Hours Tracking
- **Display**: Current hours / Maximum hours
- **Progress Bar**: Visual indicator
- **Color Coding**:
  - Green: < 80% of max
  - Yellow: 80-100% of max
  - Red: >= 100% of max

### 2. Shift Display
- **Current Week**: All shifts for this week
- **Upcoming**: Next 7 days
- **Details**: Date, day, shift, time, ward, location
- **Status**: Assigned, confirmed, cancelled

### 3. Ward Information
- **Assigned Wards**: List of wards nurse can work in
- **Details**: Name, location, description, capacity
- **Grid Layout**: Easy to scan

### 4. Request Management
- **Time-Off**: Simple date range selection
- **Shift Swap**: Flexible (open or specific)
- **Status Tracking**: Pending, approved, rejected
- **Admin Notes**: Feedback from admin

---

## User Interface

### Home Page Layout

```
┌─────────────────────────────────────────┐
│  Header: My Schedule                     │
│  Week of [dates]                         │
└─────────────────────────────────────────┘
         │
         ▼
┌─────────────────────────────────────────┐
│  Statistics Cards (4 cards)             │
│  - Weekly Hours                          │
│  - Shifts This Week                      │
│  - Upcoming Shifts                       │
│  - Assigned Wards                        │
└─────────────────────────────────────────┘
         │
         ▼
┌─────────────────────────────────────────┐
│  Quick Actions                           │
│  - Request Time-Off                      │
│  - Request Shift Swap                    │
│  - My Requests                           │
└─────────────────────────────────────────┘
         │
         ▼
┌─────────────────────────────────────────┐
│  This Week's Shifts                      │
│  [Table with shift details]              │
└─────────────────────────────────────────┘
         │
         ▼
┌─────────────────────────────────────────┐
│  Upcoming Shifts                         │
│  [Table with swap buttons]               │
└─────────────────────────────────────────┘
         │
         ▼
┌─────────────────────────────────────────┐
│  My Assigned Wards                      │
│  [Grid of ward cards]                   │
└─────────────────────────────────────────┘
```

---

## Database Tables

### timeoff_requests
- Stores time-off requests
- Fields: nurse_id, start_date, end_date, reason, status
- Status: pending, approved, rejected, cancelled

### shift_swap_requests
- Stores shift swap requests
- Fields: requester_nurse_id, target_nurse_id, schedule_id, reason, status
- Status: pending, accepted, rejected, cancelled, expired

### shift_swap_responses
- Stores responses to swap requests
- Fields: swap_request_id, responding_nurse_id, proposed_schedule_id, status
- For future: Allow nurses to respond to open requests

---

## Integration Points

### With Schedule System
- Reads from `schedules` table
- Shows assigned shifts
- Checks for conflicts

### With Ward System
- Reads from `nurse_ward_assignments`
- Shows assigned wards
- Displays ward details

### With Request System
- Creates time-off requests
- Creates swap requests
- Tracks request status

---

## Best Practices

1. **Check Conflicts**: Always verify no scheduled shifts before time-off
2. **Provide Reasons**: Clear explanations help admin decisions
3. **Plan Ahead**: Submit requests early for better approval chances
4. **Monitor Status**: Check requests page regularly
5. **Use Swap for Conflicts**: If shifts exist, use swap instead of time-off

---

## Success Criteria

✅ **System Working If:**
1. Nurse can view all assigned shifts
2. Weekly hours calculated correctly
3. Ward details displayed
4. Time-off requests submit successfully
5. Shift swap requests submit successfully
6. Request status updates visible
7. No conflicting shifts allowed for time-off

This workflow ensures nurses have full visibility and control over their schedules! 🎯

