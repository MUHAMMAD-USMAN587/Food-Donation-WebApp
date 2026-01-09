<?php
session_start();

// Database configuration
$host = 'localhost';
$dbname = 'foodbridge';
$username = 'root';
$password = '';

// Gmail SMTP configuration - UPDATE THESE WITH YOUR CREDENTIALS
$smtpHost = 'ssl://smtp.gmail.com';
$smtpPort = 465;
$gmailUsername = 'yourfoodbridge@gmail.com'; // Your Gmail address
$gmailPassword = 'your_app_password'; // App password (not regular password)
$fromEmail = 'admin@foodbridge.com'; // Display email
$fromName = 'FoodBridge Admin'; // Display name

// Create connection
$conn = new mysqli($host, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Create tables if they don't exist with CASCADE DELETE
$conn->query("CREATE TABLE IF NOT EXISTS contact_messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    subject VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    status ENUM('new','read','replied','archived') DEFAULT 'new',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

// Add ON DELETE CASCADE to handle automatic deletion of replies
$conn->query("CREATE TABLE IF NOT EXISTS message_replies (
    id INT AUTO_INCREMENT PRIMARY KEY,
    message_id INT NOT NULL,
    admin_id INT DEFAULT NULL,
    content TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (message_id) REFERENCES contact_messages(id) ON DELETE CASCADE
)");

// Initialize variables
$errors = [];
$success = '';
$contact_messages = [];
$selected_message = null;
$message_replies = [];

// Handle contact message deletion
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['delete_message'])) {
    $id = intval($_GET['delete_message']);
    
    // Delete the message (replies will be automatically deleted due to CASCADE)
    $stmt = $conn->prepare("DELETE FROM contact_messages WHERE id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        $success = "Message deleted successfully!";
    } else {
        $errors[] = "Error deleting message: " . $stmt->error;
    }
    $stmt->close();
}

// Handle archive message
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['archive_message'])) {
    $id = intval($_GET['archive_message']);
    $stmt = $conn->prepare("UPDATE contact_messages SET status = 'archived' WHERE id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        $success = "Message archived successfully!";
    } else {
        $errors[] = "Error archiving message: " . $stmt->error;
    }
    $stmt->close();
}

