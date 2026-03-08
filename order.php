<?php
require_once 'includes/config.php';

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    $_SESSION['error'] = "Please login to place an order";
    header('Location: login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
    exit();
}

$user_id = $_SESSION['user_id'];
$success_message = '';
$error_message = '';

// Get user details for pre-filling form
$user_query = "SELECT * FROM users WHERE id = $user_id";
$user_result = mysqli_query($conn, $user_query);
$user = mysqli_fetch_assoc($user_result);

// Handle order submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user_id = $_SESSION['user_id'];
    $phone = sanitize($_POST['phone']);
    $address = sanitize($_POST['address']);
    $delivery_date = sanitize($_POST['delivery_date']);
    $delivery_time = sanitize($_POST['delivery_time'] ?? 'any');
    $payment_method = sanitize($_POST['payment_method']);
    $special_instructions = sanitize($_POST['special_instructions']);
    
    // Validate phone number (Nepal format)
    if (!preg_match('/^[9][8][0-9]{8}$|^[9][7][0-9]{8}$/', $phone)) {
        $error_message = "Please enter a valid Nepali phone number (98XXXXXXXX or 97XXXXXXXX)";
    } else {
        // Begin transaction
        mysqli_begin_transaction($conn);
        
        try {
            // Get product details
            $product_id = (int)$_POST['product_id'];
            $quantity = (int)$_POST['quantity'];
            
            // Get product price and check stock
            $product_query = "SELECT * FROM products WHERE id = $product_id";
            $product_result = mysqli_query($conn, $product_query);
            $product = mysqli_fetch_assoc($product_result);
            
            if (!$product) {
                throw new Exception("Product not found");
            }
            
            if ($product['stock'] < $quantity) {
                throw new Exception("Insufficient stock. Only {$product['stock']} items available.");
            }
            
            // Get settings for delivery charge
            $settings_query = "SELECT * FROM settings WHERE id = 1";
            $settings_result = mysqli_query($conn, $settings_query);
            $settings = mysqli_fetch_assoc($settings_result);
            $delivery_charge = $settings['delivery_charge'] ?? 100;
            
            $subtotal = $product['price'] * $quantity;
            $total_amount = $subtotal + $delivery_charge;
            
            // Generate order number
            $order_number = generateOrderNumber();
            
            // Insert order
            $order_query = "INSERT INTO orders (
                user_id, order_number, subtotal, delivery_charge, total_amount, 
                payment_method, delivery_date, delivery_time, special_instructions, status, created_at
            ) VALUES (
                $user_id, '$order_number', $subtotal, $delivery_charge, $total_amount, 
                '$payment_method', '$delivery_date', '$delivery_time', '$special_instructions', 'pending', NOW()
            )";
            mysqli_query($conn, $order_query);
            $order_id = mysqli_insert_id($conn);
            
            // Insert order item
            $item_query = "INSERT INTO order_items (order_id, product_id, quantity, price) 
                          VALUES ($order_id, $product_id, $quantity, {$product['price']})";
            mysqli_query($conn, $item_query);
            
            // Update product stock
            $update_stock = "UPDATE products SET stock = stock - $quantity WHERE id = $product_id";
            mysqli_query($conn, $update_stock);
            
            // Update user's phone and address
            $update_user = "UPDATE users SET phone = '$phone', address = '$address' WHERE id = $user_id";
            mysqli_query($conn, $update_user);
            
            // Clear cart if user had this product in cart
            mysqli_query($conn, "DELETE FROM cart WHERE user_id = $user_id AND product_id = $product_id");
            
            mysqli_commit($conn);
            
            // Send confirmation email
            $subject = "Order Confirmation - $order_number";
            $email_message = "Dear {$user['username']},\n\n";
            $email_message .= "Thank you for your order! Your order has been placed successfully.\n\n";
            $email_message .= "Order Number: $order_number\n";
            $email_message .= "Product: {$product['name']}\n";
            $email_message .= "Quantity: $quantity\n";
            $email_message .= "Total Amount: NPR " . number_format($total_amount) . "\n";
            $email_message .= "Delivery Date: " . date('F j, Y', strtotime($delivery_date)) . "\n\n";
            $email_message .= "We will notify you when your order is processed.\n";
            $email_message .= "Thank you for shopping with " . SITE_NAME . "!";
            
            sendEmailNotification($user['email'], $subject, $email_message);
            
            // Redirect to success page
            $_SESSION['order_success'] = $order_number;
            header('Location: order-success.php');
            exit();
            
        } catch (Exception $e) {
            mysqli_rollback($conn);
            $error_message = "Error placing order: " . $e->getMessage();
        }
    }
}

