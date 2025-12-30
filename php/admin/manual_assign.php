<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('../login.php');
}

$conn = getDBConnection();
$message = '';
$error = '';

// Handle manual assignment
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nurse_id = intval($_POST['nurse_id'] ?? 0);
    $ward_id = intval($_POST['ward_id'] ?? 0);
    $shift_id = intval($_POST['shift_id'] ?? 0);
    $date = $_POST['date'] ?? '';
    $force = isset($_POST['force_assign']);
    
    if (!$nurse_id || !$ward_id || !$shift_id || !$date) {
        $error = 'All fields are required';
    } else {
        // Check constraints (unless forced)
        $violations = [];
        
        if (!$force) {
            // Check double shift
            $existing = $conn->query("
                SELECT id FROM schedules
                WHERE nurse_id = $nurse_id AND date = '$date'
            ");
            if ($existing->num_rows > 0) {
                $violations[] = "Nurse already has a shift on this date";
            }
            
            // Check ward assignment
            $wardCheck = $conn->query("
                SELECT id FROM nurse_ward_assignments
                WHERE nurse_id = $nurse_id AND ward_id = $ward_id
            ");
            if ($wardCheck->num_rows == 0) {
                $violations[] = "Nurse not assigned to this ward";
            }
            
            // Check weekly hours
            $weekStart = date('Y-m-d', strtotime('monday this week', strtotime($date)));
            $weekEnd = date('Y-m-d', strtotime('sunday this week', strtotime($date)));
            $weekHours = $conn->query("
                SELECT COUNT(*) * 8 as hours
                FROM schedules
                WHERE nurse_id = $nurse_id
                AND date >= '$weekStart' AND date <= '$weekEnd'
            ")->fetch_assoc()['hours'];
            $maxHours = $conn->query("
                SELECT maximum_weekly_hours FROM nurses WHERE id = $nurse_id
            ")->fetch_assoc()['maximum_weekly_hours'] ?? 40;
            
            if ($weekHours + 8 > $maxHours) {
                $violations[] = "Would exceed weekly hours limit ($weekHours/$maxHours)";
            }
        }
        
        if (empty($violations) || $force) {
            $stmt = $conn->prepare("
                INSERT INTO schedules (nurse_id, ward_id, shift_id, date, status) 
                VALUES (?, ?, ?, ?, 'assigned')
            ");
            $stmt->bind_param("iiis", $nurse_id, $ward_id, $shift_id, $date);
            
            if ($stmt->execute()) {
                $message = 'Assignment added successfully' . ($force ? ' (constraints overridden)' : '');
            } else {
                $error = 'Failed to add assignment: ' . $conn->error;
            }
            $stmt->close();
        } else {
            $error = 'Cannot assign: ' . implode(', ', $violations) . '. Check "Force assignment" to override.';
        }
    }
}

// Get data for form
$nurses = [];
$nursesResult = $conn->query("
    SELECT n.id, u.full_name, n.maximum_weekly_hours
    FROM nurses n
    JOIN users u ON n.user_id = u.id
    WHERE n.approved = 1 AND n.status = 'active'
    ORDER BY u.full_name
");
while ($row = $nursesResult->fetch_assoc()) {
    $nurses[] = $row;
}

$wards = [];
$wardsResult = $conn->query("SELECT id, name FROM wards ORDER BY name");
while ($row = $wardsResult->fetch_assoc()) {
    $wards[] = $row;
}

$shifts = [];
$shiftsResult = $conn->query("SELECT id, name FROM shifts ORDER BY start_time");
while ($row = $shiftsResult->fetch_assoc()) {
    $shifts[] = $row;
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manual Assignment - Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
    <?php include 'nav.php'; ?>
    
    <div class="admin-container">
        <?php include 'sidebar.php'; ?>
        
        <main class="admin-main">
            <div class="dashboard-header">
                <h1>Manual Schedule Assignment</h1>
                <a href="conflicts.php" class="btn btn-secondary">Back to Conflicts</a>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <div class="table-container">
                <form method="POST">
                    <div class="form-group">
                        <label for="nurse_id">Select Nurse <span class="required">*</span></label>
                        <select id="nurse_id" name="nurse_id" required>
                            <option value="">-- Select Nurse --</option>
                            <?php foreach ($nurses as $nurse): ?>
                                <option value="<?php echo $nurse['id']; ?>">
                                    <?php echo htmlspecialchars($nurse['full_name']); ?> 
                                    (Max: <?php echo $nurse['maximum_weekly_hours']; ?>h/week)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="ward_id">Select Ward <span class="required">*</span></label>
                        <select id="ward_id" name="ward_id" required>
                            <option value="">-- Select Ward --</option>
                            <?php foreach ($wards as $ward): ?>
                                <option value="<?php echo $ward['id']; ?>">
                                    <?php echo htmlspecialchars($ward['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="shift_id">Select Shift <span class="required">*</span></label>
                        <select id="shift_id" name="shift_id" required>
                            <option value="">-- Select Shift --</option>
                            <?php foreach ($shifts as $shift): ?>
                                <option value="<?php echo $shift['id']; ?>">
                                    <?php echo htmlspecialchars($shift['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="date">Date <span class="required">*</span></label>
                        <input type="date" id="date" name="date" required value="<?php echo date('Y-m-d'); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label style="display: flex; align-items: center; gap: 0.5rem;">
                            <input type="checkbox" name="force_assign" id="force_assign">
                            <span>Force assignment (override constraints)</span>
                        </label>
                        <small>Check this to assign even if constraints are violated</small>
                    </div>
                    
                    <div class="modal-actions">
                        <button type="submit" class="btn btn-primary">Assign</button>
                        <a href="conflicts.php" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </main>
    </div>
</body>
</html>

