<?php
// Start session and retrieve donation data
session_start();

// Check if donation data exists
if (!isset($_SESSION['donation'])) {
    header('Location: home.php');
    exit();
}

$donation = $_SESSION['donation'];
unset($_SESSION['donation']); // Clear session data after display

// Get NGO details (in a real app, this would come from your database)
$ngos = [
    1 => [
        'name' => 'Hope for All',
        'contact_person' => 'Sarah Williams',
        'description' => 'Providing meals and shelter to the homeless community since 2005.'
    ],
    2 => [
        'name' => 'Community Care',
        'contact_person' => 'James Peterson',
        'description' => 'Supporting low-income families with food and essential resources.'
    ],
    3 => [
        'name' => 'Food Rescue Alliance',
        'contact_person' => 'Emma Thompson',
        'description' => 'Redistributing surplus food to communities in need across the region.'
    ]
];

// Get NGO details based on ID
$ngo = $ngos[$donation['ngo_id']] ?? [
    'name' => 'Our Partner NGO',
    'contact_person' => 'NGO Representative',
    'description' => 'Helping communities in need'
];

// Generate a donation ID
$donation_id = 'DON-' . strtoupper(uniqid());
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Donation Confirmation | FoodBridge</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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
            background-color: #f8fafc;
        }

        .confirmation-container {
            max-width: 800px;
            margin: 100px auto 50px;
            background: white;
            border-radius: 20px;
            box-shadow: var(--shadow);
            overflow: hidden;
        }

        .confirmation-header {
            background: var(--gradient);
            color: white;
            padding: 50px 30px;
            text-align: center;
            position: relative;
        }

        .confirmation-icon {
            font-size: 5rem;
            margin-bottom: 20px;
            animation: scaleIn 0.6s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }

        .confirmation-title {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 15px;
        }

        .confirmation-subtitle {
            font-size: 1.2rem;
            opacity: 0.9;
            max-width: 600px;
            margin: 0 auto;
        }

        .confirmation-body {
            padding: 40px;
        }

        .donation-details {
            background: var(--primary-light);
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 40px;
        }

        .detail-row {
            display: flex;
            border-bottom: 1px solid rgba(0, 200, 151, 0.2);
            padding: 15px 0;
        }

        .detail-row:last-child {
            border-bottom: none;
        }

        .detail-label {
            flex: 0 0 40%;
            font-weight: 600;
            color: var(--primary-dark);
        }

        .detail-value {
            flex: 1;
            color: var(--dark);
        }

        .ngo-card {
            border-radius: 15px;
            overflow: hidden;
            box-shadow: var(--shadow);
            margin-bottom: 30px;
            background: white;
        }

        .ngo-card-header {
            background: var(--primary);
            color: white;
            padding: 20px;
            text-align: center;
        }

        .ngo-card-body {
            padding: 25px;
            display: flex;
            align-items: center;
        }

        .ngo-logo {
            width: 100px;
            height: 100px;
            background: var(--primary-light);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            color: var(--primary);
            margin-right: 25px;
            flex-shrink: 0;
        }

        .ngo-info h3 {
            color: var(--primary);
            margin-bottom: 10px;
        }

        .cta-buttons {
            display: flex;
            gap: 20px;
            justify-content: center;
            margin-top: 30px;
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

        .impact-section {
            background: linear-gradient(rgba(0, 120, 94, 0.95), rgba(0, 120, 94, 0.95)), 
                        url('https://images.unsplash.com/photo-1543351611-58f69d7c1781?ixlib=rb-1.2.1&auto=format&fit=crop&w=1350&q=80');
            background-size: cover;
            background-position: center;
            color: white;
            padding: 50px 0;
            text-align: center;
            margin-top: 50px;
        }

        .impact-title {
            font-size: 2rem;
            margin-bottom: 30px;
            text-shadow: 0 2px 4px rgba(0,0,0,0.5);
        }

        .impact-stats {
            display: flex;
            justify-content: center;
            flex-wrap: wrap;
            gap: 30px;
            max-width: 800px;
            margin: 0 auto;
        }

        .stat-item {
            background: rgba(255, 255, 255, 0.25);
            border-radius: 15px;
            padding: 25px;
            min-width: 180px;
            backdrop-filter: blur(5px);
            transition: var(--transition);
        }

        .stat-item:hover {
            transform: translateY(-5px);
            background: rgba(255, 255, 255, 0.35);
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 10px;
            color: #fff;
            text-shadow: 0 2px 4px rgba(0,0,0,0.5);
        }

        .stat-label {
            font-size: 1.1rem;
            color: #fff;
            font-weight: 600;
            text-shadow: 0 1px 3px rgba(0,0,0,0.5);
        }

        .footer {
            background: var(--dark);
            color: white;
            padding: 50px 0 20px;
            text-align: center;
        }

        .footer-logo {
            font-size: 1.8rem;
            font-weight: 800;
            color: white;
            margin-bottom: 20px;
            display: inline-block;
        }

        .footer p {
            color: rgba(255, 255, 255, 0.7);
            max-width: 600px;
            margin: 0 auto 25px;
        }

        .social-links {
            display: flex;
            justify-content: center;
            gap: 15px;
            margin-bottom: 30px;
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

        .copyright {
            color: rgba(255, 255, 255, 0.5);
            padding-top: 20px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            margin-top: 20px;
        }

        /* Animations */
        @keyframes scaleIn {
            0% { transform: scale(0.5); opacity: 0; }
            100% { transform: scale(1); opacity: 1; }
        }

        @keyframes fadeIn {
            0% { opacity: 0; transform: translateY(20px); }
            100% { opacity: 1; transform: translateY(0); }
        }

        .fade-in {
            animation: fadeIn 0.8s ease-out;
        }

        @media (max-width: 768px) {
            .confirmation-container {
                margin: 70px 15px 30px;
            }
            
            .confirmation-header {
                padding: 30px 20px;
            }
            
            .confirmation-title {
                font-size: 2rem;
            }
            
            .confirmation-body {
                padding: 25px;
            }
            
            .detail-row {
                flex-direction: column;
            }
            
            .detail-label {
                margin-bottom: 5px;
            }
            
            .ngo-card-body {
                flex-direction: column;
                text-align: center;
            }
            
            .ngo-logo {
                margin: 0 auto 20px;
            }
            
            .cta-buttons {
                flex-direction: column;
                gap: 15px;
            }
        }
    </style>
</head>
<body>
    <!-- Confirmation Section -->
    <div class="confirmation-container">
        <div class="confirmation-header">
            <div class="confirmation-icon">
                <i class="fas fa-check-circle"></i>
            </div>
            <h1 class="confirmation-title">Donation Confirmed!</h1>
            <p class="confirmation-subtitle">Thank you for your generous support. Your donation is now processing and will make a real difference.</p>
        </div>
        
        <div class="confirmation-body">
            <div class="donation-details fade-in">
                <h2 class="text-center mb-4" style="color: var(--primary);">Donation Summary</h2>
                
                <div class="detail-row">
                    <div class="detail-label">Donation ID</div>
                    <div class="detail-value"><?= $donation_id ?></div>
                </div>
                
                <div class="detail-row">
                    <div class="detail-label">Organization</div>
                    <div class="detail-value"><?= $ngo['name'] ?></div>
                </div>
                
                <div class="detail-row">
                    <div class="detail-label">Donor Name</div>
                    <div class="detail-value"><?= htmlspecialchars($donation['name']) ?></div>
                </div>
                
                <div class="detail-row">
                    <div class="detail-label">Donation Amount</div>
                    <div class="detail-value">$<?= number_format($donation['amount'], 2) ?></div>
                </div>
                
                <div class="detail-row">
                    <div class="detail-label">Payment Method</div>
                    <div class="detail-value">
                        <?= 
                            $donation['payment_method'] === 'credit_card' ? 'Credit Card' : 
                            ($donation['payment_method'] === 'paypal' ? 'PayPal' : 'Bank Transfer')
                        ?>
                    </div>
                </div>
                
                <div class="detail-row">
                    <div class="detail-label">Date & Time</div>
                    <div class="detail-value"><?= date('F j, Y \a\t g:i A') ?></div>
                </div>
                
                <?php if (!empty($donation['message'])): ?>
                <div class="detail-row">
                    <div class="detail-label">Your Message</div>
                    <div class="detail-value"><?= htmlspecialchars($donation['message']) ?></div>
                </div>
                <?php endif; ?>
            </div>
            
            <div class="ngo-card fade-in">
                <div class="ngo-card-header">
                    <h3>Your Donation Supports</h3>
                </div>
                <div class="ngo-card-body">
                    <div class="ngo-logo">
                        <i class="fas fa-hands-helping"></i>
                    </div>
                    <div class="ngo-info">
                        <h3><?= $ngo['name'] ?></h3>
                        <p><?= $ngo['description'] ?></p>
                        <p><strong>Contact:</strong> <?= $ngo['contact_person'] ?></p>
                    </div>
                </div>
            </div>
            
            <div class="cta-buttons fade-in">
                <a href="home.php" class="btn btn-outline-primary">Return to Home</a>
                <a href="veiw ngo list.php" class="btn btn-primary">Support Another NGO</a>
            </div>
        </div>
    </div>
    
    <!-- Impact Section -->
    <div class="impact-section fade-in">
        <h2 class="impact-title">Your Impact Through FoodBridge</h2>
        <div class="impact-stats">
            <div class="stat-item">
                <div class="stat-number">1,250+</div>
                <div class="stat-label">Meals Saved</div>
            </div>
            <div class="stat-item">
                <div class="stat-number">24+</div>
                <div class="stat-label">Partner Restaurants</div>
            </div>
            <div class="stat-item">
                <div class="stat-number">8+</div>
                <div class="stat-label">Partner NGOs</div>
            </div>
            <div class="stat-item">
                <div class="stat-number">625+</div>
                <div class="stat-label">CO₂ lbs Reduced</div>
            </div>
        </div>
    </div>
    
    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <a href="#" class="footer-logo">FoodBridge</a>
            <p>Connecting surplus food with hunger since 2020. Our mission is to eliminate food waste and hunger through innovative solutions.</p>
            
            <div class="social-links">
                <a href="#" class="social-link"><i class="fab fa-facebook-f"></i></a>
                <a href="#" class="social-link"><i class="fab fa-twitter"></i></a>
                <a href="#" class="social-link"><i class="fab fa-instagram"></i></a>
                <a href="#" class="social-link"><i class="fab fa-linkedin-in"></i></a>
            </div>
            
            <div class="copyright">
                &copy; <?= date('Y') ?> FoodBridge - University Final Year Project (Feb-Jun 2025). All rights reserved.
            </div>
        </div>
    </footer>
    
    <script>
        // Add animations when page loads
        document.addEventListener('DOMContentLoaded', function() {
            // Add delay to animations
            const fadeElements = document.querySelectorAll('.fade-in');
            fadeElements.forEach((el, index) => {
                el.style.animationDelay = `${index * 0.2}s`;
            });
        });
    </script>
</body>
</html>