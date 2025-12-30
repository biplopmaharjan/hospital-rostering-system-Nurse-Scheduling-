<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if admin is logged in
if (!isLoggedIn() || !isAdmin()) {
    redirect('../login.php');
}

$conn = getDBConnection();
$message = '';
$error = '';

// Handle approval
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $nurse_id = intval($_POST['nurse_id']);
    $action = $_POST['action'];
    
    if ($action === 'approve') {
        $stmt = $conn->prepare("UPDATE nurses SET approved = 1, status = 'active' WHERE id = ?");
        $stmt->bind_param("i", $nurse_id);
        if ($stmt->execute()) {
            $message = 'Nurse approved successfully';
        } else {
            $error = 'Failed to approve nurse';
        }
        $stmt->close();
    } elseif ($action === 'reject') {
        // Optionally delete the nurse registration
        $stmt = $conn->prepare("DELETE FROM nurses WHERE id = ?");
        $stmt->bind_param("i", $nurse_id);
        if ($stmt->execute()) {
            $message = 'Nurse registration rejected and removed';
        } else {
            $error = 'Failed to reject nurse';
        }
        $stmt->close();
    }
}

// Get pending nurses
$result = $conn->query("
    SELECT n.id, n.employee_number, n.qualifications, n.created_at,
           u.full_name, u.email, u.username
    FROM nurses n
    JOIN users u ON n.user_id = u.id
    WHERE n.approved = 0
    ORDER BY n.created_at DESC
");

$pending_nurses = [];
while ($row = $result->fetch_assoc()) {
    $pending_nurses[] = $row;
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Approve Nurses - Admin Panel</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
    <style>
        .approve-nurses-container {
            padding: 2rem;
        }
        
        .dashboard-header {
            margin-bottom: 2rem;
        }
        
        .dashboard-header h1 {
            margin: 0;
            color: var(--text-primary);
        }
        
        .table-container {
            background: var(--card-bg);
            border-radius: 8px;
            box-shadow: var(--shadow);
            overflow-x: auto;
            margin-top: 1.5rem;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        thead {
            background: var(--bg-color);
        }
        
        th, td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid var(--border-color);
        }
        
        th {
            font-weight: 600;
            color: var(--text-primary);
            text-transform: uppercase;
            font-size: 0.875rem;
            letter-spacing: 0.5px;
        }
        
        td {
            color: var(--text-secondary);
        }
        
        tbody tr:hover {
            background: var(--bg-color);
        }
        
        tbody tr:last-child td {
            border-bottom: none;
        }
        
        .action-buttons {
            display: flex;
            gap: 0.5rem;
            align-items: center;
        }
        
        .btn-small {
            padding: 0.5rem 1rem;
            font-size: 0.875rem;
            border-radius: 6px;
            border: none;
            cursor: pointer;
            transition: all 0.2s;
            font-weight: 500;
        }
        
        .btn-success {
            background-color: var(--success-color);
            color: white;
        }
        
        .btn-success:hover {
            background-color: #059669;
            transform: translateY(-1px);
            box-shadow: 0 2px 4px rgba(5, 150, 105, 0.3);
        }
        
        .btn-danger {
            background-color: var(--danger-color);
            color: white;
        }
        
        .btn-danger:hover {
            background-color: #dc2626;
            transform: translateY(-1px);
            box-shadow: 0 2px 4px rgba(220, 38, 38, 0.3);
        }
        
        .empty-state {
            text-align: center;
            padding: 3rem;
            color: var(--text-secondary);
        }
        
        .empty-state-icon {
            font-size: 3rem;
            margin-bottom: 1rem;
            opacity: 0.5;
        }
        
        .qualifications-cell {
            max-width: 300px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        
        @media (max-width: 768px) {
            .table-container {
                overflow-x: auto;
            }
            
            table {
                min-width: 800px;
            }
            
            .action-buttons {
                flex-direction: column;
                gap: 0.25rem;
            }
            
            .btn-small {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <?php include 'nav.php'; ?>
    
    <div class="admin-container">
        <?php include 'sidebar.php'; ?>
        
        <main class="admin-main">
            <div class="approve-nurses-container">
                <div class="dashboard-header">
                    <h1>👥 Pending Nurse Approvals</h1>
                    <p class="dashboard-subtitle">Review and approve nurse registration requests</p>
                </div>
                
                <?php if ($message): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                    <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                
                <?php if (empty($pending_nurses)): ?>
                    <div class="empty-state">
                        <div class="empty-state-icon">✅</div>
                        <h3>No Pending Approvals</h3>
                        <p>All nurse registrations have been processed.</p>
                    </div>
                <?php else: ?>
                    <div class="table-container">
                        <table>
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Employee ID</th>
                                    <th>Qualifications</th>
                                    <th>Registered</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($pending_nurses as $nurse): ?>
                                    <tr>
                                        <td><strong><?php echo htmlspecialchars($nurse['full_name']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($nurse['email']); ?></td>
                                        <td><?php echo htmlspecialchars($nurse['employee_number'] ?: 'N/A'); ?></td>
                                        <td class="qualifications-cell" title="<?php echo htmlspecialchars($nurse['qualifications'] ?: 'N/A'); ?>">
                                            <?php echo htmlspecialchars($nurse['qualifications'] ?: 'N/A'); ?>
                                        </td>
                                        <td><?php echo date('M d, Y g:i A', strtotime($nurse['created_at'])); ?></td>
                                        <td>
                                            <div class="action-buttons">
                                                <form method="POST" style="display: inline;">
                                                    <input type="hidden" name="nurse_id" value="<?php echo $nurse['id']; ?>">
                                                    <input type="hidden" name="action" value="approve">
                                                    <button type="submit" class="btn btn-success btn-small">✓ Approve</button>
                                                </form>
                                                <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to reject this nurse registration? This action cannot be undone.');">
                                                    <input type="hidden" name="nurse_id" value="<?php echo $nurse['id']; ?>">
                                                    <input type="hidden" name="action" value="reject">
                                                    <button type="submit" class="btn btn-danger btn-small">✗ Reject</button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</body>
</html>

