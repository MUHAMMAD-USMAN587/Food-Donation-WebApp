<?php
session_start();

// Database Configuration
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "foodbridge";

// Initialize variables
$errors = [];
$success = '';

// Create password_resets table if not exists
try {
    $conn = new mysqli($servername, $username, $password, $dbname);
    if ($conn->connect_error) throw new Exception("Connection failed: " . $conn->connect_error);
    
    $sql = "CREATE TABLE IF NOT EXISTS password_resets (
        id INT(11) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        email VARCHAR(255) NOT NULL,
        token VARCHAR(255) NOT NULL,
        expiry DATETIME NOT NULL,
        user_type ENUM('restaurant', 'ngo') NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE (email, user_type)
    )";
    
    $conn->query($sql);
    $conn->close();
} catch (Exception $e) {
    // Silently fail - table might already exist
}

// Process login
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    try {
        $conn = new mysqli($servername, $username, $password, $dbname);
        if ($conn->connect_error) throw new Exception("Connection failed: " . $conn->connect_error);

        // Check if it's a forgot password request
        if (isset($_POST['forgot_password'])) {
            $email = $conn->real_escape_string($_POST['email']);
            $userType = $conn->real_escape_string($_POST['userType']);
            
            // Validate user type
            if (!in_array($userType, ['restaurant', 'ngo'])) {
                throw new Exception("Invalid user type");
            }
            
            // Check if user exists
            if ($userType === 'restaurant') {
                $sql = "SELECT id, name FROM restaurants WHERE email = ?";
            } else {
                $sql = "SELECT id, name FROM ngos WHERE email = ?";
            }
            
            $stmt = $conn->prepare($sql);
            if (!$stmt) throw new Exception("Prepare failed: " . $conn->error);
            
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $user = $result->fetch_assoc();
                
                // Generate unique token
                $token = bin2hex(random_bytes(32));
                $expiry = date("Y-m-d H:i:s", time() + 3600); // 1 hour expiration
                
                // Store token in database
                $sql = "INSERT INTO password_resets (email, token, expiry, user_type) 
                        VALUES (?, ?, ?, ?)
                        ON DUPLICATE KEY UPDATE 
                        token = VALUES(token), 
                        expiry = VALUES(expiry)";
                
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("ssss", $email, $token, $expiry, $userType);
                $stmt->execute();
                
                // Create reset link
                $resetLink = "http://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . "/reset-password.php?token=$token";
                
                // In a real application, you would send an email here
                // For this example, we'll just store the link in session
                $_SESSION['reset_link'] = $resetLink;
                $_SESSION['reset_email'] = $email;
                
                $success = "Password reset instructions have been sent to your email.";
                $_SESSION['success'] = $success;
                header("Location: " . $_SERVER['PHP_SELF'] . "?action=forgot");
                exit();
            } else {
                $errors[] = "No account found with that email address";
            }
        }
        // Process password reset
        elseif (isset($_POST['reset_password'])) {
            $token = $conn->real_escape_string($_POST['token']);
            $newPassword = $_POST['password'];
            $confirmPassword = $_POST['confirm_password'];
            
            // Validate passwords
            if ($newPassword !== $confirmPassword) {
                throw new Exception("Passwords do not match");
            }
            
            // Check token validity
            $sql = "SELECT * FROM password_resets 
                    WHERE token = ? AND expiry > NOW()";
            
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("s", $token);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $resetData = $result->fetch_assoc();
                $email = $resetData['email'];
                $userType = $resetData['user_type'];
                
                // Update password
                $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
                
                if ($userType === 'restaurant') {
                    $sql = "UPDATE restaurants SET password = ? WHERE email = ?";
                } else {
                    $sql = "UPDATE ngos SET password = ? WHERE email = ?";
                }
                
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("ss", $hashedPassword, $email);
                $stmt->execute();
                
                // Delete the reset token
                $sql = "DELETE FROM password_resets WHERE token = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("s", $token);
                $stmt->execute();
                
                $success = "Password has been reset successfully!";
                $_SESSION['success'] = $success;
                header("Location: login.php");
                exit();
            } else {
                $errors[] = "Invalid or expired token";
            }
        }
        // Process regular login
        else {
            $email = $conn->real_escape_string($_POST['email']);
            $password = $_POST['password'];
            $userType = $_POST['userType'];

            // Validate user type
            if (!in_array($userType, ['restaurant', 'ngo'])) {
                throw new Exception("Invalid user type");
            }

            // Use consistent column names based on signup code
            if ($userType === 'restaurant') {
                $sql = "SELECT id, name, password FROM restaurants WHERE email = ?";
            } else {
                $sql = "SELECT id, name, password FROM ngos WHERE email = ?";
            }

            $stmt = $conn->prepare($sql);
            if (!$stmt) throw new Exception("Prepare failed: " . $conn->error);
            
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows > 0) {
                $user = $result->fetch_assoc();
                
                if (password_verify($password, $user['password'])) {
                    // Store minimal user info in session
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_type'] = $userType;
                    $_SESSION['email'] = $email;
                    $_SESSION['name'] = $user['name'];
                    
                    // Redirect based on user type
                    if ($userType === 'restaurant') {
                        header("Location: resturent dashboard.php");
                    } else {
                        header("Location: ngo dashboard.php");
                    }
                    exit();
                } else {
                    $errors[] = "Incorrect password";
                }
            } else {
                $errors[] = "User not found";
            }
        }

        $stmt->close();
        $conn->close();
    } catch (Exception $e) {
        $errors[] = "Error: " . $e->getMessage();
    }

    if (!empty($errors)) {
        $_SESSION['errors'] = $errors;
        $redirect = $_SERVER['PHP_SELF'];
        if (isset($_GET['action'])) {
            $redirect .= "?action=" . $_GET['action'];
        }
        header("Location: $redirect");
        exit();
    }
}

