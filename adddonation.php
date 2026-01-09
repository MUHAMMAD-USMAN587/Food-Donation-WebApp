<?php
session_start();

// Database Configuration
$servername = "localhost";
$dbname = "foodbridge";
$username = "root";
$password = "";

// Initialize Variables
$errors = [];
$success = '';
$donations = [];
$restaurants = [];
$ngos = [];
$stats = [
    'total' => 0,
    'active_restaurants' => 0,
    'ngo_partners' => 0,
    'available_donations' => 0
];

try {
    // Database Connection
    $pdo = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Create tables if they don't exist
$pdo->query("CREATE TABLE IF NOT EXISTS restaurants (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    address TEXT NOT NULL,
    phone VARCHAR(20) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

$pdo->query("CREATE TABLE IF NOT EXISTS ngos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    contact_person VARCHAR(255) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    email VARCHAR(255) NOT NULL,
    address TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

$pdo->query("CREATE TABLE IF NOT EXISTS donations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    restaurant_id INT NOT NULL,
    ngo_id INT,
    food_item VARCHAR(255) NOT NULL,
    quantity INT NOT NULL,
    unit VARCHAR(50) NOT NULL,
    description TEXT,
    expiry_date DATE,
    pickup_time DATETIME NOT NULL,
    status ENUM('Available', 'Assigned', 'Pending', 'Completed', 'Cancelled') DEFAULT 'Available',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

// Add sample data if tables are empty
$result = $pdo->query("SELECT COUNT(*) AS count FROM donations")->fetch();
if ($result['count'] == 0) {
    // Insert sample restaurants
    $pdo->query("INSERT INTO restaurants (name, email, password, address, phone) VALUES 
        ('Gourmet Delight', 'contact@gourmetdelight.com', '".password_hash('password123', PASSWORD_DEFAULT)."', '123 Food Street, Culinary City', '(555) 123-4567'),
        ('Pizza Palace', 'info@pizzapalace.com', '".password_hash('password123', PASSWORD_DEFAULT)."', '456 Pizza Avenue, Foodville', '(555) 234-5678'),
        ('Burger Barn', 'contact@burgerbarn.com', '".password_hash('password123', PASSWORD_DEFAULT)."', '789 Burger Lane, Fastfood City', '(555) 345-6789')");
    
    // Insert sample NGOs
    $pdo->query("INSERT INTO ngos (name, contact_person, phone, email, address) VALUES 
        ('Food for All', 'Jane Smith', '(555) 987-6543', 'jane@foodforall.org', '789 Charity Lane, Helping City'),
        ('Share A Meal', 'Robert Johnson', '(555) 456-7890', 'robert@shareameal.org', '321 Compassion Road, Caring Town'),
        ('Hope Kitchen', 'Maria Garcia', '(555) 234-5678', 'maria@hopekitchen.org', '654 Generosity Street, Kindness Village')");
    
    // Insert sample donations with corrected status flow
    $pdo->query("INSERT INTO donations (restaurant_id, ngo_id, food_item, quantity, unit, description, expiry_date, pickup_time, status) VALUES 
        (1, 1, 'Vegetable Curry', 15, 'meals', 'Freshly prepared vegetarian meals', CURDATE() + INTERVAL 3 DAY, NOW() + INTERVAL 1 DAY, 'Completed'),
        (2, 2, 'Pizzas', 10, 'pcs', 'Assorted vegetarian pizzas', CURDATE() + INTERVAL 2 DAY, NOW() + INTERVAL 2 DAY, 'Assigned'),
        (3, NULL, 'Burgers', 20, 'meals', 'Chicken and veggie burgers', CURDATE() + INTERVAL 1 DAY, NOW() + INTERVAL 3 DAY, 'Available')");
}

// Handle Form Submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    // Add Donation
    if ($action === 'add_donation') {
        $formData = [
            'restaurant_id' => (int)$_POST['restaurant_id'],
            'ngo_id' => (int)$_POST['ngo_id'],
            'food_item' => $_POST['food_item'] ?? '',
            'quantity' => (int)$_POST['quantity_number'],
            'unit' => $_POST['quantity_unit'] ?? '',
            'description' => $_POST['description'] ?? '',
            'expiry_date' => $_POST['expiry_date'] ?? '',
            'pickup_time' => $_POST['pickup_time'] ?? '',
            'status' => $_POST['status'] ?? 'Available'
        ];

        // Validation
        if ($formData['restaurant_id'] <= 0) $errors[] = "Select a restaurant";
        if (empty($formData['food_item'])) $errors[] = "Food item is required";
        if ($formData['quantity'] <= 0) $errors[] = "Quantity must be greater than zero";
        if (empty($formData['unit'])) $errors[] = "Quantity unit is required";
        if (empty($formData['pickup_time'])) $errors[] = "Pickup time is required";

        if (empty($errors)) {
            try {
                // Automatically set status based on NGO assignment
                $status = 'Available';
                if ($formData['ngo_id'] > 0) {
                    $status = 'Assigned';
                }
                
                $stmt = $pdo->prepare("INSERT INTO donations 
                    (restaurant_id, ngo_id, food_item, quantity, unit, description, expiry_date, pickup_time, status)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                
                $stmt->execute([
                    $formData['restaurant_id'],
                    $formData['ngo_id'] > 0 ? $formData['ngo_id'] : null,
                    $formData['food_item'],
                    $formData['quantity'],
                    $formData['unit'],
                    $formData['description'],
                    $formData['expiry_date'] ?: null,
                    $formData['pickup_time'],
                    $status // Use the determined status
                ]);

                $success = "Donation added successfully!";
            } catch(PDOException $e) {
                $errors[] = "Error saving donation: " . $e->getMessage();
            }
        }
    }
    // Delete Donation
    elseif ($action === 'delete_donation') {
        $donation_id = (int)$_POST['donation_id'];
        
        if ($donation_id > 0) {
            try {
                $stmt = $pdo->prepare("DELETE FROM donations WHERE id = ?");
                $stmt->execute([$donation_id]);
                $success = "Donation deleted successfully!";
            } catch(PDOException $e) {
                $errors[] = "Error deleting donation: " . $e->getMessage();
            }
        } else {
            $errors[] = "Invalid donation ID";
        }
    }
    // Update Donation Status - NEW: Automatically set to Completed when NGO accepts
    elseif ($action === 'update_status') {
        $donation_id = (int)$_POST['donation_id'];
        $new_status = $_POST['new_status'] ?? '';
        $ngo_id = (int)($_POST['ngo_id'] ?? 0); // Get NGO ID if provided
        
        $valid_statuses = ['Available', 'Assigned', 'Pending', 'Completed', 'Cancelled'];
        
        if ($donation_id <= 0) {
            $errors[] = "Invalid donation ID";
        } elseif (!in_array($new_status, $valid_statuses)) {
            $errors[] = "Invalid status selected";
        }
        
        if (empty($errors)) {
            try {
                // If NGO is accepting the donation, automatically set status to Completed
                if ($ngo_id > 0) {
                    $new_status = 'Completed';
                }
                
                // If status is being set to Assigned, ensure an NGO is selected
                if ($new_status === 'Assigned') {
                    $donation = $pdo->query("SELECT ngo_id FROM donations WHERE id = $donation_id")->fetch();
                    if (!$donation || !$donation['ngo_id']) {
                        $errors[] = "Please assign an NGO before setting status to Assigned";
                    }
                }
                
                if (empty($errors)) {
                    $stmt = $pdo->prepare("UPDATE donations SET status = ? WHERE id = ?");
                    $stmt->execute([$new_status, $donation_id]);
                    $success = "Donation status updated successfully!";
                }
            } catch(PDOException $e) {
                $errors[] = "Error updating donation status: " . $e->getMessage();
            }
        }
    }
    // NEW: Handle NGO accepting a donation
    elseif ($action === 'accept_donation') {
        $donation_id = (int)$_POST['donation_id'];
        $ngo_id = (int)$_POST['ngo_id'];
        
        if ($donation_id <= 0) {
            $errors[] = "Invalid donation ID";
        } elseif ($ngo_id <= 0) {
            $errors[] = "Invalid NGO ID";
        }
        
        if (empty($errors)) {
            try {
                // Set status to Completed and assign NGO
                $stmt = $pdo->prepare("UPDATE donations SET status = 'Completed', ngo_id = ? WHERE id = ?");
                $stmt->execute([$ngo_id, $donation_id]);
                $success = "Donation accepted by NGO! Status set to Completed.";
            } catch(PDOException $e) {
                $errors[] = "Error accepting donation: " . $e->getMessage();
            }
        }
    }
}

// Fetch Data
try {
    // Get donations
    $search = $_GET['search'] ?? '';
    $statusFilter = $_GET['status'] ?? '';
    $where = [];
    $params = [];
    
    if (!empty($search)) {
        $where[] = "(d.id LIKE :search OR r.name LIKE :search OR n.name LIKE :search OR d.food_item LIKE :search)";
        $params['search'] = "%$search%";
    }
    
    if (!empty($statusFilter)) {
        $where[] = "d.status = :status";
        $params['status'] = $statusFilter;
    }
    
    $whereClause = $where ? " WHERE " . implode(" AND ", $where) : "";
    
    $query = "SELECT d.*, r.name AS restaurant_name, n.name AS ngo_name 
              FROM donations d
              LEFT JOIN restaurants r ON d.restaurant_id = r.id
              LEFT JOIN ngos n ON d.ngo_id = n.id
              $whereClause
              ORDER BY d.created_at DESC";
    
    $stmt = $pdo->prepare($query);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->execute();
    $donations = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get statistics
    $stats['total'] = $pdo->query("SELECT COUNT(*) FROM donations")->fetchColumn();
    $stats['active_restaurants'] = $pdo->query("SELECT COUNT(*) FROM restaurants")->fetchColumn();
    $stats['ngo_partners'] = $pdo->query("SELECT COUNT(*) FROM ngos")->fetchColumn();
    $stats['available_donations'] = $pdo->query("SELECT COUNT(*) FROM donations WHERE status = 'Available'")->fetchColumn();

    // Get dropdown data
    $restaurants = $pdo->query("SELECT id, name FROM restaurants")->fetchAll();
    $ngos = $pdo->query("SELECT id, name FROM ngos")->fetchAll();

} catch(PDOException $e) {
    $errors[] = "Database error: " . $e->getMessage();
}

// Get donation details for modal
$detailDonation = null;
if (isset($_GET['view'])) {
    $donationId = (int)$_GET['view'];
    try {
        $stmt = $pdo->prepare("SELECT d.*, r.name AS restaurant_name, n.name AS ngo_name 
                               FROM donations d
                               LEFT JOIN restaurants r ON d.restaurant_id = r.id
                               LEFT JOIN ngos n ON d.ngo_id = n.id
                               WHERE d.id = ?");
        $stmt->execute([$donationId]);
        $detailDonation = $stmt->fetch();
    } catch(PDOException $e) {
        $errors[] = "Error fetching donation details: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Donation Management - FoodShare</title>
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
        .stat-card.restaurants { background: linear-gradient(135deg, #ffd166, #f8961e); }
        .stat-card.ngos { background: linear-gradient(135deg, #06d6a0, #048a81); }
        .stat-card.available { background: linear-gradient(135deg, #118ab2, #073b4c); }
        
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
        
        .badge-available {
            background-color: #118ab2;
            color: white;
        }
        
        .badge-assigned {
            background-color: #4361ee;
            color: white;
        }
        
        .badge-pending {
            background-color: #ffd166;
            color: #333;
        }
        
        .badge-completed {
            background-color: #06d6a0;
            color: white;
        }
        
        .badge-cancelled {
            background-color: #ef476f;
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
        
        .food-item {
            padding: 5px 10px;
            border-radius: 15px;
            font-size: 0.85rem;
            margin: 3px;
            display: inline-block;
            background: rgba(67, 97, 238, 0.1);
            color: var(--primary);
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
        
        .detail-view {
            background-color: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            margin-bottom: 25px;
        }
        
        .detail-header {
            border-bottom: 2px solid #eaeaea;
            padding-bottom: 15px;
            margin-bottom: 20px;
        }
        
        /* Quantity input styling */
        .quantity-unit-container {
            display: flex;
            gap: 10px;
        }
        
        .quantity-input {
            flex: 2;
        }
        
        .unit-select {
            flex: 1;
            min-width: 120px;
        }
        
        @media (max-width: 768px) {
            .quantity-unit-container {
                flex-direction: column;
            }
        }
        
        .status-selector {
            display: flex;
            gap: 5px;
            flex-wrap: wrap;
        }
        
        .status-btn {
            border: 1px solid #ddd;
            border-radius: 5px;
            padding: 3px 8px;
            font-size: 0.85rem;
            cursor: pointer;
            transition: all 0.2s;
        }
        
        .status-btn:hover {
            background-color: #f8f9fa;
        }
        
        .status-btn.active {
            background-color: #4361ee;
            color: white;
            border-color: #4361ee;
        }
        
        /* NEW: Accept button styling */
        .btn-accept {
            background-color: #06d6a0;
            color: white;
            border: none;
        }
        
        .btn-accept:hover {
            background-color: #05b58b;
            color: white;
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
                        <li class="nav-item"><a class="nav-link" href="addngo.php"><i class="bi bi-people-fill me-2"></i>NGOs</a></li>
                        <li class="nav-item"><a class="nav-link active" href="adddonation.php"><i class="bi bi-basket me-2"></i>Donations</a></li>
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
                            <h1><i class="bi bi-basket me-3"></i>Donation Management</h1>
                            <p class="mb-0">Manage food donations, assign NGOs, and track status</p>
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

                <?php if (!empty($success)): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <h5><i class="bi bi-check-circle me-2"></i>Success</h5>
                    <?= htmlspecialchars($success) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>

                <!-- Statistics -->
                <div class="row">
                    <div class="col-md-3">
                        <div class="stat-card total">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h5>Total Donations</h5>
                                    <h2><?= number_format($stats['total']) ?></h2>
                                </div>
                                <i class="bi bi-basket fs-1 opacity-75"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card restaurants">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h5>Restaurants</h5>
                                    <h2><?= $stats['active_restaurants'] ?></h2>
                                </div>
                                <i class="bi bi-shop fs-1 opacity-75"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card ngos">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h5>NGO Partners</h5>
                                    <h2><?= $stats['ngo_partners'] ?></h2>
                                </div>
                                <i class="bi bi-people-fill fs-1 opacity-75"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card available">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h5>Available Donations</h5>
                                    <h2><?= $stats['available_donations'] ?></h2>
                                </div>
                                <i class="bi bi-box-seam fs-1 opacity-75"></i>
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
                                    <h5 class="mb-0">Donation Actions</h5>
                                    <div>
                                        <button class="btn btn-primary me-2" data-bs-toggle="modal" data-bs-target="#addDonationModal">
                                            <i class="bi bi-plus-circle me-1"></i> New Donation
                                        </button>
                                        <button class="btn btn-outline-primary">
                                            <i class="bi bi-download me-1"></i> Export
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
                                       placeholder="Search donations..." value="<?= htmlspecialchars($search) ?>">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <select class="form-select" name="status">
                                <option value="">All Statuses</option>
                                <option value="Available" <?= $statusFilter === 'Available' ? 'selected' : '' ?>>Available</option>
                                <option value="Assigned" <?= $statusFilter === 'Assigned' ? 'selected' : '' ?>>Assigned</option>
                                <option value="Pending" <?= $statusFilter === 'Pending' ? 'selected' : '' ?>>Pending</option>
                                <option value="Completed" <?= $statusFilter === 'Completed' ? 'selected' : '' ?>>Completed</option>
                                <option value="Cancelled" <?= $statusFilter === 'Cancelled' ? 'selected' : '' ?>>Cancelled</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <button type="submit" class="btn btn-primary w-100">Apply Filters</button>
                        </div>
                    </form>
                </div>

                <!-- Donation Tabs -->
                <ul class="nav nav-tabs" id="donationStatusTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="all-tab" data-bs-toggle="tab" data-bs-target="#all" type="button" role="tab">All Donations</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="available-tab" data-bs-toggle="tab" data-bs-target="#available" type="button" role="tab">
                            Available <span class="badge bg-primary ms-2"><?= $stats['available_donations'] ?></span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="assigned-tab" data-bs-toggle="tab" data-bs-target="#assigned" type="button" role="tab">Assigned</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="completed-tab" data-bs-toggle="tab" data-bs-target="#completed" type="button" role="tab">Completed</button>
                    </li>
                </ul>

                <div class="tab-content" id="donationStatusTabsContent">
                    <!-- All Donations Tab -->
                    <div class="tab-pane fade show active" id="all" role="tabpanel">
                        <div class="card">
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-hover align-middle">
                                        <thead>
                                            <tr>
                                                <th>#</th>
                                                <th>Restaurant</th>
                                                <th>Food Item</th>
                                                <th>Quantity</th>
                                                <th>Pickup Time</th>
                                                <th>NGO</th>
                                                <th>Status</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($donations as $donation): ?>
                                            <tr>
                                                <td>#<?= $donation['id'] ?></td>
                                                <td><?= htmlspecialchars($donation['restaurant_name']) ?></td>
                                                <td>
                                                    <span class="food-item"><?= htmlspecialchars($donation['food_item']) ?></span>
                                                </td>
                                                <td><strong><?= $donation['quantity'] ?> <?= $donation['unit'] ?></strong></td>
                                                <td><?= date('M d, Y H:i', strtotime($donation['pickup_time'])) ?></td>
                                                <td><?= htmlspecialchars($donation['ngo_name'] ?? 'Unassigned') ?></td>
                                                <td>
                                                    <?php 
                                                    $badgeClass = 'badge ';
                                                    if ($donation['status'] === 'Available') {
                                                        $badgeClass .= 'badge-available';
                                                    } elseif ($donation['status'] === 'Assigned') {
                                                        $badgeClass .= 'badge-assigned';
                                                    } elseif ($donation['status'] === 'Pending') {
                                                        $badgeClass .= 'badge-pending';
                                                    } elseif ($donation['status'] === 'Completed') {
                                                        $badgeClass .= 'badge-completed';
                                                    } elseif ($donation['status'] === 'Cancelled') {
                                                        $badgeClass .= 'badge-cancelled';
                                                    } else {
                                                        $badgeClass .= 'bg-secondary';
                                                    }
                                                    ?>
                                                    <span class="<?= $badgeClass ?>"><?= $donation['status'] ?></span>
                                                </td>
                                                <td>
                                                    <div class="action-buttons">
                                                        <a href="?view=<?= $donation['id'] ?>" class="btn btn-sm btn-info btn-action" 
                                                           title="View Details">
                                                            <i class="bi bi-eye"></i>
                                                        </a>
                                                        <form method="POST" class="d-inline">
                                                            <input type="hidden" name="action" value="delete_donation">
                                                            <input type="hidden" name="donation_id" value="<?= $donation['id'] ?>">
                                                            <button type="submit" class="btn btn-sm btn-danger btn-action" 
                                                                    onclick="return confirm('Are you sure you want to delete this donation?')">
                                                                <i class="bi bi-trash"></i>
                                                            </button>
                                                        </form>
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

                    <!-- Available Tab -->
                    <div class="tab-pane fade" id="available" role="tabpanel">
                        <div class="card">
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-hover align-middle">
                                        <thead>
                                            <tr>
                                                <th>#</th>
                                                <th>Restaurant</th>
                                                <th>Food Item</th>
                                                <th>Quantity</th>
                                                <th>Pickup Time</th>
                                                <th>NGO</th>
                                                <th>Status</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php 
                                            try {
                                                $stmt = $pdo->prepare("SELECT d.*, r.name AS restaurant_name, n.name AS ngo_name 
                                                                      FROM donations d
                                                                      JOIN restaurants r ON d.restaurant_id = r.id
                                                                      LEFT JOIN ngos n ON d.ngo_id = n.id
                                                                      WHERE d.status = 'Available'");
                                                $stmt->execute();
                                                $availableDonations = $stmt->fetchAll();
                                                
                                                if (count($availableDonations) > 0): 
                                                    foreach ($availableDonations as $donation): ?>
                                                    <tr>
                                                        <td>#<?= $donation['id'] ?></td>
                                                        <td><?= htmlspecialchars($donation['restaurant_name']) ?></td>
                                                        <td>
                                                            <span class="food-item"><?= htmlspecialchars($donation['food_item']) ?></span>
                                                        </td>
                                                        <td><strong><?= $donation['quantity'] ?> <?= $donation['unit'] ?></strong></td>
                                                        <td><?= date('M d, Y H:i', strtotime($donation['pickup_time'])) ?></td>
                                                        <td><?= htmlspecialchars($donation['ngo_name'] ?? 'Unassigned') ?></td>
                                                        <td>
                                                            <span class="badge badge-available">Available</span>
                                                        </td>
                                                        <td>
                                                            <div class="action-buttons">
                                                                <a href="?view=<?= $donation['id'] ?>" class="btn btn-sm btn-info btn-action" 
                                                                   title="View Details">
                                                                    <i class="bi bi-eye"></i>
                                                                </a>
                                                                <form method="POST" class="d-inline">
                                                                    <input type="hidden" name="action" value="delete_donation">
                                                                    <input type="hidden" name="donation_id" value="<?= $donation['id'] ?>">
                                                                    <button type="submit" class="btn btn-sm btn-danger btn-action" 
                                                                            onclick="return confirm('Are you sure?')">
                                                                        <i class="bi bi-trash"></i>
                                                                    </button>
                                                                </form>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                    <?php endforeach; 
                                                else: ?>
                                                    <tr>
                                                        <td colspan="8" class="text-center py-4">
                                                            <div class="alert alert-info mb-0">
                                                                <i class="bi bi-info-circle me-2"></i> No available donations
                                                            </div>
                                                        </td>
                                                    </tr>
                                                <?php endif;
                                            } catch(PDOException $e) {
                                                echo '<tr><td colspan="8" class="text-center py-4"><div class="alert alert-danger">Error: '.$e->getMessage().'</div></td></tr>';
                                            }
                                            ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Assigned Tab -->
                    <div class="tab-pane fade" id="assigned" role="tabpanel">
                        <div class="card">
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-hover align-middle">
                                        <thead>
                                            <tr>
                                                <th>#</th>
                                                <th>Restaurant</th>
                                                <th>Food Item</th>
                                                <th>Quantity</th>
                                                <th>Pickup Time</th>
                                                <th>NGO</th>
                                                <th>Status</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php 
                                            try {
                                                $stmt = $pdo->prepare("SELECT d.*, r.name AS restaurant_name, n.name AS ngo_name 
                                                                      FROM donations d
                                                                      JOIN restaurants r ON d.restaurant_id = r.id
                                                                      LEFT JOIN ngos n ON d.ngo_id = n.id
                                                                      WHERE d.status = 'Assigned'");
                                                $stmt->execute();
                                                $assignedDonations = $stmt->fetchAll();
                                                
                                                if (count($assignedDonations) > 0): 
                                                    foreach ($assignedDonations as $donation): ?>
                                                    <tr>
                                                        <td>#<?= $donation['id'] ?></td>
                                                        <td><?= htmlspecialchars($donation['restaurant_name']) ?></td>
                                                        <td>
                                                            <span class="food-item"><?= htmlspecialchars($donation['food_item']) ?></span>
                                                        </td>
                                                        <td><strong><?= $donation['quantity'] ?> <?= $donation['unit'] ?></strong></td>
                                                        <td><?= date('M d, Y H:i', strtotime($donation['pickup_time'])) ?></td>
                                                        <td><?= htmlspecialchars($donation['ngo_name'] ?? 'Unassigned') ?></td>
                                                        <td>
                                                            <span class="badge badge-assigned">Assigned</span>
                                                        </td>
                                                        <td>
                                                            <div class="action-buttons">
                                                                <a href="?view=<?= $donation['id'] ?>" class="btn btn-sm btn-info btn-action" 
                                                                   title="View Details">
                                                                    <i class="bi bi-eye"></i>
                                                                </a>
                                                                <!-- NEW: Accept button for NGO to complete donation -->
                                                                <form method="POST" class="d-inline">
                                                                    <input type="hidden" name="action" value="accept_donation">
                                                                    <input type="hidden" name="donation_id" value="<?= $donation['id'] ?>">
                                                                    <input type="hidden" name="ngo_id" value="<?= $donation['ngo_id'] ?>">
                                                                    <button type="submit" class="btn btn-sm btn-accept btn-action" 
                                                                            title="Accept Donation">
                                                                        <i class="bi bi-check-circle"></i> Accept
                                                                    </button>
                                                                </form>
                                                                <form method="POST" class="d-inline">
                                                                    <input type="hidden" name="action" value="delete_donation">
                                                                    <input type="hidden" name="donation_id" value="<?= $donation['id'] ?>">
                                                                    <button type="submit" class="btn btn-sm btn-danger btn-action" 
                                                                            onclick="return confirm('Are you sure?')">
                                                                        <i class="bi bi-trash"></i>
                                                                    </button>
                                                                </form>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                    <?php endforeach; 
                                                else: ?>
                                                    <tr>
                                                        <td colspan="8" class="text-center py-4">
                                                            <div class="alert alert-info mb-0">
                                                                <i class="bi bi-info-circle me-2"></i> No assigned donations
                                                            </div>
                                                        </td>
                                                    </tr>
                                                <?php endif;
                                            } catch(PDOException $e) {
                                                echo '<tr><td colspan="8" class="text-center py-4"><div class="alert alert-danger">Error: '.$e->getMessage().'</div></td></tr>';
                                            }
                                            ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Completed Tab -->
                    <div class="tab-pane fade" id="completed" role="tabpanel">
                        <div class="card">
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-hover align-middle">
                                        <thead>
                                            <tr>
                                                <th>#</th>
                                                <th>Restaurant</th>
                                                <th>Food Item</th>
                                                <th>Quantity</th>
                                                <th>Pickup Time</th>
                                                <th>NGO</th>
                                                <th>Status</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php 
                                            try {
                                                $stmt = $pdo->prepare("SELECT d.*, r.name AS restaurant_name, n.name AS ngo_name 
                                                                      FROM donations d
                                                                      JOIN restaurants r ON d.restaurant_id = r.id
                                                                      LEFT JOIN ngos n ON d.ngo_id = n.id
                                                                      WHERE d.status = 'Completed'");
                                                $stmt->execute();
                                                $completedDonations = $stmt->fetchAll();
                                                
                                                if (count($completedDonations) > 0): 
                                                    foreach ($completedDonations as $donation): ?>
                                                    <tr>
                                                        <td>#<?= $donation['id'] ?></td>
                                                        <td><?= htmlspecialchars($donation['restaurant_name']) ?></td>
                                                        <td>
                                                            <span class="food-item"><?= htmlspecialchars($donation['food_item']) ?></span>
                                                        </td>
                                                        <td><strong><?= $donation['quantity'] ?> <?= $donation['unit'] ?></strong></td>
                                                        <td><?= date('M d, Y H:i', strtotime($donation['pickup_time'])) ?></td>
                                                        <td><?= htmlspecialchars($donation['ngo_name'] ?? 'Unassigned') ?></td>
                                                        <td>
                                                            <span class="badge badge-completed">Completed</span>
                                                        </td>
                                                        <td>
                                                            <div class="action-buttons">
                                                                <a href="?view=<?= $donation['id'] ?>" class="btn btn-sm btn-info btn-action" 
                                                                   title="View Details">
                                                                    <i class="bi bi-eye"></i>
                                                                </a>
                                                                <form method="POST" class="d-inline">
                                                                    <input type="hidden" name="action" value="delete_donation">
                                                                    <input type="hidden" name="donation_id" value="<?= $donation['id'] ?>">
                                                                    <button type="submit" class="btn btn-sm btn-danger btn-action" 
                                                                            onclick="return confirm('Are you sure?')">
                                                                        <i class="bi bi-trash"></i>
                                                                    </button>
                                                                </form>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                    <?php endforeach; 
                                                else: ?>
                                                    <tr>
                                                        <td colspan="8" class="text-center py-4">
                                                            <div class="alert alert-info mb-0">
                                                                <i class="bi bi-info-circle me-2"></i> No completed donations
                                                            </div>
                                                        </td>
                                                    </tr>
                                                <?php endif;
                                            } catch(PDOException $e) {
                                                echo '<tr><td colspan="8" class="text-center py-4"><div class="alert alert-danger">Error: '.$e->getMessage().'</div></td></tr>';
                                            }
                                            ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Detail View Section -->
                <?php if($detailDonation): ?>
                <div class="detail-view">
                    <div class="d-flex justify-content-between align-items-center detail-header">
                        <h3>Donation Details</h3>
                        <div>
                            <a href="adddonation.php" class="btn btn-secondary">Back to List</a>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="detail-row">
                                <div class="detail-label">ID:</div>
                                <div class="detail-value">#<?= $detailDonation['id'] ?></div>
                            </div>
                            
                            <div class="detail-row">
                                <div class="detail-label">Restaurant:</div>
                                <div class="detail-value"><?= htmlspecialchars($detailDonation['restaurant_name']) ?></div>
                            </div>
                            
                            <div class="detail-row">
                                <div class="detail-label">NGO:</div>
                                <div class="detail-value"><?= htmlspecialchars($detailDonation['ngo_name'] ?? 'Unassigned') ?></div>
                            </div>
                            
                            <div class="detail-row">
                                <div class="detail-label">Quantity:</div>
                                <div class="detail-value"><?= $detailDonation['quantity'] ?> <?= $detailDonation['unit'] ?></div>
                            </div>
                            
                            <div class="detail-row">
                                <div class="detail-label">Status:</div>
                                <div class="detail-value">
                                    <?php 
                                    $badgeClass = 'badge ';
                                    if ($detailDonation['status'] === 'Available') {
                                        $badgeClass .= 'badge-available';
                                    } elseif ($detailDonation['status'] === 'Assigned') {
                                        $badgeClass .= 'badge-assigned';
                                    } elseif ($detailDonation['status'] === 'Pending') {
                                        $badgeClass .= 'badge-pending';
                                    } elseif ($detailDonation['status'] === 'Completed') {
                                        $badgeClass .= 'badge-completed';
                                    } elseif ($detailDonation['status'] === 'Cancelled') {
                                        $badgeClass .= 'badge-cancelled';
                                    } else {
                                        $badgeClass .= 'bg-secondary';
                                    }
                                    ?>
                                    <span class="<?= $badgeClass ?>"><?= $detailDonation['status'] ?></span>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="detail-row">
                                <div class="detail-label">Pickup Time:</div>
                                <div class="detail-value"><?= date('M d, Y H:i', strtotime($detailDonation['pickup_time'])) ?></div>
                            </div>
                            
                            <div class="detail-row">
                                <div class="detail-label">Expiry Date:</div>
                                <div class="detail-value">
                                    <?= $detailDonation['expiry_date'] ? date('M d, Y', strtotime($detailDonation['expiry_date'])) : 'N/A' ?>
                                </div>
                            </div>
                            
                            <div class="detail-row">
                                <div class="detail-label">Created At:</div>
                                <div class="detail-value"><?= date('M d, Y H:i', strtotime($detailDonation['created_at'])) ?></div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="detail-row">
                        <div class="detail-label">Food Item:</div>
                        <div class="detail-value">
                            <span class="food-item"><?= htmlspecialchars($detailDonation['food_item']) ?></span>
                        </div>
                    </div>
                    
                    <div class="detail-row">
                        <div class="detail-label">Description:</div>
                        <div class="detail-value">
                            <?= $detailDonation['description'] ? nl2br(htmlspecialchars($detailDonation['description'])) : 'No description provided' ?>
                        </div>
                    </div>
                    
                    <div class="d-flex justify-content-between align-items-center mt-4">
                        <div>
                            <h5>Update Status:</h5>
                            <form method="POST" class="d-inline">
                                <input type="hidden" name="action" value="update_status">
                                <input type="hidden" name="donation_id" value="<?= $detailDonation['id'] ?>">
                                
                                <div class="status-selector mb-3">
                                    <button type="button" class="status-btn <?= $detailDonation['status'] === 'Available' ? 'active' : '' ?>" data-status="Available">Available</button>
                                    <button type="button" class="status-btn <?= $detailDonation['status'] === 'Assigned' ? 'active' : '' ?>" data-status="Assigned">Assigned</button>
                                    <button type="button" class="status-btn <?= $detailDonation['status'] === 'Pending' ? 'active' : '' ?>" data-status="Pending">Pending</button>
                                    <button type="button" class="status-btn <?= $detailDonation['status'] === 'Completed' ? 'active' : '' ?>" data-status="Completed">Completed</button>
                                    <button type="button" class="status-btn <?= $detailDonation['status'] === 'Cancelled' ? 'active' : '' ?>" data-status="Cancelled">Cancelled</button>
                                </div>
                                
                                <input type="hidden" name="new_status" id="new_status" value="<?= $detailDonation['status'] ?>">
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-arrow-repeat me-1"></i> Update Status
                                </button>
                            </form>
                        </div>
                        
                        <!-- NEW: Accept button for NGO in details view -->
                        <?php if($detailDonation['status'] === 'Assigned' && $detailDonation['ngo_id']): ?>
                        <form method="POST" class="d-inline">
                            <input type="hidden" name="action" value="accept_donation">
                            <input type="hidden" name="donation_id" value="<?= $detailDonation['id'] ?>">
                            <input type="hidden" name="ngo_id" value="<?= $detailDonation['ngo_id'] ?>">
                            <button type="submit" class="btn btn-accept">
                                <i class="bi bi-check-circle me-1"></i> Accept Donation
                            </button>
                        </form>
                        <?php endif; ?>
                        
                        <form method="POST" class="d-inline">
                            <input type="hidden" name="action" value="delete_donation">
                            <input type="hidden" name="donation_id" value="<?= $detailDonation['id'] ?>">
                            <button type="submit" class="btn btn-danger" 
                                    onclick="return confirm('Are you sure you want to delete this donation?')">
                                <i class="bi bi-trash me-1"></i> Delete Donation
                            </button>
                        </form>
                    </div>
                </div>
                <?php endif; ?>
            </main>
        </div>
    </div>

    <!-- Add Donation Modal -->
    <div class="modal fade" id="addDonationModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-plus-circle me-2"></i>Create New Donation</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <input type="hidden" name="action" value="add_donation">
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Restaurant *</label>
                                <select class="form-select" name="restaurant_id" required>
                                    <option value="">Select Restaurant</option>
                                    <?php foreach ($restaurants as $restaurant): ?>
                                    <option value="<?= $restaurant['id'] ?>">
                                        <?= htmlspecialchars($restaurant['name']) ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label">Assign NGO</label>
                                <select class="form-select" name="ngo_id">
                                    <option value="">Select NGO (Optional)</option>
                                    <?php foreach ($ngos as $ngo): ?>
                                    <option value="<?= $ngo['id'] ?>">
                                        <?= htmlspecialchars($ngo['name']) ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="col-md-12">
                                <label class="form-label">Food Item *</label>
                                <input type="text" class="form-control" name="food_item" 
                                       placeholder="e.g., Vegetable Curry" required>
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label">Quantity *</label>
                                <div class="quantity-unit-container">
                                    <input type="number" class="form-control quantity-input" name="quantity_number" min="1" value="1" required>
                                    <select class="form-select unit-select" name="quantity_unit" required>
                                        <option value="plate">Plates</option>
                                        <option value="kg">Kilograms (kg)</option>
                                        <option value="meal">Meals</option>
                                        <option value="container">Containers</option>
                                        <option value="pack">Packs</option>
                                        <option value="serving">Servings</option>
                                        <option value="piece">Pieces</option>
                                        <option value="box">Boxes</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label">Expiry Date</label>
                                <input type="date" class="form-control" name="expiry_date">
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label">Pickup Time *</label>
                                <input type="datetime-local" class="form-control" name="pickup_time" required>
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label">Status *</label>
                                <select class="form-select" name="status" required>
                                    <option value="Available" selected>Available</option>
                                    <option value="Assigned">Assigned</option>
                                    <option value="Pending">Pending</option>
                                    <option value="Completed">Completed</option>
                                    <option value="Cancelled">Cancelled</option>
                                </select>
                            </div>
                            
                            <div class="col-md-12">
                                <label class="form-label">Description</label>
                                <textarea class="form-control" name="description" rows="3" 
                                          placeholder="Any special notes about the food"></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Create Donation</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Set default pickup time to today 2 hours from now
        const now = new Date();
        now.setHours(now.getHours() + 2);
        
        // Format to datetime-local string
        const year = now.getFullYear();
        const month = String(now.getMonth() + 1).padStart(2, '0');
        const day = String(now.getDate()).padStart(2, '0');
        const hours = String(now.getHours()).padStart(2, '0');
        const minutes = String(now.getMinutes()).padStart(2, '0');
        
        document.querySelector('input[name="pickup_time"]').value = `${year}-${month}-${day}T${hours}:${minutes}`;
        
        // Set expiry date to tomorrow by default
        const tomorrow = new Date();
        tomorrow.setDate(tomorrow.getDate() + 1);
        const expiryYear = tomorrow.getFullYear();
        const expiryMonth = String(tomorrow.getMonth() + 1).padStart(2, '0');
        const expiryDay = String(tomorrow.getDate()).padStart(2, '0');
        document.querySelector('input[name="expiry_date"]').value = `${expiryYear}-${expiryMonth}-${expiryDay}`;
        
        // Auto-open details section if view parameter exists
        <?php if($detailDonation): ?>
            document.addEventListener('DOMContentLoaded', function() {
                // Scroll to details section
                const detailSection = document.querySelector('.detail-view');
                if (detailSection) {
                    detailSection.scrollIntoView({ behavior: 'smooth' });
                }
            });
        <?php endif; ?>
        
        // Form validation for quantity
        const donationForm = document.querySelector('form[action]');
        if (donationForm) {
            donationForm.addEventListener('submit', function(e) {
                const quantityNumber = document.querySelector('input[name="quantity_number"]').value;
                const quantityUnit = document.querySelector('select[name="quantity_unit"]').value;
                
                if (!quantityNumber || quantityNumber <= 0) {
                    e.preventDefault();
                    alert('Quantity must be greater than zero');
                    return false;
                }
                
                if (!quantityUnit) {
                    e.preventDefault();
                    alert('Please select a quantity unit');
                    return false;
                }
                
                return true;
            });
        }
        
        // Status selector buttons
        document.querySelectorAll('.status-btn').forEach(button => {
            button.addEventListener('click', function() {
                const status = this.dataset.status;
                
                // Update hidden input
                document.getElementById('new_status').value = status;
                
                // Update UI
                document.querySelectorAll('.status-btn').forEach(btn => {
                    btn.classList.remove('active');
                });
                this.classList.add('active');
            });
        });
        
        // Auto-set status based on NGO selection
        const ngoSelect = document.querySelector('select[name="ngo_id"]');
        const statusSelect = document.querySelector('select[name="status"]');
        
        if (ngoSelect && statusSelect) {
            ngoSelect.addEventListener('change', function() {
                if (this.value) {
                    statusSelect.value = 'Assigned';
                } else {
                    statusSelect.value = 'Available';
                }
            });
        }
        
        // NEW: Confirm before accepting donation
        document.querySelectorAll('form[action="accept_donation"]').forEach(form => {
            form.addEventListener('submit', function(e) {
                if (!confirm('Are you sure you want to accept this donation? This will mark it as Completed.')) {
                    e.preventDefault();
                }
            });
        });
    </script>
</body>
</html>