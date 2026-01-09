<?php
session_start();
$servername = "localhost";
$dbname = "foodbridge";
$username = "root";
$password = "";
$upload_dir = "uploads/restaurants/";

// Database connection
try {
    $pdo = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Create restaurants table if not exists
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
        $stmt = $pdo->prepare("UPDATE restaurants SET approved = 1, status = 'Active' WHERE id = ?");
        $stmt->execute([$approveId]);
        $_SESSION['success'] = "Restaurant approved successfully!";
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    } catch(PDOException $e) {
        $_SESSION['error'] = "Error approving restaurant: " . $e->getMessage();
    }
}

// Handle Rejection
if (isset($_GET['reject'])) {
    $rejectId = (int)$_GET['reject'];
    try {
        $stmt = $pdo->prepare("DELETE FROM restaurants WHERE id = ? AND approved = 0");
        $stmt->execute([$rejectId]);
        $_SESSION['success'] = "Restaurant rejected successfully!";
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    } catch(PDOException $e) {
        $_SESSION['error'] = "Error rejecting restaurant: " . $e->getMessage();
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $uploadedFiles = [];
        $existingImages = [];
        $isEdit = isset($_POST['action']) && $_POST['action'] === 'edit';

        if ($isEdit && isset($_POST['existing_images'])) {
            $existingImages = json_decode($_POST['existing_images'], true);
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
                        move_uploaded_file($tmpName, $targetPath);
                        $uploadedFiles[] = $targetPath;
                    }
                }
            }
        }

        $allImages = array_merge($existingImages, $uploadedFiles);
        $cuisineTypes = isset($_POST['cuisine']) ? json_encode($_POST['cuisine']) : json_encode([]);

        // Set approval status
        $approved = $isEdit ? ($_POST['approved'] ?? 0) : 1;
        $added_by = 'admin';

        if ($isEdit) {
            $fields = [
                'id' => $_POST['id'],
                'name' => $_POST['name'],
                'contact' => $_POST['contact'],
                'owner_name' => $_POST['owner_name'],
                'owner_contact' => $_POST['owner_contact'],
                'opening_hours' => $_POST['opening_hours'],
                'email' => $_POST['email'],
                'website' => $_POST['website'],
                'cuisine_types' => $cuisineTypes,
                'address' => $_POST['address'],
                'description' => $_POST['description'],
                'status' => $_POST['status'],
                'images' => json_encode($allImages),
                'approved' => $approved,
                'added_by' => $added_by
            ];

            $sql = "UPDATE restaurants SET 
                name = :name,
                contact = :contact,
                owner_name = :owner_name,
                owner_contact = :owner_contact,
                opening_hours = :opening_hours,
                email = :email,
                website = :website,
                cuisine_types = :cuisine_types,
                address = :address,
                description = :description,
                status = :status,
                images = :images,
                approved = :approved,
                added_by = :added_by
                WHERE id = :id";

            $stmt = $pdo->prepare($sql);
            $stmt->execute($fields);
            $_SESSION['success'] = "Restaurant updated successfully!";
        } else {
            $fields = [
                'name' => $_POST['name'],
                'contact' => $_POST['contact'],
                'owner_name' => $_POST['owner_name'],
                'owner_contact' => $_POST['owner_contact'],
                'opening_hours' => $_POST['opening_hours'],
                'email' => $_POST['email'],
                'website' => $_POST['website'],
                'cuisine_types' => $cuisineTypes,
                'address' => $_POST['address'],
                'description' => $_POST['description'],
                'password' => password_hash($_POST['password'], PASSWORD_DEFAULT),
                'status' => $_POST['status'],
                'images' => json_encode($allImages),
                'approved' => $approved,
                'added_by' => $added_by
            ];

            $stmt = $pdo->prepare("INSERT INTO restaurants 
                (name, contact, owner_name, owner_contact, opening_hours, email, website, 
                cuisine_types, address, description, password, status, images, approved, added_by) 
                VALUES (:name, :contact, :owner_name, :owner_contact, :opening_hours, 
                :email, :website, :cuisine_types, :address, :description, :password, :status, :images, :approved, :added_by)");
            
            $stmt->execute($fields);
            $_SESSION['success'] = "Restaurant added successfully!";
        }
        
        header("Location: ".$_SERVER['PHP_SELF']);
        exit();
    } catch(PDOException $e) {
        $_SESSION['error'] = "Error: " . $e->getMessage();
        header("Location: ".$_SERVER['PHP_SELF']);
        exit();
    }
}

