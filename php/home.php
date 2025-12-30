<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

// Check if user is logged in
if (!isLoggedIn()) {
    redirect('login.php');
}

$conn = getDBConnection();
$today = date('Y-m-d');
$currentDate = $today;

// Get all wards with patient counts, sorted by patient count descending
$wards = [];

// Check if columns exist, use COALESCE for compatibility
$result = $conn->query("
    SELECT w.*, 
           COUNT(DISTINCT p.id) as actual_patient_count,
           COALESCE(
               NULLIF(w.current_patient_count, 0),
               COUNT(DISTINCT p.id),
               0
           ) as display_patient_count
    FROM wards w
    LEFT JOIN patients p ON w.id = p.ward_id AND (p.discharge_date IS NULL OR p.discharge_date = '')
    GROUP BY w.id
    ORDER BY display_patient_count DESC, COALESCE(w.scheduling_priority, 3) ASC
");

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $wards[] = $row;
    }
} else {
    // Fallback query if columns don't exist
    $result = $conn->query("
        SELECT w.*, 
               COUNT(DISTINCT p.id) as actual_patient_count,
               COUNT(DISTINCT p.id) as display_patient_count
        FROM wards w
        LEFT JOIN patients p ON w.id = p.ward_id AND (p.discharge_date IS NULL OR p.discharge_date = '')
        GROUP BY w.id
        ORDER BY display_patient_count DESC
    ");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $wards[] = $row;
        }
    }
}

// Get all shifts
$shifts = [];
$shifts_result = $conn->query("SELECT id, name, start_time, end_time FROM shifts ORDER BY start_time");
if ($shifts_result) {
    while ($row = $shifts_result->fetch_assoc()) {
        $shifts[] = $row;
    }
}