// Get product details if product ID is provided
$product_id = isset($_GET['product']) ? (int)$_GET['product'] : 0;
$product = null;
if ($product_id) {
    $query = "SELECT * FROM products WHERE id = $product_id";
    $result = mysqli_query($conn, $query);
    $product = mysqli_fetch_assoc($result);
    
    if (!$product) {
        header('Location: products.php');
        exit();
    }
    
    // Get product images
    $product_images = [];
    if (!empty($product['images'])) {
        $product_images = json_decode($product['images'], true);
    } elseif (!empty($product['image'])) {
        $product_images = [$product['image']];
    }
}

require_once 'includes/header.php';
?>

<div class="order-page">
    <div class="container">
        <!-- Breadcrumb -->
        <div class="breadcrumb">
            <a href="index.php"><i class="fas fa-home"></i> Home</a>
            <i class="fas fa-chevron-right"></i>
            <a href="products.php">Products</a>
            <i class="fas fa-chevron-right"></i>
            <span>Place Order</span>
        </div>
        
        <div class="order-header">
            <h1><i class="fas fa-shopping-cart"></i> Place Your Order</h1>
            <p>Complete the form below to confirm your order</p>
        </div>
        
        <?php if($success_message): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?php echo $success_message; ?>
            </div>
        <?php endif; ?>
        
        <?php if($error_message): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error_message; ?>
            </div>
        <?php endif; ?>
        
        <?php if($product): ?>
            <div class="order-grid">
                <!-- Order Form -->
                <div class="order-form-container">
                    <form method="POST" action="" class="order-form" id="orderForm">
                        <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                        
                        <!-- Product Summary -->
                        <div class="form-section">
                            <h2><i class="fas fa-box"></i> Product Summary</h2>
                            <div class="product-summary-card">
                                <div class="product-summary-image">
                                    <img src="assets/images/products/<?php echo $product_images[0] ?? 'default-product.jpg'; ?>" 
                                         alt="<?php echo htmlspecialchars($product['name']); ?>">
                                </div>
                                <div class="product-summary-details">
                                    <h3><?php echo htmlspecialchars($product['name']); ?></h3>
                                    <p class="product-price">NPR <?php echo number_format($product['price']); ?></p>
                                    <p class="product-stock <?php echo $product['stock'] > 0 ? 'in-stock' : 'out-of-stock'; ?>">
                                        <i class="fas <?php echo $product['stock'] > 0 ? 'fa-check-circle' : 'fa-times-circle'; ?>"></i>
                                        <?php echo $product['stock'] > 0 ? $product['stock'] . ' items available' : 'Out of Stock'; ?>
                                    </p>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Quantity Section -->
                        <div class="form-section">
                            <h2><i class="fas fa-sort-numeric-up"></i> Quantity</h2>
                            <div class="quantity-selector">
                                <button type="button" class="qty-btn minus" onclick="decreaseQuantity()">−</button>
                                <input type="number" id="quantity" name="quantity" 
                                       value="1" min="1" max="<?php echo $product['stock']; ?>" 
                                       readonly onchange="updateTotal()">
                                <button type="button" class="qty-btn plus" onclick="increaseQuantity(<?php echo $product['stock']; ?>)">+</button>
                                <span class="available-stock"><?php echo $product['stock']; ?> available</span>
                            </div>
                        </div>
                        
                        <!-- Contact Information -->
                        <div class="form-section">
                            <h2><i class="fas fa-address-book"></i> Contact Information</h2>
                            
                            <div class="form-group">
                                <label for="phone">
                                    <i class="fas fa-phone"></i> Phone Number <span class="required">*</span>
                                </label>
                                <input type="tel" id="phone" name="phone" 
                                       value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>"
                                       placeholder="98XXXXXXXX" required
                                       onkeyup="validatePhone(this.value)">
                                <small class="input-hint" id="phone-hint"></small>
                            </div>
                            
                            <div class="form-group">
                                <label for="address">
                                    <i class="fas fa-map-marker-alt"></i> Delivery Address <span class="required">*</span>
                                </label>
                                <textarea id="address" name="address" rows="3" required><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
                            </div>
                        </div>
                        
                        <!-- Delivery Information -->
                        <div class="form-section">
                            <h2><i class="fas fa-truck"></i> Delivery Information</h2>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="delivery_date">
                                        <i class="fas fa-calendar-alt"></i> Preferred Date <span class="required">*</span>
                                    </label>
                                    <input type="date" id="delivery_date" name="delivery_date" 
                                           min="<?php echo date('Y-m-d', strtotime('+2 days')); ?>" 
                                           max="<?php echo date('Y-m-d', strtotime('+30 days')); ?>" 
                                           value="<?php echo date('Y-m-d', strtotime('+3 days')); ?>" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="delivery_time">
                                        <i class="fas fa-clock"></i> Preferred Time
                                    </label>
                                    <select id="delivery_time" name="delivery_time">
                                        <option value="morning">Morning (9 AM - 12 PM)</option>
                                        <option value="afternoon">Afternoon (12 PM - 3 PM)</option>
                                        <option value="evening">Evening (3 PM - 6 PM)</option>
                                        <option value="any" selected>Any Time</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Payment Method -->
                        <div class="form-section">
                            <h2><i class="fas fa-credit-card"></i> Payment Method</h2>
                            
                            <div class="payment-options">
                                <label class="payment-option">
                                    <input type="radio" name="payment_method" value="cash" checked>
                                    <div class="payment-card">
                                        <i class="fas fa-money-bill-wave"></i>
                                        <div>
                                            <strong>Cash on Delivery</strong>
                                            <small>Pay when you receive your order</small>
                                        </div>
                                    </div>
                                </label>
                                
                                <label class="payment-option">
                                    <input type="radio" name="payment_method" value="esewa">
                                    <div class="payment-card">
                                        <i class="fas fa-mobile-alt"></i>
                                        <div>
                                            <strong>eSewa</strong>
                                            <small>Pay via eSewa mobile wallet</small>
                                        </div>
                                    </div>
                                </label>
                                
                                <label class="payment-option">
                                    <input type="radio" name="payment_method" value="khalti">
                                    <div class="payment-card">
                                        <i class="fas fa-mobile-alt"></i>
                                        <div>
                                            <strong>Khalti</strong>
                                            <small>Pay via Khalti digital wallet</small>
                                        </div>
                                    </div>
                                </label>
                                
                                <label class="payment-option">
                                    <input type="radio" name="payment_method" value="bank">
                                    <div class="payment-card">
                                        <i class="fas fa-university"></i>
                                        <div>
                                            <strong>Bank Transfer</strong>
                                            <small>Transfer to our bank account</small>
                                        </div>
                                    </div>
                                </label>
                            </div>
                        </div>
                        
                        <!-- Special Instructions -->
                        <div class="form-section">
                            <h2><i class="fas fa-sticky-note"></i> Additional Information</h2>
                            
                            <div class="form-group">
                                <label for="special_instructions">Special Instructions (Optional)</label>
                                <textarea id="special_instructions" name="special_instructions" rows="3" 
                                          placeholder="Any special requests or instructions for delivery..."></textarea>
                            </div>
                        </div>
                        
                        <!-- Terms and Conditions -->
                        <div class="terms-group">
                            <label class="checkbox-container">
                                <input type="checkbox" id="terms" name="terms" required>
                                <span class="checkmark"></span>
                                I confirm that the information provided is accurate and I agree to the 
                                <a href="terms.php" target="_blank">Terms & Conditions</a>
                            </label>
                        </div>
                        
                        <button type="submit" class="btn-place-order" id="submitBtn">
                            <i class="fas fa-check-circle"></i> Place Order
                        </button>
                    </form>
                </div>
                
                <!-- Order Summary Sidebar -->
                <div class="order-summary">
                    <h2>Order Summary</h2>
                    
                    <div class="summary-items">
                        <div class="summary-item">
                            <span class="item-name"><?php echo htmlspecialchars($product['name']); ?></span>
                            <span class="item-price">NPR <?php echo number_format($product['price']); ?></span>
                        </div>
                    </div>
                    
                    <div class="summary-row">
                        <span>Subtotal</span>
                        <span id="subtotal">NPR <?php echo number_format($product['price']); ?></span>
                    </div>
                    
                   
                    
                    <div class="summary-row total">
                        <span>Total</span>
                        <span id="total">NPR <?php echo number_format($product['price'] + 00); ?></span>
                    </div>
                    
                    <div class="summary-notes">
                        <p><i class="fas fa-info-circle"></i> Delivery all over the nepal</p>
                        
                        <p><i class="fas fa-shield-alt"></i> Secure payment guaranteed</p>
                    </div>
                    
                    <!-- Need Help -->
                    <div class="help-card">
                        <h4>Need Help?</h4>
                        <p>Contact our customer support</p>
                        <div class="help-links">
                            <a href="tel:+9779851172919"><i class="fas fa-phone"></i> Call Us</a>
                            <a href="mailto:kosps33@gmail.com"><i class="fas fa-envelope"></i> Email</a>
                        </div>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="no-product">
                <i class="fas fa-box-open"></i>
                <h2>No Product Selected</h2>
                <p>Please select a product to place an order.</p>
                <a href="products.php" class="btn btn-primary">Browse Products</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<style>
