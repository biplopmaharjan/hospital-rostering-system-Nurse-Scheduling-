<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('../login.php');
}

$conn = getDBConnection();

// Get filter parameters
$startDate = $_GET['start'] ?? date('Y-m-d');
$endDate = $_GET['end'] ?? date('Y-m-d', strtotime('+7 days'));
$viewMode = $_GET['view'] ?? 'calendar'; // calendar, list, nurse, ward
$wardFilter = $_GET['ward'] ?? '';
$nurseFilter = $_GET['nurse'] ?? '';

// Get all schedules with detailed information
$schedulesQuery = "
    SELECT s.*, 
           u.full_name as nurse_name,
           u.email as nurse_email,
           w.name as ward_name,
           w.location as ward_location,
           w.required_nurses_per_shift,
           sh.name as shift_name,
           sh.start_time,
           sh.end_time,
           n.maximum_weekly_hours,
           n.employee_number
    FROM schedules s
    JOIN nurses n ON s.nurse_id = n.id
    JOIN users u ON n.user_id = u.id
    JOIN wards w ON s.ward_id = w.id
    JOIN shifts sh ON s.shift_id = sh.id
    WHERE s.date BETWEEN '$startDate' AND '$endDate'
";

if ($wardFilter) {
    $schedulesQuery .= " AND s.ward_id = " . intval($wardFilter);
}

if ($nurseFilter) {
    $schedulesQuery .= " AND s.nurse_id = " . intval($nurseFilter);
}

$schedulesQuery .= " ORDER BY s.date, sh.start_time, w.name, u.full_name";

$result = $conn->query($schedulesQuery);
$schedules = [];
while ($row = $result->fetch_assoc()) {
    $schedules[] = $row;
}

// Group schedules by date for calendar view
$schedulesByDate = [];
foreach ($schedules as $schedule) {
    $date = $schedule['date'];
    if (!isset($schedulesByDate[$date])) {
        $schedulesByDate[$date] = [];
    }
    $schedulesByDate[$date][] = $schedule;
}

// Get statistics
$stats = [];

// Total assignments
$stats['total_assignments'] = count($schedules);

// Coverage statistics
$coverageQuery = "
    SELECT 
        w.id as ward_id,
        w.name as ward_name,
        sh.id as shift_id,
        sh.name as shift_name,
        s.date,
        COUNT(s.id) as assigned,
        w.required_nurses_per_shift as required
    FROM wards w
    CROSS JOIN shifts sh
    CROSS JOIN (
        SELECT DISTINCT date FROM schedules 
        WHERE date BETWEEN '$startDate' AND '$endDate'
    ) dates
    LEFT JOIN schedules s ON s.ward_id = w.id 
        AND s.shift_id = sh.id 
        AND s.date = dates.date
        AND s.status != 'cancelled'
    WHERE dates.date BETWEEN '$startDate' AND '$endDate'
    GROUP BY w.id, sh.id, dates.date
    HAVING assigned < required OR assigned IS NULL
";

$coverageResult = $conn->query($coverageQuery);
$understaffed = [];
while ($row = $coverageResult->fetch_assoc()) {
    $understaffed[] = $row;
}
$stats['understaffed_shifts'] = count($understaffed);

// Nurse workload statistics
$nurseWorkload = [];
$nurseQuery = "
    SELECT 
        n.id,
        u.full_name,
        COUNT(s.id) as total_shifts,
        n.maximum_weekly_hours,
        (COUNT(s.id) * 8) as hours_assigned
    FROM nurses n
    JOIN users u ON n.user_id = u.id
    LEFT JOIN schedules s ON s.nurse_id = n.id 
        AND s.date BETWEEN '$startDate' AND '$endDate'
        AND s.status != 'cancelled'
    WHERE n.approved = 1 AND n.status = 'active'
    GROUP BY n.id
    ORDER BY total_shifts DESC
";
$nurseResult = $conn->query($nurseQuery);
while ($row = $nurseResult->fetch_assoc()) {
    $nurseWorkload[] = $row;
}

