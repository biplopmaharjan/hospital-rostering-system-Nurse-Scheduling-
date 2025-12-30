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
$schedule_id = intval($_GET['schedule_id'] ?? 0);

// Get nurse's available shifts for swapping
$myShifts = [];
$myShiftsResult = $conn->query("
    SELECT s.*, 
           w.name as ward_name,
           sh.name as shift_name,
           sh.start_time,
           sh.end_time
    FROM schedules s
    JOIN wards w ON s.ward_id = w.id
    JOIN shifts sh ON s.shift_id = sh.id
    WHERE s.nurse_id = $nurse_id
    AND s.date >= CURDATE()
    AND (s.status IS NULL OR s.status != 'cancelled')
    ORDER BY s.date, sh.start_time
    LIMIT 30
");

if ($myShiftsResult) {
    while ($row = $myShiftsResult->fetch_assoc()) {
        $myShifts[] = $row;
    }
}

// Get the shift to swap (if schedule_id provided)
$shiftToSwap = null;
if ($schedule_id > 0) {
    $shiftResult = $conn->query("
        SELECT s.*, 
               w.name as ward_name,
               sh.name as shift_name,
               sh.start_time,
               sh.end_time
        FROM schedules s
        JOIN wards w ON s.ward_id = w.id
        JOIN shifts sh ON s.shift_id = sh.id
        WHERE s.id = $schedule_id
        AND s.nurse_id = $nurse_id
    ");
    
    if ($shiftResult && $shiftResult->num_rows > 0) {
        $shiftToSwap = $shiftResult->fetch_assoc();
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $schedule_id = intval($_POST['schedule_id'] ?? 0);
    $swap_type = $_POST['swap_type'] ?? 'open';
    $target_nurse_id = intval($_POST['target_nurse_id'] ?? 0);
    $requested_schedule_id = intval($_POST['requested_schedule_id'] ?? 0);
    $reason = trim($_POST['reason'] ?? '');
    
    // Validation
    if ($schedule_id == 0) {
        $error = 'Please select a shift to swap';
    } elseif (empty($reason)) {
        $error = 'Please provide a reason for the swap request';
    } elseif ($swap_type === 'specific' && $target_nurse_id == 0) {
        $error = 'Please select a nurse to swap with';
    } elseif ($swap_type === 'specific' && $target_nurse_id > 0 && $requested_schedule_id == 0) {
        $error = 'Please select the shift you want in return, or change to "Open Request"';
    } else {
        // Verify the shift belongs to this nurse
        $verifyResult = $conn->query("
            SELECT id FROM schedules 
            WHERE id = $schedule_id AND nurse_id = $nurse_id
        ");
        
        if (!$verifyResult || $verifyResult->num_rows == 0) {
            $error = 'Invalid shift selected';
        } else {
            // Check if table exists
            $tableCheck = $conn->query("SHOW TABLES LIKE 'shift_swap_requests'");
            if (!$tableCheck || $tableCheck->num_rows == 0) {
                $error = 'Shift swap requests feature is not available. Please contact administrator to set up the database tables.';
            } else {
                // Check for duplicate pending request
                $duplicateCheck = $conn->prepare("
                    SELECT id FROM shift_swap_requests 
                    WHERE requester_nurse_id = ? 
                    AND schedule_id = ? 
                    AND status = 'pending'
                ");
                $duplicateCheck->bind_param("ii", $nurse_id, $schedule_id);
                $duplicateCheck->execute();
                $duplicateResult = $duplicateCheck->get_result();
                
                if ($duplicateResult->num_rows > 0) {
                    $error = 'You already have a pending swap request for this shift';
                } else {
                    // Set expiration (7 days from now)
                    $expiresAt = date('Y-m-d H:i:s', strtotime('+7 days'));
                    
                    // Prepare values based on swap type
                    $targetNurseId = ($swap_type === 'specific' && $target_nurse_id > 0) ? $target_nurse_id : null;
                    $requestedScheduleId = ($swap_type === 'specific' && $requested_schedule_id > 0) ? $requested_schedule_id : null;
                    
                    // Insert swap request
                    $stmt = $conn->prepare("
                        INSERT INTO shift_swap_requests 
                        (requester_nurse_id, target_nurse_id, schedule_id, requested_schedule_id, reason, expires_at, status) 
                        VALUES (?, ?, ?, ?, ?, ?, 'pending')
                    ");
                    
                    $stmt->bind_param("iiiiss", 
                        $nurse_id, 
                        $targetNurseId, 
                        $schedule_id, 
                        $requestedScheduleId, 
                        $reason,
                        $expiresAt
                    );
                    
                    if ($stmt->execute()) {
                        $message = 'Shift swap request submitted successfully! ' . 
                                  ($swap_type === 'open' ? 'It will be visible to all eligible nurses.' : 'The selected nurse will be notified.');
                        // Clear form
                        $schedule_id = 0;
                        $shiftToSwap = null;
                        // Reload shifts to exclude the one just requested
                        $myShiftsResult = $conn->query("
                            SELECT s.*, 
                                   w.name as ward_name,
                                   sh.name as shift_name,
                                   sh.start_time,
                                   sh.end_time
                            FROM schedules s
                            JOIN wards w ON s.ward_id = w.id
                            JOIN shifts sh ON s.shift_id = sh.id
                            WHERE s.nurse_id = $nurse_id
                            AND s.date >= CURDATE()
                            AND (s.status IS NULL OR s.status != 'cancelled')
                            AND s.id NOT IN (
                                SELECT schedule_id FROM shift_swap_requests 
                                WHERE requester_nurse_id = $nurse_id 
                                AND status = 'pending'
                            )
                            ORDER BY s.date, sh.start_time
                            LIMIT 30
                        ");
                        $myShifts = [];
                        if ($myShiftsResult) {
                            while ($row = $myShiftsResult->fetch_assoc()) {
                                $myShifts[] = $row;
                            }
                        }
                    } else {
                        $error = 'Failed to submit request: ' . $conn->error;
                    }
                    $stmt->close();
                }
                $duplicateCheck->close();
            }
        }
    }
}

// Get all nurses for target selection
$allNurses = [];
$nursesResult = $conn->query("
    SELECT n.id, u.full_name
    FROM nurses n
    JOIN users u ON n.user_id = u.id
    WHERE n.id != $nurse_id
    AND n.approved = 1
    AND n.status = 'active'
    ORDER BY u.full_name
");

if ($nursesResult) {
    while ($row = $nursesResult->fetch_assoc()) {
        $allNurses[] = $row;
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Request Shift Swap - Nurse</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
    <style>
        .shift-preview {
            background: var(--bg-color);
            padding: 1rem;
            border-radius: 6px;
            margin: 1rem 0;
            border-left: 3px solid var(--primary-color);
        }
        
        .shift-preview strong {
            color: var(--primary-color);
        }
        
        .form-note {
            background: #dbeafe;
            padding: 1rem;
            border-radius: 6px;
            margin: 1rem 0;
            font-size: 0.875rem;
        }
        
        .form-note.warning {
            background: #fef3c7;
        }
        
        .loading {
            color: var(--text-secondary);
            font-style: italic;
        }
        
        .shift-option {
            padding: 0.5rem;
            border-bottom: 1px solid var(--border-color);
        }
        
        .shift-option:last-child {
            border-bottom: none;
        }
    </style>
</head>
<body>
    <nav style="background: var(--primary-color); color: white; padding: 1rem;">
        <div style="max-width: 1200px; margin: 0 auto; display: flex; justify-content: space-between; align-items: center;">
            <h2 style="margin: 0;">Hospital Staff Rostering</h2>
            <div>
                <a href="home.php" style="color: white; margin-left: 1rem;">My Schedule</a>
                <a href="requests.php" style="color: white; margin-left: 1rem;">My Requests</a>
                <a href="../logout.php" style="color: white; margin-left: 1rem;">Logout</a>
            </div>
        </nav>
    
    <div class="admin-container">
        <main class="admin-main" style="max-width: 800px; margin: 0 auto; padding: 2rem;">
            <div class="dashboard-header">
                <h1>🔄 Request Shift Swap</h1>
                <p>Request to swap one of your shifts with another nurse or open it for anyone to accept.</p>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-success">
                    <?php echo htmlspecialchars($message); ?>
                    <a href="requests.php" style="margin-left: 1rem; color: inherit; text-decoration: underline;">View My Requests</a>
                </div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <?php if ($shiftToSwap): ?>
                <div class="shift-preview">
                    <strong>Selected Shift:</strong><br>
                    <div style="margin-top: 0.5rem;">
                        📅 <strong>Date:</strong> <?php echo date('M d, Y (l)', strtotime($shiftToSwap['date'])); ?><br>
                        🏥 <strong>Ward:</strong> <?php echo htmlspecialchars($shiftToSwap['ward_name']); ?><br>
                        ⏰ <strong>Shift:</strong> <?php echo htmlspecialchars($shiftToSwap['shift_name']); ?> 
                        (<?php echo date('g:i A', strtotime($shiftToSwap['start_time'])); ?> - 
                        <?php echo date('g:i A', strtotime($shiftToSwap['end_time'])); ?>)
                    </div>
                </div>
            <?php endif; ?>

            <div class="table-container">
                <form method="POST" id="swapForm">
                    <input type="hidden" name="schedule_id" id="schedule_id" value="<?php echo $schedule_id; ?>">
                    
                    <div class="form-group">
                        <label for="select_schedule_id">Select Shift to Swap <span class="required">*</span></label>
                        <select id="select_schedule_id" name="select_schedule_id" required onchange="updateScheduleId()">
                            <option value="">-- Select Your Shift --</option>
                            <?php foreach ($myShifts as $shift): ?>
                                <option value="<?php echo $shift['id']; ?>" 
                                        data-date="<?php echo $shift['date']; ?>"
                                        data-ward="<?php echo htmlspecialchars($shift['ward_name']); ?>"
                                        data-shift="<?php echo htmlspecialchars($shift['shift_name']); ?>"
                                        data-time="<?php echo date('g:i A', strtotime($shift['start_time'])) . ' - ' . date('g:i A', strtotime($shift['end_time'])); ?>"
                                        <?php echo $shift['id'] == $schedule_id ? 'selected' : ''; ?>>
                                    <?php echo date('M d, Y', strtotime($shift['date'])); ?> - 
                                    <?php echo htmlspecialchars($shift['ward_name']); ?> - 
                                    <?php echo htmlspecialchars($shift['shift_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small>Choose the shift you want to swap</small>
                    </div>
                    
                    <div id="shiftPreview" style="display: none; background: var(--bg-color); padding: 1rem; border-radius: 6px; margin: 1rem 0;">
                        <strong>Selected Shift:</strong>
                        <div id="shiftPreviewContent" style="margin-top: 0.5rem;"></div>
                    </div>
                    
                    <div class="form-group">
                        <label for="swap_type">Swap Type <span class="required">*</span></label>
                        <select id="swap_type" name="swap_type" required onchange="toggleSwapOptions()">
                            <option value="open">Open Request (Anyone can accept)</option>
                            <option value="specific">Specific Nurse</option>
                        </select>
                        <small>Choose to swap with a specific nurse or leave open for anyone</small>
                    </div>
                    
                    <div class="form-group" id="target_nurse_group" style="display: none;">
                        <label for="target_nurse_id">Swap With Nurse <span id="target_nurse_required" style="display: none;" class="required">*</span></label>
                        <select id="target_nurse_id" name="target_nurse_id" onchange="loadTargetNurseShifts()">
                            <option value="0">-- Select Nurse --</option>
                            <?php foreach ($allNurses as $nurse): ?>
                                <option value="<?php echo $nurse['id']; ?>">
                                    <?php echo htmlspecialchars($nurse['full_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small>Select the nurse you want to swap with</small>
                    </div>
                    
                    <div class="form-group" id="requested_schedule_group" style="display: none;">
                        <label for="requested_schedule_id">Request Their Shift <span id="requested_schedule_required" style="display: none;" class="required">*</span></label>
                        <select id="requested_schedule_id" name="requested_schedule_id">
                            <option value="0">-- Select Shift --</option>
                        </select>
                        <small>Select the shift you want in return (optional for open requests)</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="reason">Reason <span class="required">*</span></label>
                        <textarea id="reason" name="reason" rows="4" required 
                                  placeholder="Please provide a reason for the swap request (e.g., personal appointment, family event, etc.)..."><?php echo htmlspecialchars($_POST['reason'] ?? ''); ?></textarea>
                        <small>Explain why you need to swap this shift</small>
                    </div>
                    
                    <div class="form-note">
                        <p><strong>ℹ️ Open Request:</strong> Your shift will be visible to all eligible nurses. Anyone can accept it, and you'll take their shift in return.</p>
                        <p style="margin-top: 0.5rem;"><strong>👤 Specific Nurse:</strong> Only the selected nurse can accept. You can specify which of their shifts you want in return.</p>
                    </div>
                    
                    <div class="form-note warning">
                        <p><strong>⚠️ Note:</strong> Once submitted, the swap request will be pending until accepted or expires (7 days). You cannot swap the same shift twice.</p>
                    </div>
                    
                    <div class="modal-actions">
                        <a href="home.php" class="btn btn-secondary">Cancel</a>
                        <button type="submit" class="btn btn-primary">Submit Swap Request</button>
                    </div>
                </form>
            </div>
        </main>
    </div>

    <script>
        function updateScheduleId() {
            const select = document.getElementById('select_schedule_id');
            const hiddenInput = document.getElementById('schedule_id');
            const preview = document.getElementById('shiftPreview');
            const previewContent = document.getElementById('shiftPreviewContent');
            
            hiddenInput.value = select.value;
            
            if (select.value) {
                const option = select.options[select.selectedIndex];
                const date = option.getAttribute('data-date');
                const ward = option.getAttribute('data-ward');
                const shift = option.getAttribute('data-shift');
                const time = option.getAttribute('data-time');
                
                previewContent.innerHTML = `
                    📅 <strong>Date:</strong> ${formatDate(date)}<br>
                    🏥 <strong>Ward:</strong> ${ward}<br>
                    ⏰ <strong>Shift:</strong> ${shift} (${time})
                `;
                preview.style.display = 'block';
            } else {
                preview.style.display = 'none';
            }
        }
        
        function formatDate(dateString) {
            const date = new Date(dateString);
            const days = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
            const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
            return `${months[date.getMonth()]} ${date.getDate()}, ${date.getFullYear()} (${days[date.getDay()]})`;
        }
        
        function toggleSwapOptions() {
            const swapType = document.getElementById('swap_type').value;
            const targetNurseGroup = document.getElementById('target_nurse_group');
            const requestedScheduleGroup = document.getElementById('requested_schedule_group');
            const targetNurseRequired = document.getElementById('target_nurse_required');
            const requestedScheduleRequired = document.getElementById('requested_schedule_required');
            const targetNurseSelect = document.getElementById('target_nurse_id');
            const requestedScheduleSelect = document.getElementById('requested_schedule_id');
            
            if (swapType === 'specific') {
                targetNurseGroup.style.display = 'block';
                requestedScheduleGroup.style.display = 'block';
                targetNurseRequired.style.display = 'inline';
                requestedScheduleRequired.style.display = 'inline';
                targetNurseSelect.required = true;
                requestedScheduleSelect.required = true;
            } else {
                targetNurseGroup.style.display = 'none';
                requestedScheduleGroup.style.display = 'none';
                targetNurseRequired.style.display = 'none';
                requestedScheduleRequired.style.display = 'none';
                targetNurseSelect.required = false;
                requestedScheduleSelect.required = false;
                targetNurseSelect.value = '0';
                requestedScheduleSelect.value = '0';
                requestedScheduleSelect.innerHTML = '<option value="0">-- Select Shift --</option>';
            }
        }
        
        function loadTargetNurseShifts() {
            const nurseId = document.getElementById('target_nurse_id').value;
            const scheduleId = document.getElementById('schedule_id').value;
            const scheduleSelect = document.getElementById('requested_schedule_id');
            
            if (nurseId > 0 && scheduleId > 0) {
                scheduleSelect.innerHTML = '<option value="0">Loading shifts...</option>';
                scheduleSelect.disabled = true;
                
                fetch(`get_target_nurse_shifts.php?nurse_id=${nurseId}&schedule_id=${scheduleId}`)
                    .then(response => response.json())
                    .then(data => {
                        scheduleSelect.disabled = false;
                        if (data.success && data.shifts.length > 0) {
                            scheduleSelect.innerHTML = '<option value="0">-- Select Shift --</option>';
                            data.shifts.forEach(shift => {
                                const option = document.createElement('option');
                                option.value = shift.id;
                                option.textContent = `${shift.date_formatted} - ${shift.ward_name} - ${shift.shift_name} (${shift.time})`;
                                scheduleSelect.appendChild(option);
                            });
                        } else {
                            scheduleSelect.innerHTML = '<option value="0">No available shifts found</option>';
                        }
                    })
                    .catch(error => {
                        scheduleSelect.disabled = false;
                        scheduleSelect.innerHTML = '<option value="0">Error loading shifts</option>';
                        console.error('Error:', error);
                    });
            } else {
                scheduleSelect.innerHTML = '<option value="0">-- Select Shift --</option>';
            }
        }
        
        // Initialize on page load
        document.addEventListener('DOMContentLoaded', function() {
            updateScheduleId();
            toggleSwapOptions();
        });
        
        // Form validation
        document.getElementById('swapForm').addEventListener('submit', function(e) {
            const swapType = document.getElementById('swap_type').value;
            const scheduleId = document.getElementById('schedule_id').value;
            const targetNurseId = document.getElementById('target_nurse_id').value;
            const requestedScheduleId = document.getElementById('requested_schedule_id').value;
            
            if (!scheduleId || scheduleId == 0) {
                e.preventDefault();
                alert('Please select a shift to swap');
                return false;
            }
            
            if (swapType === 'specific') {
                if (!targetNurseId || targetNurseId == 0) {
                    e.preventDefault();
                    alert('Please select a nurse to swap with');
                    return false;
                }
                if (!requestedScheduleId || requestedScheduleId == 0) {
                    e.preventDefault();
                    alert('Please select the shift you want in return, or change to "Open Request"');
                    return false;
                }
            }
            
            return true;
        });
    </script>
</body>
</html>