.order-page {
    padding: 40px 0;
    background: #f8f9fa;
    min-height: 80vh;
}

.container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 20px;
}

/* Breadcrumb */
.breadcrumb {
    margin-bottom: 30px;
    color: #7f8c8d;
    font-size: 0.95rem;
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
}

.breadcrumb a {
    color: #c9a96b;
    text-decoration: none;
    transition: color 0.3s;
}

.breadcrumb a:hover {
    color: #b89456;
    text-decoration: underline;
}

.breadcrumb i {
    font-size: 0.8rem;
    color: #c9a96b;
}

/* Order Header */
.order-header {
    text-align: center;
    margin-bottom: 40px;
}

.order-header h1 {
    font-size: 2.5rem;
    color: #2c3e50;
    margin-bottom: 10px;
}

.order-header h1 i {
    color: #c9a96b;
}

.order-header p {
    color: #7f8c8d;
    font-size: 1.1rem;
}

/* Order Grid */
.order-grid {
    display: grid;
    grid-template-columns: 1fr 350px;
    gap: 30px;
}

/* Order Form Container */
.order-form-container {
    background: white;
    border-radius: 15px;
    padding: 30px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.1);
}

.form-section {
    margin-bottom: 30px;
    padding-bottom: 30px;
    border-bottom: 1px solid #ecf0f1;
}

