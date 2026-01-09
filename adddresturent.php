<?php
session_start();

// Database Configuration
$servername = "localhost";
$dbname = "foodbridge";
$username = "root";
$password = "";
$upload_dir = "uploads/restaurants/";

// Initialize variables
$errors = [];
$success = '';
$formData = [];
$isEdit = false;
$editId = null;

try {
    $pdo = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Create restaurants table with approval columns
    $pdo->exec("CREATE TABLE IF NOT EXISTS restaurants (
        id INT PRIMARY KEY AUTO_INCREMENT,
        name VARCHAR(255) NOT NULL,
        contact VARCHAR(20) NOT NULL,
        owner_name VARCHAR(255) NOT NULL,
        owner_contact VARCHAR(20) NOT NULL,
        opening_hours VARCHAR(50) NOT NULL,
        email VARCHAR(255) NOT NULL UNIQUE,
        website VARCHAR(255),
        cuisine_types JSON NOT NULL,
        address TEXT NOT NULL,
        description TEXT,
        password VARCHAR(255) NOT NULL,
        status ENUM('Active','Inactive') DEFAULT 'Active',
        images JSON,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        approved TINYINT(1) DEFAULT 0,  -- 0: Pending, 1: Approved
        added_by ENUM('admin','user') DEFAULT 'admin'
    )");
} catch(PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Handle Approval Action
if (isset($_GET['approve'])) {
    $approveId = (int)$_GET['approve'];
    try {
        $stmt = $pdo->prepare("UPDATE restaurants SET approved = 1, status = 'Active' WHERE id = ?");
        $stmt->execute([$approveId]);
        $_SESSION['success'] = "Restaurant approved successfully!";
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    } catch(PDOException $e) {
        $errors['general'] = "Error approving restaurant: " . $e->getMessage();
    }
}

// Handle Edit Mode
if (isset($_GET['edit'])) {
    $isEdit = true;
    $editId = (int)$_GET['edit'];
    
    try {
        $stmt = $pdo->prepare("SELECT * FROM restaurants WHERE id = ?");
        $stmt->execute([$editId]);
        $restaurant = $stmt->fetch();
        
        if ($restaurant) {
            $formData = [
                'name' => $restaurant['name'],
                'contact' => $restaurant['contact'],
                'owner_name' => $restaurant['owner_name'],
                'owner_contact' => $restaurant['owner_contact'],
                'opening_hours' => $restaurant['opening_hours'],
                'email' => $restaurant['email'],
                'website' => $restaurant['website'],
                'cuisine' => json_decode($restaurant['cuisine_types']),
                'address' => $restaurant['address'],
                'description' => $restaurant['description'],
                'status' => $restaurant['status'] === 'Active' ? 1 : 0,
                'images' => json_decode($restaurant['images']),
                'approved' => $restaurant['approved']
            ];
        }
    } catch(PDOException $e) {
        $errors['general'] = "Error fetching restaurant data: " . $e->getMessage();
    }
}

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF Protection
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("Security validation failed");
    }

    // Get form data
    $formData = [
        'name' => trim($_POST['name'] ?? ''),
        'contact' => trim($_POST['contact'] ?? ''),
        'owner_name' => trim($_POST['owner_name'] ?? ''),
        'owner_contact' => trim($_POST['owner_contact'] ?? ''),
        'opening_hours' => trim($_POST['opening_hours'] ?? ''),
        'email' => trim($_POST['email'] ?? ''),
        'website' => trim($_POST['website'] ?? ''),
        'cuisine' => $_POST['cuisine'] ?? [],
        'address' => trim($_POST['address'] ?? ''),
        'description' => trim($_POST['description'] ?? ''),
        'status' => isset($_POST['status']) ? 1 : 0,
        'password' => $_POST['password'] ?? '',
        'confirm_password' => $_POST['confirm_password'] ?? '',
        'approved' => $isEdit ? ($formData['approved'] ?? 0) : 1 // Auto-approve admin submissions
    ];

    // Validation (same as before)
    $errors = [];
    if (empty($formData['name'])) $errors['name'] = "Restaurant name is required";
    if (empty($formData['contact'])) $errors['contact'] = "Contact number is required";
    if (empty($formData['owner_name'])) $errors['owner_name'] = "Owner name is required";
    if (empty($formData['owner_contact'])) $errors['owner_contact'] = "Owner contact is required";
    if (empty($formData['opening_hours'])) $errors['opening_hours'] = "Opening hours are required";
    if (!filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) $errors['email'] = "Invalid email format";
    if (empty($formData['cuisine'])) $errors['cuisine'] = "At least one cuisine type must be selected";
    if (empty($formData['address'])) $errors['address'] = "Address is required";

    // Password validation (same as before)
    if (!$isEdit && empty($formData['password'])) {
        $errors['password'] = "Password is required";
    }
    if (!$isEdit && $formData['password'] !== $formData['confirm_password']) {
        $errors['confirm_password'] = "Passwords do not match";
    }
    if ($isEdit && !empty($formData['password']) && $formData['password'] !== $formData['confirm_password']) {
        $errors['confirm_password'] = "Passwords do not match";
    }

    // Handle password hashing (same as before)
    $passwordHash = '';
    if (!empty($formData['password'])) {
        $passwordHash = password_hash($formData['password'], PASSWORD_DEFAULT);
    } elseif ($isEdit) {
        $stmt = $pdo->prepare("SELECT password FROM restaurants WHERE id = ?");
        $stmt->execute([$editId]);
        $passwordHash = $stmt->fetchColumn();
    }

    // Handle image uploads (same as before)
    $uploadedFiles = [];
    if ($isEdit && $editId) {
        $stmt = $pdo->prepare("SELECT images FROM restaurants WHERE id = ?");
        $stmt->execute([$editId]);
        $uploadedFiles = json_decode($stmt->fetchColumn(), true) ?? [];
    }

    if (!empty($_FILES['images']['name'][0])) {
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }

        foreach ($_FILES['images']['tmp_name'] as $key => $tmpName) {
            if ($_FILES['images']['error'][$key] === UPLOAD_ERR_OK) {
                $fileName = uniqid() . '_' . basename($_FILES['images']['name'][$key]);
                $targetPath = $upload_dir . $fileName;
                $fileType = strtolower(pathinfo($targetPath, PATHINFO_EXTENSION));
                
                if (in_array($fileType, ['jpg', 'jpeg', 'png', 'gif'])) {
                    if (move_uploaded_file($tmpName, $targetPath)) {
                        $uploadedFiles[] = $targetPath;
                    }
                }
            }
        }
    }

    // Database operation
    if (empty($errors)) {
        try {
            if ($isEdit && $editId) {
                $stmt = $pdo->prepare("UPDATE restaurants SET 
                    name=?, contact=?, owner_name=?, owner_contact=?, opening_hours=?, 
                    email=?, website=?, cuisine_types=?, address=?, description=?, 
                    status=?, images=?, password=?, approved=? WHERE id=?");
                
                $stmt->execute([
                    $formData['name'],
                    $formData['contact'],
                    $formData['owner_name'],
                    $formData['owner_contact'],
                    $formData['opening_hours'],
                    $formData['email'],
                    $formData['website'],
                    json_encode($formData['cuisine']),
                    $formData['address'],
                    $formData['description'],
                    $formData['status'] ? 'Active' : 'Inactive',
                    json_encode($uploadedFiles),
                    $passwordHash,
                    $formData['approved'],
                    $editId
                ]);
                $success = "Restaurant updated successfully!";
            } else {
                $stmt = $pdo->prepare("INSERT INTO restaurants 
                    (name, contact, owner_name, owner_contact, opening_hours, email, 
                    website, cuisine_types, address, description, status, images, password, approved, added_by) 
                    VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,'admin')");
                
                $stmt->execute([
                    $formData['name'],
                    $formData['contact'],
                    $formData['owner_name'],
                    $formData['owner_contact'],
                    $formData['opening_hours'],
                    $formData['email'],
                    $formData['website'],
                    json_encode($formData['cuisine']),
                    $formData['address'],
                    $formData['description'],
                    $formData['status'] ? 'Active' : 'Inactive',
                    json_encode($uploadedFiles),
                    $passwordHash,
                    $formData['approved']
                ]);
                $success = "Restaurant added successfully!";
                
                // Clear form data after successful registration
                $formData = [
                    'name' => '',
                    'contact' => '',
                    'owner_name' => '',
                    'owner_contact' => '',
                    'opening_hours' => '',
                    'email' => '',
                    'website' => '',
                    'cuisine' => [],
                    'address' => '',
                    'description' => '',
                    'status' => 1
                ];
            }

            $_SESSION['success'] = $success;
            header("Location: " . $_SERVER['PHP_SELF'] . ($isEdit ? "?edit=$editId" : ""));
            exit();
        } catch(PDOException $e) {
            $errors['general'] = "Database error: " . $e->getMessage();
        }
    }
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
    <title><?= $isEdit ? 'Edit' : 'Add' ?> Restaurant - FoodShare</title>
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
        
        .image-preview { 
            max-width: 200px; 
            margin: 5px; 
            border: 2px solid #ddd; 
            border-radius: 8px;
        }
        
        .scrollable-checkbox { 
            max-height: 150px; 
            overflow-y: auto; 
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 10px;
        }
        
        .required:after { 
            content:" *"; 
            color: var(--danger); 
        }
        
        .approval-badge {
            position: absolute;
            top: 15px;
            right: 15px;
            font-size: 0.8rem;
            padding: 8px 15px;
            border-radius: 20px;
            font-weight: 500;
        }
        
        .pending-badge {
            background-color: var(--warning);
            color: #212529;
        }
        
        .approved-badge {
            background-color: var(--success);
            color: white;
        }
        
        .approval-section {
            background-color: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin-top: 20px;
            border-left: 4px solid var(--primary);
        }
        
        .form-section {
            background-color: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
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
        
        .form-icon {
            font-size: 1.2rem;
            margin-right: 8px;
            color: var(--primary);
        }
        
        /* New styles for better form appearance */
        .form-label {
            font-weight: 500;
            color: #495057;
            margin-bottom: 8px;
        }
        
        .form-control, .form-select {
            border-radius: 8px;
            padding: 10px 15px;
            border: 1px solid #ced4da;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: #4361ee;
            box-shadow: 0 0 0 0.25rem rgba(67, 97, 238, 0.25);
        }
        
        .btn-primary {
            background-color: var(--primary);
            border-color: var(--primary);
            border-radius: 8px;
            padding: 10px 25px;
            font-weight: 500;
            transition: all 0.3s;
        }
        
        .btn-primary:hover {
            background-color: #3a0ca3;
            border-color: #3a0ca3;
            transform: translateY(-2px);
        }
        
        .file-upload-box {
            border: 2px dashed #dee2e6;
            border-radius: 10px;
            padding: 20px;
            text-align: center;
            background-color: #f8f9fa;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .file-upload-box:hover {
            border-color: var(--primary);
            background-color: rgba(67, 97, 238, 0.05);
        }
        
        .file-upload-icon {
            font-size: 2rem;
            color: #4361ee;
            margin-bottom: 10px;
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
                                <li><a class="dropdown-item" href="addadmin.php"><i class="bi bi-shield-plus me-2"></i>Add User</a></li>
                                <li><a class="dropdown-item active" href="adddresturent.php"><i class="bi bi-shop me-2"></i>Add Restaurant</a></li>
                                <li><a class="dropdown-item" href="adddngo.php"><i class="bi bi-people me-2"></i>Add NGO</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="users.php"><i class="bi bi-list-ul me-2"></i>View All Users</a></li>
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
                            <h1><i class="bi bi-shop me-3"></i><?= $isEdit ? 'Edit Restaurant' : 'Add New Restaurant' ?></h1>
                            <p class="mb-0"><?= $isEdit ? 'Update restaurant details' : 'Register new restaurants in your system' ?></p>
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
                <?php if (!empty($errors['general'])): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <h5><i class="bi bi-exclamation-triangle me-2"></i>Error</h5>
                    <?= htmlspecialchars($errors['general']) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>

                <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <h5><i class="bi bi-check-circle me-2"></i>Success</h5>
                    <?= htmlspecialchars($_SESSION['success']) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php unset($_SESSION['success']); ?>
                <?php endif; ?>

                <!-- Restaurant Form -->
                <div class="form-section">
                    <div class="card shadow position-relative">
                        <!-- Approval Badge -->
                        <?php if ($isEdit && isset($formData['approved'])): ?>
                            <span class="approval-badge <?= $formData['approved'] ? 'approved-badge' : 'pending-badge' ?>">
                                <i class="bi bi-<?= $formData['approved'] ? 'check-circle' : 'clock' ?> me-1"></i>
                                <?= $formData['approved'] ? 'Approved' : 'Pending Approval' ?>
                            </span>
                        <?php endif; ?>
                        
                        <div class="card-header">
                            <h3 class="mb-0"><i class="bi bi-shop me-2"></i>Restaurant Information</h3>
                        </div>
                        
                        <div class="card-body">
                            <form method="POST" enctype="multipart/form-data" autocomplete="off">
                                <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">

                                <!-- Basic Information -->
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label required">
                                            <i class="bi bi-shop form-icon"></i>Restaurant Name
                                        </label>
                                        <input type="text" name="name" class="form-control <?= isset($errors['name']) ? 'is-invalid' : '' ?>" 
                                               value="<?= htmlspecialchars($formData['name'] ?? '') ?>" required>
                                        <?php if (isset($errors['name'])): ?>
                                            <div class="invalid-feedback"><?= $errors['name'] ?></div>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="col-md-6">
                                        <label class="form-label required">
                                            <i class="bi bi-telephone form-icon"></i>Contact Number
                                        </label>
                                        <input type="tel" name="contact" class="form-control <?= isset($errors['contact']) ? 'is-invalid' : '' ?>" 
                                               pattern="[0-9]{10}" value="<?= htmlspecialchars($formData['contact'] ?? '') ?>" required>
                                        <?php if (isset($errors['contact'])): ?>
                                            <div class="invalid-feedback"><?= $errors['contact'] ?></div>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <!-- Owner Information -->
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label required">
                                            <i class="bi bi-person-badge form-icon"></i>Owner Name
                                        </label>
                                        <input type="text" name="owner_name" class="form-control <?= isset($errors['owner_name']) ? 'is-invalid' : '' ?>" 
                                               value="<?= htmlspecialchars($formData['owner_name'] ?? '') ?>" required>
                                        <?php if (isset($errors['owner_name'])): ?>
                                            <div class="invalid-feedback"><?= $errors['owner_name'] ?></div>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="col-md-6">
                                        <label class="form-label required">
                                            <i class="bi bi-phone form-icon"></i>Owner Contact
                                        </label>
                                        <input type="tel" name="owner_contact" class="form-control <?= isset($errors['owner_contact']) ? 'is-invalid' : '' ?>" 
                                               pattern="[0-9]{10}" value="<?= htmlspecialchars($formData['owner_contact'] ?? '') ?>" required>
                                        <?php if (isset($errors['owner_contact'])): ?>
                                            <div class="invalid-feedback"><?= $errors['owner_contact'] ?></div>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <!-- Hours & Contact -->
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label required">
                                            <i class="bi bi-clock form-icon"></i>Opening Hours
                                        </label>
                                        <input type="text" name="opening_hours" class="form-control <?= isset($errors['opening_hours']) ? 'is-invalid' : '' ?>" 
                                               placeholder="9:00 AM - 10:00 PM" value="<?= htmlspecialchars($formData['opening_hours'] ?? '') ?>" required>
                                        <?php if (isset($errors['opening_hours'])): ?>
                                            <div class="invalid-feedback"><?= $errors['opening_hours'] ?></div>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="col-md-6">
                                        <label class="form-label required">
                                            <i class="bi bi-envelope form-icon"></i>Email Address
                                        </label>
                                        <input type="email" name="email" class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>" 
                                               value="<?= htmlspecialchars($formData['email'] ?? '') ?>" <?= !$isEdit ? 'required' : '' ?>>
                                        <?php if (isset($errors['email'])): ?>
                                            <div class="invalid-feedback"><?= $errors['email'] ?></div>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <!-- Password Fields -->
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label <?= !$isEdit ? 'required' : '' ?>">
                                            <i class="bi bi-lock form-icon"></i>Password
                                        </label>
                                        <input type="password" name="password" class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>" 
                                               autocomplete="new-password" <?= !$isEdit ? 'required' : '' ?>>
                                        <?php if (isset($errors['password'])): ?>
                                            <div class="invalid-feedback"><?= $errors['password'] ?></div>
                                        <?php endif; ?>
                                        <?php if ($isEdit): ?>
                                            <small class="text-muted">Leave blank to keep current password</small>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="col-md-6">
                                        <label class="form-label <?= !$isEdit ? 'required' : '' ?>">
                                            <i class="bi bi-lock-fill form-icon"></i>Confirm Password
                                        </label>
                                        <input type="password" name="confirm_password" class="form-control <?= isset($errors['confirm_password']) ? 'is-invalid' : '' ?>" 
                                               autocomplete="new-password" <?= !$isEdit ? 'required' : '' ?>>
                                        <?php if (isset($errors['confirm_password'])): ?>
                                            <div class="invalid-feedback"><?= $errors['confirm_password'] ?></div>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <!-- Cuisine Types -->
                                <div class="mb-4">
                                    <label class="form-label required">
                                        <i class="bi bi-egg-fried form-icon"></i>Cuisine Types
                                    </label>
                                    <div class="scrollable-checkbox">
                                        <?php $cuisines = ['Indian', 'Chinese', 'Italian', 'Mexican', 'Japanese', 'Thai', 'American', 'Mediterranean']; ?>
                                        <div class="row">
                                            <?php foreach ($cuisines as $cuisine): ?>
                                                <div class="col-md-3 mb-2">
                                                    <div class="form-check">
                                                        <input class="form-check-input" type="checkbox" name="cuisine[]" 
                                                            value="<?= $cuisine ?>" <?= isset($formData['cuisine']) && in_array($cuisine, $formData['cuisine']) ? 'checked' : '' ?>>
                                                        <label class="form-check-label"><?= $cuisine ?></label>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                    <?php if (isset($errors['cuisine'])): ?>
                                        <div class="text-danger mt-2"><?= $errors['cuisine'] ?></div>
                                    <?php endif; ?>
                                </div>

                                <!-- Address & Description -->
                                <div class="mb-4">
                                    <label class="form-label required">
                                        <i class="bi bi-geo-alt form-icon"></i>Address
                                    </label>
                                    <textarea name="address" class="form-control <?= isset($errors['address']) ? 'is-invalid' : '' ?>" 
                                              rows="3" required><?= htmlspecialchars($formData['address'] ?? '') ?></textarea>
                                    <?php if (isset($errors['address'])): ?>
                                        <div class="invalid-feedback"><?= $errors['address'] ?></div>
                                    <?php endif; ?>
                                </div>

                                <div class="mb-4">
                                    <label class="form-label">
                                        <i class="bi bi-card-text form-icon"></i>Description
                                    </label>
                                    <textarea name="description" class="form-control" rows="3"><?= htmlspecialchars($formData['description'] ?? '') ?></textarea>
                                </div>

                                <!-- Image Upload -->
                                <div class="mb-4">
                                    <label class="form-label">
                                        <i class="bi bi-images form-icon"></i>Restaurant Images
                                    </label>
                                    <div class="file-upload-box">
                                        <i class="bi bi-cloud-arrow-up file-upload-icon"></i>
                                        <p class="mb-1">Drag & drop files here or click to browse</p>
                                        <p class="small text-muted mb-0">Supports JPG, PNG, GIF files (Max 5MB each)</p>
                                        <input type="file" name="images[]" multiple class="form-control mt-3" accept="image/*">
                                    </div>
                                    
                                    <?php if (!empty($formData['images'])): ?>
                                        <div class="mt-3">
                                            <h6>Current Images:</h6>
                                            <div class="d-flex flex-wrap">
                                                <?php foreach ($formData['images'] as $image): ?>
                                                    <img src="<?= $image ?>" class="image-preview img-thumbnail">
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <!-- Status & Submit -->
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" name="status" 
                                                   <?= ($formData['status'] ?? 1) ? 'checked' : '' ?>>
                                            <label class="form-check-label">
                                                <i class="bi bi-toggle-on me-1"></i>Active Restaurant
                                            </label>
                                        </div>
                                    </div>
                                    
                                    <div class="col-md-6 text-end">
                                        <button type="submit" class="btn btn-primary px-4">
                                            <i class="bi bi-save me-2"></i><?= $isEdit ? 'Update' : 'Save' ?> Restaurant
                                        </button>
                                    </div>
                                </div>
                                
                                <!-- Approval Section (only for editing pending restaurants) -->
                                <?php if ($isEdit && isset($formData['approved']) && !$formData['approved']): ?>
                                <div class="approval-section">
                                    <h5><i class="bi bi-shield-check me-2"></i>Approval Action</h5>
                                    <p class="text-muted">This restaurant was added by a user and requires approval</p>
                                    <a href="?approve=<?= $editId ?>" class="btn btn-success">
                                        <i class="bi bi-check-circle me-1"></i>Approve Restaurant
                                    </a>
                                </div>
                                <?php endif; ?>
                            </form>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Clear form after successful submission (for new restaurants)
        <?php if (isset($success) && !$isEdit): ?>
            document.querySelector('form').reset();
            document.querySelectorAll('input[type="checkbox"]').forEach(checkbox => {
                checkbox.checked = false;
            });
        <?php endif; ?>
    </script>
</body>
</html>