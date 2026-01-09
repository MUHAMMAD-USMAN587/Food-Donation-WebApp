<?php
// Project-specific data for Food Bridge
$teamMembers = [
    [
        'name' => 'Alex Johnson',
        'role' => 'Project Lead & Developer',
        'bio' => 'Final year Computer Science student passionate about solving real-world problems through technology',
        'photo' => 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?ixlib=rb-4.0.3&auto=format&fit=crop&w=600&q=80'
    ],
    [
        'name' => 'Sarah Chen',
        'role' => 'UX/UI Designer',
        'bio' => 'Creative designer focused on creating intuitive interfaces for social good',
        'photo' => 'https://images.unsplash.com/photo-1544005313-94ddf0286df2?ixlib=rb-4.0.3&auto=format&fit=crop&w=600&q=80'
    ]
];

$processSteps = [
    [
        'icon' => 'clipboard-list',
        'title' => 'Sign Up & Create Profile',
        'description' => 'Restaurants and NGOs register on our platform and create detailed profiles about their organization',
        'color' => '#2e8b57'
    ],
    [
        'icon' => 'utensils',
        'title' => 'List Surplus Food',
        'description' => 'Restaurants post available surplus food with details like quantity, type, and pickup time',
        'color' => '#ff7f50'
    ],
    [
        'icon' => 'bell',
        'title' => 'Get Matched',
        'description' => 'donate food with nearby NGOs based on needs and capacity',
        'color' => '#00b4d8'
    ],
    [
        'icon' => 'truck',
        'title' => 'Schedule Pickup',
        'description' => 'NGOs coordinate with restaurants to arrange food pickup at convenient times',
        'color' => '#9d4edd'
    ],
    [
        'icon' => 'people-carry',
        'title' => 'Distribute to Community',
        'description' => 'NGOs distribute the food to those in need through their community programs',
        'color' => '#ff6b6b'
    ],
    [
        'icon' => 'chart-line',
        'title' => 'Track Impact',
        'description' => 'Both parties track donations and impact through their dashboard analytics',
        'color' => '#f9c74f'
    ]
];

$restaurantBenefits = [
    [
        'icon' => 'receipt',
        'title' => 'Tax Benefits',
        'description' => 'Receive documentation for tax-deductible donations'
    ],
    [
        'icon' => 'leaf',
        'title' => 'Reduce Waste',
        'description' => 'Lower disposal costs and environmental impact'
    ],
    [
        'icon' => 'heart',
        'title' => 'Community Goodwill',
        'description' => 'Build positive brand reputation and customer loyalty'
    ]
];