// Get messages
if (isset($_SESSION['errors'])) {
    $errors = $_SESSION['errors'];
    unset($_SESSION['errors']);
}

if (isset($_SESSION['success'])) {
    $success = $_SESSION['success'];
    unset($_SESSION['success']);
}

// Check if reset token is valid
$validToken = false;
if (isset($_GET['action']) && $_GET['action'] === 'reset' && isset($_GET['token'])) {
    try {
        $conn = new mysqli($servername, $username, $password, $dbname);
        if ($conn->connect_error) throw new Exception("Connection failed: " . $conn->connect_error);
        
        $token = $conn->real_escape_string($_GET['token']);
        
        $sql = "SELECT * FROM password_resets 
                WHERE token = ? AND expiry > NOW()";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $token);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $validToken = ($result->num_rows > 0);
        
        $stmt->close();
        $conn->close();
    } catch (Exception $e) {
        $errors[] = "Error: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Food Bridge | Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* ... (your existing styles) ... */
        
        .password-toggle {
            cursor: pointer;
            background: var(--light);
            border-left: 0;
            border-radius: 0 10px 10px 0;
        }
        
        .password-toggle:hover {
            background: #e9ecef;
        }
        
        .back-to-login {
            display: inline-block;
            margin-top: 15px;
            color: var(--primary);
            font-weight: 600;
        }
        
        .back-to-login:hover {
            color: var(--primary-dark);
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <!-- ... (your existing navigation) ... -->

    <!-- Main Content -->
    <div class="container">
        <?php if (isset($_GET['action']) && $_GET['action'] === 'reset'): ?>
            <!-- Reset Password Form -->
            <div class="form-container p-4 p-lg-5">
                <h2 class="text-center mb-4">Reset Your Password</h2>
                
                <?php if (!$validToken): ?>
                    <div class="alert alert-danger">
                        <div>Invalid or expired reset token. Please request a new password reset.</div>
                    </div>
                    <div class="text-center mt-4">
                        <a href="login.php?action=forgot" class="btn btn-primary">Request New Reset</a>
                    </div>
                <?php else: ?>
                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger">
                            <?php foreach ($errors as $error): ?>
                                <div><?= htmlspecialchars($error) ?></div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" class="row g-3">
                        <input type="hidden" name="token" value="<?= htmlspecialchars($_GET['token']) ?>">
                        
                        <div class="col-12">
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                <input type="password" class="form-control" name="password" 
                                    placeholder="New Password" id="newPassword" required>
                                <span class="input-group-text password-toggle" onclick="togglePassword('newPassword')">
                                    <i class="fas fa-eye"></i>
                                </span>
                            </div>
                        </div>
                        
                        <div class="col-12">
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                <input type="password" class="form-control" name="confirm_password" 
                                    placeholder="Confirm New Password" id="confirmPassword" required>
                                <span class="input-group-text password-toggle" onclick="togglePassword('confirmPassword')">
                                    <i class="fas fa-eye"></i>
                                </span>
                            </div>
                        </div>
                        
                        <div class="col-12">
                            <button type="submit" name="reset_password" class="btn btn-primary w-100">Reset Password</button>
                        </div>
                        
                        <div class="col-12 text-center">
                            <a href="login.php" class="back-to-login">
                                <i class="fas fa-arrow-left me-1"></i> Back to Login
                            </a>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
            
        <?php elseif (isset($_GET['action']) && $_GET['action'] === 'forgot'): ?>
            <!-- Forgot Password Form -->
            <div class="form-container p-4 p-lg-5">
                <h2 class="text-center mb-4">Reset Your Password</h2>
                <p class="text-center mb-4">Enter your email and we'll send you instructions to reset your password.</p>
                
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <?php foreach ($errors as $error): ?>
                            <div><?= htmlspecialchars($error) ?></div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <div><?= htmlspecialchars($success) ?></div>
                        <?php if (isset($_SESSION['reset_link'])): ?>
                            <div class="mt-3">
                                <strong>Demo Reset Link:</strong>
                                <div class="alert alert-light mt-2">
                                    <a href="<?= htmlspecialchars($_SESSION['reset_link']) ?>" target="_blank">
                                        <?= htmlspecialchars($_SESSION['reset_link']) ?>
                                    </a>
                                </div>
                                <p class="mt-2 mb-0"><small>Note: In a real application, this link would be emailed to the user.</small></p>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST" class="row g-3">
                    <div class="col-12">
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-user-tie"></i></span>
                            <select class="form-select" name="userType" required>
                                <option value="">Select User Type</option>
                                <option value="restaurant" <?= isset($_POST['userType']) && $_POST['userType'] === 'restaurant' ? 'selected' : '' ?>>Restaurant</option>
                                <option value="ngo" <?= isset($_POST['userType']) && $_POST['userType'] === 'ngo' ? 'selected' : '' ?>>NGO</option>
                            </select>
                        </div>
                    </div>

                    <div class="col-12">
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                            <input type="email" class="form-control" name="email" 
                                placeholder="Email Address" required
                                value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>">
                        </div>
                    </div>

                    <div class="col-12">
                        <button type="submit" name="forgot_password" class="btn btn-primary w-100">Send Reset Instructions</button>
                    </div>

                    <div class="col-12 text-center">
                        <a href="login.php" class="back-to-login">
                            <i class="fas fa-arrow-left me-1"></i> Back to Login
                        </a>
                    </div>
                </form>
            </div>
            
        <?php else: ?>
            <!-- Login Form -->
            <div class="form-container p-4 p-lg-5">
                <h2 class="text-center mb-4">Welcome Back!</h2>
                
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <?php foreach ($errors as $error): ?>
                            <div><?= htmlspecialchars($error) ?></div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
                <?php endif; ?>

                <form method="POST" class="row g-3">
                    <div class="col-12">
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-user-tie"></i></span>
                            <select class="form-select" name="userType" required>
                                <option value="">Select User Type</option>
                                <option value="restaurant" <?= isset($_POST['userType']) && $_POST['userType'] === 'restaurant' ? 'selected' : '' ?>>Restaurant</option>
                                <option value="ngo" <?= isset($_POST['userType']) && $_POST['userType'] === 'ngo' ? 'selected' : '' ?>>NGO</option>
                            </select>
                        </div>
                    </div>

                    <div class="col-12">
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                            <input type="email" class="form-control" name="email" 
                                placeholder="Email Address" required
                                value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>">
                        </div>
                    </div>

                    <div class="col-12">
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-lock"></i></span>
                            <input type="password" class="form-control" name="password" 
                                placeholder="Password" id="loginPassword" required>
                            <span class="input-group-text password-toggle" onclick="togglePassword('loginPassword')">
                                <i class="fas fa-eye"></i>
                            </span>
                        </div>
                    </div>

                    <div class="col-12">
                        <button type="submit" class="btn btn-primary w-100">Login</button>
                    </div>

                    <div class="col-12 text-center">
                        <a href="login.php?action=forgot" class="text-decoration-none">Forgot Password?</a>
                    </div>

                    <div class="col-12 text-center">
                        <p class="mb-0">Don't have an account? <a href="signup.php" class="text-decoration-none">Register Here</a></p>
                    </div>
                </form>
            </div>
        <?php endif; ?>
    </div>

    <!-- Footer -->
    <!-- ... (your existing footer) ... -->

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Navbar scroll effect
        window.addEventListener('scroll', function() {
            const navbar = document.querySelector('.navbar');
            if (window.scrollY > 50) {
                navbar.classList.add('scrolled');
            } else {
                navbar.classList.remove('scrolled');
            }
        });
        
        // Toggle password visibility
        function togglePassword(inputId) {
            const passwordInput = document.getElementById(inputId);
            const toggleIcon = passwordInput.nextElementSibling.querySelector('i');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggleIcon.classList.replace('fa-eye', 'fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                toggleIcon.classList.replace('fa-eye-slash', 'fa-eye');
            }
        }
    </script>
</body>
</html>