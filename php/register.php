<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

$error = '';
$success = '';

// Handle registration
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = sanitizeInput($_POST['full_name'] ?? '');
    $employee_id = sanitizeInput($_POST['employee_id'] ?? '');
    $email = sanitizeInput($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $qualifications = sanitizeInput($_POST['qualifications'] ?? '');
    $shift_preferences = $_POST['shift_preferences'] ?? [];
    $availability_days = $_POST['availability_days'] ?? [];
    
    // Validation
    if (empty($full_name) || empty($employee_id) || empty($email) || empty($password)) {
        $error = 'Please fill in all required fields';
    } elseif (!validateEmail($email)) {
        $error = 'Invalid email format';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match';
    } else {
        $conn = getDBConnection();
        
        // Check if email or employee ID already exists
        $stmt = $conn->prepare("
            SELECT id FROM users WHERE email = ? 
            UNION 
            SELECT user_id FROM nurses WHERE employee_number = ?
        ");
        $stmt->bind_param("ss", $email, $employee_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $error = 'Email or Employee ID already exists';
        } else {
            // Generate username from email
            $username = explode('@', $email)[0];
            $hashedPassword = hashPassword($password);
            
            // Start transaction
            $conn->begin_transaction();
            
            try {
                // Insert into users table
                $stmt = $conn->prepare("
                    INSERT INTO users (username, email, password, role, full_name) 
                    VALUES (?, ?, ?, 'nurse', ?)
                ");
                $stmt->bind_param("ssss", $username, $email, $hashedPassword, $full_name);
                $stmt->execute();
                $user_id = $conn->insert_id;
                
                // Insert into nurses table (pending approval)
                $stmt = $conn->prepare("
                    INSERT INTO nurses (user_id, employee_number, qualifications, approved) 
                    VALUES (?, ?, ?, 0)
                ");
                $stmt->bind_param("iss", $user_id, $employee_id, $qualifications);
                $stmt->execute();
                $nurse_id = $conn->insert_id;
                
                // Insert shift preferences
                if (!empty($shift_preferences)) {
                    $stmt = $conn->prepare("
                        INSERT INTO nurse_shift_preferences (nurse_id, shift_id) 
                        VALUES (?, ?)
                    ");
                    foreach ($shift_preferences as $shift_id) {
                        $stmt->bind_param("ii", $nurse_id, $shift_id);
                        $stmt->execute();
                    }
                }
                
                // Insert availability (using day_of_week for general availability preferences)
                // Note: date is NULL for day_of_week preferences, specific dates can be added later
                if (!empty($availability_days)) {
                    $stmt = $conn->prepare("
                        INSERT INTO availability (nurse_id, day_of_week, available, date) 
                        VALUES (?, ?, 1, NULL)
                    ");
                    foreach ($availability_days as $day) {
                        try {
                            $stmt->bind_param("is", $nurse_id, $day);
                            $stmt->execute();
                        } catch (Exception $e) {
                            // If date column is still NOT NULL, skip availability for now
                            // This won't break registration, availability can be set later
                            error_log("Availability insert failed: " . $e->getMessage());
                        }
                    }
                }
                
                // Commit transaction
                $conn->commit();
                $success = 'Registration successful! Your account is pending admin approval. You will be able to login once approved.';
                
                // Clear form
                $_POST = [];
            } catch (Exception $e) {
                $conn->rollback();
                $error = 'Registration failed: ' . $e->getMessage();
            }
        }
        
        $stmt->close();
        $conn->close();
    }
}

// Get shifts for preferences
$conn = getDBConnection();
$shifts_result = $conn->query("SELECT id, name FROM shifts ORDER BY id");
$shifts = [];
while ($row = $shifts_result->fetch_assoc()) {
    $shifts[] = $row;
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Hospital Nurse Scheduling</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="register-page">
        <div class="register-container">
            <div class="register-header">
                <h1>Nurse Registration</h1>
                <p class="register-subtitle">Create your account (Admin approval required)</p>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>
            
            <form method="POST" action="" id="registerForm">
                <div class="form-section">
                    <h3>Personal Information</h3>
                    
                    <div class="form-group">
                        <label for="full_name">Full Name <span class="required">*</span></label>
                        <input type="text" id="full_name" name="full_name" required value="<?php echo htmlspecialchars($_POST['full_name'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="employee_id">Employee ID <span class="required">*</span></label>
                        <input type="text" id="employee_id" name="employee_id" required value="<?php echo htmlspecialchars($_POST['employee_id'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email Address <span class="required">*</span></label>
                        <input type="email" id="email" name="email" required autocomplete="email" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="password">Password <span class="required">*</span></label>
                            <input type="password" id="password" name="password" required minlength="6" autocomplete="new-password">
                            <small>Minimum 6 characters</small>
                        </div>
                        
                        <div class="form-group">
                            <label for="confirm_password">Confirm Password <span class="required">*</span></label>
                            <input type="password" id="confirm_password" name="confirm_password" required minlength="6" autocomplete="new-password">
                        </div>
                    </div>
                </div>
                
                <div class="form-section">
                    <h3>Qualifications</h3>
                    
                    <div class="form-group">
                        <label for="qualifications">Qualifications & Certifications</label>
                        <textarea id="qualifications" name="qualifications" rows="4" placeholder="e.g., RN, BSN, Critical Care Certification, etc."><?php echo htmlspecialchars($_POST['qualifications'] ?? ''); ?></textarea>
                    </div>
                </div>
                
                <div class="form-section">
                    <h3>Shift Preferences</h3>
                    <p class="section-description">Select your preferred shift types</p>
                    
                    <div class="checkbox-group">
                        <?php foreach ($shifts as $shift): ?>
                            <div class="checkbox-item">
                                <input type="checkbox" id="shift_<?php echo $shift['id']; ?>" name="shift_preferences[]" value="<?php echo $shift['id']; ?>">
                                <label for="shift_<?php echo $shift['id']; ?>"><?php echo htmlspecialchars($shift['name']); ?></label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                
                <div class="form-section">
                    <h3>Availability</h3>
                    <p class="section-description">Select days you are available to work</p>
                    
                    <div class="checkbox-group">
                        <div class="checkbox-item">
                            <input type="checkbox" id="day_monday" name="availability_days[]" value="Monday">
                            <label for="day_monday">Monday</label>
                        </div>
                        <div class="checkbox-item">
                            <input type="checkbox" id="day_tuesday" name="availability_days[]" value="Tuesday">
                            <label for="day_tuesday">Tuesday</label>
                        </div>
                        <div class="checkbox-item">
                            <input type="checkbox" id="day_wednesday" name="availability_days[]" value="Wednesday">
                            <label for="day_wednesday">Wednesday</label>
                        </div>
                        <div class="checkbox-item">
                            <input type="checkbox" id="day_thursday" name="availability_days[]" value="Thursday">
                            <label for="day_thursday">Thursday</label>
                        </div>
                        <div class="checkbox-item">
                            <input type="checkbox" id="day_friday" name="availability_days[]" value="Friday">
                            <label for="day_friday">Friday</label>
                        </div>
                        <div class="checkbox-item">
                            <input type="checkbox" id="day_saturday" name="availability_days[]" value="Saturday">
                            <label for="day_saturday">Saturday</label>
                        </div>
                        <div class="checkbox-item">
                            <input type="checkbox" id="day_sunday" name="availability_days[]" value="Sunday">
                            <label for="day_sunday">Sunday</label>
                        </div>
                    </div>
                </div>
                
                <div class="form-note">
                    <p><strong>Note:</strong> Your registration requires admin approval before you can login. You will be notified once your account is approved.</p>
                </div>
                
                <button type="submit" class="btn btn-primary btn-block">
                    <span id="registerBtnText">Register</span>
                    <span id="registerBtnSpinner" class="spinner hidden"></span>
                </button>
            </form>
            
            <div class="register-footer">
                <p>Already have an account? <a href="login.php">Login here</a></p>
            </div>
        </div>
    </div>
    
    <script>
        // Password match validation
        document.getElementById('confirm_password').addEventListener('input', function() {
            const password = document.getElementById('password').value;
            const confirmPassword = this.value;
            
            if (password !== confirmPassword) {
                this.setCustomValidity('Passwords do not match');
            } else {
                this.setCustomValidity('');
            }
        });
        
        // Show loading state on form submit
        document.getElementById('registerForm').addEventListener('submit', function() {
            document.getElementById('registerBtnText').classList.add('hidden');
            document.getElementById('registerBtnSpinner').classList.remove('hidden');
            this.querySelector('button[type="submit"]').disabled = true;
        });
    </script>
</body>
</html>