// Ward coverage statistics
$wardCoverage = [];
$wardQuery = "
    SELECT 
        w.id,
        w.name,
        COUNT(DISTINCT s.date) as days_scheduled,
        COUNT(s.id) as total_assignments,
        AVG(CASE WHEN s.id IS NOT NULL THEN 1 ELSE 0 END) as avg_coverage
    FROM wards w
    LEFT JOIN schedules s ON s.ward_id = w.id 
        AND s.date BETWEEN '$startDate' AND '$endDate'
        AND s.status != 'cancelled'
    GROUP BY w.id
    ORDER BY total_assignments DESC
";
$wardResult = $conn->query($wardQuery);
while ($row = $wardResult->fetch_assoc()) {
    $wardCoverage[] = $row;
}

// Get all wards and nurses for filters
$wards = [];
$wardsResult = $conn->query("SELECT id, name FROM wards ORDER BY name");
while ($row = $wardsResult->fetch_assoc()) {
    $wards[] = $row;
}

$nurses = [];
$nursesResult = $conn->query("
    SELECT n.id, u.full_name 
    FROM nurses n
    JOIN users u ON n.user_id = u.id
    WHERE n.approved = 1 AND n.status = 'active'
    ORDER BY u.full_name
");
while ($row = $nursesResult->fetch_assoc()) {
    $nurses[] = $row;
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Schedule Management - Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
    <style>
        .schedule-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            flex-wrap: wrap;
            gap: 1rem;
        }
        
        .view-mode-selector {
            display: flex;
            gap: 0.5rem;
            background: var(--bg-color);
            padding: 0.25rem;
            border-radius: 8px;
        }
        
        .view-mode-btn {
            padding: 0.5rem 1rem;
            border: none;
            background: transparent;
            cursor: pointer;
            border-radius: 6px;
            font-weight: 500;
            transition: all 0.2s;
        }
        
        .view-mode-btn.active {
            background: var(--primary-color);
            color: white;
        }
        
        .stats-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }
        
        .stat-card-mini {
            background: var(--card-bg);
            padding: 1rem;
            border-radius: 8px;
            box-shadow: var(--shadow);
            border-left: 4px solid var(--primary-color);
        }
        
        .stat-card-mini.warning {
            border-left-color: var(--warning-color);
        }
        
        .stat-card-mini.danger {
            border-left-color: var(--danger-color);
        }
        
        .stat-value-mini {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--primary-color);
        }
        
        .stat-label-mini {
            font-size: 0.875rem;
            color: var(--text-secondary);
            margin-top: 0.25rem;
        }
        
        .filters-bar {
            background: var(--card-bg);
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
            align-items: center;
        }
        
        .filter-group {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .filter-group label {
            font-size: 0.875rem;
            color: var(--text-secondary);
            white-space: nowrap;
        }
        
        .calendar-view {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
        }
        
        .calendar-day {
            background: var(--card-bg);
            border-radius: 8px;
            padding: 1rem;
            box-shadow: var(--shadow);
        }
        
        .day-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
            padding-bottom: 0.75rem;
            border-bottom: 2px solid var(--border-color);
        }
        
        .day-date {
            font-weight: 600;
            color: var(--text-primary);
        }
        
        .day-count {
            background: var(--primary-color);
            color: white;
            padding: 0.25rem 0.75rem;
            border-radius: 12px;
            font-size: 0.875rem;
        }
        
        .day-shifts {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }
        
        .shift-group {
            background: var(--bg-color);
            padding: 0.75rem;
            border-radius: 6px;
        }
        
        .shift-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0.5rem;
        }
        
        .shift-name {
            font-weight: 600;
            color: var(--text-primary);
        }
        
        .shift-time {
            font-size: 0.875rem;
            color: var(--text-secondary);
        }
        
        .shift-assignments {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }
        
        .assignment-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.5rem;
            background: white;
            border-radius: 4px;
            border-left: 3px solid var(--primary-color);
        }
        
        .assignment-nurse {
            font-weight: 500;
            color: var(--text-primary);
        }
        
        .assignment-ward {
            font-size: 0.875rem;
            color: var(--text-secondary);
        }
        
        .list-view {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }
        
        .schedule-item {
            background: var(--card-bg);
            padding: 1rem;
            border-radius: 8px;
            box-shadow: var(--shadow);
            display: grid;
            grid-template-columns: 150px 120px 1fr 1fr 100px 120px;
            gap: 1rem;
            align-items: center;
            transition: transform 0.2s;
        }
        
        .schedule-item:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        
        .nurse-view, .ward-view {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }
        
        .nurse-card, .ward-card {
            background: var(--card-bg);
            padding: 1.5rem;
            border-radius: 8px;
            box-shadow: var(--shadow);
        }
        
        .nurse-header, .ward-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid var(--border-color);
        }
        
        .workload-bar {
            height: 8px;
            background: var(--border-color);
            border-radius: 4px;
            margin-top: 0.5rem;
            overflow: hidden;
        }
        
        .workload-fill {
            height: 100%;
            background: var(--success-color);
            transition: width 0.3s;
        }
        
        .workload-fill.warning {
            background: var(--warning-color);
        }
        
        .workload-fill.danger {
            background: var(--danger-color);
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
        
        .coverage-indicator {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.25rem 0.75rem;
            border-radius: 12px;
            font-size: 0.875rem;
        }
        
        .coverage-good {
            background: #d1fae5;
            color: #065f46;
        }
        
        .coverage-warning {
            background: #fef3c7;
            color: #92400e;
        }
        
        .coverage-danger {
            background: #fee2e2;
            color: #991b1b;
        }
        
        .empty-state {
            text-align: center;
            padding: 3rem;
            color: var(--text-secondary);
        }
        
        @media (max-width: 768px) {
            .schedule-item {
                grid-template-columns: 1fr;
                gap: 0.5rem;
            }
            
            .calendar-view {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <?php include 'nav.php'; ?>
    
    <div class="admin-container">
        <?php include 'sidebar.php'; ?>
        
        <main class="admin-main">
            <div class="schedule-header">
                <div>
                    <h1>📅 Schedule Management</h1>
                    <p class="dashboard-subtitle">View and manage nurse schedules with dynamic analytics</p>
                </div>
                <a href="generate_schedule.php" class="btn btn-primary">🤖 Generate Schedule</a>
            </div>

            <!-- Statistics Cards -->
            <div class="stats-cards">
                <div class="stat-card-mini">
                    <div class="stat-value-mini"><?php echo $stats['total_assignments']; ?></div>
                    <div class="stat-label-mini">Total Assignments</div>
                </div>
                <div class="stat-card-mini <?php echo $stats['understaffed_shifts'] > 0 ? 'danger' : ''; ?>">
                    <div class="stat-value-mini"><?php echo $stats['understaffed_shifts']; ?></div>
                    <div class="stat-label-mini">Understaffed Shifts</div>
                </div>
                <div class="stat-card-mini">
                    <div class="stat-value-mini"><?php echo count($nurseWorkload); ?></div>
                    <div class="stat-label-mini">Active Nurses</div>
                </div>
                <div class="stat-card-mini">
                    <div class="stat-value-mini"><?php echo count($wardCoverage); ?></div>
                    <div class="stat-label-mini">Wards Covered</div>
                </div>
            </div>

            <!-- Filters -->
            <div class="filters-bar">
                <form method="GET" style="display: flex; gap: 1rem; flex-wrap: wrap; align-items: center; flex: 1;">
                    <input type="hidden" name="view" value="<?php echo htmlspecialchars($viewMode); ?>">
                    
                    <div class="filter-group">
                        <label>Start Date:</label>
                        <input type="date" name="start" value="<?php echo $startDate; ?>" required>
                    </div>
                    
                    <div class="filter-group">
                        <label>End Date:</label>
                        <input type="date" name="end" value="<?php echo $endDate; ?>" required>
                    </div>
                    
                    <div class="filter-group">
                        <label>Ward:</label>
                        <select name="ward" onchange="this.form.submit()">
                            <option value="">All Wards</option>
                            <?php foreach ($wards as $ward): ?>
                                <option value="<?php echo $ward['id']; ?>" <?php echo $wardFilter == $ward['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($ward['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label>Nurse:</label>
                        <select name="nurse" onchange="this.form.submit()">
                            <option value="">All Nurses</option>
                            <?php foreach ($nurses as $nurse): ?>
                                <option value="<?php echo $nurse['id']; ?>" <?php echo $nurseFilter == $nurse['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($nurse['full_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Apply Filters</button>
                    <a href="schedules.php" class="btn btn-secondary">Clear</a>
                </form>
            </div>

            <!-- View Mode Selector -->
            <div class="view-mode-selector">
                <button class="view-mode-btn <?php echo $viewMode === 'calendar' ? 'active' : ''; ?>" onclick="switchView('calendar')">
                    📅 Calendar
                </button>
                <button class="view-mode-btn <?php echo $viewMode === 'list' ? 'active' : ''; ?>" onclick="switchView('list')">
                    📋 List
                </button>
                <button class="view-mode-btn <?php echo $viewMode === 'nurse' ? 'active' : ''; ?>" onclick="switchView('nurse')">
                    👤 By Nurse
                </button>
                <button class="view-mode-btn <?php echo $viewMode === 'ward' ? 'active' : ''; ?>" onclick="switchView('ward')">
                    🏥 By Ward
                </button>
            </div>

            <!-- Calendar View -->
            <?php if ($viewMode === 'calendar'): ?>
                <div class="calendar-view">
                    <?php 
                    $current = strtotime($startDate);
                    $end = strtotime($endDate);
                    while ($current <= $end): 
                        $date = date('Y-m-d', $current);
                        $daySchedules = $schedulesByDate[$date] ?? [];
                        $dayOfWeek = date('l', $current);
                    ?>
                        <div class="calendar-day">
                            <div class="day-header">
                                <div>
                                    <div class="day-date"><?php echo date('M d', $current); ?></div>
                                    <div style="font-size: 0.875rem; color: var(--text-secondary);"><?php echo $dayOfWeek; ?></div>
                                </div>
                                <div class="day-count"><?php echo count($daySchedules); ?> shifts</div>
                            </div>
                            
                            <?php if (empty($daySchedules)): ?>
                                <div class="empty-state" style="padding: 1rem; font-size: 0.875rem;">
                                    No assignments
                                </div>
                            <?php else: ?>
                                <?php
                                // Group by shift
                                $shiftsGrouped = [];
                                foreach ($daySchedules as $sched) {
                                    $shiftId = $sched['shift_id'];
                                    if (!isset($shiftsGrouped[$shiftId])) {
                                        $shiftsGrouped[$shiftId] = [
                                            'shift' => $sched,
                                            'assignments' => []
                                        ];
                                    }
                                    $shiftsGrouped[$shiftId]['assignments'][] = $sched;
                                }
                                ?>
                                
                                <div class="day-shifts">
                                    <?php foreach ($shiftsGrouped as $group): 
                                        $shift = $group['shift'];
                                        $shiftClass = 'shift-' . strtolower($shift['shift_name']);
                                    ?>
                                        <div class="shift-group">
                                            <div class="shift-header">
                                                <span class="shift-name"><?php echo htmlspecialchars($shift['shift_name']); ?></span>
                                                <span class="shift-time">
                                                    <?php echo date('g:i A', strtotime($shift['start_time'])); ?> - 
                                                    <?php echo date('g:i A', strtotime($shift['end_time'])); ?>
                                                </span>
                                            </div>
                                            <div class="shift-assignments">
                                                <?php 
                                                // Group by ward
                                                $wardGroups = [];
                                                foreach ($group['assignments'] as $assign) {
                                                    $wardId = $assign['ward_id'];
                                                    if (!isset($wardGroups[$wardId])) {
                                                        $wardGroups[$wardId] = [];
                                                    }
                                                    $wardGroups[$wardId][] = $assign;
                                                }
                                                
                                                foreach ($wardGroups as $wardAssignments):
                                                    $firstAssign = $wardAssignments[0];
                                                    $required = $firstAssign['required_nurses_per_shift'] ?? 2;
                                                    $assigned = count($wardAssignments);
                                                    $coverageClass = $assigned >= $required ? 'coverage-good' : ($assigned >= $required * 0.5 ? 'coverage-warning' : 'coverage-danger');
                                                ?>
                                                    <div class="assignment-item">
                                                        <div>
                                                            <div class="assignment-nurse">
                                                                <?php echo htmlspecialchars($firstAssign['ward_name']); ?>
                                                            </div>
                                                            <div class="assignment-ward">
                                                                <?php foreach ($wardAssignments as $assign): ?>
                                                                    <?php echo htmlspecialchars($assign['nurse_name']); ?><?php echo $assign !== end($wardAssignments) ? ', ' : ''; ?>
                                                                <?php endforeach; ?>
                                                            </div>
                                                        </div>
                                                        <span class="coverage-indicator <?php echo $coverageClass; ?>">
                                                            <?php echo $assigned; ?>/<?php echo $required; ?>
                                                        </span>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php 
                        $current = strtotime('+1 day', $current);
                    endwhile; 
                    ?>
                </div>
            <?php endif; ?>

            <!-- List View -->
            <?php if ($viewMode === 'list'): ?>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Day</th>
                                <th>Shift</th>
                                <th>Time</th>
                                <th>Nurse</th>
                                <th>Ward</th>
                                <th>Coverage</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            // Pre-calculate coverage for each ward/shift/date combination
                            $coverageMap = [];
                            foreach ($schedules as $s) {
                                $key = $s['ward_id'] . '_' . $s['shift_id'] . '_' . $s['date'];
                                if (!isset($coverageMap[$key])) {
                                    $coverageMap[$key] = 0;
                                }
                                $coverageMap[$key]++;
                            }
                            
                            foreach ($schedules as $schedule): 
                                $dayOfWeek = date('l', strtotime($schedule['date']));
                                $required = $schedule['required_nurses_per_shift'] ?? 2;
                                
                                // Get assigned count from pre-calculated map
                                $key = $schedule['ward_id'] . '_' . $schedule['shift_id'] . '_' . $schedule['date'];
                                $assignedCount = $coverageMap[$key] ?? 0;
                                
                                $coverageClass = $assignedCount >= $required ? 'coverage-good' : ($assignedCount >= $required * 0.5 ? 'coverage-warning' : 'coverage-danger');
                                $shiftClass = 'shift-' . strtolower($schedule['shift_name']);
                            ?>
                                <tr>
                                    <td><?php echo date('M d, Y', strtotime($schedule['date'])); ?></td>
                                    <td><?php echo $dayOfWeek; ?></td>
                                    <td>
                                        <span class="shift-badge <?php echo $shiftClass; ?>">
                                            <?php echo htmlspecialchars($schedule['shift_name']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php echo date('g:i A', strtotime($schedule['start_time'])); ?> - 
                                        <?php echo date('g:i A', strtotime($schedule['end_time'])); ?>
                                    </td>
                                    <td><strong><?php echo htmlspecialchars($schedule['nurse_name']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($schedule['ward_name']); ?></td>
                                    <td>
                                        <span class="coverage-indicator <?php echo $coverageClass; ?>">
                                            <?php echo $assignedCount; ?>/<?php echo $required; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge"><?php echo htmlspecialchars($schedule['status']); ?></span>
                                    </td>
                                    <td>
                                        <button class="btn btn-danger btn-small" onclick="deleteSchedule(<?php echo $schedule['id']; ?>)">Delete</button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

            <!-- Nurse View -->
            <?php if ($viewMode === 'nurse'): ?>
                <div class="nurse-view">
                    <?php 
                    // Group by nurse
                    $nurseGroups = [];
                    foreach ($schedules as $schedule) {
                        $nurseId = $schedule['nurse_id'];
                        if (!isset($nurseGroups[$nurseId])) {
                            $nurseGroups[$nurseId] = [
                                'nurse' => $schedule,
                                'schedules' => []
                            ];
                        }
                        $nurseGroups[$nurseId]['schedules'][] = $schedule;
                    }
                    
                    foreach ($nurseGroups as $group):
                        $nurse = $group['nurse'];
                        $totalShifts = count($group['schedules']);
                        $totalHours = $totalShifts * 8;
                        $maxHours = $nurse['maximum_weekly_hours'] ?? 40;
                        $hoursPercent = $maxHours > 0 ? ($totalHours / $maxHours) * 100 : 0;
                        $workloadClass = $hoursPercent >= 100 ? 'danger' : ($hoursPercent >= 80 ? 'warning' : '');
                    ?>
                        <div class="nurse-card">
                            <div class="nurse-header">
                                <div>
                                    <h3><?php echo htmlspecialchars($nurse['nurse_name']); ?></h3>
                                    <p style="color: var(--text-secondary); margin: 0.25rem 0 0 0;">
                                        <?php echo htmlspecialchars($nurse['nurse_email']); ?> | 
                                        ID: <?php echo htmlspecialchars($nurse['employee_number'] ?: 'N/A'); ?>
                                    </p>
                                </div>
                                <div style="text-align: right;">
                                    <div style="font-size: 1.5rem; font-weight: 700; color: var(--primary-color);">
                                        <?php echo $totalShifts; ?> shifts
                                    </div>
                                    <div style="font-size: 0.875rem; color: var(--text-secondary);">
                                        <?php echo $totalHours; ?>h / <?php echo $maxHours; ?>h
                                    </div>
                                    <div class="workload-bar">
                                        <div class="workload-fill <?php echo $workloadClass; ?>" 
                                             style="width: <?php echo min(100, $hoursPercent); ?>%"></div>
                                    </div>
                                </div>
                            </div>
                            
                            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 0.75rem; margin-top: 1rem;">
                                <?php foreach ($group['schedules'] as $sched): 
                                    $shiftClass = 'shift-' . strtolower($sched['shift_name']);
                                ?>
                                    <div style="background: var(--bg-color); padding: 0.75rem; border-radius: 6px; border-left: 3px solid var(--primary-color);">
                                        <div style="font-weight: 600; color: var(--text-primary);">
                                            <?php echo date('M d', strtotime($sched['date'])); ?>
                                        </div>
                                        <div style="font-size: 0.875rem; color: var(--text-secondary); margin-top: 0.25rem;">
                                            <span class="shift-badge <?php echo $shiftClass; ?>" style="font-size: 0.75rem;">
                                                <?php echo htmlspecialchars($sched['shift_name']); ?>
                                            </span>
                                        </div>
                                        <div style="font-size: 0.875rem; color: var(--text-secondary); margin-top: 0.25rem;">
                                            <?php echo htmlspecialchars($sched['ward_name']); ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <!-- Ward View -->
            <?php if ($viewMode === 'ward'): ?>
                <div class="ward-view">
                    <?php 
                    // Group by ward
                    $wardGroups = [];
                    foreach ($schedules as $schedule) {
                        $wardId = $schedule['ward_id'];
                        if (!isset($wardGroups[$wardId])) {
                            $wardGroups[$wardId] = [
                                'ward' => $schedule,
                                'schedules' => []
                            ];
                        }
                        $wardGroups[$wardId]['schedules'][] = $schedule;
                    }
                    
                    foreach ($wardGroups as $group):
                        $ward = $group['ward'];
                        $totalAssignments = count($group['schedules']);
                    ?>
                        <div class="ward-card">
                            <div class="ward-header">
                                <div>
                                    <h3><?php echo htmlspecialchars($ward['ward_name']); ?></h3>
                                    <p style="color: var(--text-secondary); margin: 0.25rem 0 0 0;">
                                        <?php echo htmlspecialchars($ward['ward_location'] ?: 'Location not set'); ?>
                                    </p>
                                </div>
                                <div style="text-align: right;">
                                    <div style="font-size: 1.5rem; font-weight: 700; color: var(--primary-color);">
                                        <?php echo $totalAssignments; ?> assignments
                                    </div>
                                    <div style="font-size: 0.875rem; color: var(--text-secondary);">
                                        Required: <?php echo $ward['required_nurses_per_shift'] ?? 2; ?> per shift
                                    </div>
                                </div>
                            </div>
                            
                            <div style="margin-top: 1rem;">
                                <table style="width: 100%;">
                                    <thead>
                                        <tr>
                                            <th>Date</th>
                                            <th>Shift</th>
                                            <th>Time</th>
                                            <th>Nurses Assigned</th>
                                            <th>Coverage</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        // Group by date and shift
                                        $dateShiftGroups = [];
                                        foreach ($group['schedules'] as $sched) {
                                            $key = $sched['date'] . '_' . $sched['shift_id'];
                                            if (!isset($dateShiftGroups[$key])) {
                                                $dateShiftGroups[$key] = [
                                                    'info' => $sched,
                                                    'nurses' => []
                                                ];
                                            }
                                            $dateShiftGroups[$key]['nurses'][] = $sched;
                                        }
                                        
                                        foreach ($dateShiftGroups as $dsGroup):
                                            $info = $dsGroup['info'];
                                            $nurses = $dsGroup['nurses'];
                                            $required = $info['required_nurses_per_shift'] ?? 2;
                                            $assigned = count($nurses);
                                            $coverageClass = $assigned >= $required ? 'coverage-good' : ($assigned >= $required * 0.5 ? 'coverage-warning' : 'coverage-danger');
                                            $shiftClass = 'shift-' . strtolower($info['shift_name']);
                                        ?>
                                            <tr>
                                                <td><?php echo date('M d, Y', strtotime($info['date'])); ?></td>
                                                <td>
                                                    <span class="shift-badge <?php echo $shiftClass; ?>">
                                                        <?php echo htmlspecialchars($info['shift_name']); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <?php echo date('g:i A', strtotime($info['start_time'])); ?> - 
                                                    <?php echo date('g:i A', strtotime($info['end_time'])); ?>
                                                </td>
                                                <td>
                                                    <?php foreach ($nurses as $n): ?>
                                                        <?php echo htmlspecialchars($n['nurse_name']); ?><?php echo $n !== end($nurses) ? ', ' : ''; ?>
                                                    <?php endforeach; ?>
                                                </td>
                                                <td>
                                                    <span class="coverage-indicator <?php echo $coverageClass; ?>">
                                                        <?php echo $assigned; ?>/<?php echo $required; ?>
                                                    </span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if (empty($schedules)): ?>
                <div class="empty-state">
                    <div style="font-size: 3rem; margin-bottom: 1rem;">📅</div>
                    <h3>No Schedules Found</h3>
                    <p>No schedules found for the selected date range and filters.</p>
                    <a href="generate_schedule.php" class="btn btn-primary" style="margin-top: 1rem;">Generate Schedule</a>
                </div>
            <?php endif; ?>
        </main>
    </div>

    <script>
        function switchView(view) {
            const url = new URL(window.location);
            url.searchParams.set('view', view);
            window.location = url.toString();
        }
        
        function deleteSchedule(id) {
            if (confirm('Are you sure you want to delete this schedule assignment?')) {
                fetch('delete_schedule.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'schedule_id=' + id
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert('Error: ' + data.error);
                    }
                })
                .catch(error => {
                    alert('Error deleting schedule');
                });
            }
        }
    </script>
</body>
</html>
