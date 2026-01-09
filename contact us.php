<?php
// Database Configuration
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "foodbridge";

// Initialize variables
$db_connected = false;
$success_message = '';
$error_message = '';

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    $db_connected = false;
} else {
    $db_connected = true;
    
    // Create contact_messages table if it doesn't exist
    $createTableSQL = "CREATE TABLE IF NOT EXISTS contact_messages (
        id INT(6) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        email VARCHAR(100) NOT NULL,
        subject VARCHAR(255) NOT NULL,
        message TEXT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    
    if (!$conn->query($createTableSQL)) {
        $error_message = "Error creating table: " . $conn->error;
    }
}

// Static content
$contactInfo = [
    'address' => 'Ward no.8 mohallah saeed abad bhowana district chiniot',
    'phone' => '+923430540094',
    'email' => 'contact@foodbridge.org',
    'hours' => 'Monday-Friday: 9am-6pm<br>Saturday: 10am-4pm<br>Sunday: Closed'
];

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$db_connected) {
        $error_message = "Database connection failed. Please try again later.";
    } else {
        // Sanitize input
        $name = htmlspecialchars(trim($_POST['name']));
        $email = htmlspecialchars(trim($_POST['email']));
        $subject = htmlspecialchars(trim($_POST['subject']));
        $message = htmlspecialchars(trim($_POST['message']));
        
        // Validate input
        $errors = [];
        
        if (empty($name)) {
            $errors[] = "Name is required";
        }
        
        if (empty($email)) {
            $errors[] = "Email is required";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "Invalid email format";
        }
        
        if (empty($subject)) {
            $errors[] = "Subject is required";
        }
        
        if (empty($message)) {
            $errors[] = "Message is required";
        }
        
        // If no errors, save to database
        if (empty($errors)) {
            $stmt = $conn->prepare("INSERT INTO contact_messages (name, email, subject, message) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssss", $name, $email, $subject, $message);
            
            if ($stmt->execute()) {
                $success_message = "Thank you for your message! We'll get back to you as soon as possible.";
                // Clear form fields
                $_POST = [];
            } else {
                $error_message = "Error saving your message: " . $stmt->error;
            }
            $stmt->close();
        } else {
            $error_message = implode("<br>", $errors);
        }
    }
}

