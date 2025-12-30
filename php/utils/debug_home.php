<?php
// Debug version of home page
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Debug Home Page</h1>";

// Test session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
echo "<p>Session started: " . (isset($_SESSION['user_id']) ? 'YES' : 'NO') . "</p>";
echo "<p>User ID: " . (isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 'NOT SET') . "</p>";
echo "<p>Role: " . (isset($_SESSION['role']) ? $_SESSION['role'] : 'NOT SET') . "</p>";

// Test includes
echo "<h2>Testing Includes</h2>";
try {
    require_once 'config/database.php';
    echo "<p>✓ Database config loaded</p>";
} catch (Exception $e) {
    echo "<p>✗ Database config error: " . $e->getMessage() . "</p>";
    die();
}

try {
    require_once 'includes/functions.php';
    echo "<p>✓ Functions loaded</p>";
} catch (Exception $e) {
    echo "<p>✗ Functions error: " . $e->getMessage() . "</p>";
    die();
}

// Test database connection
echo "<h2>Testing Database</h2>";
try {
    $conn = getDBConnection();
    echo "<p>✓ Database connected</p>";
    
    // Test wards query
    $result = $conn->query("SELECT COUNT(*) as count FROM wards");
    if ($result) {
        $row = $result->fetch_assoc();
        echo "<p>✓ Wards table exists: " . $row['count'] . " wards</p>";
    } else {
        echo "<p>✗ Wards query error: " . $conn->error . "</p>";
    }
    
    // Test shifts query
    $result = $conn->query("SELECT COUNT(*) as count FROM shifts");
    if ($result) {
        $row = $result->fetch_assoc();
        echo "<p>✓ Shifts table exists: " . $row['count'] . " shifts</p>";
    } else {
        echo "<p>✗ Shifts query error: " . $conn->error . "</p>";
    }
    
    // Test schedules query
    $result = $conn->query("SELECT COUNT(*) as count FROM schedules");
    if ($result) {
        $row = $result->fetch_assoc();
        echo "<p>✓ Schedules table exists: " . $row['count'] . " schedules</p>";
    } else {
        echo "<p>✗ Schedules query error: " . $conn->error . "</p>";
    }
    
    $conn->close();
} catch (Exception $e) {
    echo "<p>✗ Database error: " . $e->getMessage() . "</p>";
}

// Test isLoggedIn
echo "<h2>Testing Functions</h2>";
if (function_exists('isLoggedIn')) {
    $loggedIn = isLoggedIn();
    echo "<p>isLoggedIn(): " . ($loggedIn ? 'TRUE' : 'FALSE') . "</p>";
} else {
    echo "<p>✗ isLoggedIn() function not found</p>";
}

echo "<h2>If all tests pass, try accessing <a href='home.php'>home.php</a></h2>";
?>

