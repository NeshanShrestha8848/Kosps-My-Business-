<?php
require_once 'includes/config.php';

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Review Submission Debug</h2>";

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    die("Error: User not logged in");
}

echo "User ID: " . $_SESSION['user_id'] . "<br>";

// Check if form was submitted
if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    die("Error: Not a POST request");
}

if (!isset($_POST['submit_review'])) {
    die("Error: submit_review not set in POST data");
}

echo "Form submitted successfully<br>";

// Get and validate input
$product_id = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
$rating = isset($_POST['rating']) ? (int)$_POST['rating'] : 0;
$comment = isset($_POST['comment']) ? $_POST['comment'] : '';

echo "Product ID: $product_id<br>";
echo "Rating: $rating<br>";
echo "Comment: " . htmlspecialchars($comment) . "<br>";

// Validate product ID
if ($product_id <= 0) {
    die("Error: Invalid product ID");
}

// Validate rating
if ($rating < 1 || $rating > 5) {
    die("Error: Invalid rating");
}

// Validate comment
if (empty($comment)) {
    die("Error: Empty comment");
}

// Check if reviews table exists
$table_check = mysqli_query($conn, "SHOW TABLES LIKE 'reviews'");
if (mysqli_num_rows($table_check) == 0) {
    die("Error: reviews table does not exist! Please run the SQL to create it.");
}

echo "Reviews table exists<br>";

// Check table structure
$structure_query = "DESCRIBE reviews";
$structure_result = mysqli_query($conn, $structure_query);
echo "<h3>Reviews Table Structure:</h3>";
echo "<pre>";
while ($row = mysqli_fetch_assoc($structure_result)) {
    print_r($row);
}
echo "</pre>";

// Check if user has already reviewed this product
$check_query = "SELECT id FROM reviews WHERE user_id = $user_id AND product_id = $product_id";
$check_result = mysqli_query($conn, $check_query);

if (!$check_result) {
    die("Error checking existing review: " . mysqli_error($conn));
}

if (mysqli_num_rows($check_result) > 0) {
    die("Error: You have already reviewed this product");
}

echo "No existing review found<br>";

// Insert review
$insert_query = "INSERT INTO reviews (user_id, product_id, rating, comment, status, created_at) 
                 VALUES ($user_id, $product_id, $rating, '$comment', 'pending', NOW())";

echo "Insert Query: " . $insert_query . "<br>";

if (mysqli_query($conn, $insert_query)) {
    $review_id = mysqli_insert_id($conn);
    echo "<h3 style='color: green;'>✓ Review submitted successfully! Review ID: $review_id</h3>";
} else {
    echo "<h3 style='color: red;'>✗ Error submitting review: " . mysqli_error($conn) . "</h3>";
}

// Show recent reviews
$recent_query = "SELECT r.*, u.username, p.name 
                 FROM reviews r 
                 JOIN users u ON r.user_id = u.id 
                 JOIN products p ON r.product_id = p.id 
                 ORDER BY r.id DESC LIMIT 5";
$recent_result = mysqli_query($conn, $recent_query);

if ($recent_result && mysqli_num_rows($recent_result) > 0) {
    echo "<h3>Recent Reviews:</h3>";
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>ID</th><th>User</th><th>Product</th><th>Rating</th><th>Status</th></tr>";
    while ($review = mysqli_fetch_assoc($recent_result)) {
        echo "<tr>";
        echo "<td>{$review['id']}</td>";
        echo "<td>{$review['username']}</td>";
        echo "<td>{$review['name']}</td>";
        echo "<td>{$review['rating']}</td>";
        echo "<td>{$review['status']}</td>";
        echo "</tr>";
    }
    echo "</table>";
}
?>