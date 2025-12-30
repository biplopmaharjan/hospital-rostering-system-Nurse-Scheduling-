# Organized Folder Structure

## New Structure

```
php/
├── index.php                    # Entry point (redirects)
├── login.php                    # Login page
├── register.php                 # Registration page
├── logout.php                   # Logout handler
├── home.php                     # Ward overview (both roles)
├── README.md                    # Main README
│
├── config/                      # Configuration
│   └── database.php            # Database connection
│
├── includes/                    # Core PHP classes/functions
│   ├── functions.php            # Utility functions
│   ├── scheduling_algorithm.php # Scheduling algorithm
│   └── conflict_detector.php    # Conflict detection
│
├── assets/                      # Static assets
│   └── css/
│       ├── style.css           # Main styles
│       └── admin.css           # Admin-specific styles
│
├── admin/                       # Admin pages
│   ├── dashboard.php
│   ├── nurses.php
│   ├── wards.php
│   ├── schedules.php
│   ├── conflicts.php
│   ├── generate_schedule.php
│   ├── approve_nurses.php
│   ├── patients.php
│   ├── shifts.php
│   ├── manual_assign.php
│   ├── test_scheduling.php
│   ├── nav.php
│   ├── sidebar.php
│   ├── get_nurse_data.php
│   └── docs/                   # Admin documentation
│
├── nurse/                       # Nurse pages
│   ├── home.php
│   ├── requests.php
│   ├── request_timeoff.php
│   ├── request_swap.php
│   └── docs/                   # Nurse documentation
│
├── api/                         # API endpoints
│   └── get_pending_count.php
│
├── sql/                         # SQL scripts
│   ├── database_update.sql
│   ├── database_nurse_profile_update.sql
│   ├── database_nurse_profile_update_simple.sql
│   ├── database_ward_update.sql
│   ├── database_requests_update.sql
│   └── fix_availability_table.sql
│
├── utils/                       # Utility scripts
│   ├── create_admin.php
│   ├── debug_home.php
│   ├── debug_login.php
│   ├── test.php
│   ├── test_home.php
│   └── install_requests_tables.php
│
└── docs/                        # Documentation
    ├── INSTALLATION.md
    ├── TROUBLESHOOTING.md
    ├── TESTING_GUIDE.md
    └── ... (other docs)
```

## Root Files (Keep in Root)

- `index.php` - Entry point
- `login.php` - Login page
- `register.php` - Registration
- `logout.php` - Logout
- `home.php` - Ward overview
- `README.md` - Main documentation

## Important Notes

- All paths use relative paths from their location
- Root files use: `config/database.php`
- Admin files use: `../config/database.php`
- Nurse files use: `../config/database.php`
- API files use: `../config/database.php`

