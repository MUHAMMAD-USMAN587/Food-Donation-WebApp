<?php
session_start();

// Database configuration
$host = 'localhost';
$dbname = 'foodbridge';
$username = 'root';
$password = '';

// Create connection
$conn = new mysqli($host, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Initialize variables
$errors = [];
$success = '';
$stats = [
    'admins' => 0,
    'restaurants' => 0,
    'ngos' => 0,
    'donations' => 0,
    'pending_requests' => 0,
    'pending_donations' => 0
];
$pending_restaurants = [];
$pending_ngos = [];
$recent_activities = [];
$emergency_requests = [];

// Function to safely get count with optional condition
function getCount($conn, $table, $condition = '') {
    $query = "SELECT COUNT(*) as total FROM $table";
    if (!empty($condition)) {
        $query .= " WHERE $condition";
    }
    $result = $conn->query($query);
    
    if ($result && $result->num_rows > 0) {
        return $result->fetch_assoc()['total'];
    }
    return 0;
}

// Handle approval/rejection actions
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (isset($_GET['approve_restaurant'])) {
        $id = intval($_GET['approve_restaurant']);
        $stmt = $conn->prepare("UPDATE restaurants SET approved=1, status='Active' WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();
        $success = "Restaurant approved successfully!";
    }

    if (isset($_GET['reject_restaurant'])) {
        $id = intval($_GET['reject_restaurant']);
        $stmt = $conn->prepare("DELETE FROM restaurants WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();
        $success = "Restaurant rejected successfully!";
    }

    if (isset($_GET['approve_ngo'])) {
        $id = intval($_GET['approve_ngo']);
        $stmt = $conn->prepare("UPDATE ngos SET status='approved' WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();
        $success = "NGO approved successfully!";
    }

    if (isset($_GET['reject_ngo'])) {
        $id = intval($_GET['reject_ngo']);
        $stmt = $conn->prepare("DELETE FROM ngos WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();
        $success = "NGO rejected successfully!";
    }
}

// Get statistics
$stats = [
    'admins' => getCount($conn, 'admins'),
    'restaurants' => getCount($conn, 'restaurants'),
    'ngos' => getCount($conn, 'ngos'),
    'donations' => getCount($conn, 'donations'),
    'pending_requests' => getCount($conn, 'restaurants', "approved=0") + getCount($conn, 'ngos', "status='pending'"),
    'pending_donations' => getCount($conn, 'donations', "status='Pending'")
];

// Get pending requests
$pending_restaurants = [];
$pending_ngos = [];

$restaurantQuery = "SELECT id, name, email, created_at, added_by FROM restaurants WHERE approved=0 ORDER BY created_at DESC";
if ($result = $conn->query($restaurantQuery)) {
    while ($row = $result->fetch_assoc()) {
        $pending_restaurants[] = $row;
    }
    $result->free();
}

$ngoQuery = "SELECT id, name, email, created_at FROM ngos WHERE status='pending' ORDER BY created_at DESC";
if ($result = $conn->query($ngoQuery)) {
    while ($row = $result->fetch_assoc()) {
        $pending_ngos[] = $row;
    }
    $result->free();
}

// Get emergency requests with NGO names
$emergency_requests = [];
$emergencyQuery = "SELECT er.id, er.ngo_id, er.details, er.status, er.created_at, n.name AS ngo_name 
                   FROM emergency_requests er 
                   JOIN ngos n ON er.ngo_id = n.id 
                   ORDER BY er.created_at DESC 
                   LIMIT 5";

if ($result = $conn->query($emergencyQuery)) {
    while ($row = $result->fetch_assoc()) {
        $emergency_requests[] = $row;
    }
    $result->free();
}

// Get recent activities
$adminQuery = "SELECT name, email, created_at FROM admins ORDER BY created_at DESC LIMIT 5";
if ($result = $conn->query($adminQuery)) {
    while ($row = $result->fetch_assoc()) {
        $recent_activities[] = [
            'date' => date('Y-m-d H:i', strtotime($row['created_at'])),
            'type' => 'Admin Added',
            'details' => $row['name'] . ' (' . $row['email'] . ')',
            'user' => 'System',
            'status' => 'Completed',
            'status_class' => 'success'
        ];
    }
    $result->free();
}

$restaurantQuery = "SELECT name, created_at, approved FROM restaurants ORDER BY created_at DESC LIMIT 5";
if ($result = $conn->query($restaurantQuery)) {
    while ($row = $result->fetch_assoc()) {
        $status = $row['approved'] ? 'Approved' : 'Pending';
        $status_class = $row['approved'] ? 'success' : 'warning';
        
        $recent_activities[] = [
            'date' => date('Y-m-d H:i', strtotime($row['created_at'])),
            'type' => 'Restaurant Added',
            'details' => $row['name'] . ' - ' . $status,
            'user' => 'System',
            'status' => $status,
            'status_class' => $status_class
        ];
    }
    $result->free();
}

$ngoQuery = "SELECT name, created_at FROM ngos ORDER BY created_at DESC LIMIT 5";
if ($result = $conn->query($ngoQuery)) {
    while ($row = $result->fetch_assoc()) {
        $recent_activities[] = [
            'date' => date('Y-m-d H:i', strtotime($row['created_at'])),
            'type' => 'NGO Added',
            'details' => $row['name'],
            'user' => 'System',
            'status' => 'Active',
            'status_class' => 'warning'
        ];
    }
    $result->free();
}

// Sort and limit activities
usort($recent_activities, function($a, $b) {
    return strtotime($b['date']) - strtotime($a['date']);
});
$recent_activities = array_slice($recent_activities, 0, 5);

// Report data for the reports section - USING REAL DATA
$reportStats = [
    'total_donations' => getCount($conn, 'donations'),
    'active_ngos' => getCount($conn, 'ngos', "status='approved'"),
    'partner_restaurants' => getCount($conn, 'restaurants', "approved=1"),
    'meals_distributed' => 0 // Initialize to 0
];

// Get actual meals distributed (assuming we have a field or can calculate)
$mealsResult = $conn->query("SELECT SUM(quantity) AS total_meals FROM donations WHERE status='Completed'");
if ($mealsResult && $mealsRow = $mealsResult->fetch_assoc()) {
    $reportStats['meals_distributed'] = $mealsRow['total_meals'] ?? 0;
}

// Donation trends (last 6 months)
$donationTrends = [];
$trendQuery = "SELECT DATE_FORMAT(created_at, '%Y-%m') AS month, SUM(quantity) AS total 
               FROM donations 
               WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
               GROUP BY month
               ORDER BY month";

if ($result = $conn->query($trendQuery)) {
    while ($row = $result->fetch_assoc()) {
        $donationTrends[] = $row;
    }
    $result->free();
}

// Food distribution by type
$foodDistribution = [];
$foodQuery = "SELECT food_item, SUM(quantity) AS total 
              FROM donations 
              GROUP BY food_item";
              
if ($result = $conn->query($foodQuery)) {
    while ($row = $result->fetch_assoc()) {
        $foodDistribution[$row['food_item']] = $row['total'];
    }
    $result->free();
}

// Recent donations - FIXED QUERY (added unit field)
$recentDonations = [];
$donationQuery = "SELECT r.name AS restaurant, d.food_item, d.quantity, d.unit, n.name AS ngo, d.status
                  FROM donations d
                  JOIN restaurants r ON d.restaurant_id = r.id
                  LEFT JOIN ngos n ON d.ngo_id = n.id
                  ORDER BY d.created_at DESC
                  LIMIT 5";

if ($result = $conn->query($donationQuery)) {
    while ($row = $result->fetch_assoc()) {
        $recentDonations[] = [
            'restaurant' => $row['restaurant'],
            'food_item' => $row['food_item'],
            'quantity' => $row['quantity'],
            'unit' => $row['unit'] ?? 'meals', // Default to meals if unit is missing
            'ngo' => $row['ngo'] ?? 'Not Assigned',
            'status' => strtolower($row['status'])
        ];
    }
    $result->free();
}

// NGO assignments - FIXED QUERY
$ngoAssignments = [];
$assignmentQuery = "SELECT n.name AS ngo, r.name AS restaurant, d.created_at AS assigned_at
                    FROM donations d
                    JOIN ngos n ON d.ngo_id = n.id
                    JOIN restaurants r ON d.restaurant_id = r.id
                    WHERE d.status = 'Assigned'
                    ORDER BY d.created_at DESC
                    LIMIT 5";

if ($result = $conn->query($assignmentQuery)) {
    while ($row = $result->fetch_assoc()) {
        $ngoAssignments[] = $row;
    }
    $result->free();
}

// CSV Export Functionality
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=foodshare_report_' . date('Ymd') . '.csv');
    
    $output = fopen('php://output', 'w');
    
    // Stats
    fputcsv($output, ['Metric', 'Value']);
    fputcsv($output, ['Total Donations (Records)', $reportStats['total_donations']]);
    fputcsv($output, ['Active NGOs', $reportStats['active_ngos']]);
    fputcsv($output, ['Partner Restaurants', $reportStats['partner_restaurants']]);
    fputcsv($output, ['Meals Distributed', $reportStats['meals_distributed']]);
    fputcsv($output, ['']);
    
    // Donation Trends
    fputcsv($output, ['Donation Trends']);
    fputcsv($output, ['Month', 'Total Quantity']);
    foreach ($donationTrends as $trend) {
        fputcsv($output, [$trend['month'], $trend['total']]);
    }
    fputcsv($output, ['']);
    
    // Food Distribution
    fputcsv($output, ['Food Type Distribution']);
    fputcsv($output, ['Food Type', 'Quantity']);
    foreach ($foodDistribution as $type => $quantity) {
        fputcsv($output, [$type, $quantity]);
    }
    fputcsv($output, ['']);
    
    // Recent Donations
    fputcsv($output, ['Recent Donations']);
    fputcsv($output, ['Restaurant', 'Food Item', 'Quantity', 'NGO', 'Status']);
    foreach ($recentDonations as $donation) {
        fputcsv($output, [
            $donation['restaurant'],
            $donation['food_item'],
            $donation['quantity'] . ' ' . $donation['unit'], // Combine quantity and unit
            $donation['ngo'],
            ucfirst($donation['status'])
        ]);
    }
    fputcsv($output, ['']);
    
    // NGO Assignments
    fputcsv($output, ['NGO Assignments']);
    fputcsv($output, ['NGO', 'Restaurant', 'Assigned Date']);
    foreach ($ngoAssignments as $assignment) {
        fputcsv($output, [
            $assignment['ngo'],
            $assignment['restaurant'],
            $assignment['assigned_at']
        ]);
    }
    
    fclose($output);
    exit();
}

// Prepare Chart Data
$trendsData = [];
foreach ($donationTrends as $trend) {
    $trendsData[] = "['".$trend['month']."', ".$trend['total']."]";
}

$foodData = [];
foreach ($foodDistribution as $type => $quantity) {
    $foodData[] = "['".$type."', ".$quantity."]";
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Reports Dashboard - FoodShare</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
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
            --emergency: #d90429;
        }
        
        body {
            background-color: #f5f7fb;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            overflow-x: hidden;
        }
        
        /* Sidebar Styles */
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
        
        .position-sticky {
            position: sticky;
            top: 0;
        }
        
        /* Dashboard Header */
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
        
        /* Report Styles */
        .stat-card {
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
            color: white;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            transition: transform 0.3s;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-card.donations { background: linear-gradient(135deg, #4361ee, #3a0ca3); }
        .stat-card.ngos { background: linear-gradient(135deg, #06d6a0, #048a81); }
        .stat-card.restaurants { background: linear-gradient(135deg, #ffd166, #f8961e); }
        .stat-card.meals { background: linear-gradient(135deg, #ef476f, #b5179e); }
        
        .card {
            border-radius: 12px;
            border: none;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            margin-bottom: 25px;
            transition: transform 0.3s;
        }
        
        .card:hover {
            transform: translateY(-3px);
        }
        
        .card-header {
            background-color: white;
            border-bottom: 1px solid #eaeaea;
            padding: 20px 25px;
            border-radius: 12px 12px 0 0 !important;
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
        
        .badge-assigned {
            background-color: var(--primary);
            color: white;
        }
        
        .badge-completed {
            background-color: var(--success);
            color: white;
        }
        
        .page-title {
            position: relative;
            padding-bottom: 15px;
            margin-bottom: 25px;
        }
        
        .page-title:after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 50px;
            height: 4px;
            background: var(--primary);
            border-radius: 2px;
        }
        
        .btn-primary {
            background: var(--primary);
            border-color: var(--primary);
        }
        
        .btn-primary:hover {
            background: #3a56e4;
            border-color: #3a56e4;
        }
        
        .chart-container {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            height: 100%;
        }
        
        .chart-container h4 {
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .food-badge {
            padding: 5px 10px;
            border-radius: 15px;
            font-size: 0.8rem;
            margin: 2px;
            display: inline-block;
        }
        
        .food-vegetarian {
            background-color: #4CAF50;
            color: white;
        }
        
        .food-nonveg {
            background-color: #F44336;
            color: white;
        }
        
        .food-bakery {
            background-color: #FF9800;
            color: white;
        }
        
        .food-beverages {
            background-color: #2196F3;
            color: white;
        }
        
        .food-fruits {
            background-color: #9C27B0;
            color: white;
        }
        
        .export-card {
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            height: 100%;
            padding: 20px;
            text-align: center;
        }
        
        .export-card i {
            font-size: 2.5rem;
            margin-bottom: 15px;
            color: var(--primary);
        }
        
        .mobile-menu-btn {
            display: none;
            position: fixed;
            top: 20px;
            left: 20px;
            z-index: 101;
            background: var(--primary);
            color: white;
            border: none;
            border-radius: 5px;
            padding: 8px 12px;
        }
        
        @media (max-width: 991.98px) {
            .sidebar {
                transform: translateX(-100%);
                transition: transform 0.3s ease;
            }
            
            .sidebar.active {
                transform: translateX(0);
            }
            
            .main-content {
                margin-left: 0;
                width: 100%;
            }
            
            .mobile-menu-btn {
                display: block;
            }
        }
        
        .notification-badge {
            position: absolute;
            top: 5px;
            right: 5px;
            background: var(--danger);
            color: white;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.7rem;
        }
        
        /* Additional styles from second code */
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
        
        .activity-badge {
            min-width: 80px;
        }
        
        .quick-action-card {
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 20px;
            text-align: center;
            border-radius: 12px;
            transition: all 0.3s;
            background: white;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
        }
        
        .quick-action-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 15px rgba(0,0,0,0.1);
        }
        
        .quick-action-card i {
            font-size: 2.5rem;
            margin-bottom: 15px;
        }

        
        /* FIX FOR EQUAL CARD HEIGHTS */
        .stat-card-container {
            display: flex;
            flex-wrap: wrap;
        }
        
        .stat-card-container > div {
            display: flex;
            flex: 1;
            min-width: 250px;
        }
        
        .stat-card {
            flex: 1;
            display: flex;
            flex-direction: column;
        }
        
        .stat-card-content {
            flex: 1;
        }
        
        .chart-container {
            height: 100%;
            display: flex;
            flex-direction: column;
        }
        
        .chart-container > div {
            flex: 1;
            min-height: 300px;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Mobile Menu Button -->
            <button class="mobile-menu-btn" id="mobileMenuBtn">
                <i class="bi bi-list"></i>
            </button>

            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 d-md-block sidebar mb-4" id="sidebar">
            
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
                        <li class="nav-item"><a class="nav-link" href="addresturent.php"><i class="bi bi-shop me-2"></i>Restaurants</a></li>
                        <li class="nav-item"><a class="nav-link" href="addngo.php"><i class="bi bi-people-fill me-2"></i>NGOs</a></li>
                        <li class="nav-item"><a class="nav-link" href="adddonation.php"><i class="bi bi-basket me-2"></i>Donations</a></li>
                            <li class="nav-item"><a class="nav-link " href="manage_messages.php"><i class="bi bi-envelope me-2"></i>Messages</a></li>
                        <li class="nav-item"><a class="nav-link active" href="report.php"><i class="bi bi-graph-up me-2"></i>Reports</a></li>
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
                            <h1><i class="bi bi-clipboard-data me-3"></i>Analytics Reports</h1>
                            <p class="mb-0">View detailed reports and analytics</p>
                        </div>
                        <div class="col-md-4 text-md-end">
                            <div class="d-inline-block bg-white text-dark p-2 rounded-pill">
                                <i class="bi bi-calendar-check me-2"></i>
                                <?php echo date('F j, Y'); ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Quick Stats Cards -->
                <div class="row g-4 stat-card-container">
                    <div class="col-12 col-sm-6 col-xl-3">
                        <div class="stat-card donations">
                            <div class="d-flex justify-content-between align-items-center stat-card-content">
                                <div>
                                    <h5>Total Donations</h5>
                                    <h2><?= number_format($reportStats['total_donations']) ?></h2>
                                    <p class="mb-0">Donation Records</p>
                                </div>
                                <i class="bi bi-box-seam fs-1 opacity-75"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-sm-6 col-xl-3">
                        <div class="stat-card ngos">
                            <div class="d-flex justify-content-between align-items-center stat-card-content">
                                <div>
                                    <h5>Inactive NGOs</h5>
                                    <h2><?= $reportStats['active_ngos'] ?></h2>
                                </div>
                                <i class="bi bi-people-fill fs-1 opacity-75"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-sm-6 col-xl-3">
                        <div class="stat-card restaurants">
                            <div class="d-flex justify-content-between align-items-center stat-card-content">
                                <div>
                                    <h5>Partner Restaurants</h5>
                                    <h2><?= $reportStats['partner_restaurants'] ?></h2>
                                </div>
                                <i class="bi bi-shop fs-1 opacity-75"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-sm-6 col-xl-3">
                        <div class="stat-card meals">
                            <div class="d-flex justify-content-between align-items-center stat-card-content">
                                <div>
                                    <h5>Meals Distributed</h5>
                                    <h2><?= number_format($reportStats['meals_distributed']) ?></h2>
                                </div>
                                <i class="bi bi-egg-fried fs-1 opacity-75"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Visual Charts Section -->
                <div class="row mt-4">
                    <div class="col-12 col-lg-6">
                        <div class="chart-container">
                            <h4><i class="bi bi-bar-chart"></i> Donation Trends (Last 6 Months)</h4>
                            <div>
                                <canvas id="donationTrendsChart"></canvas>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-lg-6">
                        <div class="chart-container">
                            <h4><i class="bi bi-pie-chart"></i> Food Type Distribution</h4>
                            <div>
                                <canvas id="foodDistributionChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Activity Tables -->
                <div class="row mt-4">
                    <div class="col-12 col-lg-6">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="bi bi-clock-history me-2"></i> Recent Donations</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-hover align-middle">
                                        <thead>
                                            <tr>
                                                <th>Restaurant</th>
                                                <th>Food Item</th>
                                                <th>Quantity</th>
                                                <th>Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($recentDonations as $donation): ?>
                                            <tr>
                                                <td><?= htmlspecialchars($donation['restaurant']) ?></td>
                                                <td>
                                                    <?= htmlspecialchars($donation['food_item']) ?>
                                                </td>
                                                <td><strong><?= $donation['quantity'] ?> <?= htmlspecialchars($donation['unit']) ?></strong></td>
                                                <td>
                                                    <?php 
                                                    $badgeClass = 'badge ';
                                                    $statusText = '';
                                                    if ($donation['status'] === 'pending') {
                                                        $badgeClass .= 'badge-pending';
                                                        $statusText = 'Pending';
                                                    } elseif ($donation['status'] === 'assigned') {
                                                        $badgeClass .= 'badge-assigned';
                                                        $statusText = 'Assigned';
                                                    } elseif ($donation['status'] === 'completed') {
                                                        $badgeClass .= 'badge-completed';
                                                        $statusText = 'Completed';
                                                    } else {
                                                        $badgeClass .= 'bg-secondary';
                                                        $statusText = ucfirst($donation['status']);
                                                    }
                                                    ?>
                                                    <span class="<?= $badgeClass ?>"><?= $statusText ?></span>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-12 col-lg-6">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="bi bi-people me-2"></i> NGO Assignments</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-hover align-middle">
                                        <thead>
                                            <tr>
                                                <th>NGO</th>
                                                <th>Restaurant</th>
                                                <th>Assigned Date</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($ngoAssignments as $assignment): ?>
                                            <tr>
                                                <td><?= htmlspecialchars($assignment['ngo']) ?></td>
                                                <td><?= htmlspecialchars($assignment['restaurant']) ?></td>
                                                <td><?= date('M d, Y', strtotime($assignment['assigned_at'])) ?></td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Export Section -->
                <div class="row mt-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="bi bi-download me-2"></i> Export Reports</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-4 mb-3 mb-md-0">
                                        <div class="export-card">
                                            <i class="bi bi-file-earmark-spreadsheet"></i>
                                            <h5>Export as CSV</h5>
                                            <p class="text-muted">Download data in spreadsheet format</p>
                                            <a href="?export=csv" class="btn btn-primary">
                                                <i class="bi bi-download me-1"></i> Export CSV
                                            </a>
                                        </div>
                                    </div>
                                    <div class="col-md-4 mb-3 mb-md-0">
                                        <div class="export-card">
                                            <i class="bi bi-file-earmark-pdf"></i>
                                            <h5>Export as PDF</h5>
                                            <p class="text-muted">Download report in PDF format</p>
                                            <button class="btn btn-danger" id="exportPdf">
                                                <i class="bi bi-download me-1"></i> Export PDF
                                            </button>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="export-card">
                                            <i class="bi bi-file-earmark-bar-graph"></i>
                                            <h5>Export Charts</h5>
                                            <p class="text-muted">Download visualizations as images</p>
                                            <button class="btn btn-success" id="exportCharts">
                                                <i class="bi bi-download me-1"></i> Export Charts
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Chart Scripts -->
    <script>
        // Donation Trends Chart
        const trendsCtx = document.getElementById('donationTrendsChart').getContext('2d');
        const trendsChart = new Chart(trendsCtx, {
            type: 'line',
            data: {
                labels: <?= json_encode(array_column($donationTrends, 'month')) ?>,
                datasets: [{
                    label: 'Donations Quantity',
                    data: <?= json_encode(array_column($donationTrends, 'total')) ?>,
                    backgroundColor: 'rgba(67, 97, 238, 0.1)',
                    borderColor: '#4361ee',
                    borderWidth: 3,
                    pointBackgroundColor: '#4361ee',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2,
                    pointRadius: 5,
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    title: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            drawBorder: false
                        },
                        title: {
                            display: true,
                            text: 'Quantity'
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        }
                    }
                }
            }
        });
        
        // Food Distribution Chart
        const foodCtx = document.getElementById('foodDistributionChart').getContext('2d');
        const foodChart = new Chart(foodCtx, {
            type: 'doughnut',
            data: {
                labels: <?= json_encode(array_keys($foodDistribution)) ?>,
                datasets: [{
                    data: <?= json_encode(array_values($foodDistribution)) ?>,
                    backgroundColor: [
                        '#4CAF50',
                        '#F44336',
                        '#FF9800',
                        '#2196F3',
                        '#9C27B0',
                        '#607D8B',
                        '#795548'
                    ],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'right'
                    }
                },
                cutout: '60%'
            }
        });
        
        // Handle chart export
        document.getElementById('exportCharts').addEventListener('click', function() {
            const date = new Date().toISOString().slice(0, 10);
            
            // Export trends chart
            const trendsLink = document.createElement('a');
            trendsLink.download = `donation_trends_${date}.png`;
            trendsLink.href = trendsChart.canvas.toDataURL('image/png');
            trendsLink.click();
            
            // Export food chart
            setTimeout(() => {
                const foodLink = document.createElement('a');
                foodLink.download = `food_distribution_${date}.png`;
                foodLink.href = foodChart.canvas.toDataURL('image/png');
                foodLink.click();
            }, 300);
        });
        
        // Handle PDF export
        document.getElementById('exportPdf').addEventListener('click', async function() {
            const { jsPDF } = window.jspdf;
            const doc = new jsPDF('landscape');
            const date = new Date().toISOString().slice(0, 10);
            
            // Add title
            doc.setFontSize(24);
            doc.text('FoodShare Analytics Report', 105, 20, null, null, 'center');
            doc.setFontSize(12);
            doc.text(`Generated on: ${new Date().toLocaleDateString()}`, 105, 28, null, null, 'center');
            doc.setDrawColor(67, 97, 238);
            doc.setLineWidth(0.5);
            doc.line(20, 32, 280, 32);
            
            // Add stats
            doc.setFontSize(16);
            doc.text('Key Statistics', 20, 42);
            doc.setFontSize(12);
            
            const stats = [
                `Total Donations: ${<?= $reportStats['total_donations'] ?>} (Records)`,
                `Active NGOs: ${<?= $reportStats['active_ngos'] ?>}`,
                `Partner Restaurants: ${<?= $reportStats['partner_restaurants'] ?>}`,
                `Meals Distributed: ${<?= $reportStats['meals_distributed'] ?>}`
            ];
            
            stats.forEach((stat, i) => {
                doc.text(stat, 20, 52 + (i * 8));
            });
            
            // Add charts
            const charts = await Promise.all([
                html2canvas(document.getElementById('donationTrendsChart')),
                html2canvas(document.getElementById('foodDistributionChart'))
            ]);
            
            doc.addPage();
            doc.setFontSize(16);
            doc.text('Donation Trends', 105, 20, null, null, 'center');
            doc.addImage(charts[0], 'PNG', 20, 30, 120, 80);
            
            doc.setFontSize(16);
            doc.text('Food Distribution', 105, 120, null, null, 'center');
            doc.addImage(charts[1], 'PNG', 80, 130, 120, 80);
            
            // Add tables
            doc.addPage();
            doc.setFontSize(16);
            doc.text('Recent Donations', 20, 20);
            
            const donations = <?= json_encode($recentDonations) ?>;
            let yPos = 30;
            donations.forEach(donation => {
                doc.setFontSize(12);
                doc.text(`Restaurant: ${donation.restaurant}`, 20, yPos);
                doc.text(`Food Item: ${donation.food_item}`, 20, yPos + 6);
                doc.text(`Quantity: ${donation.quantity} ${donation.unit}`, 20, yPos + 12);
                doc.text(`NGO: ${donation.ngo}`, 20, yPos + 18);
                doc.text(`Status: ${donation.status.charAt(0).toUpperCase() + donation.status.slice(1)}`, 20, yPos + 24);
                doc.line(20, yPos + 28, 190, yPos + 28);
                yPos += 34;
            });
            
            // Save PDF
            doc.save(`foodshare_report_${date}.pdf`);
        });
        
        // Mobile menu toggle
        const mobileMenuBtn = document.getElementById('mobileMenuBtn');
        const sidebar = document.getElementById('sidebar');
        
        mobileMenuBtn.addEventListener('click', function() {
            sidebar.classList.toggle('active');
        });
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>