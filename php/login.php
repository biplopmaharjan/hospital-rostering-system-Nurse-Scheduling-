<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

$error = '';
$success = '';

// Handle login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitizeInput($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($email) || empty($password)) {
        $error = 'Please fill in all fields';
    } elseif (!validateEmail($email)) {
        $error = 'Invalid email format';
    } else {
        $conn = getDBConnection();
        
        // Check if user exists and is approved
        $stmt = $conn->prepare("
            SELECT u.id, u.username, u.email, u.password, u.role, u.full_name, 
                   n.id as nurse_id, n.status as nurse_status, n.approved
            FROM users u
            LEFT JOIN nurses n ON u.id = n.user_id
            WHERE u.email = ?
        ");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            
            // Debug: Check if password hash exists
            if (empty($user['password'])) {
                $error = 'User account has no password set. Please contact administrator.';
            } else {
                // Verify password
                if (verifyPassword($password, $user['password'])) {
                    // Check if nurse needs approval
                    if ($user['role'] === 'nurse' && isset($user['approved']) && $user['approved'] != 1) {
                        $error = 'Your account is pending admin approval. Please wait for approval before logging in.';
                    } elseif ($user['role'] === 'nurse' && isset($user['nurse_status']) && $user['nurse_status'] !== 'active') {
                        $error = 'Your account is not active. Please contact administrator.';
                    } else {
                        // Set session variables
                        $_SESSION['user_id'] = $user['id'];
                        $_SESSION['username'] = $user['username'];
                        $_SESSION['email'] = $user['email'];
                        $_SESSION['role'] = $user['role'];
                        $_SESSION['full_name'] = $user['full_name'];
                        
                if ($user['role'] === 'admin') {
                    redirect('admin/dashboard.php');
                } else {
                    redirect('nurse/home.php');
                }
                    }
                } else {
                    $error = 'Invalid email or password';
                }
            }
        } else {
            $error = 'Invalid email or password';
        }
        
        $stmt->close();
        $conn->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Hospital Nurse Scheduling</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="login-page">
        <div class="login-container">
            <div class="login-header">
                <h1>Hospital Nurse Scheduling</h1>
                <p class="login-subtitle">Sign in to your account</p>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>
            
            <form method="POST" action="" id="loginForm">
                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" placeholder="Enter your email" required autocomplete="email" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" placeholder="Enter your password" required autocomplete="current-password">
                </div>
                
                <button type="submit" class="btn btn-primary btn-block">
                    <span id="loginBtnText">Login</span>
                    <span id="loginBtnSpinner" class="spinner hidden"></span>
                </button>
            </form>
            
            <div class="login-footer">
                <p>Don't have an account? <a href="register.php">Register as Nurse</a></p>
            </div>
        </div>
    </div>
    
    <script>
        // Show loading state on form submit
        document.getElementById('loginForm').addEventListener('submit', function() {
            document.getElementById('loginBtnText').classList.add('hidden');
            document.getElementById('loginBtnSpinner').classList.remove('hidden');
            this.querySelector('button[type="submit"]').disabled = true;
        });
    </script>
</body>
</html>

