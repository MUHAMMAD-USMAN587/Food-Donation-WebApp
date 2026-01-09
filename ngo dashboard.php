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
$ngo = [];
$available_donations = [];
$assigned_donations = [];
$emergency_requests = [];
$restaurants = [];
$stats = [
    'total' => 0,
    'available' => 0
];

// Redirect to login if not authenticated
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'ngo') {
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

// Check if user is logging out
if (isset($_GET['action'])) {
    if ($_GET['action'] === 'logout') {
        session_destroy();
        header('Location: login.php');
        exit;
    }
}

// Set NGO ID from session
$ngo_id = $_SESSION['user_id'];
$ngo_name = $_SESSION['name'];

// Fetch NGO details
try {
    $stmt = $pdo->prepare("SELECT * FROM ngos WHERE id = ?");
    $stmt->execute([$ngo_id]);
    $ngo = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$ngo) {
        session_destroy();
        header("Location: login.php");
        exit;
    }
} catch(PDOException $e) {
    $errors[] = "Error fetching NGO: " . $e->getMessage();
}

// Handle Profile Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $name = $_POST['name'] ?? $ngo['name'];
    $email = $_POST['email'] ?? $ngo['email'];
    $contact = $_POST['contact'] ?? $ngo['contact'];
    $contact_person = $_POST['contact_person'] ?? $ngo['contact_person'];
    $address = $_POST['address'] ?? $ngo['address'];
    
    // Get existing images
    $ngoImages = json_decode($ngo['images'] ?? '[]', true);
    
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
                array_unshift($ngoImages, $target_file);
                
                // Keep only the first 5 images
                $ngoImages = array_slice($ngoImages, 0, 5);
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
            $key = array_search($image_to_remove, $ngoImages);
            if ($key !== false) {
                unset($ngoImages[$key]);
            }
        }
        // Reindex array
        $ngoImages = array_values($ngoImages);
    }
    
    if (empty($errors)) {
        try {
            $update_stmt = $pdo->prepare("UPDATE ngos SET name = ?, email = ?, contact = ?, contact_person = ?, address = ?, images = ? WHERE id = ?");
            $update_stmt->execute([
                $name, 
                $email, 
                $contact,
                $contact_person,
                $address,
                json_encode($ngoImages), 
                $ngo_id
            ]);
            
            // Update session name if changed
            $_SESSION['name'] = $name;
            
            // Update NGO data
            $ngo['name'] = $name;
            $ngo['email'] = $email;
            $ngo['contact'] = $contact;
            $ngo['contact_person'] = $contact_person;
            $ngo['address'] = $address;
            $ngo['images'] = json_encode($ngoImages);
            
            $success = "Profile updated successfully!";
        } catch(PDOException $e) {
            $errors[] = "Error updating profile: " . $e->getMessage();
        }
    }
}

// Handle Donation Claim (Mark as Completed Immediately)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['claim_donation'])) {
    $donation_id = $_POST['donation_id'] ?? 0;
    
    if ($donation_id) {
        try {
            // Check if donation is still available
            $stmt = $pdo->prepare("SELECT status FROM donations WHERE id = ?");
            $stmt->execute([$donation_id]);
            $donation = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($donation && $donation['status'] === 'Available') {
                // Claim the donation and mark as completed
                $stmt = $pdo->prepare("UPDATE donations SET ngo_id = ?, status = 'Completed' WHERE id = ?");
                $stmt->execute([$ngo_id, $donation_id]);
                
                $success = "Donation claimed successfully!";
            } else {
                $errors[] = "Donation is no longer available";
            }
        } catch(PDOException $e) {
            $errors[] = "Error claiming donation: " . $e->getMessage();
        }
    }
}

