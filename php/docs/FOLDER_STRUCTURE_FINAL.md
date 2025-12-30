# Final Folder Structure

## PHP Application Structure

```
php/
│
├── index.php                    # Entry point - redirects based on role
├── login.php                    # User login page
├── logout.php                   # Logout handler
├── register.php                 # New user registration
├── home.php                     # Home page redirect
│
├── admin/                       # 🔒 Admin Panel Pages
│   ├── dashboard.php            # Admin dashboard with statistics
│   ├── wards.php                # Ward management (CRUD)
│   ├── nurses.php               # Nurse management & assignments
│   ├── shifts.php               # Shift template management
│   ├── schedules.php            # View generated schedules
│   ├── conflicts.php            # View scheduling conflicts
│   ├── patients.php             # Patient management
│   ├── approve_nurses.php       # Approve pending registrations
│   ├── generate_schedule.php    # Generate schedule (backtracking)
│   ├── manual_assign.php        # Manual schedule assignment
│   ├── delete_schedule.php      # Delete schedule entries
│   ├── get_nurse_data.php       # API: Get nurse profile data
│   ├── test_scheduling.php      # Test scheduling algorithm
│   ├── nav.php                  # Navigation bar component
│   └── sidebar.php              # Sidebar component
│
├── nurse/                       # 👩‍⚕️ Nurse Portal Pages
│   ├── home.php                 # Nurse dashboard
│   ├── requests.php             # View submitted requests
│   ├── request_swap.php         # Request shift swap
│   ├── request_timeoff.php      # Request time off
│   └── get_target_nurse_shifts.php  # API: Get nurse shifts for swap
│
├── api/                         # 🔌 API Endpoints
│   └── get_pending_count.php    # Get pending approval count
│
├── assets/                      # 🎨 Static Assets
│   └── css/
│       ├── style.css            # Main stylesheet
│       └── admin.css            # Admin panel styles
│
├── config/                      # ⚙️ Configuration
│   └── database.php             # Database connection settings
│
├── includes/                    # 📦 Shared PHP Includes
│   ├── functions.php            # Common functions (auth, redirect, etc.)
│   ├── scheduling_algorithm.php # Backtracking algorithm implementation
│   └── conflict_detector.php    # Schedule conflict detection
│
├── sql/                         # 🗄️ SQL Scripts (Protected)
│   ├── DATABASE_SCHEMA_MYSQL.sql    # Main database schema
│   ├── DATABASE_SCHEMA.sql          # Alternative schema
│   ├── database_update.sql          # Nurse preferences update
│   ├── database_ward_update.sql     # Ward priority update
│   ├── database_nurse_profile_update.sql        # Nurse profile tables
│   ├── database_nurse_profile_update_simple.sql # Simplified version
│   ├── database_preference_score_update.sql     # Satisfaction score
│   ├── database_requests_update.sql             # Request tables
│   ├── fix_availability_table.sql              # Availability fix
│   └── .htaccess                # Block web access to SQL files
│
├── docs/                        # 📚 Documentation (Protected)
│   ├── README.md                # Main readme
│   ├── USER_MANUAL.md           # Complete user guide
│   ├── QUICK_START_MANUAL.md    # Quick start guide
│   ├── SYSTEM_SETUP_GUIDE.md    # Setup instructions
│   ├── INSTALLATION.md          # Installation guide
│   ├── TESTING_GUIDE.md         # Testing procedures
│   ├── TROUBLESHOOTING.md       # Problem solving
│   ├── MATHEMATICAL_FORMULA_IMPLEMENTATION.md  # Algorithm formula
│   ├── BACKTRACKING_ALGORITHM_LOCATIONS.md     # Where algorithm is used
│   ├── SCHEDULING_*.md          # Scheduling documentation
│   ├── *_GUIDE.md               # Various guides
│   ├── *_WORKFLOW.md            # Workflow documentation
│   └── .htaccess                # Block web access to docs
│
├── utils/                       # 🔧 Utility Scripts (Protected)
│   ├── create_admin.php         # Create admin account
│   ├── install_requests_tables.php  # Install request tables
│   ├── test.php                 # Test script
│   ├── test_home.php            # Home page test
│   ├── debug_home.php           # Debug home page
│   ├── debug_login.php          # Debug login
│   ├── reorganize.bat           # Windows reorganize script
│   ├── reorganize_structure.ps1 # PowerShell reorganize script
│   └── .htaccess                # Block web access to utils
│
└── .htaccess                    # Root security rules
```

## File Categories

### Core Application Files (Root)
| File | Purpose |
|------|---------|
| `index.php` | Entry point, role-based redirect |
| `login.php` | User authentication |
| `logout.php` | Session destruction |
| `register.php` | User registration |
| `home.php` | Home page redirect |

### Admin Pages (`admin/`)
| File | Purpose |
|------|---------|
| `dashboard.php` | Admin dashboard |
| `wards.php` | Ward CRUD |
| `nurses.php` | Nurse management |
| `shifts.php` | Shift templates |
| `schedules.php` | View schedules |
| `conflicts.php` | Conflict viewer |
| `generate_schedule.php` | Schedule generator |

### Nurse Pages (`nurse/`)
| File | Purpose |
|------|---------|
| `home.php` | Nurse dashboard |
| `requests.php` | View requests |
| `request_swap.php` | Shift swap form |
| `request_timeoff.php` | Time-off form |

### Configuration (`config/`)
| File | Purpose |
|------|---------|
| `database.php` | DB connection |

### Includes (`includes/`)
| File | Purpose |
|------|---------|
| `functions.php` | Helper functions |
| `scheduling_algorithm.php` | **Backtracking algorithm** |
| `conflict_detector.php` | Conflict detection |

### SQL Scripts (`sql/`)
| File | Purpose |
|------|---------|
| `DATABASE_SCHEMA_MYSQL.sql` | Main schema |
| `database_update.sql` | Preferences |
| `database_ward_update.sql` | Ward priority |
| `database_preference_score_update.sql` | Satisfaction score |
| `database_requests_update.sql` | Request tables |

### Documentation (`docs/`)
| File | Purpose |
|------|---------|
| `USER_MANUAL.md` | Complete guide |
| `QUICK_START_MANUAL.md` | Quick start |
| `MATHEMATICAL_FORMULA_IMPLEMENTATION.md` | Algorithm math |
| `TROUBLESHOOTING.md` | Problem solving |

## Security

- **SQL folder**: Blocked from web access via `.htaccess`
- **Utils folder**: Blocked from web access via `.htaccess`
- **Docs folder**: Blocked from web access via `.htaccess`
- **Config folder**: Contains sensitive database credentials

## Access URLs

| URL | Description |
|-----|-------------|
| `/php/` | Main entry point |
| `/php/login.php` | Login page |
| `/php/register.php` | Registration |
| `/php/admin/dashboard.php` | Admin panel |
| `/php/nurse/home.php` | Nurse portal |



