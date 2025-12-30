<?php
// Test file to debug home page issues
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "Testing home page...<br>";

// Test session
session_start();
echo "Session started<br>";
echo "Session ID: " . session_id() . "<br>";

// Test database
require_once 'config/database.php';
echo "Database config loaded<br>";

$conn = getDBConnection();
echo "Database connected<br>";

// Test wards query
$result = $conn->query("SELECT COUNT(*) as count FROM wards");
if ($result) {
    $row = $result->fetch_assoc();
    echo "Wards count: " . $row['count'] . "<br>";
} else {
    echo "Error: " . $conn->error . "<br>";
}

// Test shifts query
$result = $conn->query("SELECT COUNT(*) as count FROM shifts");
if ($result) {
    $row = $result->fetch_assoc();
    echo "Shifts count: " . $row['count'] . "<br>";
} else {
    echo "Error: " . $conn->error . "<br>";
}

// Test schedules query
$result = $conn->query("SELECT COUNT(*) as count FROM schedules");
if ($result) {
    $row = $result->fetch_assoc();
    echo "Schedules count: " . $row['count'] . "<br>";
} else {
    echo "Error: " . $conn->error . "<br>";
}

// Test session variables
echo "<br>Session variables:<br>";
echo "user_id: " . (isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 'NOT SET') . "<br>";
echo "role: " . (isset($_SESSION['role']) ? $_SESSION['role'] : 'NOT SET') . "<br>";
echo "full_name: " . (isset($_SESSION['full_name']) ? $_SESSION['full_name'] : 'NOT SET') . "<br>";

$conn->close();
echo "<br>All tests completed!";
?>