// Handle Emergency Request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_emergency'])) {
    $message = trim($_POST['message'] ?? '');
    $quantity = (int)($_POST['quantity'] ?? 0);
    $restaurant_id = $_POST['restaurant_id'] ?? null; // null means all restaurants
    //  if ($restaurant_id === '') {
        $restaurant_id = null;
   /// }
    
    // Validation
    if (empty($message)) $errors[] = "Request message is required";
    if ($quantity <= 0) $errors[] = "Quantity must be greater than zero";
    
    if (empty($errors)) {
        try {
            // Create emergency request
            $stmt = $pdo->prepare("INSERT INTO emergency_requests (ngo_id, restaurant_id, message, quantity) VALUES (?, ?, ?, ?)");
            $stmt->execute([$ngo_id, $restaurant_id, $message, $quantity]);
            
            $success = "Emergency request submitted successfully!";
        } catch(PDOException $e) {
            $errors[] = "Error creating request: " . $e->getMessage();
        }
    }
}

// Fetch dashboard data
try {
    // Fetch unassigned donations (status = 'Available' and ngo_id is NULL)
    $stmt = $pdo->prepare("SELECT d.*, r.name AS restaurant_name, r.address AS restaurant_address, r.images AS restaurant_images
                        FROM donations d
                        JOIN restaurants r ON d.restaurant_id = r.id
                        WHERE d.status = 'Available' AND d.ngo_id IS NULL
                        ORDER BY d.created_at DESC");
    $stmt->execute();
    $available_donations = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Fetch completed donations for this NGO
    $stmt = $pdo->prepare("SELECT d.*, r.name AS restaurant_name, r.address AS restaurant_address, r.images AS restaurant_images
                        FROM donations d
                        JOIN restaurants r ON d.restaurant_id = r.id
                        WHERE d.ngo_id = ? AND d.status = 'Completed'
                        ORDER BY d.created_at DESC");
    $stmt->execute([$ngo_id]);
    $assigned_donations = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get statistics
    $total = $pdo->prepare("SELECT COUNT(*) FROM donations WHERE ngo_id = ? AND status = 'Completed'");
    $total->execute([$ngo_id]);
    $stats['total'] = $total->fetchColumn();

    $available = $pdo->prepare("SELECT COUNT(*) FROM donations 
                            WHERE status = 'Available' AND ngo_id IS NULL");
    $available->execute();
    $stats['available'] = $available->fetchColumn();
    
    // Fetch emergency requests for this NGO
    $stmt = $pdo->prepare("SELECT er.*, r.name AS restaurant_name 
                         FROM emergency_requests er
                         LEFT JOIN restaurants r ON er.restaurant_id = r.id
                         WHERE er.ngo_id = ? 
                         ORDER BY er.created_at DESC");
    $stmt->execute([$ngo_id]);
    $emergency_requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Fetch all restaurants for emergency request dropdown
    $stmt = $pdo->query("SELECT id, name FROM restaurants");
    $restaurants = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch(PDOException $e) {
    $errors[] = "Database error: " . $e->getMessage();
}

// Get NGO images for display
$ngoImages = json_decode($ngo['images'] ?? '[]', true);
$photoPath = '';

// Check if we have images stored in the database
if (!empty($ngoImages) && is_array($ngoImages)) {
    // Get the first image
    $firstImage = $ngoImages[0] ?? '';
    if (!empty($firstImage)) {
        $photoPath = $firstImage;
    }
}

// If we still don't have an image, use default
if (empty($photoPath)) {
    $photoPath = 'https://images.unsplash.com/photo-1543339308-43e59d6b73a6?ixlib=rb-4.0.3&auto=format&fit=crop&w=200&q=80';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FoodShare - NGO Food Donation Platform</title>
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
            --ngo-primary: #4361ee;
            --ngo-primary-dark: #3a56d4;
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
            background-color: var(--ngo-primary);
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
        
        .stat-card.total { background: linear-gradient(135deg, var(--ngo-primary), var(--ngo-primary-dark)); }
        .stat-card.assigned { background: linear-gradient(135deg, #4361ee, #3a56d4); }
        .stat-card.available { background: linear-gradient(135deg, #06d6a0, #048a81); }
        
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
            background-color: rgba(67, 97, 238, 0.1);
            color: var(--ngo-primary);
        }
        
        .badge-accepted {
            background-color: rgba(255, 152, 0, 0.1);
            color: var(--warning);
        }
        
        .badge-completed {
            background-color: rgba(76, 175, 80, 0.1);
            color: var(--success);
        }
        
        .badge-cancelled {
            background-color: rgba(244, 67, 54, 0.1);
            color: var(--danger);
        }
        
        .badge-open {
            background-color: rgba(67, 97, 238, 0.1);
            color: var(--ngo-primary);
        }
        
        .badge-fulfilled {
            background-color: rgba(76, 175, 80, 0.1);
            color: var(--success);
        }
        
        .btn-primary {
            background: var(--ngo-primary);
            border-color: var(--ngo-primary);
            border-radius: 8px;
            padding: 10px 20px;
            font-weight: 500;
        }
        
        .btn-primary:hover {
            background: var(--ngo-primary-dark);
            border-color: var(--ngo-primary-dark);
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(67, 97, 238, 0.3);
        }
        
        .btn-success {
            background: var(--success);
            border-color: var(--success);
        }
        
        .btn-warning {
            background: var(--warning);
            border-color: var(--warning);
        }
        
        .btn-danger {
            background: var(--danger);
            border-color: var(--danger);
        }
        
        .alert {
            border-radius: 10px;
            padding: 15px 20px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.05);
        }
        
        .alert-success {
            background: rgba(76, 175, 80, 0.1);
            border-left: 4px solid var(--success);
            color: var(--success);
        }
        
        .alert-danger {
            background: rgba(244, 67, 54, 0.1);
            border-left: 4px solid var(--danger);
            color: var(--danger);
        }
        
        .restaurant-logo {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid rgba(67, 97, 238, 0.2);
        }
        
        .ngo-logo {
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
        
        .main-content {
            margin-left: 250px;
            padding: 20px;
            width: calc(100% - 250px);
        }
        
        .dashboard-header {
            background: linear-gradient(135deg, var(--ngo-primary), var(--ngo-primary-dark));
            color: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 10px 20px rgba(67, 97, 238, 0.2);
        }
        
        .dashboard-header h1 {
            font-weight: 700;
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
            border: 3px solid var(--ngo-primary);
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
        
        .donation-card {
            border-left: 4px solid var(--ngo-primary);
            transition: all 0.3s;
        }
        
        .donation-card:hover {
            border-left-width: 6px;
        }
        
        .emergency-card {
            border-left: 4px solid var(--danger);
            transition: all 0.3s;
        }
        
        .emergency-card:hover {
            border-left-width: 6px;
        }
        
        .action-buttons {
            display: flex;
            gap: 10px;
        }
        
        .status-badge {
            font-size: 0.8rem;
            padding: 5px 10px;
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
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar" style="width: 250px;">
        <div class="d-flex flex-column h-100">
            <div class="text-center mb-4 pt-3">
                <h4 class="text-white"><i class="fas fa-hands-helping me-2"></i>FoodShare</h4>
                <hr class="mt-3 bg-light">
            </div>
            
            <div class="restaurant-info">
                <img src="<?= $photoPath ?>" 
                     class="ngo-logo" alt="NGO Logo">
                <h3><?= htmlspecialchars($ngo['name'] ?? $ngo_name) ?></h3>
                <p><?= htmlspecialchars($ngo['email']) ?></p>
                <p><i class="fas fa-phone me-1"></i> <?= htmlspecialchars($ngo['contact'] ?? 'Not provided') ?></p>
                <a href="#" class="profile-edit-btn" data-bs-toggle="modal" data-bs-target="#editProfileModal">
                    <i class="fas fa-edit me-1"></i> Edit Profile
                </a>
            </div>
            
            <ul class="nav flex-column flex-grow-1">
                <li class="nav-item">
                    <a class="nav-link active" href="#">
                        <i class="fas fa-home me-2"></i><span>Dashboard</span>
                    </a>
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
        <!-- Dashboard Header -->
        <div class="dashboard-header">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h1><i class="fas fa-hands-helping me-3"></i>Welcome, <?= htmlspecialchars($ngo_name) ?></h1>
                    <p class="mb-0">Manage food donations and help those in need</p>
                </div>
                <div class="col-md-4 text-md-end">
                    <div class="d-inline-block bg-white text-dark p-2 rounded-pill">
                        <i class="fas fa-calendar me-2"></i>
                        <span id="current-date"><?= date('F j, Y') ?></span>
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
                            <h5>Total Completed</h5>
                            <h2 id="total-donations"><?= $stats['total'] ?></h2>
                        </div>
                        <i class="fas fa-gift fs-1 opacity-75"></i>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card available">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5>Available</h5>
                            <h2 id="available-donations-count"><?= $stats['available'] ?></h2>
                        </div>
                        <i class="fas fa-box-open fs-1 opacity-75"></i>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card assigned" style="background: linear-gradient(135deg, #6c757d, #495057);">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5>Assigned</h5>
                            <h2>0</h2>
                        </div>
                        <i class="fas fa-hand-holding-heart fs-1 opacity-75"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Available Donations Section -->
        <div class="card" id="available-donations">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="fas fa-gift me-2"></i> Available Donations</h5>
                <span><?= count($available_donations) ?> donations available</span>
            </div>
            <div class="card-body">
                <?php if (!empty($available_donations)): ?>
                    <div class="row">
                        <?php foreach ($available_donations as $donation): ?>
                            <?php
                                $expiryDate = $donation['expiry_date'] ? 
                                    date('M j, Y', strtotime($donation['expiry_date'])) : 'N/A';
                                
                                $pickupTime = date('M j, Y H:i', strtotime($donation['pickup_time']));
                                
                                // Get restaurant image if available
                                $restaurantPhotoPath = '';
                                if ($donation['restaurant_id']) {
                                    $restaurantImages = json_decode($donation['restaurant_images'] ?? '[]', true);
                                    
                                    if (!empty($restaurantImages) && is_array($restaurantImages)) {
                                        $firstImage = $restaurantImages[0] ?? '';
                                        if (!empty($firstImage)) {
                                            $restaurantPhotoPath = $firstImage;
                                        }
                                    }
                                }
                                
                                // Default restaurant image if not found
                                if (empty($restaurantPhotoPath)) {
                                    $restaurantPhotoPath = 'https://images.unsplash.com/photo-1517248135467-4c7edcad34c4?ixlib=rb-1.2.1&auto=format&fit=crop&w=200&q=80';
                                }
                            ?>
                            <div class="col-md-6 mb-4">
                                <div class="card donation-card h-100">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-start mb-3">
                                            <div>
                                                <h5 class="card-title"><?= htmlspecialchars($donation['food_item']) ?></h5>
                                                <div class="badge badge-available status-badge">Available</div>
                                            </div>
                                            <div class="text-end">
                                                <h4 class="text-primary"><?= $donation['quantity'] ?> <?= $donation['unit'] ?></h4>
                                            </div>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <div class="d-flex align-items-center mb-2">
                                                <img src="<?= $restaurantPhotoPath ?>" 
                                                     class="restaurant-logo me-2" 
                                                     alt="<?= htmlspecialchars($donation['restaurant_name']) ?>">
                                                <strong><?= htmlspecialchars($donation['restaurant_name']) ?></strong>
                                            </div>
                                            
                                            <div class="d-flex align-items-center mb-2">
                                                <i class="fas fa-map-marker-alt me-2 text-muted"></i>
                                                <span><?= htmlspecialchars($donation['restaurant_address']) ?></span>
                                            </div>
                                            
                                            <div class="d-flex align-items-center mb-2">
                                                <i class="fas fa-clock me-2 text-muted"></i>
                                                <span>Pickup by: <?= $pickupTime ?></span>
                                            </div>
                                            
                                            <?php if ($expiryDate !== 'N/A'): ?>
                                            <div class="d-flex align-items-center">
                                                <i class="fas fa-hourglass-half me-2 text-muted"></i>
                                                <span>Expires: <?= $expiryDate ?></span>
                                            </div>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <?php if ($donation['description']): ?>
                                        <div class="mb-3">
                                            <p class="mb-0"><?= htmlspecialchars($donation['description']) ?></p>
                                        </div>
                                        <?php endif; ?>
                                        
                                        <form method="POST" class="mt-3">
                                            <input type="hidden" name="donation_id" value="<?= $donation['id'] ?>">
                                            <button type="submit" class="btn btn-primary w-100" name="claim_donation">
                                                <i class="fas fa-hand-holding-heart me-1"></i> Claim Donation
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center py-5">
                        <i class="fas fa-gift fs-1 text-muted mb-3"></i>
                        <h4>No available donations at the moment</h4>
                        <p class="text-muted">Check back later for new donations</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- My Donations Section -->
        <div class="card" id="my-donations">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="fas fa-box-open me-2"></i> My Completed Donations</h5>
                <span><?= count($assigned_donations) ?> donations completed</span>
            </div>
            <div class="card-body">
                <?php if (!empty($assigned_donations)): ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>Food Item</th>
                                    <th>Quantity</th>
                                    <th>Restaurant</th>
                                    <th>Pickup Time</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($assigned_donations as $donation): ?>
                                    <?php
                                        $expiryDate = $donation['expiry_date'] ? 
                                            date('M j, Y', strtotime($donation['expiry_date'])) : 'N/A';
                                        
                                        $pickupTime = date('M j, Y H:i', strtotime($donation['pickup_time']));
                                        
                                        // Get restaurant image if available
                                        $restaurantPhotoPath = '';
                                        if ($donation['restaurant_id']) {
                                            $restaurantImages = json_decode($donation['restaurant_images'] ?? '[]', true);
                                            
                                            if (!empty($restaurantImages) && is_array($restaurantImages)) {
                                                $firstImage = $restaurantImages[0] ?? '';
                                                if (!empty($firstImage)) {
                                                    $restaurantPhotoPath = $firstImage;
                                                }
                                            }
                                        }
                                        
                                        // Default restaurant image if not found
                                        if (empty($restaurantPhotoPath)) {
                                            $restaurantPhotoPath = 'https://images.unsplash.com/photo-1517248135467-4c7edcad34c4?ixlib=rb-1.2.1&auto=format&fit=crop&w=200&q=80';
                                        }
                                        
                                        // Status badge
                                        $badgeClass = 'badge badge-completed';
                                    ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <img src="<?= $restaurantPhotoPath ?>" 
                                                     class="restaurant-logo me-2" 
                                                     alt="<?= htmlspecialchars($donation['restaurant_name']) ?>">
                                                <div>
                                                    <strong><?= htmlspecialchars($donation['food_item']) ?></strong>
                                                    <?php if ($expiryDate !== 'N/A'): ?>
                                                    <div class="small text-muted">
                                                        <i class="fas fa-hourglass-half me-1"></i> Expires: <?= $expiryDate ?>
                                                    </div>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <strong><?= $donation['quantity'] ?> <?= $donation['unit'] ?></strong>
                                        </td>
                                        <td><?= htmlspecialchars($donation['restaurant_name']) ?></td>
                                        <td><?= $pickupTime ?></td>
                                        <td>
                                            <span class="<?= $badgeClass ?>">Completed</span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-center py-5">
                        <i class="fas fa-box-open fs-1 text-muted mb-3"></i>
                        <h4>No completed donations yet</h4>
                        <p class="text-muted">Claim available donations to get started</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Emergency Requests Section -->
        <div class="card" id="emergency">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="fas fa-exclamation-triangle me-2"></i> Emergency Food Requests</h5>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#emergencyModal">
                    <i class="fas fa-plus me-1"></i> New Request
                </button>
            </div>
            <div class="card-body">
                <?php if (!empty($emergency_requests)): ?>
                    <div class="row">
                        <?php foreach ($emergency_requests as $request): ?>
                            <?php
                                $createdAt = date('M j, Y H:i', strtotime($request['created_at']));
                                $badgeClass = 'badge ';
                                if ($request['status'] === 'Open') {
                                    $badgeClass .= 'badge-open';
                                } elseif ($request['status'] === 'Fulfilled') {
                                    $badgeClass .= 'badge-fulfilled';
                                } elseif ($request['status'] === 'Cancelled') {
                                    $badgeClass .= 'badge-cancelled';
                                }
                            ?>
                            <div class="col-md-6 mb-4">
                                <div class="card emergency-card h-100">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-start mb-3">
                                            <h5>Emergency Request #<?= $request['id'] ?></h5>
                                            <span class="<?= $badgeClass ?>"><?= $request['status'] ?></span>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <p><i class="fas fa-info-circle me-2 text-primary"></i> <?= htmlspecialchars($request['message']) ?></p>
                                        </div>
                                        
                                        <div class="d-flex justify-content-between">
                                            <div>
                                                <span class="badge bg-primary">
                                                    <i class="fas fa-utensils me-1"></i> 
                                                    <?= $request['quantity'] ?> meals requested
                                                </span>
                                                <?php if ($request['restaurant_name']): ?>
                                                <span class="badge bg-secondary mt-1">
                                                    <i class="fas fa-utensils me-1"></i> 
                                                    For: <?= htmlspecialchars($request['restaurant_name']) ?>
                                                </span>
                                                <?php else: ?>
                                                <span class="badge bg-secondary mt-1">
                                                    <i class="fas fa-utensils me-1"></i> 
                                                    For: All Restaurants
                                                </span>
                                                <?php endif; ?>
                                            </div>
                                            <div>
                                                <small class="text-muted"><?= $createdAt ?></small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center py-5">
                        <i class="fas fa-exclamation-triangle fs-1 text-muted mb-3"></i>
                        <h4>No emergency requests created</h4>
                        <p class="text-muted">Create your first emergency request using the button above</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Emergency Request Modal -->
        <div class="modal fade" id="emergencyModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="fas fa-exclamation-triangle me-2"></i> New Emergency Request</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form method="POST">
                        <div class="modal-body">
                            <div class="mb-3">
                                <label class="form-label">Request Details *</label>
                                <textarea class="form-control" name="message" rows="3" 
                                          placeholder="Explain your emergency situation and food needs" required></textarea>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Estimated Meals Needed *</label>
                                <input type="number" class="form-control" name="quantity" min="1" 
                                       placeholder="Enter number of meals" required>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Request To</label>
                                <select class="form-select" name="restaurant_id">
                                    <option value="">All Restaurants</option>
                                    <?php foreach ($restaurants as $restaurant): ?>
                                    <option value="<?= $restaurant['id'] ?>"><?= htmlspecialchars($restaurant['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <small class="text-muted">Select a specific restaurant or leave blank to request from all</small>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary" name="request_emergency">
                                <i class="fas fa-paper-plane me-1"></i> Submit Request
                            </button>
                        </div>
                    </form>
                </div>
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
                                <i class="fas fa-user-edit me-2"></i> Edit NGO Profile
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
                                        <i class="fas fa-hands-helping text-dark fs-1"></i>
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
                                        <label class="form-label">NGO Name *</label>
                                        <input type="text" class="form-control" name="name" 
                                               value="<?= htmlspecialchars($ngo['name'] ?? $ngo_name) ?>" required>
                                    </div>
                                </div>
                                
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Email Address *</label>
                                        <input type="email" class="form-control" name="email" 
                                               value="<?= htmlspecialchars($ngo['email']) ?>" required>
                                    </div>
                                </div>
                                
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Contact Person *</label>
                                        <input type="text" class="form-control" name="contact_person" 
                                               value="<?= htmlspecialchars($ngo['contact_person']) ?>" required>
                                    </div>
                                </div>
                                
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Phone Number *</label>
                                        <input type="text" class="form-control" name="contact" 
                                               value="<?= htmlspecialchars($ngo['contact'] ?? '') ?>" required>
                                    </div>
                                </div>
                                
                                <div class="col-12">
                                    <div class="mb-3">
                                        <label class="form-label">Address *</label>
                                        <textarea class="form-control" name="address" rows="2" required><?= htmlspecialchars($ngo['address']) ?></textarea>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Image Gallery -->
                            <?php if (!empty($ngoImages)): ?>
                            <div class="mb-4">
                                <h6>NGO Images</h6>
                                <p class="text-muted small">Select images to remove</p>
                                <div class="image-gallery">
                                    <?php foreach ($ngoImages as $image): ?>
                                    <div class="gallery-item">
                                        <img src="<?= $image ?>" alt="NGO Image">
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
        
        <!-- Footer -->
        <div class="text-center text-muted py-4 mt-4">
            <p>© <?= date('Y') ?> FoodShare - Connecting Restaurants with NGOs to Reduce Food Waste</p>
            <p class="small">Making the world a better place, one meal at a time</p>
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
    </script>
</body>
</html>