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
        
        if ($action === 'add' || $action === 'edit') {
            $name = sanitizeInput($_POST['name'] ?? '');
            $capacity = intval($_POST['capacity'] ?? 0);
            $location = sanitizeInput($_POST['location'] ?? '');
            $description = sanitizeInput($_POST['description'] ?? '');
            $current_patient_count = intval($_POST['current_patient_count'] ?? 0);
            $required_nurses_per_shift = intval($_POST['required_nurses_per_shift'] ?? 2);
            $scheduling_priority = intval($_POST['scheduling_priority'] ?? 3);
            
            if (empty($name) || $capacity <= 0) {
                $error = 'Name and capacity are required';
            } elseif ($current_patient_count > $capacity) {
                $error = 'Current patient count cannot exceed capacity';
            } elseif ($required_nurses_per_shift < 1) {
                $error = 'Required nurses per shift must be at least 1';
            } elseif ($scheduling_priority < 1 || $scheduling_priority > 5) {
                $error = 'Scheduling priority must be between 1 and 5';
            } else {
                if ($action === 'add') {
                    $stmt = $conn->prepare("
                        INSERT INTO wards (name, capacity, location, description, current_patient_count, required_nurses_per_shift, scheduling_priority) 
                        VALUES (?, ?, ?, ?, ?, ?, ?)
                    ");
                    $stmt->bind_param("sissiii", $name, $capacity, $location, $description, $current_patient_count, $required_nurses_per_shift, $scheduling_priority);
                    
                    if ($stmt->execute()) {
                        $message = 'Ward added successfully';
                    } else {
                        $error = 'Failed to add ward: ' . $conn->error;
                    }
                } else {
                    $ward_id = intval($_POST['ward_id']);
                    $stmt = $conn->prepare("
                        UPDATE wards 
                        SET name = ?, capacity = ?, location = ?, description = ?, 
                            current_patient_count = ?, required_nurses_per_shift = ?, scheduling_priority = ?
                        WHERE id = ?
                    ");
                    $stmt->bind_param("sissiiii", $name, $capacity, $location, $description, $current_patient_count, $required_nurses_per_shift, $scheduling_priority, $ward_id);
                    
                    if ($stmt->execute()) {
                        $message = 'Ward updated successfully';
                    } else {
                        $error = 'Failed to update ward: ' . $conn->error;
                    }
                }
                $stmt->close();
            }
        } elseif ($action === 'delete') {
            $ward_id = intval($_POST['ward_id']);
            
            // Check if ward has patients
            $check = $conn->query("SELECT COUNT(*) as count FROM patients WHERE ward_id = $ward_id AND discharge_date IS NULL");
            $patient_count = $check->fetch_assoc()['count'];
            
            if ($patient_count > 0) {
                $error = "Cannot delete ward with active patients. Please discharge or transfer patients first.";
            } else {
                $stmt = $conn->prepare("DELETE FROM wards WHERE id = ?");
                $stmt->bind_param("i", $ward_id);
                
                if ($stmt->execute()) {
                    $message = 'Ward deleted successfully';
                } else {
                    $error = 'Failed to delete ward: ' . $conn->error;
                }
                $stmt->close();
            }
        } elseif ($action === 'update_patient_count') {
            $ward_id = intval($_POST['ward_id']);
            $patient_count = intval($_POST['patient_count']);
            
            // Get ward capacity
            $ward_result = $conn->query("SELECT capacity FROM wards WHERE id = $ward_id");
            $ward = $ward_result->fetch_assoc();
            
            if ($patient_count > $ward['capacity']) {
                $error = 'Patient count cannot exceed ward capacity';
            } else {
                $stmt = $conn->prepare("UPDATE wards SET current_patient_count = ? WHERE id = ?");
                $stmt->bind_param("ii", $patient_count, $ward_id);
                
                if ($stmt->execute()) {
                    $message = 'Patient count updated successfully';
                } else {
                    $error = 'Failed to update patient count';
                }
                $stmt->close();
            }
        }
    }
}