// For each ward, get required vs assigned nurses for today's shifts
$wardsWithShifts = [];
foreach ($wards as $ward) {
    $ward['shifts_data'] = [];
    
    // Set default values if columns don't exist
    $ward['required_nurses_per_shift'] = isset($ward['required_nurses_per_shift']) ? intval($ward['required_nurses_per_shift']) : 2;
    $ward['scheduling_priority'] = isset($ward['scheduling_priority']) ? intval($ward['scheduling_priority']) : 3;
    $ward['current_patient_count'] = isset($ward['current_patient_count']) ? intval($ward['current_patient_count']) : 0;
    $ward['display_patient_count'] = isset($ward['display_patient_count']) ? intval($ward['display_patient_count']) : 0;
    $ward['capacity'] = isset($ward['capacity']) ? intval($ward['capacity']) : 0;
    
    foreach ($shifts as $shift) {
        $required = $ward['required_nurses_per_shift'];
        
        // Count assigned nurses for this ward/shift today
        $ward_id = intval($ward['id']);
        $shift_id = intval($shift['id']);
        $assigned_result = $conn->query("
            SELECT COUNT(*) as count 
            FROM schedules s
            WHERE s.ward_id = $ward_id 
            AND s.shift_id = $shift_id
            AND s.date = '$currentDate'
            AND (s.status IS NULL OR s.status != 'cancelled')
        ");
        
        if ($assigned_result) {
            $assigned = intval($assigned_result->fetch_assoc()['count']);
        } else {
            $assigned = 0;
        }
        
        $ward['shifts_data'][] = [
            'shift_id' => intval($shift['id']),
            'shift_name' => $shift['name'],
            'required' => $required,
            'assigned' => $assigned,
            'shortage' => max(0, $required - $assigned),
            'sufficient' => $assigned >= $required
        ];
    }
    
    $wardsWithShifts[] = $ward;
}
$wards = $wardsWithShifts;

// Close connection safely
if (isset($conn) && $conn) {
    $conn->close();
}

$userRole = getUserRole();

// Redirect nurses to their home page
if ($userRole === 'nurse') {
    redirect('nurse/home.php');
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hospital Dashboard - Ward Overview</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/admin.css">
    <style>
        .home-header {
            background: linear-gradient(135deg, var(--primary-color), #1e40af);
            color: white;
            padding: 2rem;
            border-radius: 8px;
            margin-bottom: 2rem;
        }
        
        .home-header h1 {
            margin: 0 0 0.5rem 0;
            color: white;
        }
        
        .home-header p {
            margin: 0;
            opacity: 0.9;
        }
        
        .ward-card {
            background: var(--card-bg);
            border-radius: 8px;
            box-shadow: var(--shadow);
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            border-left: 4px solid var(--primary-color);
            transition: transform 0.2s, box-shadow 0.2s;
        }
        
        .ward-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        
        .ward-card.high-priority {
            border-left-color: var(--danger-color);
            background: linear-gradient(to right, #fee2e2 0%, var(--card-bg) 5%);
        }
        
        .ward-card.medium-priority {
            border-left-color: var(--warning-color);
        }
        
        .ward-card.low-priority {
            border-left-color: var(--success-color);
        }
        
        .ward-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 1rem;
        }
        
        .ward-title {
            flex: 1;
        }
        
        .ward-title h3 {
            margin: 0 0 0.25rem 0;
            font-size: 1.5rem;
            color: var(--text-primary);
        }
        
        .ward-meta {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
            margin-top: 0.5rem;
        }
        
        .ward-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 12px;
            font-size: 0.875rem;
            font-weight: 500;
        }
        
        .patient-count-display {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin: 1rem 0;
            padding: 1rem;
            background: var(--bg-color);
            border-radius: 6px;
        }
        
        .patient-count-large {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--primary-color);
        }
        
        .patient-count-label {
            font-size: 0.9rem;
            color: var(--text-secondary);
        }
        
        .occupancy-bar {
            flex: 1;
            height: 8px;
            background: var(--border-color);
            border-radius: 4px;
            overflow: hidden;
            margin: 0 1rem;
        }
        
        .occupancy-fill {
            height: 100%;
            background: var(--success-color);
            transition: width 0.3s;
        }
        
        .occupancy-fill.warning {
            background: var(--warning-color);
        }
        
        .occupancy-fill.danger {
            background: var(--danger-color);
        }
        
        .shifts-overview {
            margin-top: 1.5rem;
        }
        
        .shifts-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-top: 1rem;
        }
        
        .shift-card {
            background: var(--bg-color);
            padding: 1rem;
            border-radius: 6px;
            border: 1px solid var(--border-color);
        }
        
        .shift-card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0.75rem;
        }
        
        .shift-name {
            font-weight: 600;
            color: var(--text-primary);
        }
        
        .nurse-assignment {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-top: 0.5rem;
        }
        
        .nurse-count {
            font-size: 1.25rem;
            font-weight: 600;
        }
        
        .nurse-count.assigned {
            color: var(--success-color);
        }
        
        .nurse-count.shortage {
            color: var(--danger-color);
        }
        
        .nurse-count.required {
            color: var(--text-secondary);
        }
        
        .nurse-status {
            font-size: 0.875rem;
            color: var(--text-secondary);
        }
        
        .shortage-warning {
            background: #fee2e2;
            color: #991b1b;
            padding: 0.5rem;
            border-radius: 4px;
            font-size: 0.875rem;
            margin-top: 0.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .sufficient-badge {
            background: #d1fae5;
            color: #065f46;
            padding: 0.25rem 0.5rem;
            border-radius: 4px;
            font-size: 0.75rem;
        }
        
        .stats-summary {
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
        
        .empty-state {
            text-align: center;
            padding: 3rem;
            color: var(--text-secondary);
        }
    </style>
</head>
<body>
    <?php if ($userRole === 'admin'): ?>
        <?php include 'admin/nav.php'; ?>
    <?php else: ?>
        <nav style="background: var(--primary-color); color: white; padding: 1rem;">
            <div style="max-width: 1200px; margin: 0 auto; display: flex; justify-content: space-between; align-items: center;">
                <h2 style="margin: 0;">Hospital Staff Rostering</h2>
                <div>
                    <span>Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?></span>
                    <a href="logout.php" style="color: white; margin-left: 1rem;">Logout</a>
                </div>
            </div>
        </nav>
    <?php endif; ?>
    
    <div class="admin-container">
        <?php if ($userRole === 'admin'): ?>
            <?php include 'admin/sidebar.php'; ?>
        <?php endif; ?>
        
        <main class="admin-main">
            <div class="home-header">
                <h1>🏥 Ward Overview Dashboard</h1>
                <p>Real-time patient load and nurse staffing status - <?php echo date('F d, Y'); ?></p>
            </div>

            <!-- Summary Statistics -->
            <div class="stats-summary">
                <div class="stat-card">
                    <div class="stat-label">Total Wards</div>
                    <div class="stat-value"><?php echo count($wards); ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Total Patients</div>
                    <div class="stat-value">
                        <?php 
                        $totalPatients = array_sum(array_column($wards, 'display_patient_count'));
                        echo $totalPatients;
                        ?>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Wards at Capacity</div>
                    <div class="stat-value">
                        <?php
                        $atCapacity = 0;
                        foreach ($wards as $ward) {
                            if ($ward['display_patient_count'] >= $ward['capacity']) {
                                $atCapacity++;
                            }
                        }
                        echo $atCapacity;
                        ?>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Nurse Shortages Today</div>
                    <div class="stat-value">
                        <?php
                        $totalShortages = 0;
                        foreach ($wards as $ward) {
                            foreach ($ward['shifts_data'] as $shift) {
                                $totalShortages += $shift['shortage'];
                            }
                        }
                        echo $totalShortages;
                        ?>
                    </div>
                </div>
            </div>

            <!-- Wards List (Sorted by Patient Count) -->
            <?php if (empty($wards)): ?>
                <div class="empty-state">
                    <h3>No wards found</h3>
                    <p>Please add wards to the system.</p>
                </div>
            <?php else: ?>
                <?php foreach ($wards as $ward): 
                    $patientCount = $ward['display_patient_count'];
                    $capacity = $ward['capacity'];
                    $occupancyRate = $capacity > 0 ? ($patientCount / $capacity) * 100 : 0;
                    $availableBeds = $capacity - $patientCount;
                    
                    // Determine priority class
                    $priorityClass = 'low-priority';
                    if ($occupancyRate >= 90) {
                        $priorityClass = 'high-priority';
                    } elseif ($occupancyRate >= 70) {
                        $priorityClass = 'medium-priority';
                    }
                ?>
                    <div class="ward-card <?php echo $priorityClass; ?>">
                        <div class="ward-header">
                            <div class="ward-title">
                                <h3><?php echo htmlspecialchars($ward['name']); ?></h3>
                                <div class="ward-meta">
                                    <?php if ($ward['location']): ?>
                                        <span class="ward-badge" style="background: #e0e7ff; color: #3730a3;">
                                            📍 <?php echo htmlspecialchars($ward['location']); ?>
                                        </span>
                                    <?php endif; ?>
                                    <span class="priority-badge priority-<?php echo $ward['scheduling_priority'] ?? 3; ?>">
                                        Priority <?php echo $ward['scheduling_priority'] ?? 3; ?>
                                    </span>
                                    <?php if ($occupancyRate >= 90): ?>
                                        <span class="ward-badge" style="background: var(--danger-color); color: white;">
                                            ⚠️ High Occupancy
                                        </span>
                                    <?php elseif ($occupancyRate >= 70): ?>
                                        <span class="ward-badge" style="background: var(--warning-color); color: white;">
                                            ⚡ Moderate Load
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <!-- Patient Count Display -->
                        <div class="patient-count-display">
                            <div>
                                <div class="patient-count-large"><?php echo $patientCount; ?></div>
                                <div class="patient-count-label">Current Patients</div>
                            </div>
                            <div class="occupancy-bar">
                                <div class="occupancy-fill <?php echo $occupancyRate >= 90 ? 'danger' : ($occupancyRate >= 70 ? 'warning' : ''); ?>" 
                                     style="width: <?php echo min(100, $occupancyRate); ?>%"></div>
                            </div>
                            <div style="text-align: right;">
                                <div style="font-size: 1.25rem; font-weight: 600; color: var(--text-primary);">
                                    <?php echo $capacity; ?>
                                </div>
                                <div class="patient-count-label">Total Capacity</div>
                            </div>
                            <div style="text-align: right;">
                                <div style="font-size: 1.25rem; font-weight: 600; color: <?php echo $availableBeds < 5 ? 'var(--warning-color)' : 'var(--success-color)'; ?>;">
                                    <?php echo $availableBeds; ?>
                                </div>
                                <div class="patient-count-label">Available Beds</div>
                            </div>
                        </div>

                        <!-- Shifts Overview -->
                        <div class="shifts-overview">
                            <h4 style="margin: 0 0 1rem 0; color: var(--text-primary);">Today's Shift Staffing</h4>
                            <div class="shifts-grid">
                                <?php foreach ($ward['shifts_data'] as $shift): ?>
                                    <div class="shift-card">
                                        <div class="shift-card-header">
                                            <span class="shift-name"><?php echo htmlspecialchars($shift['shift_name']); ?></span>
                                            <?php if ($shift['sufficient']): ?>
                                                <span class="sufficient-badge">✓ Sufficient</span>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <div class="nurse-assignment">
                                            <div>
                                                <div class="nurse-count <?php echo $shift['sufficient'] ? 'assigned' : 'shortage'; ?>">
                                                    <?php echo $shift['assigned']; ?>
                                                </div>
                                                <div class="nurse-status">Assigned</div>
                                            </div>
                                            <div style="color: var(--text-secondary);">/</div>
                                            <div>
                                                <div class="nurse-count required">
                                                    <?php echo $shift['required']; ?>
                                                </div>
                                                <div class="nurse-status">Required</div>
                                            </div>
                                        </div>
                                        
                                        <?php if (!$shift['sufficient']): ?>
                                            <div class="shortage-warning">
                                                ⚠️ Shortage: <?php echo $shift['shortage']; ?> nurse(s) needed
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </main>
    </div>
</body>
</html>

