<?php
// Database Configuration
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "foodbridge";

// Initialize variables
$restaurants = [];
$ngos = [];
$db_connected = false;
$reservation_success = false;
$reservation_error = false;

// Process reservation form if submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reservation'])) {
    try {
        // Create connection
        $conn = new mysqli($servername, $username, $password, $dbname);
        
        // Check connection
        if ($conn->connect_error) {
            throw new Exception("Connection failed: " . $conn->connect_error);
        }
        
        $db_connected = true;

        // Prepare and bind
        $stmt = $conn->prepare("INSERT INTO reservations (restaurant_id, customer_name, phone, reservation_date, reservation_time, guests, special_requests) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("issssis", $restaurant_id, $customer_name, $phone, $date, $time, $guests, $special_requests);
        
        // Set parameters and execute
        $restaurant_id = $_POST['restaurant_id'];
        $customer_name = $_POST['customer_name'];
        $phone = $_POST['phone'];
        $date = $_POST['date'];
        $time = $_POST['time'];
        $guests = $_POST['guests'];
        $special_requests = $_POST['special_requests'] ?? '';
        
        if ($stmt->execute()) {
            $reservation_success = true;
        } else {
            $reservation_error = true;
        }
        
        $stmt->close();
        $conn->close();
        
    } catch (Exception $e) {
        $reservation_error = true;
    }
}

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

    // Fetch NGOs from Database
    $ngo_result = $conn->query("SELECT * FROM ngos");
    if ($ngo_result->num_rows > 0) {
        while($row = $ngo_result->fetch_assoc()) {
            $ngos[] = $row;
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
        ]
    ];

    $ngos = [
        [
            'id' => 1,
            'name' => 'Hope for All',
            'contact_person' => 'Sarah Williams',
            'ngo_type' => 'Homeless Shelters',
            'images' => '[]',
            'description' => 'Providing meals and shelter to the homeless community since 2005.',
            'achievements' => 'Over 1 million meals served annually',
            'contact' => '0300-1234567',
            'email' => 'hope@example.com',
            'people_served' => '15,000+',
            'founded' => '2005',
            'locations' => '5 cities across Pakistan'
        ],
        [
            'id' => 2,
            'name' => 'Community Care',
            'contact_person' => 'James Peterson',
            'ngo_type' => 'Low-income Families',
            'images' => '[]',
            'description' => 'Supporting low-income families with food and essential resources.',
            'achievements' => 'Distributed over 500,000 food packages',
            'contact' => '0300-5678910',
            'email' => 'community@example.com',
            'people_served' => '25,000+',
            'founded' => '2010',
            'locations' => 'Nationwide'
        ],
        [
            'id' => 3,
            'name' => 'Food Rescue Alliance',
            'contact_person' => 'Emma Thompson',
            'ngo_type' => 'Food Redistribution',
            'images' => '[]',
            'description' => 'Redistributing surplus food to communities in need across the region.',
            'achievements' => 'Saved 2 million pounds of food from waste',
            'contact' => '0300-2468101',
            'email' => 'rescue@example.com',
            'people_served' => '100,000+',
            'founded' => '2015',
            'locations' => 'Major cities in Punjab and Sindh'
        ]
    ];
}

// Calculate impact statistics
$mealsSaved = 1250;
$partnerRestaurants = count($restaurants);
$partnerNGOs = count($ngos);
$co2Reduced = $mealsSaved * 0.5; // Simple approximation (0.5kg CO2 per meal)

// Close connection if it was opened
if ($db_connected) {
    $conn->close();
}

