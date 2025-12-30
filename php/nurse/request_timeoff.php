<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isLoggedIn() || getUserRole() !== 'nurse') {
    redirect('../login.php');
}

$conn = getDBConnection();
$user_id = $_SESSION['user_id'];
$nurse_id = null;

// Get nurse ID
$nurseResult = $conn->query("SELECT id FROM nurses WHERE user_id = $user_id");
if ($nurseResult && $nurseResult->num_rows > 0) {
    $nurse_id = $nurseResult->fetch_assoc()['id'];
} else {
    $conn->close();
    redirect('../login.php');
}

$message = '';
$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $startDate = $_POST['start_date'] ?? '';
    $endDate = $_POST['end_date'] ?? '';
    $reason = $_POST['reason'] ?? '';
    
    if (empty($startDate) || empty($endDate)) {
        $error = 'Please provide both start and end dates';
    } elseif ($startDate > $endDate) {
        $error = 'Start date must be before end date';
    } elseif ($startDate < date('Y-m-d')) {
        $error = 'Start date cannot be in the past';
    } else {
        // Check for conflicting shifts
        $conflictingShifts = $conn->query("
            SELECT COUNT(*) as count
            FROM schedules
            WHERE nurse_id = $nurse_id
            AND date BETWEEN '$startDate' AND '$endDate'
            AND (status IS NULL OR status != 'cancelled')
        ")->fetch_assoc()['count'];
        
        if ($conflictingShifts > 0) {
            $error = "You have $conflictingShifts scheduled shift(s) during this period. Please request a shift swap instead or contact admin.";
        } else {
            // Check if table exists
            $tableCheck = $conn->query("SHOW TABLES LIKE 'timeoff_requests'");
            if (!$tableCheck || $tableCheck->num_rows == 0) {
                $error = 'Time-off requests feature is not available. Please contact administrator to set up the database tables.';
            } else {
                // Insert time-off request
                $stmt = $conn->prepare("
                    INSERT INTO timeoff_requests (nurse_id, start_date, end_date, reason, status) 
                    VALUES (?, ?, ?, ?, 'pending')
                ");
                $stmt->bind_param("isss", $nurse_id, $startDate, $endDate, $reason);
                
                if ($stmt->execute()) {
                    $message = 'Time-off request submitted successfully! It will be reviewed by admin.';
                    // Clear form
                    $_POST = [];
                } else {
                    $error = 'Failed to submit request: ' . $conn->error;
                }
                $stmt->close();
            }
        }
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Request Time-Off - Nurse</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
    <nav style="background: var(--primary-color); color: white; padding: 1rem;">
        <div style="max-width: 1200px; margin: 0 auto; display: flex; justify-content: space-between; align-items: center;">
            <h2 style="margin: 0;">Hospital Staff Rostering</h2>
            <div>
                <a href="home.php" style="color: white; margin-left: 1rem;">My Schedule</a>
                <a href="../logout.php" style="color: white; margin-left: 1rem;">Logout</a>
            </div>
        </nav>
    
    <div class="admin-container">
        <main class="admin-main" style="max-width: 800px; margin: 0 auto; padding: 2rem;">
            <div class="dashboard-header">
                <h1>📅 Request Time-Off</h1>
                <p>Submit a request for time off. Admin will review and approve/reject your request.</p>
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
                        <label for="start_date">Start Date <span class="required">*</span></label>
                        <input type="date" id="start_date" name="start_date" required 
                               min="<?php echo date('Y-m-d'); ?>" 
                               value="<?php echo $_POST['start_date'] ?? ''; ?>">
                        <small>First day of your time-off</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="end_date">End Date <span class="required">*</span></label>
                        <input type="date" id="end_date" name="end_date" required 
                               min="<?php echo date('Y-m-d'); ?>" 
                               value="<?php echo $_POST['end_date'] ?? ''; ?>">
                        <small>Last day of your time-off</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="reason">Reason <span class="required">*</span></label>
                        <textarea id="reason" name="reason" rows="4" required 
                                  placeholder="Please provide a reason for your time-off request..."><?php echo htmlspecialchars($_POST['reason'] ?? ''); ?></textarea>
                        <small>Explain why you need time off (e.g., vacation, personal, medical, etc.)</small>
                    </div>
                    
                    <div class="form-note" style="background: #fef3c7; padding: 1rem; border-radius: 6px; margin: 1rem 0;">
                        <p><strong>⚠️ Note:</strong> If you have scheduled shifts during this period, please request a shift swap instead or contact admin.</p>
                    </div>
                    
                    <div class="modal-actions">
                        <a href="home.php" class="btn btn-secondary">Cancel</a>
                        <button type="submit" class="btn btn-primary">Submit Request</button>
                    </div>
                </form>
            </div>
        </main>
    </div>

    <script>
        // Auto-update end date minimum when start date changes
        document.getElementById('start_date').addEventListener('change', function() {
            const startDate = this.value;
            const endDateInput = document.getElementById('end_date');
            if (startDate) {
                endDateInput.min = startDate;
                if (endDateInput.value && endDateInput.value < startDate) {
                    endDateInput.value = startDate;
                }
            }
        });
    </script>
</body>
</html>

