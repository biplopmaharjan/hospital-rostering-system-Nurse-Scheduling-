<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isLoggedIn() || !isAdmin()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

header('Content-Type: application/json');

$nurse_id = intval($_GET['nurse_id'] ?? 0);
$type = $_GET['type'] ?? '';

if (!$nurse_id || !$type) {
    echo json_encode(['error' => 'Invalid parameters']);
    exit;
}

$conn = getDBConnection();

switch ($type) {
    case 'shift_preferences':
        $result = $conn->query("SELECT shift_id FROM nurse_shift_preferences WHERE nurse_id = $nurse_id");
        $preferences = [];
        while ($row = $result->fetch_assoc()) {
            $preferences[] = intval($row['shift_id']);
        }
        echo json_encode(['preferences' => $preferences]);
        break;
        
    case 'ward_assignments':
        // Check if table exists
        $tableCheck = $conn->query("SHOW TABLES LIKE 'nurse_ward_assignments'");
        if ($tableCheck && $tableCheck->num_rows > 0) {
            $result = $conn->query("SELECT ward_id FROM nurse_ward_assignments WHERE nurse_id = $nurse_id");
            $assignments = [];
            if ($result) {
                while ($row = $result->fetch_assoc()) {
                    $assignments[] = intval($row['ward_id']);
                }
            }
            echo json_encode(['assignments' => $assignments]);
        } else {
            echo json_encode(['assignments' => []]);
        }
        break;
        
    case 'availability':
        $result = $conn->query("SELECT day_of_week FROM availability WHERE nurse_id = $nurse_id AND day_of_week IS NOT NULL");
        $days = [];
        while ($row = $result->fetch_assoc()) {
            $days[] = $row['day_of_week'];
        }
        echo json_encode(['days' => $days]);
        break;
        
    default:
        echo json_encode(['error' => 'Invalid type']);
}

$conn->close();
?>
