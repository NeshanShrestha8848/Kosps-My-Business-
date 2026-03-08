<?php
require_once 'includes/config.php';

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
    exit();
}

$user_id = $_SESSION['user_id'];
$product_id = isset($_GET['product']) ? (int)$_GET['product'] : 0;
$order_id = isset($_GET['order']) ? (int)$_GET['order'] : 0;

$error = '';
$success = '';

// Handle review submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $product_id = (int)$_POST['product_id'];
    $rating = (int)$_POST['rating'];
    $comment = sanitize($_POST['comment']);
    
    // Check if user already reviewed this product
    $check_query = "SELECT id FROM reviews WHERE user_id = $user_id AND product_id = $product_id";
    $check_result = mysqli_query($conn, $check_query);
    
    if (mysqli_num_rows($check_result) > 0) {
        $error = "You have already reviewed this product.";
    } else {
        $insert_query = "INSERT INTO reviews (user_id, product_id, rating, comment) 
                        VALUES ($user_id, $product_id, $rating, '$comment')";
        
        if (mysqli_query($conn, $insert_query)) {
            $success = "Thank you for your review! It will be published after moderation.";
        } else {
            $error = "Error submitting review. Please try again.";
        }
    }
}

// Get product details if product_id is provided
if ($product_id) {
    $product_query = "SELECT * FROM products WHERE id = $product_id";
    $product_result = mysqli_query($conn, $product_query);
    $product = mysqli_fetch_assoc($product_result);
}

require_once 'includes/header.php';
?>

<div class="review-page">
    <div class="container">
        <div class="review-form-container">
            <h1>Write a Review</h1>
            
            <?php if($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <?php if(isset($product)): ?>
                <div class="product-info">
                    <img src="assets/images/products/<?php echo $product['image'] ?: 'default-product.jpg'; ?>" 
                         alt="<?php echo $product['name']; ?>">
                    <div class="product-details">
                        <h2><?php echo $product['name']; ?></h2>
                        <p><?php echo $product['description']; ?></p>
                    </div>
                </div>
                
                <form method="POST" action="" class="review-form">
                    <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                    
                    <div class="form-group">
                        <label>Your Rating *</label>
                        <div class="rating-stars">
                            <?php for($i = 5; $i >= 1; $i--): ?>
                                <input type="radio" name="rating" id="star<?php echo $i; ?>" value="<?php echo $i; ?>" required>
                                <label for="star<?php echo $i; ?>"><i class="fas fa-star"></i></label>
                            <?php endfor; ?>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="comment">Your Review *</label>
                        <textarea id="comment" name="comment" rows="5" required 
                                  placeholder="Share your experience with this product..."></textarea>
                    </div>
                    
                    <button type="submit" class="btn-submit">
                        <i class="fas fa-paper-plane"></i> Submit Review
                    </button>
                </form>
            <?php else: ?>
                <p>Product not found.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
.review-page {
    padding: 60px 0;
    background: #f8f9fa;
    min-height: 60vh;
}

.review-form-container {
    max-width: 600px;
    margin: 0 auto;
    background: white;
    padding: 40px;
    border-radius: 10px;
    box-shadow: 0 2px 20px rgba(0,0,0,0.1);
}

.review-form-container h1 {
    text-align: center;
    color: #2c3e50;
    margin-bottom: 30px;
}

.product-info {
    display: flex;
    gap: 20px;
    margin-bottom: 30px;
    padding: 20px;
    background: #f8f9fa;
    border-radius: 8px;
}

.product-info img {
    width: 100px;
    height: 100px;
    object-fit: cover;
    border-radius: 5px;
}

.product-details h2 {
    color: #2c3e50;
    margin-bottom: 10px;
    font-size: 1.2rem;
}

.product-details p {
    color: #7f8c8d;
    font-size: 0.95rem;
    line-height: 1.6;
}

.rating-stars {
    display: flex;
    flex-direction: row-reverse;
    justify-content: flex-end;
    gap: 5px;
}

.rating-stars input {
    display: none;
}

.rating-stars label {
    font-size: 2rem;
    color: #ddd;
    cursor: pointer;
    transition: color 0.3s;
}

.rating-stars label:hover,
.rating-stars label:hover ~ label,
.rating-stars input:checked ~ label {
    color: #f1c40f;
}

.btn-submit {
    width: 100%;
    padding: 15px;
    background: #3498db;
    color: white;
    border: none;
    border-radius: 5px;
    font-size: 1.1rem;
    cursor: pointer;
    transition: background 0.3s;
}

.btn-submit:hover {
    background: #2980b9;
}

@media (max-width: 768px) {
    .product-info {
        flex-direction: column;
        align-items: center;
        text-align: center;
    }
}
</style>

<?php require_once 'includes/footer.php'; ?>