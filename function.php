<?php
require_once 'db_connect.php';

// Statistics functions
function getTotalRestaurants() {
    $conn = db_connect();
    $result = $conn->query("SELECT COUNT(*) AS total FROM restaurants");
    return $result ? $result->fetch_assoc()['total'] : 0;
}

function getTotalNGOs() {
    $conn = db_connect();
    $result = $conn->query("SELECT COUNT(*) AS total FROM ngos");
    return $result ? $result->fetch_assoc()['total'] : 0;
}

function getActiveDonations() {
    $conn = db_connect();
    $result = $conn->query("SELECT COUNT(*) AS total FROM donations WHERE status IN ('pending', 'scheduled')");
    return $result ? $result->fetch_assoc()['total'] : 0;
}

function getTotalMealsDonated() {
    $conn = db_connect();
    $result = $conn->query("SELECT SUM(quantity) AS total FROM donations WHERE status = 'collected'");
    return $result ? $result->fetch_assoc()['total'] : 0;
}

// Recent donations function
function getRecentDonations($limit = 5) {
    $conn = db_connect();
    $stmt = $conn->prepare("SELECT id, restaurant_name, food_type, quantity, status 
                          FROM donations ORDER BY created_at DESC LIMIT ?");
    $stmt->bind_param("i", $limit);
    $stmt->execute();
    $result = $stmt->get_result();
    $donations = [];
    while ($row = $result->fetch_assoc()) {
        $donations[] = $row;
    }
    return $donations;
}

// Status badge color mapping
function getStatusBadgeClass($status) {
    switch (strtolower($status)) {
        case 'collected': return 'success';
        case 'pending': return 'warning';
        case 'scheduled': return 'info';
        case 'expired': return 'danger';
        default: return 'secondary';
    }
}
?>