<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('../login.php');
}

$conn = getDBConnection();
$message = '';
$error = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        $action = $_POST['action'];
        
        if ($action === 'update_profile') {
            $nurse_id = intval($_POST['nurse_id']);
            $qualifications = sanitizeInput($_POST['qualifications'] ?? '');
            $maximum_weekly_hours = intval($_POST['maximum_weekly_hours'] ?? 40);
            $phone = sanitizeInput($_POST['phone'] ?? '');
            $status = $_POST['status'] ?? 'active';
            
            if ($maximum_weekly_hours < 1 || $maximum_weekly_hours > 80) {
                $error = 'Maximum weekly hours must be between 1 and 80';
            } else {
                $stmt = $conn->prepare("
                    UPDATE nurses 
                    SET qualifications = ?, maximum_weekly_hours = ?, phone = ?, status = ?
                    WHERE id = ?
                ");
                $stmt->bind_param("sissi", $qualifications, $maximum_weekly_hours, $phone, $status, $nurse_id);
                
                if ($stmt->execute()) {
                    $message = 'Nurse profile updated successfully';
                } else {
                    $error = 'Failed to update profile: ' . $conn->error;
                }
                $stmt->close();
            }
        } elseif ($action === 'update_shift_preferences') {
            $nurse_id = intval($_POST['nurse_id']);
            $shift_preferences = $_POST['shift_preferences'] ?? [];
            
            // Delete existing preferences
            $conn->query("DELETE FROM nurse_shift_preferences WHERE nurse_id = $nurse_id");
            
            // Insert new preferences
            if (!empty($shift_preferences)) {
                $stmt = $conn->prepare("INSERT INTO nurse_shift_preferences (nurse_id, shift_id) VALUES (?, ?)");
                foreach ($shift_preferences as $shift_id) {
                    $shift_id = intval($shift_id);
                    $stmt->bind_param("ii", $nurse_id, $shift_id);
                    $stmt->execute();
                }
                $stmt->close();
            }
            
            $message = 'Shift preferences updated successfully';
        } elseif ($action === 'update_ward_assignments') {
            $nurse_id = intval($_POST['nurse_id']);
            $ward_assignments = $_POST['ward_assignments'] ?? [];
            
            // Check if table exists
            $tableCheck = $conn->query("SHOW TABLES LIKE 'nurse_ward_assignments'");
            if (!$tableCheck || $tableCheck->num_rows == 0) {
                $error = 'Ward assignments table does not exist. Please run the database update SQL script: database_nurse_profile_update_simple.sql';
            } else {
                // Delete existing assignments
                $deleteResult = $conn->query("DELETE FROM nurse_ward_assignments WHERE nurse_id = $nurse_id");
                if ($conn->error) {
                    $error = 'Failed to delete existing assignments: ' . $conn->error;
                } else {
                    // Insert new assignments
                    if (!empty($ward_assignments)) {
                        $stmt = $conn->prepare("INSERT INTO nurse_ward_assignments (nurse_id, ward_id) VALUES (?, ?)");
                        if (!$stmt) {
                            $error = 'Failed to prepare statement: ' . $conn->error;
                        } else {
                            foreach ($ward_assignments as $ward_id) {
                                $ward_id = intval($ward_id);
                                $stmt->bind_param("ii", $nurse_id, $ward_id);
                                if (!$stmt->execute()) {
                                    $error = 'Failed to insert assignment: ' . $conn->error;
                                    break;
                                }
                            }
                            $stmt->close();
                            
                            if (empty($error)) {
                                $message = 'Ward assignments updated successfully';
                            }
                        }
                    } else {
                        // No wards selected - just clear assignments
                        $message = 'Ward assignments cleared (no wards selected)';
                    }
                }
            }
        } elseif ($action === 'update_availability') {
            $nurse_id = intval($_POST['nurse_id']);
            $availability_days = $_POST['availability_days'] ?? [];
            
            // Delete existing day_of_week availability
            $conn->query("DELETE FROM availability WHERE nurse_id = $nurse_id AND day_of_week IS NOT NULL");
            
            // Insert new availability
            if (!empty($availability_days)) {
                $stmt = $conn->prepare("INSERT INTO availability (nurse_id, day_of_week, available, date) VALUES (?, ?, 1, NULL)");
                foreach ($availability_days as $day) {
                    $day = sanitizeInput($day);
                    $stmt->bind_param("is", $nurse_id, $day);
                    $stmt->execute();
                }
                $stmt->close();
            }
            
            $message = 'Availability updated successfully';
        }
    }
}

