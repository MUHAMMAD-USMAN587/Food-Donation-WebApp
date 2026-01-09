<?php
session_start();

// Database configuration - Update these with your credentials
$servername = "localhost";
$dbname = "foodbridge";
$username = "root";
$password = "";

// Initialize variables
$errors = [];
$success = '';
$formData = [];

try {
    $pdo = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF Protection
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("Security validation failed");
    }

    // Get and sanitize form data
    $formData = [
        'fullName' => trim($_POST['fullName'] ?? ''),
        'email' => trim($_POST['email'] ?? ''),
        'role' => $_POST['userRole'] ?? '',
        'status' => isset($_POST['accountStatus']) ? 1 : 0,
        'permissions' => [
            'manageUsers' => isset($_POST['manageUsers']) ? 1 : 0,
            'manageContent' => isset($_POST['manageContent']) ? 1 : 0,
            'viewReports' => isset($_POST['viewReports']) ? 1 : 0
        ]
    ];

    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirmPassword'] ?? '';

    // Validation
    if (empty($formData['fullName'])) $errors[] = "Full name is required";
    if (empty($formData['email']) || !filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) $errors[] = "Valid email is required";
    if (strlen($password) < 8) $errors[] = "Password must be at least 8 characters";
    if ($password !== $confirmPassword) $errors[] = "Passwords do not match";
    if (!in_array($formData['role'], ['super', 'regular'])) $errors[] = "Invalid admin role";

    // Check email existence
    $stmt = $pdo->prepare("SELECT id FROM admins WHERE email = ?");
    $stmt->execute([$formData['email']]);
    if ($stmt->rowCount() > 0) $errors[] = "Email already exists";

    // Create admin if no errors
    if (empty($errors)) {
        try {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $permissionsJson = json_encode($formData['permissions']);

            $stmt = $pdo->prepare("INSERT INTO admins 
                (full_name, email, password_hash, role, status, permissions, created_at) 
                VALUES (?, ?, ?, ?, ?, ?, NOW())");

            $stmt->execute([
                $formData['fullName'],
                $formData['email'],
                $hashedPassword,
                $formData['role'],
                $formData['status'],
                $permissionsJson
            ]);

            // Clear form data from session after successful submission
            unset($_SESSION['formData']);
            unset($_SESSION['errors']);
            
            $_SESSION['success'] = "Admin created successfully!";
            header("Location: addadmin.php");
            exit();
        } catch(PDOException $e) {
            $errors[] = "Database error: " . $e->getMessage();
        }
    }

    // Preserve form data on error
    if (!empty($errors)) {
        $_SESSION['errors'] = $errors;
        $_SESSION['formData'] = $formData;
        header("Location: addadmin.php");
        exit();
    }
}

// Get messages and form data from session
if (isset($_SESSION['errors'])) {
    $errors = $_SESSION['errors'];
    unset($_SESSION['errors']);
    $formData = $_SESSION['formData'] ?? [];
    unset($_SESSION['formData']);
}

if (isset($_SESSION['success'])) {
    $success = $_SESSION['success'];
    unset($_SESSION['success']);
}

