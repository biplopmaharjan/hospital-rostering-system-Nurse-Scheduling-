<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn() || !isAdmin()) {
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$conn = getDBConnection();
$result = $conn->query("SELECT COUNT(*) as count FROM nurses WHERE approved = 0");
$row = $result->fetch_assoc();
$conn->close();

echo json_encode(['count' => intval($row['count'])]);
?>

