<?php
/**
 * Scheduling Algorithm Test Page
 * Use this to test and verify the backtracking algorithm
 */
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/scheduling_algorithm.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('../login.php');
}

$conn = getDBConnection();
$testResults = [];
$errors = [];

// Test 1: Check Data Availability
$testResults['data_availability'] = [
    'nurses' => $conn->query("SELECT COUNT(*) as count FROM nurses n JOIN users u ON n.user_id = u.id WHERE n.approved = 1 AND n.status = 'active'")->fetch_assoc()['count'],
    'wards' => $conn->query("SELECT COUNT(*) as count FROM wards")->fetch_assoc()['count'],
    'shifts' => $conn->query("SELECT COUNT(*) as count FROM shifts")->fetch_assoc()['count'],
    'ward_assignments' => $conn->query("SELECT COUNT(*) as count FROM nurse_ward_assignments")->fetch_assoc()['count']
];

// Test 2: Check Constraints
$testResults['constraints'] = [];

// Check if nurses have ward assignments
$nursesWithoutWards = $conn->query("
    SELECT COUNT(DISTINCT n.id) as count
    FROM nurses n
    JOIN users u ON n.user_id = u.id
    WHERE n.approved = 1 AND n.status = 'active'
    AND NOT EXISTS (SELECT 1 FROM nurse_ward_assignments nwa WHERE nwa.nurse_id = n.id)
")->fetch_assoc()['count'];
$testResults['constraints']['nurses_without_wards'] = $nursesWithoutWards;

// Test 3: Run Test Schedule Generation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['test_generate'])) {
    $startDate = date('Y-m-d');
    $endDate = date('Y-m-d', strtotime('+3 days'));
    
    try {
        // Delete test schedules
        $conn->query("DELETE FROM schedules WHERE date BETWEEN '$startDate' AND '$endDate'");
        
        // Run algorithm
        $algorithm = new SchedulingAlgorithm($conn);
        $schedule = $algorithm->generateSchedule($startDate, $endDate);
        
        $testResults['generation'] = [
            'success' => true,
            'schedules_created' => count($schedule),
            'date_range' => "$startDate to $endDate"
        ];
        
        // Insert test schedules
        $stmt = $conn->prepare("INSERT INTO schedules (nurse_id, ward_id, shift_id, date, status) VALUES (?, ?, ?, ?, 'assigned')");
        foreach ($schedule as $s) {
            $stmt->bind_param("iiis", $s['nurse_id'], $s['ward_id'], $s['shift_id'], $s['date']);
            $stmt->execute();
        }
        $stmt->close();
        
    } catch (Exception $e) {
        $testResults['generation'] = [
            'success' => false,
            'error' => $e->getMessage()
        ];
        $errors[] = $e->getMessage();
    }
}