// Get all wards with calculated patient count from patients table
$wards = [];
$result = $conn->query("
    SELECT w.*, 
           COUNT(p.id) as actual_patient_count
    FROM wards w
    LEFT JOIN patients p ON w.id = p.ward_id AND p.discharge_date IS NULL
    GROUP BY w.id
    ORDER BY w.scheduling_priority ASC, w.name
");
while ($row = $result->fetch_assoc()) {
    $wards[] = $row;
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ward Management - Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
    <?php include 'nav.php'; ?>
    
    <div class="admin-container">
        <?php include 'sidebar.php'; ?>
        
        <main class="admin-main">
            <div class="dashboard-header">
                <h1>Ward Management</h1>
                <button class="btn btn-primary" onclick="openWardModal()">+ Add Ward</button>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Capacity</th>
                            <th>Current Patients</th>
                            <th>Available Beds</th>
                            <th>Nurses/Shift</th>
                            <th>Priority</th>
                            <th>Location</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($wards as $ward): 
                            $available_beds = $ward['capacity'] - max($ward['current_patient_count'], $ward['actual_patient_count']);
                            $occupancy_rate = $ward['capacity'] > 0 ? (max($ward['current_patient_count'], $ward['actual_patient_count']) / $ward['capacity']) * 100 : 0;
                        ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($ward['name']); ?></strong></td>
                                <td><?php echo $ward['capacity']; ?></td>
                                <td>
                                    <span class="patient-count" data-ward-id="<?php echo $ward['id']; ?>" data-capacity="<?php echo $ward['capacity']; ?>">
                                        <?php echo max($ward['current_patient_count'], $ward['actual_patient_count']); ?>
                                    </span>
                                    <button class="btn-link" onclick="openPatientCountModal(<?php echo $ward['id']; ?>, <?php echo max($ward['current_patient_count'], $ward['actual_patient_count']); ?>, <?php echo $ward['capacity']; ?>)">
                                        ✏️
                                    </button>
                                </td>
                                <td>
                                    <span class="<?php echo $available_beds < 5 ? 'text-warning' : 'text-success'; ?>">
                                        <?php echo $available_beds; ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="nurses-per-shift" data-ward-id="<?php echo $ward['id']; ?>">
                                        <?php echo $ward['required_nurses_per_shift'] ?? 2; ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="priority-badge priority-<?php echo $ward['scheduling_priority'] ?? 3; ?>">
                                        Priority <?php echo $ward['scheduling_priority'] ?? 3; ?>
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars($ward['location'] ?? '-'); ?></td>
                                <td>
                                    <button class="btn btn-secondary btn-small" onclick="openWardModal(<?php echo $ward['id']; ?>)">Edit</button>
                                    <button class="btn btn-danger btn-small" onclick="deleteWard(<?php echo $ward['id']; ?>, '<?php echo htmlspecialchars($ward['name']); ?>')">Delete</button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Ward Details Cards -->
            <div class="dashboard-section" style="margin-top: 2rem;">
                <h2>Ward Details</h2>
                <div class="ward-cards-grid">
                    <?php foreach ($wards as $ward): 
                        $available_beds = $ward['capacity'] - max($ward['current_patient_count'], $ward['actual_patient_count']);
                        $occupancy_rate = $ward['capacity'] > 0 ? (max($ward['current_patient_count'], $ward['actual_patient_count']) / $ward['capacity']) * 100 : 0;
                    ?>
                        <div class="ward-card">
                            <div class="ward-card-header">
                                <h3><?php echo htmlspecialchars($ward['name']); ?></h3>
                                <span class="priority-badge priority-<?php echo $ward['scheduling_priority'] ?? 3; ?>">
                                    Priority <?php echo $ward['scheduling_priority'] ?? 3; ?>
                                </span>
                            </div>
                            <div class="ward-card-body">
                                <div class="ward-stat">
                                    <span class="ward-stat-label">Capacity:</span>
                                    <span class="ward-stat-value"><?php echo $ward['capacity']; ?> beds</span>
                                </div>
                                <div class="ward-stat">
                                    <span class="ward-stat-label">Current Patients:</span>
                                    <span class="ward-stat-value"><?php echo max($ward['current_patient_count'], $ward['actual_patient_count']); ?></span>
                                </div>
                                <div class="ward-stat">
                                    <span class="ward-stat-label">Available:</span>
                                    <span class="ward-stat-value <?php echo $available_beds < 5 ? 'text-warning' : 'text-success'; ?>">
                                        <?php echo $available_beds; ?> beds
                                    </span>
                                </div>
                                <div class="ward-stat">
                                    <span class="ward-stat-label">Occupancy:</span>
                                    <span class="ward-stat-value"><?php echo number_format($occupancy_rate, 1); ?>%</span>
                                </div>
                                <div class="ward-stat">
                                    <span class="ward-stat-label">Nurses/Shift:</span>
                                    <span class="ward-stat-value"><?php echo $ward['required_nurses_per_shift'] ?? 2; ?></span>
                                </div>
                                <?php if ($ward['location']): ?>
                                    <div class="ward-stat">
                                        <span class="ward-stat-label">Location:</span>
                                        <span class="ward-stat-value"><?php echo htmlspecialchars($ward['location']); ?></span>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="ward-card-actions">
                                <button class="btn btn-secondary btn-small" onclick="openWardModal(<?php echo $ward['id']; ?>)">Edit</button>
                                <button class="btn btn-primary btn-small" onclick="openPatientCountModal(<?php echo $ward['id']; ?>, <?php echo max($ward['current_patient_count'], $ward['actual_patient_count']); ?>, <?php echo $ward['capacity']; ?>)">Update Patients</button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </main>
    </div>

    <!-- Add/Edit Ward Modal -->
    <div id="wardModal" class="modal-overlay hidden">
        <div class="modal">
            <div class="modal-header">
                <h3 id="wardModalTitle">Add Ward</h3>
                <button class="modal-close" onclick="closeWardModal()">&times;</button>
            </div>
            <div class="modal-body">
                <form id="wardForm" method="POST">
                    <input type="hidden" name="action" id="wardAction" value="add">
                    <input type="hidden" name="ward_id" id="wardId">
                    
                    <div class="form-group">
                        <label for="wardName">Ward Name <span class="required">*</span></label>
                        <input type="text" id="wardName" name="name" required>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="wardCapacity">Capacity (Beds) <span class="required">*</span></label>
                            <input type="number" id="wardCapacity" name="capacity" required min="1">
                        </div>
                        
                        <div class="form-group">
                            <label for="wardCurrentPatients">Current Patients</label>
                            <input type="number" id="wardCurrentPatients" name="current_patient_count" min="0" value="0">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="wardNursesPerShift">Required Nurses/Shift <span class="required">*</span></label>
                            <input type="number" id="wardNursesPerShift" name="required_nurses_per_shift" required min="1" value="2">
                            <small>Number of nurses needed per shift for this ward</small>
                        </div>
                        
                        <div class="form-group">
                            <label for="wardPriority">Scheduling Priority <span class="required">*</span></label>
                            <select id="wardPriority" name="scheduling_priority" required>
                                <option value="1">1 - Highest Priority</option>
                                <option value="2">2 - High Priority</option>
                                <option value="3" selected>3 - Medium Priority</option>
                                <option value="4">4 - Low Priority</option>
                                <option value="5">5 - Lowest Priority</option>
                            </select>
                            <small>Higher priority wards get scheduled first</small>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="wardLocation">Location</label>
                        <input type="text" id="wardLocation" name="location" placeholder="e.g., Building A, Floor 1">
                    </div>
                    
                    <div class="form-group">
                        <label for="wardDescription">Description</label>
                        <textarea id="wardDescription" name="description" rows="3"></textarea>
                    </div>
                    
                    <div class="modal-actions">
                        <button type="button" class="btn btn-secondary" onclick="closeWardModal()">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save Ward</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Update Patient Count Modal -->
    <div id="patientCountModal" class="modal-overlay hidden">
        <div class="modal">
            <div class="modal-header">
                <h3>Update Patient Count</h3>
                <button class="modal-close" onclick="closePatientCountModal()">&times;</button>
            </div>
            <div class="modal-body">
                <form id="patientCountForm" method="POST">
                    <input type="hidden" name="action" value="update_patient_count">
                    <input type="hidden" name="ward_id" id="patientCountWardId">
                    
                    <div class="form-group">
                        <label>Ward</label>
                        <input type="text" id="patientCountWardName" readonly style="background: #f3f4f6;">
                    </div>
                    
                    <div class="form-group">
                        <label>Capacity</label>
                        <input type="text" id="patientCountCapacity" readonly style="background: #f3f4f6;">
                    </div>
                    
                    <div class="form-group">
                        <label for="patientCount">Current Patient Count <span class="required">*</span></label>
                        <input type="number" id="patientCount" name="patient_count" required min="0">
                        <small>Update the current number of patients in this ward</small>
                    </div>
                    
                    <div class="form-note">
                        <p><strong>Note:</strong> This updates the manual patient count. The system also tracks patients from the patient records table.</p>
                    </div>
                    
                    <div class="modal-actions">
                        <button type="button" class="btn btn-secondary" onclick="closePatientCountModal()">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update Count</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        let wardData = <?php echo json_encode($wards); ?>;

        function openWardModal(wardId = null) {
            const modal = document.getElementById('wardModal');
            const form = document.getElementById('wardForm');
            
            if (wardId) {
                const ward = wardData.find(w => w.id == wardId);
                if (ward) {
                    document.getElementById('wardModalTitle').textContent = 'Edit Ward';
                    document.getElementById('wardAction').value = 'edit';
                    document.getElementById('wardId').value = ward.id;
                    document.getElementById('wardName').value = ward.name;
                    document.getElementById('wardCapacity').value = ward.capacity;
                    document.getElementById('wardCurrentPatients').value = ward.current_patient_count || 0;
                    document.getElementById('wardNursesPerShift').value = ward.required_nurses_per_shift || 2;
                    document.getElementById('wardPriority').value = ward.scheduling_priority || 3;
                    document.getElementById('wardLocation').value = ward.location || '';
                    document.getElementById('wardDescription').value = ward.description || '';
                }
            } else {
                document.getElementById('wardModalTitle').textContent = 'Add Ward';
                document.getElementById('wardAction').value = 'add';
                form.reset();
                document.getElementById('wardId').value = '';
            }
            
            modal.classList.remove('hidden');
        }

        function closeWardModal() {
            document.getElementById('wardModal').classList.add('hidden');
        }

        function openPatientCountModal(wardId, currentCount, capacity) {
            const ward = wardData.find(w => w.id == wardId);
            document.getElementById('patientCountWardId').value = wardId;
            document.getElementById('patientCountWardName').value = ward.name;
            document.getElementById('patientCountCapacity').value = capacity;
            document.getElementById('patientCount').value = currentCount;
            document.getElementById('patientCount').max = capacity;
            document.getElementById('patientCountModal').classList.remove('hidden');
        }

        function closePatientCountModal() {
            document.getElementById('patientCountModal').classList.add('hidden');
        }

        function deleteWard(wardId, wardName) {
            if (confirm(`Are you sure you want to delete "${wardName}"?\n\nThis will also delete all associated patients and schedules.`)) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="ward_id" value="${wardId}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }

        // Close modals on outside click
        document.getElementById('wardModal').addEventListener('click', function(e) {
            if (e.target.id === 'wardModal') closeWardModal();
        });

        document.getElementById('patientCountModal').addEventListener('click', function(e) {
            if (e.target.id === 'patientCountModal') closePatientCountModal();
        });

        // Validate patient count doesn't exceed capacity
        document.getElementById('wardCurrentPatients').addEventListener('input', function() {
            const capacity = parseInt(document.getElementById('wardCapacity').value) || 0;
            const patients = parseInt(this.value) || 0;
            if (patients > capacity) {
                this.setCustomValidity('Patient count cannot exceed capacity');
            } else {
                this.setCustomValidity('');
            }
        });
    </script>
</body>
</html>