$ngoBenefits = [
    [
        'icon' => 'users',
        'title' => 'Reliable Supply',
        'description' => 'Access to consistent, quality food resources'
    ],
    [
        'icon' => 'hand-holding-heart',
        'title' => 'Expand Reach',
        'description' => 'Serve more people with existing resources'
    ],
    [
        'icon' => 'clock',
        'title' => 'Save Time',
        'description' => 'Streamlined process reduces administrative burden'
    ]
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>How It Works - Food Bridge | Connecting Surplus Food to Those in Need</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Open+Sans:wght@300;400;600&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary: #2e8b57;
            --primary-dark: #267048;
            --secondary: #ff7f50;
            --light: #f8f9fa;
            --dark: #343a40;
            --text: #495057;
            --accent: #ff6b6b;
            --transition: all 0.3s ease;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Open Sans', sans-serif;
            color: var(--text);
            line-height: 1.6;
            background-color: #f9fbf7;
        }
        
        .navbar {
            padding: 15px 0;
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            box-shadow: 0 2px 20px rgba(0, 0, 0, 0.05);
            transition: var(--transition);
        }

        .navbar.scrolled {
            padding: 10px 0;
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
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            border: none;
            box-shadow: 0 4px 15px rgba(46, 139, 87, 0.3);
        }

        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(46, 139, 87, 0.4);
        }
        
        h1, h2, h3, h4, h5 {
            font-family: 'Poppins', sans-serif;
            font-weight: 700;
            color: var(--dark);
        }
        
        .hero-how-it-works {
            background: linear-gradient(rgba(0, 0, 0, 0.7), rgba(0, 0, 0, 0.7)), 
                        url('https://images.unsplash.com/photo-1504754524776-8f4f37790ca0?ixlib=rb-4.0.3&auto=format&fit=crop&w=1920&q=80');
            background-size: cover;
            background-position: center;
            height: 60vh;
            padding-top: 80px;
            display: flex;
            align-items: center;
            color: white;
            text-align: center;
            position: relative;
        
        }
        
        .hero-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(120deg, rgba(46, 139, 87, 0.8), rgba(255, 127, 80, 0.7));
            z-index: 1;
        }
        
        .hero-content {
            position: relative;
            z-index: 2;
        }
        
        .hero-how-it-works h1 {
            font-size: 3.5rem;
            color: white;
            margin-bottom: 1.5rem;
            text-shadow: 0 2px 10px rgba(0,0,0,0.2);
        }
        
        .hero-how-it-works p {
            font-size: 1.25rem;
            max-width: 700px;
            margin: 0 auto 2rem;
            text-shadow: 0 1px 3px rgba(0,0,0,0.2);
        }
        
        .section {
            padding: 5rem 0;
        }
        
        .section-title {
            text-align: center;
            margin-bottom: 3rem;
        }
        
        .section-title h2 {
            position: relative;
            display: inline-block;
            padding-bottom: 15px;
        }
        
        .section-title h2::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 80px;
            height: 3px;
            background: var(--primary);
        }
        
        .process-steps {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 30px;
            margin-top: 40px;
        }
        
        .step-card {
            width: 320px;
            padding: 30px 25px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
            transition: all 0.4s ease;
            position: relative;
            overflow: hidden;
            z-index: 1;
            display: flex;
            flex-direction: column;
            min-height: 320px; /* Ensure consistent height */
        }
        
        .step-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 5px;
            background: var(--primary);
            z-index: 2;
        }
        
        .step-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 40px rgba(0,0,0,0.12);
        }
        
        .step-number {
            position: absolute;
            top: 10px;
            right: 15px;
            font-size: 3.5rem;
            font-weight: 800;
            color: rgba(46, 139, 87, 0.08);
            z-index: -1;
        }
        
        .step-icon {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.5rem;
            font-size: 2.5rem;
            color: white;
            transition: var(--transition);
        }
        
        .step-card:hover .step-icon {
            transform: scale(1.1);
        }
        
        .step-title {
            font-size: 1.35rem;
            margin-bottom: 1rem;
            color: var(--primary-dark);
            text-align: center;
            min-height: 3.5rem; /* Ensure consistent title height */
        }
        
        .step-description {
            color: var(--text);
            text-align: center;
            flex-grow: 1; /* Allow description to expand */
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 0 10px;
        }
        
        .process-visual {
            position: relative;
            height: 500px;
            margin: 40px auto;
            max-width: 900px;
        }
        
        .restaurant-path, .ngo-path {
            position: absolute;
            top: 0;
            width: 45%;
            height: 100%;
            padding: 20px;
            border-radius: 15px;
            background: white;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
            transition: all 0.4s ease;
        }
        
        .restaurant-path {
            left: 0;
            border-top: 5px solid var(--secondary);
        }
        
        .ngo-path {
            right: 0;
            border-top: 5px solid var(--primary);
        }
        
        .path-header {
            text-align: center;
            margin-bottom: 30px;
            padding-bottom: 15px;
            border-bottom: 2px solid rgba(0,0,0,0.05);
        }
        
        .path-steps {
            display: flex;
            flex-direction: column;
            gap: 25px;
        }
        
        .path-step {
            display: flex;
            align-items: flex-start;
            gap: 15px;
        }
        
        .step-indicator {
            min-width: 36px;
            height: 36px;
            border-radius: 50%;
            background: rgba(46, 139, 87, 0.1);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--primary);
            font-weight: 600;
            flex-shrink: 0; /* Prevent shrinking */
        }
        
        .path-step-content {
            flex-grow: 1; /* Allow content to expand */
        }
        
        .path-step h5 {
            margin-bottom: 5px;
            font-size: 1.05rem;
        }
        
        .path-step p {
            font-size: 0.95rem;
            margin-bottom: 0;
        }
        
        .benefits-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 30px;
            margin-top: 40px;
        }
        
        .benefit-card {
            padding: 25px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
            transition: all 0.4s ease;
            text-align: center;
            min-height: 250px; /* Ensure consistent height */
            display: flex;
            flex-direction: column;
        }
        
        .benefit-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 40px rgba(0,0,0,0.12);
        }
        
        .benefit-icon {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.5rem;
            font-size: 2.5rem;
            color: white;
            background: var(--primary);
            transition: var(--transition);
        }
        
        .benefit-card:hover .benefit-icon {
            transform: scale(1.1) rotate(5deg);
        }
        
        .benefit-title {
            font-size: 1.3rem;
            margin-bottom: 1rem;
            color: var(--primary-dark);
        }
        
        .benefit-description {
            flex-grow: 1; /* Allow description to expand */
        }
        
        .cta {
            position: relative;
            padding: 5rem 0;
            color: white;
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            text-align: center;
            overflow: hidden;
        }
        
        .cta-pattern {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: url('https://www.transparenttextures.com/patterns/food.png');
            opacity: 0.1;
        }
        
        .cta-content {
            position: relative;
            z-index: 2;
        }
        
        .cta h2 {
            color: white;
            margin-bottom: 1.5rem;
            font-size: 2.5rem;
        }
        
        .cta p {
            max-width: 700px;
            margin: 0 auto 2rem;
            font-size: 1.2rem;
        }
        
        .btn-outline-light {
            border-radius: 50px;
            padding: 12px 30px;
            font-weight: 600;
            transition: var(--transition);
            border-width: 2px;
        }
        
        .btn-outline-light:hover {
            background-color: rgba(255, 255, 255, 0.15);
            transform: translateY(-3px);
        }
        
        .highlight {
            background: linear-gradient(120deg, rgba(78, 205, 196, 0.2), rgba(85, 185, 128, 0.2));
            padding: 3px 8px;
            border-radius: 4px;
        }
        
        .university-badge {
            position: absolute;
            top: 20px;
            right: 20px;
            background: white;
            padding: 10px 20px;
            border-radius: 30px;
            font-weight: 600;
            color: var(--primary);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            z-index: 3;
        }
        
        .logo-container {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .logo-mark {
            width: 40px;
            height: 40px;
            background: linear-gradient(45deg, #00C897, #FF6B6B);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            transition: transform 0.3s ease;
        }
        
        .logo-mark i {
            color: white;
            font-size: 1.4rem;
        }
        
        .pulse-effect {
            position: absolute;
            width: 100%;
            height: 100%;
            border: 2px solid #00C897;
            border-radius: 50%;
            animation: logoPulse 2s infinite;
        }
        
        .logo-text {
            font-family: 'Poppins', sans-serif;
            font-size: 1.6rem;
            font-weight: 700;
            background: linear-gradient(45deg, #00C897, #FF6B6B);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            letter-spacing: -1px;
            position: relative;
            padding-bottom: 5px;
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
            transition: transform 0.3s ease;
        }
        
        .navbar-brand:hover .logo-text::after {
            transform: scaleX(1);
        }
        
        @media (max-width: 992px) {
            .step-card {
                min-height: 340px;
            }
        }
        
        @media (max-width: 768px) {
            .hero-how-it-works {
                height: 50vh;
            }
            
            .hero-how-it-works h1 {
                font-size: 2.5rem;
            }
            
            .process-visual {
                height: auto;
                display: flex;
                flex-direction: column;
                gap: 30px;
            }
            
            .restaurant-path, .ngo-path {
                position: relative;
                width: 100%;
            }
            
            .section {
                padding: 3rem 0;
            }
            
            .step-card {
                min-height: 300px;
                width: 100%;
                max-width: 400px;
                margin: 0 auto;
            }
        }
        
        @media (max-width: 576px) {
            .step-card {
                min-height: 280px;
                padding: 25px 20px;
            }
            
            .step-title {
                font-size: 1.25rem;
            }
            
            .step-description {
                font-size: 0.95rem;
            }
        }
        
        /* Consistent Footer Styles */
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
            background: linear-gradient(to right, #00C897, #FF6B6B);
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
            color: #00C897;
            padding-left: 5px;
        }

        .social-links {
            margin-top: 1.5rem;
        }

        .social-link {
            color: white;
            background: #00C897;
            width: 35px;
            height: 35px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-right: 10px;
        }

        .social-link:hover {
            background: #FF6B6B;
            transform: translateY(-3px);
        }

        .footer-newsletter input {
            border: none;
            padding: 12px 15px;
            border-radius: 8px 0 0 8px;
            flex: 1;
        }

        .footer-newsletter button {
            background: #00C897;
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 0 8px 8px 0;
        }

        .footer-newsletter button:hover {
            background: #009F7F;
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
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-light fixed-top">
        <div class="container">
            <a class="navbar-brand" href="#" style="display: flex; align-items: center;">
                <div class="logo-container">
                    <div class="logo-mark">
                        <i class="fas fa-hands-holding"></i>
                        <div class="pulse-effect"></div>
                    </div>
                    <span class="logo-text">FoodBridge</span>
                </div>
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
                        <a class="nav-link active" href="how-it-works.php">How It Works</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="login.php">Login</a>
                    </li>
                </ul>
                <a href="signup.php" class="btn btn-primary ms-lg-3">Register</a>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero-how-it-works">
        <div class="hero-overlay"></div>
        <div class="hero-content container">
            <h1>How Food Bridge Works</h1>
            <p>Connecting surplus food from restaurants to NGOs serving those in need - simply, efficiently, and sustainably</p>
            <a href="#process" class="btn btn-outline-light btn-lg mt-3">See the Process</a>
        </div>
    </section>

    <!-- Overview Section -->
    <section class="section">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6 mb-5 mb-lg-0">
                    <div class="text-center">
                        <img src="https://images.unsplash.com/photo-1565299624946-b28f40a0ae38?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80" 
                             alt="Food donation process" class="img-fluid rounded shadow" style="max-height: 400px;">
                    </div>
                </div>
                <div class="col-lg-6">
                    <h2 class="mb-4">The Food Rescue Process</h2>
                    <p>Food Bridge provides a streamlined platform that connects restaurants with surplus food to NGOs serving vulnerable communities. Our simple 6-step process ensures that good food reaches those who need it most, rather than ending up in landfills.</p>
                    
                    <div class="d-flex mt-4 justify-content-center">
                        <div class="me-4">
                            <div class="text-center mb-2">
                                <i class="fas fa-utensils fa-2x text-primary"></i>
                            </div>
                            <h5 class="text-center">Restaurants</h5>
                        </div>
                        <div class="mx-4">
                            <div class="text-center mb-2">
                                <i class="fas fa-sync-alt fa-2x text-secondary"></i>
                            </div>
                            <h5 class="text-center">Platform</h5>
                        </div>
                        <div class="ms-4">
                            <div class="text-center mb-2">
                                <i class="fas fa-hands-helping fa-2x text-success"></i>
                            </div>
                            <h5 class="text-center">NGOs</h5>
                        </div>
                    </div>
                    
                    <p class="mt-4">By bridging the gap between food surplus and food insecurity, we create a sustainable solution that benefits businesses, communities, and the environment.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Process Steps Section -->
    <section id="process" class="section bg-light">
        <div class="container">
            <div class="section-title">
                <h2>Our Simple 6-Step Process</h2>
                <p>How Food Bridge connects surplus food to those in need</p>
            </div>
            
            <div class="process-steps">
                <?php foreach ($processSteps as $index => $step): ?>
                <div class="step-card">
                    <div class="step-number"><?= $index + 1 ?></div>
                    <div class="step-icon" style="background-color: <?= $step['color'] ?>">
                        <i class="fas fa-<?= $step['icon'] ?>"></i>
                    </div>
                    <h3 class="step-title"><?= $step['title'] ?></h3>
                    <p class="step-description"><?= $step['description'] ?></p>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Visual Process Section -->
    <section class="section">
        <div class="container">
            <div class="section-title">
                <h2>How It Works For You</h2>
                <p>Different paths for restaurants and NGOs</p>
            </div>
            
            <div class="process-visual">
                <div class="restaurant-path">
                    <div class="path-header">
                        <h3><i class="fas fa-utensils me-2"></i>For Restaurants</h3>
                        <p>Turn surplus food into community impact</p>
                    </div>
                    
                    <div class="path-steps">
                        <div class="path-step">
                            <div class="step-indicator">1</div>
                            <div class="path-step-content">
                                <h5>Create Account</h5>
                                <p>Sign up and complete your restaurant profile</p>
                            </div>
                        </div>
                        
                        <div class="path-step">
                            <div class="step-indicator">2</div>
                            <div class="path-step-content">
                                <h5>List Surplus Food</h5>
                                <p>Post available food with type, quantity, and pickup window</p>
                            </div>
                        </div>
                        
                        <div class="path-step">
                            <div class="step-indicator">3</div>
                            <div class="path-step-content">
                                <h5>Get Matched</h5>
                                <p>Receive NGO matches based on proximity and needs</p>
                            </div>
                        </div>
                        
                        <div class="path-step">
                            <div class="step-indicator">4</div>
                            <div class="path-step-content">
                                <h5>Schedule Pickup</h5>
                                <p>Coordinate pickup time with the NGO</p>
                            </div>
                        </div>
                        
                    </div>
                </div>
                
                <div class="ngo-path">
                    <div class="path-header">
                        <h3><i class="fas fa-hands-helping me-2"></i>For NGOs</h3>
                        <p>Access quality food for your community</p>
                    </div>
                    
                    <div class="path-steps">
                        <div class="path-step">
                            <div class="step-indicator">1</div>
                            <div class="path-step-content">
                                <h5>Register Organization</h5>
                                <p>Create your NGO profile and verify credentials</p>
                            </div>
                        </div>
                        
                        <div class="path-step">
                            <div class="step-indicator">2</div>
                            <div class="path-step-content">
                                <h5>Set Food Preferences</h5>
                                <p>Specify types of food needed and capacity</p>
                            </div>
                        </div>
                        
                        <div class="path-step">
                            <div class="step-indicator">3</div>
                            <div class="path-step-content">
                                <h5>Receive Notifications</h5>
                                <p>Get alerts about available food donations nearby</p>
                            </div>
                        </div>
                        
                        <div class="path-step">
                            <div class="step-indicator">4</div>
                            <div class="path-step-content">
                                <h5>Request & Pickup</h5>
                                <p>Claim donations and coordinate pickup</p>
                            </div>
                        </div>
                        
                        
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Benefits Section -->
    <section class="section bg-light">
        <div class="container">
            <div class="section-title">
                <h2>Benefits for Everyone</h2>
                <p>Creating a win-win-win solution</p>
            </div>
            
            <div class="row">
                <div class="col-md-6">
                    <div class="card h-100 border-0 shadow-sm">
                        <div class="card-header bg-primary text-white">
                            <h4 class="mb-0"><i class="fas fa-utensils me-2"></i>Restaurant Benefits</h4>
                        </div>
                        <div class="card-body">
                            <div class="benefits-container">
                                <?php foreach ($restaurantBenefits as $benefit): ?>
                                <div class="benefit-card">
                                    <div class="benefit-icon bg-secondary">
                                        <i class="fas fa-<?= $benefit['icon'] ?>"></i>
                                    </div>
                                    <h4 class="benefit-title"><?= $benefit['title'] ?></h4>
                                    <p class="benefit-description"><?= $benefit['description'] ?></p>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-6 mt-4 mt-md-0">
                    <div class="card h-100 border-0 shadow-sm">
                        <div class="card-header bg-success text-white">
                            <h4 class="mb-0"><i class="fas fa-hands-helping me-2"></i>NGO Benefits</h4>
                        </div>
                        <div class="card-body">
                            <div class="benefits-container">
                                <?php foreach ($ngoBenefits as $benefit): ?>
                                <div class="benefit-card">
                                    <div class="benefit-icon" style="background-color: var(--primary);">
                                        <i class="fas fa-<?= $benefit['icon'] ?>"></i>
                                    </div>
                                    <h4 class="benefit-title"><?= $benefit['title'] ?></h4>
                                    <p class="benefit-description"><?= $benefit['description'] ?></p>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="text-center mt-5 pt-3">
                <div class="p-4 bg-white rounded shadow-sm d-inline-block">
                    <h4 class="text-success"><i class="fas fa-globe-americas me-2"></i>Environmental Impact</h4>
                    <p class="mb-0">Every meal saved reduces CO2 emissions and conserves resources</p>
                </div>
            </div>
        </div>
    </section>
    
    <!-- CTA Section -->
    <section class="cta">
        <div class="cta-pattern"></div>
        <div class="cta-content container">
            <h2>Ready to Make a Difference?</h2>
            <p>Join our growing community of restaurants and NGOs working together to reduce food waste and fight hunger</p>
            <div class="cta-btns">
                <a href="signup.php?type=restaurant" class="btn btn-light btn-lg me-3">RESTAURANT SIGN UP</a>
                <a href="signup.php?type=ngo"  class="btn btn-outline-light btn-lg">NGO SIGN UP</a>
            </div>
        </div>
    </section>

    <!-- Consistent Footer -->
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
                            <li><a href="home.php">Home</a></li>
                            <li><a href="contact us.php">Contact Us</a></li>
                            <li><a href="about us.php">About Us</a></li>
                            <li><a href="how-it-works.php">How It Works</a></li>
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

        // Smooth scrolling for anchor links
        $('a[href*="#"]').on('click', function(e) {
            e.preventDefault();
            
            $('html, body').animate(
                {
                    scrollTop: $($(this).attr('href')).offset().top - 80,
                },
                500,
                'linear'
            );
        });

        // Animation for process steps
        $(window).scroll(function() {
            $('.step-card, .benefit-card').each(function() {
                var position = $(this).offset().top;
                var scrollPosition = $(window).scrollTop() + $(window).height() * 0.8;
                
                if (position < scrollPosition) {
                    $(this).css({
                        'opacity': '1',
                        'transform': 'translateY(0)'
                    });
                }
            });
        });
    </script>
</body>
</html>