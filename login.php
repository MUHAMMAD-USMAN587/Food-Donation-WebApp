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
            if (!in_array($userType, ['restaurant', 'ngo', 'admin'])) {
                throw new Exception("Invalid user type");
            }
            
            // Check if user exists
            if ($userType === 'restaurant') {
                $sql = "SELECT id FROM restaurants WHERE email = ?";
            } elseif ($userType === 'ngo') {
                $sql = "SELECT id FROM ngos WHERE email = ?";
            } else { // Admin
                $sql = "SELECT id FROM admins WHERE email = ?";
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
                $resetLink = "http://" . $_SERVER['HTTP_HOST'] . $_SERVER['PHP_SELF'] . "?action=reset&token=$token";
                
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
                } elseif ($userType === 'ngo') {
                    $sql = "UPDATE ngos SET password = ? WHERE email = ?";
                } else { // Admin
                    $sql = "UPDATE admins SET password = ? WHERE email = ?";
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

            // Store form data in session for repopulating
            $_SESSION['form_data'] = [
                'email' => $email,
                'userType' => $userType
            ];

            // Validate user type
            if (!in_array($userType, ['restaurant', 'ngo', 'admin'])) {
                throw new Exception("Invalid user type");
            }

            // Use consistent column names based on signup code
            if ($userType === 'restaurant') {
                $sql = "SELECT id, name, password FROM restaurants WHERE email = ?";
            } elseif ($userType === 'ngo') {
                $sql = "SELECT id, name, password FROM ngos WHERE email = ?";
            } else { // Admin
                $sql = "SELECT id, email AS name, password_hash AS password FROM admins WHERE email = ?";
            }

            $stmt = $conn->prepare($sql);
            if (!$stmt) throw new Exception("Prepare failed: " . $conn->error);
            
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows > 0) {
                $user = $result->fetch_assoc();
                
                if (password_verify($password, $user['password'])) {
                    // Clear form data from session on successful login
                    unset($_SESSION['form_data']);
                    
                    // Store minimal user info in session
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_type'] = $userType;
                    $_SESSION['email'] = $email;
                    $_SESSION['name'] = $user['name'];
                    
                    // Redirect based on user type
                    if ($userType === 'restaurant') {
                        header("Location: resturent dashboard.php");
                    } elseif ($userType === 'ngo') {
                        header("Location: ngo dashboard.php");
                    } else { // Admin
                        header("Location: admindashboard.php");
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

// Get form data for repopulating
$form_data = $_SESSION['form_data'] ?? [];
unset($_SESSION['form_data']);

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

// Create password_resets table if not exists
try {
    $conn = new mysqli($servername, $username, $password, $dbname);
    if ($conn->connect_error) throw new Exception("Connection failed: " . $conn->connect_error);
    
    $sql = "CREATE TABLE IF NOT EXISTS password_resets (
        id INT(11) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        email VARCHAR(255) NOT NULL,
        token VARCHAR(255) NOT NULL,
        expiry DATETIME NOT NULL,
        user_type ENUM('restaurant', 'ngo', 'admin') NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE (email, user_type)
    )";
    
    $conn->query($sql);
    $conn->close();
} catch (Exception $e) {
    // Silently fail - table might already exist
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
        :root {
            --primary: #00C897;
            --primary-dark: #009F7F;
            --secondary: #FF6B6B;
            --admin: #4A6CF7;
            --light: #F8F9FA;
        }

        body {
            padding-top: 80px;
            background: linear-gradient(rgba(0, 0, 0, 0.7), rgba(0, 0, 0, 0.7)),
                        url('https://images.unsplash.com/photo-1504674900247-0877df9cc836?ixlib=rb-1.2.1&auto=format&fit=crop&w=1350&q=80');
            background-size: cover;
            background-attachment: fixed;
            min-height: 100vh;
        }
        
        .navbar {
            padding: 20px 0;
            background: rgba(255, 255, 255, 0.98);
            box-shadow: 0 2px 20px rgba(0, 0, 0, 0.05);
        }

        .navbar.scrolled {
            padding: 12px 0;
            box-shadow: 0 5px 25px rgba(0, 0, 0, 0.1);
        }

        .navbar-brand {
            font-weight: 800;
            font-size: 1.8rem;
            color: var(--primary);
            display: flex;
            align-items: center;
        }

        .navbar-brand img {
            height: 40px;
            margin-right: 10px;
        }

        .nav-link {
            font-weight: 600;
            color: #333;
            padding: 8px 15px;
            margin: 0 5px;
            position: relative;
        }

        .nav-link:before {
            content: '';
            position: absolute;
            width: 0;
            height: 2px;
            bottom: 0;
            left: 0;
            background: var(--primary);
            transition: width 0.3s ease;
        }

        .nav-link:hover, .nav-link.active {
            color: var(--primary);
        }

        .nav-link:hover:before, .nav-link.active:before {
            width: 100%;
        }

        .btn {
            font-weight: 600;
            padding: 12px 28px;
            border-radius: 50px;
            letter-spacing: 0.5px;
        }

        .btn-primary {
            background: var(--primary);
            border: none;
            box-shadow: 0 4px 15px rgba(0, 200, 151, 0.3);
        }

        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0, 200, 151, 0.4);
            background: var(--primary-dark);
        }
        
        .btn-outline-primary {
            color: var(--primary);
            border-color: var(--primary);
        }
        
        .btn-outline-primary:hover {
            background: var(--primary);
            color: white;
        }
        
        .btn-admin {
            background: var(--admin);
            border: none;
            box-shadow: 0 4px 15px rgba(74, 108, 247, 0.3);
        }
        
        .btn-admin:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(74, 108, 247, 0.4);
            background: #3A5AF5;
        }

        .form-container {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            margin: 2rem auto;
            max-width: 600px;
        }

        .form-control {
            border-radius: 10px;
            padding: 15px;
        }

        .form-control:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(0, 200, 151, 0.25);
        }

        .btn-primary {
            padding: 15px 30px;
            border-radius: 10px;
        }

        .input-group-text {
            background: var(--light);
            border: none;
        }

        .footer {
            background: rgba(0, 0, 0, 0.8);
            color: white;
            padding: 4rem 0 2rem;
            margin-top: 4rem;
            position: relative;
        }

        .footer::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 10px;
            background: linear-gradient(to right, var(--primary), var(--admin), var(--secondary));
        }

        .footer-logo {
            font-size: 1.5rem;
            font-weight: 700;
            color: white;
            text-decoration: none;
            margin-bottom: 1rem;
            display: block;
        }

        .footer p {
            color: rgba(255, 255, 255, 0.8);
        }

        .footer-links h4 {
            color: white;
            margin-bottom: 1.5rem;
            font-size: 1.1rem;
        }

        .footer-links ul {
            list-style: none;
            padding: 0;
        }

        .footer-links li {
            margin-bottom: 0.7rem;
        }

        .footer-links a {
            color: rgba(255, 255, 255, 0.7);
            text-decoration: none;
        }

        .footer-links a:hover {
            color: var(--primary);
            padding-left: 5px;
        }

        .social-links {
            margin-top: 1.5rem;
        }

        .social-link {
            color: white;
            background: var(--primary);
            width: 35px;
            height: 35px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-right: 10px;
        }

        .social-link:hover {
            background: var(--secondary);
            transform: translateY(-3px);
        }

        .footer-newsletter input {
            border: none;
            padding: 12px 15px;
            border-radius: 8px 0 0 8px;
            flex: 1;
        }

        .footer-newsletter button {
            background: var(--primary);
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 0 8px 8px 0;
        }

        .footer-newsletter button:hover {
            background: var(--primary-dark);
        }

        .footer-bottom {
            margin-top: 4rem;
            padding-top: 2rem;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            text-align: center;
        }

        .copyright {
            color: rgba(255, 255, 255, 0.6);
            font-size: 0.9rem;
        }
        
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
        
        @keyframes logoPulse {
            0% { transform: scale(0.9); opacity: 1; }
            50% { transform: scale(1.1); opacity: 0.5; }
            100% { transform: scale(0.9); opacity: 1; }
        }

        .logo-mark:hover {
            transform: rotate(15deg) scale(1.1);
        }

        .logo-text::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 100%;
            height: 2px;
            background: linear-gradient(45deg, #00C897, #FF6B6B);
            transform: scaleX(0);
            transition: transform 0.3s ease;
        }

        .navbar-brand:hover .logo-text::after {
            transform: scaleX(1);
        }
        
        .user-type-badge {
            position: absolute;
            top: -10px;
            right: -10px;
            background: var(--admin);
            color: white;
            font-size: 0.7rem;
            padding: 3px 8px;
            border-radius: 20px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);
        }
        
        .admin-notice {
            background: rgba(74, 108, 247, 0.15);
            border-left: 4px solid var(--admin);
            padding: 15px;
            border-radius: 0 8px 8px 0;
            margin-bottom: 20px;
        }

        @media (max-width: 768px) {
            .logo-mark {
                width: 35px;
                height: 35px;
            }
            .logo-text {
                font-size: 1.4rem;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-light fixed-top">
        <div class="container">
            <a class="navbar-brand" href="#" style="display: flex; align-items: center; gap: 12px;">
                <div class="logo-mark" style="
                    width: 40px;
                    height: 40px;
                    background: linear-gradient(45deg, #00C897, #FF6B6B);
                    border-radius: 50%;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    position: relative;
                    transition: transform 0.3s ease;
                ">
                    <i class="fas fa-hands-holding" style="color: white; font-size: 1.4rem;"></i>
                    <div class="pulse-effect" style="
                        position: absolute;
                        width: 100%;
                        height: 100%;
                        border: 2px solid #00C897;
                        border-radius: 50%;
                        animation: logoPulse 2s infinite;
                    "></div>
                </div>
                <span class="logo-text" style="
                    font-family: 'Arial Rounded MT Bold', sans-serif;
                    font-size: 1.6rem;
                    font-weight: 700;
                    background: linear-gradient(45deg, #00C897, #FF6B6B);
                    -webkit-background-clip: text;
                    background-clip: text;
                    color: transparent;
                    letter-spacing: -1px;
                    position: relative;
                    padding-bottom: 5px;
                ">
                    FoodBridge
                </span>
            </a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="home.php">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="about us.php">About Us</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="contact us.php">Contact Us</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link " href="how its work.php">How It Works</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="login.php">Login</a>
                    </li>
                </ul>
                <a href="signup.php" class="btn btn-primary ms-lg-3">Register</a>
            </div>
        </div>
    </nav>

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
                                <option value="admin" <?= isset($_POST['userType']) && $_POST['userType'] === 'admin' ? 'selected' : '' ?>>Admin</option>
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
            <div class="form-container p-4 p-lg-5 position-relative">
                 
                
                <h2 class="text-center mb-4">Welcome Back!</h2>
                
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <?php foreach ($errors as $error): ?>
                            <div><?= htmlspecialchars($error) ?></div>
                        <?php endforeach; ?>
                        <?php if (in_array("Incorrect password", $errors) || in_array("User not found", $errors)): ?>
                            <div class="mt-2">
                                <a href="login.php?action=forgot" class="text-decoration-none">Forgot your password?</a>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
                <?php endif; ?>
                
                <div class="admin-notice mb-4">
                    <i class="fas fa-info-circle me-2"></i>
                     Login enabled! Use your credentials to access the their dashboard.
                </div>

                <form method="POST" class="row g-3">
                    <div class="col-12">
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-user-tie"></i></span>
                            <select class="form-select" name="userType" required>
                                <option value="">Select User Type</option>
                                <option value="restaurant" <?= isset($form_data['userType']) && $form_data['userType'] === 'restaurant' ? 'selected' : '' ?>>Restaurant</option>
                                <option value="ngo" <?= isset($form_data['userType']) && $form_data['userType'] === 'ngo' ? 'selected' : '' ?>>NGO</option>
                                <option value="admin" <?= isset($form_data['userType']) && $form_data['userType'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                            </select>
                        </div>
                    </div>

                    <div class="col-12">
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                            <input type="email" class="form-control" name="email" 
                                placeholder="Email Address" required
                                value="<?= isset($form_data['email']) ? htmlspecialchars($form_data['email']) : '' ?>">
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
                    <div class="col-12 text-center">
                        <a href="login.php?action=forgot" class="text-decoration-none">Forgot Password?</a>
                    </div>

                    <div class="col-12">
                        <button type="submit" class="btn btn-primary w-100">Login</button>
                    </div>
 

                    <div class="col-12 text-center">
                        <p class="mb-0">Don't have an account? <a href="signup.php" class="text-decoration-none">Register Here</a></p>
                    </div>
                </form>
            </div>
        <?php endif; ?>
    </div>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="row footer-content">
                <div class="col-lg-4 mb-5 mb-lg-0">
                    <div class="footer-about">
                        <a href="#" class="footer-logo">Food Bridge</a>
                        <p>Connecting surplus food with hunger since 2020. Our mission is to eliminate food waste and hunger through innovative solutions.</p>
                        <div class="social-links">
                            <a href="#" class="social-link"><i class="fab fa-facebook-f"></i></a>
                            <a href="#" class="social-link"><i class="fab fa-twitter"></i></a>
                            <a href="#" class="social-link"><i class="fab fa-instagram"></i></a>
                            <a href="#" class="social-link"><i class="fab fa-linkedin-in"></i></a>
                        </div>
                    </div>
                </div>
                <div class="col-lg-2 col-md-4 mb-4 mb-md-0">
                    <div class="footer-links">
                        <h4>Quick Links</h4>
                        <ul>
                            <li><a href="home.php">Home</a></li>
                            <li><a href="contact us.php">Contact Us</a></li>
                            <li><a href="about us.php">About Us</a></li>
                            <li><a href="#impact">Impact</a></li>
                            <li><a href="login.php">Login</a></li>
                        </ul>
                    </div>
                </div>
                <div class="col-lg-2 col-md-4 mb-4 mb-md-0">
                    <div class="footer-links">
                        <h4>Resources</h4>
                        <ul>
                            <li><a href="blog.php">Blog</a></li>
                            <li><a href="faq.php">FAQ</a></li>
                            <li><a href="reports.php">Reports</a></li>
                            <li><a href="careers.php">Careers</a></li>
                            <li><a href="privacy.php">Privacy Policy</a></li>
                        </ul>
                    </div>
                </div>
                <div class="col-lg-4 col-md-4">
                    <div class="footer-newsletter">
                        <h4>Newsletter</h4>
                        <p>Subscribe to get updates and food saving tips.</p>
                        <form class="d-flex newsletter-form">
                            <input type="email" placeholder="Your email" required>
                            <button type="submit">Subscribe</button>
                        </form>
                    </div>
                </div>
            </div>
            <div class="footer-bottom">
                <div class="copyright">
                    &copy; <?= date('Y') ?> Food Bridge - University Final Year Project (Feb-Jun 2025). All rights reserved.
                </div>
            </div>
        </div>
    </footer>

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