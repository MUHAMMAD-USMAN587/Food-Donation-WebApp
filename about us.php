<?php
// Project-specific data for Food Bridge
$teamMembers = [
    [
        'name' => 'Muhammad Usman',
        'role' => 'Project Lead & Developer',
        'bio' => '
       Make Complete frontend and backend<br> 
       UX/UI Designer<br>
        Final year Computer Science student passionate about solving real-world problems through technology',
        'photo' => 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?ixlib=rb-4.0.3&auto=format&fit=crop&w=600&q=80'
    ],
    [
        'name' => 'Asif Raza',
        'role' => ' Complete all the imporatant files of the project',
        'bio' => ' Paper work<br>
        Final year Computer Science student passionate about solving real-world problems through technology',

        'photo' => 'https://images.unsplash.com/photo-1544005313-94ddf0286df2?ixlib=rb-4.0.3&auto=format&fit=crop&w=600&q=80'
    ]
];

$milestones = [
    ['year' => 'Feb 15, 2025', 'title' => 'Project Conception', 'description' => 'Identified food waste problem and NGO hunger challenges'],
    ['year' => 'Mar 10, 2025', 'title' => 'Research Phase', 'description' => 'Conducted waste audits at restaurants and NGO food needs surveys'],
    ['year' => 'Apr 5, 2025', 'title' => 'Prototype Development', 'description' => 'Created initial web platform and matching algorithm'],
    ['year' => 'May 1, 2025', 'title' => 'Frontend Deveolpment', 'description' => 'Complete frontend'],
    ['year' => 'May 5, 2025', 'title' => 'Backend Start', 'description' => 'start backend and creating logics'],
    ['year' => 'July 14, 2025', 'title' => ' Complete Backend ', 'description' => 'complete backendand complete all logice and functionailty'],
    ['year' => 'July 17, 2025', 'title' => 'Frontend', 'description' => 'Launched trial with 3 restaurants and 1 NGOs'],
     ['year' => 'July 20, 2025', 'title' => 'City-wide Implementation', 'description' => 'Expanded to 10+ restaurants and 3+ NGOs']
];

 