// Delete restaurant
if (isset($_GET['delete'])) {
    try {
        $id = (int)$_GET['delete'];
        $stmt = $pdo->prepare("DELETE FROM restaurants WHERE id = ?");
        $stmt->execute([$id]);
        $_SESSION['success'] = "Restaurant deleted successfully!";
        header("Location: ".$_SERVER['PHP_SELF']);
        exit();
    } catch(PDOException $e) {
        $_SESSION['error'] = "Error deleting restaurant: " . $e->getMessage();
        header("Location: ".$_SERVER['PHP_SELF']);
        exit();
    }
}

// Search functionality
$search = isset($_GET['search']) ? $_GET['search'] : '';
$statusFilter = isset($_GET['status']) ? $_GET['status'] : null;
$where = [];
$params = [];
$restaurants = [];

if (!empty($search)) {
    $where[] = "(name LIKE :search 
        OR contact LIKE :search 
        OR email LIKE :search 
        OR owner_name LIKE :search 
        OR cuisine_types LIKE :search)";
    $params[':search'] = "%$search%";
}

if ($statusFilter !== null) {
    $where[] = "status = :status";
    $params[':status'] = $statusFilter;
}

$whereClause = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// Fetch restaurants
try {
    $stmt = $pdo->prepare("SELECT * FROM restaurants $whereClause ORDER BY created_at DESC");
    $stmt->execute($params);
    $restaurants = $stmt->fetchAll();
} catch(PDOException $e) {
    $_SESSION['error'] = "Error fetching restaurants: " . $e->getMessage();
}

// Get restaurant for editing
$editRestaurant = null;
if (isset($_GET['edit'])) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM restaurants WHERE id = ?");
        $stmt->execute([$_GET['edit']]);
        $editRestaurant = $stmt->fetch();
    } catch(PDOException $e) {
        $_SESSION['error'] = "Error fetching restaurant data: " . $e->getMessage();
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
    $stats['total'] = $pdo->query("SELECT COUNT(*) FROM restaurants")->fetchColumn();
    $stats['active'] = $pdo->query("SELECT COUNT(*) FROM restaurants WHERE status = 'Active' AND approved = 1")->fetchColumn();
    $stats['inactive'] = $pdo->query("SELECT COUNT(*) FROM restaurants WHERE status = 'Inactive' AND approved = 1")->fetchColumn();
    $stats['pending'] = $pdo->query("SELECT COUNT(*) FROM restaurants WHERE approved = 0")->fetchColumn();
} catch(PDOException $e) {
    $_SESSION['error'] = "Error fetching statistics: " . $e->getMessage();
}

