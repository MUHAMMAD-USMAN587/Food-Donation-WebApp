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
$contact_messages = [];
$selected_message = null;
$message_replies = [];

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
        $stmt = $conn->prepare("UPDATE ngos SET approved=1, status='Active' WHERE id = ?");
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
    
    // Handle contact message deletion - FIXED FOREIGN KEY CONSTRAINT ISSUE
    if (isset($_GET['delete_message'])) {
        $id = intval($_GET['delete_message']);
        
        // Start transaction to ensure data consistency
        $conn->begin_transaction();
        
        try {
            // First delete all replies associated with the message
            $deleteReplies = $conn->prepare("DELETE FROM message_replies WHERE message_id = ?");
            $deleteReplies->bind_param("i", $id);
            $deleteReplies->execute();
            $deleteReplies->close();
            
            // Then delete the message itself
            $stmt = $conn->prepare("DELETE FROM contact_messages WHERE id = ?");
            $stmt->bind_param("i", $id);
            
            if ($stmt->execute()) {
                $conn->commit(); // Commit the transaction if both operations succeed
                $success = "Message and its replies deleted successfully!";
            } else {
                $conn->rollback(); // Rollback if message deletion fails
                $errors[] = "Error deleting message: " . $stmt->error;
            }
            $stmt->close();
        } catch (Exception $e) {
            $conn->rollback(); // Rollback if any error occurs
            $errors[] = "Error deleting message: " . $e->getMessage();
        }
    }
    
    // Handle view message request
    if (isset($_GET['view_message'])) {
        $id = intval($_GET['view_message']);
        $stmt = $conn->prepare("SELECT * FROM contact_messages WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $selected_message = $result->fetch_assoc();
            
            // Mark message as read
            $update_stmt = $conn->prepare("UPDATE contact_messages SET status = 'read' WHERE id = ?");
            $update_stmt->bind_param("i", $id);
            $update_stmt->execute();
            $update_stmt->close();
            
            // Get replies for this message
            $reply_stmt = $conn->prepare("SELECT * FROM message_replies WHERE message_id = ? ORDER BY created_at DESC");
            $reply_stmt->bind_param("i", $id);
            $reply_stmt->execute();
            $reply_result = $reply_stmt->get_result();
            
            while ($reply = $reply_result->fetch_assoc()) {
                $message_replies[] = $reply;
            }
            $reply_stmt->close();
        }
        $stmt->close();
    }
}

// Handle reply submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reply_message'])) {
    $message_id = intval($_POST['message_id']);
    $reply_content = trim($_POST['reply_content']);
    
    // Get original message details
    $stmt = $conn->prepare("SELECT * FROM contact_messages WHERE id = ?");
    $stmt->bind_param("i", $message_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $message = $result->fetch_assoc();
        
        // Validate reply content
        if (empty($reply_content)) {
            $errors[] = "Reply content cannot be empty";
        } else {
            // Save reply to database
            $insert_stmt = $conn->prepare("INSERT INTO message_replies (message_id, admin_id, content) VALUES (?, 1, ?)");
            $insert_stmt->bind_param("is", $message_id, $reply_content);
            
            if ($insert_stmt->execute()) {
                // Update message status to replied
                $update_stmt = $conn->prepare("UPDATE contact_messages SET status = 'replied' WHERE id = ?");
                $update_stmt->bind_param("i", $message_id);
                $update_stmt->execute();
                $update_stmt->close();
                
                $success = "Reply sent successfully!";
                
                // Refresh the message view
                header("Location: admindashboard.php?view_message=" . $message_id);
                exit();
            } else {
                $errors[] = "Error saving reply: " . $insert_stmt->error;
            }
            $insert_stmt->close();
        }
    } else {
        $errors[] = "Message not found";
    }
    $stmt->close();
}