// Define static gallery and menu data for each restaurant (will always show)
$restaurantGalleries = [
    [
        'https://images.unsplash.com/photo-1544025162-d76694265947?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=500&q=80',
        'https://images.unsplash.com/photo-1559847844-5315695dadae?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=500&q=80',
        'https://images.unsplash.com/photo-1571115177098-24ec42ed204d?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=500&q=80'
    ],
    [
        'https://images.unsplash.com/photo-1550966871-3ed3cdb5ed0c?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=500&q=80',
        'https://images.unsplash.com/photo-1517248135467-4c7edcad34c4?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=500&q=80',
        'https://images.unsplash.com/photo-1554679665-f5537f187268?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=500&q=80'
    ],
    [
        'https://images.unsplash.com/photo-1552566626-52f8b828add9?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=500&q=80',
        'https://images.unsplash.com/photo-1586999768265-24af89630739?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=500&q=80',
        'https://images.unsplash.com/photo-1592861956120-e524fc739696?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=500&q=80'
    ]
];

$restaurantMenus = [
    [
        ['name' => 'Signature Dish', 'description' => 'Our chef\'s special creation with local ingredients', 'price' => 'PKR 1,200'],
        ['name' => 'Vegetarian Platter', 'description' => 'Seasonal vegetables with house-made sauces', 'price' => 'PKR 950'],
        ['name' => 'Dessert Special', 'description' => 'Homemade traditional dessert', 'price' => 'PKR 600']
    ],
    [
        ['name' => 'Seafood Platter', 'description' => 'Fresh catch of the day with Mediterranean spices', 'price' => 'PKR 1,500'],
        ['name' => 'Lamb Tagine', 'description' => 'Slow-cooked lamb with apricots and almonds', 'price' => 'PKR 1,350'],
        ['name' => 'Baklava', 'description' => 'Traditional pastry with honey and nuts', 'price' => 'PKR 450']
    ],
    [
        ['name' => 'Sushi Deluxe', 'description' => 'Assorted fresh sushi and sashimi', 'price' => 'PKR 1,800'],
        ['name' => 'Thai Green Curry', 'description' => 'Authentic Thai curry with choice of protein', 'price' => 'PKR 1,100'],
        ['name' => 'Dim Sum Platter', 'description' => 'Selection of steamed dumplings', 'price' => 'PKR 850']
    ]
];

// Define static gallery and projects data for each NGO
$ngoGalleries = [
    [
        'https://images.unsplash.com/photo-1523240795612-9a054b0db644?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=500&q=80',
        'https://images.unsplash.com/photo-1523050854058-8df90110c9f1?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=500&q=80',
        'https://images.unsplash.com/photo-1521791055366-0d553872125f?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=500&q=80'
    ],
    [
        'https://images.unsplash.com/photo-1543269865-cbf427effbad?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=500&q=80',
        'https://images.unsplash.com/photo-1507679799987-c73779587ccf?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=500&q=80',
        'https://images.unsplash.com/photo-1516321318423-f06f85e504b3?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=500&q=80'
    ],
    [
        'https://images.unsplash.com/photo-1470229722913-7c0e2dbbafd3?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=500&q=80',
        'https://images.unsplash.com/photo-1455849318743-b2233052fcff?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=500&q=80',
        'https://images.unsplash.com/photo-1469571486292-0ba58a3f068b?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=500&q=80'
    ]
];

