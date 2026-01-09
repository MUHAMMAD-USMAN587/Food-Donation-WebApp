<?php
// Database Configuration
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "foodbridge";

// Initialize variables
$restaurants = [];
$db_connected = false;

try {
    // Create connection
    $conn = new mysqli($servername, $username, $password, $dbname);
    
    // Check connection
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }
    
    $db_connected = true;

    // Fetch Restaurants from Database - Only approved restaurants
    $restaurant_result = $conn->query("SELECT * FROM restaurants WHERE approved = 1");
    if ($restaurant_result->num_rows > 0) {
        while($row = $restaurant_result->fetch_assoc()) {
            $restaurants[] = $row;
        }
    }

} catch (Exception $e) {
    $db_connected = false;
    
    // Fallback to static data if database connection fails
    $restaurants = [
        [
            'id' => 1,
            'name' => 'Green Leaf Bistro',
            'owner_name' => 'Michael Johnson',
            'cuisine_types' => '["Vegetarian", "Organic"]',
            'images' => '[]',
            'approved' => 1,
            'address' => '123 Main St, City',
            'description' => 'Experience fine dining at its best with our exquisite menu and elegant ambiance.',
            'opening_hours' => 'Mon-Sat: 11am-11pm, Sun: 10am-10pm',
            'contact' => '+92 300 1234567',
            'price_range' => 'PKR 1,500 - PKR 3,000 per person'
        ],
        [
            'id' => 2,
            'name' => 'Mediterranean Delight',
            'owner_name' => 'Sophia Rodriguez',
            'cuisine_types' => '["Mediterranean"]',
            'images' => '[]',
            'approved' => 1,
            'address' => '456 Oak Ave, Town',
            'description' => 'Authentic Mediterranean flavors in a cozy atmosphere.',
            'opening_hours' => 'Daily: 10am-10pm',
            'contact' => '+92 300 7654321',
            'price_range' => 'PKR 1,000 - PKR 2,500 per person'
        ],
        [
            'id' => 3,
            'name' => 'Asian Fusion',
            'owner_name' => 'Chen Wei',
            'cuisine_types' => '["Chinese", "Thai", "Japanese"]',
            'images' => '[]',
            'approved' => 1,
            'address' => '789 Pine Rd, Village',
            'description' => 'A blend of Asian culinary traditions with modern presentation.',
            'opening_hours' => 'Mon-Fri: 12pm-11pm, Sat-Sun: 11am-11pm',
            'contact' => '+92 300 9876543',
            'price_range' => 'PKR 1,200 - PKR 2,800 per person'
        ],
        [
            'id' => 4,
            'name' => 'Italian Trattoria',
            'owner_name' => 'Marco Rossi',
            'cuisine_types' => '["Italian", "Pizza"]',
            'images' => '[]',
            'approved' => 1,
            'address' => '321 Olive St, Downtown',
            'description' => 'Authentic Italian cuisine with homemade pasta and wood-fired pizzas.',
            'opening_hours' => 'Tue-Sun: 12pm-10pm',
            'contact' => '+92 300 4567890',
            'price_range' => 'PKR 1,300 - PKR 3,500 per person'
        ],
        [
            'id' => 5,
            'name' => 'BBQ Grill House',
            'owner_name' => 'Robert Davis',
            'cuisine_types' => '["American", "BBQ"]',
            'images' => '[]',
            'approved' => 1,
            'address' => '654 Smoke Rd, Westside',
            'description' => 'Slow-smoked meats and classic American barbecue dishes.',
            'opening_hours' => 'Mon-Thu: 5pm-11pm, Fri-Sun: 12pm-11pm',
            'contact' => '+92 300 5678901',
            'price_range' => 'PKR 1,500 - PKR 3,200 per person'
        ],
        [
            'id' => 6,
            'name' => 'Sushi Paradise',
            'owner_name' => 'Yuki Tanaka',
            'cuisine_types' => '["Japanese", "Sushi"]',
            'images' => '[]',
            'approved' => 1,
            'address' => '987 Ocean Ave, Seaside',
            'description' => 'Fresh sushi and Japanese specialties in a modern setting.',
            'opening_hours' => 'Daily: 11:30am-10pm',
            'contact' => '+92 300 6789012',
            'price_range' => 'PKR 2,000 - PKR 4,000 per person'
        ]
    ];
}

