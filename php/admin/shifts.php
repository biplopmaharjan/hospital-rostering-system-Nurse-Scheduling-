<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('../login.php');
}

$conn = getDBConnection();
$shifts = [];
$result = $conn->query("SELECT * FROM shifts ORDER BY start_time");
while ($row = $result->fetch_assoc()) {
    $shifts[] = $row;
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shift Templates - Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
    <?php include 'nav.php'; ?>
    
    <div class="admin-container">
        <?php include 'sidebar.php'; ?>
        
        <main class="admin-main">
            <div class="dashboard-header">
                <h1>Shift Templates</h1>
                <button class="btn btn-primary" onclick="openShiftModal()">+ Add Shift</button>
            </div>

            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Start Time</th>
                            <th>End Time</th>
                            <th>Description</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($shifts as $shift): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($shift['name']); ?></strong></td>
                                <td><?php echo date('h:i A', strtotime($shift['start_time'])); ?></td>
                                <td><?php echo date('h:i A', strtotime($shift['end_time'])); ?></td>
                                <td><?php echo htmlspecialchars($shift['description'] ?? '-'); ?></td>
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

