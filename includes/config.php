<?php
session_start();

// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'furniture_db');

// Create connection
$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// Set charset to UTF-8
mysqli_set_charset($conn, "utf8");

// Site configuration
define('SITE_NAME', 'Kathmandu Om Shree Parquet and Suppliers');
define('SITE_URL', 'http://localhost/furniture_website/');

// Function to sanitize input data
function sanitize($data) {
    global $conn;
    return mysqli_real_escape_string($conn, htmlspecialchars(trim($data)));
}

// Function to generate order number
function generateOrderNumber() {
    return 'ORD-' . date('Ymd') . '-' . rand(1000, 9999);
}

// Function to get wishlist count
function getWishlistCount($user_id) {
    global $conn;
    $query = "SELECT COUNT(*) as count FROM wishlist WHERE user_id = " . intval($user_id);
    $result = mysqli_query($conn, $query);
    if ($result && mysqli_num_rows($result) > 0) {
        $row = mysqli_fetch_assoc($result);
        return (int)$row['count'];
    }
    return 0;
}

// Function to get cart count
function getCartCount($user_id) {
    global $conn;
    $query = "SELECT COUNT(*) as count FROM cart WHERE user_id = " . intval($user_id);
    $result = mysqli_query($conn, $query);
    if ($result && mysqli_num_rows($result) > 0) {
        $row = mysqli_fetch_assoc($result);
        return (int)$row['count'];
    }
    return 0;
}

// Email notification function
function sendEmailNotification($to, $subject, $message) {
    // Create logs directory if it doesn't exist
    $log_dir = __DIR__ . '/logs';
    if (!file_exists($log_dir)) {
        mkdir($log_dir, 0777, true);
    }
    
    $log_file = $log_dir . '/emails.log';
    $log_message = date('Y-m-d H:i:s') . " - To: $to, Subject: $subject, Message: " . str_replace("\n", " ", $message) . "\n";
    file_put_contents($log_file, $log_message, FILE_APPEND);
    
    // In production, use PHP's mail() function or SMTP
    /*
    $headers = "From: noreply@" . str_replace(['http://', 'https://'], '', SITE_URL) . "\r\n";
    $headers .= "Reply-To: support@" . str_replace(['http://', 'https://'], '', SITE_URL) . "\r\n";
    $headers .= "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    
    return mail($to, $subject, $message, $headers);
    */
    
    return true;
}

// Add to wishlist function
function addToWishlist($user_id, $product_id) {
    global $conn;
    
    $user_id = intval($user_id);
    $product_id = intval($product_id);
    
    // Check if product exists
    $check_product = "SELECT id FROM products WHERE id = $product_id";
    $product_result = mysqli_query($conn, $check_product);
    
    if (mysqli_num_rows($product_result) == 0) {
        return false;
    }
    
    $check_query = "SELECT id FROM wishlist WHERE user_id = $user_id AND product_id = $product_id";
    $check_result = mysqli_query($conn, $check_query);
    
    if (mysqli_num_rows($check_result) == 0) {
        $insert_query = "INSERT INTO wishlist (user_id, product_id) VALUES ($user_id, $product_id)";
        return mysqli_query($conn, $insert_query);
    }
    return false;
}

// Remove from wishlist function
function removeFromWishlist($user_id, $product_id) {
    global $conn;
    
    $user_id = intval($user_id);
    $product_id = intval($product_id);
    
    $delete_query = "DELETE FROM wishlist WHERE user_id = $user_id AND product_id = $product_id";
    return mysqli_query($conn, $delete_query);
}

// Check if product is in wishlist
function isInWishlist($user_id, $product_id) {
    global $conn;
    
    $user_id = intval($user_id);
    $product_id = intval($product_id);
    
    $query = "SELECT id FROM wishlist WHERE user_id = $user_id AND product_id = $product_id";
    $result = mysqli_query($conn, $query);
    
    return mysqli_num_rows($result) > 0;
}

// Get product reviews
function getProductReviews($product_id) {
    global $conn;
    
    $product_id = intval($product_id);
    
    $query = "SELECT r.*, u.username 
              FROM reviews r 
              JOIN users u ON r.user_id = u.id 
              WHERE r.product_id = $product_id AND r.status = 'approved'
              ORDER BY r.created_at DESC";
    $result = mysqli_query($conn, $query);
    
    $reviews = [];
    while($row = mysqli_fetch_assoc($result)) {
        $reviews[] = $row;
    }
    return $reviews;
}

// Calculate average rating
function getAverageRating($product_id) {
    global $conn;
    
    $product_id = intval($product_id);
    
    $query = "SELECT AVG(rating) as avg_rating, COUNT(*) as total 
              FROM reviews 
              WHERE product_id = $product_id AND status = 'approved'";
    $result = mysqli_query($conn, $query);
    
    if ($result && mysqli_num_rows($result) > 0) {
        return mysqli_fetch_assoc($result);
    }
    
    return ['avg_rating' => 0, 'total' => 0];
}

// Function to check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Function to redirect if not logged in
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ' . SITE_URL . 'login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
        exit();
    }
}

// Function to check if user is admin
function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] == 'admin';
}

// Function to redirect if not admin
function requireAdmin() {
    if (!isAdmin()) {
        header('Location: ' . SITE_URL . 'index.php');
        exit();
    }
}

// Function to format price
function formatPrice($price) {
    return 'NPR ' . number_format($price, 2);
}

// Function to get time ago
function timeAgo($timestamp) {
    $time_ago = strtotime($timestamp);
    $current_time = time();
    $time_difference = $current_time - $time_ago;
    $seconds = $time_difference;
    
    $minutes = round($seconds / 60);
    $hours = round($seconds / 3600);
    $days = round($seconds / 86400);
    $weeks = round($seconds / 604800);
    $months = round($seconds / 2629440);
    $years = round($seconds / 31553280);
    
    if ($seconds <= 60) {
        return "Just Now";
    } else if ($minutes <= 60) {
        return ($minutes == 1) ? "1 minute ago" : "$minutes minutes ago";
    } else if ($hours <= 24) {
        return ($hours == 1) ? "1 hour ago" : "$hours hours ago";
    } else if ($days <= 7) {
        return ($days == 1) ? "yesterday" : "$days days ago";
    } else if ($weeks <= 4.3) {
        return ($weeks == 1) ? "1 week ago" : "$weeks weeks ago";
    } else if ($months <= 12) {
        return ($months == 1) ? "1 month ago" : "$months months ago";
    } else {
        return ($years == 1) ? "1 year ago" : "$years years ago";
    }
}
?>