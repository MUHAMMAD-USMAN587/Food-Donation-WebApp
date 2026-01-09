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
$restaurant = [];
$donations = [];
$ngos = [];
$reservations = [];
$emergency_requests = [];
$stats = [
    'total' => 0,
    'completed' => 0,
    'pending' => 0
];
$active_page = isset($_GET['page']) ? $_GET['page'] : 'dashboard';

// Redirect to login if not authenticated
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'restaurant') {
    header("Location: login.php");
    exit;
}

// Create connection
try {
    $pdo = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Set restaurant ID from session
$restaurant_id = $_SESSION['user_id'];
$restaurant_name = $_SESSION['name'];

// Check if user is logging out
if (isset($_GET['action'])) {
    if ($_GET['action'] === 'logout') {
        session_destroy();
        header('Location: login.php');
        exit;
    }
}//f ($restaurant['status'] !== 'approved') {
  //  session_destroy();
  //  header('Location: login.php?error=not_approved');
//    exit;
//}

// Fetch restaurant details
try {
    $stmt = $pdo->prepare("SELECT * FROM restaurants WHERE id = ?");
    $stmt->execute([$restaurant_id]);
    $restaurant = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$restaurant) {
        session_destroy();
        header('Location: login.php');
        exit;
    }
} catch(PDOException $e) {
    die("Error fetching restaurant: " . $e->getMessage());
}

// Handle Profile Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $name = $_POST['name'] ?? $restaurant['name'];
    $email = $_POST['email'] ?? $restaurant['email'];
    $contact = $_POST['contact'] ?? $restaurant['contact'];
    
    // Get existing images
    $restaurantImages = json_decode($restaurant['images'] ?? '[]', true);
    
    // Handle file upload
    if (isset($_FILES['image']) && $_FILES['image']['error'] == UPLOAD_ERR_OK) {
        $upload_dir = 'uploads/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $file_name = uniqid() . '_' . basename($_FILES['image']['name']);
        $target_file = $upload_dir . $file_name;
        
        // Check if image file is valid
        $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));
        $valid_extensions = ['jpg', 'jpeg', 'png', 'gif'];
        
        if (in_array($imageFileType, $valid_extensions)) {
            if (move_uploaded_file($_FILES['image']['tmp_name'], $target_file)) {
                // Add new image to the beginning of the array
                array_unshift($restaurantImages, $target_file);
                
                // Keep only the first 5 images
                $restaurantImages = array_slice($restaurantImages, 0, 5);
            } else {
                $errors[] = "Failed to upload image";
            }
        } else {
            $errors[] = "Invalid file type. Only JPG, JPEG, PNG & GIF are allowed";
        }
    }
    
    // Handle image removal
    if (isset($_POST['remove_images'])) {
        $remove_images = $_POST['remove_images'];
        foreach ($remove_images as $image_to_remove) {
            // Delete file from server
            if (file_exists($image_to_remove)) {
                unlink($image_to_remove);
            }
            // Remove from array
            $key = array_search($image_to_remove, $restaurantImages);
            if ($key !== false) {
                unset($restaurantImages[$key]);
            }
        }
        // Reindex array
        $restaurantImages = array_values($restaurantImages);
    }
    
    if (empty($errors)) {
        try {
            $update_stmt = $pdo->prepare("UPDATE restaurants SET name = ?, email = ?, contact = ?, images = ? WHERE id = ?");
            $update_stmt->execute([
                $name, 
                $email, 
                $contact,
                json_encode($restaurantImages), 
                $restaurant_id
            ]);
            
            // Update session name if changed
            $_SESSION['name'] = $name;
            
            // Update restaurant data
            $restaurant['name'] = $name;
            $restaurant['email'] = $email;
            $restaurant['contact'] = $contact;
            $restaurant['images'] = json_encode($restaurantImages);
            
            $success = "Profile updated successfully!";
        } catch(PDOException $e) {
            $errors[] = "Error updating profile: " . $e->getMessage();
        }
    }
}

// Handle Donation Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add_donation' || $action === 'quick_donation') {
        $formData = [
            'restaurant_id' => $restaurant_id,
            'ngo_id' => $_POST['ngo_id'] ?? null,
            'food_item' => $_POST['food_item'] ?? '',
            'quantity' => (int)$_POST['quantity'],
            'unit' => $_POST['unit'] ?? '',
            'description' => $_POST['description'] ?? '',
            'expiry_date' => $_POST['expiry_date'] ?? null,
            'pickup_time' => $_POST['pickup_time'] ?? '',
            'status' => $_POST['status'] ?? 'Available'
        ];

        // Validation
        if (empty($formData['food_item'])) $errors[] = "Food item is required";
        if ($formData['quantity'] <= 0) $errors[] = "Quantity must be greater than zero";
        if (empty($formData['unit'])) $errors[] = "Quantity unit is required";
        if (empty($formData['pickup_time'])) $errors[] = "Pickup time is required";
        if (empty($formData['status'])) $errors[] = "Status is required";

        if (empty($errors)) {
            try {
                $stmt = $pdo->prepare("INSERT INTO donations 
                    (restaurant_id, ngo_id, food_item, quantity, unit, description, expiry_date, pickup_time, status)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                
                $stmt->execute([
                    $formData['restaurant_id'],
                    $formData['ngo_id'] ?: null,
                    $formData['food_item'],
                    $formData['quantity'],
                    $formData['unit'],
                    $formData['description'],
                    $formData['expiry_date'] ?: null,
                    $formData['pickup_time'],
                    $formData['status']
                ]);

                $success = "Donation created successfully!";
                
                // Redirect to prevent form resubmission
                if ($action === 'quick_donation') {
                    header("Location: restaurant_dashboard.php?success=1");
                    exit;
                }
            } catch(PDOException $e) {
                $errors[] = "Error saving donation: " . $e->getMessage();
            }
        }
    }
}