// Close connection
if (isset($conn)) {
    $conn->close();
}
?>
 
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us | Food Bridge</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
    <style>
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

        /* Custom Scrollbar */
        ::-webkit-scrollbar {
            width: 10px;
        }
        ::-webkit-scrollbar-track {
            background: var(--light);
        }
        ::-webkit-scrollbar-thumb {
            background: var(--primary);
            border-radius: 10px;
        }

        /* Typography */
        h1, h2, h3, h4, h5, h6 {
            font-weight: 700;
            line-height: 1.3;
        }

        .display-1 {
            font-weight: 800;
            letter-spacing: -0.03em;
        }

        .lead-lg {
            font-size: 1.4rem;
        }

        /* Navbar */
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

        /* Contact Section */
        .contact-section {
            padding: 120px 0;
            position: relative;
            background: linear-gradient(135deg, #f6fbf9 0%, #e0f7f2 100%);
        }

        .contact-container {
            background: white;
            border-radius: 16px;
            box-shadow: var(--shadow);
            overflow: hidden;
            position: relative;
            z-index: 2;
        }

        .contact-info {
            background: var(--gradient);
            color: white;
            padding: 60px;
            height: 100%;
        }

        .contact-info h2 {
            font-size: 2.5rem;
            margin-bottom: 30px;
            position: relative;
        }

        .contact-info h2:after {
            content: '';
            position: absolute;
            width: 80px;
            height: 4px;
            background: white;
            bottom: -15px;
            left: 0;
            border-radius: 2px;
        }

        .contact-detail {
            display: flex;
            margin-bottom: 30px;
        }

        .contact-icon {
            width: 60px;
            height: 60px;
            background: rgba(255, 255, 255, 0.15);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin-right: 20px;
            flex-shrink: 0;
        }

        .contact-text h4 {
            font-size: 1.3rem;
            margin-bottom: 8px;
        }

        .contact-text p {
            margin-bottom: 0;
            opacity: 0.9;
        }

        .contact-form {
            padding: 60px;
            position: relative;
            background: linear-gradient(rgba(255, 255, 255, 0.85), rgba(255, 255, 255, 0.85)), 
                        url('https://images.unsplash.com/photo-1498837167922-ddd27525d352?ixlib=rb-1.2.1&auto=format&fit=crop&w=1350&q=80') no-repeat center center/cover;
            transition: var(--transition);
        }

        .contact-form:hover {
            background: linear-gradient(rgba(255, 255, 255, 0.92), rgba(255, 255, 255, 0.92)), 
                        url('https://images.unsplash.com/photo-1498837167922-ddd27525d352?ixlib=rb-1.2.1&auto=format&fit=crop&w=1350&q=80') no-repeat center center/cover;
        }

        .contact-form h2 {
            font-size: 2.5rem;
            margin-bottom: 30px;
            color: var(--dark);
            position: relative;
        }

        .contact-form h2:after {
            content: '';
            position: absolute;
            width: 80px;
            height: 4px;
            background: var(--gradient);
            bottom: -15px;
            left: 0;
            border-radius: 2px;
        }

        .form-control {
            height: 50px;
            border-radius: 8px;
            padding: 0 20px;
            border: 1px solid #e1e5eb;
            margin-bottom: 25px;
            transition: var(--transition);
            background-color: rgba(255, 255, 255, 0.9);
        }

        .form-control:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 0.25rem rgba(0, 200, 151, 0.25);
            background-color: white;
        }

        textarea.form-control {
            height: auto;
            padding: 15px 20px;
        }

        .form-label {
            font-weight: 600;
            margin-bottom: 8px;
            color: var(--dark);
        }

        .submit-btn {
            width: 100%;
            padding: 15px;
            font-size: 1.1rem;
            font-weight: 700;
            letter-spacing: 1px;
        }

        .map-container {
            margin-top: 80px;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: var(--shadow);
            height: 400px;
        }

        .map-container iframe {
            width: 100%;
            height: 100%;
            border: none;
        }

        /* Messages */
        .alert-message {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            position: relative;
        }

        .alert-success {
            background-color: var(--primary-light);
            border-left: 4px solid var(--primary);
            color: var(--dark);
        }

        .alert-danger {
            background-color: #ffebee;
            border-left: 4px solid #f44336;
            color: #b71c1c;
        }

        /* Animations */
        @keyframes float {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-15px); }
        }

        .floating {
            animation: float 6s ease-in-out infinite;
        }

        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }

        .pulse {
            animation: pulse 2s infinite;
        }

        /* Responsive */
        @media (max-width: 991px) {
            .contact-info, .contact-form {
                padding: 40px;
            }
            
            .contact-section {
                padding: 80px 0;
            }
        }

        @media (max-width: 767px) {
            .contact-info, .contact-form {
                padding: 30px;
            }
            
            .contact-info h2, .contact-form h2 {
                font-size: 2rem;
            }
            
            .contact-detail {
                flex-direction: column;
                text-align: center;
            }
            
            .contact-icon {
                margin: 0 auto 15px;
            }
            
            .map-container {
                margin-top: 50px;
                height: 300px;
            }
        }
         .footer {
            background: var(--dark);
            color: white;
            padding: 100px 0 0;
            position: relative;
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


        @media (max-width: 575px) {
            .contact-info, .contact-form {
                padding: 25px 20px;
            }
            
            .contact-info h2, .contact-form h2 {
                font-size: 1.8rem;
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
                        <a class="nav-link" href="about us.php">About Us</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="contact us.php">Contact Us</a>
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

    <!-- Contact Section -->
    <section class="contact-section">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-10">
                    <div class="row contact-container">
                        <div class="col-md-5 contact-info">
                            <h2>Get In Touch</h2>
                            <p>We'd love to hear from you! Reach out to us with any questions, partnership inquiries, or feedback.</p>
                            
                            <div class="contact-detail">
                                <div class="contact-icon">
                                    <i class="fas fa-map-marker-alt"></i>
                                </div>
                                <div class="contact-text">
                                    <h4>Our Location</h4>
                                    <p><?php echo $contactInfo['address']; ?></p>
                                </div>
                            </div>
                            
                            <div class="contact-detail">
                                <div class="contact-icon">
                                    <i class="fas fa-phone-alt"></i>
                                </div>
                                <div class="contact-text">
                                    <h4>Phone Number</h4>
                                    <p><?php echo $contactInfo['phone']; ?></p>
                                </div>
                            </div>
                            
                            <div class="contact-detail">
                                <div class="contact-icon">
                                    <i class="fas fa-envelope"></i>
                                </div>
                                <div class="contact-text">
                                    <h4>Email Address</h4>
                                    <p><?php echo $contactInfo['email']; ?></p>
                                </div>
                            </div>
                            
                            <div class="contact-detail">
                                <div class="contact-icon">
                                    <i class="fas fa-clock"></i>
                                </div>
                                <div class="contact-text">
                                    <h4>Working Hours</h4>
                                    <p><?php echo $contactInfo['hours']; ?></p>
                                </div>
                            </div>
                            
                            <div class="social-links mt-5">
                                <a href="#" class="social-link"><i class="fab fa-facebook-f"></i></a>
                                <a href="#" class="social-link"><i class="fab fa-twitter"></i></a>
                                <a href="#" class="social-link"><i class="fab fa-instagram"></i></a>
                                <a href="#" class="social-link"><i class="fab fa-linkedin-in"></i></a>
                            </div>
                        </div>
                        
                        <div class="col-md-7 contact-form">
                            <h2>Send Us a Message</h2>
                            
                            <?php if (!empty($success_message)): ?>
                                <div class="alert-message alert-success">
                                    <i class="fas fa-check-circle me-2"></i>
                                    <?php echo $success_message; ?>
                                </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($error_message)): ?>
                                <div class="alert-message alert-danger">
                                    <i class="fas fa-exclamation-circle me-2"></i>
                                    <?php echo $error_message; ?>
                                </div>
                            <?php endif; ?>
                            
                            <form id="contactForm" method="POST">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="name" class="form-label">Your Name</label>
                                            <input type="text" class="form-control" id="name" name="name" 
                                                   placeholder="Enter your name" required
                                                   value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="email" class="form-label">Email Address</label>
                                            <input type="email" class="form-control" id="email" name="email" 
                                                   placeholder="Enter your email" required
                                                   value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="subject" class="form-label">Subject</label>
                                    <input type="text" class="form-control" id="subject" name="subject" 
                                           placeholder="What is this regarding?" required
                                           value="<?php echo isset($_POST['subject']) ? htmlspecialchars($_POST['subject']) : ''; ?>">
                                </div>
                                
                                <div class="mb-3">
                                    <label for="message" class="form-label">Your Message</label>
                                    <textarea class="form-control" id="message" name="message" rows="5" 
                                              placeholder="How can we help you?" required><?php echo isset($_POST['message']) ? htmlspecialchars($_POST['message']) : ''; ?></textarea>
                                </div>
                                
                                <button type="submit" class="btn btn-primary submit-btn pulse">Send Message</button>
                            </form>
                        </div>
                    </div>
                     
                </div>
            </div>
        </div>
    </section>

    <!-- FAQ Section -->
    <section class="faq-section py-5 bg-light">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-8 text-center mb-5">
                    <h2 class="display-5 fw-bold">Frequently Asked Questions</h2>
                    <p class="lead">Find answers to common questions about Food Bridge</p>
                </div>
            </div>
            
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <div class="accordion" id="faqAccordion">
                        <div class="accordion-item">
                            <h2 class="accordion-header" id="headingOne">
                                <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#collapseOne">
                                    How can my restaurant join Food Bridge?
                                </button>
                            </h2>
                            <div id="collapseOne" class="accordion-collapse collapse show" data-bs-parent="#faqAccordion">
                                <div class="accordion-body">
                                    We'd love to have you! Simply fill out our restaurant partner form on the registration page, and our team will response you within 1 business days to discuss the next steps and set up your account.
                                </div>
                            </div>
                        </div>
                        
                        <div class="accordion-item">
                            <h2 class="accordion-header" id="headingTwo">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseTwo">
                                    What types of food can be donated?
                                </button>
                            </h2>
                            <div id="collapseTwo" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                                <div class="accordion-body">
                                    We accept all non-perishable and prepared foods that meet safety standards. This includes surplus meals from restaurants, catered events, bakeries, and grocery stores. We do not accept raw meat, opened containers, or expired products.
                                </div>
                            </div>
                        </div>
                        
                        <div class="accordion-item">
                            <h2 class="accordion-header" id="headingThree">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseThree">
                                    How does Food Bridge ensure food safety?
                                </button>
                            </h2>
                            <div id="collapseThree" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                                <div class="accordion-body">
                                    Safety is our top priority. All food donations are handled according to FDA food safety guidelines. Our partners are trained in safe food handling, and we provide temperature-controlled transportation and storage for perishable items.
                                </div>
                            </div>
                        </div>
                        
                        <div class="accordion-item">
                            <h2 class="accordion-header" id="headingFour">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseFour">
                                    Can individuals donate food?
                                </button>
                            </h2>
                            <div id="collapseFour" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                                <div class="accordion-body">
                                    While our primary focus is on commercial food donations, we do accept non-perishable food items from individuals at designated drop-off locations. Please contact us for the nearest drop-off point and acceptable items.
                                </div>
                            </div>
                        </div>
                         
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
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
                            <li><a href="#home">Home</a></li>
                            <li><a href="#process">Our Process</a></li>
                            <li><a href="#partners">Partners</a></li>
                            <li><a href="#impact">Impact</a></li>
                            <li><a href="#testimonials">Testimonials</a></li>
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
                    &copy; <?php echo date('Y'); ?> Food Bridge. All rights reserved.
                </div>
            </div>
        </div>
    </footer>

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

        // Initialize accordion
        const accordionItems = document.querySelectorAll('.accordion-item');
        accordionItems.forEach(item => {
            const header = item.querySelector('.accordion-header');
            header.addEventListener('click', () => {
                item.classList.toggle('active');
            });
        });
    </script>
</body>
</html>