.form-section:last-child {
    border-bottom: none;
    margin-bottom: 0;
    padding-bottom: 0;
}

.form-section h2 {
    color: #2c3e50;
    font-size: 1.3rem;
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.form-section h2 i {
    color: #c9a96b;
}

/* Product Summary Card */
.product-summary-card {
    display: flex;
    gap: 20px;
    background: #f8f9fa;
    border-radius: 10px;
    padding: 20px;
}

.product-summary-image {
    width: 100px;
    height: 100px;
    border-radius: 8px;
    overflow: hidden;
}

.product-summary-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.product-summary-details h3 {
    color: #2c3e50;
    margin-bottom: 8px;
}

.product-price {
    font-size: 1.2rem;
    font-weight: 700;
    color: #e74c3c;
    margin-bottom: 5px;
}

.product-stock {
    font-size: 0.9rem;
}

.product-stock.in-stock {
    color: #27ae60;
}

.product-stock.out-of-stock {
    color: #e74c3c;
}

/* Quantity Selector */
.quantity-selector {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
}

.qty-btn {
    width: 40px;
    height: 40px;
    background: #c9a96b;
    color: white;
    border: none;
    border-radius: 5px;
    font-size: 1.2rem;
    cursor: pointer;
    transition: all 0.3s;
}

.qty-btn:hover {
    background: #b89456;
}

.qty-btn:active {
    transform: scale(0.95);
}

.quantity-selector input {
    width: 80px;
    height: 40px;
    text-align: center;
    border: 2px solid #e0e0e0;
    border-radius: 5px;
    font-size: 1rem;
    background: white;
}

.available-stock {
    color: #7f8c8d;
    font-size: 0.9rem;
    margin-left: 10px;
}

/* Form Groups */
.form-group {
    margin-bottom: 20px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    color: #2c3e50;
    font-weight: 600;
}

.form-group label i {
    color: #c9a96b;
    margin-right: 5px;
}

.required {
    color: #e74c3c;
}

.form-group input,
.form-group select,
.form-group textarea {
    width: 100%;
    padding: 12px 15px;
    border: 2px solid #e0e0e0;
    border-radius: 8px;
    font-size: 1rem;
    transition: all 0.3s;
}

.form-group input:focus,
.form-group select:focus,
.form-group textarea:focus {
    outline: none;
    border-color: #c9a96b;
    box-shadow: 0 0 0 3px rgba(201, 169, 107, 0.1);
}

.form-group input.error {
    border-color: #e74c3c;
}

.form-group input.valid {
    border-color: #27ae60;
}

.input-hint {
    display: block;
    margin-top: 5px;
    font-size: 0.85rem;
}

.input-hint.success {
    color: #27ae60;
}

.input-hint.error {
    color: #e74c3c;
}

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
}

