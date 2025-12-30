# Final Organized Folder Structure

## ✅ Root PHP Directory

**Essential Files (Keep in Root):**
```
php/
├── index.php              # Entry point - redirects based on role
├── login.php              # Login page
├── register.php           # Registration page
├── logout.php             # Logout handler
├── home.php               # Ward overview (accessible to both roles)
├── README.md              # Main documentation
└── .htaccess              # Apache configuration
```

## 📁 Organized Subdirectories

### config/
```
config/
└── database.php           # Database connection configuration
```

### includes/
```
includes/
├── functions.php          # Utility functions (hash, sanitize, redirect, etc.)
├── scheduling_algorithm.php  # Backtracking scheduling algorithm
└── conflict_detector.php  # Conflict detection and resolution
```

### assets/
```
assets/
└── css/
    ├── style.css          # Main stylesheet
    └── admin.css          # Admin-specific styles
```

### admin/
```
admin/
├── dashboard.php          # Admin dashboard
├── nurses.php             # Nurse management
├── wards.php              # Ward management
├── schedules.php          # Schedule viewing
├── conflicts.php          # Conflict resolution
├── generate_schedule.php  # Schedule generation
├── approve_nurses.php     # Nurse approval
├── patients.php           # Patient management
├── shifts.php             # Shift templates
├── manual_assign.php      # Manual assignment
├── test_scheduling.php    # Testing tool
├── nav.php                # Navigation component
├── sidebar.php            # Sidebar component
├── get_nurse_data.php     # API endpoint
└── docs/                  # Admin documentation
    ├── HOW_TO_ASSIGN_NURSES_TO_WARDS.md
    ├── CONFLICT_RESOLUTION_GUIDE.md
    ├── SCHEDULING_ALGORITHM_GUIDE.md
    └── ... (other admin docs)
```

### nurse/
```
nurse/
├── home.php               # Nurse dashboard
├── requests.php           # View requests
├── request_timeoff.php    # Request time-off
├── request_swap.php       # Request shift swap
└── docs/                  # Nurse documentation
    ├── NURSE_HOME_WORKFLOW.md
    └── QUICK_START.md
```

### api/
```
api/
└── get_pending_count.php  # API endpoint
```

### sql/ ⭐ NEW
```
sql/
├── database_update.sql
├── database_nurse_profile_update.sql
├── database_nurse_profile_update_simple.sql
├── database_ward_update.sql
├── database_requests_update.sql
└── fix_availability_table.sql
```

### utils/ ⭐ NEW
```
utils/
├── create_admin.php       # Create admin user
├── debug_home.php         # Debug tool
├── debug_login.php        # Debug tool
├── test.php               # Test file
├── test_home.php          # Test file
└── install_requests_tables.php
```

### docs/ ⭐ NEW
```
docs/
├── INSTALLATION.md
├── TROUBLESHOOTING.md
├── TESTING_GUIDE.md
├── QUICK_START.md
├── FOLDER_STRUCTURE.md
└── ... (other root docs)
```

## 🔗 Path References

### Root Files
- Use: `config/database.php`
- Use: `includes/functions.php`
- Use: `assets/css/style.css`

### Admin Files
- Use: `../config/database.php`
- Use: `../includes/functions.php`
- Use: `../assets/css/style.css`

### Nurse Files
- Use: `../config/database.php`
- Use: `../includes/functions.php`
- Use: `../assets/css/style.css`

### API Files
- Use: `../config/database.php`
- Use: `../includes/functions.php`

## 🔒 Security (.htaccess)

- **Root**: Allows PHP, CSS, JS, images. Denies SQL, MD, LOG files.
- **sql/**: Denies all web access (security)
- **utils/**: Can be restricted (optional)
- **docs/**: Allows access (can be restricted if needed)

## ✅ Benefits

1. **Clean Organization**: Files grouped by purpose
2. **Easy Navigation**: Clear folder structure
3. **Security**: SQL files protected from web access
4. **Maintainability**: Easy to find and update files
5. **Scalability**: Easy to add new features

## 📝 Notes

- All existing paths should continue to work
- SQL files moved but paths in code don't need updating (they're run manually)
- Documentation organized but accessible
- Utility scripts separated from production code

