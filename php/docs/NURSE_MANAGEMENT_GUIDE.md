# Nurse Profile Management - Complete Guide

## Quick Start

### Step 1: Update Database
Run: `php/database_nurse_profile_update.sql`

### Step 2: Access Nurse Management
1. Login as admin
2. Go to **Nurse Management**
3. Click **"Manage Profile"** on any nurse

## Features Overview

### Profile Tab
- **Basic Info**: Name, Email, Employee ID (read-only)
- **Contact**: Phone number
- **Status**: Active, Inactive, On Leave
- **Maximum Weekly Hours**: 1-80 hours (default: 40)
- **Hire Date**: Read-only

### Qualifications Tab
- **Text Field**: Enter all qualifications, certifications, training
- **Examples**: RN, BSN, Critical Care, ACLS, PALS, etc.
- **Purpose**: Helps determine ward eligibility

### Shift Preferences Tab
- **Checkboxes**: Select preferred shift types
- **Options**: Morning, Afternoon, Night
- **Purpose**: Algorithm prioritizes these shifts

### Ward Assignments Tab
- **Checkboxes**: Select eligible wards
- **Critical**: Only assigned wards considered for scheduling
- **Purpose**: Ensures nurses work in qualified wards

### Availability Tab
- **Checkboxes**: Select available days of week
- **Options**: Monday through Sunday
- **Purpose**: Sets general weekly availability pattern

## Workflow Examples

### Example 1: ICU Nurse Setup
1. Open nurse profile
2. **Qualifications**: "RN, BSN, Critical Care Certification, ACLS"
3. **Ward Assignments**: Select "ICU" only
4. **Shift Preferences**: Morning, Afternoon
5. **Availability**: Monday-Friday
6. **Max Hours**: 40
7. Save all tabs

### Example 2: General Ward Nurse
1. Open nurse profile
2. **Qualifications**: "RN, BSN"
3. **Ward Assignments**: Select all general wards
4. **Shift Preferences**: All shifts
5. **Availability**: All days
6. **Max Hours**: 40
7. Save all tabs

## Scheduling Impact

All profile settings affect schedule generation:
- **Ward Assignments**: Only eligible wards
- **Max Hours**: Weekly limit enforcement
- **Shift Preferences**: Prioritization
- **Availability**: Day restrictions

## Tips

1. **Update profiles regularly**
2. **Match qualifications to wards**
3. **Monitor weekly hours**
4. **Set realistic availability**
5. **Review before schedule generation**

