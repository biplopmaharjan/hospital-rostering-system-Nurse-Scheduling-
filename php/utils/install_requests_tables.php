<?php
/**
 * Install Request Tables Script
 * 
 * This script creates the necessary database tables for:
 * - Time-off requests
 * - Shift swap requests
 * - Shift swap responses
 * 
 * Run this script once by accessing it in your browser:
 * http://localhost/hospital%20staff%20rostering%20system/php/install_requests_tables.php
 */

require_once 'config/database.php';

$conn = getDBConnection();
$errors = [];
$success = [];

// SQL statements
$sqlStatements = [
    'timeoff_requests' => "
        CREATE TABLE IF NOT EXISTS timeoff_requests (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nurse_id INT NOT NULL,
            start_date DATE NOT NULL,
            end_date DATE NOT NULL,
            reason TEXT,
            status ENUM('pending', 'approved', 'rejected', 'cancelled') DEFAULT 'pending',
            admin_notes TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (nurse_id) REFERENCES nurses(id) ON DELETE CASCADE,
            INDEX idx_timeoff_nurse (nurse_id),
            INDEX idx_timeoff_status (status),
            INDEX idx_timeoff_dates (start_date, end_date)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ",
    
    'shift_swap_requests' => "
        CREATE TABLE IF NOT EXISTS shift_swap_requests (
            id INT AUTO_INCREMENT PRIMARY KEY,
            requester_nurse_id INT NOT NULL,
            target_nurse_id INT NULL,
            schedule_id INT NOT NULL,
            requested_schedule_id INT NULL,
            reason TEXT,
            status ENUM('pending', 'accepted', 'rejected', 'cancelled', 'expired') DEFAULT 'pending',
            admin_notes TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            expires_at DATETIME NULL,
            FOREIGN KEY (requester_nurse_id) REFERENCES nurses(id) ON DELETE CASCADE,
            FOREIGN KEY (target_nurse_id) REFERENCES nurses(id) ON DELETE SET NULL,
            FOREIGN KEY (schedule_id) REFERENCES schedules(id) ON DELETE CASCADE,
            FOREIGN KEY (requested_schedule_id) REFERENCES schedules(id) ON DELETE SET NULL,
            INDEX idx_swap_requester (requester_nurse_id),
            INDEX idx_swap_target (target_nurse_id),
            INDEX idx_swap_status (status),
            INDEX idx_swap_schedule (schedule_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ",
    
    'shift_swap_responses' => "
        CREATE TABLE IF NOT EXISTS shift_swap_responses (
            id INT AUTO_INCREMENT PRIMARY KEY,
            swap_request_id INT NOT NULL,
            responding_nurse_id INT NOT NULL,
            proposed_schedule_id INT NULL,
            message TEXT,
            status ENUM('pending', 'accepted', 'rejected', 'cancelled') DEFAULT 'pending',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (swap_request_id) REFERENCES shift_swap_requests(id) ON DELETE CASCADE,
            FOREIGN KEY (responding_nurse_id) REFERENCES nurses(id) ON DELETE CASCADE,
            FOREIGN KEY (proposed_schedule_id) REFERENCES schedules(id) ON DELETE SET NULL,
            INDEX idx_response_swap (swap_request_id),
            INDEX idx_response_nurse (responding_nurse_id),
            INDEX idx_response_status (status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    "
];

// Check if tables already exist
$existingTables = [];
$tableCheck = $conn->query("SHOW TABLES LIKE '%request%'");
if ($tableCheck) {
    while ($row = $tableCheck->fetch_array()) {
        $existingTables[] = $row[0];
    }
}

// Process installation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['install'])) {
    foreach ($sqlStatements as $tableName => $sql) {
        if ($conn->query($sql)) {
            $success[] = "Table '$tableName' created successfully!";
        } else {
            $errors[] = "Error creating table '$tableName': " . $conn->error;
        }
    }
}

// Check current status
$tablesStatus = [];
foreach (['timeoff_requests', 'shift_swap_requests', 'shift_swap_responses'] as $table) {
    $check = $conn->query("SHOW TABLES LIKE '$table'");
    $tablesStatus[$table] = $check && $check->num_rows > 0;
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Install Request Tables</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            background: #f5f5f5;
            padding: 2rem;
        }
        
        .container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            padding: 2rem;
        }
        
        h1 {
            color: #2563eb;
            margin-bottom: 1rem;
        }
        
        .status-grid {
            display: grid;
            gap: 1rem;
            margin: 2rem 0;
        }
        
        .status-item {
            padding: 1rem;
            border-radius: 6px;
            border-left: 4px solid;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .status-item.exists {
            background: #d1fae5;
            border-left-color: #10b981;
        }
        
        .status-item.missing {
            background: #fee2e2;
            border-left-color: #ef4444;
        }
        
        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 12px;
            font-size: 0.875rem;
            font-weight: 600;
        }
        
        .badge-success {
            background: #10b981;
            color: white;
        }
        
        .badge-error {
            background: #ef4444;
            color: white;
        }
        
        .alert {
            padding: 1rem;
            border-radius: 6px;
            margin: 1rem 0;
        }
        
        .alert-success {
            background: #d1fae5;
            color: #065f46;
            border-left: 4px solid #10b981;
        }
        
        .alert-error {
            background: #fee2e2;
            color: #991b1b;
            border-left: 4px solid #ef4444;
        }
        
        .btn {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 6px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
        }
        
        .btn-primary {
            background: #2563eb;
            color: white;
        }
        
        .btn-primary:hover {
            background: #1d4ed8;
        }
        
        .btn-secondary {
            background: #6b7280;
            color: white;
        }
        
        .btn-secondary:hover {
            background: #4b5563;
        }
        
        .info-box {
            background: #dbeafe;
            padding: 1rem;
            border-radius: 6px;
            margin: 1rem 0;
            border-left: 4px solid #2563eb;
        }
        
        .info-box ul {
            margin-left: 1.5rem;
            margin-top: 0.5rem;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔧 Install Request Tables</h1>
        <p>This script will create the necessary database tables for time-off and shift swap requests.</p>
        
        <div class="status-grid">
            <div class="status-item <?php echo $tablesStatus['timeoff_requests'] ? 'exists' : 'missing'; ?>">
                <div>
                    <strong>timeoff_requests</strong>
                    <div style="font-size: 0.875rem; color: #6b7280; margin-top: 0.25rem;">
                        Stores time-off requests from nurses
                    </div>
                </div>
                <span class="status-badge <?php echo $tablesStatus['timeoff_requests'] ? 'badge-success' : 'badge-error'; ?>">
                    <?php echo $tablesStatus['timeoff_requests'] ? '✓ Exists' : '✗ Missing'; ?>
                </span>
            </div>
            
            <div class="status-item <?php echo $tablesStatus['shift_swap_requests'] ? 'exists' : 'missing'; ?>">
                <div>
                    <strong>shift_swap_requests</strong>
                    <div style="font-size: 0.875rem; color: #6b7280; margin-top: 0.25rem;">
                        Stores shift swap requests
                    </div>
                </div>
                <span class="status-badge <?php echo $tablesStatus['shift_swap_requests'] ? 'badge-success' : 'badge-error'; ?>">
                    <?php echo $tablesStatus['shift_swap_requests'] ? '✓ Exists' : '✗ Missing'; ?>
                </span>
            </div>
            
            <div class="status-item <?php echo $tablesStatus['shift_swap_responses'] ? 'exists' : 'missing'; ?>">
                <div>
                    <strong>shift_swap_responses</strong>
                    <div style="font-size: 0.875rem; color: #6b7280; margin-top: 0.25rem;">
                        Stores responses to swap requests
                    </div>
                </div>
                <span class="status-badge <?php echo $tablesStatus['shift_swap_responses'] ? 'badge-success' : 'badge-error'; ?>">
                    <?php echo $tablesStatus['shift_swap_responses'] ? '✓ Exists' : '✗ Missing'; ?>
                </span>
            </div>
        </div>
        
        <?php if (!empty($success)): ?>
            <?php foreach ($success as $msg): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($msg); ?></div>
            <?php endforeach; ?>
        <?php endif; ?>
        
        <?php if (!empty($errors)): ?>
            <?php foreach ($errors as $msg): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($msg); ?></div>
            <?php endforeach; ?>
        <?php endif; ?>
        
        <?php if ($tablesStatus['timeoff_requests'] && $tablesStatus['shift_swap_requests'] && $tablesStatus['shift_swap_responses']): ?>
            <div class="alert alert-success">
                <strong>✅ All tables are installed!</strong>
                <p style="margin-top: 0.5rem;">All required tables exist. The request features should work now.</p>
            </div>
            <a href="../login.php" class="btn btn-secondary">Go to Login</a>
        <?php else: ?>
            <div class="info-box">
                <strong>📋 What will be created:</strong>
                <ul>
                    <li><strong>timeoff_requests</strong> - For nurses to request time off</li>
                    <li><strong>shift_swap_requests</strong> - For nurses to request shift swaps</li>
                    <li><strong>shift_swap_responses</strong> - For managing swap responses</li>
                </ul>
            </div>
            
            <form method="POST">
                <button type="submit" name="install" class="btn btn-primary">
                    Install Request Tables
                </button>
            </form>
            
            <div style="margin-top: 2rem; padding-top: 2rem; border-top: 1px solid #e5e7eb;">
                <h3 style="margin-bottom: 1rem;">Alternative: Manual Installation</h3>
                <p>You can also install manually using phpMyAdmin:</p>
                <ol style="margin-left: 1.5rem; margin-top: 0.5rem;">
                    <li>Open phpMyAdmin</li>
                    <li>Select <code>hospital_scheduling</code> database</li>
                    <li>Go to SQL tab</li>
                    <li>Copy and paste contents from <code>database_requests_update.sql</code></li>
                    <li>Click "Go"</li>
                </ol>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