// Get unique cuisine types for filter
$cuisineTypes = [];
foreach ($restaurants as $restaurant) {
    $types = json_decode($restaurant['cuisine_types'], true);
    if (is_array($types)) {
        foreach ($types as $type) {
            if (!in_array($type, $cuisineTypes)) {
                $cuisineTypes[] = $type;
            }
        }
    }
}
sort($cuisineTypes);

// Close connection if it was opened
if ($db_connected) {
    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FoodBridge | Restaurant Partners</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
    <style>
        /* Global Styles */
        :root {
            --primary: #00C897;
            --primary-dark: #009F7F;
            --primary-light: #E0F7F2;
            --secondary: #FF6B6B;
            --dark: #2D3748;
            --dark-alt: #4A5568;
            --light: #F7FAFC;
            --accent: #FFA41B;
            --gradient: linear-gradient(135deg, var(--primary), var(--primary-dark));
            --shadow: 0 10px 20px rgba(0, 0, 0, 0.08);
            --shadow-hover: 0 15px 30px rgba(0, 0, 0, 0.12);
            --transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.1);
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            line-height: 1.7;
            color: var(--dark);
            overflow-x: hidden;
            background-color: #ffffff;
        }

        /* Navbar Styles */
        .navbar {
            padding: 20px 0;
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            box-shadow: 0 2px 20px rgba(0, 0, 0, 0.05);
            transition: var(--transition);
        }

        .navbar.scrolled {
            padding: 12px 0;
            box-shadow: 0 5px 25px rgba(0, 0, 0, 0.1);
        }

        .nav-link {
            font-weight: 600;
            color: var(--dark);
            padding: 8px 15px;
            margin: 0 5px;
            position: relative;
            transition: var(--transition);
        }

        .nav-link:before {
            content: '';
            position: absolute;
            width: 0;
            height: 2px;
            bottom: 0;
            left: 0;
            background: var(--primary);
            transition: var(--transition);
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
            transition: var(--transition);
            letter-spacing: 0.5px;
        }

        .btn-primary {
            background: var(--gradient);
            border: none;
            box-shadow: 0 4px 15px rgba(0, 200, 151, 0.3);
        }

        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0, 200, 151, 0.4);
        }

        .btn-outline-primary {
            border: 2px solid var(--primary);
            color: var(--primary);
        }

        .btn-outline-primary:hover {
            background: var(--primary);
            color: white;
        }

        /* Hero Banner */
        .hero-banner {
            background: linear-gradient(rgba(0, 0, 0, 0.7), rgba(0, 0, 0, 0.7)), url('https://images.unsplash.com/photo-1517248135467-4c7edcad34c4?ixlib=rb-1.2.1&auto=format&fit=crop&w=1350&q=80');
            background-size: cover;
            background-position: center;
            color: white;
            padding: 150px 0 80px;
            margin-top: 70px;
            text-align: center;
        }

        .page-title {
            font-size: 3rem;
            font-weight: 700;
            margin-bottom: 20px;
            text-shadow: 0 2px 4px rgba(0,0,0,0.5);
        }

        .page-subtitle {
            font-size: 1.3rem;
            max-width: 700px;
            margin: 0 auto 40px;
            opacity: 0.9;
        }

        .result-count {
            background: var(--primary-light);
            color: var(--primary-dark);
            padding: 8px 20px;
            border-radius: 50px;
            font-weight: 600;
            display: inline-block;
            margin-bottom: 30px;
        }

        /* Filters Section */
        .filter-section {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: var(--shadow);
            margin-bottom: 40px;
        }

        .filter-title {
            font-size: 1.5rem;
            margin-bottom: 20px;
            color: var(--primary);
            font-weight: 600;
        }

        .filter-group {
            margin-bottom: 25px;
        }

        .filter-label {
            font-weight: 600;
            margin-bottom: 10px;
            display: block;
            color: var(--dark-alt);
        }

        .cuisine-filter {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }

        .cuisine-btn {
            background: var(--primary-light);
            border: none;
            padding: 8px 20px;
            border-radius: 50px;
            font-weight: 500;
            color: var(--primary-dark);
            cursor: pointer;
            transition: var(--transition);
        }

        .cuisine-btn:hover, .cuisine-btn.active {
            background: var(--primary);
            color: white;
        }

        .search-box {
            position: relative;
            margin-bottom: 20px;
        }

        .search-box input {
            width: 100%;
            padding: 12px 20px;
            padding-left: 50px;
            border: 2px solid var(--primary-light);
            border-radius: 50px;
            font-size: 1rem;
            transition: var(--transition);
        }

        .search-box input:focus {
            border-color: var(--primary);
            outline: none;
            box-shadow: 0 0 0 3px rgba(0, 200, 151, 0.2);
        }

        .search-icon {
            position: absolute;
            left: 20px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--primary);
            font-size: 1.2rem;
        }

        /* Restaurant Cards */
        .restaurant-card {
            border: none;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: var(--shadow);
            transition: var(--transition);
            height: 100%;
            margin-bottom: 30px;
            background: white;
        }
        
        .restaurant-card:hover {
            transform: translateY(-10px);
            box-shadow: var(--shadow-hover);
        }
        
        .card-img-container {
            height: 220px;
            background: #e0f7f2;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow: hidden;
        }
        
        .card-img-container img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s ease;
        }
        
        .restaurant-card:hover .card-img-container img {
            transform: scale(1.05);
        }
        
        .card-body {
            padding: 25px;
        }
        
        .card-title {
            font-weight: 700;
            color: #2D3748;
            margin-bottom: 15px;
            font-size: 1.4rem;
        }
        
        .card-text {
            color: #4A5568;
            margin-bottom: 12px;
            font-size: 0.95rem;
        }
        
        .card-text strong {
            color: #00C897;
            font-weight: 600;
        }
        
        .cuisine-badge {
            display: inline-block;
            background: rgba(0, 200, 151, 0.1);
            color: #00C897;
            padding: 5px 12px;
            border-radius: 50px;
            font-size: 0.85rem;
            margin-right: 8px;
            margin-bottom: 8px;
        }

        /* Pagination */
        .pagination {
            margin-top: 50px;
            justify-content: center;
        }

        .page-link {
            color: var(--primary);
            border: 1px solid var(--primary-light);
            margin: 0 5px;
            border-radius: 10px !important;
            transition: var(--transition);
        }

        .page-link:hover {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
        }

        .page-item.active .page-link {
            background: var(--primary);
            border-color: var(--primary);
        }

        /* No Results */
        .no-results {
            text-align: center;
            padding: 60px 20px;
            background: white;
            border-radius: 15px;
            box-shadow: var(--shadow);
        }

        .no-results i {
            font-size: 5rem;
            color: var(--primary-light);
            margin-bottom: 20px;
        }

        .no-results h3 {
            color: var(--dark-alt);
            margin-bottom: 20px;
        }

        /* Back to Home Button */
        .btn-home {
            background: var(--primary);
            color: white;
            padding: 12px 30px;
            border-radius: 50px;
            font-weight: 600;
            transition: var(--transition);
            text-decoration: none;
            display: inline-block;
            margin-top: 30px;
        }

        .btn-home:hover {
            background: var(--primary-dark);
            color: white;
            transform: translateY(-3px);
        }

        /* Footer Styles */
        .footer {
            background: var(--dark);
            color: white;
            padding: 100px 0 0;
            position: relative;
        }

        .footer-pattern {
            position: absolute;
            width: 100%;
            height: 100%;
            top: 0;
            left: 0;
            background: url('data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRoPSIxMDAlIiBoZWlnaHQ9IjEwMCUiPjxkZWZzPjxwYXR0ZXJuIGlkPSJwYXR0ZXJuIiB3aWR0aD0iNDAiIGhlaWdodD0iNDAiIHBhdHRlcm5Vbml0cz0idXNlclNwYWNlT25Vc2UiIHBhdHRlcm5UcmFuc2Zvcm09InJvdGF0ZSg0NSkiPjxyZWN0IHdpZHRoPSIyMCIgaGVpZ2h0PSIyMCIgZmlsbD0icmdiYSgwLDIwMCwxNTEsMC4wMykiLz48L3BhdHRlcm4+PC9kZWZzPjxyZWN0IGZpbGw9InVybCgjcGF0dGVybikiIHdpZHRoPSIxMDAlIiBoZWlnaHQ9IjEwMCUiLz48L3N2Zz4=');
            opacity: 0.05;
            z-index: 1;
        }

        .footer-content {
            position: relative;
            z-index: 2;
        }

        .footer-logo {
            font-size: 1.8rem;
            font-weight: 800;
            color: white;
            margin-bottom: 20px;
            display: inline-block;
        }

        .footer-about p {
            color: rgba(255, 255, 255, 0.7);
            margin-bottom: 25px;
        }

        .social-links {
            display: flex;
            gap: 15px;
        }

        .social-link {
            width: 40px;
            height: 40px;
            background: rgba(255, 255, 255, 0.1);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: var(--transition);
        }

        .social-link:hover {
            background: var(--primary);
            transform: translateY(-3px);
        }

        .footer-links h4 {
            color: white;
            font-size: 1.2rem;
            font-weight: 700;
            margin-bottom: 25px;
            position: relative;
            padding-bottom: 10px;
        }

        .footer-links h4:after {
            content: '';
            position: absolute;
            width: 40px;
            height: 3px;
            background: var(--primary);
            bottom: 0;
            left: 0;
        }

        .footer-links ul {
            list-style: none;
            padding: 0;
        }

        .footer-links li {
            margin-bottom: 12px;
        }

        .footer-links a {
            color: rgba(255, 255, 255, 0.7);
            text-decoration: none;
            transition: var(--transition);
            display: inline-block;
        }

        .footer-links a:hover {
            color: var(--primary);
            transform: translateX(5px);
        }

        .footer-newsletter p {
            color: rgba(255, 255, 255, 0.7);
            margin-bottom: 20px;
        }

        .newsletter-form {
            display: flex;
        }

        .newsletter-form input {
            flex: 1;
            padding: 12px 20px;
            border: none;
            border-radius: 50px 0 0 50px;
            background: rgba(255, 255, 255, 0.1);
            color: white;
        }

        .newsletter-form input::placeholder {
            color: rgba(255, 255, 255, 0.5);
        }

        .newsletter-form button {
            background: var(--primary);
            color: white;
            border: none;
            padding: 0 25px;
            border-radius: 0 50px 50px 0;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
        }

        .newsletter-form button:hover {
            background: var(--primary-dark);
        }

        .footer-bottom {
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            padding: 30px 0;
            margin-top: 60px;
        }

        .copyright {
            color: rgba(255, 255, 255, 0.5);
            text-align: center;
        }

        /* Enhanced Gallery Styles */
        .gallery-container {
            position: relative;
            margin: 20px 0;
        }

        .gallery {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            gap: 10px;
            margin: 0;
        }

        .gallery img {
            width: 100%;
            height: 120px;
            object-fit: cover;
            border-radius: 5px;
            cursor: pointer;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .gallery img:hover {
            transform: scale(1.05);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
        }

        /* Lightbox Styles */
        .lightbox {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.9);
            z-index: 2000;
            align-items: center;
            justify-content: center;
        }

        .lightbox-content {
            position: relative;
            max-width: 90%;
            max-height: 90%;
        }

        .lightbox-img {
            max-height: 80vh;
            max-width: 90vw;
            border-radius: 5px;
        }

        .lightbox-close {
            position: absolute;
            top: -40px;
            right: 0;
            color: white;
            font-size: 2rem;
            cursor: pointer;
        }

        .lightbox-nav {
            position: absolute;
            top: 50%;
            width: 100%;
            display: flex;
            justify-content: space-between;
            padding: 0 20px;
            transform: translateY(-50%);
        }

        .lightbox-nav button {
            background: rgba(255, 255, 255, 0.3);
            color: white;
            border: none;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            font-size: 1.5rem;
            cursor: pointer;
            transition: background 0.3s ease;
        }

        .lightbox-nav button:hover {
            background: rgba(255, 255, 255, 0.7);
        }

        .lightbox-caption {
            color: white;
            text-align: center;
            margin-top: 10px;
            font-size: 1.1rem;
        }

        /* Modal Enhancements */
        .modal-specs {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
            margin: 20px 0;
        }

        .modal-spec-item {
            display: flex;
            align-items: center;
        }

        .modal-spec-item i {
            margin-right: 10px;
            color: var(--primary);
            font-size: 1.2rem;
        }

        .menu-items {
            margin: 20px 0;
        }

        .menu-item {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px dashed #eee;
        }

        .reviews {
            margin-top: 20px;
        }

        .review {
            background: #f9f9f9;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 10px;
        }

        .review-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 5px;
        }

        .review-author {
            font-weight: bold;
        }

        .review-rating {
            color: #f39c12;
        }

        /* Responsive Adjustments */
        @media (max-width: 768px) {
            .hero-banner {
                padding: 100px 20px;
            }
            
            .page-title {
                font-size: 2rem;
            }
            
            .page-subtitle {
                font-size: 1.1rem;
            }
            
            .cuisine-filter {
                flex-direction: column;
            }
            
            .cuisine-btn {
                width: 100%;
            }
            
            .modal-specs {
                grid-template-columns: 1fr;
            }
            
            .gallery {
                grid-template-columns: repeat(2, 1fr);
            }
        }
    </style>
