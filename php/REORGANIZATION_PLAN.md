# File Reorganization Plan

## Current Issues
- Documentation files (.md) scattered everywhere
- SQL files in root instead of sql/ folder
- Test/debug files mixed with production code
- Duplicate documentation

## Target Structure

```
php/
├── index.php              # Entry point
├── login.php              # Login page
├── logout.php             # Logout handler
├── register.php           # Registration page
├── home.php               # Home page redirect
│
├── admin/                 # Admin pages (PHP only)
│   ├── dashboard.php
│   ├── wards.php
│   ├── nurses.php
│   ├── shifts.php
│   ├── schedules.php
│   ├── conflicts.php
│   ├── patients.php
│   ├── approve_nurses.php
│   ├── generate_schedule.php
│   ├── manual_assign.php
│   ├── delete_schedule.php
│   ├── get_nurse_data.php
│   ├── test_scheduling.php
│   ├── nav.php
│   └── sidebar.php
│
├── nurse/                 # Nurse pages (PHP only)
│   ├── home.php
│   ├── requests.php
│   ├── request_swap.php
│   ├── request_timeoff.php
│   └── get_target_nurse_shifts.php
│
├── api/                   # API endpoints
│   └── get_pending_count.php
│
├── assets/                # Static assets
│   └── css/
│       ├── style.css
│       └── admin.css
│
├── config/                # Configuration files
│   └── database.php
│
├── includes/              # Shared PHP includes
│   ├── functions.php
│   ├── scheduling_algorithm.php
│   └── conflict_detector.php
│
├── sql/                   # All SQL files
│   ├── database_update.sql
│   ├── database_ward_update.sql
│   ├── database_nurse_profile_update.sql
│   ├── database_nurse_profile_update_simple.sql
│   ├── database_preference_score_update.sql
│   ├── database_requests_update.sql
│   └── fix_availability_table.sql
│
├── docs/                  # All documentation
│   ├── README.md
│   ├── USER_MANUAL.md
│   ├── QUICK_START_MANUAL.md
│   ├── SYSTEM_SETUP_GUIDE.md
│   ├── INSTALLATION.md
│   ├── TESTING_GUIDE.md
│   ├── TROUBLESHOOTING.md
│   ├── MATHEMATICAL_FORMULA_IMPLEMENTATION.md
│   ├── BACKTRACKING_ALGORITHM_LOCATIONS.md
│   ├── SCHEDULING_ALGORITHM_GUIDE.md
│   ├── SCHEDULING_WORKFLOW.md
│   ├── SCHEDULING_FLOW.md
│   ├── SCHEDULING_DATA_FLOW.md
│   ├── ALGORITHM_EXECUTION_TRACE.md
│   ├── CONFLICT_RESOLUTION_GUIDE.md
│   ├── CONFLICT_RESOLUTION_WORKFLOW.md
│   ├── DASHBOARD_GUIDE.md
│   ├── NURSE_MANAGEMENT_GUIDE.md
│   ├── NURSE_PROFILE_WORKFLOW.md
│   ├── WARD_MANAGEMENT_GUIDE.md
│   ├── WARD_WORKFLOW.md
│   ├── NURSE_HOME_WORKFLOW.md
│   ├── HOME_PAGE_GUIDE.md
│   ├── HOW_TO_ASSIGN_NURSES_TO_WARDS.md
│   ├── INSTALL_REQUESTS_TABLES.md
│   ├── ADMIN_CREDENTIALS.md
│   └── (other .md files)
│
├── utils/                 # Utility/test scripts
│   ├── create_admin.php
│   ├── install_requests_tables.php
│   ├── test.php
│   ├── test_home.php
│   ├── debug_home.php
│   └── debug_login.php
│
└── .htaccess              # Security rules
```

## Files to Move

### SQL Files → sql/
- database_update.sql
- database_ward_update.sql
- database_nurse_profile_update.sql
- database_nurse_profile_update_simple.sql
- database_preference_score_update.sql
- database_requests_update.sql
- fix_availability_table.sql

### Documentation → docs/
All .md files from:
- php/ root
- php/admin/
- php/nurse/

### Utility Scripts → utils/
- create_admin.php
- install_requests_tables.php
- test.php
- test_home.php
- debug_home.php
- debug_login.php
- reorganize.bat
- reorganize_structure.ps1