// Get statistics
$stats = [
    'admins' => getCount($conn, 'admins'),
    'restaurants' => getCount($conn, 'restaurants', "approved=1"),
    'ngos' => getCount($conn, 'ngos', "approved=1"),
    'donations' => getCount($conn, 'donations'),
    'pending_requests' => getCount($conn, 'restaurants', "approved=0") + getCount($conn, 'ngos', "approved=0"),
    'pending_donations' => getCount($conn, 'donations', "status='Pending'")
];

// Get pending requests
$pending_restaurants = [];
$pending_ngos = [];

// Only show pending requests added by users (not admins)
$restaurantQuery = "SELECT id, name, email, created_at, added_by FROM restaurants WHERE approved=0 AND added_by='user' ORDER BY created_at DESC";
if ($result = $conn->query($restaurantQuery)) {
    while ($row = $result->fetch_assoc()) {
        $pending_restaurants[] = $row;
    }
    $result->free();
}

// Fixed: Show only pending NGOs added by users
$ngoQuery = "SELECT id, name, email, created_at, added_by FROM ngos WHERE approved=0 AND added_by='user' ORDER BY created_at DESC";
if ($result = $conn->query($ngoQuery)) {
    while ($row = $result->fetch_assoc()) {
        $pending_ngos[] = $row;
    }
    $result->free();
}

// Get emergency requests with NGO names AND RESTAURANT INFORMATION
$emergency_requests = [];
$emergencyQuery = "SELECT er.id, er.ngo_id, er.restaurant_id, er.details, er.status, er.created_at, 
                   n.name AS ngo_name, r.name AS restaurant_name 
                   FROM emergency_requests er 
                   JOIN ngos n ON er.ngo_id = n.id 
                   LEFT JOIN restaurants r ON er.restaurant_id = r.id 
                   ORDER BY er.created_at DESC 
                   LIMIT 5";

if ($result = $conn->query($emergencyQuery)) {
    while ($row = $result->fetch_assoc()) {
        $emergency_requests[] = $row;
    }
    $result->free();
}

// Get contact messages
$contactQuery = "SELECT id, name, email, subject, message, created_at, status 
                 FROM contact_messages 
                 ORDER BY created_at DESC 
                 LIMIT 5";
                 