// Handle Reservation Status Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_reservation'])) {
    $reservation_id = $_POST['reservation_id'];
    $new_status = $_POST['status'];
    
    try {
        $stmt = $pdo->prepare("UPDATE reservations SET status = ? WHERE id = ? AND restaurant_id = ?");
        $stmt->execute([$new_status, $reservation_id, $restaurant_id]);
        $success = "Reservation updated successfully!";
    } catch(PDOException $e) {
        $errors[] = "Error updating reservation: " . $e->getMessage();
    }
}

// Handle Emergency Request Fulfillment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['fulfill_emergency'])) {
    $request_id = $_POST['request_id'] ?? 0;
    
    if ($request_id) {
        try {
            // Update the emergency request status to Fulfilled
            $stmt = $pdo->prepare("UPDATE emergency_requests SET status = 'Fulfilled' WHERE id = ?");
            $stmt->execute([$request_id]);
            
            $success = "Emergency request marked as fulfilled!";
        } catch(PDOException $e) {
            $errors[] = "Error fulfilling request: " . $e->getMessage();
        }
    }
}

// Show success message after redirect
if (isset($_GET['success'])) {
    $success = "Donation created successfully!";
}

// Set default dates for form
$pickup_time = date('Y-m-d\TH:i', strtotime('+2 hours'));
$expiry_date = date('Y-m-d', strtotime('+1 day'));

