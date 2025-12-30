# Nurse Profile Management Workflow

## Overview

Complete workflow for managing nurse profiles including qualifications, availability, maximum weekly hours, preferred shifts, and ward assignments.

## Workflow Diagram

```
┌─────────────────────────────────────────────────────────────┐
│              NURSE PROFILE MANAGEMENT                        │
└─────────────────────────────────────────────────────────────┘

Admin → Nurse Management
    ↓
View All Nurses (Table)
    ↓
Click "Manage Profile"
    ↓
┌─────────────────────────────────────────────────┐
│  Profile Management Modal (5 Tabs)             │
├─────────────────────────────────────────────────┤
│                                                  │
│  Tab 1: Profile                                  │
│  - Name, Email, Employee ID (read-only)         │
│  - Phone, Status                                │
│  - Maximum Weekly Hours (1-80)                   │
│  - Hire Date (read-only)                        │
│                                                  │
│  Tab 2: Qualifications                          │
│  - Qualifications & Certifications (text)        │
│  - Used for ward eligibility                    │
│                                                  │
│  Tab 3: Shift Preferences                       │
│  - Morning ☑                                    │
│  - Afternoon ☑                                  │
│  - Night ☐                                      │
│  - Prioritized during scheduling                │
│                                                  │
│  Tab 4: Ward Assignments                        │
│  - ICU ☑                                        │
│  - Emergency ☑                                  │
│  - General Ward A ☐                             │
│  - Only assigned wards considered               │
│                                                  │
│  Tab 5: Availability                            │
│  - Monday ☑                                     │
│  - Tuesday ☑                                    │
│  - ... (days of week)                           │
│  - General weekly availability                  │
│                                                  │
└─────────────────────────────────────────────────┘
    ↓
Save Changes
    ↓
Data Stored in Database
    ↓
Used by Scheduling Algorithm
```

## Detailed Workflow Steps

### Step 1: Access Nurse Management

1. Admin logs in
2. Navigate to **Nurse Management** from sidebar
3. View list of all nurses with:
   - Name, Employee ID, Email
   - Status (Active/Inactive/On Leave)
   - Maximum Weekly Hours
   - Current Week Shifts (with hours used)
   - Color-coded warnings if near limit

### Step 2: Open Nurse Profile

1. Click **"Manage Profile"** button on any nurse
2. Modal opens with 5 tabs
3. All nurse data loads automatically

### Step 3: Manage Profile Information

**Tab: Profile**
- View basic info (read-only): Name, Email, Employee ID
- Edit: Phone, Status
- Set: Maximum Weekly Hours (1-80)
- View: Hire Date

**Validation:**
- Maximum hours: 1-80 range
- Status: Active, Inactive, On Leave

### Step 4: Manage Qualifications

**Tab: Qualifications**
- Enter/Edit qualifications text
- Examples: "RN, BSN, Critical Care Certification, ACLS"
- Used to determine ward eligibility
- Helps admins assign nurses to appropriate wards

### Step 5: Set Shift Preferences

**Tab: Shift Preferences**
- Select preferred shift types
- Options: Morning, Afternoon, Night
- Can select multiple
- Scheduling algorithm prioritizes these shifts

**How It Works:**
- If nurse prefers Morning and Afternoon
- Algorithm tries to assign these first
- Falls back to other shifts if needed

### Step 6: Assign Eligible Wards

**Tab: Ward Assignments**
- Select wards nurse can work in
- Only assigned wards considered during scheduling
- Important for specialized wards (ICU, Emergency)

**Best Practices:**
- ICU nurses → Assign to ICU only
- General nurses → Assign to general wards
- Specialized nurses → Assign to relevant wards

### Step 7: Set Availability

**Tab: Availability**
- Select days of week available
- Options: Monday through Sunday
- Sets general weekly availability pattern

**Usage:**
- Algorithm checks day of week
- Only schedules on available days
- Can override with specific date availability

## Data Storage

### Database Tables

1. **nurses** table:
   - `maximum_weekly_hours` (INT, default 40)
   - `qualifications` (TEXT)

