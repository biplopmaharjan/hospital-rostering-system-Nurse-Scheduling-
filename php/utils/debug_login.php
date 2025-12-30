<?php
/**
 * Debug Login Issues
 * This script helps identify why login is failing
 */

require_once 'config/database.php';

echo "<h2>Login Debug Information</h2>";
echo "<hr>";

// Test database connection
echo "<h3>1. Database Connection</h3>";
try {
    $conn = getDBConnection();
    echo "✅ Database connection successful<br>";
} catch (Exception $e) {
    echo "❌ Database connection failed: " . $e->getMessage() . "<br>";
    exit;
}

// Check if users table exists
echo "<h3>2. Check Users Table</h3>";
$result = $conn->query("SHOW TABLES LIKE 'users'");
if ($result->num_rows > 0) {
    echo "✅ Users table exists<br>";
} else {
    echo "❌ Users table does NOT exist<br>";
    echo "<p>You need to import the database schema first!</p>";
    exit;
}

// Check for admin user
echo "<h3>3. Check Admin User</h3>";
$result = $conn->query("SELECT id, username, email, role, full_name FROM users WHERE email = 'admin@hospital.com' OR username = 'admin'");
if ($result->num_rows > 0) {
    $user = $result->fetch_assoc();
    echo "✅ Admin user found:<br>";
    echo "<pre>";
    print_r($user);
    echo "</pre>";
    
    // Check password hash
    $result2 = $conn->query("SELECT password FROM users WHERE email = 'admin@hospital.com'");
    $pwd_row = $result2->fetch_assoc();
    $stored_hash = $pwd_row['password'];
    
    echo "<h3>4. Password Hash Check</h3>";
    echo "Stored hash: " . substr($stored_hash, 0, 20) . "...<br>";
    
    // Test password verification
    $test_password = 'admin123';
    if (password_verify($test_password, $stored_hash)) {
        echo "✅ Password 'admin123' matches the stored hash<br>";
    } else {
        echo "❌ Password 'admin123' does NOT match stored hash<br>";
        echo "<p><strong>Solution:</strong> Run <a href='utils/create_admin.php'>utils/create_admin.php</a> to fix the password hash</p>";
    }
    
    // Check if hash looks valid
    if (strlen($stored_hash) < 50 || substr($stored_hash, 0, 4) !== '$2y$' && substr($stored_hash, 0, 4) !== '$2a$') {
        echo "⚠️ Password hash appears to be invalid (should start with \$2y\$ or \$2a\$)<br>";
        echo "<p><strong>Solution:</strong> Run <a href='utils/create_admin.php'>utils/create_admin.php</a> to create proper password hash</p>";
    }
    
} else {
    echo "❌ Admin user NOT found in database<br>";
    echo "<p><strong>Solution:</strong> Run <a href='utils/create_admin.php'>utils/create_admin.php</a> to create admin user</p>";
}

// List all users
echo "<h3>5. All Users in Database</h3>";
$result = $conn->query("SELECT id, username, email, role, full_name FROM users");
if ($result->num_rows > 0) {
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>ID</th><th>Username</th><th>Email</th><th>Role</th><th>Full Name</th></tr>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . $row['username'] . "</td>";
        echo "<td>" . $row['email'] . "</td>";
        echo "<td>" . $row['role'] . "</td>";
        echo "<td>" . $row['full_name'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "❌ No users found in database<br>";
    echo "<p><strong>Solution:</strong> Run <a href='utils/create_admin.php'>utils/create_admin.php</a> to create admin user</p>";
}

$conn->close();

echo "<hr>";
echo "<h3>Next Steps</h3>";
echo "<ol>";
echo "<li>If admin user doesn't exist or password is wrong, run: <a href='utils/create_admin.php'>utils/create_admin.php</a></li>";
echo "<li>Then try logging in again: <a href='login.php'>login.php</a></li>";
echo "</ol>";
?>