// Fetch dashboard data
try {
    // Fetch donations for this restaurant with NGO images
    $stmt = $pdo->prepare("SELECT d.*, n.name AS ngo_name, n.images AS ngo_images 
                        FROM donations d
                        LEFT JOIN ngos n ON d.ngo_id = n.id
                        WHERE d.restaurant_id = ?
                        ORDER BY d.created_at DESC
                        LIMIT 5");
    $stmt->execute([$restaurant_id]);
    $donations = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get statistics
    $total = $pdo->prepare("SELECT COUNT(*) FROM donations WHERE restaurant_id = ?");
    $total->execute([$restaurant_id]);
    $stats['total'] = $total->fetchColumn();
    
    $completed = $pdo->prepare("SELECT COUNT(*) FROM donations 
                            WHERE restaurant_id = ? AND status = 'Completed'");
    $completed->execute([$restaurant_id]);
    $stats['completed'] = $completed->fetchColumn();
    
    $pending = $pdo->prepare("SELECT COUNT(*) FROM donations 
                            WHERE restaurant_id = ? AND (status = 'Scheduled' OR status = 'Assigned' OR status = 'Available')");
    $pending->execute([$restaurant_id]);
    $stats['pending'] = $pending->fetchColumn();
    
    // Fetch NGOs
    $stmt = $pdo->query("SELECT * FROM ngos");
    $ngos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Fetch open emergency requests for this restaurant or all restaurants
    $emergency_stmt = $pdo->prepare("SELECT er.*, n.name AS ngo_name 
                                    FROM emergency_requests er
                                    JOIN ngos n ON er.ngo_id = n.id
                                    WHERE er.status = 'Open' 
                                    AND (er.restaurant_id = ? OR er.restaurant_id IS NULL)");
    $emergency_stmt->execute([$restaurant_id]);
    $emergency_requests = $emergency_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Fetch reservations for this restaurant
    $reservation_stmt = $pdo->prepare("SELECT * FROM reservations 
                                      WHERE restaurant_id = ? 
                                      ORDER BY reservation_date DESC, reservation_time DESC");
    $reservation_stmt->execute([$restaurant_id]);
    $reservations = $reservation_stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch(PDOException $e) {
    $errors[] = "Database error: " . $e->getMessage();
}

// Get restaurant images for display
$restaurantImages = json_decode($restaurant['images'] ?? '[]', true);
$photoPath = '';

// Check if we have images stored in the database
if (!empty($restaurantImages) && is_array($restaurantImages)) {
    // Get the first image
    $firstImage = $restaurantImages[0] ?? '';
    if (!empty($firstImage)) {
        $photoPath = $firstImage;
    }
}

// If we still don't have an image, use default
if (empty($photoPath)) {
    $photoPath = 'https://images.unsplash.com/photo-1517248135467-4c7edcad34c4?ixlib=rb-1.2.1&auto=format&fit=crop&w=500&q=80';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Restaurant Dashboard - FoodBridge</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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
            --restaurant-primary: #4CAF50;
            --restaurant-primary-dark: #388E3C;
        }
        
        body {
            background-color: #f5f7fb;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
        }
        
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(180deg, var(--sidebar-bg), var(--sidebar-header-bg));
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
            position: fixed;
            z-index: 100;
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
            background-color: var(--restaurant-primary);
        }
        
        .sidebar .nav-link i {
            width: 24px;
            text-align: center;
            margin-right: 10px;
        }
        
        .stat-card {
            border-radius: 15px;
            padding: 20px;
            color: white;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            transition: transform 0.3s;
            border: none;
            height: 100%;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-card.total { background: linear-gradient(135deg, var(--restaurant-primary), var(--restaurant-primary-dark)); }
        .stat-card.restaurants { background: linear-gradient(135deg, #ffd166, #f8961e); }
        .stat-card.ngos { background: linear-gradient(135deg, #06d6a0, #048a81); }
        .stat-card.pending { background: linear-gradient(135deg, #ef476f, #d90429); }
        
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
            background-color: rgba(76, 175, 80, 0.05);
        }
        
        .badge {
            padding: 8px 12px;
            border-radius: 20px;
            font-weight: 500;
            font-size: 0.85rem;
        }
        
        .badge-available {
            background-color: rgba(33, 150, 243, 0.1);
            color: #2196F3;
        }
        
        .badge-assigned {
            background-color: rgba(156, 39, 176, 0.1);
            color: #9C27B0;
        }
        
        .badge-pending {
            background-color: rgba(255, 152, 0, 0.1);
            color: #FF9800;
        }
        
        .badge-completed {
            background-color: rgba(76, 175, 80, 0.1);
            color: #4CAF50;
        }
        
        .badge-cancelled {
            background-color: rgba(244, 67, 54, 0.1);
            color: #F44336;
        }
        
        .badge-emergency {
            background-color: rgba(244, 67, 54, 0.2);
            color: #F44336;
            border: 1px solid #F44336;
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
            background: var(--restaurant-primary);
            border-radius: 2px;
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
            background: linear-gradient(135deg, var(--restaurant-primary), var(--restaurant-primary-dark));
            color: white;
        }
        
        .modal-footer {
            border-top: 1px solid #eaeaea;
            padding: 20px;
        }
        
        .dashboard-header {
            background: linear-gradient(135deg, var(--restaurant-primary), var(--restaurant-primary-dark));
            color: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 10px 20px rgba(76, 175, 80, 0.2);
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
        
        .alert-success {
            background: rgba(76, 175, 80, 0.1);
            border-left: 4px solid var(--restaurant-primary);
            color: var(--restaurant-primary);
        }
        
        .alert-danger {
            background: rgba(244, 67, 54, 0.1);
            border-left: 4px solid var(--danger);
            color: var(--danger);
        }
        
        .ngo-card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.05);
            transition: all 0.3s;
            border-left: 4px solid var(--restaurant-primary);
            display: flex;
            flex-direction: column;
            height: 100%;
        }
        
        .ngo-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 15px rgba(0,0,0,0.1);
        }
        
        .ngo-logo {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid rgba(76, 175, 80, 0.2);
        }
        
        .quantity-unit-container {
            display: flex;
            gap: 10px;
        }
        
        .quantity-input {
            flex: 1;
        }
        
        .unit-select {
            width: 150px;
        }
        
        .main-content {
            margin-left: 250px;
            padding: 20px;
            width: calc(100% - 250px);
        }
        
        .restaurant-logo {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid white;
            background: white;
            padding: 5px;
            margin: 0 auto 15px;
            display: block;
        }
        
        .restaurant-info {
            text-align: center;
            padding: 20px;
            color: white;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        
        .restaurant-info h3 {
            margin-top: 15px;
            font-size: 1.1rem;
        }
        
        .restaurant-info p {
            font-size: 0.85rem;
            opacity: 0.8;
            margin-bottom: 5px;
        }
        
        .quick-donate-modal .form-label {
            font-weight: 600;
            margin-bottom: 5px;
        }
        
        .quick-donate-modal .form-control,
        .quick-donate-modal .form-select {
            border-radius: 8px;
            padding: 10px 15px;
        }
        
        .quick-donate-modal .modal-title {
            font-weight: 700;
        }
        
        .quick-donate-modal .modal-header i {
            margin-right: 10px;
        }
        
        .profile-edit-btn {
            display: inline-block;
            background: rgba(255,255,255,0.1);
            border: 1px solid rgba(255,255,255,0.3);
            color: white;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.8rem;
            margin-top: 10px;
            transition: all 0.3s;
        }
        
        .profile-edit-btn:hover {
            background: rgba(255,255,255,0.2);
            text-decoration: none;
        }
        
        .profile-preview {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            margin: 0 auto 20px;
            border: 3px solid var(--restaurant-primary);
            display: block;
        }
        
        .profile-preview-container {
            text-align: center;
        }
        
        .profile-preview-container i {
            font-size: 5rem;
            color: #ccc;
        }
        
        .file-upload-label {
            display: block;
            background: #f0f0f0;
            padding: 10px;
            border-radius: 8px;
            text-align: center;
            cursor: pointer;
            border: 1px dashed #ccc;
            transition: all 0.3s;
        }
        
        .file-upload-label:hover {
            background: #e0e0e0;
        }
        
        .image-gallery {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 20px;
        }
        
        .gallery-item {
            position: relative;
            width: 100px;
            height: 100px;
            border-radius: 8px;
            overflow: hidden;
        }
        
        .gallery-item img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .remove-image {
            position: absolute;
            top: 5px;
            right: 5px;
            background: rgba(255,0,0,0.7);
            color: white;
            width: 24px;
            height: 24px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
        }
        
        .reservation-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.75rem;
        }
        
        .badge-reservation-pending {
            background-color: rgba(255, 152, 0, 0.1);
            color: #FF9800;
        }
        
        .badge-reservation-confirmed {
            background-color: rgba(76, 175, 80, 0.1);
            color: #4CAF50;
        }
        
        .badge-reservation-cancelled {
            background-color: rgba(244, 67, 54, 0.1);
            color: #F44336;
        }
        
        .reservation-details {
            background: #fff;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        
        .reservation-detail-item {
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 1px solid #eee;
        }
        
        .reservation-detail-item:last-child {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
        }
        
        @media (max-width: 992px) {
            .sidebar {
                width: 70px;
            }
            
            .sidebar .nav-link span {
                display: none;
            }
            
            .sidebar .restaurant-info h3,
            .sidebar .restaurant-info p {
                display: none;
            }
            
            .main-content {
                margin-left: 70px;
                width: calc(100% - 70px);
            }
        }
        
        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
            }
            
            .main-content {
                margin-left: 0;
                width: 100%;
            }
            
            .quantity-unit-container {
                flex-direction: column;
            }
            
            .unit-select {
                width: 100%;
            }
        }
        
        /* Emergency notification badge */
        .emergency-badge {
            position: absolute;
            top: -8px;
            right: -8px;
            background-color: var(--danger);
            color: white;
            border-radius: 50%;
            width: 24px;
            height: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.75rem;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar" style="width: 250px;">
        <div class="d-flex flex-column h-100">
            <div class="text-center mb-4 pt-3">
                <h4 class="text-white"><i class="fas fa-utensils me-2"></i>FoodBridge</h4>
                <hr class="mt-3 bg-light">
            </div>
            
            <div class="restaurant-info">
                <img src="<?= $photoPath ?>" 
                     class="restaurant-logo" alt="Restaurant Logo">
                <h3><?= htmlspecialchars($restaurant['name'] ?? $restaurant_name) ?></h3>
                <p><?= htmlspecialchars($restaurant['email']) ?></p>
                <p><i class="fas fa-phone me-1"></i> <?= htmlspecialchars($restaurant['contact'] ?? 'Not provided') ?></p>
                <a href="#" class="profile-edit-btn" data-bs-toggle="modal" data-bs-target="#editProfileModal">
                    <i class="fas fa-edit me-1"></i> Edit Profile
                </a>
            </div>
            
            <ul class="nav flex-column flex-grow-1">
                <li class="nav-item">
                    <a class="nav-link <?= $active_page === 'dashboard' ? 'active' : '' ?>" href="restaurant_dashboard.php?page=dashboard">
                        <i class="fas fa-home me-2"></i><span>Dashboard</span>
                    </a>
                </li>
                <li class="nav-item">
                     
                </li>
                <li class="nav-item mt-auto">
                    <a class="nav-link text-warning" href="?action=logout">
                        <i class="fas fa-sign-out-alt me-2"></i><span>Logout</span>
                    </a>
                </li>
            </ul>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <?php if ($active_page === 'dashboard'): ?>
            <!-- Dashboard Header -->
            <div class="dashboard-header">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <h1><i class="fas fa-utensils me-3"></i>Welcome, <?= htmlspecialchars($restaurant_name) ?></h1>
                        <p class="mb-0">Manage your food donations and help reduce waste</p>
                    </div>
                    <div class="col-md-4 text-md-end">
                        <div class="d-inline-block bg-white text-dark p-2 rounded-pill position-relative">
                            <i class="fas fa-bell me-2"></i>
                            <span id="current-date"><?= date('F j, Y') ?></span>
                            <?php if (!empty($emergency_requests)): ?>
                                <span class="emergency-badge"><?= count($emergency_requests) ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Messages -->
            <?php if (!empty($success)): ?>
            <div class="alert alert-success alert-dismissible fade show" id="success-alert">
                <h5><i class="fas fa-check-circle me-2"></i>Success</h5>
                <span id="success-message"><?= htmlspecialchars($success) ?></span>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
            <div class="alert alert-danger alert-dismissible fade show" id="error-alert">
                <h5><i class="fas fa-exclamation-circle me-2"></i>Error</h5>
                <?php foreach ($errors as $error): ?>
                    <div><?= htmlspecialchars($error) ?></div>
                <?php endforeach; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>

            <!-- Statistics -->
            <div class="row mb-4">
                <div class="col-md-4">
                    <div class="stat-card total">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h5>Total Donations</h5>
                                <h2 id="total-donations"><?= $stats['total'] ?></h2>
                            </div>
                            <i class="fas fa-utensils fs-1 opacity-75"></i>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stat-card restaurants">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h5>Completed</h5>
                                <h2 id="completed-donations"><?= $stats['completed'] ?></h2>
                            </div>
                            <i class="fas fa-check-circle fs-1 opacity-75"></i>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stat-card pending">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h5>Assigned</h5>
                                <h2 id="pending-donations"><?= $stats['pending'] ?></h2>
                            </div>
                            <i class="fas fa-clock fs-1 opacity-75"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- New Donation Section -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-plus-circle me-2"></i> Create New Food Donation</h5>
                </div>
                <div class="card-body">
                    <form method="POST" id="donation-form">
                        <input type="hidden" name="action" value="add_donation">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Food Item *</label>
                                    <input type="text" class="form-control" id="food_item" name="food_item" 
                                           placeholder="e.g., Vegetable Curry" required>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Quantity *</label>
                                    <div class="quantity-unit-container">
                                        <input type="number" class="form-control quantity-input" id="quantity" 
                                               name="quantity" min="1" value="1" required>
                                        <select class="form-select unit-select" id="unit" name="unit" required>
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
                            </div>
                            
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Expiry Date</label>
                                    <input type="date" class="form-control" id="expiry" name="expiry_date"
                                           value="<?= $expiry_date ?>">
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Pickup Time *</label>
                                    <input type="datetime-local" class="form-control" id="pickup_time" 
                                           name="pickup_time" value="<?= $pickup_time ?>" required>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Status *</label>
                                    <select class="form-select" id="status" name="status" required>
                                        <option value="Available" selected>Available (Any NGO can claim)</option>
                                        <option value="Assigned">Assigned to Specific NGO</option>
                                        <option value="Pending">Pending Pickup</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Assign to NGO</label>
                                    <select class="form-select" id="ngo" name="ngo_id">
                                        <option value="">Select an NGO (Optional)</option>
                                        <?php foreach ($ngos as $ngo): ?>
                                        <option value="<?= $ngo['id'] ?>">
                                            <?= htmlspecialchars($ngo['name']) ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="col-12">
                                <div class="mb-3">
                                    <label class="form-label">Description</label>
                                    <textarea class="form-control" id="description" name="description" rows="3" 
                                              placeholder="Any special notes about the food"></textarea>
                                </div>
                            </div>
                            
                            <div class="col-12">
                                <div class="d-flex justify-content-end">
                                    <button type="reset" class="btn btn-secondary me-2">
                                        <i class="fas fa-redo me-1"></i> Reset
                                    </button>
                                    <button type="submit" class="btn btn-primary" name="add_donation">
                                        <i class="fas fa-paper-plane me-1"></i> Submit Donation
                                    </button>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Recent Donations Section -->
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="fas fa-history me-2"></i> Recent Donations</h5>
                    <span id="donations-count"><?= count($donations) ?> donations</span>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>Food Item</th>
                                    <th>Quantity</th>
                                    <th>Expiry</th>
                                    <th>Pickup Time</th>
                                    <th>Assigned NGO</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody id="donations-list">
                                <?php foreach ($donations as $donation): ?>
                                <?php
                                    $expiryDate = $donation['expiry_date'] ? 
                                        date('M j, Y', strtotime($donation['expiry_date'])) : 'N/A';
                                    
                                    $pickupTime = date('M j, Y H:i', strtotime($donation['pickup_time']));
                                    
                                    // Get NGO image if available
                                    $ngoPhotoPath = '';
                                    if ($donation['ngo_id']) {
                                        $ngoImages = json_decode($donation['ngo_images'] ?? '[]', true);
                                        
                                        if (!empty($ngoImages) && is_array($ngoImages)) {
                                            $firstImage = $ngoImages[0] ?? '';
                                            if (!empty($firstImage)) {
                                                $ngoPhotoPath = $firstImage;
                                            }
                                        }
                                    }
                                    
                                    // Default NGO image if not found
                                    if (empty($ngoPhotoPath)) {
                                        $ngoPhotoPath = 'https://images.unsplash.com/photo-1469571486292-0ba58a3f068b?ixlib=rb-4.0.3&auto=format&fit=crop&w=200&q=80';
                                    }
                                    
                                    // Map status for display
                                    $displayStatus = $donation['status'];
                                    $badgeClass = 'badge ';
                                    
                                    if ($donation['status'] === 'Available') {
                                        $badgeClass .= 'badge-available';
                                    } elseif ($donation['status'] === 'Assigned') {
                                        $badgeClass .= 'badge-assigned';
                                    } elseif ($donation['status'] === 'Accepted') {
                                        $badgeClass .= 'badge-completed';
                                        $displayStatus = 'Completed';
                                    } elseif ($donation['status'] === 'Pending' || $donation['status'] === 'Scheduled') {
                                        $badgeClass .= 'badge-pending';
                                    } elseif ($donation['status'] === 'Completed') {
                                        $badgeClass .= 'badge-completed';
                                    } elseif ($donation['status'] === 'Cancelled') {
                                        $badgeClass .= 'badge-cancelled';
                                    } else {
                                        $badgeClass .= 'badge-available';
                                    }
                                ?>
                                <tr>
                                    <td><?= htmlspecialchars($donation['food_item']) ?></td>
                                    <td><strong><?= $donation['quantity'] ?> <?= $donation['unit'] ?></strong></td>
                                    <td><?= $expiryDate ?></td>
                                    <td><?= $pickupTime ?></td>
                                    <td>
                                        <?php if ($donation['ngo_name']): ?>
                                        <div class="d-flex align-items-center">
                                            <img src="<?= $ngoPhotoPath ?>" 
                                                 class="ngo-logo me-2" 
                                                 alt="<?= htmlspecialchars($donation['ngo_name']) ?>">
                                            <?= htmlspecialchars($donation['ngo_name']) ?>
                                        </div>
                                        <?php else: ?>
                                        Not assigned
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="<?= $badgeClass ?>"><?= $displayStatus ?></span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        
            <!-- NGO Partners Section -->
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="fas fa-hand-holding-heart me-2"></i> NGO Partners</h5>
                    <span><?= count($ngos) ?> partners</span>
                </div>
                <div class="card-body">
                    <div class="row">
                        <?php foreach ($ngos as $ngo): ?>
                        <?php
                            // Get NGO images
                            $ngoImages = json_decode($ngo['images'] ?? '[]', true);
                            $ngoPhotoPath = '';
                            
                            // Check if we have images stored in the database
                            if (!empty($ngoImages) && is_array($ngoImages)) {
                                // Get the first image
                                $firstImage = $ngoImages[0] ?? '';
                                if (!empty($firstImage)) {
                                    $ngoPhotoPath = $firstImage;
                                }
                            }
                            
                            // If we still don't have an image, use default
                            if (empty($ngoPhotoPath)) {
                                $ngoPhotoPath = 'https://images.unsplash.com/photo-1469571486292-0ba58a3f068b?ixlib=rb-4.0.3&auto=format&fit=crop&w=200&q=80';
                            }
                        ?>
                        <div class="col-md-4 mb-4">
                            <div class="ngo-card">
                                <div class="d-flex align-items-center mb-3">
                                    <img src="<?= $ngoPhotoPath ?>" 
                                         class="ngo-logo me-3" 
                                         alt="<?= htmlspecialchars($ngo['name']) ?>">
                                    <div>
                                        <h5 class="mb-0"><?= htmlspecialchars($ngo['name']) ?></h5>
                                        <p class="mb-0 text-muted"><?= htmlspecialchars($ngo['contact_person']) ?></p>
                                    </div>
                                </div>
                                <div class="mb-2">
                                    <i class="fas fa-phone me-2 text-muted"></i> <?= htmlspecialchars($ngo['contact']) ?>
                                </div>
                                <div class="mb-2">
                                    <i class="fas fa-envelope me-2 text-muted"></i> <?= htmlspecialchars($ngo['email']) ?>
                                </div>
                                <div class="mb-3">
                                    <i class="fas fa-map-marker-alt me-2 text-muted"></i> <?= htmlspecialchars($ngo['address']) ?>
                                </div>
                                <div class="mt-auto">
                                    <button class="btn btn-primary w-100" 
                                            data-bs-toggle="modal" 
                                            data-bs-target="#quickDonateModal"
                                            data-ngo-id="<?= $ngo['id'] ?>"
                                            data-ngo-name="<?= htmlspecialchars($ngo['name']) ?>">
                                        <i class="fas fa-hand-holding-heart me-1"></i> Donate Now
                                    </button>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        <?php elseif ($active_page === 'reservations'): ?>
            <!-- Reservations Page -->
            <div class="row mb-4">
                <div class="col-12">
                    <h2 class="page-title"><i class="fas fa-calendar-alt me-2"></i> Restaurant Reservations</h2>
                </div>
            </div>
            
            <!-- Messages -->
            <?php if (!empty($success)): ?>
            <div class="alert alert-success alert-dismissible fade show" id="success-alert">
                <h5><i class="fas fa-check-circle me-2"></i>Success</h5>
                <span id="success-message"><?= htmlspecialchars($success) ?></span>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
            <div class="alert alert-danger alert-dismissible fade show" id="error-alert">
                <h5><i class="fas fa-exclamation-circle me-2"></i>Error</h5>
                <?php foreach ($errors as $error): ?>
                    <div><?= htmlspecialchars($error) ?></div>
                <?php endforeach; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>
            
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="fas fa-list me-2"></i> All Reservations</h5>
                    <span><?= count($reservations) ?> reservations</span>
                </div>
                <div class="card-body">
                    <?php if (!empty($reservations)): ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead>
                                    <tr>
                                        <th>Customer</th>
                                        <th>Contact</th>
                                        <th>Date & Time</th>
                                        <th>Party Size</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($reservations as $reservation): ?>
                                        <tr>
                                            <td>
                                                <div class="d-flex flex-column">
                                                    <strong><?= htmlspecialchars($reservation['customer_name']) ?></strong>
                                                    <small class="text-muted"><?= htmlspecialchars($reservation['customer_email']) ?></small>
                                                </div>
                                            </td>
                                            <td><?= htmlspecialchars($reservation['phone']) ?></td>
                                            <td>
                                                <?= date('M j, Y', strtotime($reservation['reservation_date'])) ?><br>
                                                <small class="text-muted"><?= date('g:i A', strtotime($reservation['reservation_time'])) ?></small>
                                            </td>
                                            <td>
                                                <span class="badge bg-primary"><?= $reservation['guests'] ?> people</span>
                                            </td>
                                            <td>
                                                <?php 
                                                    $statusClass = '';
                                                    if ($reservation['status'] === 'pending') {
                                                        $statusClass = 'badge-reservation-pending';
                                                    } elseif ($reservation['status'] === 'confirmed') {
                                                        $statusClass = 'badge-reservation-confirmed';
                                                    } elseif ($reservation['status'] === 'cancelled') {
                                                        $statusClass = 'badge-reservation-cancelled';
                                                    }
                                                ?>
                                                <span class="badge reservation-badge <?= $statusClass ?>">
                                                    <?= ucfirst($reservation['status']) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <form method="POST" class="d-flex">
                                                    <input type="hidden" name="reservation_id" value="<?= $reservation['id'] ?>">
                                                    <select name="status" class="form-select form-select-sm me-2" style="width: 120px;">
                                                        <option value="pending" <?= $reservation['status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                                                        <option value="confirmed" <?= $reservation['status'] === 'confirmed' ? 'selected' : '' ?>>Confirm</option>
                                                        <option value="cancelled" <?= $reservation['status'] === 'cancelled' ? 'selected' : '' ?>>Cancel</option>
                                                    </select>
                                                    <button type="submit" name="update_reservation" class="btn btn-sm btn-primary">
                                                        <i class="fas fa-save"></i>
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                            <h5>No reservations found</h5>
                            <p class="text-muted">Your reservations will appear here when customers book tables.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
        
        <!-- Footer -->
        <div class="text-center text-muted py-4 mt-4">
            <p>© <?= date('Y') ?> FoodBridge - Connecting Restaurants with NGOs to Reduce Food Waste</p>
            <p class="small">Making the world a better place, one meal at a time</p>
        </div>
    </div>

    <!-- Edit Profile Modal -->
    <div class="modal fade" id="editProfileModal" tabindex="-1" aria-labelledby="editProfileModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="update_profile" value="1">
                    <div class="modal-header">
                        <h5 class="modal-title" id="editProfileModalLabel">
                            <i class="fas fa-user-edit me-2"></i> Edit Restaurant Profile
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="profile-preview-container mb-4">
                            <?php if (!empty($photoPath)): ?>
                                <img src="<?= $photoPath ?>" 
                                     class="profile-preview" id="profilePreview">
                            <?php else: ?>
                                <div id="profilePreview" class="profile-preview d-flex align-items-center justify-content-center bg-light">
                                    <i class="fas fa-utensils text-dark fs-1"></i>
                                </div>
                            <?php endif; ?>
                            
                            <label class="file-upload-label">
                                <i class="fas fa-cloud-upload-alt me-2"></i> Choose New Profile Image
                                <input type="file" name="image" id="profileImage" accept="image/*" class="d-none">
                            </label>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Restaurant Name *</label>
                                    <input type="text" class="form-control" name="name" 
                                           value="<?= htmlspecialchars($restaurant['name'] ?? $restaurant_name) ?>" required>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Email Address *</label>
                                    <input type="email" class="form-control" name="email" 
                                           value="<?= htmlspecialchars($restaurant['email']) ?>" required>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Phone Number *</label>
                                    <input type="text" class="form-control" name="contact" 
                                           value="<?= htmlspecialchars($restaurant['contact'] ?? '') ?>" required>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Image Gallery -->
                        <?php if (!empty($restaurantImages)): ?>
                        <div class="mb-4">
                            <h6>Restaurant Images</h6>
                            <p class="text-muted small">Select images to remove</p>
                            <div class="image-gallery">
                                <?php foreach ($restaurantImages as $image): ?>
                                <div class="gallery-item">
                                    <img src="<?= $image ?>" alt="Restaurant Image">
                                    <div class="remove-image" data-image="<?= $image ?>">
                                        <i class="fas fa-times"></i>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            <input type="hidden" name="remove_images[]" id="removeImages" value="">
                        </div>
                        <?php endif; ?>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Quick Donate Modal -->
    <div class="modal fade" id="quickDonateModal" tabindex="-1" aria-labelledby="quickDonateModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content quick-donate-modal">
                <form method="POST" id="quick-donate-form">
                    <input type="hidden" name="action" value="quick_donation">
                    <input type="hidden" id="modal_ngo_id" name="ngo_id" value="">
                    
                    <div class="modal-header">
                        <h5 class="modal-title" id="quickDonateModalLabel">
                            <i class="fas fa-donate"></i> Quick Donation to <span id="modal-ngo-name"></span>
                        </h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Food Item *</label>
                                    <input type="text" class="form-control" name="food_item" 
                                           placeholder="e.g., Vegetable Curry" required>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Quantity *</label>
                                    <div class="quantity-unit-container">
                                        <input type="number" class="form-control" name="quantity" min="1" value="1" required>
                                        <select class="form-select" name="unit" required>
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
                            </div>
                            
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Expiry Date</label>
                                    <input type="date" class="form-control" name="expiry_date"
                                           value="<?= $expiry_date ?>">
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Pickup Time *</label>
                                    <input type="datetime-local" class="form-control" 
                                           name="pickup_time" value="<?= $pickup_time ?>" required>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Status *</label>
                                    <select class="form-select" name="status" required>
                                        <option value="Assigned" selected>Assigned to NGO</option>
                                        <option value="Pending">Pending Pickup</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="col-12">
                                <div class="mb-3">
                                    <label class="form-label">Description</label>
                                    <textarea class="form-control" name="description" rows="2" 
                                              placeholder="Any special notes about the food"></textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <i class="fas fa-times me-1"></i> Cancel
                        </button>
                        <button type="submit" class="btn btn-primary" name="quick_donation">
                            <i class="fas fa-paper-plane me-1"></i> Submit Donation
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Emergency Notification Modal -->
    <div class="modal fade" id="emergencyNotificationModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title"><i class="fas fa-exclamation-triangle me-2"></i> Emergency Food Requests</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <?php if (!empty($emergency_requests)): ?>
                        <div class="alert alert-danger">
                            <strong>Urgent!</strong> The following NGOs have requested immediate food assistance.
                        </div>
                        <div class="list-group">
                            <?php foreach ($emergency_requests as $request): ?>
                                <div class="list-group-item">
                                    <div class="d-flex w-100 justify-content-between">
                                        <h5 class="mb-1"><?= htmlspecialchars($request['ngo_name']) ?></h5>
                                        <small><?= date('M j, Y H:i', strtotime($request['created_at'])) ?></small>
                                    </div>
                                    <p class="mb-1"><?= htmlspecialchars($request['message']) ?></p>
                                    <div class="mt-2">
                                        <span class="badge bg-danger"><?= $request['quantity'] ?> meals requested</span>
                                        <?php if ($request['restaurant_id']): ?>
                                            <span class="badge bg-secondary">Specific to your restaurant</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">For all restaurants</span>
                                        <?php endif; ?>
                                    </div>
                                    <form method="POST" class="mt-3">
                                        <input type="hidden" name="request_id" value="<?= $request['id'] ?>">
                                        <button type="submit" class="btn btn-success" name="fulfill_emergency">
                                            <i class="fas fa-check me-1"></i> Mark as Fulfilled
                                        </button>
                                    </form>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <i class="fas fa-check-circle fa-3x text-success mb-3"></i>
                            <h4>No emergency requests at this time</h4>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto-hide alerts after 5 seconds
        setTimeout(() => {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 5000);
        
        // Update current date
        const now = new Date();
        const options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
        document.getElementById('current-date').textContent = now.toLocaleDateString('en-US', options);
        
        // Handle Quick Donate Modal
        const quickDonateModal = document.getElementById('quickDonateModal');
        if (quickDonateModal) {
            quickDonateModal.addEventListener('show.bs.modal', event => {
                const button = event.relatedTarget;
                const ngoId = button.getAttribute('data-ngo-id');
                const ngoName = button.getAttribute('data-ngo-name');
                
                // Update modal content
                const modalTitle = quickDonateModal.querySelector('#modal-ngo-name');
                const ngoIdInput = quickDonateModal.querySelector('#modal_ngo_id');
                
                modalTitle.textContent = ngoName;
                ngoIdInput.value = ngoId;
                
                // Reset form fields
                const form = quickDonateModal.querySelector('#quick-donate-form');
                form.reset();
                
                // Set default values
                form.querySelector('input[name="expiry_date"]').value = '<?= $expiry_date ?>';
                form.querySelector('input[name="pickup_time"]').value = '<?= $pickup_time ?>';
                form.querySelector('select[name="status"]').value = 'Assigned';
            });
        }
        
        // Focus on first input when modal opens
        quickDonateModal.addEventListener('shown.bs.modal', () => {
            quickDonateModal.querySelector('input[name="food_item"]').focus();
        });
        
        // Profile image preview
        const profileImage = document.getElementById('profileImage');
        if (profileImage) {
            profileImage.addEventListener('change', function(e) {
                const file = e.target.files[0];
                if (file) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        const preview = document.getElementById('profilePreview');
                        
                        // If it's the icon, replace with image
                        if (preview.tagName === 'DIV') {
                            const img = document.createElement('img');
                            img.src = e.target.result;
                            img.className = 'profile-preview';
                            img.id = 'profilePreview';
                            preview.parentNode.replaceChild(img, preview);
                        } 
                        // If it's already an image, update src
                        else {
                            preview.src = e.target.result;
                        }
                    }
                    reader.readAsDataURL(file);
                }
            });
        }
        
        // Image removal functionality
        const removeButtons = document.querySelectorAll('.remove-image');
        const removeImagesInput = document.getElementById('removeImages');
        let imagesToRemove = [];
        
        removeButtons.forEach(button => {
            button.addEventListener('click', function() {
                const imagePath = this.getAttribute('data-image');
                imagesToRemove.push(imagePath);
                
                // Update hidden input
                removeImagesInput.value = JSON.stringify(imagesToRemove);
                
                // Remove from UI
                this.parentElement.remove();
                
                alert('Image will be removed when you save changes');
            });
        });
        
        // Status logic - disable NGO selection when not assigning
        const statusSelect = document.getElementById('status');
        const ngoSelect = document.getElementById('ngo');
        
        function updateNgoSelect() {
            if (statusSelect.value === 'Available') {
                ngoSelect.disabled = true;
                ngoSelect.value = '';
            } else {
                ngoSelect.disabled = false;
            }
        }
        
        // Initial update
        updateNgoSelect();
        
        // Add event listener
        statusSelect.addEventListener('change', updateNgoSelect);
        
        // Show emergency notification modal if there are requests
        <?php if (!empty($emergency_requests)): ?>
        document.addEventListener('DOMContentLoaded', function() {
            const emergencyModal = new bootstrap.Modal(document.getElementById('emergencyNotificationModal'));
            emergencyModal.show();
        });
        <?php endif; ?>
    </script>
</body>
</html>