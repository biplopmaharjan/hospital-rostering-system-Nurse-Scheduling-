<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn() || getUserRole() !== 'nurse') {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

$target_nurse_id = intval($_GET['nurse_id'] ?? 0);
$schedule_id = intval($_GET['schedule_id'] ?? 0); // The shift being swapped

if ($target_nurse_id <= 0) {
    echo json_encode(['success' => false, 'error' => 'Invalid nurse ID']);
    exit;
}

$conn = getDBConnection();

// Get the shift being swapped to check for conflicts
$swapShift = null;
if ($schedule_id > 0) {
    $shiftResult = $conn->query("
        SELECT date, shift_id, ward_id 
        FROM schedules 
        WHERE id = $schedule_id
    ");
    if ($shiftResult && $shiftResult->num_rows > 0) {
        $swapShift = $shiftResult->fetch_assoc();
    }
}

// Get target nurse's available shifts
$shifts = [];
$query = "
    SELECT s.*, 
           w.name as ward_name,
           sh.name as shift_name,
           sh.start_time,
           sh.end_time
    FROM schedules s
    JOIN wards w ON s.ward_id = w.id
    JOIN shifts sh ON s.shift_id = sh.id
    WHERE s.nurse_id = $target_nurse_id
    AND s.date >= CURDATE()
    AND (s.status IS NULL OR s.status != 'cancelled')
";

// Exclude the swap shift date if provided (can't swap same day)
if ($swapShift) {
    $query .= " AND s.date != '" . $conn->real_escape_string($swapShift['date']) . "'";
}

$query .= " ORDER BY s.date, sh.start_time LIMIT 30";

$result = $conn->query($query);

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $shifts[] = [
            'id' => $row['id'],
            'date' => $row['date'],
            'date_formatted' => date('M d, Y', strtotime($row['date'])),
            'ward_name' => $row['ward_name'],
            'shift_name' => $row['shift_name'],
            'time' => date('g:i A', strtotime($row['start_time'])) . ' - ' . date('g:i A', strtotime($row['end_time']))
        ];
    }
}

$conn->close();

echo json_encode([
    'success' => true,
    'shifts' => $shifts
]);
?>

