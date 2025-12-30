<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if nurse is logged in
if (!isLoggedIn() || getUserRole() !== 'nurse') {
    redirect('../login.php');
}

$conn = getDBConnection();
$user_id = $_SESSION['user_id'] ?? null;
$nurse_id = null;

if (!$user_id) {
    redirect('../login.php');
}

// Get nurse ID
$nurseResult = $conn->query("SELECT id FROM nurses WHERE user_id = $user_id");
if ($nurseResult && $nurseResult->num_rows > 0) {
    $nurse_id = $nurseResult->fetch_assoc()['id'];
} else {
    $error = "Nurse profile not found";
    $conn->close();
    redirect('../login.php');
}

// Get current week dates
$today = date('Y-m-d');
$weekStart = date('Y-m-d', strtotime('monday this week', strtotime($today)));
$weekEnd = date('Y-m-d', strtotime('sunday this week', strtotime($today)));

// Get nurse's assigned shifts for current week
$shifts = [];
$shiftsResult = $conn->query("
    SELECT s.*, 
           w.name as ward_name, 
           w.location as ward_location,
           sh.name as shift_name,
           sh.start_time,
           sh.end_time,
           u.full_name as nurse_name
    FROM schedules s
    JOIN wards w ON s.ward_id = w.id
    JOIN shifts sh ON s.shift_id = sh.id
    JOIN nurses n ON s.nurse_id = n.id
    JOIN users u ON n.user_id = u.id
    WHERE s.nurse_id = $nurse_id
    AND s.date >= '$weekStart'
    AND s.date <= '$weekEnd'
    AND (s.status IS NULL OR s.status != 'cancelled')
    ORDER BY s.date, sh.start_time
");

if ($shiftsResult) {
    while ($row = $shiftsResult->fetch_assoc()) {
        $shifts[] = $row;
    }
}

// Calculate weekly hours
$weeklyHours = count($shifts) * 8; // Assuming 8 hours per shift

// Get maximum weekly hours
$maxHoursResult = $conn->query("SELECT maximum_weekly_hours FROM nurses WHERE id = $nurse_id");
$maxHours = 40; // Default
if ($maxHoursResult && $maxHoursResult->num_rows > 0) {
    $maxHours = intval($maxHoursResult->fetch_assoc()['maximum_weekly_hours'] ?? 40);
}

// Get upcoming shifts (next 7 days)
$upcomingShifts = [];
$nextWeek = date('Y-m-d', strtotime('+7 days'));
$upcomingResult = $conn->query("
    SELECT s.*, 
           w.name as ward_name, 
           w.location as ward_location,
           sh.name as shift_name,
           sh.start_time,
           sh.end_time
    FROM schedules s
    JOIN wards w ON s.ward_id = w.id
    JOIN shifts sh ON s.shift_id = sh.id
    WHERE s.nurse_id = $nurse_id
    AND s.date > '$today'
    AND s.date <= '$nextWeek'
    AND (s.status IS NULL OR s.status != 'cancelled')
    ORDER BY s.date, sh.start_time
    LIMIT 10
");

if ($upcomingResult) {
    while ($row = $upcomingResult->fetch_assoc()) {
        $upcomingShifts[] = $row;
    }
}

// Get wards assigned to this nurse
$assignedWards = [];
$wardsResult = $conn->query("
    SELECT w.*
    FROM wards w
    JOIN nurse_ward_assignments nwa ON w.id = nwa.ward_id
    WHERE nwa.nurse_id = $nurse_id
    ORDER BY w.name
");

if ($wardsResult) {
    while ($row = $wardsResult->fetch_assoc()) {
        $assignedWards[] = $row;
    }
}

// Get pending requests count (check if tables exist first)
$pendingTimeoff = 0;
$pendingSwaps = 0;

// Check if timeoff_requests table exists
$tableCheck = $conn->query("SHOW TABLES LIKE 'timeoff_requests'");
if ($tableCheck && $tableCheck->num_rows > 0) {
    $result = $conn->query("
        SELECT COUNT(*) as count FROM timeoff_requests 
        WHERE nurse_id = $nurse_id AND status = 'pending'
    ");
    if ($result) {
        $pendingTimeoff = $result->fetch_assoc()['count'];
    }
}

// Check if shift_swap_requests table exists
$tableCheck = $conn->query("SHOW TABLES LIKE 'shift_swap_requests'");
if ($tableCheck && $tableCheck->num_rows > 0) {
    $result = $conn->query("
        SELECT COUNT(*) as count FROM shift_swap_requests 
        WHERE requester_nurse_id = $nurse_id AND status = 'pending'
    ");
    if ($result) {
        $pendingSwaps = $result->fetch_assoc()['count'];
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Schedule - Nurse Dashboard</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
    <style>
        .nurse-header {
            background: linear-gradient(135deg, var(--primary-color), #1e40af);
            color: white;
            padding: 2rem;
            border-radius: 8px;
            margin-bottom: 2rem;
        }
        
        .nurse-header h1 {
            margin: 0 0 0.5rem 0;
            color: white;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: var(--card-bg);
            padding: 1.5rem;
            border-radius: 8px;
            box-shadow: var(--shadow);
            border-left: 4px solid var(--primary-color);
        }
        
        .stat-card.warning {
            border-left-color: var(--warning-color);
        }
        
        .stat-card.danger {
            border-left-color: var(--danger-color);
        }
        
        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            color: var(--primary-color);
            margin: 0.5rem 0;
        }
        
        .stat-label {
            color: var(--text-secondary);
            font-size: 0.9rem;
        }
        
        .hours-progress {
            height: 8px;
            background: var(--border-color);
            border-radius: 4px;
            margin-top: 0.5rem;
            overflow: hidden;
        }
        
        .hours-progress-fill {
            height: 100%;
            background: var(--success-color);
            transition: width 0.3s;
        }
        
        .hours-progress-fill.warning {
            background: var(--warning-color);
        }
        
        .hours-progress-fill.danger {
            background: var(--danger-color);
        }
        
        .section-card {
            background: var(--card-bg);
            padding: 1.5rem;
            border-radius: 8px;
            box-shadow: var(--shadow);
            margin-bottom: 1.5rem;
        }
        
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid var(--border-color);
        }
        
        .section-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--text-primary);
        }
        
        .shifts-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .shifts-table th,
        .shifts-table td {
            padding: 0.75rem;
            text-align: left;
            border-bottom: 1px solid var(--border-color);
        }
        
        .shifts-table th {
            background: var(--bg-color);
            font-weight: 600;
            color: var(--text-primary);
        }
        
        .shift-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 12px;
            font-size: 0.875rem;
            font-weight: 500;
        }
        
        .shift-morning {
            background: #dbeafe;
            color: #1e40af;
        }
        
        .shift-afternoon {
            background: #fef3c7;
            color: #92400e;
        }
        
        .shift-night {
            background: #1e293b;
            color: white;
        }
        
        .ward-list {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 1rem;
        }
        
        .ward-item {
            background: var(--bg-color);
            padding: 1rem;
            border-radius: 6px;
            border: 1px solid var(--border-color);
        }
        
        .ward-item h4 {
            margin: 0 0 0.5rem 0;
            color: var(--text-primary);
        }
        
        .ward-item p {
            margin: 0.25rem 0;
            color: var(--text-secondary);
            font-size: 0.9rem;
        }
        
        .quick-actions {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
        }
        
        .empty-state {
            text-align: center;
            padding: 3rem;
            color: var(--text-secondary);
        }
    </style>
</head>
<body>
    <nav style="background: var(--primary-color); color: white; padding: 1rem;">
        <div style="max-width: 1200px; margin: 0 auto; display: flex; justify-content: space-between; align-items: center;">
            <h2 style="margin: 0;">Hospital Staff Rostering</h2>
            <div>
                <span>Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?></span>
                <a href="../home.php" style="color: white; margin-left: 1rem;">Ward Overview</a>
                <a href="requests.php" style="color: white; margin-left: 1rem;">My Requests</a>
                <a href="../logout.php" style="color: white; margin-left: 1rem;">Logout</a>
            </div>
        </nav>
    
    <div class="admin-container">
        <main class="admin-main" style="max-width: 1200px; margin: 0 auto; padding: 2rem;">
            <div class="nurse-header">
                <h1>👩‍⚕️ My Schedule</h1>
                <p>View your assigned shifts, weekly hours, and manage your schedule - Week of <?php echo date('M d', strtotime($weekStart)); ?> to <?php echo date('M d, Y', strtotime($weekEnd)); ?></p>
            </div>

            <!-- Statistics -->
            <div class="stats-grid">
                <div class="stat-card <?php echo $weeklyHours >= $maxHours ? 'danger' : ($weeklyHours >= $maxHours * 0.8 ? 'warning' : ''); ?>">
                    <div class="stat-label">Weekly Hours</div>
                    <div class="stat-value"><?php echo $weeklyHours; ?>/<?php echo $maxHours; ?></div>
                    <div class="hours-progress">
                        <div class="hours-progress-fill <?php echo $weeklyHours >= $maxHours ? 'danger' : ($weeklyHours >= $maxHours * 0.8 ? 'warning' : ''); ?>" 
                             style="width: <?php echo min(100, ($weeklyHours / $maxHours) * 100); ?>%"></div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Shifts This Week</div>
                    <div class="stat-value"><?php echo count($shifts); ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Upcoming Shifts</div>
                    <div class="stat-value"><?php echo count($upcomingShifts); ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Assigned Wards</div>
                    <div class="stat-value"><?php echo count($assignedWards); ?></div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="section-card">
                <div class="section-header">
                    <h3 class="section-title">Quick Actions</h3>
                </div>
                <div class="quick-actions">
                    <a href="request_timeoff.php" class="btn btn-primary">📅 Request Time-Off</a>
                    <a href="request_swap.php" class="btn btn-secondary">🔄 Request Shift Swap</a>
                    <a href="requests.php" class="btn btn-secondary">
                        My Requests
                        <?php if ($pendingTimeoff > 0 || $pendingSwaps > 0): ?>
                            <span class="badge" style="background: var(--warning-color); color: white; margin-left: 0.5rem;">
                                <?php echo $pendingTimeoff + $pendingSwaps; ?>
                            </span>
                        <?php endif; ?>
                    </a>
                </div>
            </div>

            <!-- This Week's Shifts -->
            <div class="section-card">
                <div class="section-header">
                    <h3 class="section-title">This Week's Shifts</h3>
                    <span style="color: var(--text-secondary);"><?php echo date('M d', strtotime($weekStart)); ?> - <?php echo date('M d, Y', strtotime($weekEnd)); ?></span>
                </div>
                <?php if (empty($shifts)): ?>
                    <div class="empty-state">
                        <p>No shifts assigned for this week.</p>
                    </div>
                <?php else: ?>
                    <table class="shifts-table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Day</th>
                                <th>Shift</th>
                                <th>Time</th>
                                <th>Ward</th>
                                <th>Location</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($shifts as $shift): 
                                $dayOfWeek = date('l', strtotime($shift['date']));
                                $shiftClass = 'shift-' . strtolower($shift['shift_name']);
                            ?>
                                <tr>
                                    <td><?php echo date('M d, Y', strtotime($shift['date'])); ?></td>
                                    <td><?php echo $dayOfWeek; ?></td>
                                    <td>
                                        <span class="shift-badge <?php echo $shiftClass; ?>">
                                            <?php echo htmlspecialchars($shift['shift_name']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('g:i A', strtotime($shift['start_time'])); ?> - <?php echo date('g:i A', strtotime($shift['end_time'])); ?></td>
                                    <td><strong><?php echo htmlspecialchars($shift['ward_name']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($shift['ward_location'] ?? 'N/A'); ?></td>
                                    <td>
                                        <span class="badge"><?php echo htmlspecialchars($shift['status'] ?? 'assigned'); ?></span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>

            <!-- Upcoming Shifts -->
            <?php if (!empty($upcomingShifts)): ?>
                <div class="section-card">
                    <div class="section-header">
                        <h3 class="section-title">Upcoming Shifts (Next 7 Days)</h3>
                    </div>
                    <table class="shifts-table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Day</th>
                                <th>Shift</th>
                                <th>Time</th>
                                <th>Ward</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($upcomingShifts as $shift): 
                                $dayOfWeek = date('l', strtotime($shift['date']));
                                $shiftClass = 'shift-' . strtolower($shift['shift_name']);
                            ?>
                                <tr>
                                    <td><?php echo date('M d, Y', strtotime($shift['date'])); ?></td>
                                    <td><?php echo $dayOfWeek; ?></td>
                                    <td>
                                        <span class="shift-badge <?php echo $shiftClass; ?>">
                                            <?php echo htmlspecialchars($shift['shift_name']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('g:i A', strtotime($shift['start_time'])); ?> - <?php echo date('g:i A', strtotime($shift['end_time'])); ?></td>
                                    <td><strong><?php echo htmlspecialchars($shift['ward_name']); ?></strong></td>
                                    <td>
                                        <a href="request_swap.php?schedule_id=<?php echo $shift['id']; ?>" class="btn btn-small btn-secondary">Request Swap</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

            <!-- Assigned Wards -->
            <div class="section-card">
                <div class="section-header">
                    <h3 class="section-title">My Assigned Wards</h3>
                </div>
                <?php if (empty($assignedWards)): ?>
                    <div class="empty-state">
                        <p>No wards assigned yet. Contact admin for ward assignments.</p>
                    </div>
                <?php else: ?>
                    <div class="ward-list">
                        <?php foreach ($assignedWards as $ward): ?>
                            <div class="ward-item">
                                <h4><?php echo htmlspecialchars($ward['name']); ?></h4>
                                <?php if ($ward['location']): ?>
                                    <p>📍 <?php echo htmlspecialchars($ward['location']); ?></p>
                                <?php endif; ?>
                                <?php if ($ward['description']): ?>
                                    <p><?php echo htmlspecialchars($ward['description']); ?></p>
                                <?php endif; ?>
                                <p><strong>Capacity:</strong> <?php echo $ward['capacity']; ?> beds</p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</body>
</html>