if ($result = $conn->query($contactQuery)) {
    while ($row = $result->fetch_assoc()) {
        $contact_messages[] = $row;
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

$restaurantQuery = "SELECT name, created_at, approved, added_by FROM restaurants ORDER BY created_at DESC LIMIT 5";
if ($result = $conn->query($restaurantQuery)) {
    while ($row = $result->fetch_assoc()) {
        $status = $row['approved'] ? 'Approved' : ($row['added_by'] === 'admin' ? 'Auto-Approved' : 'Pending');
        $status_class = $row['approved'] ? 'success' : ($row['added_by'] === 'admin' ? 'info' : 'warning');
        
        $recent_activities[] = [
            'date' => date('Y-m-d H:i', strtotime($row['created_at'])),
            'type' => 'Restaurant Added',
            'details' => $row['name'] . ' - ' . $status,
            'user' => ucfirst($row['added_by']),
            'status' => $status,
            'status_class' => $status_class
        ];
    }
    $result->free();
}

$ngoQuery = "SELECT name, created_at, approved, added_by FROM ngos ORDER BY created_at DESC LIMIT 5";
if ($result = $conn->query($ngoQuery)) {
    while ($row = $result->fetch_assoc()) {
        $status = $row['approved'] ? 'Approved' : ($row['added_by'] === 'admin' ? 'Auto-Approved' : 'Pending');
        $status_class = $row['approved'] ? 'success' : ($row['added_by'] === 'admin' ? 'info' : 'warning');
        
        $recent_activities[] = [
            'date' => date('Y-m-d H:i', strtotime($row['created_at'])),
            'type' => 'NGO Added',
            'details' => $row['name'] . ' - ' . $status,
            'user' => ucfirst($row['added_by']),
            'status' => $status,
            'status_class' => $status_class
        ];
    }
    $result->free();
}

// Sort and limit activities
usort($recent_activities, function($a, $b) {
    return strtotime($b['date']) - strtotime($a['date']);
});
$recent_activities = array_slice($recent_activities, 0, 5);

$conn->close();

// Function to get badge class for emergency status
function getStatusClass($status) {
    $status = strtolower($status);
    if ($status == 'pending') {
        return 'warning';
    } elseif ($status == 'resolved') {
        return 'success';
    } elseif ($status == 'cancelled') {
        return 'danger';
    } else {
        return 'primary';
    }
}

// Function to get badge class for message status
function getMessageStatusClass($status) {
    $status = strtolower($status);
    if ($status == 'new') {
        return 'primary';
    } elseif ($status == 'read') {
        return 'info';
    } elseif ($status == 'replied') {
        return 'success';
    } elseif ($status == 'archived') {
        return 'secondary';
    } else {
        return 'light';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - FoodShare</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        :root {
            --primary: #4361ee;
            --success: #06d6a0;
            --warning: #ffd166;
            --danger: #ef476f;
            --info: #118ab2;
            --dark: #212529;
            --light: #f8f9fa;
            --sidebar-bg: #1e2a4a;
            --sidebar-header-bg: #0f1a35;
            --emergency: #d90429;
            --contact: #7209b7;
        }
        
        body {
            background-color: #f5f7fb;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            padding-top: 20px;
        }
        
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
        
        .stat-card {
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            color: white;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            transition: transform 0.3s;
            border: none;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-card.total { background: linear-gradient(135deg, #4361ee, #3a0ca3); }
        .stat-card.admin { background: linear-gradient(135deg, #06d6a0, #048a81); }
        .stat-card.restaurants { background: linear-gradient(135deg, #ffd166, #f8961e); }
        .stat-card.ngos { background: linear-gradient(135deg, #ef476f, #d90429); }
        .stat-card.pending { background: linear-gradient(135deg, #7209b7, #560bad); }
        .stat-card.emergency { background: linear-gradient(135deg, #d90429, #9d0208); }
        .stat-card.contact { background: linear-gradient(135deg, #7209b7, #480ca8); }
        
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
        
        .badge-auto-approved {
            background-color: var(--info);
            color: white;
        }
        
        .badge-assigned {
            background-color: var(--primary);
            color: white;
        }
        
        .badge-completed {
            background-color: var(--success);
            color: white;
        }
        
        .badge-scheduled {
            background-color: #5e72e4;
            color: white;
        }
        
        .badge-cancelled {
            background-color: var(--danger);
            color: white;
        }
        
        .badge-emergency {
            background-color: var(--emergency);
            color: white;
        }
        
        .badge-new {
            background-color: var(--primary);
            color: white;
        }
        
        .badge-read {
            background-color: var(--info);
            color: white;
        }
        
        .badge-replied {
            background-color: var(--success);
            color: white;
        }
        
        .badge-archived {
            background-color: #6c757d;
            color: white;
        }
        
        .btn-action {
            padding: 6px 12px;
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
            background: var(--primary);
            border-radius: 2px;
        }
        
        .btn-primary {
            background: var(--primary);
            border-color: var(--primary);
            border-radius: 8px;
            padding: 10px 20px;
            font-weight: 500;
        }
        
        .btn-primary:hover {
            background: #3a56e4;
            border-color: #3a56e4;
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(67, 97, 238, 0.3);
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
        }
        
        .modal-footer {
            border-top: 1px solid #eaeaea;
            padding: 20px;
        }
        
        .search-container {
            background: white;
            border-radius: 10px;
            padding: 15px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.05);
        }
        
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
        
        .alert {
            border-radius: 10px;
            padding: 15px 20px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.05);
        }
        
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
        
        .message-content {
            max-height: 100px;
            overflow: hidden;
            text-overflow: ellipsis;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
        }
        
        .contact-card .card-header {
            background: linear-gradient(135deg, #7209b7, #480ca8);
            color: white;
        }
        
        .message-details {
            background-color: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
        }
        
        .message-header {
            border-bottom: 1px solid #dee2e6;
            padding-bottom: 15px;
            margin-bottom: 15px;
        }
        
        .reply-container {
            background-color: #e9ecef;
            border-radius: 10px;
            padding: 15px;
            margin-top: 20px;
        }
        
        .admin-reply {
            background-color: #d1ecf1;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 15px;
            position: relative;
        }
        
        .admin-reply:before {
            content: "ADMIN REPLY";
            position: absolute;
            top: -10px;
            right: 15px;
            background-color: var(--info);
            color: white;
            padding: 3px 8px;
            border-radius: 10px;
            font-size: 0.7rem;
            font-weight: bold;
        }
        
        .user-message {
            background-color: #e2e3e5;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 15px;
            position: relative;
        }
        
        .user-message:before {
            content: "USER MESSAGE";
            position: absolute;
            top: -10px;
            right: 15px;
            background-color: #6c757d;
            color: white;
            padding: 3px 8px;
            border-radius: 10px;
            font-size: 0.7rem;
            font-weight: bold;
        }
        
        .message-content {
            white-space: pre-wrap;
        }
        
        .reply-form textarea {
            min-height: 150px;
            border-radius: 10px;
        }
        
        .message-meta {
            font-size: 0.85rem;
            color: #6c757d;
        }
        
        .reply-time {
            font-size: 0.75rem;
            color: #6c757d;
            text-align: right;
            margin-top: 5px;
        }
        
        .back-to-messages {
            display: inline-block;
            margin-bottom: 15px;
            color: var(--primary);
            text-decoration: none;
        }
        
        .back-to-messages:hover {
            text-decoration: underline;
        }
        
        .fix-banner {
            background: linear-gradient(135deg, #ff6b6b, #ff8e53);
            color: white;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 20px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0% { box-shadow: 0 0 0 0 rgba(255, 107, 107, 0.7); }
            70% { box-shadow: 0 0 0 10px rgba(255, 107, 107, 0); }
            100% { box-shadow: 0 0 0 0 rgba(255, 107, 107, 0); }
        }
        
        .fix-icon {
            background-color: white;
            color: #ff6b6b;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 15px;
            font-size: 1.2rem;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 d-md-block sidebar mb-4">
                <div class="position-sticky pt-3">
                    <div class="text-center mb-4 pt-3">
                        <h4 class="text-white"><i class="bi bi-shop me-2"></i>Food Bridge Admin</h4>
                        <hr class="mt-3 bg-light">
                    </div>
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link active" href="admindashboard.php">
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
                            <li class="nav-item"><a class="nav-link" href="manage_messages.php"><i class="bi bi-envelope me-2"></i>Messages</a></li>
                        <li class="nav-item"><a class="nav-link" href="report.php"><i class="bi bi-graph-up me-2"></i>Reports</a></li>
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
                            <h1><i class="bi bi-speedometer2 me-3"></i>Admin Dashboard</h1>
                            <p class="mb-0">Manage restaurants, NGOs, donations, and track activities</p>
                        </div>
                        <div class="col-md-4 text-md-end">
                            <div class="d-inline-block bg-white text-dark p-2 rounded-pill">
                                <i class="bi bi-calendar-check me-2"></i>
                                <?php echo date('F j, Y'); ?>
                            </div>
                        </div>
                    </div>
                </div>

               
                <!-- Messages -->
                <?php if (!empty($errors)): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <h5><i class="bi bi-exclamation-triangle me-2"></i>Error</h5>
                    <?php foreach ($errors as $error): ?>
                        <div><?= htmlspecialchars($error) ?></div>
                    <?php endforeach; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>

                <?php if (!empty($success)): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <h5><i class="bi bi-check-circle me-2"></i>Success</h5>
                    <?= htmlspecialchars($success) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>

                <!-- Statistics -->
                <div class="row">
                    <div class="col-md-3">
                        <div class="stat-card total">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h5>Total Admins</h5>
                                    <h2><?= number_format($stats['admins']) ?></h2>
                                </div>
                                <i class="bi bi-shield-check fs-1 opacity-75"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card restaurants">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h5>Restaurants</h5>
                                    <h2><?= number_format($stats['restaurants']) ?></h2>
                                </div>
                                <i class="bi bi-shop fs-1 opacity-75"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card ngos">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h5>NGO Partners</h5>
                                    <h2><?= number_format($stats['ngos']) ?></h2>
                                </div>
                                <i class="bi bi-people-fill fs-1 opacity-75"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card contact">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h5>New Messages</h5>
                                    <h2><?= count($contact_messages) ?></h2>
                                </div>
                                <i class="bi bi-chat-dots fs-1 opacity-75"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-body p-3">
                                <div class="d-flex justify-content-between align-items-center">
                                    <h5 class="mb-0">Quick Actions</h5>
                                    <div>
                                        <a href="addadmin.php" class="btn btn-primary me-2">
    <i class="bi bi-plus-circle me-1"></i> Add Admin
</a>
                                        <button class="btn btn-outline-primary" id="printBtn">
                                            <i class="bi bi-printer me-1"></i> Print Report
                                        </button>
                                        <button class="btn btn-outline-success ms-2" id="exportBtn">
                                            <i class="bi bi-download me-1"></i> Export Data
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Pending Requests -->
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="bi bi-hourglass-split me-2"></i>Pending Approval Requests (Added by Users)</h5>
                            </div>
                            <div class="card-body">
                                <?php if (!empty($pending_restaurants) || !empty($pending_ngos)): ?>
                                    <div class="table-responsive">
                                        <table class="table table-hover align-middle">
                                            <thead>
                                                <tr>
                                                    <th>Type</th>
                                                    <th>Name</th>
                                                    <th>Email</th>
                                                    <th>Added By</th>
                                                    <th>Date Registered</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($pending_restaurants as $restaurant): ?>
                                                <tr>
                                                    <td>Restaurant</td>
                                                    <td><?= htmlspecialchars($restaurant['name']) ?></td>
                                                    <td><?= htmlspecialchars($restaurant['email']) ?></td>
                                                    <td>
                                                        <span class="added-by-badge badge-<?= $restaurant['added_by'] === 'admin' ? 'admin' : 'user' ?>">
                                                            <?= htmlspecialchars(ucfirst($restaurant['added_by'])) ?>
                                                        </span>
                                                    </td>
                                                    <td><?= date('Y-m-d H:i', strtotime($restaurant['created_at'])) ?></td>
                                                    <td>
                                                        <div class="d-flex">
                                                            <a href="admindashboard.php?approve_restaurant=<?= $restaurant['id'] ?>" class="btn btn-sm btn-success me-2">
                                                                <i class="bi bi-check-circle"></i> Approve
                                                            </a>
                                                            <a href="admindashboard.php?reject_restaurant=<?= $restaurant['id'] ?>" class="btn btn-sm btn-danger">
                                                                <i class="bi bi-x-circle"></i> Reject
                                                            </a>
                                                        </div>
                                                    </td>
                                                </tr>
                                                <?php endforeach; ?>
                                                
                                                <?php foreach ($pending_ngos as $ngo): ?>
                                                <tr>
                                                    <td>NGO</td>
                                                    <td><?= htmlspecialchars($ngo['name']) ?></td>
                                                    <td><?= htmlspecialchars($ngo['email']) ?></td>
                                                    <td>
                                                        <span class="added-by-badge badge-<?= $ngo['added_by'] === 'admin' ? 'admin' : 'user' ?>">
                                                            <?= htmlspecialchars(ucfirst($ngo['added_by'])) ?>
                                                        </span>
                                                    </td>
                                                    <td><?= date('Y-m-d H:i', strtotime($ngo['created_at'])) ?></td>
                                                    <td>
                                                        <div class="d-flex">
                                                            <a href="admindashboard.php?approve_ngo=<?= $ngo['id'] ?>" class="btn btn-sm btn-success me-2">
                                                                <i class="bi bi-check-circle"></i> Approve
                                                            </a>
                                                            <a href="admindashboard.php?reject_ngo=<?= $ngo['id'] ?>" class="btn btn-sm btn-danger">
                                                                <i class="bi bi-x-circle"></i> Reject
                                                            </a>
                                                        </div>
                                                    </td>
                                                </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php else: ?>
                                    <div class="alert alert-info mb-0">No pending approval requests from users.</div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Contact Messages -->
                <?php if (!$selected_message): ?>
                <div class="row mt-4">
                    <div class="col-12">
                        <div class="card contact-card">
                            <div class="card-header">
                                <div class="d-flex justify-content-between align-items-center">
                                    <h5 class="mb-0"><i class="bi bi-envelope me-2"></i>Recent Contact Messages</h5>
                                    <a href="manage_messages.php" class="btn btn-sm btn-outline-light">
                                        <i class="bi bi-inbox me-1"></i> View All
                                    </a>
                                </div>
                            </div>
                            <div class="card-body">
                                <?php if (!empty($contact_messages)): ?>
                                    <div class="table-responsive">
                                        <table class="table table-hover align-middle">
                                            <thead>
                                                <tr>
                                                    <th>Name</th>
                                                    <th>Email</th>
                                                    <th>Subject</th>
                                                    <th>Message</th>
                                                    <th>Date</th>
                                                    <th>Status</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($contact_messages as $message): ?>
                                                <tr>
                                                    <td><?= htmlspecialchars($message['name']) ?></td>
                                                    <td><?= htmlspecialchars($message['email']) ?></td>
                                                    <td><?= htmlspecialchars($message['subject']) ?></td>
                                                    <td class="message-content"><?= htmlspecialchars($message['message']) ?></td>
                                                    <td><?= date('M d, H:i', strtotime($message['created_at'])) ?></td>
                                                    <td>
                                                        <span class="badge bg-<?= getMessageStatusClass($message['status']) ?>">
                                                            <?= htmlspecialchars($message['status']) ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <div class="d-flex">
                                                            <a href="admindashboard.php?view_message=<?= $message['id'] ?>" class="btn btn-sm btn-primary me-1">
                                                                <i class="bi bi-eye"></i> View
                                                            </a>
                                                            <a href="admindashboard.php?delete_message=<?= $message['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this message and all its replies?');">
                                                                <i class="bi bi-trash"></i>
                                                            </a>
                                                        </div>
                                                    </td>
                                                </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php else: ?>
                                    <div class="alert alert-success mb-0">
                                        <i class="bi bi-check-circle me-2"></i> No new contact messages
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php else: ?>
                <!-- Message View/Reply Section -->
                <div class="row mt-4">
                    <div class="col-12">
                        <a href="admindashboard.php" class="back-to-messages">
                            <i class="bi bi-arrow-left me-1"></i> Back to Messages
                        </a>
                        <div class="card">
                            <div class="card-header bg-primary text-white">
                                <h5 class="mb-0"><i class="bi bi-envelope-paper me-2"></i>Message Details</h5>
                            </div>
                            <div class="card-body">
                                <div class="message-details">
                                    <div class="message-header">
                                        <div class="d-flex justify-content-between">
                                            <h4><?= htmlspecialchars($selected_message['subject']) ?></h4>
                                            <span class="badge bg-<?= getMessageStatusClass($selected_message['status']) ?>">
                                                <?= htmlspecialchars($selected_message['status']) ?>
                                            </span>
                                        </div>
                                        <div class="message-meta">
                                            From: <?= htmlspecialchars($selected_message['name']) ?> &lt;<?= htmlspecialchars($selected_message['email']) ?>&gt;
                                            <br>
                                            Received: <?= date('M d, Y \a\t H:i', strtotime($selected_message['created_at'])) ?>
                                        </div>
                                    </div>
                                    
                                    <div class="user-message">
                                        <div class="message-content"><?= nl2br(htmlspecialchars($selected_message['message'])) ?></div>
                                        <div class="reply-time">
                                            <?= date('M d, Y \a\t H:i', strtotime($selected_message['created_at'])) ?>
                                        </div>
                                    </div>
                                    
                                    <!-- Message Replies -->
                                    <?php if (!empty($message_replies)): ?>
                                        <h5 class="mt-4 mb-3">Replies</h5>
                                        <?php foreach ($message_replies as $reply): ?>
                                            <div class="admin-reply">
                                                <div class="message-content"><?= nl2br(htmlspecialchars($reply['content'])) ?></div>
                                                <div class="reply-time">
                                                    Replied: <?= date('M d, Y \a\t H:i', strtotime($reply['created_at'])) ?>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <div class="alert alert-info mt-3">
                                            <i class="bi bi-info-circle me-2"></i> No replies sent yet
                                        </div>
                                    <?php endif; ?>
                                    
                                    <!-- Reply Form -->
                                    <div class="reply-container mt-4">
                                        <h5><i class="bi bi-reply me-2"></i>Reply to Message</h5>
                                        <form method="POST">
                                            <input type="hidden" name="message_id" value="<?= $selected_message['id'] ?>">
                                            <div class="mb-3">
                                                <textarea class="form-control" name="reply_content" rows="5" placeholder="Type your reply here..." required></textarea>
                                            </div>
                                            <button type="submit" name="reply_message" class="btn btn-primary">
                                                <i class="bi bi-send me-1"></i> Send Reply
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

            
                <!-- Content Row -->
                <div class="row mt-4">
                    <!-- Recent Activity -->
                    <div class="col-12 col-lg-8">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="bi bi-clock-history me-2"></i>Recent Activities</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-hover align-middle">
                                        <thead>
                                            <tr>
                                                <th>Date</th>
                                                <th>Activity Type</th>
                                                <th>Details</th>
                                                <th>Added By</th>
                                                <th>Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (!empty($recent_activities)): ?>
                                                <?php foreach ($recent_activities as $activity): ?>
                                                <tr>
                                                    <td><?= htmlspecialchars($activity['date']) ?></td>
                                                    <td><?= htmlspecialchars($activity['type']) ?></td>
                                                    <td><?= htmlspecialchars($activity['details']) ?></td>
                                                    <td><?= htmlspecialchars($activity['user']) ?></td>
                                                    <td>
                                                        <span class="badge bg-<?= $activity['status_class'] ?> activity-badge">
                                                            <?= htmlspecialchars($activity['status']) ?>
                                                        </span>
                                                    </td>
                                                </tr>
                                                <?php endforeach; ?>
                                            <?php else: ?>
                                                <tr>
                                                    <td colspan="5" class="text-center py-4">No recent activities found</td>
                                                </tr>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Quick Actions -->
                    <div class="col-12 col-xl-4">
                        <div class="card shadow-sm mt-4">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="bi bi-lightning-charge me-2"></i>Quick Actions</h5>
                            </div>
                            <div class="card-body">
                                <div class="d-grid gap-2">
                                    <a href="addadmin.php" class="btn btn-primary mb-2">
                                        <i class="bi bi-person-plus me-2"></i>Add New Admin
                                    </a>
                                    <a href="addresturent.php" class="btn btn-success mb-2">
                                        <i class="bi bi-shop me-2"></i>Register Restaurant
                                    </a>
                                    <a href="addngo.php" class="btn btn-info mb-2">
                                        <i class="bi bi-people me-2"></i>Add NGO
                                    </a>
                                    <a href="adddonation.php" class="btn btn-warning mb-2">
                                        <i class="bi bi-basket2 me-2"></i>Record Donation
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Print functionality
        document.getElementById('printBtn').addEventListener('click', function() {
            alert('Print functionality would be implemented here');
            // In a real implementation: window.print();
        });
        
        // Export functionality
        document.getElementById('exportBtn').addEventListener('click', function() {
            alert('Export functionality would be implemented here');
            // In a real implementation: 
            // window.location.href = 'export.php';
        });
        
        // Expand message on click
        document.querySelectorAll('.message-content').forEach(item => {
            item.addEventListener('click', function() {
                this.style.webkitLineClamp = 'unset';
                this.style.overflow = 'visible';
            });
        });
    </script>
</body>
</html>