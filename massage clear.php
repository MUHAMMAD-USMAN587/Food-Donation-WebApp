// In the regular login processing section:
if (password_verify($password, $user['password'])) {
    // Clear form data from session on successful login
    unset($_SESSION['form_data']);
    
    // Store minimal user info in session
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_type'] = $userType;
    $_SESSION['email'] = $email;
    $_SESSION['name'] = $user['name'];
    
    // Set success message in session
    $_SESSION['login_success'] = "Login successful!";
    
    // Redirect based on user type
    if ($userType === 'restaurant') {
        header("Location: resturent dashboard.php");
    } elseif ($userType === 'ngo') {
        header("Location: ngo dashboard.php");
    } else { // Admin
        header("Location: admindashboard.php");
    }
    exit();
}
<?php
session_start();
if (isset($_SESSION['login_success'])) {
    $login_success = $_SESSION['login_success'];
    unset($_SESSION['login_success']);
}
?>