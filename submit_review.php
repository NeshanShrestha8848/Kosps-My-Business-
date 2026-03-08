<?php
require_once 'includes/config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    $_SESSION['error'] = "Please login to submit a review";
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Check if form was submitted
if ($_SERVER['REQUEST_METHOD'] != 'POST' || !isset($_POST['submit_review'])) {
    header('Location: products.php');
    exit();
}

// Get and validate input
$product_id = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
$rating = isset($_POST['rating']) ? (int)$_POST['rating'] : 0;
$comment = isset($_POST['comment']) ? trim($_POST['comment']) : '';

// Sanitize comment
$comment = mysqli_real_escape_string($conn, htmlspecialchars($comment));

// Validate product ID
if ($product_id <= 0) {
    $_SESSION['error'] = "Invalid product";
    header("Location: products.php");
    exit();
}

// Validate rating
if ($rating < 1 || $rating > 5) {
    $_SESSION['error'] = "Please select a valid rating (1-5 stars)";
    header("Location: product-detail.php?id=$product_id");
    exit();
}

// Validate comment
if (empty($comment)) {
    $_SESSION['error'] = "Please write a review comment";
    header("Location: product-detail.php?id=$product_id");
    exit();
}

// Check if reviews table exists, create if not
$table_check = mysqli_query($conn, "SHOW TABLES LIKE 'reviews'");
if (mysqli_num_rows($table_check) == 0) {
    // Create reviews table
    $create_table = "CREATE TABLE IF NOT EXISTS reviews (
        id INT PRIMARY KEY AUTO_INCREMENT,
        user_id INT NOT NULL,
        product_id INT NOT NULL,
        rating INT NOT NULL,
        comment TEXT NOT NULL,
        status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
    )";
    
    if (!mysqli_query($conn, $create_table)) {
        $_SESSION['error'] = "Error setting up reviews system";
        header("Location: product-detail.php?id=$product_id");
        exit();
    }
}

// Check if user has already reviewed this product
$check_query = "SELECT id FROM reviews WHERE user_id = $user_id AND product_id = $product_id";
$check_result = mysqli_query($conn, $check_query);

if (!$check_result) {
    $_SESSION['error'] = "Error checking existing review";
    header("Location: product-detail.php?id=$product_id");
    exit();
}

if (mysqli_num_rows($check_result) > 0) {
    $_SESSION['error'] = "You have already reviewed this product";
    header("Location: product-detail.php?id=$product_id");
    exit();
}

// Insert review
$insert_query = "INSERT INTO reviews (user_id, product_id, rating, comment, status, created_at) 
                 VALUES ($user_id, $product_id, $rating, '$comment', 'pending', NOW())";

if (mysqli_query($conn, $insert_query)) {
    $_SESSION['success'] = "Thank you for your review! It will be published after moderation.";
} else {
    $_SESSION['error'] = "Error submitting review: " . mysqli_error($conn);
}

// Redirect back to product page
header("Location: product-detail.php?id=$product_id");
exit();
?>