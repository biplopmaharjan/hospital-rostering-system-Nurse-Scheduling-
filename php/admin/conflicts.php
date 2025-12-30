<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/conflict_detector.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('../login.php');
}

$startDate = $_GET['start'] ?? date('Y-m-d');
$endDate = $_GET['end'] ?? date('Y-m-d', strtotime('+7 days'));

$conn = getDBConnection();

// Detect conflicts
$detector = new ConflictDetector($conn, $startDate, $endDate);
$conflicts = $detector->detectAll();
$summary = $detector->getSummary();

// Handle actions
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'rerun_scheduler') {
            // Store date range in session for redirect
            $_SESSION['schedule_start'] = $startDate;
            $_SESSION['schedule_end'] = $endDate;
            redirect('generate_schedule.php?rerun=1');
        } elseif ($_POST['action'] === 'manual_assign') {
            $nurse_id = intval($_POST['nurse_id']);
            $ward_id = intval($_POST['ward_id']);
            $shift_id = intval($_POST['shift_id']);
            $date = $_POST['date'];
            
            // Check if assignment would violate constraints
            $violations = [];
            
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
                $violations[] = "Would exceed weekly hours limit";
            }
            
            if (empty($violations) || isset($_POST['force_assign'])) {
                $stmt = $conn->prepare("
                    INSERT INTO schedules (nurse_id, ward_id, shift_id, date, status) 
                    VALUES (?, ?, ?, ?, 'assigned')
                ");
                $stmt->bind_param("iiis", $nurse_id, $ward_id, $shift_id, $date);
                
                if ($stmt->execute()) {
                    $message = 'Assignment added successfully';
                    // Refresh conflicts
                    $detector = new ConflictDetector($conn, $startDate, $endDate);
                    $conflicts = $detector->detectAll();
                    $summary = $detector->getSummary();
                } else {
                    $error = 'Failed to add assignment: ' . $conn->error;
                }
                $stmt->close();
            } else {
                $error = 'Cannot assign: ' . implode(', ', $violations);
            }
        } elseif ($_POST['action'] === 'delete_assignment') {
            $schedule_id = intval($_POST['schedule_id']);
            $stmt = $conn->prepare("DELETE FROM schedules WHERE id = ?");
            $stmt->bind_param("i", $schedule_id);
            
            if ($stmt->execute()) {
                $message = 'Assignment deleted successfully';
                // Refresh conflicts
                $detector = new ConflictDetector($conn, $startDate, $endDate);
                $conflicts = $detector->detectAll();
                $summary = $detector->getSummary();
            } else {
                $error = 'Failed to delete assignment';
            }
            $stmt->close();
        }
    }
}

// Get nurses and wards for manual assignment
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
    <title>Scheduling Conflicts - Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
    <style>
        .conflict-summary {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }
        
        .summary-card {
            background: var(--card-bg);
            padding: 1.5rem;
            border-radius: 8px;
            box-shadow: var(--shadow);
            border-left: 4px solid var(--primary-color);
        }
        
        .summary-card.critical {
            border-left-color: var(--danger-color);
            background: linear-gradient(to right, #fee2e2 0%, var(--card-bg) 5%);
        }
        
        .summary-card.warning {
            border-left-color: var(--warning-color);
        }
        
        .conflict-section {
            margin-bottom: 2rem;
        }
        
        .conflict-item {
            background: var(--card-bg);
            padding: 1.5rem;
            border-radius: 8px;
            box-shadow: var(--shadow);
            margin-bottom: 1rem;
            border-left: 4px solid var(--border-color);
        }
        
        .conflict-item.critical {
            border-left-color: var(--danger-color);
        }
        
        .conflict-item.high {
            border-left-color: var(--warning-color);
        }
        
        .conflict-item.medium {
            border-left-color: #fbbf24;
        }
        
        .conflict-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 1rem;
        }
        
        .conflict-title {
            font-weight: 600;
            font-size: 1.1rem;
            color: var(--text-primary);
        }
        
        .severity-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 12px;
            font-size: 0.875rem;
            font-weight: 500;
        }
        
        .severity-critical {
            background: var(--danger-color);
            color: white;
        }
        
        .severity-high {
            background: var(--warning-color);
            color: white;
        }
        
        .severity-medium {
            background: #fbbf24;
            color: white;
        }
        
        .conflict-details {
            margin-top: 1rem;
            padding-top: 1rem;
            border-top: 1px solid var(--border-color);
        }
        
        .conflict-reasons {
            background: var(--bg-color);
            padding: 1rem;
            border-radius: 6px;
            margin-top: 0.5rem;
        }
        
        .conflict-reasons ul {
            margin: 0.5rem 0;
            padding-left: 1.5rem;
        }
        
        .conflict-reasons li {
            margin: 0.25rem 0;
            color: var(--text-secondary);
        }
        
        .conflict-actions {
            display: flex;
            gap: 0.5rem;
            margin-top: 1rem;
            flex-wrap: wrap;
        }
        
        .empty-state {
            text-align: center;
            padding: 3rem;
            color: var(--text-secondary);
        }
        
        .empty-state.success {
            color: var(--success-color);
        }
    </style>
