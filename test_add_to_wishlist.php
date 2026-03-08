<?php
require_once 'includes/config.php';

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    die("Please login first");
}

$user_id = $_SESSION['user_id'];

// Get all products
$products_query = "SELECT id, name FROM products LIMIT 10";
$products_result = mysqli_query($conn, $products_query);

echo "<h2>Add Products to Wishlist</h2>";
echo "<p>User ID: $user_id</p>";

if (isset($_POST['add'])) {
    $product_id = (int)$_POST['product_id'];
    
    // Check if already in wishlist
    $check_query = "SELECT id FROM wishlist WHERE user_id = $user_id AND product_id = $product_id";
    $check_result = mysqli_query($conn, $check_query);
    
    if (mysqli_num_rows($check_result) > 0) {
        echo "<p style='color:orange'>Product already in wishlist</p>";
    } else {
        $insert_query = "INSERT INTO wishlist (user_id, product_id) VALUES ($user_id, $product_id)";
        if (mysqli_query($conn, $insert_query)) {
            echo "<p style='color:green'>Product added to wishlist successfully!</p>";
        } else {
            echo "<p style='color:red'>Error: " . mysqli_error($conn) . "</p>";
        }
    }
}

// Display products
echo "<form method='post'>";
echo "<select name='product_id'>";
while ($product = mysqli_fetch_assoc($products_result)) {
    echo "<option value='{$product['id']}'>{$product['name']}</option>";
}
echo "</select>";
echo "<button type='submit' name='add'>Add to Wishlist</button>";
echo "</form>";

// Show current wishlist
echo "<h3>Current Wishlist</h3>";
$wishlist_query = "SELECT w.*, p.name FROM wishlist w JOIN products p ON w.product_id = p.id WHERE w.user_id = $user_id";
$wishlist_result = mysqli_query($conn, $wishlist_query);

if (mysqli_num_rows($wishlist_result) > 0) {
    echo "<ul>";
    while ($item = mysqli_fetch_assoc($wishlist_result)) {
        echo "<li>{$item['name']} (Added: {$item['added_date']})</li>";
    }
    echo "</ul>";
} else {
    echo "<p>Wishlist is empty</p>";
}
?>