$values = [
    [
        'icon' => 'recycle',
        'title' => 'Sustainability',
        'description' => 'Reducing food waste and its environmental impact through innovative redistribution'
    ],
    [
        'icon' => 'hand-holding-heart',
        'title' => 'Compassion',
        'description' => 'Addressing hunger in our community with dignity and respect'
    ],
    [
        'icon' => 'lightbulb',
        'title' => 'Innovation',
        'description' => 'Creating technological solutions for real-world problems'
    ],
    [
        'icon' => 'people-arrows',
        'title' => 'Connection',
        'description' => 'Building bridges between food providers and community organizations'
    ]
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us - Food Bridge | University Project</title>
    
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
        
        .hero-about {
            background: linear-gradient(rgba(0, 0, 0, 0.7), rgba(0, 0, 0, 0.7)), 
                        url('https://images.unsplash.com/photo-1504674900247-0877df9cc836?ixlib=rb-4.0.3&auto=format&fit=crop&w=1920&q=80');
            background-size: cover;
            background-position: center;
            height: 70vh;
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
        
        .hero-about h1 {
            font-size: 3.5rem;
            color: white;
            margin-bottom: 1.5rem;
            text-shadow: 0 2px 10px rgba(0,0,0,0.2);
        }
        
        .hero-about p {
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
        
        .our-story {
            background-color: #f8f9fa;
            position: relative;
            overflow: hidden;
        }
        
        .story-image {
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            transform: rotate(-2deg);
            transition: transform 0.4s ease;
        }
        
        .story-image:hover {
            transform: rotate(0) scale(1.02);
        }
        
        .values-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
            margin-top: 3rem;
        }
        
        .value-card {
            text-align: center;
            padding: 2.5rem 2rem;
            border-radius: 10px;
            transition: transform 0.3s, box-shadow 0.3s;
            background: white;
            box-shadow: 0 10px 30px rgba(0,0,0,0.05);
            border-top: 4px solid var(--primary);
        }
        
        .value-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 40px rgba(0,0,0,0.1);
        }
        
        .value-icon {
            width: 80px;
            height: 80px;
            background: rgba(46, 139, 87, 0.1);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.5rem;
            font-size: 2rem;
            color: var(--primary);
            transition: var(--transition);
        }
        
        .value-card:hover .value-icon {
            transform: scale(1.1);
            background: var(--primary);
            color: white;
        }
        
        .team-member {
            text-align: center;
            margin-bottom: 2rem;
            transition: var(--transition);
        }
        
        .team-member:hover {
            transform: translateY(-5px);
        }
        
        .member-photo {
            width: 180px;
            height: 180px;
            border-radius: 50%;
            object-fit: cover;
            margin: 0 auto 1.5rem;
            border: 5px solid white;
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
            transition: var(--transition);
        }
        
        .team-member:hover .member-photo {
            transform: scale(1.05);
            box-shadow: 0 15px 35px rgba(0,0,0,0.15);
        }
        
        .member-name {
            font-weight: 700;
            margin-bottom: 0.25rem;
            color: var(--dark);
        }
        
        .member-role {
            color: var(--primary);
            font-weight: 600;
            margin-bottom: 1rem;
            font-size: 1.1rem;
        }
        
        .timeline {
            position: relative;
            max-width: 800px;
            margin: 0 auto;
        }
        
        .timeline::after {
            content: '';
            position: absolute;
            width: 4px;
            background: linear-gradient(to bottom, var(--primary), var(--accent));
            top: 0;
            bottom: 0;
            left: 50%;
            margin-left: -2px;
            border-radius: 2px;
        }
        
        .milestone {
            padding: 10px 40px;
            position: relative;
            width: 50%;
            box-sizing: border-box;
        }
        
        .milestone::after {
            content: '';
            position: absolute;
            width: 24px;
            height: 24px;
            background-color: white;
            border: 4px solid var(--primary);
            top: 15px;
            border-radius: 50%;
            z-index: 1;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        
        .left {
            left: 0;
        }
        
        .right {
            left: 50%;
        }
        
        .left::after {
            right: -14px;
        }
        
        .right::after {
            left: -14px;
        }
        
        .milestone-content {
            padding: 25px;
            background-color: white;
            position: relative;
            border-radius: 10px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
            transition: var(--transition);
        }
        
        .milestone-content:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(0,0,0,0.12);
        }
        
        .milestone-content h4 {
            color: var(--primary);
            margin-bottom: 0.5rem;
        }
        
        .milestone-content .year {
            font-weight: 700;
            color: var(--accent);
            margin-bottom: 10px;
            display: block;
            font-size: 1.1rem;
        }
        
        .impact-stat {
            text-align: center;
            padding: 2rem 1.5rem;
            background: white;
            border-radius: 10px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.05);
            transition: var(--transition);
        }
        
        .impact-stat:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 40px rgba(0,0,0,0.1);
        }
        
        .stat-icon {
            font-size: 3rem;
            color: var(--primary);
            margin-bottom: 1.5rem;
            transition: var(--transition);
        }
        
        .impact-stat:hover .stat-icon {
            transform: scale(1.1);
            color: var(--accent);
        }
        
        .stat-value {
            font-size: 2.5rem;
            font-weight: 800;
            margin-bottom: 0.5rem;
            color: var(--primary-dark);
            transition: var(--transition);
        }
        
        .impact-stat:hover .stat-value {
            color: var(--accent);
        }
        
        .stat-label {
            font-size: 1.1rem;
            color: var(--text);
            font-weight: 500;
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
        
        .impact-section {
            background: linear-gradient(to bottom, #f0f7f0, #ffffff);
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
        
        @media (max-width: 768px) {
            .hero-about {
                height: 60vh;
            }
            
            .hero-about h1 {
                font-size: 2.5rem;
            }
            
            .timeline::after {
                left: 31px;
            }
            
            .milestone {
                width: 100%;
                padding-left: 70px;
                padding-right: 25px;
            }
            
            .milestone::after {
                left: 21px;
            }
            
            .left::after, .right::after {
                left: 21px;
            }
            
            .right {
                left: 0;
            }
            
            .section {
                padding: 3rem 0;
            }
        }
        
        @keyframes float {
            0% { transform: translateY(0px); }
            50% { transform: translateY(-15px); }
            100% { transform: translateY(0px); }
        }
        
        .floating {
            animation: float 6s ease-in-out infinite;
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
            <div class="university-badge">
                <i class="fas fa-graduation-cap me-2"></i>College Project
            </div>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link " href="home.php">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="about us.php">About Us</a>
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
              <div class="university-badge">
                <i class="fas fa-graduation-cap me-2"></i>College Project
            </div>
        </div>
        
    </nav>

    <!-- Hero Section -->
    <section class="hero-about">
        <div class="hero-overlay"></div>
        <div class="hero-content container">
            <h1>Bridging Surplus Food to Those in Need</h1>
            <p>Food Bridge connects restaurants with surplus food to NGOs serving vulnerable communities</p>
            <a href="#our-story" class="btn btn-outline-light btn-lg mt-3">Discover Our Journey</a>
        </div>
    </section>

    <!-- Our Story Section -->
    <section id="our-story" class="section our-story">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6 mb-5 mb-lg-0">
                    <div class="story-image floating">
                        <img src="https://images.unsplash.com/photo-1544025162-d76694265947?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80" 
                             alt="Food donation to community" class="img-fluid">
                    </div>
                </div>
                <div class="col-lg-6">
                    <h2 class="mb-4">Our Journey Begins</h2>
                    <p>Food Bridge was conceived in <span class="highlight">February 2025</span> as our College final year project. We recognized a critical disconnect: <span class="highlight">perfectly good food being discarded</span> by restaurants while vulnerable communities struggled with hunger.</p>
                    <p>What started as a classroom concept has grown into a fully-functional platform serving our community. Our team developed an innovative solution - <span class="highlight">a technology platform that connects restaurants with surplus food to NGOs serving those in need.</span></p>
                    <p>Through dedicated development and community engagement, we've created a sustainable ecosystem that benefits restaurants, NGOs, communities, and our planet. Our journey demonstrates what's possible when <span class="highlight">compassion meets innovation</span> to solve real-world problems.</p>
                    <a href="how its work.php" class="btn btn-primary mt-3">Learn How It Works</a>
                </div>
            </div>
        </div>
    </section>

    <!-- Mission & Vision Section -->
    <section class="section">
        <div class="container">
            <div class="section-title">
                <h2>Our Core Values</h2>
                <p>Guiding principles that drive our mission forward</p>
            </div>
            
            <div class="values-container">
                <?php foreach ($values as $value): ?>
                <div class="value-card">
                    <div class="value-icon">
                        <i class="fas fa-<?= $value['icon'] ?>"></i>
                    </div>
                    <h3><?= $value['title'] ?></h3>
                    <p><?= $value['description'] ?></p>
                </div>
                <?php endforeach; ?>
            </div>
            
            <div class="row mt-5 pt-5">
                <div class="col-md-6 mb-5 mb-md-0">
                    <div class="p-4 bg-light rounded shadow-sm">
                        <h3 class="mb-4"><i class="fas fa-bullseye me-2 text-primary"></i>Our Mission</h3>
                        <p>To eliminate food waste and hunger by creating efficient connections between surplus food sources and NGOs serving vulnerable communities.</p>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="p-4 bg-light rounded shadow-sm">
                        <h3 class="mb-4"><i class="fas fa-binoculars me-2 text-primary"></i>Our Vision</h3>
                        <p>A community where no edible food goes to waste while people go hungry - where resources are valued, sustainability is achieved, and everyone is nourished.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Team Section -->
    <section class="section bg-light">
        <div class="container">
            <div class="section-title">
                <h2>Meet Our Team</h2>
                <p>The student developers behind Food Bridge</p>
            </div>
            
            <div class="row justify-content-center">
                <?php foreach ($teamMembers as $member): ?>
                <div class="col-md-6 col-lg-5">
                    <div class="team-member">
                        <img src="<?= $member['photo'] ?>" alt="<?= $member['name'] ?>" class="member-photo">
                        <h4 class="member-name"><?= $member['name'] ?></h4>
                        <div class="member-role"><?= $member['role'] ?></div>
                        <p><?= $member['bio'] ?></p>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Timeline Section -->
    <section class="section">
        <div class="container">
            <div class="section-title">
                <h2>Our Journey Timeline</h2>
                <p>From February to June 2025</p>
            </div>
            
            <div class="timeline">
                <?php foreach ($milestones as $index => $milestone): ?>
                <div class="milestone <?= ($index % 2 == 0) ? 'left' : 'right' ?>">
                    <div class="milestone-content">
                        <span class="year"><?= $milestone['year'] ?></span>
                        <h4><?= $milestone['title'] ?></h4>
                        <p><?= $milestone['description'] ?></p>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
 
    
    <!-- CTA Section -->
    <section class="cta">
        <div class="cta-pattern"></div>
        <div class="cta-content container">
            <h2>Join Our Food Rescue Movement</h2>
            <p>Whether you're a restaurant with surplus food or an NGO serving your community, join us in creating a sustainable solution to hunger and food waste.</p>
            <div class="cta-btns">
                <a href="signup.php" class="btn btn-outline-light btn-lg me-3">RESTAURANT SIGN UP & NGO SIGN UP</a>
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

        // Counter animation for stats
        $(document).ready(function() {
            $('.stat-value').each(function() {
                var $this = $(this);
                var countTo = parseInt($this.text().replace(/[^0-9]/g, ''));
                
                $({ countNum: 0 }).animate({
                    countNum: countTo
                },
                {
                    duration: 2000,
                    easing: 'swing',
                    step: function() {
                        var num = Math.ceil(this.countNum);
                        $this.text($this.text().replace(/\d+/, num.toLocaleString()));
                    }
                });
            });
        });
        
        // Timeline animation
        $(window).scroll(function() {
            $('.milestone-content').each(function() {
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