</head>
<body>
    <?php include 'nav.php'; ?>
    
    <div class="admin-container">
        <?php include 'sidebar.php'; ?>
        
        <main class="admin-main">
            <div class="dashboard-header">
                <h1>🔍 Scheduling Conflicts & Issues</h1>
                <form method="GET" style="display: flex; gap: 1rem; align-items: center;">
                    <input type="date" name="start" value="<?php echo $startDate; ?>" required>
                    <span>to</span>
                    <input type="date" name="end" value="<?php echo $endDate; ?>" required>
                    <button type="submit" class="btn btn-primary">Analyze</button>
                </form>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <!-- Summary Cards -->
            <div class="conflict-summary">
                <div class="summary-card <?php echo $summary['critical_issues'] > 0 ? 'critical' : ''; ?>">
                    <div class="stat-label">Critical Issues</div>
                    <div class="stat-value" style="color: <?php echo $summary['critical_issues'] > 0 ? 'var(--danger-color)' : 'var(--success-color)'; ?>;">
                        <?php echo $summary['critical_issues']; ?>
                    </div>
                </div>
                <div class="summary-card">
                    <div class="stat-label">Unfilled Shifts</div>
                    <div class="stat-value"><?php echo $summary['total_unfilled']; ?></div>
                </div>
                <div class="summary-card warning">
                    <div class="stat-label">Constraint Violations</div>
                    <div class="stat-value"><?php echo $summary['total_violations']; ?></div>
                </div>
                <div class="summary-card">
                    <div class="stat-label">Warnings</div>
                    <div class="stat-value"><?php echo $summary['total_warnings']; ?></div>
                </div>
            </div>

            <!-- Quick Actions -->
            <?php if ($summary['total_unfilled'] > 0 || $summary['total_violations'] > 0): ?>
                <div style="background: var(--card-bg); padding: 1.5rem; border-radius: 8px; margin-bottom: 2rem; box-shadow: var(--shadow);">
                    <h3 style="margin: 0 0 1rem 0;">Quick Actions</h3>
                    <div style="display: flex; gap: 1rem; flex-wrap: wrap;">
                        <form method="POST" style="display: inline;">
                            <input type="hidden" name="action" value="rerun_scheduler">
                            <button type="submit" class="btn btn-primary">🔄 Re-run Scheduler</button>
                        </form>
                        <button class="btn btn-secondary" onclick="openManualAssignModal()">➕ Manual Assignment</button>
                        <a href="nurses.php" class="btn btn-secondary">👥 Manage Nurses</a>
                        <a href="wards.php" class="btn btn-secondary">🏥 Manage Wards</a>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Unfilled Shifts -->
            <?php if (!empty($conflicts['unfilled_shifts'])): ?>
                <div class="conflict-section">
                    <h2>⚠️ Unfilled Shifts (<?php echo count($conflicts['unfilled_shifts']); ?>)</h2>
                    <?php foreach ($conflicts['unfilled_shifts'] as $conflict): ?>
                        <div class="conflict-item <?php echo $conflict['severity']; ?>">
                            <div class="conflict-header">
                                <div>
                                    <div class="conflict-title">
                                        <?php echo htmlspecialchars($conflict['ward_name']); ?> - 
                                        <?php echo htmlspecialchars($conflict['shift_name']); ?> - 
                                        <?php echo date('M d, Y', strtotime($conflict['date'])); ?>
                                    </div>
                                    <div style="margin-top: 0.5rem; color: var(--text-secondary);">
                                        <strong><?php echo $conflict['assigned']; ?></strong> of <strong><?php echo $conflict['required']; ?></strong> nurses assigned
                                        (Shortage: <?php echo $conflict['shortage']; ?>)
                                    </div>
                                </div>
                                <span class="severity-badge severity-<?php echo $conflict['severity']; ?>">
                                    <?php echo ucfirst($conflict['severity']); ?>
                                </span>
                            </div>
                            
                            <div class="conflict-details">
                                <strong>Reasons:</strong>
                                <div class="conflict-reasons">
                                    <ul>
                                        <?php foreach ($conflict['reasons'] as $reason): ?>
                                            <li><?php echo htmlspecialchars($reason); ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                                
                                <div class="conflict-actions">
                                    <button class="btn btn-primary btn-small" onclick="openManualAssignModal(<?php echo $conflict['ward_id']; ?>, <?php echo $conflict['shift_id']; ?>, '<?php echo $conflict['date']; ?>')">
                                        Assign Nurse
                                    </button>
                                    <button class="btn btn-secondary btn-small" onclick="viewEligibleNurses(<?php echo $conflict['ward_id']; ?>, <?php echo $conflict['shift_id']; ?>, '<?php echo $conflict['date']; ?>')">
                                        View Eligible Nurses
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <!-- Constraint Violations -->
            <?php if (!empty($conflicts['constraint_violations'])): ?>
                <div class="conflict-section">
                    <h2>🚫 Constraint Violations (<?php echo count($conflicts['constraint_violations']); ?>)</h2>
                    <?php foreach ($conflicts['constraint_violations'] as $violation): ?>
                        <div class="conflict-item <?php echo $violation['severity']; ?>">
                            <div class="conflict-header">
                                <div>
                                    <div class="conflict-title">
                                        <?php echo htmlspecialchars($violation['description']); ?>
                                    </div>
                                    <div style="margin-top: 0.5rem; color: var(--text-secondary);">
                                        <?php if (isset($violation['nurse_name'])): ?>
                                            <strong>Nurse:</strong> <?php echo htmlspecialchars($violation['nurse_name']); ?>
                                        <?php endif; ?>
                                        <?php if (isset($violation['date'])): ?>
                                            | <strong>Date:</strong> <?php echo date('M d, Y', strtotime($violation['date'])); ?>
                                        <?php endif; ?>
                                        <?php if (isset($violation['ward_name'])): ?>
                                            | <strong>Ward:</strong> <?php echo htmlspecialchars($violation['ward_name']); ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <span class="severity-badge severity-<?php echo $violation['severity']; ?>">
                                    <?php echo ucfirst($violation['severity']); ?>
                                </span>
                            </div>
                            
                            <div class="conflict-details">
                                <div class="conflict-reasons">
                                    <strong>Reason:</strong> <?php echo htmlspecialchars($violation['reason']); ?>
                                </div>
                                
                                <?php if (isset($violation['schedule_id'])): ?>
                                    <div class="conflict-actions">
                                        <form method="POST" style="display: inline;" onsubmit="return confirm('Delete this assignment?');">
                                            <input type="hidden" name="action" value="delete_assignment">
                                            <input type="hidden" name="schedule_id" value="<?php echo $violation['schedule_id']; ?>">
                                            <button type="submit" class="btn btn-danger btn-small">Delete Assignment</button>
                                        </form>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <!-- Warnings -->
            <?php if (!empty($conflicts['warnings'])): ?>
                <div class="conflict-section">
                    <h2>⚠️ Warnings (<?php echo count($conflicts['warnings']); ?>)</h2>
                    <?php foreach ($conflicts['warnings'] as $warning): ?>
                        <div class="conflict-item medium">
                            <div class="conflict-header">
                                <div>
                                    <div class="conflict-title"><?php echo htmlspecialchars($warning['description']); ?></div>
                                    <div style="margin-top: 0.5rem; color: var(--text-secondary);">
                                        <?php if (isset($warning['nurse_name'])): ?>
                                            <strong>Nurse:</strong> <?php echo htmlspecialchars($warning['nurse_name']); ?>
                                        <?php endif; ?>
                                        <?php if (isset($warning['ward_name'])): ?>
                                            <strong>Ward:</strong> <?php echo htmlspecialchars($warning['ward_name']); ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <span class="severity-badge severity-medium">Warning</span>
                            </div>
                            
                            <div class="conflict-details">
                                <div class="conflict-reasons">
                                    <strong>Reason:</strong> <?php echo htmlspecialchars($warning['reason']); ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <!-- No Conflicts -->
            <?php if (empty($conflicts['unfilled_shifts']) && empty($conflicts['constraint_violations']) && empty($conflicts['warnings'])): ?>
                <div class="empty-state success">
                    <h2>✅ No Conflicts Found!</h2>
                    <p>All shifts are properly staffed and all constraints are satisfied.</p>
                </div>
            <?php endif; ?>
        </main>
    </div>

    <!-- Manual Assignment Modal -->
    <div id="manualAssignModal" class="modal-overlay hidden">
        <div class="modal">
            <div class="modal-header">
                <h3>Manual Assignment</h3>
                <button class="modal-close" onclick="closeManualAssignModal()">&times;</button>
            </div>
            <div class="modal-body">
                <form id="manualAssignForm" method="POST">
                    <input type="hidden" name="action" value="manual_assign">
                    <input type="hidden" name="ward_id" id="assignWardId">
                    <input type="hidden" name="shift_id" id="assignShiftId">
                    <input type="hidden" name="date" id="assignDate">
                    
                    <div class="form-group">
                        <label for="assignNurse">Select Nurse <span class="required">*</span></label>
                        <select id="assignNurse" name="nurse_id" required>
                            <option value="">-- Select Nurse --</option>
                            <?php foreach ($nurses as $nurse): ?>
                                <option value="<?php echo $nurse['id']; ?>" data-hours="<?php echo $nurse['maximum_weekly_hours']; ?>">
                                    <?php echo htmlspecialchars($nurse['full_name']); ?> (Max: <?php echo $nurse['maximum_weekly_hours']; ?>h/week)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="assignWard">Ward <span class="required">*</span></label>
                        <select id="assignWard" name="ward_id" required>
                            <option value="">-- Select Ward --</option>
                            <?php foreach ($wards as $ward): ?>
                                <option value="<?php echo $ward['id']; ?>">
                                    <?php echo htmlspecialchars($ward['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="assignShift">Shift <span class="required">*</span></label>
                        <select id="assignShift" name="shift_id" required>
                            <option value="">-- Select Shift --</option>
                            <?php foreach ($shifts as $shift): ?>
                                <option value="<?php echo $shift['id']; ?>">
                                    <?php echo htmlspecialchars($shift['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="assignDateInput">Date <span class="required">*</span></label>
                        <input type="date" id="assignDateInput" name="date" required>
                    </div>
                    
                    <div id="constraintWarnings" style="display: none; background: #fef3c7; padding: 1rem; border-radius: 6px; margin: 1rem 0;">
                        <strong>⚠️ Warning:</strong>
                        <div id="constraintWarningsText"></div>
                        <label style="display: flex; align-items: center; margin-top: 0.5rem; gap: 0.5rem;">
                            <input type="checkbox" name="force_assign" id="forceAssign">
                            <span>Force assignment (override constraints)</span>
                        </label>
                    </div>
                    
                    <div class="modal-actions">
                        <button type="button" class="btn btn-secondary" onclick="closeManualAssignModal()">Cancel</button>
                        <button type="submit" class="btn btn-primary">Assign</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        function openManualAssignModal(wardId = null, shiftId = null, date = null) {
            const modal = document.getElementById('manualAssignModal');
            if (wardId) document.getElementById('assignWardId').value = wardId;
            if (shiftId) document.getElementById('assignShiftId').value = shiftId;
            if (date) document.getElementById('assignDate').value = date;
            if (wardId) document.getElementById('assignWard').value = wardId;
            if (shiftId) document.getElementById('assignShift').value = shiftId;
            if (date) document.getElementById('assignDateInput').value = date;
            modal.classList.remove('hidden');
        }

        function closeManualAssignModal() {
            document.getElementById('manualAssignModal').classList.add('hidden');
            document.getElementById('manualAssignForm').reset();
            document.getElementById('constraintWarnings').style.display = 'none';
        }

        function viewEligibleNurses(wardId, shiftId, date) {
            // TODO: Implement view eligible nurses
            alert('Eligible nurses feature coming soon');
        }

        // Check constraints when form changes
        document.getElementById('manualAssignForm').addEventListener('change', function() {
            // TODO: Real-time constraint checking
        });

        // Close modal on outside click
        document.getElementById('manualAssignModal').addEventListener('click', function(e) {
            if (e.target.id === 'manualAssignModal') closeManualAssignModal();
        });
    </script>
</body>
</html>

