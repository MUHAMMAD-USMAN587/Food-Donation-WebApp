<?php
session_start();
$servername = "localhost";
$dbname = "foodbridge";
$username = "root";
$password = "";
$upload_dir = "uploads/ngos/";

// Database connection
try {
    $pdo = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Create ngos table if not exists
    $pdo->exec("CREATE TABLE IF NOT EXISTS ngos (
        id INT PRIMARY KEY AUTO_INCREMENT,
        name VARCHAR(255) NOT NULL,
        registration_number VARCHAR(50) NOT NULL UNIQUE,
        contact_person VARCHAR(255) NOT NULL,
        contact VARCHAR(20) NOT NULL,
        email VARCHAR(255) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        ngo_type VARCHAR(50),
        registration_date DATE NOT NULL,
        address TEXT NOT NULL,
        areas_of_operation JSON NOT NULL,
        description TEXT,
        documents JSON,
        status ENUM('Active','Inactive') DEFAULT 'Active',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        approved TINYINT(1) DEFAULT 0,
        added_by ENUM('admin','user') DEFAULT 'admin'
    )");
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// Handle Approval Action
if (isset($_GET['approve'])) {
    $approveId = (int)$_GET['approve'];
    try {
        $stmt = $pdo->prepare("UPDATE ngos SET approved = 1, status = 'Active' WHERE id = ?");
        $stmt->execute([$approveId]);
        $_SESSION['success'] = "NGO approved successfully!";
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    } catch(PDOException $e) {
        $_SESSION['error'] = "Error approving NGO: " . $e->getMessage();
    }
}

// Handle Rejection
if (isset($_GET['reject'])) {
    $rejectId = (int)$_GET['reject'];
    try {
        $stmt = $pdo->prepare("DELETE FROM ngos WHERE id = ? AND approved = 0");
        $stmt->execute([$rejectId]);
        $_SESSION['success'] = "NGO rejected successfully!";
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    } catch(PDOException $e) {
        $_SESSION['error'] = "Error rejecting NGO: " . $e->getMessage();
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $uploadedFiles = [];
        $existingDocs = [];
        $isEdit = isset($_POST['action']) && $_POST['action'] === 'edit';

        if ($isEdit && isset($_POST['existing_docs'])) {
            $existingDocs = json_decode($_POST['existing_docs'], true);
        }

        if (!empty($_FILES['documents']['name'][0])) {
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }

            foreach ($_FILES['documents']['tmp_name'] as $key => $tmpName) {
                if ($_FILES['documents']['error'][$key] === UPLOAD_ERR_OK) {
                    $fileName = uniqid() . '_' . basename($_FILES['documents']['name'][$key]);
                    $targetPath = $upload_dir . $fileName;
                    $fileType = strtolower(pathinfo($targetPath, PATHINFO_EXTENSION));
                    
                    if (in_array($fileType, ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png'])) {
                        move_uploaded_file($tmpName, $targetPath);
                        $uploadedFiles[] = $targetPath;
                    }
                }
            }
        }

        $allDocs = array_merge($existingDocs, $uploadedFiles);
        $areas = isset($_POST['areas']) ? json_encode($_POST['areas']) : json_encode([]);

        // Set approval status
        $approved = $isEdit ? ($_POST['approved'] ?? 0) : 1;
        $added_by = 'admin';

        if ($isEdit) {
            $fields = [
                'id' => $_POST['id'],
                'name' => $_POST['name'],
                'registration_number' => $_POST['registration_number'],
                'contact_person' => $_POST['contact_person'],
                'contact_phone' => $_POST['contact'],
                'email' => $_POST['email'],
                'ngo_type' => $_POST['ngo_type'],
                'registration_date' => $_POST['registration_date'],
                'address' => $_POST['address'],
                'areas_of_operation' => $areas,
                'description' => $_POST['description'],
                'documents' => json_encode($allDocs),
                'status' => $_POST['status'],
                'approved' => $approved,
                'added_by' => $added_by
            ];

            $sql = "UPDATE ngos SET 
                name = :name,
                registration_number = :registration_number,
                contact_person = :contact_person,
                contact = :contact,
                email = :email,
                ngo_type = :ngo_type,
                registration_date = :registration_date,
                address = :address,
                areas_of_operation = :areas_of_operation,
                description = :description,
                documents = :documents,
                status = :status,
                approved = :approved,
                added_by = :added_by
                WHERE id = :id";

            $stmt = $pdo->prepare($sql);
            $stmt->execute($fields);
            $_SESSION['success'] = "NGO updated successfully!";
        } else {
            $fields = [
                'name' => $_POST['name'],
                'registration_number' => $_POST['registration_number'],
                'contact_person' => $_POST['contact_person'],
                'contact' => $_POST['contact'],
                'email' => $_POST['email'],
                'password' => password_hash($_POST['password'], PASSWORD_DEFAULT),
                'ngo_type' => $_POST['ngo_type'],
                'registration_date' => $_POST['registration_date'],
                'address' => $_POST['address'],
                'areas_of_operation' => $areas,
                'description' => $_POST['description'],
                'documents' => json_encode($allDocs),
                'status' => $_POST['status'],
                'approved' => $approved,
                'added_by' => $added_by
            ];

            $stmt = $pdo->prepare("INSERT INTO ngos 
                (name, registration_number, contact_person, contact, email, password, ngo_type, 
                registration_date, address, areas_of_operation, description, documents, status, approved, added_by) 
                VALUES (:name, :registration_number, :contact_person, :contact, :email, :password, :ngo_type, 
                :registration_date, :address, :areas_of_operation, :description, :documents, :status, :approved, :added_by)");
            
            $stmt->execute($fields);
            $_SESSION['success'] = "NGO added successfully!";
        }
        
        header("Location: ".$_SERVER['PHP_SELF']);
        exit();
    } catch(PDOException $e) {
        $_SESSION['error'] = "Error: " . $e->getMessage();
        header("Location: ".$_SERVER['PHP_SELF']);
        exit();
    }
}

// Delete NGO
if (isset($_GET['delete'])) {
    try {
        $id = (int)$_GET['delete'];
        $stmt = $pdo->prepare("DELETE FROM ngos WHERE id = ?");
        $stmt->execute([$id]);
        $_SESSION['success'] = "NGO deleted successfully!";
        header("Location: ".$_SERVER['PHP_SELF']);
        exit();
    } catch(PDOException $e) {
        $_SESSION['error'] = "Error deleting NGO: " . $e->getMessage();
        header("Location: ".$_SERVER['PHP_SELF']);
        exit();
    }
}

// Search functionality
$search = isset($_GET['search']) ? $_GET['search'] : '';
$statusFilter = isset($_GET['status']) ? $_GET['status'] : null;
$where = [];
$params = [];
$ngos = [];

if (!empty($search)) {
    $where[] = "(name LIKE :search 
        OR contact_person LIKE :search 
        OR email LIKE :search 
        OR reg_number LIKE :search)";
    $params[':search'] = "%$search%";
}

if ($statusFilter !== null) {
    $where[] = "status = :status";
    $params[':status'] = $statusFilter;
}

$whereClause = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// Fetch NGOs
try {
    $stmt = $pdo->prepare("SELECT * FROM ngos $whereClause ORDER BY created_at DESC");
    $stmt->execute($params);
    $ngos = $stmt->fetchAll();
} catch(PDOException $e) {
    $_SESSION['error'] = "Error fetching NGOs: " . $e->getMessage();
}

// Get NGO for editing
$editNgo = null;
if (isset($_GET['edit'])) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM ngos WHERE id = ?");
        $stmt->execute([$_GET['edit']]);
        $editNgo = $stmt->fetch();
    } catch(PDOException $e) {
        $_SESSION['error'] = "Error fetching NGO data: " . $e->getMessage();
    }
}

