<?php
require_once 'includes/config.php';

// Set header to return JSON
header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Please login to add items to wishlist']);
    exit();
}

$user_id = $_SESSION['user_id'];

// Check if product_id is provided
if (!isset($_POST['product_id'])) {
    echo json_encode(['success' => false, 'message' => 'Product ID is required']);
    exit();
}

$product_id = (int)$_POST['product_id'];

// Check if product exists
$check_product = "SELECT id FROM products WHERE id = $product_id";
$product_result = mysqli_query($conn, $check_product);

if (mysqli_num_rows($product_result) == 0) {
    echo json_encode(['success' => false, 'message' => 'Product not found']);
    exit();
}

// Check if already in wishlist
$check_query = "SELECT id FROM wishlist WHERE user_id = $user_id AND product_id = $product_id";
$check_result = mysqli_query($conn, $check_query);

if (mysqli_num_rows($check_result) > 0) {
    echo json_encode(['success' => false, 'message' => 'Product already in wishlist']);
    exit();
}

// Add to wishlist
$insert_query = "INSERT INTO wishlist (user_id, product_id) VALUES ($user_id, $product_id)";

if (mysqli_query($conn, $insert_query)) {
    echo json_encode(['success' => true, 'message' => 'Product added to wishlist successfully']);
} else {
    echo json_encode(['success' => false, 'message' => 'Error adding to wishlist: ' . mysqli_error($conn)]);
}
?>