// Handle view message request
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['view_message'])) {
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
        $reply_stmt = $conn->prepare("SELECT * FROM message_replies WHERE message_id = ? ORDER BY created_at ASC");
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

// Function to send email via Gmail SMTP
function sendEmailViaSMTP($to, $subject, $message, $fromEmail, $fromName) {
    global $smtpHost, $smtpPort, $gmailUsername, $gmailPassword;
    
    // Connect to SMTP server
    $socket = fsockopen($smtpHost, $smtpPort, $errno, $errstr, 10);
    if (!$socket) {
        return "Failed to connect to SMTP server: $errstr ($errno)";
    }
    
    // Wait for server greeting
    $response = fgets($socket, 515);
    if (substr($response, 0, 3) != "220") {
        fclose($socket);
        return "SMTP error: $response";
    }
    
    // Identify ourselves
    fputs($socket, "EHLO localhost\r\n");
    $response = fgets($socket, 515);
    if (substr($response, 0, 3) != "250") {
        fclose($socket);
        return "EHLO failed: $response";
    }
    
    // Start TLS (already using SSL, but needed for Gmail)
    fputs($socket, "STARTTLS\r\n");
    $response = fgets($socket, 515);
    if (substr($response, 0, 3) != "220") {
        fclose($socket);
        return "STARTTLS failed: $response";
    }
    
    // Authentication
    fputs($socket, "AUTH LOGIN\r\n");
    $response = fgets($socket, 515);
    if (substr($response, 0, 3) != "334") {
        fclose($socket);
        return "AUTH failed: $response";
    }
    
    fputs($socket, base64_encode($gmailUsername) . "\r\n");
    $response = fgets($socket, 515);
    if (substr($response, 0, 3) != "334") {
        fclose($socket);
        return "Username rejected: $response";
    }
    
    fputs($socket, base64_encode($gmailPassword) . "\r\n");
    $response = fgets($socket, 515);
    if (substr($response, 0, 3) != "235") {
        fclose($socket);
        return "Authentication failed: $response";
    }
    
    // Set sender
    fputs($socket, "MAIL FROM: <$gmailUsername>\r\n");
    $response = fgets($socket, 515);
    if (substr($response, 0, 3) != "250") {
        fclose($socket);
        return "MAIL FROM failed: $response";
    }
    
    // Set recipient
    fputs($socket, "RCPT TO: <$to>\r\n");
    $response = fgets($socket, 515);
    if (substr($response, 0, 3) != "250") {
        fclose($socket);
        return "RCPT TO failed: $response";
    }
    
    // Send email data
    fputs($socket, "DATA\r\n");
    $response = fgets($socket, 515);
    if (substr($response, 0, 3) != "354") {
        fclose($socket);
        return "DATA command failed: $response";
    }
    
    // Email headers
    $headers = "From: $fromName <$fromEmail>\r\n";
    $headers .= "Reply-To: $fromEmail\r\n";
    $headers .= "To: $to\r\n";
    $headers .= "Subject: $subject\r\n";
    $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
    $headers .= "MIME-Version: 1.0\r\n";
    $headers .= "X-Mailer: PHP/" . phpversion();
    
    // Send headers and message
    fputs($socket, "$headers\r\n\r\n$message\r\n.\r\n");
    $response = fgets($socket, 515);
    if (substr($response, 0, 3) != "250") {
        fclose($socket);
        return "Message not accepted: $response";
    }
    
    // Quit and close connection
    fputs($socket, "QUIT\r\n");
    fclose($socket);
    return true;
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
                
                $success = "Reply saved successfully!";
                
                // Prepare email content
                $to = $message['email'];
                $subject = "Re: " . $message['subject'];
                $email_body = "Dear " . $message['name'] . ",\n\n";
                $email_body .= "Thank you for contacting FoodBridge. Here is our reply to your message:\n\n";
                $email_body .= "----------------------------------------\n";
                $email_body .= $reply_content . "\n";
                $email_body .= "----------------------------------------\n\n";
                $email_body .= "If you have any further questions, feel free to contact us again.\n\n";
                $email_body .= "Best regards,\n";
                $email_body .= "The FoodBridge Team\n";
                
                // Send email via Gmail SMTP
                $emailResult = sendEmailViaSMTP($to, $subject, $email_body, $fromEmail, $fromName);
                
                if ($emailResult === true) {
                    $success .= " Email notification sent!";
                } else {
                    $errors[] = "Reply saved but email failed: $emailResult";
                }
                
                // Refresh the message view
                header("Location: manage_messages.php?view_message=" . $message_id);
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

// Get all contact messages
$contactQuery = "SELECT id, name, email, subject, message, created_at, status 
                 FROM contact_messages 
                 ORDER BY created_at DESC";
                 
if ($result = $conn->query($contactQuery)) {
    while ($row = $result->fetch_assoc()) {
        $contact_messages[] = $row;
    }
    $result->free();
}

$conn->close();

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
    <title>Manage Messages - FoodBridge Admin</title>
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
        
        .status-filter {
            background-color: white;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 20px;
        }
        
        .filter-badge {
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .filter-badge:hover {
            transform: scale(1.05);
        }
        
        .filter-badge.active {
            border: 2px solid white;
            box-shadow: 0 0 0 2px var(--primary);
        }
        
        .message-row.unread {
            background-color: rgba(67, 97, 238, 0.05);
            font-weight: 500;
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
                            <a class="nav-link" href="admindashboard.php">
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
                            <li class="nav-item"><a class="nav-link active" href="manage_messages.php"><i class="bi bi-envelope me-2"></i>Messages</a></li>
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
                            <h1><i class="bi bi-envelope me-3"></i>Manage Messages</h1>
                            <p class="mb-0">View, reply to, and manage user messages</p>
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

                <!-- Status Filter -->
                <div class="status-filter">
                    <h5>Filter Messages</h5>
                    <div class="d-flex flex-wrap gap-2 mt-3">
                        <span class="badge filter-badge bg-primary">All Messages</span>
                        <span class="badge filter-badge bg-new">New</span>
                        <span class="badge filter-badge bg-read">Read</span>
                        <span class="badge filter-badge bg-replied">Replied</span>
                        <span class="badge filter-badge bg-archived">Archived</span>
                    </div>
                </div>

                <!-- Message View/Reply Section -->
                <?php if ($selected_message): ?>
                <div class="row">
                    <div class="col-12">
                        <a href="manage_messages.php" class="back-to-messages">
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
                <?php else: ?>
                <!-- Messages List -->
                <div class="row">
                    <div class="col-12">
                        <div class="card contact-card">
                            <div class="card-header">
                                <div class="d-flex justify-content-between align-items-center">
                                    <h5 class="mb-0"><i class="bi bi-envelope me-2"></i>All Contact Messages</h5>
                                    <span class="badge bg-primary"><?= count($contact_messages) ?> messages</span>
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
                                                <?php foreach ($contact_messages as $message): 
                                                    $unread_class = ($message['status'] === 'new') ? 'unread' : '';
                                                ?>
                                                <tr class="<?= $unread_class ?>">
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
                                                            <a href="manage_messages.php?view_message=<?= $message['id'] ?>" class="btn btn-sm btn-primary me-1">
                                                                <i class="bi bi-eye"></i>
                                                            </a>
                                                            <a href="manage_messages.php?archive_message=<?= $message['id'] ?>" class="btn btn-sm btn-info me-1" title="Archive">
                                                                <i class="bi bi-archive"></i>
                                                            </a>
                                                            <a href="manage_messages.php?delete_message=<?= $message['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this message?');" title="Delete">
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
                                        <i class="bi bi-check-circle me-2"></i> No messages found
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Filter functionality
        document.querySelectorAll('.filter-badge').forEach(badge => {
            badge.addEventListener('click', function() {
                // Remove active class from all badges
                document.querySelectorAll('.filter-badge').forEach(b => {
                    b.classList.remove('active');
                });
                
                // Add active class to clicked badge
                this.classList.add('active');
                
                // Get status from badge text
                const status = this.textContent.toLowerCase();
                
                // Filter messages (in a real app, this would be a server request)
                if(status === 'all messages') {
                    // Show all rows
                    document.querySelectorAll('tbody tr').forEach(row => {
                        row.style.display = '';
                    });
                } else {
                    // Hide all rows
                    document.querySelectorAll('tbody tr').forEach(row => {
                        row.style.display = 'none';
                    });
                    
                    // Show rows with matching status
                    document.querySelectorAll(`.badge-${status}`).forEach(badge => {
                        badge.closest('tr').style.display = '';
                    });
                }
            });
        });
        
        // Expand message on click
        document.querySelectorAll('.message-content').forEach(item => {
            item.addEventListener('click', function() {
                if(this.style.webkitLineClamp === 'unset') {
                    this.style.webkitLineClamp = '3';
                    this.style.overflow = 'hidden';
                } else {
                    this.style.webkitLineClamp = 'unset';
                    this.style.overflow = 'visible';
                }
            });
        });
    </script>
</body>
</html>