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

// Get time-off requests (check if table exists)
$timeoffRequests = [];
$tableCheck = $conn->query("SHOW TABLES LIKE 'timeoff_requests'");
if ($tableCheck && $tableCheck->num_rows > 0) {
    $timeoffResult = $conn->query("
        SELECT * FROM timeoff_requests
        WHERE nurse_id = $nurse_id
        ORDER BY created_at DESC
        LIMIT 20
    ");
    
    if ($timeoffResult) {
        while ($row = $timeoffResult->fetch_assoc()) {
            $timeoffRequests[] = $row;
        }
    }
}

// Get shift swap requests (check if table exists)
$swapRequests = [];
$tableCheck = $conn->query("SHOW TABLES LIKE 'shift_swap_requests'");
if ($tableCheck && $tableCheck->num_rows > 0) {
    $swapResult = $conn->query("
        SELECT ssr.*,
               w.name as ward_name,
               sh.name as shift_name,
               u.full_name as target_nurse_name
        FROM shift_swap_requests ssr
        JOIN schedules s ON ssr.schedule_id = s.id
        JOIN wards w ON s.ward_id = w.id
        JOIN shifts sh ON s.shift_id = sh.id
        LEFT JOIN nurses n ON ssr.target_nurse_id = n.id
        LEFT JOIN users u ON n.user_id = u.id
        WHERE ssr.requester_nurse_id = $nurse_id
        ORDER BY ssr.created_at DESC
        LIMIT 20
    ");
    
    if ($swapResult) {
        while ($row = $swapResult->fetch_assoc()) {
            $swapRequests[] = $row;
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
    <title>My Requests - Nurse</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
    <style>
        .request-card {
            background: var(--card-bg);
            padding: 1.5rem;
            border-radius: 8px;
            box-shadow: var(--shadow);
            margin-bottom: 1rem;
            border-left: 4px solid var(--border-color);
        }
        
        .request-card.pending {
            border-left-color: var(--warning-color);
        }
        
        .request-card.approved {
            border-left-color: var(--success-color);
        }
        
        .request-card.rejected {
            border-left-color: var(--danger-color);
        }
        
        .request-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 1rem;
        }
        
        .request-title {
            font-weight: 600;
            font-size: 1.1rem;
            color: var(--text-primary);
        }
        
        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 12px;
            font-size: 0.875rem;
            font-weight: 500;
        }
        
        .status-pending {
            background: var(--warning-color);
            color: white;
        }
        
        .status-approved {
            background: var(--success-color);
            color: white;
        }
        
        .status-rejected {
            background: var(--danger-color);
            color: white;
        }
        
        .status-cancelled {
            background: var(--text-secondary);
            color: white;
        }
        
        .request-details {
            color: var(--text-secondary);
            margin: 0.5rem 0;
        }
        
        .tabs {
            display: flex;
            gap: 1rem;
            margin-bottom: 2rem;
            border-bottom: 2px solid var(--border-color);
        }
        
        .tab-btn {
            padding: 0.75rem 1.5rem;
            background: none;
            border: none;
            border-bottom: 3px solid transparent;
            cursor: pointer;
            font-size: 1rem;
            color: var(--text-secondary);
            transition: all 0.2s;
        }
        
        .tab-btn.active {
            color: var(--primary-color);
            border-bottom-color: var(--primary-color);
            font-weight: 600;
        }
        
        .tab-content {
            display: none;
        }
        
        .tab-content.active {
            display: block;
        }
    </style>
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
        <main class="admin-main" style="max-width: 1000px; margin: 0 auto; padding: 2rem;">
            <div class="dashboard-header">
                <h1>📋 My Requests</h1>
                <p>View the status of your time-off and shift swap requests</p>
            </div>

            <div class="tabs">
                <button class="tab-btn active" onclick="switchTab('timeoff')">Time-Off Requests</button>
                <button class="tab-btn" onclick="switchTab('swaps')">Shift Swap Requests</button>
            </div>

            <!-- Time-Off Requests Tab -->
            <div id="timeoff-tab" class="tab-content active">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                    <h3>Time-Off Requests</h3>
                    <a href="request_timeoff.php" class="btn btn-primary">+ New Request</a>
                </div>
                
                <?php if (empty($timeoffRequests)): ?>
                    <div class="empty-state">
                        <p>No time-off requests yet.</p>
                        <a href="request_timeoff.php" class="btn btn-primary">Request Time-Off</a>
                    </div>
                <?php else: ?>
                    <?php foreach ($timeoffRequests as $request): 
                        $statusClass = strtolower($request['status']);
                    ?>
                        <div class="request-card <?php echo $statusClass; ?>">
                            <div class="request-header">
                                <div>
                                    <div class="request-title">
                                        Time-Off Request
                                    </div>
                                    <div class="request-details">
                                        <strong>Period:</strong> 
                                        <?php echo date('M d, Y', strtotime($request['start_date'])); ?> - 
                                        <?php echo date('M d, Y', strtotime($request['end_date'])); ?>
                                    </div>
                                    <?php if ($request['reason']): ?>
                                        <div class="request-details">
                                            <strong>Reason:</strong> <?php echo htmlspecialchars($request['reason']); ?>
                                        </div>
                                    <?php endif; ?>
                                    <?php if ($request['admin_notes']): ?>
                                        <div class="request-details" style="margin-top: 0.5rem; padding-top: 0.5rem; border-top: 1px solid var(--border-color);">
                                            <strong>Admin Notes:</strong> <?php echo htmlspecialchars($request['admin_notes']); ?>
                                        </div>
                                    <?php endif; ?>
                                    <div class="request-details" style="font-size: 0.875rem; margin-top: 0.5rem;">
                                        Submitted: <?php echo date('M d, Y g:i A', strtotime($request['created_at'])); ?>
                                    </div>
                                </div>
                                <span class="status-badge status-<?php echo $statusClass; ?>">
                                    <?php echo ucfirst($request['status']); ?>
                                </span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- Shift Swap Requests Tab -->
            <div id="swaps-tab" class="tab-content">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                    <h3>Shift Swap Requests</h3>
                    <a href="request_swap.php" class="btn btn-primary">+ New Request</a>
                </div>
                
                <?php if (empty($swapRequests)): ?>
                    <div class="empty-state">
                        <p>No shift swap requests yet.</p>
                        <a href="request_swap.php" class="btn btn-primary">Request Swap</a>
                    </div>
                <?php else: ?>
                    <?php foreach ($swapRequests as $request): 
                        $statusClass = strtolower($request['status']);
                    ?>
                        <div class="request-card <?php echo $statusClass; ?>">
                            <div class="request-header">
                                <div>
                                    <div class="request-title">
                                        Shift Swap Request
                                    </div>
                                    <div class="request-details">
                                        <strong>Your Shift:</strong> 
                                        <?php echo htmlspecialchars($request['ward_name']); ?> - 
                                        <?php echo htmlspecialchars($request['shift_name']); ?>
                                    </div>
                                    <?php if ($request['target_nurse_name']): ?>
                                        <div class="request-details">
                                            <strong>Swap With:</strong> <?php echo htmlspecialchars($request['target_nurse_name']); ?>
                                        </div>
                                    <?php else: ?>
                                        <div class="request-details">
                                            <strong>Type:</strong> Open Request (Anyone can accept)
                                        </div>
                                    <?php endif; ?>
                                    <?php if ($request['reason']): ?>
                                        <div class="request-details">
                                            <strong>Reason:</strong> <?php echo htmlspecialchars($request['reason']); ?>
                                        </div>
                                    <?php endif; ?>
                                    <?php if ($request['admin_notes']): ?>
                                        <div class="request-details" style="margin-top: 0.5rem; padding-top: 0.5rem; border-top: 1px solid var(--border-color);">
                                            <strong>Admin Notes:</strong> <?php echo htmlspecialchars($request['admin_notes']); ?>
                                        </div>
                                    <?php endif; ?>
                                    <div class="request-details" style="font-size: 0.875rem; margin-top: 0.5rem;">
                                        Submitted: <?php echo date('M d, Y g:i A', strtotime($request['created_at'])); ?>
                                        <?php if ($request['expires_at']): ?>
                                            | Expires: <?php echo date('M d, Y', strtotime($request['expires_at'])); ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <span class="status-badge status-<?php echo $statusClass; ?>">
                                    <?php echo ucfirst($request['status']); ?>
                                </span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script>
        function switchTab(tab) {
            // Hide all tabs
            document.querySelectorAll('.tab-content').forEach(content => {
                content.classList.remove('active');
            });
            document.querySelectorAll('.tab-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            
            // Show selected tab
            document.getElementById(tab + '-tab').classList.add('active');
            event.target.classList.add('active');
        }
    </script>
</body>
</html>

