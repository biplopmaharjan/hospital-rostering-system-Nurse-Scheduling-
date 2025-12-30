<?php
/**
 * Create/Reset Admin User
 * Run this file once to create admin user with correct password hash
 * Access: http://localhost/.../php/create_admin.php
 */

require_once 'config/database.php';

$email = 'admin@hospital.com';
$password = 'admin123';
$username = 'admin';
$full_name = 'System Administrator';

// Hash password
$hashedPassword = password_hash($password, PASSWORD_BCRYPT, ['cost' => 10]);

$conn = getDBConnection();

// Check if admin exists
$stmt = $conn->prepare("SELECT id FROM users WHERE email = ? OR username = ?");
$stmt->bind_param("ss", $email, $username);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    // Update existing admin
    $stmt = $conn->prepare("UPDATE users SET password = ? WHERE email = ? OR username = ?");
    $stmt->bind_param("sss", $hashedPassword, $email, $username);
    
    if ($stmt->execute()) {
        echo "<h2>✅ Admin password updated successfully!</h2>";
        echo "<p><strong>Email:</strong> $email</p>";
        echo "<p><strong>Password:</strong> $password</p>";
        echo "<p><strong>Username:</strong> $username</p>";
        echo "<hr>";
        echo "<p><a href='login.php'>Go to Login Page</a></p>";
    } else {
        echo "<h2>❌ Error updating admin password</h2>";
        echo "<p>" . $conn->error . "</p>";
    }
} else {
    // Create new admin
    $stmt = $conn->prepare("INSERT INTO users (username, email, password, role, full_name) VALUES (?, ?, ?, 'admin', ?)");
    $stmt->bind_param("ssss", $username, $email, $hashedPassword, $full_name);
    
    if ($stmt->execute()) {
        echo "<h2>✅ Admin user created successfully!</h2>";
        echo "<p><strong>Email:</strong> $email</p>";
        echo "<p><strong>Password:</strong> $password</p>";
        echo "<p><strong>Username:</strong> $username</p>";
        echo "<hr>";
        echo "<p><a href='login.php'>Go to Login Page</a></p>";
    } else {
        echo "<h2>❌ Error creating admin user</h2>";
        echo "<p>" . $conn->error . "</p>";
    }
}

$stmt->close();
$conn->close();
?>

