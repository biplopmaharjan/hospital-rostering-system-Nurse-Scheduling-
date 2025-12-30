<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/scheduling_algorithm.php';

// Check if admin is logged in
if (!isLoggedIn() || !isAdmin()) {
    redirect('../login.php');
}

$error = '';
$success = '';
$schedule_count = 0;
$warnings = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $startDate = $_POST['startDate'] ?? '';
    $endDate = $_POST['endDate'] ?? '';
    $nursesPerShift = intval($_POST['nursesPerShift'] ?? 2);

    if (empty($startDate) || empty($endDate)) {
        $error = 'Please provide both start and end dates';
    } elseif ($startDate > $endDate) {
        $error = 'Start date must be before end date';
    } else {
        $conn = getDBConnection();

        // Check if we have required data
        $nursesCount = $conn->query("SELECT COUNT(*) as count FROM nurses n JOIN users u ON n.user_id = u.id WHERE n.approved = 1 AND n.status = 'active' AND u.role = 'nurse'")->fetch_assoc()['count'];
        $wardsCount = $conn->query("SELECT COUNT(*) as count FROM wards")->fetch_assoc()['count'];
        $shiftsCount = $conn->query("SELECT COUNT(*) as count FROM shifts")->fetch_assoc()['count'];

        if ($nursesCount == 0) {
            $error = 'No approved active nurses available for scheduling';
        } elseif ($wardsCount == 0) {
            $error = 'No wards available';
        } elseif ($shiftsCount == 0) {
            $error = 'No shift templates defined';
        } else {
            // Check if nurses are assigned to wards (check if table exists first)
            $tableCheck = $conn->query("SHOW TABLES LIKE 'nurse_ward_assignments'");
            $nursesWithWards = 0;
            
            if ($tableCheck && $tableCheck->num_rows > 0) {
                $nursesWithWards = $conn->query("
                    SELECT COUNT(DISTINCT n.id) as count
                    FROM nurses n
                    JOIN nurse_ward_assignments nwa ON n.id = nwa.nurse_id
                    WHERE n.approved = 1 AND n.status = 'active'
                ")->fetch_assoc()['count'];
            }
            
            if ($nursesWithWards == 0) {
                $error = 'No nurses are assigned to wards. Please assign nurses to wards in Nurse Management before generating schedules.';
            } else {
            try {
                // Delete existing schedules in date range
                $conn->query("DELETE FROM schedules WHERE date BETWEEN '$startDate' AND '$endDate'");

                // Use backtracking algorithm
                $algorithm = new SchedulingAlgorithm($conn);
                $schedule = $algorithm->generateSchedule($startDate, $endDate);

                // Check if schedule was generated
                if (empty($schedule)) {
                    $error = 'Failed to generate schedule. Please check: 1) Nurses are assigned to wards, 2) Nurses have availability set, 3) There are enough nurses for the required shifts.';
                } else {
                    // Insert schedules into database
                    $stmt = $conn->prepare("
                        INSERT INTO schedules (nurse_id, ward_id, shift_id, date, status) 
                        VALUES (?, ?, ?, ?, 'assigned')
                    ");

                    foreach ($schedule as $assignment) {
                        $stmt->bind_param("iiis", 
                            $assignment['nurse_id'],
                            $assignment['ward_id'],
                            $assignment['shift_id'],
                            $assignment['date']
                        );
                        $stmt->execute();
                        $schedule_count++;
                    }

                    $stmt->close();

                    // Check for understaffed shifts (simplified check)
                    $understaffedCheck = $conn->query("
                        SELECT w.name, sh.name as shift_name, sc.date, 
                               COUNT(sc.id) as assigned, 
                               w.required_nurses_per_shift as required
                        FROM schedules sc
                        JOIN wards w ON sc.ward_id = w.id
                        JOIN shifts sh ON sc.shift_id = sh.id
                        WHERE sc.date BETWEEN '$startDate' AND '$endDate'
                        GROUP BY sc.ward_id, sc.shift_id, sc.date
                        HAVING assigned < required
                        LIMIT 10
                    ");
                    
                    if ($understaffedCheck->num_rows > 0) {
                        $warnings[] = "Warning: Some shifts are understaffed. Please review the schedule.";
                    }

                    $success = "Schedule generated successfully! Created $schedule_count schedule entries.";
                    if (!empty($warnings)) {
                        $success .= " " . implode(" ", $warnings);
                    }
                }

            } catch (Exception $e) {
                $error = "Scheduling error: " . $e->getMessage();
            }
            }
        }
        $conn->close();
    }
}

// Store results in session
if ($error) {
    $_SESSION['error'] = $error;
} elseif ($success) {
    $_SESSION['success'] = $success;
    // Store date range for conflict analysis
    if (isset($startDate) && isset($endDate)) {
        $_SESSION['last_schedule_start'] = $startDate;
        $_SESSION['last_schedule_end'] = $endDate;
    }
}

// Redirect to schedules page to view generated schedule dynamically
if (isset($schedule_count) && $schedule_count > 0) {
    redirect('schedules.php?start=' . urlencode($startDate ?? date('Y-m-d')) . '&end=' . urlencode($endDate ?? date('Y-m-d')) . '&view=calendar');
} elseif (!empty($warnings)) {
    redirect('conflicts.php?start=' . urlencode($startDate ?? date('Y-m-d')) . '&end=' . urlencode($endDate ?? date('Y-m-d')));
} else {
    redirect('dashboard.php');
}
?>
