<?php
session_start();

// Database configuration
$servername = "localhost";
$dbname = "foodbridge";
$username = "root";
$password = "";

// Initialize variables
$errors = [];
$success = '';
$formData = [];
$isEdit = false;
$editId = null;

try {
    $pdo = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Create NGOs table with approval columns
    $pdo->exec("CREATE TABLE IF NOT EXISTS ngos (
        id INT PRIMARY KEY AUTO_INCREMENT,
        name VARCHAR(255) NOT NULL,
        registration_number VARCHAR(50) NOT NULL,
        contact_person VARCHAR(255) NOT NULL,
        address TEXT NOT NULL,
        contact VARCHAR(20) NOT NULL,
        email VARCHAR(255) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        areas_of_operation JSON NOT NULL,
        ngo_type VARCHAR(50) NOT NULL,
        registration_date DATE NOT NULL,
        description TEXT,
        documents JSON,
        status ENUM('Active','Inactive') DEFAULT 'Active',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        approved TINYINT(1) DEFAULT 0,  -- 0: Pending, 1: Approved
        added_by ENUM('admin','user') DEFAULT 'admin'
    )");
} catch(PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Handle Edit Mode
if (isset($_GET['edit'])) {
    $isEdit = true;
    $editId = (int)$_GET['edit'];
    
    try {
        $stmt = $pdo->prepare("SELECT * FROM ngos WHERE id = ?");
        $stmt->execute([$editId]);
        $ngo = $stmt->fetch();
        
        if ($ngo) {
            $formData = [
                'name' => $ngo['name'],
                'reg_number' => $ngo['registration_number'],
                'contact_person' => $ngo['contact_person'],
                'address' => $ngo['address'],
                'contact' => $ngo['contact'],
                'email' => $ngo['email'],
                'areas' => json_decode($ngo['areas_of_operation']),
                'ngo_type' => $ngo['ngo_type'],
                'reg_date' => $ngo['registration_date'],
                'description' => $ngo['description'],
                'documents' => json_decode($ngo['documents']),
                'status' => $ngo['status'] === 'Active' ? 1 : 0,
                'approved' => $ngo['approved']
            ];
        }
    } catch(PDOException $e) {
        $errors['general'] = "Error fetching NGO data: " . $e->getMessage();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF Protection
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("Security validation failed");
    }

    // Get and sanitize form data
    $formData = [
        'name' => trim($_POST['name'] ?? ''),
        'reg_number' => trim($_POST['reg_number'] ?? ''),
        'contact_person' => trim($_POST['contact_person'] ?? ''),
        'address' => trim($_POST['address'] ?? ''),
        'contact' => trim($_POST['contact'] ?? ''),
        'email' => trim($_POST['email'] ?? ''),
        'password' => $_POST['password'] ?? '',
        'confirm_password' => $_POST['confirm_password'] ?? '',
        'areas' => $_POST['areas'] ?? [],
        'ngo_type' => $_POST['ngo_type'] ?? '',
        'reg_date' => $_POST['reg_date'] ?? '',
        'description' => trim($_POST['description'] ?? ''),
        'status' => isset($_POST['status']) ? 1 : 0,
        'approved' => $isEdit ? ($formData['approved'] ?? 0) : 1 // Auto-approve admin submissions
    ];

    // Validation
    if (empty($formData['name'])) $errors[] = "NGO name is required";
    if (!preg_match('/^[A-Za-z0-9]{10,}$/', $formData['reg_number'])) $errors[] = "Invalid registration number";
    if (empty($formData['contact_person'])) $errors[] = "Contact person is required";
    if (empty($formData['address'])) $errors[] = "Address is required";
    if (!preg_match('/^[0-9]{10}$/', $formData['contact'])) $errors[] = "Invalid contact number";
    if (!filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) $errors[] = "Invalid email address";
    if (empty($formData['areas'])) $errors[] = "Select at least one area of operation";
    if (empty($formData['ngo_type'])) $errors[] = "NGO type is required";
    if (empty($formData['reg_date'])) $errors[] = "Registration date is required";
    if (empty($formData['description'])) $errors[] = "Description is required";

    // Password validation
    if (!$isEdit) {
        if (empty($formData['password'])) $errors[] = "Password is required";
        if ($formData['password'] !== $formData['confirm_password']) $errors[] = "Passwords do not match";
        if (strlen($formData['password']) < 8) $errors[] = "Password must be at least 8 characters";
    } elseif (!empty($formData['password']) && $formData['password'] !== $formData['confirm_password']) {
        $errors[] = "Passwords do not match";
    }

    // Handle file upload
    $uploadedDocs = [];
    if ($isEdit && $editId) {
        $stmt = $pdo->prepare("SELECT documents FROM ngos WHERE id = ?");
        $stmt->execute([$editId]);
        $uploadedDocs = json_decode($stmt->fetchColumn(), true) ?? [];
    }

    if (isset($_FILES['documents'])) {
        $uploadDir = 'uploads/ngos/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        foreach ($_FILES['documents']['tmp_name'] as $key => $tmpName) {
            if ($_FILES['documents']['error'][$key] === UPLOAD_ERR_OK) {
                $fileName = uniqid() . '_' . basename($_FILES['documents']['name'][$key]);
                $targetPath = $uploadDir . $fileName;
                
                $fileType = strtolower(pathinfo($targetPath, PATHINFO_EXTENSION));
                $allowedTypes = ['pdf', 'doc', 'docx'];
                
                if (in_array($fileType, $allowedTypes) && move_uploaded_file($tmpName, $targetPath)) {
                    $uploadedDocs[] = $targetPath;
                }
            }
        }
    }

    // Check if registration number or email exists
    if (empty($errors)) {
        $stmt = $pdo->prepare("SELECT id FROM ngos WHERE (registration_number = ? OR email = ?) AND id != ?");
        $id = $isEdit ? $editId : -1;
        $stmt->execute([$formData['reg_number'], $formData['email'], $id]);
        if ($stmt->rowCount() > 0) $errors[] = "Registration number or email already exists";
    }

    // Create/Update NGO if no errors
    if (empty($errors)) {
        try {
            $passwordHash = '';
            if (!empty($formData['password'])) {
                $passwordHash = password_hash($formData['password'], PASSWORD_DEFAULT);
            } elseif ($isEdit) {
                $stmt = $pdo->prepare("SELECT password FROM ngos WHERE id = ?");
                $stmt->execute([$editId]);
                $passwordHash = $stmt->fetchColumn();
            } else {
                $passwordHash = password_hash($formData['password'], PASSWORD_DEFAULT);
            }

            if ($isEdit && $editId) {
                $stmt = $pdo->prepare("UPDATE ngos SET 
                    name = ?, registration_number = ?, contact_person = ?, address = ?, contact = ?, email = ?, 
                    password = ?, areas_of_operation = ?, ngo_type = ?, registration_date = ?, description = ?, 
                    documents = ?, status = ?, approved = ? WHERE id = ?");

                $stmt->execute([
                    $formData['name'],
                    $formData['reg_number'],
                    $formData['contact_person'],
                    $formData['address'],
                    $formData['contact'],
                    $formData['email'],
                    $passwordHash,
                    json_encode($formData['areas']),
                    $formData['ngo_type'],
                    $formData['reg_date'],
                    $formData['description'],
                    json_encode($uploadedDocs),
                    $formData['status'] ? 'Active' : 'Inactive',
                    $formData['approved'],
                    $editId
                ]);

                $success = "NGO updated successfully!";
            } else {
                $stmt = $pdo->prepare("INSERT INTO ngos 
                    (name, registration_number, contact_person, address, contact, email, 
                    password, areas_of_operation, ngo_type, registration_date, description, 
                    documents, status, approved, added_by) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'admin')");

                $stmt->execute([
                    $formData['name'],
                    $formData['reg_number'],
                    $formData['contact_person'],
                    $formData['address'],
                    $formData['contact'],
                    $formData['email'],
                    $passwordHash,
                    json_encode($formData['areas']),
                    $formData['ngo_type'],
                    $formData['reg_date'],
                    $formData['description'],
                    json_encode($uploadedDocs),
                    $formData['status'] ? 'Active' : 'Inactive',
                    $formData['approved']
                ]);

                $success = "NGO registered successfully!";
                
                // Clear form data after successful registration
                $formData = [
                    'name' => '',
                    'reg_number' => '',
                    'contact_person' => '',
                    'address' => '',
                    'contact' => '',
                    'email' => '',
                    'areas' => [],
                    'ngo_type' => '',
                    'reg_date' => '',
                    'description' => '',
                    'status' => 1
                ];
            }

            $_SESSION['success'] = $success;
            header("Location: " . $_SERVER['PHP_SELF'] . ($isEdit ? "?edit=$editId" : ""));
            exit();
        } catch(PDOException $e) {
            $errors[] = "Database error: " . $e->getMessage();
        }
    }

    // Preserve form data on error
    if (!empty($errors)) {
        $_SESSION['errors'] = $errors;
        $_SESSION['formData'] = $formData;
        header("Location: " . $_SERVER['PHP_SELF'] . ($isEdit ? "?edit=$editId" : ""));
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
    <title><?= $isEdit ? 'Edit' : 'Add' ?> NGO - FoodShare</title>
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
        
        .form-section {
            background-color: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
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
        
        .file-preview {
            max-width: 150px;
            margin: 5px;
            border: 1px solid #ddd;
            padding: 5px;
            border-radius: 5px;
            background: #f8f9fa;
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
        
        .scrollable-checkbox { 
            max-height: 150px; 
            overflow-y: auto; 
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 10px;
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
                                <li><a class="dropdown-item" href="addresturent.php"><i class="bi bi-shop me-2"></i>Add Restaurant</a></li>
                                <li><a class="dropdown-item active" href="#"><i class="bi bi-people me-2"></i>Add NGO</a></li>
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
                            <h1><i class="bi bi-people me-3"></i><?= $isEdit ? 'Edit NGO' : 'Add New NGO' ?></h1>
                            <p class="mb-0"><?= $isEdit ? 'Update NGO details' : 'Register new NGOs in your system' ?></p>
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

                <?php if (isset($success)): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <h5><i class="bi bi-check-circle me-2"></i>Success</h5>
                    <?= htmlspecialchars($success) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>

                <!-- NGO Form -->
                <div class="form-section" >
                    <div class="card shadow position-relative">
                        <!-- Approval Badge -->
                        <?php if ($isEdit && isset($formData['approved'])): ?>
                            <span class="approval-badge <?= $formData['approved'] ? 'approved-badge' : 'pending-badge' ?>">
                                <i class="bi bi-<?= $formData['approved'] ? 'check-circle' : 'clock' ?> me-1"></i>
                                <?= $formData['approved'] ? 'Approved' : 'Pending Approval' ?>
                            </span>
                        <?php endif; ?>
                        
                        <div class="card-header">
                            <h3 class="mb-0"><i class="bi bi-people me-2"></i>NGO Information</h3>
                        </div>
                        
                        <div class="card-body">
                            <form class="row g-3 needs-validation" method="POST" enctype="multipart/form-data" novalidate autocomplete="off">
                                <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">

                                <!-- NGO Name -->
                                <div class="col-md-12">
                                    <label class="form-label">
                                        <i class="bi bi-building form-icon"></i>NGO Name
                                    </label>
                                    <input type="text" class="form-control" name="name" 
                                           value="<?= htmlspecialchars($formData['name'] ?? '') ?>" required>
                                    <div class="invalid-feedback">
                                        Please enter NGO name
                                    </div>
                                </div>

                                <!-- Registration Number -->
                                <div class="col-md-6">
                                    <label class="form-label">
                                        <i class="bi bi-file-earmark-text form-icon"></i>Registration Number
                                    </label>
                                    <input type="text" class="form-control" name="reg_number"
                                           value="<?= htmlspecialchars($formData['reg_number'] ?? '') ?>" 
                                           pattern="[A-Za-z0-9]{10,}" required>
                                    <div class="invalid-feedback">
                                        Valid registration number required
                                    </div>
                                </div>

                                <!-- Contact Person -->
                                <div class="col-md-6">
                                    <label class="form-label">
                                        <i class="bi bi-person-badge form-icon"></i>Contact Person
                                    </label>
                                    <input type="text" class="form-control" name="contact_person"
                                           value="<?= htmlspecialchars($formData['contact_person'] ?? '') ?>" required>
                                    <div class="invalid-feedback">
                                        Please enter contact person's name
                                    </div>
                                </div>

                                <!-- Address -->
                                <div class="col-md-6">
                                    <label class="form-label">
                                        <i class="bi bi-geo-alt form-icon"></i>Address
                                    </label>
                                    <input type="text" class="form-control" name="address"
                                           value="<?= htmlspecialchars($formData['address'] ?? '') ?>" required>
                                    <div class="invalid-feedback">
                                        Please enter address
                                    </div>
                                </div>

                                <!-- Contact Number -->
                                <div class="col-md-6">
                                    <label class="form-label">
                                        <i class="bi bi-telephone form-icon"></i>Contact Number
                                    </label>
                                    <input type="tel" class="form-control" name="contact"
                                           pattern="[0-9]{10}" value="<?= htmlspecialchars($formData['contact'] ?? '') ?>" required>
                                    <div class="invalid-feedback">
                                        Please enter valid 10-digit number
                                    </div>
                                </div>

                                <!-- Email -->
                                <div class="col-md-6">
                                    <label class="form-label">
                                        <i class="bi bi-envelope form-icon"></i>Email Address
                                    </label>
                                    <input type="email" class="form-control" name="email"
                                           value="<?= htmlspecialchars($formData['email'] ?? '') ?>" required>
                                    <div class="invalid-feedback">
                                        Please enter valid email address
                                    </div>
                                </div>

                                <!-- Password -->
                                <div class="col-md-6">
                                    <label class="form-label">
                                        <i class="bi bi-lock form-icon"></i>Password
                                    </label>
                                    <input type="password" class="form-control" name="password" 
                                        autocomplete="new-password" <?= !$isEdit ? 'required' : '' ?>>
                                    <div class="invalid-feedback">
                                        Password must be at least 8 characters
                                    </div>
                                    <?php if ($isEdit): ?>
                                        <small class="text-muted">Leave blank to keep current password</small>
                                    <?php endif; ?>
                                </div>

                                <!-- Confirm Password -->
                                <div class="col-md-6">
                                    <label class="form-label">
                                        <i class="bi bi-lock-fill form-icon"></i>Confirm Password
                                    </label>
                                    <input type="password" class="form-control" 
                                           name="confirm_password" autocomplete="new-password" <?= !$isEdit ? 'required' : '' ?>>
                                    <div class="invalid-feedback">
                                        Passwords must match
                                    </div>
                                </div>

                                <!-- Areas of Operation -->
                                <div class="col-md-6">
                                    <label class="form-label">
                                        <i class="bi bi-globe2 form-icon"></i>Areas of Operation
                                    </label>
                                    <div class="scrollable-checkbox">
                                        <?php
                                        $areas = [
                                            'urban' => 'Urban',
                                            'rural' => 'Rural',
                                            'national' => 'National',
                                            'international' => 'International'
                                        ];
                                        $selectedAreas = $formData['areas'] ?? [];
                                        ?>
                                        <div class="row">
                                            <div class="col-6">
                                                <?php foreach (array_slice($areas, 0, 2) as $key => $label): ?>
                                                    <div class="form-check">
                                                        <input class="form-check-input" type="checkbox" 
                                                               id="<?= $key ?>" name="areas[]" 
                                                               value="<?= $key ?>" <?= in_array($key, $selectedAreas) ? 'checked' : '' ?>>
                                                        <label class="form-check-label" for="<?= $key ?>">
                                                            <?= $label ?>
                                                        </label>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                            <div class="col-6">
                                                <?php foreach (array_slice($areas, 2) as $key => $label): ?>
                                                    <div class="form-check">
                                                        <input class="form-check-input" type="checkbox" 
                                                               id="<?= $key ?>" name="areas[]" 
                                                               value="<?= $key ?>" <?= in_array($key, $selectedAreas) ? 'checked' : '' ?>>
                                                        <label class="form-check-label" for="<?= $key ?>">
                                                            <?= $label ?>
                                                        </label>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- NGO Type -->
                                <div class="col-md-6">
                                    <label class="form-label">
                                        <i class="bi bi-diagram-3 form-icon"></i>NGO Type
                                    </label>
                                    <select class="form-select" name="ngo_type" required>
                                        <option value="">Select Type...</option>
                                        <?php
                                        $types = [
                                            'charitable' => 'Charitable Trust',
                                            'society' => 'Society',
                                            'section8' => 'Section 8 Company',
                                            'religious' => 'Religious'
                                        ];
                                        $selectedType = $formData['ngo_type'] ?? '';
                                        ?>
                                        <?php foreach ($types as $value => $label): ?>
                                            <option value="<?= $value ?>" <?= $selectedType === $value ? 'selected' : '' ?>>
                                                <?= $label ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <div class="invalid-feedback">
                                        Please select NGO type
                                    </div>
                                </div>

                                <!-- Registration Date -->
                                <div class="col-md-6">
                                    <label class="form-label">
                                        <i class="bi bi-calendar-date form-icon"></i>Registration Date
                                    </label>
                                    <input type="date" class="form-control" name="reg_date"
                                           value="<?= htmlspecialchars($formData['reg_date'] ?? '') ?>" required>
                                    <div class="invalid-feedback">
                                        Please select registration date
                                    </div>
                                </div>

                                <!-- Description -->
                                <div class="col-12">
                                    <label class="form-label">
                                        <i class="bi bi-card-text form-icon"></i>Description
                                    </label>
                                    <textarea class="form-control" name="description" 
                                              rows="3" required><?= htmlspecialchars($formData['description'] ?? '') ?></textarea>
                                    <div class="invalid-feedback">
                                        Please provide a brief description
                                    </div>
                                </div>

                                <!-- Documents Upload -->
                                <div class="col-12">
                                    <label class="form-label">
                                        <i class="bi bi-file-pdf form-icon"></i>Upload Documents
                                    </label>
                                    <div class="file-upload-box">
                                        <i class="bi bi-cloud-arrow-up file-upload-icon"></i>
                                        <p class="mb-1">Drag & drop files here or click to browse</p>
                                        <p class="small text-muted mb-0">Supports PDF, DOC, DOCX files (Max 10MB each)</p>
                                        <input class="form-control mt-3" type="file" name="documents[]" 
                                               accept=".pdf,.doc,.docx" multiple>
                                    </div>
                                    
                                    <?php if (!empty($formData['documents'])): ?>
                                        <div class="mt-3">
                                            <h6>Current Documents:</h6>
                                            <div class="d-flex flex-wrap">
                                                <?php foreach ($formData['documents'] as $document): ?>
                                                    <div class="file-preview">
                                                        <i class="bi bi-file-earmark-pdf me-1"></i>
                                                        <?= basename($document) ?>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <!-- Status Toggle -->
                                <div class="col-12">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" role="switch" 
                                               id="ngoStatus" name="status" value="1"
                                               <?= ($formData['status'] ?? 1) ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="ngoStatus">
                                            <i class="bi bi-check-circle form-icon"></i>Activate NGO
                                        </label>
                                    </div>
                                </div>

                                <!-- Submit Button -->
                                <div class="col-12 mt-4">
                                    <button class="btn btn-primary px-4" type="submit">
                                        <i class="bi bi-save me-2"></i><?= $isEdit ? 'Update' : 'Register' ?> NGO
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        (() => {
            'use strict'
            const forms = document.querySelectorAll('.needs-validation')
            const password = document.querySelector('input[name="password"]')
            const confirmPassword = document.querySelector('input[name="confirm_password"]')

            const validatePassword = () => {
                if (password.value && password.value !== confirmPassword.value) {
                    confirmPassword.setCustomValidity("Passwords do not match")
                } else {
                    confirmPassword.setCustomValidity('')
                }
            }

            if (password) password.addEventListener('change', validatePassword)
            if (confirmPassword) confirmPassword.addEventListener('keyup', validatePassword)

            Array.from(forms).forEach(form => {
                form.addEventListener('submit', event => {
                    if (!form.checkValidity()) {
                        event.preventDefault()
                        event.stopPropagation()
                    }
                    form.classList.add('was-validated')
                }, false)
            })
            
            // Clear form fields after successful submission
            <?php if (isset($success) && !$isEdit): ?>
                document.querySelector('form').reset();
                document.querySelectorAll('input[type="checkbox"]').forEach(checkbox => {
                    checkbox.checked = false;
                });
            <?php endif; ?>
        })()
    </script>
</body>
</html>