// Generate CSRF token
$csrfToken = bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrfToken;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Admin - FoodShare</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        :root {
            --primary: #4361ee;
            --success: #06d6a0;
            --warning: #ffd166;
            --danger: #ef476f;
            --dark: #212529;
            --light: #f8f9fa;
            --sidebar-bg: #1e2a4a;
            --sidebar-header-bg: #0f1a35;
        }
        
        body {
            background-color: #f5f7fb;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            padding-top: 20px;
        }
        
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(180deg, var(--sidebar-bg), var(--sidebar-header-bg));
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
            border-radius: 15px;
        }
        
        .sidebar .nav-link {
            color: rgba(255,255,255,0.7);
            padding: 12px 20px;
            border-radius: 8px;
            margin: 5px 10px;
            transition: all 0.3s;
        }
        
        .sidebar .nav-link:hover {
            color: white;
            background-color: rgba(255,255,255,0.1);
        }
        
        .sidebar .nav-link.active {
            color: white;
            background-color: var(--primary);
        }
        
        .sidebar .nav-link i {
            width: 24px;
            text-align: center;
            margin-right: 10px;
        }
        
        .card {
            border-radius: 15px;
            border: none;
            box-shadow: 0 4px 20px rgba(0,0,0,0.05);
            margin-bottom: 25px;
            transition: transform 0.3s;
            overflow: hidden;
        }
        
        .card:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 25px rgba(0,0,0,0.1);
        }
        
        .card-header {
            background-color: white;
            border-bottom: 1px solid #eaeaea;
            padding: 20px 25px;
            border-radius: 15px 15px 0 0 !important;
            font-weight: 600;
            color: var(--dark);
        }
        
        .dashboard-header {
            background: linear-gradient(135deg, var(--primary), #3a0ca3);
            color: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 10px 20px rgba(67, 97, 238, 0.2);
        }
        
        .dashboard-header h1 {
            font-weight: 700;
        }
        
        .alert {
            border-radius: 10px;
            padding: 15px 20px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.05);
        }
        
        .admin-form {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
        }
        
        .form-icon {
            font-size: 1.2rem;
            margin-right: 8px;
        }
        
        .page-title {
            position: relative;
            padding-bottom: 15px;
            margin-bottom: 25px;
            color: var(--dark);
            font-weight: 700;
        }
        
        .page-title:after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 60px;
            height: 4px;
            background: var(--primary);
            border-radius: 2px;
        }
        
        .clear-form-btn {
            margin-left: 10px;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 d-md-block sidebar mb-4">
                <div class="position-sticky pt-3">
                    <div class="text-center mb-4 pt-3">
                        <h4 class="text-white"><i class="bi bi-shop me-2"></i>Food Bridge Admin</h4>
                        <hr class="mt-3 bg-light">
                    </div>
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link" href="admindashboard.php">
                                <i class="bi bi-speedometer2 me-2"></i>Dashboard
                            </a>
                        </li>
                         <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle active" href="#" role="button" data-bs-toggle="dropdown">
                                <i class="bi bi-person-gear me-2"></i>User 
                            </a>
                            <ul class="dropdown-menu dropdown-menu-dark">
                                <li><a class="dropdown-item active" href="addadmin.php"><i class="bi bi-shield-plus me-2"></i>Add User</a></li>
                                <li><a class="dropdown-item" href="adddresturent.php"><i class="bi bi-shop me-2"></i>Add Restaurant</a></li>
                                <li><a class="dropdown-item" href="adddngo.php"><i class="bi bi-people me-2"></i>Add NGO</a></li>
                            </ul>
                        </li>
                        <li class="nav-item"><a class="nav-link" href="addresturent.php"><i class="bi bi-shop me-2"></i>Restaurants</a></li>
                        <li class="nav-item"><a class="nav-link" href="addngo.php"><i class="bi bi-people-fill me-2"></i>NGOs</a></li>
                        <li class="nav-item"><a class="nav-link" href="adddonation.php"><i class="bi bi-basket me-2"></i>Donations</a></li>
                            <li class="nav-item"><a class="nav-link" href="manage_messages.php"><i class="bi bi-envelope me-2"></i>Messages</a></li>
                        <li class="nav-item"><a class="nav-link" href="report.php"><i class="bi bi-graph-up me-2"></i>Reports</a></li>
                        <li class="nav-item"><a class="nav-link" href="setting.php"><i class="bi bi-gear me-2"></i>Settings</a></li>
                        <li class="nav-item mt-3"><a class="nav-link text-warning" href="#"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
                    </ul>
                </div>
            </div>

            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <!-- Dashboard Header -->
                <div class="dashboard-header">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <h1><i class="bi bi-shield-plus me-3"></i>Add New Administrator</h1>
                            <p class="mb-0">Create and manage admin accounts for your Food Bridge system</p>
                        </div>
                        <div class="col-md-4 text-md-end">
                            <div class="d-inline-block bg-white text-dark p-2 rounded-pill">
                                <i class="bi bi-calendar-check me-2"></i>
                                <?php echo date('F j, Y'); ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Messages -->
                <?php if (!empty($errors)): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <h5><i class="bi bi-exclamation-triangle me-2"></i>Error</h5>
                    <?php foreach ($errors as $error): ?>
                        <div><?= htmlspecialchars($error) ?></div>
                    <?php endforeach; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>

                <?php if ($success): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <h5><i class="bi bi-check-circle me-2"></i>Success</h5>
                    <?= htmlspecialchars($success) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>

                <!-- Admin Form -->
                <div class="admin-form">
                    <form class="row g-3 needs-validation" method="POST" novalidate autocomplete="off" id="adminForm">
                        <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">

                        <!-- Full Name -->
                        <div class="col-md-6">
                            <label for="fullName" class="form-label">
                                <i class="bi bi-person form-icon"></i>Full Name
                            </label>
                            <input type="text" class="form-control" id="fullName" name="fullName" 
                                   value="<?= htmlspecialchars($formData['fullName'] ?? '') ?>" required autocomplete="off">
                            <div class="invalid-feedback">
                                Please enter admin's full name
                            </div>
                        </div>

                        <!-- Email -->
                        <div class="col-md-6">
                            <label for="email" class="form-label">
                                <i class="bi bi-envelope form-icon"></i>Email Address
                            </label>
                            <input type="email" class="form-control" id="email" name="email"
                                   value="<?= htmlspecialchars($formData['email'] ?? '') ?>" required autocomplete="off">
                            <div class="invalid-feedback">
                                Please enter a valid email address
                            </div>
                        </div>

                        <!-- Password -->
                        <div class="col-md-6">
                            <label for="password" class="form-label">
                                <i class="bi bi-lock form-icon"></i>Password
                            </label>
                            <input type="password" class="form-control" id="password" name="password" required minlength="8" autocomplete="new-password">
                            <div class="invalid-feedback">
                                Password must be at least 8 characters
                            </div>
                        </div>

                        <!-- Confirm Password -->
                        <div class="col-md-6">
                            <label for="confirmPassword" class="form-label">
                                <i class="bi bi-lock-fill form-icon"></i>Confirm Password
                            </label>
                            <input type="password" class="form-control" id="confirmPassword" name="confirmPassword" required autocomplete="new-password">
                            <div class="invalid-feedback">
                                Passwords must match
                            </div>
                        </div>

                        <!-- Role Selection -->
                        <div class="col-md-6">
                            <label for="userRole" class="form-label">
                                <i class="bi bi-person-badge form-icon"></i>Admin Role
                            </label>
                            <select class="form-select" id="userRole" name="userRole" required>
                                <option value="">Select Role...</option>
                                <option value="super" <?= ($formData['role'] ?? '') === 'super' ? 'selected' : '' ?>>Super Admin</option>
                                <option value="regular" <?= ($formData['role'] ?? '') === 'regular' ? 'selected' : '' ?>>Regular Admin</option>
                            </select>
                            <div class="invalid-feedback">
                                Please select admin role
                            </div>
                        </div>

                        <!-- Status Toggle -->
                        <div class="col-md-6">
                            <label class="form-label">
                                <i class="bi bi-toggle-on form-icon"></i>Account Status
                            </label>
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" role="switch" 
                                       id="accountStatus" name="accountStatus" value="1"
                                       <?= ($formData['status'] ?? 1) ? 'checked' : '' ?>>
                                <label class="form-check-label" for="accountStatus">
                                    Active Account
                                </label>
                            </div>
                        </div>

                        <!-- Permissions -->
                        <div class="col-12">
                            <label class="form-label">
                                <i class="bi bi-shield-check form-icon"></i>Permissions
                            </label>
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="manageUsers" 
                                               name="manageUsers" <?= ($formData['permissions']['manageUsers'] ?? 0) ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="manageUsers">
                                            Manage Users
                                        </label>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="manageContent" 
                                               name="manageContent" <?= ($formData['permissions']['manageContent'] ?? 0) ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="manageContent">
                                            Manage Content
                                        </label>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="viewReports" 
                                               name="viewReports" <?= ($formData['permissions']['viewReports'] ?? 0) ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="viewReports">
                                            View Reports
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Submit Button -->
                        <div class="col-12 mt-4">
                            <button class="btn btn-primary px-4" type="submit">
                                <i class="bi bi-person-add me-2"></i>Create Admin
                            </button>
                            <button class="btn btn-outline-secondary clear-form-btn" type="button" id="clearForm">
                                <i class="bi bi-x-circle me-2"></i>Clear Form
                            </button>
                        </div>
                    </form>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        (() => {
            'use strict'
            const forms = document.querySelectorAll('.needs-validation')
            const password = document.getElementById('password')
            const confirmPassword = document.getElementById('confirmPassword')
            const clearBtn = document.getElementById('clearForm')
            const form = document.getElementById('adminForm')

            // Clear form button handler
            clearBtn.addEventListener('click', () => {
                form.reset();
                // Also clear validation states
                form.classList.remove('was-validated');
            });

            Array.from(forms).forEach(form => {
                form.addEventListener('submit', event => {
                    if (!form.checkValidity()) {
                        event.preventDefault()
                        event.stopPropagation()
                    }

                    if (password.value !== confirmPassword.value) {
                        confirmPassword.setCustomValidity('Passwords do not match')
                    } else {
                        confirmPassword.setCustomValidity('')
                    }

                    form.classList.add('was-validated')
                }, false)
            })
            
            // Clear password fields on page load
            window.addEventListener('load', function() {
                document.getElementById('password').value = '';
                document.getElementById('confirmPassword').value = '';
            });
        })()
    </script>
</body>
</html>