// Get all nurses with additional info
$nurses = [];
$result = $conn->query("
    SELECT n.*, u.full_name, u.email, u.username,
           (SELECT COUNT(*) FROM schedules s 
            WHERE s.nurse_id = n.id 
            AND s.date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
            AND s.date < DATE_ADD(CURDATE(), INTERVAL 7 DAY)) as scheduled_shifts_this_week
    FROM nurses n 
    JOIN users u ON n.user_id = u.id 
    WHERE u.role = 'nurse'
    ORDER BY n.created_at DESC
");
while ($row = $result->fetch_assoc()) {
    $nurses[] = $row;
}

// Get shifts for preferences
$shifts = [];
$shifts_result = $conn->query("SELECT id, name FROM shifts ORDER BY start_time");
while ($row = $shifts_result->fetch_assoc()) {
    $shifts[] = $row;
}

// Get wards for assignments
$wards = [];
$wards_result = $conn->query("SELECT id, name FROM wards ORDER BY name");
while ($row = $wards_result->fetch_assoc()) {
    $wards[] = $row;
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nurse Profile Management - Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
    <?php include 'nav.php'; ?>
    
    <div class="admin-container">
        <?php include 'sidebar.php'; ?>
        
        <main class="admin-main">
            <div class="dashboard-header">
                <h1>Nurse Profile Management</h1>
                <p class="dashboard-subtitle">Manage nurse profiles, qualifications, preferences, and ward assignments</p>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <!-- Nurses List -->
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Employee ID</th>
                            <th>Email</th>
                            <th>Status</th>
                            <th>Max Hours/Week</th>
                            <th>Shifts This Week</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($nurses as $nurse): 
                            $scheduled = $nurse['scheduled_shifts_this_week'] ?? 0;
                            $maxHours = $nurse['maximum_weekly_hours'] ?? 40;
                            $hoursUsed = $scheduled * 8; // Assuming 8 hours per shift
                            $percentage = $maxHours > 0 ? ($hoursUsed / $maxHours) * 100 : 0;
                        ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($nurse['full_name']); ?></strong></td>
                                <td><?php echo htmlspecialchars($nurse['employee_number'] ?? '-'); ?></td>
                                <td><?php echo htmlspecialchars($nurse['email']); ?></td>
                                <td>
                                    <span class="badge status-<?php echo $nurse['status']; ?>">
                                        <?php echo htmlspecialchars($nurse['status']); ?>
                                    </span>
                                </td>
                                <td><?php echo $maxHours; ?> hrs</td>
                                <td>
                                    <span class="<?php echo $percentage > 90 ? 'text-danger' : ($percentage > 70 ? 'text-warning' : 'text-success'); ?>">
                                        <?php echo $scheduled; ?> shifts (<?php echo $hoursUsed; ?>h)
                                    </span>
                                    <?php if ($percentage > 90): ?>
                                        <span class="badge" style="background: var(--danger-color);">Near Limit</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <button class="btn btn-primary btn-small" onclick="openNurseProfileModal(<?php echo $nurse['id']; ?>)">
                                        Manage Profile
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>

    <!-- Nurse Profile Management Modal -->
    <div id="nurseProfileModal" class="modal-overlay hidden">
        <div class="modal" style="max-width: 900px;">
            <div class="modal-header">
                <h3 id="nurseProfileTitle">Manage Nurse Profile</h3>
                <button class="modal-close" onclick="closeNurseProfileModal()">&times;</button>
            </div>
            <div class="modal-body">
                <div class="tabs">
                    <button class="tab-btn active" onclick="switchTab(event, 'profile')">Profile</button>
                    <button class="tab-btn" onclick="switchTab(event, 'qualifications')">Qualifications</button>
                    <button class="tab-btn" onclick="switchTab(event, 'shifts')">Shift Preferences</button>
                    <button class="tab-btn" onclick="switchTab(event, 'wards')">Ward Assignments</button>
                    <button class="tab-btn" onclick="switchTab(event, 'availability')">Availability</button>
                </div>

                <!-- Profile Tab -->
                <div id="tab-profile" class="tab-content active">
                    <form id="profileForm" method="POST">
                        <input type="hidden" name="action" value="update_profile">
                        <input type="hidden" name="nurse_id" id="profileNurseId">
                        
                        <div class="form-group">
                            <label>Name</label>
                            <input type="text" id="profileName" readonly style="background: #f3f4f6;">
                        </div>
                        
                        <div class="form-group">
                            <label>Email</label>
                            <input type="email" id="profileEmail" readonly style="background: #f3f4f6;">
                        </div>
                        
                        <div class="form-group">
                            <label>Employee ID</label>
                            <input type="text" id="profileEmployeeId" readonly style="background: #f3f4f6;">
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="profilePhone">Phone</label>
                                <input type="text" id="profilePhone" name="phone">
                            </div>
                            
                            <div class="form-group">
                                <label for="profileStatus">Status</label>
                                <select id="profileStatus" name="status" required>
                                    <option value="active">Active</option>
                                    <option value="inactive">Inactive</option>
                                    <option value="on_leave">On Leave</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="profileMaxHours">Maximum Weekly Hours <span class="required">*</span></label>
                            <input type="number" id="profileMaxHours" name="maximum_weekly_hours" required min="1" max="80" value="40">
                            <small>Maximum number of hours this nurse can work per week. Used for scheduling constraints.</small>
                        </div>
                        
                        <div class="form-group">
                            <label for="profileHireDate">Hire Date</label>
                            <input type="date" id="profileHireDate" readonly style="background: #f3f4f6;">
                        </div>
                        
                        <div class="modal-actions">
                            <button type="submit" class="btn btn-primary">Save Profile</button>
                        </div>
                    </form>
                </div>

                <!-- Qualifications Tab -->
                <div id="tab-qualifications" class="tab-content">
                    <form id="qualificationsForm" method="POST">
                        <input type="hidden" name="action" value="update_profile">
                        <input type="hidden" name="nurse_id" id="qualificationsNurseId">
                        
                        <div class="form-group">
                            <label for="qualificationsText">Qualifications & Certifications</label>
                            <textarea id="qualificationsText" name="qualifications" rows="8" placeholder="e.g., RN, BSN, Critical Care Certification, ACLS, PALS, etc."></textarea>
                            <small>List all qualifications, certifications, specializations, and training. This helps determine ward eligibility.</small>
                        </div>
                        
                        <div class="modal-actions">
                            <button type="submit" class="btn btn-primary">Save Qualifications</button>
                        </div>
                    </form>
                </div>

                <!-- Shift Preferences Tab -->
                <div id="tab-shifts" class="tab-content">
                    <form id="shiftsForm" method="POST">
                        <input type="hidden" name="action" value="update_shift_preferences">
                        <input type="hidden" name="nurse_id" id="shiftsNurseId">
                        
                        <p class="section-description">Select the shift types this nurse prefers to work. The scheduler will prioritize these shifts when possible.</p>
                        
                        <div class="checkbox-group">
                            <?php foreach ($shifts as $shift): ?>
                                <div class="checkbox-item">
                                    <input type="checkbox" id="shift_pref_<?php echo $shift['id']; ?>" name="shift_preferences[]" value="<?php echo $shift['id']; ?>">
                                    <label for="shift_pref_<?php echo $shift['id']; ?>">
                                        <?php echo htmlspecialchars($shift['name']); ?>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <div class="form-note">
                            <p><strong>Note:</strong> Preferred shifts are considered during schedule generation, but not guaranteed.</p>
                        </div>
                        
                        <div class="modal-actions">
                            <button type="submit" class="btn btn-primary">Save Preferences</button>
                        </div>
                    </form>
                </div>

                <!-- Ward Assignments Tab -->
                <div id="tab-wards" class="tab-content">
                    <?php 
                    // Check if table exists
                    $conn_check = getDBConnection();
                    $tableExists = false;
                    $tableCheck = $conn_check->query("SHOW TABLES LIKE 'nurse_ward_assignments'");
                    if ($tableCheck && $tableCheck->num_rows > 0) {
                        $tableExists = true;
                    }
                    $conn_check->close();
                    ?>
                    
                    <?php if (!$tableExists): ?>
                        <div class="alert alert-error">
                            <strong>⚠️ Database Table Missing:</strong> The <code>nurse_ward_assignments</code> table does not exist. 
                            Please run the SQL script: <code>php/database_nurse_profile_update_simple.sql</code> in phpMyAdmin.
                        </div>
                    <?php endif; ?>
                    
                    <form id="wardsForm" method="POST" onsubmit="return validateWardForm()">
                        <input type="hidden" name="action" value="update_ward_assignments">
                        <input type="hidden" name="nurse_id" id="wardsNurseId">
                        
                        <p class="section-description">Select the wards this nurse is qualified and eligible to work in. Only assigned wards will be considered during schedule generation.</p>
                        
                        <?php if (empty($wards)): ?>
                            <div class="alert alert-warning">
                                No wards found. Please add wards first in Ward Management.
                            </div>
                        <?php else: ?>
                            <div class="checkbox-group" style="grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));">
                                <?php foreach ($wards as $ward): ?>
                                    <div class="checkbox-item">
                                        <input type="checkbox" id="ward_assign_<?php echo $ward['id']; ?>" name="ward_assignments[]" value="<?php echo $ward['id']; ?>">
                                        <label for="ward_assign_<?php echo $ward['id']; ?>">
                                            <?php echo htmlspecialchars($ward['name']); ?>
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        
                        <div class="form-note">
                            <p><strong>Important:</strong> Only nurses assigned to a ward can be scheduled for that ward. Ensure nurses have appropriate qualifications for specialized wards (e.g., ICU, Emergency).</p>
                        </div>
                        
                        <div class="modal-actions">
                            <button type="submit" class="btn btn-primary" <?php echo !$tableExists ? 'disabled' : ''; ?>>Save Assignments</button>
                        </div>
                    </form>
                </div>

                <!-- Availability Tab -->
                <div id="tab-availability" class="tab-content">
                    <form id="availabilityForm" method="POST">
                        <input type="hidden" name="action" value="update_availability">
                        <input type="hidden" name="nurse_id" id="availabilityNurseId">
                        
                        <p class="section-description">Select the days of the week this nurse is generally available to work. This is used as a baseline for schedule generation.</p>
                        
                        <div class="checkbox-group">
                            <div class="checkbox-item">
                                <input type="checkbox" id="avail_monday" name="availability_days[]" value="Monday">
                                <label for="avail_monday">Monday</label>
                            </div>
                            <div class="checkbox-item">
                                <input type="checkbox" id="avail_tuesday" name="availability_days[]" value="Tuesday">
                                <label for="avail_tuesday">Tuesday</label>
                            </div>
                            <div class="checkbox-item">
                                <input type="checkbox" id="avail_wednesday" name="availability_days[]" value="Wednesday">
                                <label for="avail_wednesday">Wednesday</label>
                            </div>
                            <div class="checkbox-item">
                                <input type="checkbox" id="avail_thursday" name="availability_days[]" value="Thursday">
                                <label for="avail_thursday">Thursday</label>
                            </div>
                            <div class="checkbox-item">
                                <input type="checkbox" id="avail_friday" name="availability_days[]" value="Friday">
                                <label for="avail_friday">Friday</label>
                            </div>
                            <div class="checkbox-item">
                                <input type="checkbox" id="avail_saturday" name="availability_days[]" value="Saturday">
                                <label for="avail_saturday">Saturday</label>
                            </div>
                            <div class="checkbox-item">
                                <input type="checkbox" id="avail_sunday" name="availability_days[]" value="Sunday">
                                <label for="avail_sunday">Sunday</label>
                            </div>
                        </div>
                        
                        <div class="form-note">
                            <p><strong>Note:</strong> This sets general weekly availability. Specific date availability (e.g., leave dates) can be managed separately if needed.</p>
                        </div>
                        
                        <div class="modal-actions">
                            <button type="submit" class="btn btn-primary">Save Availability</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        let nursesData = <?php echo json_encode($nurses); ?>;
        let shiftsData = <?php echo json_encode($shifts); ?>;
        let wardsData = <?php echo json_encode($wards); ?>;

        function openNurseProfileModal(nurseId) {
            const nurse = nursesData.find(n => n.id == nurseId);
            if (!nurse) return;

            // Set nurse ID in all forms
            document.getElementById('profileNurseId').value = nurseId;
            document.getElementById('qualificationsNurseId').value = nurseId;
            document.getElementById('shiftsNurseId').value = nurseId;
            document.getElementById('wardsNurseId').value = nurseId;
            document.getElementById('availabilityNurseId').value = nurseId;

            // Populate profile tab
            document.getElementById('profileName').value = nurse.full_name;
            document.getElementById('profileEmail').value = nurse.email;
            document.getElementById('profileEmployeeId').value = nurse.employee_number || '';
            document.getElementById('profilePhone').value = nurse.phone || '';
            document.getElementById('profileStatus').value = nurse.status || 'active';
            document.getElementById('profileMaxHours').value = nurse.maximum_weekly_hours || 40;
            document.getElementById('profileHireDate').value = nurse.hire_date || '';

            // Populate qualifications
            document.getElementById('qualificationsText').value = nurse.qualifications || '';

            // Load shift preferences
            loadShiftPreferences(nurseId);

            // Load ward assignments
            loadWardAssignments(nurseId);

            // Load availability
            loadAvailability(nurseId);

            // Reset to first tab
            switchTab(null, 'profile');

            // Show modal
            document.getElementById('nurseProfileModal').classList.remove('hidden');
        }

        function closeNurseProfileModal() {
            document.getElementById('nurseProfileModal').classList.add('hidden');
        }

        function switchTab(event, tabName) {
            // Hide all tabs
            document.querySelectorAll('.tab-content').forEach(tab => {
                tab.classList.remove('active');
            });
            document.querySelectorAll('.tab-btn').forEach(btn => {
                btn.classList.remove('active');
            });

            // Show selected tab
            document.getElementById('tab-' + tabName).classList.add('active');
            if (event) {
                event.target.classList.add('active');
            } else {
                document.querySelector('.tab-btn').classList.add('active');
            }
        }

        function loadShiftPreferences(nurseId) {
            fetch(`get_nurse_data.php?nurse_id=${nurseId}&type=shift_preferences`)
                .then(r => r.json())
                .then(data => {
                    // Clear all checkboxes
                    document.querySelectorAll('#shiftsForm input[type="checkbox"]').forEach(cb => cb.checked = false);
                    
                    // Check selected preferences
                    if (data.preferences) {
                        data.preferences.forEach(shiftId => {
                            const checkbox = document.getElementById('shift_pref_' + shiftId);
                            if (checkbox) checkbox.checked = true;
                        });
                    }
                })
                .catch(err => console.error('Error loading shift preferences:', err));
        }

        function loadWardAssignments(nurseId) {
            fetch(`get_nurse_data.php?nurse_id=${nurseId}&type=ward_assignments`)
                .then(r => r.json())
                .then(data => {
                    // Clear all checkboxes
                    document.querySelectorAll('#wardsForm input[type="checkbox"]').forEach(cb => cb.checked = false);
                    
                    // Check assigned wards
                    if (data.assignments) {
                        data.assignments.forEach(wardId => {
                            const checkbox = document.getElementById('ward_assign_' + wardId);
                            if (checkbox) checkbox.checked = true;
                        });
                    }
                })
                .catch(err => console.error('Error loading ward assignments:', err));
        }

        function loadAvailability(nurseId) {
            fetch(`get_nurse_data.php?nurse_id=${nurseId}&type=availability`)
                .then(r => r.json())
                .then(data => {
                    // Clear all checkboxes
                    document.querySelectorAll('#availabilityForm input[type="checkbox"]').forEach(cb => cb.checked = false);
                    
                    // Check available days
                    if (data.days) {
                        data.days.forEach(day => {
                            const checkbox = document.getElementById('avail_' + day.toLowerCase());
                            if (checkbox) checkbox.checked = true;
                        });
                    }
                })
                .catch(err => console.error('Error loading availability:', err));
        }

        function validateWardForm() {
            const form = document.getElementById('wardsForm');
            const checkboxes = form.querySelectorAll('input[name="ward_assignments[]"]:checked');
            
            if (checkboxes.length === 0) {
                if (!confirm('No wards selected. This will clear all ward assignments for this nurse. Continue?')) {
                    return false;
                }
            }
            
            return true;
        }

        // Close modal on outside click
        document.getElementById('nurseProfileModal').addEventListener('click', function(e) {
            if (e.target.id === 'nurseProfileModal') closeNurseProfileModal();
        });
    </script>
</body>
</html>
