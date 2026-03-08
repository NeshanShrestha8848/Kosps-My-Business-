<?php
require_once 'includes/config.php';

// Turn on error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Wishlist Debug Page</h2>";

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo "<p style='color:red'>❌ Not logged in. Session user_id not set.</p>";
    echo "<p>Session data: <pre>" . print_r($_SESSION, true) . "</pre></p>";
    exit();
} else {
    echo "<p style='color:green'>✅ User is logged in. User ID: " . $_SESSION['user_id'] . "</p>";
}

$user_id = $_SESSION['user_id'];

// Check database connection
if (!$conn) {
    echo "<p style='color:red'>❌ Database connection failed: " . mysqli_connect_error() . "</p>";
    exit();
} else {
    echo "<p style='color:green'>✅ Database connected successfully</p>";
}

// Check if wishlist table exists
$table_check = mysqli_query($conn, "SHOW TABLES LIKE 'wishlist'");
if (mysqli_num_rows($table_check) == 0) {
    echo "<p style='color:red'>❌ Wishlist table does not exist!</p>";
    
    // Try to create the table
    $create_table = "CREATE TABLE IF NOT EXISTS wishlist (
        id INT PRIMARY KEY AUTO_INCREMENT,
        user_id INT NOT NULL,
        product_id INT NOT NULL,
        added_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
        UNIQUE KEY unique_wishlist (user_id, product_id)
    )";
    
    if (mysqli_query($conn, $create_table)) {
        echo "<p style='color:green'>✅ Wishlist table created successfully!</p>";
    } else {
        echo "<p style='color:red'>❌ Failed to create wishlist table: " . mysqli_error($conn) . "</p>";
    }
} else {
    echo "<p style='color:green'>✅ Wishlist table exists</p>";
}

// Check if user has any wishlist items
$count_query = "SELECT COUNT(*) as count FROM wishlist WHERE user_id = $user_id";
$count_result = mysqli_query($conn, $count_query);

if (!$count_result) {
    echo "<p style='color:red'>❌ Error counting wishlist items: " . mysqli_error($conn) . "</p>";
} else {
    $count = mysqli_fetch_assoc($count_result)['count'];
    echo "<p style='color:green'>✅ User has $count items in wishlist</p>";
}

// Get wishlist items with detailed error checking
$wishlist_query = "SELECT w.*, p.name, p.price, p.image, p.description, p.stock 
                   FROM wishlist w 
                   JOIN products p ON w.product_id = p.id 
                   WHERE w.user_id = $user_id 
                   ORDER BY w.added_date DESC";

echo "<p>Query: " . htmlspecialchars($wishlist_query) . "</p>";

$wishlist_result = mysqli_query($conn, $wishlist_query);

if (!$wishlist_result) {
    echo "<p style='color:red'>❌ Query failed: " . mysqli_error($conn) . "</p>";
} else {
    echo "<p style='color:green'>✅ Query executed successfully</p>";
    echo "<p>Number of rows returned: " . mysqli_num_rows($wishlist_result) . "</p>";
    
    if (mysqli_num_rows($wishlist_result) > 0) {
        echo "<h3>Wishlist Items:</h3>";
        echo "<table border='1' cellpadding='5'>";
        echo "<tr><th>ID</th><th>Product ID</th><th>Name</th><th>Price</th><th>Added Date</th></tr>";
        
        while($item = mysqli_fetch_assoc($wishlist_result)) {
            echo "<tr>";
            echo "<td>" . $item['id'] . "</td>";
            echo "<td>" . $item['product_id'] . "</td>";
            echo "<td>" . htmlspecialchars($item['name']) . "</td>";
            echo "<td>" . $item['price'] . "</td>";
            echo "<td>" . $item['added_date'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p>No wishlist items found for this user.</p>";
        
        // Show sample products that can be added
        $products_query = "SELECT id, name FROM products LIMIT 5";
        $products_result = mysqli_query($conn, $products_query);
        
        if (mysqli_num_rows($products_result) > 0) {
            echo "<h3>Sample products you can add:</h3>";
            echo "<ul>";
            while($product = mysqli_fetch_assoc($products_result)) {
                echo "<li>ID: {$product['id']} - {$product['name']} 
                      <button onclick='addToWishlist({$product['id']})'>Add to Wishlist</button></li>";
            }
            echo "</ul>";
        }
    }
}

// Show some test data
echo "<h3>Test Adding to Wishlist</h3>";
echo "<form method='post' action=''>";
echo "<input type='number' name='test_product_id' placeholder='Product ID' required>";
echo "<button type='submit' name='test_add'>Test Add to Wishlist</button>";
echo "</form>";

if (isset($_POST['test_add'])) {
    $test_product_id = (int)$_POST['test_product_id'];
    
    // Check if product exists
    $check_product = "SELECT id FROM products WHERE id = $test_product_id";
    $product_result = mysqli_query($conn, $check_product);
    
    if (mysqli_num_rows($product_result) == 0) {
        echo "<p style='color:red'>❌ Product ID $test_product_id does not exist</p>";
    } else {
        // Try to add to wishlist
        $insert_query = "INSERT INTO wishlist (user_id, product_id) VALUES ($user_id, $test_product_id)";
        
        if (mysqli_query($conn, $insert_query)) {
            echo "<p style='color:green'>✅ Successfully added product $test_product_id to wishlist</p>";
        } else {
            if (mysqli_errno($conn) == 1062) { // Duplicate entry error
                echo "<p style='color:orange'>⚠️ Product already in wishlist</p>";
            } else {
                echo "<p style='color:red'>❌ Error: " . mysqli_error($conn) . "</p>";
            }
        }
    }
}

// JavaScript function to add to wishlist
?>
<script>
function addToWishlist(productId) {
    const formData = new FormData();
    formData.append('product_id', productId);
    
    fetch('add_to_wishlist.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Success: ' + data.message);
            location.reload();
        } else {
            alert('Error: ' + data.message);
        }
    })
    .catch(error => {
        alert('Error: ' + error);
    });
}
</script>