/* Payment Options */
.payment-options {
    display: grid;
    gap: 15px;
}

.payment-option {
    cursor: pointer;
}

.payment-option input[type="radio"] {
    display: none;
}

.payment-card {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 15px;
    border: 2px solid #e0e0e0;
    border-radius: 8px;
    transition: all 0.3s;
}

.payment-option input[type="radio"]:checked + .payment-card {
    border-color: #c9a96b;
    background: #f8f4ed;
}

.payment-card i {
    font-size: 1.5rem;
    color: #c9a96b;
}

.payment-card strong {
    display: block;
    color: #2c3e50;
    margin-bottom: 3px;
}

.payment-card small {
    color: #7f8c8d;
    font-size: 0.85rem;
}

/* Terms Group */
.terms-group {
    margin: 25px 0;
}

.checkbox-container {
    display: flex;
    align-items: center;
    gap: 10px;
    cursor: pointer;
    color: #7f8c8d;
}

.checkbox-container a {
    color: #c9a96b;
    text-decoration: none;
}

.checkbox-container a:hover {
    text-decoration: underline;
}

.checkbox-container input[type="checkbox"] {
    width: 18px;
    height: 18px;
    accent-color: #c9a96b;
}

/* Place Order Button */
.btn-place-order {
    width: 100%;
    padding: 15px;
    background: #27ae60;
    color: white;
    border: none;
    border-radius: 8px;
    font-size: 1.1rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
}

.btn-place-order:hover {
    background: #229954;
    transform: translateY(-2px);
    box-shadow: 0 5px 20px rgba(39, 174, 96, 0.3);
}

.btn-place-order:disabled {
    background: #bdc3c7;
    cursor: not-allowed;
    transform: none;
}

/* Order Summary Sidebar */
.order-summary {
    background: white;
    border-radius: 15px;
    padding: 25px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.1);
    position: sticky;
    top: 140px;
    height: fit-content;
}

.order-summary h2 {
    color: #2c3e50;
    margin-bottom: 20px;
    padding-bottom: 15px;
    border-bottom: 2px solid #ecf0f1;
}

.summary-items {
    margin-bottom: 20px;
    max-height: 200px;
    overflow-y: auto;
}

.summary-item {
    display: flex;
    justify-content: space-between;
    padding: 10px 0;
    border-bottom: 1px solid #ecf0f1;
}

.summary-item:last-child {
    border-bottom: none;
}

.item-name {
    color: #2c3e50;
}

.item-price {
    font-weight: 600;
    color: #e74c3c;
}

.summary-row {
    display: flex;
    justify-content: space-between;
    padding: 10px 0;
    color: #7f8c8d;
}

.summary-row.total {
    font-size: 1.2rem;
    font-weight: 700;
    color: #2c3e50;
    border-top: 2px solid #ecf0f1;
    margin-top: 10px;
    padding-top: 15px;
}

.summary-notes {
    margin: 20px 0;
    padding: 15px;
    background: #f8f9fa;
    border-radius: 8px;
}

.summary-notes p {
    color: #7f8c8d;
    margin: 5px 0;
    font-size: 0.9rem;
}

.summary-notes i {
    color: #c9a96b;
    margin-right: 5px;
}

/* Help Card */
.help-card {
    margin-top: 20px;
    padding: 20px;
    background: linear-gradient(135deg, #1a2634 0%, #2c3e50 100%);
    border-radius: 10px;
    color: white;
}

.help-card h4 {
    color: white;
    margin-bottom: 10px;
}

.help-card p {
    color: rgba(255,255,255,0.8);
    margin-bottom: 15px;
}

.help-links {
    display: flex;
    gap: 15px;
}

.help-links a {
    flex: 1;
    padding: 8px;
    background: rgba(255,255,255,0.2);
    color: white;
    text-decoration: none;
    text-align: center;
    border-radius: 5px;
    transition: all 0.3s;
}

.help-links a:hover {
    background: #c9a96b;
    transform: translateY(-2px);
}

/* No Product */
.no-product {
    text-align: center;
    padding: 80px 20px;
    background: white;
    border-radius: 15px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.1);
}

