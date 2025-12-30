<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if admin is logged in
if (!isLoggedIn() || !isAdmin()) {
    redirect('../login.php');
}

$conn = getDBConnection();

// Get statistics
$stats = [];

// Total nurses (approved)
$result = $conn->query("SELECT COUNT(*) as count FROM nurses n JOIN users u ON n.user_id = u.id WHERE n.approved = 1 AND u.role = 'nurse'");
$stats['total_nurses'] = $result->fetch_assoc()['count'];

// Pending approvals
$result = $conn->query("SELECT COUNT(*) as count FROM nurses WHERE approved = 0");
$stats['pending_approvals'] = $result->fetch_assoc()['count'];

// Total wards
$result = $conn->query("SELECT COUNT(*) as count FROM wards");
$stats['total_wards'] = $result->fetch_assoc()['count'];

// Total shifts
$result = $conn->query("SELECT COUNT(*) as count FROM shifts");
$stats['total_shifts'] = $result->fetch_assoc()['count'];

// Total patients
$result = $conn->query("SELECT COUNT(*) as count FROM patients WHERE discharge_date IS NULL");
$stats['total_patients'] = $result->fetch_assoc()['count'];

// Upcoming schedules (next 7 days)
$nextWeek = date('Y-m-d', strtotime('+7 days'));
$result = $conn->query("SELECT COUNT(*) as count FROM schedules WHERE date >= CURDATE() AND date <= '$nextWeek'");
$stats['upcoming_schedules'] = $result->fetch_assoc()['count'];

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Hospital Scheduling</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
    <nav class="admin-navbar">
        <div class="nav-brand">Hospital Scheduling System</div>
        <div class="nav-user">
            <span><?php echo htmlspecialchars($_SESSION['full_name']); ?></span>
            <span class="role-badge">Admin</span>
            <a href="../logout.php" class="btn btn-secondary btn-small">Logout</a>
        </div>
    </nav>

    <div class="admin-container">
        <?php include 'sidebar.php'; ?>

        <main class="admin-main">
            <div class="dashboard-header">
                <h1>Admin Dashboard</h1>
                <p class="dashboard-subtitle">Welcome back, <?php echo htmlspecialchars($_SESSION['full_name']); ?>! Manage your hospital scheduling system.</p>
            </div>

            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?></div>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?></div>
            <?php endif; ?>

            <!-- Statistics Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">👥</div>
                    <div class="stat-content">
                        <h3><?php echo $stats['total_nurses']; ?></h3>
                        <p>Total Nurses</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">🏥</div>
                    <div class="stat-content">
                        <h3><?php echo $stats['total_wards']; ?></h3>
                        <p>Total Wards</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">⏰</div>
                    <div class="stat-content">
                        <h3><?php echo $stats['total_shifts']; ?></h3>
                        <p>Shift Templates</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">🩺</div>
                    <div class="stat-content">
                        <h3><?php echo $stats['total_patients']; ?></h3>
                        <p>Active Patients</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">📅</div>
                    <div class="stat-content">
                        <h3><?php echo $stats['upcoming_schedules']; ?></h3>
                        <p>Upcoming Shifts</p>
                    </div>
                </div>
                <div class="stat-card alert-card">
                    <div class="stat-icon">⚠️</div>
                    <div class="stat-content">
                        <h3><?php echo $stats['pending_approvals']; ?></h3>
                        <p>Pending Approvals</p>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="dashboard-section">
                <h2>Quick Actions</h2>
                <div class="action-grid">
                    <a href="wards.php" class="action-card">
                        <div class="action-icon">🏥</div>
                        <h3>Manage Wards</h3>
                        <p>Add, edit, or remove hospital wards</p>
                    </a>
                    <a href="nurses.php" class="action-card">
                        <div class="action-icon">👥</div>
                        <h3>Manage Nurses</h3>
                        <p>View and manage nurse accounts</p>
                    </a>
                    <a href="approve_nurses.php" class="action-card">
                        <div class="action-icon">✅</div>
                        <h3>Approve Nurses</h3>
                        <p>Review and approve pending registrations</p>
                        <?php if ($stats['pending_approvals'] > 0): ?>
                            <span class="badge"><?php echo $stats['pending_approvals']; ?> pending</span>
                        <?php endif; ?>
                    </a>
                    <a href="shifts.php" class="action-card">
                        <div class="action-icon">⏰</div>
                        <h3>Shift Templates</h3>
                        <p>Configure shift types and times</p>
                    </a>
                    <a href="schedules.php" class="action-card">
                        <div class="action-icon">📅</div>
                        <h3>View Schedules</h3>
                        <p>View and manage nurse schedules</p>
                    </a>
                    <a href="conflicts.php" class="action-card">
                        <div class="action-icon">🔍</div>
                        <h3>Check Conflicts</h3>
                        <p>Review scheduling conflicts and issues</p>
                    </a>
                    <button class="action-card" onclick="openSchedulingModal()">
                        <div class="action-icon">🤖</div>
                        <h3>Auto Schedule</h3>
                        <p>Generate automatic nurse schedules</p>
                    </button>
                </div>
            </div>

            <!-- Recent Activity (Optional) -->
            <div class="dashboard-section">
                <h2>System Overview</h2>
                <div class="info-grid">
                    <div class="info-card">
                        <h4>System Status</h4>
                        <p>All systems operational</p>
                    </div>
                    <div class="info-card">
                        <h4>Last Schedule Generation</h4>
                        <p>Check schedules page for details</p>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Scheduling Modal -->
    <div id="schedulingModal" class="modal-overlay hidden">
        <div class="modal">
            <div class="modal-header">
                <h3>Automatic Schedule Generation</h3>
                <button class="modal-close" onclick="closeSchedulingModal()">&times;</button>
            </div>
            <div class="modal-body">
                <form id="schedulingForm" method="POST" action="generate_schedule.php">
                    <div class="form-group">
                        <label for="startDate">Start Date <span class="required">*</span></label>
                        <input type="date" id="startDate" name="startDate" required min="<?php echo date('Y-m-d'); ?>">
                    </div>
                    <div class="form-group">
                        <label for="endDate">End Date <span class="required">*</span></label>
                        <input type="date" id="endDate" name="endDate" required min="<?php echo date('Y-m-d'); ?>">
                    </div>
                    <div class="form-group">
                        <label for="nursesPerShift">Nurses Per Shift <span class="required">*</span></label>
                        <input type="number" id="nursesPerShift" name="nursesPerShift" required min="1" value="2">
                        <small>Number of nurses needed per ward per shift</small>
                    </div>
                    <div class="form-note">
                        <p><strong>Note:</strong> This will generate schedules for all wards and shifts in the selected date range. Existing schedules in this range will be replaced.</p>
                    </div>
                    <div class="modal-actions">
                        <button type="button" class="btn btn-secondary" onclick="closeSchedulingModal()">Cancel</button>
                        <button type="submit" class="btn btn-primary">Generate Schedule</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        function openSchedulingModal() {
            document.getElementById('schedulingModal').classList.remove('hidden');
            // Set default end date to 7 days from start
            const startDateInput = document.getElementById('startDate');
            const endDateInput = document.getElementById('endDate');
            if (startDateInput.value) {
                const startDate = new Date(startDateInput.value);
                startDate.setDate(startDate.getDate() + 7);
                endDateInput.value = startDate.toISOString().split('T')[0];
            }
        }

        function closeSchedulingModal() {
            document.getElementById('schedulingModal').classList.add('hidden');
        }

        // Close modal on outside click
        document.getElementById('schedulingModal').addEventListener('click', function(e) {
            if (e.target.id === 'schedulingModal') {
                closeSchedulingModal();
            }
        });

        // Update end date when start date changes
        document.getElementById('startDate').addEventListener('change', function() {
            const startDate = new Date(this.value);
            const endDateInput = document.getElementById('endDate');
            if (!endDateInput.value || new Date(endDateInput.value) < startDate) {
                startDate.setDate(startDate.getDate() + 7);
                endDateInput.value = startDate.toISOString().split('T')[0];
                endDateInput.min = this.value;
            }
        });
    </script>
</body>
</html>