</head>
<body data-bs-spy="scroll" data-bs-target=".navbar">
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-light fixed-top">
        <div class="container">
            <a class="navbar-brand" href="#" style="display: flex; align-items: center; gap: 12px;">
                <!-- Logo Symbol -->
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
                
                <!-- Logo Text -->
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
                        <a class="nav-link" href="how its work.php">How It Works</a>
                    </li>
                    
                    <li class="nav-item">
                        <a class="nav-link" href="login.php">Login</a>
                    </li>
                </ul>
                <a href="signup.php" class="btn btn-primary ms-lg-3">Register</a>
            </div>
        </div>
    </nav>

    <!-- Hero Banner -->
    <section class="hero-banner">
        <div class="container">
            <h1 class="page-title">Restaurant Partners</h1>
            <p class="page-subtitle">Discover our network of partner restaurants committed to reducing food waste and supporting our community</p>
            <div class="result-count">
                <i class="fas fa-utensils me-2"></i> 
                <?= count($restaurants) ?> Restaurants Partnered with Us
            </div>
        </div>
    </section>

    <!-- Main Content -->
    <section class="restaurant-list py-5">
        <div class="container">
            <!-- Filters Section -->
            <div class="filter-section">
                <h2 class="filter-title">Find Restaurants</h2>
                
                <div class="row">
                    <div class="col-md-6">
                        <div class="filter-group">
                            <label class="filter-label">Search by Name</label>
                            <div class="search-box">
                                <i class="fas fa-search search-icon"></i>
                                <input type="text" id="searchInput" placeholder="Search restaurant names...">
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="filter-group">
                            <label class="filter-label">Filter by Cuisine</label>
                            <div class="cuisine-filter" id="cuisineFilter">
                                <button class="cuisine-btn active" data-cuisine="all">All Cuisines</button>
                                <?php foreach ($cuisineTypes as $cuisine): ?>
                                    <button class="cuisine-btn" data-cuisine="<?= htmlspecialchars($cuisine) ?>">
                                        <?= htmlspecialchars($cuisine) ?>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Restaurant Grid -->
            <div class="row" id="restaurantGrid">
                <?php if (count($restaurants) > 0): ?>
                    <?php foreach ($restaurants as $restaurant): 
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
                        
                        // Sample gallery images (in a real app, these would come from the database)
                        $galleryImages = [
                            'https://images.unsplash.com/photo-1544025162-d76694265947?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=500&q=80',
                            'https://images.unsplash.com/photo-1559847844-5315695dadae?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=500&q=80',
                            'https://images.unsplash.com/photo-1571115177098-24ec42ed204d?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=500&q=80'
                        ];
                        
                        $cuisineTypes = json_decode($restaurant['cuisine_types'] ?? '[]', true);
                    ?>
                    <div class="col-lg-4 col-md-6" data-cuisine='<?= json_encode($cuisineTypes) ?>' data-name="<?= htmlspecialchars(strtolower($restaurant['name'])) ?>">
                        <div class="restaurant-card">
                            <div class="card-img-container">
                                <img src="<?= $photoPath ?>" 
                                     alt="<?= htmlspecialchars($restaurant['name']) ?>"
                                     class="img-fluid">
                            </div>
                            <div class="card-body">
                                <h3 class="card-title"><?= htmlspecialchars($restaurant['name']) ?></h3>
                                <p class="card-text"><strong>Owner:</strong> <?= htmlspecialchars($restaurant['owner_name']) ?></p>
                                <p class="card-text"><strong>Address:</strong> <?= htmlspecialchars($restaurant['address']) ?></p>
                                
                                <div class="mt-3">
                                    <?php foreach ($cuisineTypes as $type): ?>
                                        <span class="cuisine-badge"><?= htmlspecialchars($type) ?></span>
                                    <?php endforeach; ?>
                                </div>
                                
                                <!-- View Details Button -->
                                <button type="button" class="btn btn-outline-primary mt-3" data-bs-toggle="modal" 
                                        data-bs-target="#restaurantModal<?= $restaurant['id'] ?>">
                                    View Details
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Restaurant Details Modal -->
                    <div class="modal fade" id="restaurantModal<?= $restaurant['id'] ?>" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog modal-lg">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title"><?= htmlspecialchars($restaurant['name']) ?></h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>
                                <div class="modal-body">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <img src="<?= $photoPath ?>" 
                                                alt="<?= htmlspecialchars($restaurant['name']) ?>"
                                                class="img-fluid rounded mb-3">
                                        </div>
                                        <div class="col-md-6">
                                            <h4>Restaurant Advertisement</h4>
                                            <p class="lead"><?= htmlspecialchars($restaurant['description']) ?></p>
                                            
                                            <div class="modal-specs">
                                                <div class="modal-spec-item">
                                                    <i class="fas fa-utensils"></i>
                                                    <div>
                                                        <strong>Cuisine Type</strong>
                                                        <p><?= htmlspecialchars(implode(', ', $cuisineTypes)) ?></p>
                                                    </div>
                                                </div>
                                                <div class="modal-spec-item">
                                                    <i class="fas fa-money-bill-wave"></i>
                                                    <div>
                                                        <strong>Price Range</strong>
                                                        <p><?= htmlspecialchars($restaurant['price_range'] ?? 'PKR 1,000 - PKR 3,000 per person') ?></p>
                                                    </div>
                                                </div>
                                                <div class="modal-spec-item">
                                                    <i class="fas fa-clock"></i>
                                                    <div>
                                                        <strong>Opening Hours</strong>
                                                        <p><?= htmlspecialchars($restaurant['opening_hours'] ?? 'Daily: 11am-11pm') ?></p>
                                                    </div>
                                                </div>
                                                <div class="modal-spec-item">
                                                    <i class="fas fa-map-marker-alt"></i>
                                                    <div>
                                                        <strong>Location</strong>
                                                        <p><?= htmlspecialchars($restaurant['address']) ?></p>
                                                    </div>
                                                </div>
                                                <div class="modal-spec-item">
                                                    <i class="fas fa-phone"></i>
                                                    <div>
                                                        <strong>Contact</strong>
                                                        <p><?= htmlspecialchars($restaurant['contact']) ?></p>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="gallery-container">
                                        <h4><i class="fas fa-images"></i> Photo Gallery</h4>
                                        <div class="gallery" id="gallery-<?= $restaurant['id'] ?>">
                                            <?php foreach ($galleryImages as $index => $img): ?>
                                                <img src="<?= $img ?>" alt="<?= htmlspecialchars($restaurant['name']) ?> - Image <?= $index + 1 ?>">
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                    
                                    <div class="menu-items">
                                        <h4><i class="fas fa-utensils"></i> Featured Menu Items</h4>
                                        <div class="menu-item">
                                            <div>
                                                <strong>Signature Dish</strong>
                                                <p>Our chef's special creation with local ingredients</p>
                                            </div>
                                            <span>PKR 1,200</span>
                                        </div>
                                        <div class="menu-item">
                                            <div>
                                                <strong>Vegetarian Platter</strong>
                                                <p>Seasonal vegetables with house-made sauces</p>
                                            </div>
                                            <span>PKR 950</span>
                                        </div>
                                        <div class="menu-item">
                                            <div>
                                                <strong>Dessert Special</strong>
                                                <p>Homemade traditional dessert</p>
                                            </div>
                                            <span>PKR 600</span>
                                        </div>
                                    </div>
                                    
                                    <div class="reviews">
                                        <h4><i class="fas fa-star"></i> Customer Reviews</h4>
                                        <div class="review">
                                            <div class="review-header">
                                                <span class="review-author">Ali K.</span>
                                                <span class="review-rating">★★★★★</span>
                                            </div>
                                            <p>Absolutely phenomenal dining experience! The service was impeccable and the food was out of this world.</p>
                                        </div>
                                        <div class="review">
                                            <div class="review-header">
                                                <span class="review-author">Fatima S.</span>
                                                <span class="review-rating">★★★★☆</span>
                                            </div>
                                            <p>Wonderful ambiance and delicious food. The staff was very attentive to our needs.</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="col-12">
                        <div class="no-results">
                            <i class="fas fa-utensils"></i>
                            <h3>No Restaurants Found</h3>
                            <p>We couldn't find any restaurants matching your criteria</p>
                            <button class="btn btn-primary mt-3" id="resetFilters">Reset Filters</button>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Pagination -->
            <nav aria-label="Restaurant pagination">
                <ul class="pagination">
                    <li class="page-item disabled"><a class="page-link" href="#">Previous</a></li>
                    <li class="page-item active"><a class="page-link" href="#">1</a></li>
                    <li class="page-item"><a class="page-link" href="#">2</a></li>
                    <li class="page-item"><a class="page-link" href="#">3</a></li>
                    <li class="page-item"><a class="page-link" href="#">Next</a></li>
                </ul>
            </nav>
            
            <!-- Back to Home Button -->
            <div class="text-center mt-4">
                <a href="home.php" class="btn-home">
                    <i class="fas fa-arrow-left me-2"></i> Back to Home
                </a>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer id="contact" class="footer">
        <div class="footer-pattern"></div>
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
                            <li><a href="home.php">Home</a></li>
                            <li><a href="how its work.php">Our Process</a></li>
                            <li><a href="veiw resturent list.php">Restaurants</a></li>
                            <li><a href="veiw ngo list.php">NGOs</a></li>
                            <li><a href="about us.php">About Us</a></li>
                        </ul>
                    </div>
                </div>
                <div class="col-lg-2 col-md-4 mb-4 mb-md-0">
                    <div class="footer-links">
                        <h4>Resources</h4>
                        <ul>
                            <li><a href="#">Blog</a></li>
                            <li><a href="#">FAQ</a></li>
                            <li><a href="#">Reports</a></li>
                            <li><a href="#">Press</a></li>
                            <li><a href="#">Careers</a></li>
                        </ul>
                    </div>
                </div>
                <div class="col-lg-4 col-md-4">
                    <div class="footer-newsletter">
                        <h4>Newsletter</h4>
                        <p>Subscribe to our newsletter to get updates on our work and how you can help.</p>
                        <form class="newsletter-form">
                            <input type="email" placeholder="Your email address">
                            <button type="submit">Subscribe</button>
                        </form>
                    </div>
                </div>
            </div>
            <div class="footer-bottom">
                <div class="copyright">
                    &copy; <?= date('Y') ?>  FoodBridge - University Final Year Project (Feb-Jun 2025). All rights reserved.
                </div>
            </div>
        </div>
    </footer>

    <!-- Lightbox HTML -->
    <div id="lightbox" class="lightbox">
        <div class="lightbox-content">
            <span class="lightbox-close">&times;</span>
            <img class="lightbox-img" src="" alt="">
            <p class="lightbox-caption"></p>
            <div class="lightbox-nav">
                <button id="prevBtn"><i class="fas fa-chevron-left"></i></button>
                <button id="nextBtn"><i class="fas fa-chevron-right"></i></button>
            </div>
        </div>
    </div>

    <!-- JavaScript -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
    <script>
        // Navbar scroll effect
        $(window).scroll(function() {
            if ($(this).scrollTop() > 50) {
                $('.navbar').addClass('scrolled');
            } else {
                $('.navbar').removeClass('scrolled');
            }
        });

        // Filter functionality
        $(document).ready(function() {
            // Cuisine filter
            $('.cuisine-btn').on('click', function() {
                $('.cuisine-btn').removeClass('active');
                $(this).addClass('active');
                
                const cuisine = $(this).data('cuisine');
                filterRestaurants();
            });
            
            // Search input
            $('#searchInput').on('keyup', function() {
                filterRestaurants();
            });
            
            // Reset filters
            $('#resetFilters').on('click', function() {
                $('.cuisine-btn').removeClass('active');
                $('.cuisine-btn[data-cuisine="all"]').addClass('active');
                $('#searchInput').val('');
                filterRestaurants();
            });
            
            function filterRestaurants() {
                const cuisine = $('.cuisine-btn.active').data('cuisine');
                const searchTerm = $('#searchInput').val().toLowerCase();
                let visibleCount = 0;
                
                $('.restaurant-card').closest('.col-lg-4').each(function() {
                    const restaurantCuisines = JSON.parse($(this).attr('data-cuisine') || '[]');
                    const restaurantName = $(this).attr('data-name');
                    let show = true;
                    
                    // Apply cuisine filter
                    if (cuisine !== 'all' && !restaurantCuisines.includes(cuisine)) {
                        show = false;
                    }
                    
                    // Apply search filter
                    if (searchTerm && !restaurantName.includes(searchTerm)) {
                        show = false;
                    }
                    
                    if (show) {
                        $(this).show();
                        visibleCount++;
                    } else {
                        $(this).hide();
                    }
                });
                
                // Show no results message if needed
                if (visibleCount === 0) {
                    $('#restaurantGrid').html(`
                        <div class="col-12">
                            <div class="no-results">
                                <i class="fas fa-utensils"></i>
                                <h3>No Restaurants Found</h3>
                                <p>We couldn't find any restaurants matching your criteria</p>
                                <button class="btn btn-primary mt-3" id="resetFilters">Reset Filters</button>
                            </div>
                        </div>
                    `);
                    
                    // Reattach reset filters event
                    $('#resetFilters').on('click', function() {
                        $('.cuisine-btn').removeClass('active');
                        $('.cuisine-btn[data-cuisine="all"]').addClass('active');
                        $('#searchInput').val('');
                        filterRestaurants();
                    });
                }
            }
        });

        // Lightbox functionality
        let currentImageIndex = 0;
        let currentGallery = [];

        function initLightbox(galleryImages) {
            currentGallery = Array.from(galleryImages);
            
            galleryImages.forEach((img, index) => {
                img.addEventListener('click', () => {
                    openLightbox(index);
                });
            });
        }

        function openLightbox(index) {
            const lightbox = document.getElementById('lightbox');
            const lightboxImg = lightbox.querySelector('.lightbox-img');
            const lightboxCaption = lightbox.querySelector('.lightbox-caption');
            
            currentImageIndex = index;
            lightboxImg.src = currentGallery[currentImageIndex].src;
            lightboxCaption.textContent = currentGallery[currentImageIndex].alt || '';
            lightbox.style.display = 'flex';
        }

        function closeLightbox() {
            document.getElementById('lightbox').style.display = 'none';
        }

        function navigateLightbox(direction) {
            currentImageIndex += direction;
            
            if (currentImageIndex >= currentGallery.length) {
                currentImageIndex = 0;
            } else if (currentImageIndex < 0) {
                currentImageIndex = currentGallery.length - 1;
            }
            
            const lightboxImg = document.querySelector('.lightbox-img');
            const lightboxCaption = document.querySelector('.lightbox-caption');
            
            lightboxImg.src = currentGallery[currentImageIndex].src;
            lightboxCaption.textContent = currentGallery[currentImageIndex].alt || '';
        }

        // Initialize lightbox event listeners
        document.addEventListener('DOMContentLoaded', function() {
            document.querySelector('.lightbox-close').addEventListener('click', closeLightbox);
            document.getElementById('prevBtn').addEventListener('click', () => navigateLightbox(-1));
            document.getElementById('nextBtn').addEventListener('click', () => navigateLightbox(1));
            
            // Close lightbox when clicking outside the image
            document.getElementById('lightbox').addEventListener('click', function(e) {
                if (e.target === this) {
                    closeLightbox();
                }
            });
            
            // Keyboard navigation
            document.addEventListener('keydown', function(e) {
                const lightbox = document.getElementById('lightbox');
                if (lightbox.style.display === 'flex') {
                    if (e.key === 'Escape') {
                        closeLightbox();
                    } else if (e.key === 'ArrowLeft') {
                        navigateLightbox(-1);
                    } else if (e.key === 'ArrowRight') {
                        navigateLightbox(1);
                    }
                }
            });
            
            // Initialize lightbox for all galleries when modals are shown
            $('.modal').on('shown.bs.modal', function() {
                const gallery = $(this).find('.gallery img');
                if (gallery.length > 0) {
                    initLightbox(gallery);
                }
            });
        });
    </script>
</body>
</html>