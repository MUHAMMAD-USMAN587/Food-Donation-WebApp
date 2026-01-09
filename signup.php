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
$activeTab = 'restaurant';

// Process form submissions
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    try {
        $conn = new mysqli($servername, $username, $password, $dbname);
        if ($conn->connect_error) throw new Exception("Connection failed: " . $conn->connect_error);

        if (isset($_POST['restaurantRegister'])) {
            $required = ['restaurantName', 'restaurantContact', 'ownerName', 'ownerContact', 
                         'openingHours', 'restaurantEmail', 'restaurantPassword', 
                         'restaurantConfirmPassword', 'cuisineType', 'restaurantAddress'];
            
            foreach ($required as $field) {
                if (empty($_POST[$field])) {
                    $errors[] = ucfirst($field) . " is required";
                }
            }

            if ($_POST['restaurantPassword'] !== $_POST['restaurantConfirmPassword']) {
                $errors[] = "Passwords do not match";
            }

            if (!filter_var($_POST['restaurantEmail'], FILTER_VALIDATE_EMAIL)) {
                $errors[] = "Invalid email format";
            }

            // Check if email already exists
            $stmt = $conn->prepare("SELECT id FROM restaurants WHERE email = ?");
            $stmt->bind_param("s", $_POST['restaurantEmail']);
            $stmt->execute();
            $stmt->store_result();
            
            if ($stmt->num_rows > 0) {
                $errors[] = "Email already registered";
            }
            $stmt->close();

            // Handle file upload
            $imagePath = '';
            if (empty($errors) && isset($_FILES['restaurantImage']) && $_FILES['restaurantImage']['error'] == 0) {
                $targetDir = "uploads/restaurants/";
                if (!is_dir($targetDir)) {
                    mkdir($targetDir, 0777, true);
                }
                
                $imageFileType = strtolower(pathinfo($_FILES['restaurantImage']['name'], PATHINFO_EXTENSION));
                $newFilename = uniqid('rest_', true) . '.' . $imageFileType;
                $targetFile = $targetDir . $newFilename;
                
                // Check if image file is actual image
                $check = getimagesize($_FILES['restaurantImage']['tmp_name']);
                if ($check === false) {
                    $errors[] = "File is not an image";
                }
                
                // Check file size (max 5MB)
                if ($_FILES['restaurantImage']['size'] > 5000000) {
                    $errors[] = "File is too large (max 5MB)";
                }
                
                // Allow certain file formats
                $allowedFormats = ['jpg', 'jpeg', 'png', 'gif'];
                if (!in_array($imageFileType, $allowedFormats)) {
                    $errors[] = "Only JPG, JPEG, PNG & GIF files are allowed";
                }
                
                if (empty($errors)) {
                    if (move_uploaded_file($_FILES['restaurantImage']['tmp_name'], $targetFile)) {
                        $imagePath = $targetFile;
                    } else {
                        $errors[] = "Error uploading image";
                    }
                }
            } elseif (empty($errors) && (!isset($_FILES['restaurantImage']) || $_FILES['restaurantImage']['error'] != 0)) {
                $errors[] = "Restaurant image is required";
            }

            // Insert into database
            if (empty($errors)) {
                $hashedPassword = password_hash($_POST['restaurantPassword'], PASSWORD_DEFAULT);
                
                // Prepare cuisine as JSON array
                $cuisine = [$_POST['cuisineType']];
                $cuisineJSON = json_encode($cuisine);
                
                // Prepare images as JSON array
                $images = [$imagePath];
                $imagesJSON = json_encode($images);
                
                // Set default values for approval
                $status = "Inactive";
                $approved = 0;
                $added_by = "user";
                $website = ""; // Not collected in user form
                
                // Fixed SQL query syntax
                $stmt = $conn->prepare("INSERT INTO restaurants (
                    name, contact, owner_name, owner_contact, opening_hours, 
                    email, password, cuisine_types, address, description, 
                    images, status, approved, added_by
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                
                if ($stmt) {
                    $stmt->bind_param("ssssssssssssis", 
                        $_POST['restaurantName'],
                        $_POST['restaurantContact'],
                        $_POST['ownerName'],
                        $_POST['ownerContact'],
                        $_POST['openingHours'],
                        $_POST['restaurantEmail'],
                        $hashedPassword,
                        $cuisineJSON,
                        $_POST['restaurantAddress'],
                        $_POST['restaurantDescription'],
                        $imagesJSON,
                        $status,
                        $approved,
                        $added_by
                    );
                    
                    if ($stmt->execute()) {
                        $_SESSION['success'] = "Restaurant registered successfully! It will be activated after admin approval.";
                        // Clear form data after successful registration
                        unset($_SESSION['formData']);
                    } else {
                        $errors[] = "Error: " . $stmt->error;
                    }
                    $stmt->close();
                } else {
                    $errors[] = "Prepare failed: " . $conn->error;
                }
            }

        } elseif (isset($_POST['ngoRegister'])) {
            // NGO form validation
            $required = ['ngoName', 'registrationNumber', 'contactPerson', 'ngoContact', 
                         'ngoEmail', 'ngoPassword', 'ngoConfirmPassword', 'ngoAddress', 
                         'ngoType', 'registrationDate'];
            
            foreach ($required as $field) {
                if (empty($_POST[$field])) {
                    $errors[] = ucfirst($field) . " is required";
                }
            }

            if ($_POST['ngoPassword'] !== $_POST['ngoConfirmPassword']) {
                $errors[] = "Passwords do not match";
            }

            if (!filter_var($_POST['ngoEmail'], FILTER_VALIDATE_EMAIL)) {
                $errors[] = "Invalid email format";
            }

            // Check if email already exists
            $stmt = $conn->prepare("SELECT id FROM ngos WHERE email = ?");
            $stmt->bind_param("s", $_POST['ngoEmail']);
            $stmt->execute();
            $stmt->store_result();
            
            if ($stmt->num_rows > 0) {
                $errors[] = "Email already registered";
            }
            $stmt->close();

            // Handle NGO profile image upload
            $imagePath = '';
            if (empty($errors) && isset($_FILES['ngoImage']) && $_FILES['ngoImage']['error'] == 0) {
                $targetDir = "uploads/ngos/images/";
                if (!is_dir($targetDir)) {
                    mkdir($targetDir, 0777, true);
                }
                
                $imageFileType = strtolower(pathinfo($_FILES['ngoImage']['name'], PATHINFO_EXTENSION));
                $newFilename = uniqid('ngo_img_', true) . '.' . $imageFileType;
                $targetFile = $targetDir . $newFilename;
                
                // Check if image file is actual image
                $check = getimagesize($_FILES['ngoImage']['tmp_name']);
                if ($check === false) {
                    $errors[] = "File is not an image";
                }
                
                // Check file size (max 5MB)
                if ($_FILES['ngoImage']['size'] > 5000000) {
                    $errors[] = "Profile image is too large (max 5MB)";
                }
                
                // Allow certain file formats
                $allowedFormats = ['jpg', 'jpeg', 'png', 'gif'];
                if (!in_array($imageFileType, $allowedFormats)) {
                    $errors[] = "Only JPG, JPEG, PNG & GIF files are allowed for profile images";
                }
                
                if (empty($errors)) {
                    if (move_uploaded_file($_FILES['ngoImage']['tmp_name'], $targetFile)) {
                        $imagePath = $targetFile;
                    } else {
                        $errors[] = "Error uploading profile image";
                    }
                }
            } elseif (empty($errors)) {
                $errors[] = "NGO profile image is required";
            }

            // Handle document upload
            $documentPath = '';
            if (empty($errors) && isset($_FILES['ngoDocuments']) && $_FILES['ngoDocuments']['error'] == 0) {
                $targetDir = "uploads/ngos/documents/";
                if (!is_dir($targetDir)) {
                    mkdir($targetDir, 0777, true);
                }
                
                $docFileType = strtolower(pathinfo($_FILES['ngoDocuments']['name'], PATHINFO_EXTENSION));
                $newFilename = uniqid('ngo_doc_', true) . '.' . $docFileType;
                $targetFile = $targetDir . $newFilename;
                
                // Check file size (max 10MB)
                if ($_FILES['ngoDocuments']['size'] > 10000000) {
                    $errors[] = "Document is too large (max 10MB)";
                }
                
                // Allow certain file formats
                $allowedFormats = ['pdf', 'doc', 'docx'];
                if (!in_array($docFileType, $allowedFormats)) {
                    $errors[] = "Only PDF, DOC & DOCX files are allowed for documents";
                }
                
                if (empty($errors)) {
                    if (move_uploaded_file($_FILES['ngoDocuments']['tmp_name'], $targetFile)) {
                        $documentPath = $targetFile;
                    } else {
                        $errors[] = "Error uploading document";
                    }
                }
            } elseif (empty($errors)) {
                $errors[] = "Registration documents are required";
            }

            // Process areas_of_operation as JSON array
            $areas_of_operation = [];
            if (!empty($_POST['areas_of_operation']) && is_array($_POST['areas_of_operation'])) {
                $areas_of_operation = $_POST['areas_of_operation'];
            }
            $areasJSON = json_encode($areas_of_operation);

            // Insert into database
            if (empty($errors)) {
        $hashedPassword = password_hash($_POST['ngoPassword'], PASSWORD_DEFAULT);
        
        // Set default values for approval
        $status = "Inactive";
        $approved = 0;
        $added_by = "user";
        
        // Prepare images and documents as JSON arrays
        $images = [$imagePath];
        $imagesJSON = json_encode($images);
        $documents = [$documentPath];
        $documentsJSON = json_encode($documents);

        // CORRECTED SQL QUERY WITH PROPER COLUMN COUNT
        $stmt = $conn->prepare("INSERT INTO ngos (
            name, registration_number, contact_person, contact, email, password, 
            address, areas_of_operation, ngo_type, registration_date, description, 
            images, documents, status, approved, added_by
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        
        if ($stmt) {
            // CORRECTED BIND PARAM WITH 16 PARAMETERS
            $stmt->bind_param("ssssssssssssssis", 
                $_POST['ngoName'],
                $_POST['registrationNumber'],
                $_POST['contactPerson'],
                $_POST['ngoContact'],
                $_POST['ngoEmail'],
                $hashedPassword,
                $_POST['ngoAddress'],
                $areasJSON,
                $_POST['ngoType'],
                $_POST['registrationDate'],
                $_POST['ngoDescription'],
                $imagesJSON,
                $documentsJSON,
                $status,
                $approved,
                $added_by
            );
            
            if ($stmt->execute()) {
                $_SESSION['success'] = "NGO registered successfully! It will be activated after admin approval.";
                // Clear form data after successful registration
                unset($_SESSION['formData']);
            } else {
                $errors[] = "Execute error: " . $stmt->error;
            }
            $stmt->close();
        } else {
            $errors[] = "Prepare failed: " . $conn->error;
        }
    }
}

        $conn->close();
    } catch (Exception $e) {
        $errors[] = "Database error: " . $e->getMessage();
    }

    if (!empty($errors)) {
        $_SESSION['errors'] = $errors;
        $_SESSION['formData'] = $_POST;
        $activeTab = isset($_POST['restaurantRegister']) ? 'restaurant' : 'ngo';
        header("Location: ".$_SERVER['PHP_SELF']);
        exit();
    } else {
        header("Location: ".$_SERVER['PHP_SELF']);
        exit();
    }
}

// Get previous form data and messages
if (isset($_SESSION['errors'])) {
    $errors = $_SESSION['errors'];
    unset($_SESSION['errors']);
    $formData = $_SESSION['formData'] ?? [];
    unset($_SESSION['formData']);
    $activeTab = isset($formData['restaurantRegister']) ? 'restaurant' : 'ngo';
}

if (isset($_SESSION['success'])) {
    $success = $_SESSION['success'];
    unset($_SESSION['success']);
    // Clear form data when success message is present
    $formData = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Food Bridge | Registration</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #00C897;
            --primary-dark: #009F7F;
            --secondary: #FF6B6B;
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

        .form-container {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            margin: 2rem auto;
            max-width: 800px;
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

        .file-upload {
            border: 2px dashed #dee2e6;
            padding: 1.5rem;
            text-align: center;
            border-radius: 10px;
            cursor: pointer;
        }

        .file-upload:hover {
            border-color: var(--primary);
            background: rgba(0, 200, 151, 0.05);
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
            background: linear-gradient(to right, var(--primary), var(--secondary));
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
        
        .nav-tabs {
            border-bottom: 2px solid var(--primary);
        }

        .nav-tabs .nav-link {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            border: none;
            background: rgba(0, 200, 151, 0.1);
            color: var(--primary);
            margin: 0 5px;
            border-radius: 10px;
        }

        .nav-tabs .nav-link i {
            font-size: 1.2rem;
        }

        .nav-tabs .nav-link:hover {
            background: rgba(0, 200, 151, 0.2);
            color: var(--primary-dark);
        }

        .nav-tabs .nav-link.active {
            background: var(--primary);
            color: white !important;
            box-shadow: 0 4px 15px rgba(0, 200, 151, 0.3);
        }

        .nav-tabs .nav-link.active i {
            color: white;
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
        }

        .navbar-brand:hover .logo-text::after {
            transform: scaleX(1);
        }

        .areas-container {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 10px;
        }

        .area-checkbox {
            display: none;
        }

        .area-label {
            display: inline-block;
            padding: 8px 15px;
            background: #f0f0f0;
            border-radius: 20px;
            cursor: pointer;
            transition: all 0.3s;
            border: 2px solid transparent;
        }

        .area-checkbox:checked + .area-label {
            background: var(--primary);
            color: white;
            border-color: var(--primary-dark);
        }

        .file-upload-container {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
        }

        .file-upload-box {
            flex: 1;
            min-width: 250px;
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
    <!-- Header -->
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
                        <a class="nav-link" href="login.php">Login</a>
                    </li>
                </ul>
                <a href="signup.php" class="btn btn-primary ms-lg-3">Register</a>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="container">
        <div class="form-container p-4 p-lg-5">
            <!-- Tabs Navigation -->
            <ul class="nav nav-tabs nav-fill mb-4">
                <li class="nav-item">
                    <a class="nav-link <?= $activeTab === 'restaurant' ? 'active' : '' ?>" 
                       data-bs-toggle="tab" href="#restaurant">
                        <i class="fas fa-utensils"></i>
                        Restaurant
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $activeTab === 'ngo' ? 'active' : '' ?>" 
                       data-bs-toggle="tab" href="#ngo">
                        <i class="fas fa-hands-helping"></i>
                        NGO
                    </a>
                </li>
            </ul>

            <!-- Messages -->
            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <?php foreach ($errors as $error): ?>
                        <div><?= $error ?></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success"><?= $success ?></div>
            <?php endif; ?>

            <div class="tab-content">
                <!-- Restaurant Form -->
                <div class="tab-pane <?= $activeTab === 'restaurant' ? 'show active' : '' ?>" id="restaurant">
                    <form method="POST" enctype="multipart/form-data" class="row g-3" autocomplete="off">
                        <input type="hidden" name="restaurantRegister" value="1">
                        
                        <div class="col-md-6">
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-utensils"></i></span>
                                <input type="text" class="form-control" name="restaurantName" 
                                    placeholder="Restaurant Name" required
                                    value="<?= $formData['restaurantName'] ?? '' ?>">
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-phone"></i></span>
                                <input type="tel" class="form-control" name="restaurantContact" 
                                    placeholder="Contact Number" required
                                    value="<?= $formData['restaurantContact'] ?? '' ?>">
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-user"></i></span>
                                <input type="text" class="form-control" name="ownerName" 
                                    placeholder="Owner Name" required
                                    value="<?= $formData['ownerName'] ?? '' ?>">
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-mobile-alt"></i></span>
                                <input type="tel" class="form-control" name="ownerContact" 
                                    placeholder="Owner Contact" required
                                    value="<?= $formData['ownerContact'] ?? '' ?>">
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-clock"></i></span>
                                <input type="text" class="form-control" name="openingHours" 
                                    placeholder="Opening Hours (e.g., 9 AM - 10 PM)" required
                                    value="<?= $formData['openingHours'] ?? '' ?>">
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                                <input type="email" class="form-control" name="restaurantEmail" 
                                    placeholder="Email Address" required
                                    value="<?= $formData['restaurantEmail'] ?? '' ?>">
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                <input type="password" class="form-control" name="restaurantPassword" 
                                    placeholder="Password" required autocomplete="new-password">
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                <input type="password" class="form-control" name="restaurantConfirmPassword" 
                                    placeholder="Confirm Password" required autocomplete="new-password">
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-utensils"></i></span>
                                <select class="form-select" name="cuisineType" required>
                                    <option value="">Cuisine Type</option>
                                    <option value="Indian" <?= isset($formData['cuisineType']) && $formData['cuisineType'] === 'Indian' ? 'selected' : '' ?>>Indian</option>
                                    <option value="Chinese" <?= isset($formData['cuisineType']) && $formData['cuisineType'] === 'Chinese' ? 'selected' : '' ?>>Chinese</option>
                                    <option value="Italian" <?= isset($formData['cuisineType']) && $formData['cuisineType'] === 'Italian' ? 'selected' : '' ?>>Italian</option>
                                    <option value="Mexican" <?= isset($formData['cuisineType']) && $formData['cuisineType'] === 'Mexican' ? 'selected' : '' ?>>Mexican</option>
                                </select>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-map-marker-alt"></i></span>
                                <input type="text" class="form-control" name="restaurantAddress" 
                                    placeholder="Address" required
                                    value="<?= $formData['restaurantAddress'] ?? '' ?>">
                            </div>
                        </div>

                        <div class="col-12">
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-file-alt"></i></span>
                                <textarea class="form-control" name="restaurantDescription" 
                                    placeholder="Description (optional)" rows="3"><?= $formData['restaurantDescription'] ?? '' ?></textarea>
                            </div>
                        </div>

                        <div class="col-12">
                            <label class="file-upload">
                                <input type="file" name="restaurantImage" accept="image/*" required hidden>
                                <i class="fas fa-cloud-upload-alt fa-2x mb-2"></i>
                                <p class="mb-0">Click to upload restaurant image</p>
                            </label>
                        </div>

                        <div class="col-12">
                            <button type="submit" class="btn btn-primary w-100">Register Restaurant</button>
                        </div>
                        
                        <div class="col-12 mt-3">
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle me-2"></i>
                                Your restaurant will be reviewed by our team and activated after approval.
                            </div>
                        </div>
                    </form>
                </div>

                <!-- NGO Form -->
                <div class="tab-pane <?= $activeTab === 'ngo' ? 'show active' : '' ?>" id="ngo">
                    <form method="POST" enctype="multipart/form-data" class="row g-3" autocomplete="off">
                        <input type="hidden" name="ngoRegister" value="1">
                        
                        <div class="col-md-6">
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-hands-helping"></i></span>
                                <input type="text" class="form-control" name="ngoName" 
                                    placeholder="NGO Name" required
                                    value="<?= $formData['ngoName'] ?? '' ?>">
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-id-card"></i></span>
                                <input type="text" class="form-control" name="registrationNumber" 
                                    placeholder="Registration Number" required
                                    value="<?= $formData['registrationNumber'] ?? '' ?>">
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-user"></i></span>
                                <input type="text" class="form-control" name="contactPerson" 
                                    placeholder="Contact Person" required
                                    value="<?= $formData['contactPerson'] ?? '' ?>">
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-phone"></i></span>
                                <input type="tel" class="form-control" name="ngoContact" 
                                    placeholder="Contact Number" required
                                    value="<?= $formData['ngoContact'] ?? '' ?>">
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                                <input type="email" class="form-control" name="ngoEmail" 
                                    placeholder="Email Address" required
                                    value="<?= $formData['ngoEmail'] ?? '' ?>">
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                <input type="password" class="form-control" name="ngoPassword" 
                                    placeholder="Password" required autocomplete="new-password">
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                <input type="password" class="form-control" name="ngoConfirmPassword" 
                                    placeholder="Confirm Password" required autocomplete="new-password">
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-map-marker-alt"></i></span>
                                <input type="text" class="form-control" name="ngoAddress" 
                                    placeholder="Address" required
                                    value="<?= $formData['ngoAddress'] ?? '' ?>">
                            </div>
                        </div>

                        <!-- Areas of Operation as checkboxes -->
                        <div class="col-md-12">
                            <label class="form-label">Areas of Operation <span class="text-danger">*</span></label>
                            <div class="border p-3 rounded">
                                <div class="areas-container">
                                    <input type="checkbox" class="area-checkbox" id="area-urban" 
                                        name="areas_of_operation[]" value="urban"
                                        <?= isset($formData['areas_of_operation']) && in_array('urban', $formData['areas_of_operation']) ? 'checked' : '' ?>>
                                    <label for="area-urban" class="area-label">Urban</label>
                                    
                                    <input type="checkbox" class="area-checkbox" id="area-rural" 
                                        name="areas_of_operation[]" value="rural"
                                        <?= isset($formData['areas_of_operation']) && in_array('rural', $formData['areas_of_operation']) ? 'checked' : '' ?>>
                                    <label for="area-rural" class="area-label">Rural</label>
                                    
                                    <input type="checkbox" class="area-checkbox" id="area-national" 
                                        name="areas_of_operation[]" value="national"
                                        <?= isset($formData['areas_of_operation']) && in_array('national', $formData['areas_of_operation']) ? 'checked' : '' ?>>
                                    <label for="area-national" class="area-label">National</label>
                                    
                                    <input type="checkbox" class="area-checkbox" id="area-international" 
                                        name="areas_of_operation[]" value="international"
                                        <?= isset($formData['areas_of_operation']) && in_array('international', $formData['areas_of_operation']) ? 'checked' : '' ?>>
                                    <label for="area-international" class="area-label">International</label>
                                </div>
                            </div>
                        </div>
                        <!-- Replace the existing Areas of Operation section with this code -->
<!--<div class="col-md-12">
    <label class="form-label">Areas of Operation <span class="text-danger"></span></label>
    <select class="form-select" name="areas_of_operation[]" multiple required>
        <option value="urban" <?= (isset($formData['areas_of_operation'])) && in_array('urban', $formData['areas_of_operation']) ? 'selected' : '' ?>>Urban</option>
        <option value="rural" <?= (isset($formData['areas_of_operation'])) && in_array('rural', $formData['areas_of_operation']) ? 'selected' : '' ?>>Rural</option>
        <option value="national" <?= (isset($formData['areas_of_operation'])) && in_array('national', $formData['areas_of_operation']) ? 'selected' : '' ?>>National</option>
        <option value="international" <?= (isset($formData['areas_of_operation'])) && in_array('international', $formData['areas_of_operation']) ? 'selected' : '' ?>>International</option>
    </select>
    <small class="form-text text-muted">Hold Ctrl/Cmd to select multiple options</small>
</div>-->

                        <div class="col-md-6">
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-building"></i></span>
                                <select class="form-select" name="ngoType" required>
                                    <option value="">NGO Type</option>
                                    <option value="Non-Profit" <?= isset($formData['ngoType']) && $formData['ngoType'] === 'Non-Profit' ? 'selected' : '' ?>>Non-Profit</option>
                                    <option value="Charitable Trust" <?= isset($formData['ngoType']) && $formData['ngoType'] === 'Charitable Trust' ? 'selected' : '' ?>>Charitable Trust</option>
                                    <option value="Society" <?= isset($formData['ngoType']) && $formData['ngoType'] === 'Society' ? 'selected' : '' ?>>Society</option>
                                </select>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-calendar-alt"></i></span>
                                <input type="date" class="form-control" name="registrationDate" 
                                    required value="<?= $formData['registrationDate'] ?? '' ?>">
                            </div>
                        </div>

                        <div class="col-12">
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-file-alt"></i></span>
                                <textarea class="form-control" name="ngoDescription" 
                                    placeholder="Description (optional)" rows="3"><?= $formData['ngoDescription'] ?? '' ?></textarea>
                            </div>
                        </div>

                        <div class="col-12">
                            <div class="file-upload-container">
                                <!-- NGO Profile Image Upload -->
                                <div class="file-upload-box">
                                    <label class="file-upload" style="background: #e6f7ff;">
                                        <input type="file" name="ngoImage" accept="image/*" required hidden>
                                        <i class="fas fa-image fa-2x mb-2" style="color: #1890ff;"></i>
                                        <p class="mb-0">Click to upload NGO logo/image</p>
                                    </label>
                                </div>
                                
                                <!-- NGO Documents Upload -->
                                <div class="file-upload-box">
                                    <label class="file-upload" style="background: #f6ffed;">
                                        <input type="file" name="ngoDocuments" accept=".pdf,.doc,.docx" required hidden>
                                        <i class="fas fa-file-pdf fa-2x mb-2" style="color: #52c41a;"></i>
                                        <p class="mb-0">Click to upload registration documents</p>
                                    </label>
                                </div>
                            </div>
                        </div>

                        <div class="col-12">
                            <button type="submit" class="btn btn-primary w-100">Register NGO</button>
                        </div>
                        
                        <div class="col-12 mt-3">
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle me-2"></i>
                                Your NGO will be reviewed by our team and activated after approval.
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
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
                            <li><a href="index.php">Home</a></li>
                            <li><a href="contact.php">Contact</a></li>
                            <li><a href="about.php">About</a></li>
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
        // File upload label text update
        document.querySelectorAll('input[type="file"]').forEach(input => {
            input.addEventListener('change', function() {
                const label = this.parentElement;
                const fileName = this.files[0]?.name || 'No file chosen';
                label.querySelector('p').textContent = fileName;
            });
        });
        
        // Tab persistence on form submission
        document.addEventListener('DOMContentLoaded', function() {
            const activeTab = "<?= $activeTab ?>";
            if (activeTab) {
                const tab = new bootstrap.Tab(document.querySelector(`a[href="#${activeTab}"]`));
                tab.show();
            }
        });

        // Make navbar change on scroll
        window.addEventListener('scroll', function() {
            const navbar = document.querySelector('.navbar');
            if (window.scrollY > 50) {
                navbar.classList.add('scrolled');
            } else {
                navbar.classList.remove('scrolled');
            }
        });
    </script>
</body>
</html>