// Get restaurant details for modal
$detailRestaurant = null;
if (isset($_GET['details'])) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM restaurants WHERE id = ?");
        $stmt->execute([$_GET['details']]);
        $detailRestaurant = $stmt->fetch();
    } catch(PDOException $e) {
        $_SESSION['error'] = "Error fetching restaurant details: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Restaurant Management - FoodShare</title>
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
        
        .image-preview { 
            max-width: 100px; 
            height: 80px;
            object-fit: cover;
            margin: 5px;
            border: 1px solid #ddd;
            border-radius: 5px;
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
                            <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                                <i class="bi bi-person-gear me-2"></i>User 
                            </a>
                            <ul class="dropdown-menu dropdown-menu-dark">
                                <li><a class="dropdown-item" href="addadmin.php"><i class="bi bi-shield-plus me-2"></i>Add User</a></li>
                                <li><a class="dropdown-item" href="adddresturent.php"><i class="bi bi-shop me-2"></i>Add Restaurant</a></li>
                                <li><a class="dropdown-item" href="adddngo.php"><i class="bi bi-people me-2"></i>Add NGO</a></li>
                            </ul>
                        </li>
                        <li class="nav-item"><a class="nav-link active" href="addresturent.php"><i class="bi bi-shop me-2"></i>Restaurants</a></li>
                        <li class="nav-item"><a class="nav-link" href="addngo.php"><i class="bi bi-people-fill me-2"></i>NGOs</a></li>
                        <li class="nav-item"><a class="nav-link" href="adddonation.php"><i class="bi bi-basket me-2"></i>Donations</a></li>
                            <li class="nav-item"><a class="nav-link " href="manage_messages.php"><i class="bi bi-envelope me-2"></i>Messages</a></li>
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
                            <h1><i class="bi bi-shop me-3"></i>Restaurant Management</h1>
                            <p class="mb-0">Manage restaurant profiles, approvals, and status</p>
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
                                    <h5>Total Restaurants</h5>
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
                                    <h5 class="mb-0">Restaurant Actions</h5>
                                    <div>
                                        <button class="btn btn-primary me-2" data-bs-toggle="modal" data-bs-target="#addRestaurantModal">
                                            <i class="bi bi-plus-circle me-1"></i> Add Restaurant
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
                                       placeholder="Search restaurants..." value="<?= htmlspecialchars($search) ?>">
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

                <!-- Restaurant Tabs -->
                <ul class="nav nav-tabs" id="restaurantStatusTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="all-tab" data-bs-toggle="tab" data-bs-target="#all" type="button" role="tab">All Restaurants</button>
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

                <div class="tab-content" id="restaurantStatusTabsContent">
                    <!-- All Restaurants Tab -->
                    <div class="tab-pane fade show active" id="all" role="tabpanel">
                        <div class="card">
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-hover align-middle">
                                        <thead>
                                            <tr>
                                                <th>ID</th>
                                                <th>Restaurant Name</th>
                                                <th>Contact</th>
                                                <th>Cuisine</th>
                                                <th>Status</th>
                                                <th>Approval</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($restaurants as $restaurant): ?>
                                            <tr>
                                                <td>#<?= str_pad($restaurant['id'], 3, '0', STR_PAD_LEFT) ?></td>
                                                <td><?= htmlspecialchars($restaurant['name']) ?></td>
                                                <td>
                                                    <div><i class="bi bi-telephone me-2"></i><?= htmlspecialchars($restaurant['contact']) ?></div>
                                                    <div><i class="bi bi-envelope me-2"></i><?= htmlspecialchars($restaurant['email']) ?></div>
                                                </td>
                                                <td>
                                                    <?php
                                                    $cuisines = json_decode($restaurant['cuisine_types']);
                                                    if (is_array($cuisines)) {
                                                        echo implode(', ', $cuisines);
                                                    }
                                                    ?>
                                                </td>
                                                <td>
                                                    <span class="badge bg-<?= $restaurant['status'] === 'Active' ? 'success' : 'danger' ?>">
                                                        <?= $restaurant['status'] ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <span class="badge bg-<?= $restaurant['approved'] ? 'success' : 'warning' ?>">
                                                        <?= $restaurant['approved'] ? 'Approved' : 'Pending' ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <div class="action-buttons">
                                                        <a href="?details=<?= $restaurant['id'] ?>" class="btn btn-sm btn-info btn-action" 
                                                           title="View Details">
                                                            <i class="bi bi-eye"></i>
                                                        </a>
                                                        <a href="?edit=<?= $restaurant['id'] ?>" class="btn btn-sm btn-warning btn-action">
                                                            <i class="bi bi-pencil"></i>
                                                        </a>
                                                        <a href="?delete=<?= $restaurant['id'] ?>" class="btn btn-sm btn-danger btn-action" 
                                                           onclick="return confirm('Are you sure?')">
                                                            <i class="bi bi-trash"></i>
                                                        </a>
                                                        <?php if (!$restaurant['approved']): ?>
                                                        <a href="?approve=<?= $restaurant['id'] ?>" class="btn btn-sm btn-success btn-action" 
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
                                                <th>Restaurant Name</th>
                                                <th>Contact</th>
                                                <th>Owner</th>
                                                <th>Added On</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php 
                                            try {
                                                $stmt = $pdo->query("SELECT * FROM restaurants WHERE approved = 0");
                                                $pendingRestaurants = $stmt->fetchAll();
                                                
                                                if (count($pendingRestaurants) > 0): 
                                                    foreach ($pendingRestaurants as $restaurant): ?>
                                                    <tr>
                                                        <td>#<?= str_pad($restaurant['id'], 3, '0', STR_PAD_LEFT) ?></td>
                                                        <td>
                                                            <div class="fw-medium"><?= htmlspecialchars($restaurant['name']) ?></div>
                                                            <div class="text-muted small">
                                                                <?php
                                                                $cuisines = json_decode($restaurant['cuisine_types']);
                                                                if (is_array($cuisines)) {
                                                                    echo implode(', ', $cuisines);
                                                                }
                                                                ?>
                                                            </div>
                                                        </td>
                                                        <td>
                                                            <div><i class="bi bi-telephone me-2"></i><?= htmlspecialchars($restaurant['contact']) ?></div>
                                                            <div><i class="bi bi-envelope me-2"></i><?= htmlspecialchars($restaurant['email']) ?></div>
                                                        </td>
                                                        <td><?= htmlspecialchars($restaurant['owner_name']) ?></td>
                                                        <td><?= date('M d, Y', strtotime($restaurant['created_at'])) ?></td>
                                                        <td>
                                                            <div class="action-buttons">
                                                                <a href="?details=<?= $restaurant['id'] ?>" class="btn btn-sm btn-info btn-action" 
                                                                   title="View Details">
                                                                    <i class="bi bi-eye"></i>
                                                                </a>
                                                                <a href="?edit=<?= $restaurant['id'] ?>" class="btn btn-sm btn-warning btn-action">
                                                                    <i class="bi bi-pencil"></i>
                                                                </a>
                                                                <a href="?approve=<?= $restaurant['id'] ?>" class="btn btn-sm btn-success btn-action" 
                                                                   title="Approve">
                                                                    <i class="bi bi-check-lg"></i>
                                                                </a>
                                                                <a href="?reject=<?= $restaurant['id'] ?>" class="btn btn-sm btn-danger btn-action" 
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
                                                                <i class="bi bi-info-circle me-2"></i> No pending restaurant approvals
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
                                                <th>Restaurant Name</th>
                                                <th>Cuisine</th>
                                                <th>Opening Hours</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php 
                                            try {
                                                $stmt = $pdo->query("SELECT * FROM restaurants WHERE status = 'Active' AND approved = 1");
                                                $activeRestaurants = $stmt->fetchAll();
                                                
                                                if (count($activeRestaurants) > 0): 
                                                    foreach ($activeRestaurants as $restaurant): ?>
                                                    <tr>
                                                        <td>#<?= str_pad($restaurant['id'], 3, '0', STR_PAD_LEFT) ?></td>
                                                        <td>
                                                            <div class="fw-medium"><?= htmlspecialchars($restaurant['name']) ?></div>
                                                            <div class="text-muted small"><?= htmlspecialchars($restaurant['email']) ?></div>
                                                        </td>
                                                        <td>
                                                            <?php
                                                            $cuisines = json_decode($restaurant['cuisine_types']);
                                                            if (is_array($cuisines)) {
                                                                echo implode(', ', $cuisines);
                                                            }
                                                            ?>
                                                        </td>
                                                        <td><?= htmlspecialchars($restaurant['opening_hours']) ?></td>
                                                        <td>
                                                            <div class="action-buttons">
                                                                <a href="?details=<?= $restaurant['id'] ?>" class="btn btn-sm btn-info btn-action" 
                                                                   title="View Details">
                                                                    <i class="bi bi-eye"></i>
                                                                </a>
                                                                <a href="?edit=<?= $restaurant['id'] ?>" class="btn btn-sm btn-warning btn-action">
                                                                    <i class="bi bi-pencil"></i>
                                                                </a>
                                                                <a href="?delete=<?= $restaurant['id'] ?>" class="btn btn-sm btn-danger btn-action" 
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
                                                                <i class="bi bi-info-circle me-2"></i> No active restaurants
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
                                                <th>Restaurant Name</th>
                                                <th>Contact</th>
                                                <th>Last Active</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php 
                                            try {
                                                $stmt = $pdo->query("SELECT * FROM restaurants WHERE status = 'Inactive' AND approved = 1");
                                                $inactiveRestaurants = $stmt->fetchAll();
                                                
                                                if (count($inactiveRestaurants) > 0): 
                                                    foreach ($inactiveRestaurants as $restaurant): ?>
                                                    <tr>
                                                        <td>#<?= str_pad($restaurant['id'], 3, '0', STR_PAD_LEFT) ?></td>
                                                        <td><?= htmlspecialchars($restaurant['name']) ?></td>
                                                        <td>
                                                            <div><i class="bi bi-telephone me-2"></i><?= htmlspecialchars($restaurant['contact']) ?></div>
                                                            <div><i class="bi bi-envelope me-2"></i><?= htmlspecialchars($restaurant['email']) ?></div>
                                                        </td>
                                                        <td><?= date('M d, Y', strtotime($restaurant['created_at'])) ?></td>
                                                        <td>
                                                            <div class="action-buttons">
                                                                <a href="?details=<?= $restaurant['id'] ?>" class="btn btn-sm btn-info btn-action" 
                                                                   title="View Details">
                                                                    <i class="bi bi-eye"></i>
                                                                </a>
                                                                <a href="?edit=<?= $restaurant['id'] ?>" class="btn btn-sm btn-warning btn-action">
                                                                    <i class="bi bi-pencil"></i>
                                                                </a>
                                                                <a href="?delete=<?= $restaurant['id'] ?>" class="btn btn-sm btn-danger btn-action" 
                                                                   onclick="return confirm('Are you sure?')">
                                                                    <i class="bi bi-trash"></i>
                                                                </a>
                                                                <a href="?approve=<?= $restaurant['id'] ?>&activate=1" class="btn btn-sm btn-success btn-action" 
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
                                                                <i class="bi bi-info-circle me-2"></i> No inactive restaurants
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

    <!-- Add Restaurant Modal -->
    <div class="modal fade" id="addRestaurantModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-plus-circle me-2"></i>Add New Restaurant</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="addRestaurantForm" method="POST" enctype="multipart/form-data" autocomplete="off">
                    <input type="hidden" name="action" value="add">
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Restaurant Name <span class="text-danger">*</span></label>
                                <input type="text" name="name" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Contact Number <span class="text-danger">*</span></label>
                                <input type="tel" name="contact" class="form-control" pattern="[0-9]{10}" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Owner Name <span class="text-danger">*</span></label>
                                <input type="text" name="owner_name" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Owner Contact <span class="text-danger">*</span></label>
                                <input type="tel" name="owner_contact" class="form-control" pattern="[0-9]{10}" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Opening Hours <span class="text-danger">*</span></label>
                                <input type="text" name="opening_hours" class="form-control" 
                                       placeholder="9:00 AM - 10:00 PM" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Email Address <span class="text-danger">*</span></label>
                                <input type="email" name="email" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Website</label>
                                <input type="url" name="website" class="form-control">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Password <span class="text-danger">*</span></label>
                                <input type="password" name="password" class="form-control" required autocomplete="new-password">
                            </div>
                            <div class="col-12">
                                <label class="form-label">Cuisine Types <span class="text-danger">*</span></label>
                                <div class="border p-2 rounded" style="max-height: 150px; overflow-y: auto;">
                                    <?php $cuisines = ['Indian', 'Chinese', 'Italian', 'Mexican', 'Japanese', 'Thai', 'American', 'Mediterranean', 'French', 'Korean']; ?>
                                    <?php foreach ($cuisines as $cuisine): ?>
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="cuisine[]" 
                                                   value="<?= $cuisine ?>">
                                            <label class="form-check-label"><?= $cuisine ?></label>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Address <span class="text-danger">*</span></label>
                                <textarea class="form-control" name="address" rows="3" required></textarea>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Description</label>
                                <textarea class="form-control" name="description" rows="3"></textarea>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Restaurant Images</label>
                                <input type="file" name="images[]" multiple class="form-control" accept="image/*">
                                <small class="text-muted">Upload restaurant photos (JPEG, PNG, GIF)</small>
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
                        <button type="submit" name="add" class="btn btn-primary">Save Restaurant</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Restaurant Modal -->
    <?php if ($editRestaurant): 
        $editImages = json_decode($editRestaurant['images'], true);
        $editCuisines = json_decode($editRestaurant['cuisine_types'], true);
    ?>
    <div class="modal fade" id="editModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-pencil me-2"></i>Edit Restaurant</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="id" value="<?= $editRestaurant['id'] ?>">
                    <input type="hidden" name="existing_images" value="<?= htmlspecialchars($editRestaurant['images']) ?>">
                    <input type="hidden" name="approved" value="<?= $editRestaurant['approved'] ?>">
                    
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Restaurant Name <span class="text-danger">*</span></label>
                                <input type="text" name="name" class="form-control" 
                                       value="<?= htmlspecialchars($editRestaurant['name']) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Contact Number <span class="text-danger">*</span></label>
                                <input type="tel" name="contact" class="form-control" 
                                       value="<?= htmlspecialchars($editRestaurant['contact']) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Owner Name <span class="text-danger">*</span></label>
                                <input type="text" name="owner_name" class="form-control" 
                                       value="<?= htmlspecialchars($editRestaurant['owner_name']) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Owner Contact <span class="text-danger">*</span></label>
                                <input type="tel" name="owner_contact" class="form-control" 
                                       value="<?= htmlspecialchars($editRestaurant['owner_contact']) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Opening Hours <span class="text-danger">*</span></label>
                                <input type="text" name="opening_hours" class="form-control" 
                                       value="<?= htmlspecialchars($editRestaurant['opening_hours']) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Email Address <span class="text-danger">*</span></label>
                                <input type="email" name="email" class="form-control" 
                                       value="<?= htmlspecialchars($editRestaurant['email']) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Website</label>
                                <input type="url" name="website" class="form-control" 
                                       value="<?= htmlspecialchars($editRestaurant['website']) ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">New Password</label>
                                <input type="password" name="password" class="form-control" autocomplete="new-password">
                                <small class="text-muted">Leave blank to keep current password</small>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Cuisine Types <span class="text-danger">*</span></label>
                                <div class="border p-2 rounded" style="max-height: 150px; overflow-y: auto;">
                                    <?php $cuisines = ['Indian', 'Chinese', 'Italian', 'Mexican', 'Japanese', 'Thai', 'American', 'Mediterranean', 'French', 'Korean']; ?>
                                    <?php foreach ($cuisines as $cuisine): ?>
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="cuisine[]" 
                                                   value="<?= $cuisine ?>" <?= in_array($cuisine, $editCuisines) ? 'checked' : '' ?>>
                                            <label class="form-check-label"><?= $cuisine ?></label>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Address <span class="text-danger">*</span></label>
                                <textarea class="form-control" name="address" rows="3" required><?= 
                                    htmlspecialchars($editRestaurant['address']) ?></textarea>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Description</label>
                                <textarea class="form-control" name="description" rows="3"><?= 
                                    htmlspecialchars($editRestaurant['description']) ?></textarea>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Status <span class="text-danger">*</span></label>
                                <select class="form-select" name="status" required>
                                    <option value="Active" <?= $editRestaurant['status'] === 'Active' ? 'selected' : '' ?>>Active</option>
                                    <option value="Inactive" <?= $editRestaurant['status'] === 'Inactive' ? 'selected' : '' ?>>Inactive</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Restaurant Images</label>
                                <input type="file" name="images[]" multiple class="form-control" accept="image/*">
                                <?php if (!empty($editImages)): ?>
                                    <div class="mt-3">
                                        <h6>Existing Images:</h6>
                                        <div class="d-flex flex-wrap">
                                            <?php foreach ($editImages as $image): ?>
                                                <img src="<?= $image ?>" class="image-preview">
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <!-- Approval Section -->
                            <?php if (!$editRestaurant['approved']): ?>
                                <div class="col-12">
                                    <div class="p-3 bg-light border rounded">
                                        <h5><i class="bi bi-shield-check me-2"></i>Approval Action</h5>
                                        <p class="text-muted">This restaurant requires approval</p>
                                        <div class="d-flex gap-2">
                                            <a href="?approve=<?= $editRestaurant['id'] ?>" class="btn btn-success">
                                                <i class="bi bi-check-circle me-1"></i>Approve Restaurant
                                            </a>
                                            <a href="?reject=<?= $editRestaurant['id'] ?>" class="btn btn-danger" 
                                               onclick="return confirm('Are you sure you want to reject this restaurant?')">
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

    <!-- Restaurant Details Modal -->
    <?php if ($detailRestaurant): 
        $detailImages = json_decode($detailRestaurant['images'], true);
        $detailCuisines = json_decode($detailRestaurant['cuisine_types'], true);
    ?>
    <div class="modal fade" id="detailModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-info-circle me-2"></i>Restaurant Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-4">
                            <h5>Basic Information</h5>
                            <div class="detail-row">
                                <div class="detail-label">Name:</div>
                                <div class="detail-value"><?= htmlspecialchars($detailRestaurant['name']) ?></div>
                            </div>
                            <div class="detail-row">
                                <div class="detail-label">Contact:</div>
                                <div class="detail-value"><?= htmlspecialchars($detailRestaurant['contact']) ?></div>
                            </div>
                            <div class="detail-row">
                                <div class="detail-label">Owner:</div>
                                <div class="detail-value"><?= htmlspecialchars($detailRestaurant['owner_name']) ?></div>
                            </div>
                            <div class="detail-row">
                                <div class="detail-label">Owner Contact:</div>
                                <div class="detail-value"><?= htmlspecialchars($detailRestaurant['owner_contact']) ?></div>
                            </div>
                            <div class="detail-row">
                                <div class="detail-label">Email:</div>
                                <div class="detail-value"><?= htmlspecialchars($detailRestaurant['email']) ?></div>
                            </div>
                        </div>
                        
                        <div class="col-md-4">
                            <h5>Business Information</h5>
                            <div class="detail-row">
                                <div class="detail-label">Opening Hours:</div>
                                <div class="detail-value"><?= htmlspecialchars($detailRestaurant['opening_hours']) ?></div>
                            </div>
                            <div class="detail-row">
                                <div class="detail-label">Website:</div>
                                <div class="detail-value"><?= $detailRestaurant['website'] ? htmlspecialchars($detailRestaurant['website']) : 'N/A' ?></div>
                            </div>
                            <div class="detail-row">
                                <div class="detail-label">Cuisine Types:</div>
                                <div class="detail-value"><?= is_array($detailCuisines) ? implode(', ', $detailCuisines) : 'N/A' ?></div>
                            </div>
                            <div class="detail-row">
                                <div class="detail-label">Status:</div>
                                <div class="detail-value">
                                    <span class="badge bg-<?= $detailRestaurant['status'] === 'Active' ? 'success' : 'danger' ?>">
                                        <?= $detailRestaurant['status'] ?>
                                    </span>
                                </div>
                            </div>
                            <div class="detail-row">
                                <div class="detail-label">Approval:</div>
                                <div class="detail-value">
                                    <span class="badge bg-<?= $detailRestaurant['approved'] ? 'success' : 'warning' ?>">
                                        <?= $detailRestaurant['approved'] ? 'Approved' : 'Pending' ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-4">
                            <h5>Additional Information</h5>
                            <div class="detail-row">
                                <div class="detail-label">Added By:</div>
                                <div class="detail-value">
                                    <span class="badge bg-<?= $detailRestaurant['added_by'] === 'admin' ? 'primary' : 'secondary' ?>">
                                        <?= ucfirst($detailRestaurant['added_by']) ?>
                                    </span>
                                </div>
                            </div>
                            <div class="detail-row">
                                <div class="detail-label">Created At:</div>
                                <div class="detail-value"><?= date('M d, Y H:i', strtotime($detailRestaurant['created_at'])) ?></div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mt-4">
                        <h5>Address</h5>
                        <div class="p-3 bg-light rounded">
                            <?= nl2br(htmlspecialchars($detailRestaurant['address'])) ?>
                        </div>
                    </div>
                    
                    <div class="mt-4">
                        <h5>Description</h5>
                        <div class="p-3 bg-light rounded">
                            <?= $detailRestaurant['description'] ? nl2br(htmlspecialchars($detailRestaurant['description'])) : 'No description provided' ?>
                        </div>
                    </div>
                    
                    <?php if (!empty($detailImages)): ?>
                    <div class="mt-4">
                        <h5>Restaurant Images</h5>
                        <div class="d-flex flex-wrap">
                            <?php foreach ($detailImages as $image): ?>
                                <img src="<?= $image ?>" class="image-preview">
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
            <?php if ($editRestaurant): ?>
                new bootstrap.Modal(document.getElementById('editModal')).show();
            <?php endif; ?>
            
            // Show details modal if viewing details
            <?php if ($detailRestaurant): ?>
                new bootstrap.Modal(document.getElementById('detailModal')).show();
            <?php endif; ?>
            
            // Auto switch to pending tab if coming from approval process
            if (urlParams.get('pending') === '1') {
                const pendingTab = new bootstrap.Tab(document.getElementById('pending-tab'));
                pendingTab.show();
            }
            
            // Reset form when add modal is shown
            const addModal = document.getElementById('addRestaurantModal');
            addModal.addEventListener('show.bs.modal', function () {
                document.getElementById("addRestaurantForm").reset();
            });
        });
    </script>
</body>
</html>