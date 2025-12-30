# Ward Management Workflow

## Complete Workflow Diagram

```
┌─────────────────────────────────────────────────────────────┐
│                    WARD MANAGEMENT                          │
└─────────────────────────────────────────────────────────────┘

┌──────────────┐
│ Add Ward     │
│ Button       │
└──────┬───────┘
       │
       ▼
┌─────────────────────────────────────┐
│  Ward Form                          │
│  - Name (required)                  │
│  - Capacity (required)              │
│  - Current Patient Count            │
│  - Required Nurses/Shift (required)  │
│  - Scheduling Priority (1-5)        │
│  - Location                         │
│  - Description                      │
└──────┬──────────────────────────────┘
       │
       │ Save
       ▼
┌─────────────────────────────────────┐
│  Validate & Store                   │
│  - Check capacity >= patients       │
│  - Validate priority (1-5)          │
│  - Insert/Update database           │
└──────┬──────────────────────────────┘
       │
       ▼
┌─────────────────────────────────────┐
│  Ward List Display                  │
│  - Table view                       │
│  - Card view                        │
│  - Shows all ward data              │
└─────────────────────────────────────┘
       │
       ├─────────────────┬──────────────┐
       ▼                 ▼              ▼
┌──────────────┐  ┌──────────────┐  ┌──────────────┐
│ Edit Ward    │  │ Update       │  │ Delete Ward  │
│              │  │ Patient      │  │              │
│ Modify all   │  │ Count        │  │ Check for    │
│ fields       │  │              │  │ active       │
│              │  │ Quick update │  │ patients     │
└──────────────┘  └──────────────┘  └──────────────┘
```

## Step-by-Step Workflow

### 1. Adding a Ward

**Steps:**
1. Navigate to **Ward Management** from dashboard
2. Click **"+ Add Ward"** button
3. Fill in required fields:
   - **Ward Name**: Unique identifier
   - **Capacity**: Maximum beds
   - **Required Nurses/Shift**: Default 2
   - **Scheduling Priority**: 1-5 (default 3)
4. Fill optional fields:
   - **Current Patient Count**: Initial count (default 0)
   - **Location**: Building/floor
   - **Description**: Additional info
5. Click **"Save Ward"**
6. Ward appears in list

**Validation:**
- Name must be unique
- Capacity must be positive
- Patient count ≤ capacity
- Priority must be 1-5

### 2. Editing a Ward

**Steps:**
1. Click **"Edit"** button on ward row/card
2. Modal opens with current values
3. Modify any fields
4. Click **"Save Ward"**
5. Changes saved immediately

**Use Cases:**
- Update capacity
- Change scheduling priority
- Adjust required nurses per shift
- Update location/description

### 3. Updating Patient Count

**Quick Update:**
1. Click **✏️** icon next to patient count
2. Enter new count
3. Click **"Update Count"**

**From Card:**
1. Click **"Update Patients"** on ward card
2. Enter new count
3. Click **"Update Count"**

**Validation:**
- Count cannot exceed capacity
- Count must be ≥ 0

### 4. Deleting a Ward

**Steps:**
1. Click **"Delete"** button
2. Confirm deletion
3. System checks for active patients
4. If no patients: Ward deleted
5. If patients exist: Error shown

**Safety:**
- Cannot delete wards with active patients
- Must discharge/transfer patients first

## Scheduling Priority System

### Priority Levels

| Priority | Level | Example Wards | Scheduling Order |
|----------|-------|---------------|-------------------|
| 1 | Highest | ICU, Emergency | Scheduled first |
| 2 | High | Critical Care, Surgery | Scheduled second |
| 3 | Medium | General Wards | Scheduled third (default) |
| 4 | Low | Recovery, Observation | Scheduled fourth |
| 5 | Lowest | Administrative | Scheduled last |

### How Priority Affects Scheduling

1. **Sorting**: Wards sorted by priority (1 → 5)
2. **Assignment Order**: Higher priority wards get nurses first
3. **Resource Allocation**: Critical wards always staffed
4. **Workload Distribution**: Lower priority wards fill remaining capacity

## Patient Count Management

### Dual Tracking System

1. **Manual Count** (`current_patient_count`):
   - Updated by admin
   - Quick updates
   - Overrides calculated count if higher

2. **Calculated Count** (from `patients` table):
   - Automatic from patient records
   - Based on `discharge_date IS NULL`
   - Always accurate to database

**Display Logic:**
- Shows **maximum** of manual and calculated count
- Ensures no undercounting

### Occupancy Calculation

```
Occupancy Rate = (Current Patients / Capacity) × 100%
Available Beds = Capacity - Current Patients
```

**Color Coding:**
- **Green**: Available beds ≥ 5
- **Yellow**: Available beds < 5
- **Red**: At or near capacity

## Required Nurses Per Shift

### Configuration

Each ward can have different nurse requirements:
- **ICU/Emergency**: 3-4 nurses/shift
- **General Wards**: 2-3 nurses/shift
- **Low Activity**: 1-2 nurses/shift

### Usage in Scheduling

1. Algorithm reads `required_nurses_per_shift` for each ward
2. Assigns that many nurses per shift
3. If not enough nurses, assigns maximum available
4. Distributes workload evenly

## Data Storage

### Database Fields

```sql
wards (
    id,
    name,
    capacity,
    current_patient_count,      -- Manual count
    required_nurses_per_shift,  -- Nurses needed
    scheduling_priority,        -- 1-5 priority
    location,
    description
)
```

### Relationships

- **One-to-Many with patients**: Ward can have many patients
- **One-to-Many with schedules**: Ward can have many schedule entries

## Integration Points

### 1. Patient Management
- Adding patient → Updates calculated count
- Discharging patient → Decreases calculated count
- Transferring patient → Updates both wards

### 2. Schedule Generation
- Reads `scheduling_priority` for ordering
- Uses `required_nurses_per_shift` for assignment
- Considers `current_patient_count` for workload

### 3. Dashboard Statistics
- Shows total wards
- Displays ward capacity
- Calculates occupancy rates

## Best Practices

1. **Set Realistic Priorities**:
   - Critical care = Priority 1
   - General care = Priority 3
   - Administrative = Priority 5

2. **Update Patient Counts Daily**:
   - Morning rounds
   - After admissions/discharges
   - End of day summary

3. **Configure Nurses Per Shift**:
   - Based on ward type
   - Consider patient acuity
   - Adjust for peak times

4. **Monitor Occupancy**:
   - High occupancy → May need more nurses
   - Low occupancy → Can reduce nurses
   - Balance workload

5. **Regular Reviews**:
   - Weekly priority review
   - Monthly capacity assessment
   - Quarterly nurse requirement review

## Troubleshooting

### Patient count won't update
- Check: Count doesn't exceed capacity
- Solution: Reduce count or increase capacity

### Cannot delete ward
- Check: Active patients in ward
- Solution: Discharge or transfer patients first

### Scheduling not using priority
- Check: Priority field set correctly (1-5)
- Solution: Update ward priority in edit form

### Wrong nurses per shift
- Check: `required_nurses_per_shift` value
- Solution: Edit ward and update value