// Get statistics
$stats = [
    'total' => 0,
    'active' => 0,
    'inactive' => 0,
    'pending' => 0
];
try {
    $stats['total'] = $pdo->query("SELECT COUNT(*) FROM ngos")->fetchColumn();
    $stats['active'] = $pdo->query("SELECT COUNT(*) FROM ngos WHERE status = 'Active' AND approved = 1")->fetchColumn();
    $stats['inactive'] = $pdo->query("SELECT COUNT(*) FROM ngos WHERE status = 'Inactive' AND approved = 1")->fetchColumn();
    $stats['pending'] = $pdo->query("SELECT COUNT(*) FROM ngos WHERE approved = 0")->fetchColumn();
} catch(PDOException $e) {
    $_SESSION['error'] = "Error fetching statistics: " . $e->getMessage();
}

// Get NGO details for modal
$detailNgo = null;
if (isset($_GET['details'])) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM ngos WHERE id = ?");
        $stmt->execute([$_GET['details']]);
        $detailNgo = $stmt->fetch();
    } catch(PDOException $e) {
        $_SESSION['error'] = "Error fetching NGO details: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NGO Management - FoodShare</title>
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
        
        .stat-card {
            border-radius: 15px;
            padding: 20px;
            margin-bottom:20px 20px;
            color: white;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            transition: transform 0.3s;
            border: none;
            height: 100%; /* Ensure consistent height */
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-card.total { background: linear-gradient(135deg, #4361ee, #3a0ca3); }
        .stat-card.active { background: linear-gradient(135deg, #06d6a0, #048a81); }
        .stat-card.pending { background: linear-gradient(135deg, #ffd166, #f8961e); }
        .stat-card.inactive { background: linear-gradient(135deg, #ef476f, #b5179e); }
        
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
        
        .table-hover tbody tr:hover {
            background-color: rgba(67, 97, 238, 0.05);
        }
        
        .badge {
            padding: 8px 12px;
            border-radius: 20px;
            font-weight: 500;
            font-size: 0.85rem;
        }
        
        .badge-pending {
            background-color: var(--warning);
            color: #333;
        }
        
        .badge-active {
            background-color: var(--success);
            color: white;
        }
        
        .badge-inactive {
            background-color: var(--danger);
            color: white;
        }
        
        .btn-action {
            padding: 6px 10px;
            margin: 0 3px;
            border-radius: 8px;
            transition: all 0.3s;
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
        
        .btn-primary {
            background: var(--primary);
            border-color: var(--primary);
            border-radius: 8px;
            padding: 10px 20px;
            font-weight: 500;
        }
        
        .btn-primary:hover {
            background: #3a56e4;
            border-color: #3a56e4;
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(67, 97, 238, 0.3);
        }
        
        .doc-preview { 
            max-width: 100px; 
            height: 80px;
            object-fit: cover;
            margin: 5px;
            border: 1px solid #ddd;
            border-radius: 5px;
            padding: 5px;
            background: #f8f9fa;
        }
        
        .modal-content {
            border-radius: 15px;
            border: none;
            box-shadow: 0 10px 30px rgba(0,0,0,0.15);
        }
        
        .modal-header {
            border-bottom: 1px solid #eaeaea;
            padding: 20px 25px;
            border-radius: 15px 15px 0 0 !important;
        }
        
        .modal-footer {
            border-top: 1px solid #eaeaea;
            padding: 20px;
        }
        
        .search-container {
            background: white;
            border-radius: 10px;
            padding: 15px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.05);
        }
        
        .dashboard-header {
            background: linear-gradient(135deg, #06d6a0, #048a81);
            color: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 10px 20px rgba(6, 214, 160, 0.2);
        }
        
        .dashboard-header h1 {
            font-weight: 700;
        }
        
        .dashboard-header p {
            opacity: 0.9;
        }
        
        .alert {
            border-radius: 10px;
            padding: 15px 20px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.05);
        }
        
        .added-by-badge {
            font-size: 0.75rem;
            padding: 3px 8px;
            border-radius: 12px;
            background-color: #6c757d;
            color: white;
        }
        
        .badge-admin {
            background-color: var(--primary);
        }
        
        .badge-user {
            background-color: #6c757d;
        }
        
        .tab-content {
            padding: 20px 0;
        }
        
        .nav-tabs .nav-link {
            border: none;
            color: #666;
            font-weight: 500;
            padding: 12px 20px;
            border-radius: 8px;
            margin: 0 5px;
        }
        
        .nav-tabs .nav-link.active {
            color: var(--primary);
            background-color: rgba(67, 97, 238, 0.1);
            border-bottom: 3px solid var(--primary);
        }
        
        .filter-bar {
            background: white;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }
        
        .detail-row {
            padding: 10px 0;
            border-bottom: 1px solid #eee;
        }
        
        .detail-row:last-child {
            border-bottom: none;
        }
        
        .detail-label {
            font-weight: 600;
            color: #555;
        }
        
        .detail-value {
            color: #333;
        }
        
        .action-buttons {
            display: flex;
            gap: 5px;
        }
        
        .stat-container {
            height: 100%;
        }
        
        .area-badge {
            margin: 2px;
            background: #e9ecef;
            color: #495057;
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
                        <li class="nav-item">
                            <a class="nav-link" href="#">
                                <i class="bi bi-person-gear me-2"></i>User Management
                            </a>
                        </li>
                        <li class="nav-item"><a class="nav-link" href="addresturent.php"><i class="bi bi-shop me-2"></i>Restaurants</a></li>
                        <li class="nav-item"><a class="nav-link active" href="addngo.php"><i class="bi bi-people-fill me-2"></i>NGOs</a></li>
                        <li class="nav-item"><a class="nav-link" href="adddonation.php"><i class="bi bi-basket me-2"></i>Donations</a></li>
                            <li class="nav-item"><a class="nav-link" href="manage_messages.php"><i class="bi bi-envelope me-2"></i>Messages</a></li>
                        <li class="nav-item"><a class="nav-link" href="report.php"><i class="bi bi-graph-up me-2"></i>Reports</a></li>
                        <li class="nav-item"><a class="nav-link" href="setting.php"><i class="bi bi-gear me-2"></i>Settings</a></li>
                        <li class="nav-item mt-3"><a class="nav-link text-warning" href="logout.php"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
                    </ul>
                </div>
            </div>

            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <!-- Dashboard Header -->
                <div class="dashboard-header">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <h1><i class="bi bi-people-fill me-3"></i>NGO Management</h1>
                            <p class="mb-0">Manage NGO profiles, approvals, and status</p>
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
                <?php if(isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show">
                        <h5><i class="bi bi-exclamation-triangle me-2"></i>Error</h5>
                        <?= htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                <?php if(isset($_SESSION['success'])): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        <h5><i class="bi bi-check-circle me-2"></i>Success</h5>
                        <?= htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Statistics - Using row-cols to ensure equal height -->
                 <div class="row compact-row g-3">
                    <div class="col-md-3">
                        <div class="stat-card total">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h5>Total NGOs</h5>
                                    <h2><?= $stats['total'] ?></h2>
                                </div>
                                <i class="bi bi-building"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card active">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h5>Active</h5>
                                    <h2><?= $stats['active'] ?></h2>
                                </div>
                                <i class="bi bi-check-circle"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card pending">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h5>Pending</h5>
                                    <h2><?= $stats['pending'] ?></h2>
                                </div>
                                <i class="bi bi-clock-history"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card inactive">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h5>Inactive</h5>
                                    <h2><?= $stats['inactive'] ?></h2>
                                </div>
                                <i class="bi bi-x-circle"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-body p-3">
                                <div class="d-flex justify-content-between align-items-center">
                                    <h5 class="mb-0">NGO Actions</h5>
                                    <div>
                                        <button class="btn btn-primary me-2" data-bs-toggle="modal" data-bs-target="#addNgoModal">
                                            <i class="bi bi-plus-circle me-1"></i> Add NGO
                                        </button>
                                        <button class="btn btn-outline-primary" id="printBtn">
                                            <i class="bi bi-printer me-1"></i> Print Report
                                        </button>
                                        <button class="btn btn-outline-success ms-2" id="exportBtn">
                                            <i class="bi bi-download me-1"></i> Export Data
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Filter Bar -->
                <div class="filter-bar">
                    <form method="GET" class="row g-3">
                        <div class="col-md-5">
                            <div class="input-group">
                                <span class="input-group-text bg-white border-end-0"><i class="bi bi-search"></i></span>
                                <input type="text" class="form-control border-start-0" name="search" 
                                       placeholder="Search NGOs..." value="<?= htmlspecialchars($search) ?>">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <select class="form-select" name="status">
                                <option value="">All Statuses</option>
                                <option value="Active" <?= $statusFilter === 'Active' ? 'selected' : '' ?>>Active</option>
                                <option value="Inactive" <?= $statusFilter === 'Inactive' ? 'selected' : '' ?>>Inactive</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <button type="submit" class="btn btn-primary w-100">Apply Filters</button>
                        </div>
                    </form>
                </div>

                <!-- NGO Tabs -->
                <ul class="nav nav-tabs" id="ngoStatusTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="all-tab" data-bs-toggle="tab" data-bs-target="#all" type="button" role="tab">All NGOs</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="pending-tab" data-bs-toggle="tab" data-bs-target="#pending" type="button" role="tab">
                            Pending Approval <span class="badge bg-warning ms-2"><?= $stats['pending'] ?></span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="active-tab" data-bs-toggle="tab" data-bs-target="#active" type="button" role="tab">Active</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="inactive-tab" data-bs-toggle="tab" data-bs-target="#inactive" type="button" role="tab">Inactive</button>
                    </li>
                </ul>

                <div class="tab-content" id="ngoStatusTabsContent">
                    <!-- All NGOs Tab -->
                    <div class="tab-pane fade show active" id="all" role="tabpanel">
                        <div class="card">
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-hover align-middle">
                                        <thead>
                                            <tr>
                                                <th>ID</th>
                                                <th>NGO Name</th>
                                                <th>Contact</th>
                                                <th>Registration</th>
                                                <th>Status</th>
                                                <th>Approval</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($ngos as $ngo): ?>
                                            <tr>
                                                <td>#<?= str_pad($ngo['id'], 3, '0', STR_PAD_LEFT) ?></td>
                                                <td><?= htmlspecialchars($ngo['name']) ?></td>
                                                <td>
                                                    <div><i class="bi bi-person me-2"></i><?= htmlspecialchars($ngo['contact_person']) ?></div>
                                                    <div><i class="bi bi-telephone me-2"></i><?= htmlspecialchars($ngo['contact']) ?></div>
                                                </td>
                                                <td>
                                                    <div><strong>#<?= htmlspecialchars($ngo['registration_number']) ?></strong></div>
                                                    <div><?= date('M d, Y', strtotime($ngo['registration_date'])) ?></div>
                                                </td>
                                                <td>
                                                    <span class="badge bg-<?= $ngo['status'] === 'Active' ? 'success' : 'danger' ?>">
                                                        <?= $ngo['status'] ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <span class="badge bg-<?= $ngo['approved'] ? 'success' : 'warning' ?>">
                                                        <?= $ngo['approved'] ? 'Approved' : 'Pending' ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <div class="action-buttons">
                                                        <a href="?details=<?= $ngo['id'] ?>" class="btn btn-sm btn-info btn-action" 
                                                           title="View Details">
                                                            <i class="bi bi-eye"></i>
                                                        </a>
                                                        <a href="?edit=<?= $ngo['id'] ?>" class="btn btn-sm btn-warning btn-action">
                                                            <i class="bi bi-pencil"></i>
                                                        </a>
                                                        <a href="?delete=<?= $ngo['id'] ?>" class="btn btn-sm btn-danger btn-action" 
                                                           onclick="return confirm('Are you sure?')">
                                                            <i class="bi bi-trash"></i>
                                                        </a>
                                                        <?php if (!$ngo['approved']): ?>
                                                        <a href="?approve=<?= $ngo['id'] ?>" class="btn btn-sm btn-success btn-action" 
                                                           title="Approve">
                                                            <i class="bi bi-check-lg"></i>
                                                        </a>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Pending Approval Tab -->
                    <div class="tab-pane fade" id="pending" role="tabpanel">
                        <div class="card">
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-hover align-middle">
                                        <thead>
                                            <tr>
                                                <th>ID</th>
                                                <th>NGO Name</th>
                                                <th>Contact Person</th>
                                                <th>Registration Date</th>
                                                <th>Added On</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php 
                                            try {
                                                $stmt = $pdo->query("SELECT * FROM ngos WHERE approved = 0");
                                                $pendingNgos = $stmt->fetchAll();
                                                
                                                if (count($pendingNgos) > 0): 
                                                    foreach ($pendingNgos as $ngo): ?>
                                                    <tr>
                                                        <td>#<?= str_pad($ngo['id'], 3, '0', STR_PAD_LEFT) ?></td>
                                                        <td>
                                                            <div class="fw-medium"><?= htmlspecialchars($ngo['name']) ?></div>
                                                            <div class="text-muted small">
                                                                <?= htmlspecialchars($ngo['registration_number']) ?>
                                                            </div>
                                                        </td>
                                                        <td>
                                                            <div><?= htmlspecialchars($ngo['contact_person']) ?></div>
                                                            <div class="text-muted small"><?= htmlspecialchars($ngo['contact']) ?></div>
                                                        </td>
                                                        <td><?= date('M d, Y', strtotime($ngo['registration_date'])) ?></td>
                                                        <td><?= date('M d, Y', strtotime($ngo['created_at'])) ?></td>
                                                        <td>
                                                            <div class="action-buttons">
                                                                <a href="?details=<?= $ngo['id'] ?>" class="btn btn-sm btn-info btn-action" 
                                                                   title="View Details">
                                                                    <i class="bi bi-eye"></i>
                                                                </a>
                                                                <a href="?edit=<?= $ngo['id'] ?>" class="btn btn-sm btn-warning btn-action">
                                                                    <i class="bi bi-pencil"></i>
                                                                </a>
                                                                <a href="?approve=<?= $ngo['id'] ?>" class="btn btn-sm btn-success btn-action" 
                                                                   title="Approve">
                                                                    <i class="bi bi-check-lg"></i>
                                                                </a>
                                                                <a href="?reject=<?= $ngo['id'] ?>" class="btn btn-sm btn-danger btn-action" 
                                                                   title="Reject" onclick="return confirm('Are you sure?')">
                                                                    <i class="bi bi-x-lg"></i>
                                                                </a>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                    <?php endforeach; 
                                                else: ?>
                                                    <tr>
                                                        <td colspan="6" class="text-center py-4">
                                                            <div class="alert alert-info mb-0">
                                                                <i class="bi bi-info-circle me-2"></i> No pending NGO approvals
                                                            </div>
                                                        </td>
                                                    </tr>
                                                <?php endif;
                                            } catch(PDOException $e) {
                                                echo '<tr><td colspan="6" class="text-center py-4"><div class="alert alert-danger">Error: '.$e->getMessage().'</div></td></tr>';
                                            }
                                            ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Active Tab -->
                    <div class="tab-pane fade" id="active" role="tabpanel">
                        <div class="card">
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-hover align-middle">
                                        <thead>
                                            <tr>
                                                <th>ID</th>
                                                <th>NGO Name</th>
                                                <th>Type</th>
                                                <th>Areas of Operation</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php 
                                            try {
                                                $stmt = $pdo->query("SELECT * FROM ngos WHERE status = 'Active' AND approved = 1");
                                                $activeNgos = $stmt->fetchAll();
                                                
                                                if (count($activeNgos) > 0): 
                                                    foreach ($activeNgos as $ngo): 
                                                        $areas = json_decode($ngo['areas_of_operation']);
                                                    ?>
                                                    <tr>
                                                        <td>#<?= str_pad($ngo['id'], 3, '0', STR_PAD_LEFT) ?></td>
                                                        <td>
                                                            <div class="fw-medium"><?= htmlspecialchars($ngo['name']) ?></div>
                                                            <div class="text-muted small"><?= htmlspecialchars($ngo['email']) ?></div>
                                                        </td>
                                                        <td><?= htmlspecialchars($ngo['ngo_type']) ?></td>
                                                        <td>
                                                            <?php if (is_array($areas)): ?>
                                                                <?php foreach (array_slice($areas, 0, 3) as $area): ?>
                                                                    <span class="badge area-badge"><?= $area ?></span>
                                                                <?php endforeach; ?>
                                                                <?php if (count($areas) > 3): ?>
                                                                    <span class="badge area-badge">+<?= count($areas) - 3 ?> more</span>
                                                                <?php endif; ?>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td>
                                                            <div class="action-buttons">
                                                                <a href="?details=<?= $ngo['id'] ?>" class="btn btn-sm btn-info btn-action" 
                                                                   title="View Details">
                                                                    <i class="bi bi-eye"></i>
                                                                </a>
                                                                <a href="?edit=<?= $ngo['id'] ?>" class="btn btn-sm btn-warning btn-action">
                                                                    <i class="bi bi-pencil"></i>
                                                                </a>
                                                                <a href="?delete=<?= $ngo['id'] ?>" class="btn btn-sm btn-danger btn-action" 
                                                                   onclick="return confirm('Are you sure?')">
                                                                    <i class="bi bi-trash"></i>
                                                                </a>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                    <?php endforeach; 
                                                else: ?>
                                                    <tr>
                                                        <td colspan="5" class="text-center py-4">
                                                            <div class="alert alert-info mb-0">
                                                                <i class="bi bi-info-circle me-2"></i> No active NGOs
                                                            </div>
                                                        </td>
                                                    </tr>
                                                <?php endif;
                                            } catch(PDOException $e) {
                                                echo '<tr><td colspan="5" class="text-center py-4"><div class="alert alert-danger">Error: '.$e->getMessage().'</div></td></tr>';
                                            }
                                            ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Inactive Tab -->
                    <div class="tab-pane fade" id="inactive" role="tabpanel">
                        <div class="card">
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-hover align-middle">
                                        <thead>
                                            <tr>
                                                <th>ID</th>
                                                <th>NGO Name</th>
                                                <th>Contact</th>
                                                <th>Last Active</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php 
                                            try {
                                                $stmt = $pdo->query("SELECT * FROM ngos WHERE status = 'Inactive' AND approved = 1");
                                                $inactiveNgos = $stmt->fetchAll();
                                                
                                                if (count($inactiveNgos) > 0): 
                                                    foreach ($inactiveNgos as $ngo): ?>
                                                    <tr>
                                                        <td>#<?= str_pad($ngo['id'], 3, '0', STR_PAD_LEFT) ?></td>
                                                        <td><?= htmlspecialchars($ngo['name']) ?></td>
                                                        <td>
                                                            <div><i class="bi bi-person me-2"></i><?= htmlspecialchars($ngo['contact_person']) ?></div>
                                                            <div><i class="bi bi-telephone me-2"></i><?= htmlspecialchars($ngo['contact_phone']) ?></div>
                                                        </td>
                                                        <td><?= date('M d, Y', strtotime($ngo['created_at'])) ?></td>
                                                        <td>
                                                            <div class="action-buttons">
                                                                <a href="?details=<?= $ngo['id'] ?>" class="btn btn-sm btn-info btn-action" 
                                                                   title="View Details">
                                                                    <i class="bi bi-eye"></i>
                                                                </a>
                                                                <a href="?edit=<?= $ngo['id'] ?>" class="btn btn-sm btn-warning btn-action">
                                                                    <i class="bi bi-pencil"></i>
                                                                </a>
                                                                <a href="?delete=<?= $ngo['id'] ?>" class="btn btn-sm btn-danger btn-action" 
                                                                   onclick="return confirm('Are you sure?')">
                                                                    <i class="bi bi-trash"></i>
                                                                </a>
                                                                <a href="?approve=<?= $ngo['id'] ?>&activate=1" class="btn btn-sm btn-success btn-action" 
                                                                   title="Activate">
                                                                    <i class="bi bi-check-lg"></i>
                                                                </a>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                    <?php endforeach; 
                                                else: ?>
                                                    <tr>
                                                        <td colspan="5" class="text-center py-4">
                                                            <div class="alert alert-info mb-0">
                                                                <i class="bi bi-info-circle me-2"></i> No inactive NGOs
                                                            </div>
                                                        </td>
                                                    </tr>
                                                <?php endif;
                                            } catch(PDOException $e) {
                                                echo '<tr><td colspan="5" class="text-center py-4"><div class="alert alert-danger">Error: '.$e->getMessage().'</div></td></tr>';
                                            }
                                            ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>

    </div>

    <!-- Add NGO Modal -->
    <div class="modal fade" id="addNgoModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-plus-circle me-2"></i>Add New NGO</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <!-- Added ID to the form and autocomplete="off" -->
                <form id="addNgoForm" method="POST" enctype="multipart/form-data" autocomplete="off">
                    <input type="hidden" name="action" value="add">
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">NGO Name <span class="text-danger">*</span></label>
                                <input type="text" name="name" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Registration Number <span class="text-danger">*</span></label>
                                <input type="text" name="registration_number" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Contact Person <span class="text-danger">*</span></label>
                                <input type="text" name="contact_person" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Contact Number <span class="text-danger">*</span></label>
                                <input type="tel" name="contact" class="form-control" pattern="[0-9]{10}" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Email Address <span class="text-danger">*</span></label>
                                <input type="email" name="email" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <!-- Added autocomplete="new-password" to password field -->
                                <label class="form-label">Password <span class="text-danger">*</span></label>
                                <input type="password" name="password" class="form-control" required autocomplete="new-password">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">NGO Type <span class="text-danger">*</span></label>
                                <select name="ngo_type" class="form-select" required>
                                    <option value="">Select Type</option>
                                    <option value="Non-Profit">Non-Profit</option>
                                    <option value="Charity">Charity</option>
                                    <option value="Trust">Trust</option>
                                    <option value="Society">Society</option>
                                    <option value="Foundation">Foundation</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Registration Date <span class="text-danger">*</span></label>
                                <input type="date" name="registration_date" class="form-control" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Address <span class="text-danger">*</span></label>
                                <textarea class="form-control" name="address" rows="3" required></textarea>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Areas of Operation <span class="text-danger">*</span></label>
                                <div class="border p-2 rounded" style="max-height: 150px; overflow-y: auto;">
                                    <?php $areas = ['Education', 'Health', 'Environment', 'Poverty Alleviation', 'Disaster Relief', 'Child Welfare', 'Women Empowerment', 'Animal Welfare', 'Human Rights', 'Food Security']; ?>
                                    <?php foreach ($areas as $area): ?>
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="areas[]" 
                                                   value="<?= $area ?>">
                                            <label class="form-check-label"><?= $area ?></label>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Description</label>
                                <textarea class="form-control" name="description" rows="3"></textarea>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Documents</label>
                                <input type="file" name="documents[]" multiple class="form-control" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png">
                                <small class="text-muted">Upload registration documents, certifications, etc. (PDF, DOC, JPG, PNG)</small>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Status <span class="text-danger">*</span></label>
                                <select class="form-select" name="status" required>
                                    <option value="Active" selected>Active</option>
                                    <option value="Inactive">Inactive</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" name="add" class="btn btn-primary">Save NGO</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit NGO Modal -->
    <?php if ($editNgo): 
        $editDocs = json_decode($editNgo['documents'], true);
        $editAreas = json_decode($editNgo['areas_of_operation'], true);
    ?>
    <div class="modal fade" id="editModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-pencil me-2"></i>Edit NGO</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="id" value="<?= $editNgo['id'] ?>">
                    <input type="hidden" name="existing_docs" value="<?= htmlspecialchars($editNgo['documents']) ?>">
                    <input type="hidden" name="approved" value="<?= $editNgo['approved'] ?>">
                    
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">NGO Name <span class="text-danger">*</span></label>
                                <input type="text" name="name" class="form-control" 
                                       value="<?= htmlspecialchars($editNgo['name']) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Registration Number <span class="text-danger">*</span></label>
                                <input type="text" name="reg_number" class="form-control" 
                                       value="<?= htmlspecialchars($editNgo['registration_number']) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Contact Person <span class="text-danger">*</span></label>
                                <input type="text" name="contact_person" class="form-control" 
                                       value="<?= htmlspecialchars($editNgo['contact_person']) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Contact Number <span class="text-danger">*</span></label>
                                <input type="tel" name="contact_phone" class="form-control" 
                                       value="<?= htmlspecialchars($editNgo['contact']) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Email Address <span class="text-danger">*</span></label>
                                <input type="email" name="email" class="form-control" 
                                       value="<?= htmlspecialchars($editNgo['email']) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">New Password</label>
                                <input type="password" name="password" class="form-control" autocomplete="new-password">
                                <small class="text-muted">Leave blank to keep current password</small>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">NGO Type <span class="text-danger">*</span></label>
                                <select name="ngo_type" class="form-select" required>
                                    <option value="Non-Profit" <?= $editNgo['ngo_type'] === 'Non-Profit' ? 'selected' : '' ?>>Non-Profit</option>
                                    <option value="Charity" <?= $editNgo['ngo_type'] === 'Charity' ? 'selected' : '' ?>>Charity</option>
                                    <option value="Trust" <?= $editNgo['ngo_type'] === 'Trust' ? 'selected' : '' ?>>Trust</option>
                                    <option value="Society" <?= $editNgo['ngo_type'] === 'Society' ? 'selected' : '' ?>>Society</option>
                                    <option value="Foundation" <?= $editNgo['ngo_type'] === 'Foundation' ? 'selected' : '' ?>>Foundation</option>
                                    <option value="Other" <?= $editNgo['ngo_type'] === 'Other' ? 'selected' : '' ?>>Other</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Registration Date <span class="text-danger">*</span></label>
                                <input type="date" name="reg_date" class="form-control" 
                                       value="<?= htmlspecialchars($editNgo['registration_date']) ?>" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Address <span class="text-danger">*</span></label>
                                <textarea class="form-control" name="address" rows="3" required><?= 
                                    htmlspecialchars($editNgo['address']) ?></textarea>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Areas of Operation <span class="text-danger">*</span></label>
                                <div class="border p-2 rounded" style="max-height: 150px; overflow-y: auto;">
                                    <?php $areas = ['Education', 'Health', 'Environment', 'Poverty Alleviation', 'Disaster Relief', 'Child Welfare', 'Women Empowerment', 'Animal Welfare', 'Human Rights', 'Food Security']; ?>
                                    <?php foreach ($areas as $area): ?>
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="areas[]" 
                                                   value="<?= $area ?>" <?= in_array($area, $editAreas) ? 'checked' : '' ?>>
                                            <label class="form-check-label"><?= $area ?></label>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Description</label>
                                <textarea class="form-control" name="description" rows="3"><?= 
                                    htmlspecialchars($editNgo['description']) ?></textarea>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Status <span class="text-danger">*</span></label>
                                <select class="form-select" name="status" required>
                                    <option value="Active" <?= $editNgo['status'] === 'Active' ? 'selected' : '' ?>>Active</option>
                                    <option value="Inactive" <?= $editNgo['status'] === 'Inactive' ? 'selected' : '' ?>>Inactive</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Documents</label>
                                <input type="file" name="documents[]" multiple class="form-control" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png">
                                <?php if (!empty($editDocs)): ?>
                                    <div class="mt-3">
                                        <h6>Existing Documents:</h6>
                                        <div class="d-flex flex-wrap">
                                            <?php foreach ($editDocs as $doc): 
                                                $ext = pathinfo($doc, PATHINFO_EXTENSION);
                                            ?>
                                                <div class="position-relative me-2 mb-2">
                                                    <?php if (in_array($ext, ['jpg', 'jpeg', 'png'])): ?>
                                                        <img src="<?= $doc ?>" class="doc-preview">
                                                    <?php else: ?>
                                                        <div class="doc-preview d-flex align-items-center justify-content-center">
                                                            <i class="bi bi-file-earmark-text fs-1"></i>
                                                        </div>
                                                    <?php endif; ?>
                                                    <a href="<?= $doc ?>" target="_blank" class="position-absolute top-0 end-0 bg-white rounded-circle p-1 m-1">
                                                        <i class="bi bi-download text-primary"></i>
                                                    </a>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <!-- Approval Section -->
                            <?php if (!$editNgo['approved']): ?>
                                <div class="col-12">
                                    <div class="p-3 bg-light border rounded">
                                        <h5><i class="bi bi-shield-check me-2"></i>Approval Action</h5>
                                        <p class="text-muted">This NGO requires approval</p>
                                        <div class="d-flex gap-2">
                                            <a href="?approve=<?= $editNgo['id'] ?>" class="btn btn-success">
                                                <i class="bi bi-check-circle me-1"></i>Approve NGO
                                            </a>
                                            <a href="?reject=<?= $editNgo['id'] ?>" class="btn btn-danger" 
                                               onclick="return confirm('Are you sure you want to reject this NGO?')">
                                                <i class="bi bi-x-circle me-1"></i>Reject
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- NGO Details Modal -->
    <?php if ($detailNgo): 
        $detailDocs = json_decode($detailNgo['documents'], true);
        $detailAreas = json_decode($detailNgo['areas_of_operation'], true);
    ?>
    <div class="modal fade" id="detailModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-info-circle me-2"></i>NGO Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h5>Basic Information</h5>
                            <div class="detail-row">
                                <div class="detail-label">Name:</div>
                                <div class="detail-value"><?= htmlspecialchars($detailNgo['name']) ?></div>
                            </div>
                            <div class="detail-row">
                                <div class="detail-label">Registration Number:</div>
                                <div class="detail-value"><?= htmlspecialchars($detailNgo['registration_number']) ?></div>
                            </div>
                            <div class="detail-row">
                                <div class="detail-label">Contact Person:</div>
                                <div class="detail-value"><?= htmlspecialchars($detailNgo['contact_person']) ?></div>
                            </div>
                            <div class="detail-row">
                                <div class="detail-label">Contact Phone:</div>
                                <div class="detail-value"><?= htmlspecialchars($detailNgo['contact']) ?></div>
                            </div>
                            <div class="detail-row">
                                <div class="detail-label">Email:</div>
                                <div class="detail-value"><?= htmlspecialchars($detailNgo['email']) ?></div>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <h5>Registration Details</h5>
                            <div class="detail-row">
                                <div class="detail-label">NGO Type:</div>
                                <div class="detail-value"><?= htmlspecialchars($detailNgo['ngo_type']) ?></div>
                            </div>
                            <div class="detail-row">
                                <div class="detail-label">Registration Date:</div>
                                <div class="detail-value"><?= date('M d, Y', strtotime($detailNgo['registration_date'])) ?></div>
                            </div>
                            <div class="detail-row">
                                <div class="detail-label">Status:</div>
                                <div class="detail-value">
                                    <span class="badge bg-<?= $detailNgo['status'] === 'Active' ? 'success' : 'danger' ?>">
                                        <?= $detailNgo['status'] ?>
                                    </span>
                                </div>
                            </div>
                            <div class="detail-row">
                                <div class="detail-label">Approval:</div>
                                <div class="detail-value">
                                    <span class="badge bg-<?= $detailNgo['approved'] ? 'success' : 'warning' ?>">
                                        <?= $detailNgo['approved'] ? 'Approved' : 'Pending' ?>
                                    </span>
                                </div>
                            </div>
                            <div class="detail-row">
                                <div class="detail-label">Added By:</div>
                                <div class="detail-value">
                                    <span class="badge bg-<?= $detailNgo['added_by'] === 'admin' ? 'primary' : 'secondary' ?>">
                                        <?= ucfirst($detailNgo['added_by']) ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row mt-4">
                        <div class="col-md-6">
                            <h5>Address</h5>
                            <div class="p-3 bg-light rounded">
                                <?= nl2br(htmlspecialchars($detailNgo['address'])) ?>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <h5>Areas of Operation</h5>
                            <div class="p-3 bg-light rounded">
                                <?php if (is_array($detailAreas)): ?>
                                    <?php foreach ($detailAreas as $area): ?>
                                        <span class="badge bg-primary me-1 mb-1"><?= $area ?></span>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <p>No areas specified</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mt-4">
                        <h5>Description</h5>
                        <div class="p-3 bg-light rounded">
                            <?= $detailNgo['description'] ? nl2br(htmlspecialchars($detailNgo['description'])) : 'No description provided' ?>
                        </div>
                    </div>
                    
                    <?php if (!empty($detailDocs)): ?>
                    <div class="mt-4">
                        <h5>Documents</h5>
                        <div class="d-flex flex-wrap">
                            <?php foreach ($detailDocs as $doc): 
                                $ext = pathinfo($doc, PATHINFO_EXTENSION);
                                $filename = basename($doc);
                            ?>
                                <div class="position-relative me-3 mb-3">
                                    <?php if (in_array($ext, ['jpg', 'jpeg', 'png'])): ?>
                                        <img src="<?= $doc ?>" class="doc-preview">
                                    <?php else: ?>
                                        <div class="doc-preview d-flex align-items-center justify-content-center">
                                            <i class="bi bi-file-earmark-text fs-1"></i>
                                        </div>
                                    <?php endif; ?>
                                    <div class="text-center small mt-1"><?= substr($filename, 0, 15) . (strlen($filename) > 15 ? '...' : '') ?></div>
                                    <a href="<?= $doc ?>" target="_blank" class="position-absolute top-0 end-0 bg-white rounded-circle p-1 m-1">
                                        <i class="bi bi-download text-primary"></i>
                                    </a>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Print functionality
        document.getElementById('printBtn').addEventListener('click', function() {
            alert('Print functionality would be implemented here');
            // In a real implementation: window.print();
        });
        
        // Export functionality
        document.getElementById('exportBtn').addEventListener('click', function() {
            alert('Export functionality would be implemented here');
            // In a real implementation: 
            // window.location.href = 'export.php';
        });
        
        // Auto show modals based on URL parameters
        document.addEventListener('DOMContentLoaded', function() {
            const urlParams = new URLSearchParams(window.location.search);
            
            // Show edit modal if editing
            <?php if ($editNgo): ?>
                new bootstrap.Modal(document.getElementById('editModal')).show();
            <?php endif; ?>
            
            // Show details modal if viewing details
            <?php if ($detailNgo): ?>
                new bootstrap.Modal(document.getElementById('detailModal')).show();
            <?php endif; ?>
            
            // Auto switch to pending tab if coming from approval process
            if (urlParams.get('pending') === '1') {
                const pendingTab = new bootstrap.Tab(document.getElementById('pending-tab'));
                pendingTab.show();
            }
            
            // Reset form when add modal is shown
            const addModal = document.getElementById('addNgoModal');
            addModal.addEventListener('show.bs.modal', function () {
                document.getElementById("addNgoForm").reset();
            });
        });
    </script>
</body>
</html>