// Test 4: Verify Generated Schedules
if (isset($testResults['generation']) && $testResults['generation']['success']) {
    // Check constraint violations
    $violations = [];
    
    // Double shifts
    $doubleShifts = $conn->query("
        SELECT nurse_id, date, COUNT(*) as count
        FROM schedules
        WHERE date BETWEEN '$startDate' AND '$endDate'
        GROUP BY nurse_id, date
        HAVING count > 1
    ")->num_rows;
    $violations['double_shifts'] = $doubleShifts;
    
    // Wrong ward assignments
    $wrongWards = $conn->query("
        SELECT COUNT(*) as count
        FROM schedules s
        LEFT JOIN nurse_ward_assignments nwa 
            ON s.nurse_id = nwa.nurse_id AND s.ward_id = nwa.ward_id
        WHERE s.date BETWEEN '$startDate' AND '$endDate'
        AND nwa.id IS NULL
    ")->fetch_assoc()['count'];
    $violations['wrong_ward_assignments'] = $wrongWards;
    
    // Weekly hours exceeded
    $hoursExceeded = $conn->query("
        SELECT COUNT(*) as count
        FROM (
            SELECT n.id, n.maximum_weekly_hours, 
                   COUNT(s.id) * 8 as hours_this_week
            FROM nurses n
            JOIN schedules s ON n.id = s.nurse_id
            WHERE s.date BETWEEN '$startDate' AND '$endDate'
            GROUP BY n.id
            HAVING hours_this_week > n.maximum_weekly_hours
        ) as exceeded
    ")->fetch_assoc()['count'];
    $violations['hours_exceeded'] = $hoursExceeded;
    
    $testResults['violations'] = $violations;
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Scheduling Algorithm Test</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
    <?php include 'nav.php'; ?>
    
    <div class="admin-container">
        <?php include 'sidebar.php'; ?>
        
        <main class="admin-main">
            <div class="dashboard-header">
                <h1>🧪 Scheduling Algorithm Test</h1>
                <p>Test and verify the backtracking algorithm</p>
            </div>

            <!-- Test 1: Data Availability -->
            <div class="table-container" style="margin-bottom: 2rem;">
                <h2>1. Data Availability Check</h2>
                <table>
                    <thead>
                        <tr>
                            <th>Item</th>
                            <th>Count</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>Active Nurses</td>
                            <td><?php echo $testResults['data_availability']['nurses']; ?></td>
                            <td><?php echo $testResults['data_availability']['nurses'] > 0 ? '✓' : '✗ Need nurses'; ?></td>
                        </tr>
                        <tr>
                            <td>Wards</td>
                            <td><?php echo $testResults['data_availability']['wards']; ?></td>
                            <td><?php echo $testResults['data_availability']['wards'] > 0 ? '✓' : '✗ Need wards'; ?></td>
                        </tr>
                        <tr>
                            <td>Shifts</td>
                            <td><?php echo $testResults['data_availability']['shifts']; ?></td>
                            <td><?php echo $testResults['data_availability']['shifts'] > 0 ? '✓' : '✗ Need shifts'; ?></td>
                        </tr>
                        <tr>
                            <td>Ward Assignments</td>
                            <td><?php echo $testResults['data_availability']['ward_assignments']; ?></td>
                            <td><?php echo $testResults['data_availability']['ward_assignments'] > 0 ? '✓' : '✗ Need assignments'; ?></td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Test 2: Constraints Check -->
            <div class="table-container" style="margin-bottom: 2rem;">
                <h2>2. Constraints Check</h2>
                <table>
                    <thead>
                        <tr>
                            <th>Constraint</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>Nurses without Ward Assignments</td>
                            <td>
                                <?php if ($testResults['constraints']['nurses_without_wards'] > 0): ?>
                                    <span style="color: var(--warning-color);">
                                        ⚠️ <?php echo $testResults['constraints']['nurses_without_wards']; ?> nurses need ward assignments
                                    </span>
                                <?php else: ?>
                                    <span style="color: var(--success-color);">✓ All nurses assigned</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Test 3: Generate Test Schedule -->
            <div class="table-container" style="margin-bottom: 2rem;">
                <h2>3. Test Schedule Generation</h2>
                <form method="POST">
                    <p>This will generate a test schedule for the next 3 days.</p>
                    <button type="submit" name="test_generate" class="btn btn-primary">Generate Test Schedule</button>
                </form>

                <?php if (isset($testResults['generation'])): ?>
                    <div style="margin-top: 1rem; padding: 1rem; background: <?php echo $testResults['generation']['success'] ? '#d1fae5' : '#fee2e2'; ?>; border-radius: 6px;">
                        <?php if ($testResults['generation']['success']): ?>
                            <h3 style="color: #065f46;">✓ Generation Successful</h3>
                            <p><strong>Schedules Created:</strong> <?php echo $testResults['generation']['schedules_created']; ?></p>
                            <p><strong>Date Range:</strong> <?php echo $testResults['generation']['date_range']; ?></p>
                        <?php else: ?>
                            <h3 style="color: #991b1b;">✗ Generation Failed</h3>
                            <p><strong>Error:</strong> <?php echo htmlspecialchars($testResults['generation']['error']); ?></p>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Test 4: Constraint Violations -->
            <?php if (isset($testResults['violations'])): ?>
                <div class="table-container">
                    <h2>4. Constraint Violations Check</h2>
                    <table>
                        <thead>
                            <tr>
                                <th>Constraint</th>
                                <th>Violations</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>Double Shifts (Same Day)</td>
                                <td><?php echo $testResults['violations']['double_shifts']; ?></td>
                                <td><?php echo $testResults['violations']['double_shifts'] == 0 ? '✓ Pass' : '✗ Fail'; ?></td>
                            </tr>
                            <tr>
                                <td>Wrong Ward Assignments</td>
                                <td><?php echo $testResults['violations']['wrong_ward_assignments']; ?></td>
                                <td><?php echo $testResults['violations']['wrong_ward_assignments'] == 0 ? '✓ Pass' : '✗ Fail'; ?></td>
                            </tr>
                            <tr>
                                <td>Weekly Hours Exceeded</td>
                                <td><?php echo $testResults['violations']['hours_exceeded']; ?></td>
                                <td><?php echo $testResults['violations']['hours_exceeded'] == 0 ? '✓ Pass' : '✗ Fail'; ?></td>
                            </tr>
                        </tbody>
                    </table>

                    <?php 
                    $allPass = $testResults['violations']['double_shifts'] == 0 
                            && $testResults['violations']['wrong_ward_assignments'] == 0 
                            && $testResults['violations']['hours_exceeded'] == 0;
                    ?>
                    <div style="margin-top: 1rem; padding: 1rem; background: <?php echo $allPass ? '#d1fae5' : '#fee2e2'; ?>; border-radius: 6px;">
                        <h3 style="color: <?php echo $allPass ? '#065f46' : '#991b1b'; ?>;">
                            <?php echo $allPass ? '✓ All Constraints Satisfied!' : '✗ Some Constraints Violated'; ?>
                        </h3>
                        <?php if ($allPass): ?>
                            <p>The backtracking algorithm is working correctly!</p>
                        <?php else: ?>
                            <p>Please review the violations above and check your configuration.</p>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Quick Links -->
            <div style="margin-top: 2rem;">
                <h2>Quick Actions</h2>
                <div style="display: flex; gap: 1rem; flex-wrap: wrap;">
                    <a href="nurses.php" class="btn btn-secondary">Manage Nurses</a>
                    <a href="wards.php" class="btn btn-secondary">Manage Wards</a>
                    <a href="schedules.php" class="btn btn-secondary">View Schedules</a>
                    <a href="dashboard.php" class="btn btn-primary">Back to Dashboard</a>
                </div>
            </div>
        </main>
    </div>
</body>
</html>

