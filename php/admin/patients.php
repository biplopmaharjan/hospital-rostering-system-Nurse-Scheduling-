<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('../login.php');
}

$conn = getDBConnection();
$patients = [];
$result = $conn->query("
    SELECT p.*, w.name as ward_name 
    FROM patients p
    JOIN wards w ON p.ward_id = w.id
    WHERE p.discharge_date IS NULL
    ORDER BY p.priority ASC, p.admission_date DESC
");
while ($row = $result->fetch_assoc()) {
    $patients[] = $row;
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patient Management - Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
    <?php include 'nav.php'; ?>
    
    <div class="admin-container">
        <?php include 'sidebar.php'; ?>
        
        <main class="admin-main">
            <div class="dashboard-header">
                <h1>Patient Management</h1>
                <button class="btn btn-primary" onclick="openPatientModal()">+ Add Patient</button>
            </div>

            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Ward</th>
                            <th>Priority</th>
                            <th>Condition</th>
                            <th>Admission Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($patients as $patient): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($patient['name']); ?></td>
                                <td><?php echo htmlspecialchars($patient['ward_name']); ?></td>
                                <td>
                                    <span class="priority-badge priority-<?php echo $patient['priority']; ?>">
                                        Priority <?php echo $patient['priority']; ?>
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars($patient['condition'] ?? '-'); ?></td>
                                <td><?php echo date('M d, Y', strtotime($patient['admission_date'])); ?></td>
                                <td>
                                    <button class="btn btn-secondary btn-small">Edit</button>
                                    <button class="btn btn-danger btn-small">Delete</button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
</body>
</html>