2. **nurse_shift_preferences** table:
   - `nurse_id` → `shift_id`
   - Many-to-many relationship

3. **nurse_ward_assignments** table:
   - `nurse_id` → `ward_id`
   - Many-to-many relationship

4. **availability** table:
   - `nurse_id` → `day_of_week`
   - General weekly availability

## Scheduling Integration

### How Constraints Are Used

1. **Ward Assignments**:
   ```
   IF nurse NOT assigned to ward THEN
       Skip this nurse for this ward
   ```

2. **Maximum Weekly Hours**:
   ```
   IF (current_week_hours + shift_hours) > max_weekly_hours THEN
       Skip this nurse
   ```

3. **Shift Preferences**:
   ```
   Sort nurses by:
       1. Has preference for this shift? (Yes first)
       2. Workload (least assigned first)
       3. Hours used (least hours first)
   ```

4. **Availability**:
   ```
   IF day_of_week NOT in availability THEN
       Skip this nurse for this day
   ```

5. **Qualifications**:
   - Used for manual ward assignment decisions
   - Displayed to admin for reference

## Complete Example Workflow

### Scenario: Setting Up a New ICU Nurse

1. **Nurse Registers**:
   - Name: "Jane Smith"
   - Employee ID: "NURSE001"
   - Qualifications: "RN, BSN, Critical Care"

2. **Admin Approves**:
   - Nurse can now login

3. **Admin Manages Profile**:
   - **Profile Tab**: Set max hours = 40, Status = Active
   - **Qualifications Tab**: Add "ICU Certification"
   - **Shift Preferences**: Select Morning, Afternoon
   - **Ward Assignments**: Select "ICU" only
   - **Availability**: Select Mon-Fri

4. **Schedule Generation**:
   - Algorithm considers:
     - Only assigns to ICU ward
     - Prefers Morning/Afternoon shifts
     - Only schedules Mon-Fri
     - Respects 40-hour weekly limit
     - Balances workload

## Key Features

### 1. Comprehensive Profile Management
- All nurse data in one place
- Tabbed interface for organization
- Real-time updates

### 2. Scheduling Constraints
- Maximum weekly hours enforcement
- Ward eligibility checking
- Shift preference prioritization
- Availability validation

### 3. Visual Indicators
- Hours used vs. maximum (color-coded)
- Status badges
- Warning indicators for limits

### 4. Data Integrity
- Validations on all inputs
- Foreign key constraints
- Unique constraints where needed

## Best Practices

1. **Set Realistic Hours**:
   - Full-time: 40 hours/week
   - Part-time: 20-30 hours/week
   - Overtime: 50-60 hours/week (if allowed)

2. **Assign Wards Appropriately**:
   - Match qualifications to wards
   - ICU nurses → ICU only
   - General nurses → General wards

3. **Update Qualifications Regularly**:
   - Add new certifications
   - Remove expired ones
   - Keep current

4. **Monitor Weekly Hours**:
   - Check "Shifts This Week" column
   - Red warning if >90% of max
   - Adjust schedules if needed

5. **Set Availability Realistically**:
   - Consider nurse preferences
   - Balance workload
   - Respect work-life balance

## Troubleshooting

### Nurse not being scheduled
- Check: Ward assignments (must be assigned to ward)
- Check: Availability (must have day available)
- Check: Weekly hours (must have capacity)
- Check: Status (must be 'active')

### Wrong ward assignments
- Check: Ward assignments tab
- Verify: Nurse qualifications match ward requirements
- Update: Assignments as needed

### Hours limit exceeded
- Check: Maximum weekly hours setting
- Review: Current week schedules
- Adjust: Reduce shifts or increase limit

## Integration with Scheduling

The scheduling algorithm now considers:
1. ✅ Ward assignments (only eligible wards)
2. ✅ Maximum weekly hours (enforcement)
3. ✅ Shift preferences (prioritization)
4. ✅ Availability (day of week)
5. ✅ Workload balancing (even distribution)

All constraints work together to create optimal schedules!