$ngoProjects = [
    [
        ['name' => 'Food Distribution Program', 'description' => 'Daily meals for underprivileged communities'],
        ['name' => 'Shelter Support', 'description' => 'Providing safe accommodation for homeless individuals'],
        ['name' => 'Winter Relief Campaign', 'description' => 'Distributing warm clothing and blankets']
    ],
    [
        ['name' => 'Family Support Initiative', 'description' => 'Monthly food packages for low-income families'],
        ['name' => 'Education Sponsorship', 'description' => 'Supporting children\'s education expenses'],
        ['name' => 'Healthcare Access Program', 'description' => 'Providing medical checkups and medicines']
    ],
    [
        ['name' => 'Food Rescue Network', 'description' => 'Collecting surplus food from businesses'],
        ['name' => 'Community Kitchen', 'description' => 'Training programs for sustainable food practices'],
        ['name' => 'Farm-to-Table Initiative', 'description' => 'Connecting local farmers with communities in need']
    ]
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FoodBridge | Connecting Surplus Food with Those in Need</title>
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
            background-color:red;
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

        /* Hero Section */
        .hero {
            background: linear-gradient(rgba(0, 0, 0, 0.6), rgba(0, 0, 0, 0.6)), url('https://images.unsplash.com/photo-1504674900247-0877df9cc836?ixlib=rb-1.2.1&auto=format&fit=crop&w=1350&q=80');
            background-size: cover;
            background-position: center;
            color: white;
            text-align: center;
            padding: 150px 20px;
            margin-top: 70px;
        }

        .hero-content {
            max-width: 800px;
            margin: 0 auto;
        }

        .hero h2 {
            font-size: 2.8rem;
            margin-bottom: 20px;
            font-weight: 700;
            text-shadow: 0 2px 4px rgba(0,0,0,0.5);
        }

        .hero p {
            font-size: 1.3rem;
            margin-bottom: 30px;
            opacity: 0.9;
        }

        .hero-btns {
            background-color:;
            display: flex;
            justify-content: center;
            gap: 20px;
            margin-top: 30px;
        }

        .hero-btns .btn {
            padding: 12px 30px;
            font-size: 1.1rem;
            font-weight: 600;
            border-radius: 50px;
        }

        /* Video Section */
        .video-section {
            padding: 80px 0;
            background: white;
            text-align: center;
        }

        .section-title {
            text-align: center;
            margin-bottom: 50px;
            font-size: 2.2rem;
            color: var(--primary);
            position: relative;
        }

        .section-title:after {
            content: '';
            display: block;
            width: 80px;
            height: 4px;
            background: var(--secondary);
            margin: 15px auto;
            border-radius: 2px;
        }

        .video-container {
            max-width: 800px;
            margin: 0 auto;
            box-shadow: 0 5px 25px rgba(0, 0, 0, 0.15);
            border-radius: 15px;
            overflow: hidden;
        }

        .video-container video {
            width: 100%;
            display: block;
        }

        /* Process Section */
        .process {
            padding: 80px 0;
            background-color: #f8fafc;
        }

        .process-steps {
            display: flex;
            justify-content: space-between;
            flex-wrap: wrap;
            margin-top: 50px;
        }

        .step {
            flex: 0 0 calc(25% - 30px);
            text-align: center;
            padding: 30px 20px;
            background: white;
            border-radius: 15px;
            box-shadow: var(--shadow);
            transition: var(--transition);
            margin-bottom: 30px;
        }

        .step:hover {
            transform: translateY(-10px);
            box-shadow: var(--shadow-hover);
        }

        .step-icon {
            width: 70px;
            height: 70px;
            background: var(--primary-light);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            font-size: 1.8rem;
            color: var(--primary);
        }

        .step h3 {
            margin-bottom: 15px;
            color: var(--primary);
        }

        .step p {
            color: var(--dark-alt);
        }

        /* Impact Section */
        .impact {
            padding: 80px 0;
            background: linear-gradient(rgba(0, 120, 94, 0.95), rgba(0, 120, 94, 0.95)), 
                        url('https://images.unsplash.com/photo-1543351611-58f69d7c1781?ixlib=rb-1.2.1&auto=format&fit=crop&w=1350&q=80');
            background-size: cover;
            background-position: center;
            color: white;
            text-align: center;
        }

        .impact-stats {
            display: flex;
            justify-content: space-around;
            flex-wrap: wrap;
            margin-top: 50px;
        }

        .stat-item {
            flex: 0 0 calc(25% - 30px);
            padding: 30px;
            margin-bottom: 30px;
            background: rgba(255, 255, 255, 0.25);
            border-radius: 15px;
            backdrop-filter: blur(5px);
            transition: var(--transition);
        }

        .stat-item:hover {
            transform: translateY(-5px);
            background: rgba(255, 255, 255, 0.35);
        }

        .stat-number {
            font-size: 3rem;
            font-weight: 700;
            margin-bottom: 10px;
            color: #fff;
            text-shadow: 0 2px 4px rgba(0,0,0,0.5);
        }

        .stat-label {
            font-size: 1.2rem;
            color: #fff;
            font-weight: 600;
            text-shadow: 0 1px 3px rgba(0,0,0,0.5);
        }

        /* CTA Section */
        .cta {
            padding: 80px 0;
            background: white;
            text-align: center;
        }

        .cta-content {
            max-width: 800px;
            margin: 0 auto;
            background: var(--primary-light);
            padding: 50px;
            border-radius: 20px;
        }

        .cta h2 {
            margin-bottom: 20px;
            color: var(--primary);
            font-size: 2.2rem;
        }

        .cta p {
            margin-bottom: 30px;
            font-size: 1.1rem;
            color: var(--dark-alt);
        }

        /* Partner Cards Section */
        .partner-cards {
            padding: 100px 0;
            background: #f8fafc;
        }
        
        .card-section-title {
            position: relative;
            text-align: center;
            margin-bottom: 50px;
            padding-bottom: 15px;
        }
        
        .card-section-title h2 {
            display: inline-block;
            background: linear-gradient(45deg, #00C897, #FF6B6B);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            position: relative;
            padding-bottom: 15px;
            font-size: 2.2rem;
            font-weight: 700;
        }
        
        .card-section-title h2::after {
            content: '';
            position: absolute;
            width: 80px;
            height: 4px;
            background: linear-gradient(135deg, #00C897, #FF6B6B);
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            border-radius: 2px;
        }
        
        .partner-card {
            border: none;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.08);
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.1);
            height: 100%;
            margin-bottom: 30px;
            background: white;
        }
        
        .partner-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.12);
        }
        
        .card-img-container {
            height: 200px;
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
        
        .partner-card:hover .card-img-container img {
            transform: scale(1.05);
        }
        
        .card-body {
            padding: 25px;
        }
        
        .card-title {
            font-weight: 700;
            color: #2D3748;
            margin-bottom: 15px;
            font-size: 1.3rem;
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
        
        .badge {
            padding: 6px 12px;
            border-radius: 50px;
            font-weight: 600;
            font-size: 0.8rem;
            margin-top: 5px;
        }
        
        .restaurant-badge {
            background: rgba(0, 200, 151, 0.1);
            color: #00C897;
        }
        
        .ngo-badge {
            background: rgba(255, 107, 107, 0.1);
            color: #FF6B6B;
        }
        
        .view-all-btn {
            display: block;
            margin: 40px auto 0;
            max-width: 200px;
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

        .menu-items, .ngo-projects {
            margin: 20px 0;
        }

        .menu-item, .project-item {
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

        .booking-form, .donation-form {
            background: #f9f9f9;
            padding: 20px;
            border-radius: 8px;
            margin-top: 20px;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }

        .form-group input, .form-group select, .form-group textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
        }

        .btn-submit {
            background: var(--primary);
            width: 100%;
            padding: 12px;
            font-size: 1rem;
        }

        .btn-submit:hover {
            background: var(--primary-dark);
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

        /* Animations */
        @keyframes float {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-15px); }
        }

        .floating {
            animation: float 6s ease-in-out infinite;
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

        /* Responsive Adjustments */
        @media (max-width: 992px) {
            .step {
                flex: 0 0 calc(50% - 30px);
            }
            
            .stat-item {
                flex: 0 0 calc(50% - 30px);
            }
            
            .modal-specs {
                grid-template-columns: 1fr;
            }
            
            .hero {
                padding: 120px 20px;
            }
            
            .hero h2 {
                font-size: 2.3rem;
            }
        }
        
        @media (max-width: 768px) {
            .step {
                flex: 0 0 100%;
            }
            
            .stat-item {
                flex: 0 0 100%;
            }
            
            .hero {
                padding: 100px 20px;
            }
            
            .hero h2 {
                font-size: 2rem;
            }
            
            .hero p {
                font-size: 1.1rem;
            }
            
            .hero-btns {
                flex-direction: column;
                gap: 15px;
            }
            
            .cta-content {
                padding: 30px;
            }
            
            .gallery {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        
        /* Toast Notification */
        .toast-container {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 1050;
            max-width: 350px;
        }
        
        .toast {
            background-color: #fff;
            border-left: 4px solid;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            border-radius: 4px;
            overflow: hidden;
            display: flex;
            align-items: center;
            padding: 15px;
            animation: slideIn 0.3s, fadeOut 0.5s 4.5s;
        }
        
        .toast-success {
            border-color: var(--primary);
        }
        
        .toast-error {
            border-color: var(--secondary);
        }
        
        .toast-icon {
            font-size: 1.5rem;
            margin-right: 15px;
        }
        
        .toast-success .toast-icon {
            color: var(--primary);
        }
        
        .toast-error .toast-icon {
            color: var(--secondary);
        }
        
        .toast-content h4 {
            margin-bottom: 5px;
            font-weight: 600;
        }
        
        .toast-content p {
            margin: 0;
            font-size: 0.9rem;
            color: var(--dark-alt);
        }
        
        @keyframes slideIn {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        
        @keyframes fadeOut {
            from { opacity: 1; }
            to { opacity: 0; }
        }
    </style>
</head>
<body data-bs-spy="scroll" data-bs-target=".navbar">
    <!-- Toast Notification -->
    <?php if ($reservation_success): ?>
    <div class="toast-container">
        <div class="toast toast-success">
            <div class="toast-icon">
                <i class="fas fa-check-circle"></i>
            </div>
            <div class="toast-content">
                <h4>Success!</h4>
                <p>Your reservation has been submitted successfully.</p>
            </div>
        </div>
    </div>
    <?php elseif ($reservation_error): ?>
    <div class="toast-container">
        <div class="toast toast-error">
            <div class="toast-icon">
                <i class="fas fa-exclamation-circle"></i>
            </div>
            <div class="toast-content">
                <h4>Error!</h4>
                <p>There was an issue with your reservation. Please try again.</p>
            </div>
        </div>
    </div>
    <?php endif; ?>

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
                        <a class="nav-link active" href="home.php">Home</a>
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

    <!-- Hero Section -->
    <section class="hero">
        <div class="hero-content">
            <h2>Bridging the Gap Between Surplus Food and Hunger</h2>
            <p>FoodBridge connects restaurants with excess food to NGOs serving those in need, reducing food waste while fighting hunger in our communities.</p>
            <div class="hero-btns">
                <a href="#restaurants" class="btn btn-primary">Partner Restaurants</a>
                <a href="#ngos" class="btn btn-light">Partner NGOs</a>
            </div>
             <div class="hero-btns" >
                <a href="#restaurants" class="btn btn-primary" style="background,red" >Wellcome Gc jhnag</a>
                 
            </div>
        </div>
    </section>

    <!-- Video Section -->
    <section id="about" class="video-section">
        <div class="container">
            <h2 class="section-title">Our Mission</h2>
            <div class="video-container" autoplay="on">
                <video controls poster="https://images.unsplash.com/photo-1575936123452-b67c3203c357?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=800&q=80" >
                    <source src="video/1.mp4" type="video/mp4">
                    Your browser does not support the video tag.
                </video>
            </div>
        </div>
    </section>

    <!-- Process Section -->
    <section id="process" class="process">
        <div class="container">
            <h2 class="section-title">How FoodBridge Works</h2>
            <div class="process-steps">
                <div class="step">
                    <div class="step-icon">
                        <i class="fas fa-utensils"></i>
                    </div>
                    <h3>Restaurants Register</h3>
                    <p>Partner restaurants sign up and donate their surplus food availability.</p>
                </div>
                <div class="step">
                    <div class="step-icon">
                        <i class="fas fa-bell"></i>
                    </div>
                    <h3>Notification Sent</h3>
                    <p>Nearby NGOs receive instant donation about available food.</p>
                </div>
                <div class="step">
                    <div class="step-icon">
                        <i class="fas fa-truck"></i>
                    </div>
                    <h3>Food Collected</h3>
                    <p>NGOs arrange for pickup and transportation of the food.</p>
                </div>
                <div class="step">
                    <div class="step-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <h3>Food Distributed</h3>
                    <p>Food reaches those in need through our partner NGOs.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Partner Restaurants Section -->
    <section id="restaurants" class="partner-cards">
        <div class="container">
           <!-- Restaurant Partners Cards -->
           <div class="row">
                <div class="col-12">
                    <div class="card-section-title">
                        <h2>Restaurant Partners</h2>
                    </div>
                </div>
            </div>
            
            <div class="row">
                <?php foreach (array_slice($restaurants, 0, 3) as $index => $restaurant): 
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
                    
                    $cuisineTypes = json_decode($restaurant['cuisine_types'] ?? '[]', true);
                    
                    // Get gallery and menu from static arrays using the current index
                    $galleryImages = $restaurantGalleries[$index] ?? $restaurantGalleries[0];
                    $menuItems = $restaurantMenus[$index] ?? $restaurantMenus[0];
                ?>
                <div class="col-lg-4 col-md-6">
                    <div class="partner-card restaurant-card">
                        <div class="card-img-container">
                            <img src="<?= $photoPath ?>" 
                                 alt="<?= htmlspecialchars($restaurant['name']) ?>"
                                 class="img-fluid">
                        </div>
                        <div class="card-body">
                            <h5 class="card-title"><?= htmlspecialchars($restaurant['name']) ?></h5>
                            <p class="card-text"><strong>Owner:</strong> <?= htmlspecialchars($restaurant['owner_name']) ?></p>
                            <p class="card-text"><strong>Cuisine:</strong> 
                                <?= htmlspecialchars(implode(', ', $cuisineTypes)) ?>
                            </p>
                            
                            <!-- View Details Button -->
                            <button type="button" class="btn btn-primary mt-2" data-bs-toggle="modal" 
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
                                        <?php foreach ($galleryImages as $img): ?>
                                            <img src="<?= $img ?>" alt="<?= htmlspecialchars($restaurant['name']) ?> - Gallery Image">
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                                
                                <div class="menu-items">
                                    <h4><i class="fas fa-utensils"></i> Featured Menu Items</h4>
                                    <?php foreach ($menuItems as $item): ?>
                                        <div class="menu-item">
                                            <div>
                                                <strong><?= htmlspecialchars($item['name']) ?></strong>
                                                <p><?= htmlspecialchars($item['description']) ?></p>
                                            </div>
                                            <span><?= htmlspecialchars($item['price']) ?></span>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <!-- View All Button at the end -->
            <div class="row">
                <div class="col-12 text-center">
                    <a href="veiw resturent list.php" class="btn btn-outline-primary view-all-btn">View All Restaurants</a>
                </div>
            </div>
            
            <!-- NGO Partners Cards -->
            <div id="ngos" class="row mt-5">
                <div class="col-12">
                    <div class="card-section-title">
                        <h2>NGO Partners</h2>
                    </div>
                </div>
            </div>
            
            <div class="row">
                <?php foreach (array_slice($ngos, 0, 3) as $index => $ngo): 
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
                        $photoPath = 'https://images.unsplash.com/photo-1516321318423-f06f85e504b3?ixlib=rb-1.2.1&auto=format&fit=crop&w=500&q=80';
                    }
                    
                    // Get gallery and projects from static arrays using the current index
                    $galleryImages = $ngoGalleries[$index] ?? $ngoGalleries[0];
                    $projects = $ngoProjects[$index] ?? $ngoProjects[0];
                ?>
                <div class="col-lg-4 col-md-6">
                    <div class="partner-card ngo-card">
                        <div class="card-img-container">
                            <img src="<?= $photoPath ?>" 
                                 alt="<?= htmlspecialchars($ngo['name']) ?>"
                                 class="img-fluid">
                        </div>
                        <div class="card-body">
                            <h5 class="card-title"><?= htmlspecialchars($ngo['name']) ?></h5>
                            <p class="card-text"><strong>Contact:</strong> <?= htmlspecialchars($ngo['contact_person']) ?></p>
                            <p class="card-text"><strong>Type:</strong> <?= htmlspecialchars($ngo['ngo_type']) ?></p>
                            
                            <!-- View Details Button -->
                            <button type="button" class="btn btn-primary mt-2" data-bs-toggle="modal" 
                                    data-bs-target="#ngoModal<?= $ngo['id'] ?>">
                                View Details
                            </button>
                        </div>
                    </div>
                </div>

                <!-- NGO Details Modal -->
                <div class="modal fade" id="ngoModal<?= $ngo['id'] ?>" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title"><?= htmlspecialchars($ngo['name']) ?></h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <img src="<?= $photoPath ?>" 
                                             alt="<?= htmlspecialchars($ngo['name']) ?>"
                                             class="img-fluid rounded mb-3">
                                    </div>
                                    <div class="col-md-6">
                                        <h4>Making a Difference in Our Community</h4>
                                        <p class="lead"><?= htmlspecialchars($ngo['description']) ?></p>
                                        
                                        <div class="modal-specs">
                                            <div class="modal-spec-item">
                                                <i class="fas fa-calendar-alt"></i>
                                                <div>
                                                    <strong>Founded</strong>
                                                    <p><?= htmlspecialchars($ngo['founded'] ?? '2010') ?></p>
                                                </div>
                                            </div>
                                            <div class="modal-spec-item">
                                                <i class="fas fa-users"></i>
                                                <div>
                                                    <strong>People Served</strong>
                                                    <p><?= htmlspecialchars($ngo['people_served'] ?? '15,000+') ?></p>
                                                </div>
                                            </div>
                                            <div class="modal-spec-item">
                                                <i class="fas fa-map-marked-alt"></i>
                                                <div>
                                                    <strong>Locations</strong>
                                                    <p><?= htmlspecialchars($ngo['locations'] ?? 'Multiple locations across Pakistan') ?></p>
                                                </div>
                                            </div>
                                            <div class="modal-spec-item">
                                                <i class="fas fa-bullseye"></i>
                                                <div>
                                                    <strong>Focus Areas</strong>
                                                    <p><?= htmlspecialchars($ngo['ngo_type']) ?></p>
                                                </div>
                                            </div>
                                            <div class="modal-spec-item">
                                                <i class="fas fa-phone"></i>
                                                <div>
                                                    <strong>Contact</strong>
                                                    <p><?= htmlspecialchars($ngo['contact']) ?></p>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="gallery-container">
                                    <h4><i class="fas fa-images"></i> Photo Gallery</h4>
                                    <div class="gallery" id="ngo-gallery-<?= $ngo['id'] ?>">
                                        <?php foreach ($galleryImages as $img): ?>
                                            <img src="<?= $img ?>" alt="<?= htmlspecialchars($ngo['name']) ?> - Gallery Image">
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                                
                                <div class="ngo-projects">
                                    <h4><i class="fas fa-tasks"></i> Current Projects</h4>
                                    <?php foreach ($projects as $project): ?>
                                        <div class="project-item">
                                            <div>
                                                <strong><?= htmlspecialchars($project['name']) ?></strong>
                                                <p><?= htmlspecialchars($project['description']) ?></p>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <div class="row">
                <div class="col-12 text-center">
                    <a href="veiw ngo list.php" class="btn btn-outline-primary view-all-btn">View All NGOs</a>
                </div>
            </div>
        </div>
    </section>


    <!-- Impact Section -->
<section id="impact" class="impact">
    <div class="container">
        <h2 class="section-title" style="color: #fff; text-shadow: 0 2px 4px rgba(0,0,0,0.5);">Our Impact</h2>
        <div class="impact-stats">
            <div class="stat-item">
                <div class="stat-number" style="color: #fff; font-weight: 700; text-shadow: 0 2px 4px rgba(0,0,0,0.5);"><?= $mealsSaved ?>+</div>
                <div class="stat-label" style="color: #fff; font-weight: 600; text-shadow: 0 1px 3px rgba(0,0,0,0.5);">Meals Saved</div>
            </div>
            <div class="stat-item">
                <div class="stat-number" style="color: #fff; font-weight: 700; text-shadow: 0 2px 4px rgba(0,0,0,0.5);"><?= $partnerRestaurants ?>+</div>
                <div class="stat-label" style="color: #fff; font-weight: 600; text-shadow: 0 1px 3px rgba(0,0,0,0.5);">Partner Restaurants</div>
            </div>
            <div class="stat-item">
                <div class="stat-number" style="color: #fff; font-weight: 700; text-shadow: 0 2px 4px rgba(0,0,0,0.5);"><?= $partnerNGOs ?>+</div>
                <div class="stat-label" style="color: #fff; font-weight: 600; text-shadow: 0 1px 3px rgba(0,0,0,0.5);">Partner NGOs</div>
            </div>
            <div class="stat-item">
                <div class="stat-number" style="color: #fff; font-weight: 700; text-shadow: 0 2px 4px rgba(0,0,0,0.5);"><?= $co2Reduced ?>K+</div>
                <div class="stat-label" style="color: #fff; font-weight: 600; text-shadow: 0 1px 3px rgba(0,0,0,0.5);">CO₂ lbs Reduced</div>
            </div>
        </div>
    </div>
</section>

    <!-- CTA Section -->
    <section class="cta">
        <div class="container">
            <div class="cta-content">
                <h2>Join the FoodBridge Movement</h2>
                <p>Whether you're a restaurant with surplus food or an NGO serving those in need, we'd love to partner with you to reduce food waste and fight hunger in our communities.</p>
                <a href="signup.php" class="btn btn-primary">Get In Touch</a>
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
                            <li><a href="#home">Home</a></li>
                            <li><a href="#process">Our Process</a></li>
                            <li><a href="#restaurants">Restaurants</a></li>
                            <li><a href="#ngos">NGOs</a></li>
                            <li><a href="#impact">Impact</a></li>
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
                    &copy; <?= date('Y') ?>  Food Bridge - University Final Year Project (Feb-Jun 2025). All rights reserved.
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

        // Smooth scrolling for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                
                document.querySelector(this.getAttribute('href')).scrollIntoView({
                    behavior: 'smooth'
                });
            });
        });

        // Initialize tooltips
        $(function () {
            $('[data-bs-toggle="tooltip"]').tooltip()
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
            
            // Form submission handlers
           $('[id^="reservationForm-"]').on('submit', function(e) {
                e.preventDefault();
                const restaurantName = $(this).closest('.modal').find('.modal-title').text();
                alert(`Thank you! Your reservation at ${restaurantName} has been submitted. We'll contact you shortly to confirm.`);
                $(this).closest('.modal').modal('hide');
            });
            
            $('[id^="donationForm-"]').on('submit', function(e) {
                e.preventDefault();
                const amount = $(this).find('#donationAmount').val();
                const ngoName = $(this).closest('.modal').find('.modal-title').text();
                alert(`Thank you for your donation of PKR ${amount} to ${ngoName}! Your support makes a difference.`);
                $(this).closest('.modal').modal('hide');
            });
            
            // Auto-close toast notifications after 5 seconds
            setTimeout(() => {
                $('.toast-container').fadeOut();
            }, 5000);
        });
    </script>
</body>
</html>