.no-product i {
    font-size: 5rem;
    color: #c9a96b;
    margin-bottom: 20px;
}

.no-product h2 {
    color: #2c3e50;
    margin-bottom: 15px;
}

.no-product p {
    color: #7f8c8d;
    margin-bottom: 30px;
}

/* Alert Messages */
.alert {
    padding: 15px 20px;
    border-radius: 8px;
    margin-bottom: 25px;
    display: flex;
    align-items: center;
    gap: 10px;
    animation: slideIn 0.3s ease;
}

@keyframes slideIn {
    from {
        transform: translateY(-20px);
        opacity: 0;
    }
    to {
        transform: translateY(0);
        opacity: 1;
    }
}

.alert-success {
    background: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
}

.alert-error {
    background: #f8d7da;
    color: #721c24;
    border: 1px solid #f5c6cb;
}

/* Responsive */
@media (max-width: 992px) {
    .order-grid {
        grid-template-columns: 1fr;
    }
    
    .order-summary {
        position: static;
    }
}

@media (max-width: 768px) {
    .order-header h1 {
        font-size: 2rem;
    }
    
    .product-summary-card {
        flex-direction: column;
        align-items: center;
        text-align: center;
    }
    
    .form-row {
        grid-template-columns: 1fr;
    }
    
    .payment-card {
        flex-direction: column;
        text-align: center;
    }
    
    .help-links {
        flex-direction: column;
    }
}

@media (max-width: 480px) {
    .quantity-selector {
        justify-content: center;
    }
}
</style>

<script>
// Quantity controls
function decreaseQuantity() {
    const input = document.getElementById('quantity');
    let value = parseInt(input.value);
    if (value > 1) {
        input.value = value - 1;
        updateTotal();
    }
}

function increaseQuantity(max) {
    const input = document.getElementById('quantity');
    let value = parseInt(input.value);
    if (value < max) {
        input.value = value + 1;
        updateTotal();
    }
}

// Update total based on quantity
function updateTotal() {
    const quantity = parseInt(document.getElementById('quantity').value);
    const price = <?php echo $product['price']; ?>;
    const deliveryCharge = 100;
    
    const subtotal = price * quantity;
    const total = subtotal + deliveryCharge;
    
    document.getElementById('subtotal').innerHTML = 'NPR ' + subtotal.toLocaleString();
    document.getElementById('total').innerHTML = 'NPR ' + total.toLocaleString();
}

// Validate phone number
function validatePhone(phone) {
    const hint = document.getElementById('phone-hint');
    const input = document.getElementById('phone');
    const pattern = /^[9][8][0-9]{8}$|^[9][7][0-9]{8}$/;
    
    if (phone.length === 0) {
        hint.innerHTML = '';
        input.classList.remove('error', 'valid');
    } else if (pattern.test(phone)) {
        hint.innerHTML = '✓ Valid phone number';
        hint.className = 'input-hint success';
        input.classList.add('valid');
        input.classList.remove('error');
    } else {
        hint.innerHTML = '✗ Please enter a valid Nepali phone number';
        hint.className = 'input-hint error';
        input.classList.add('error');
        input.classList.remove('valid');
    }
}

// Form validation
document.getElementById('orderForm').addEventListener('submit', function(e) {
    const phone = document.getElementById('phone').value;
    const address = document.getElementById('address').value;
    const deliveryDate = document.getElementById('delivery_date').value;
    const paymentMethod = document.querySelector('input[name="payment_method"]:checked');
    const terms = document.getElementById('terms').checked;
    
    if (!phone || !address || !deliveryDate || !paymentMethod) {
        e.preventDefault();
        alert('Please fill in all required fields');
        return;
    }
    
    if (!terms) {
        e.preventDefault();
        alert('Please agree to the Terms & Conditions');
        return;
    }
    
    // Disable button to prevent double submission
    document.getElementById('submitBtn').disabled = true;
    document.getElementById('submitBtn').innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
});

// Auto-hide alerts after 5 seconds
setTimeout(function() {
    document.querySelectorAll('.alert').forEach(function(alert) {
        alert.style.transition = 'opacity 0.5s';
        alert.style.opacity = '0';
        setTimeout(function() {
            alert.style.display = 'none';
        }, 500);
    });
}, 5000);
</script>

<?php require_once 'includes/footer.php'; ?>