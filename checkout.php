<?php
require_once 'includes/config.php';

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php?redirect=checkout.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Get user details
$user_query = "SELECT * FROM users WHERE id = $user_id";
$user_result = mysqli_query($conn, $user_query);
$user = mysqli_fetch_assoc($user_result);

// Get cart items
$cart_query = "SELECT c.*, p.name, p.price, p.image, p.stock 
               FROM cart c 
               JOIN products p ON c.product_id = p.id 
               WHERE c.user_id = $user_id";
$cart_result = mysqli_query($conn, $cart_query);

if (mysqli_num_rows($cart_result) == 0) {
    header('Location: cart.php');
    exit();
}

// Calculate totals
$subtotal = 0;
$delivery_charge = 100;
$cart_items = [];
$discount = 0;

while($item = mysqli_fetch_assoc($cart_result)) {
    $subtotal += $item['price'] * $item['quantity'];
    $cart_items[] = $item;
}

// Handle coupon application
if (isset($_POST['apply_coupon'])) {
    $coupon_code = strtoupper(sanitize($_POST['coupon_code']));
    
    // Check if coupon exists and is valid
    $coupon_query = "SELECT * FROM coupons WHERE code = '$coupon_code' 
                     AND status = 'active' 
                     AND start_date <= NOW() 
                     AND end_date >= NOW()
                     AND (usage_limit IS NULL OR usage_limit > (SELECT COUNT(*) FROM coupon_usage WHERE coupon_id = coupons.id))";
    $coupon_result = mysqli_query($conn, $coupon_query);
    
    if (mysqli_num_rows($coupon_result) > 0) {
        $coupon = mysqli_fetch_assoc($coupon_result);
        
        // Check user usage
        $user_usage_query = "SELECT COUNT(*) as used FROM coupon_usage 
                            WHERE coupon_id = {$coupon['id']} AND user_id = $user_id";
        $user_usage_result = mysqli_query($conn, $user_usage_query);
        $user_usage = mysqli_fetch_assoc($user_usage_result);
        
        if ($user_usage['used'] < $coupon['usage_per_user']) {
            // Check minimum order
            if ($subtotal >= $coupon['min_order_amount']) {
                // Calculate discount
                if ($coupon['discount_type'] == 'percentage') {
                    $discount = ($subtotal * $coupon['discount_value'] / 100);
                    if ($coupon['max_discount_amount'] && $discount > $coupon['max_discount_amount']) {
                        $discount = $coupon['max_discount_amount'];
                    }
                } else {
                    $discount = $coupon['discount_value'];
                }
                
                $_SESSION['applied_coupon'] = [
                    'id' => $coupon['id'],
                    'code' => $coupon['code'],
                    'discount' => $discount
                ];
                
                $success = "Coupon applied successfully!";
            } else {
                $error = "Minimum order amount for this coupon is NPR " . number_format($coupon['min_order_amount']);
            }
        } else {
            $error = "You have already used this coupon the maximum number of times.";
        }
    } else {
        $error = "Invalid or expired coupon code.";
    }
}

// Get applied coupon from session
if (isset($_SESSION['applied_coupon'])) {
    $discount = $_SESSION['applied_coupon']['discount'];
    $applied_coupon_code = $_SESSION['applied_coupon']['code'];
}

$total = $subtotal + $delivery_charge - $discount;

// Handle order placement
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['place_order'])) {
    $phone = sanitize($_POST['phone']);
    $address = sanitize($_POST['address']);
    $delivery_date = sanitize($_POST['delivery_date']);
    $delivery_time = sanitize($_POST['delivery_time']);
    $payment_method = sanitize($_POST['payment_method']);
    $special_instructions = sanitize($_POST['special_instructions']);
    
    // Validate phone number
    if (!preg_match('/^[9][8][0-9]{8}$|^[9][7][0-9]{8}$/', $phone)) {
        $error = "Please enter a valid Nepali phone number (98XXXXXXXX or 97XXXXXXXX)";
    } else {
        // Begin transaction
        mysqli_begin_transaction($conn);
        
        try {
            // Generate order number
            $order_number = generateOrderNumber();
            
            // Insert order with discount
            $final_total = $subtotal + $delivery_charge - $discount;
            $coupon_code = isset($_SESSION['applied_coupon']) ? $_SESSION['applied_coupon']['code'] : 'NULL';
            $coupon_id = isset($_SESSION['applied_coupon']) ? $_SESSION['applied_coupon']['id'] : 'NULL';
            
            $order_query = "INSERT INTO orders (user_id, order_number, total_amount, discount_amount, final_amount, 
                          payment_method, coupon_code, status, delivery_date, delivery_time, special_instructions) 
                          VALUES ($user_id, '$order_number', $subtotal, $discount, $final_total, 
                          '$payment_method', '$coupon_code', 'pending', '$delivery_date', '$delivery_time', '$special_instructions')";
            mysqli_query($conn, $order_query);
            $order_id = mysqli_insert_id($conn);
            
            // Insert order items and update stock
            foreach ($cart_items as $item) {
                $item_query = "INSERT INTO order_items (order_id, product_id, quantity, price) 
                              VALUES ($order_id, {$item['product_id']}, {$item['quantity']}, {$item['price']})";
                mysqli_query($conn, $item_query);
                
                // Update product stock
                $update_stock = "UPDATE products SET stock = stock - {$item['quantity']} WHERE id = {$item['product_id']}";
                mysqli_query($conn, $update_stock);
            }
            
            // Record coupon usage if applied
            if (isset($_SESSION['applied_coupon'])) {
                $usage_query = "INSERT INTO coupon_usage (coupon_id, user_id, order_id) 
                               VALUES ({$_SESSION['applied_coupon']['id']}, $user_id, $order_id)";
                mysqli_query($conn, $usage_query);
            }
            
            // Update user's phone and address
            $update_user = "UPDATE users SET phone = '$phone', address = '$address' WHERE id = $user_id";
            mysqli_query($conn, $update_user);
            
            // Clear cart
            $clear_cart = "DELETE FROM cart WHERE user_id = $user_id";
            mysqli_query($conn, $clear_cart);
            
            // Clear session coupon
            unset($_SESSION['applied_coupon']);
            
            // Send email notification
            $email_subject = "Order Confirmation - $order_number";
            $email_message = "Thank you for your order! Your order number is $order_number. Total amount: NPR $final_total";
            sendEmailNotification($user['email'], $email_subject, $email_message);
            
            mysqli_commit($conn);
            
            // Redirect to order confirmation
            $_SESSION['order_success'] = $order_number;
            header('Location: order-success.php');
            exit();
            
        } catch (Exception $e) {
            mysqli_rollback($conn);
            $error = "Error placing order: " . $e->getMessage();
        }
    }
}

require_once 'includes/header.php';
?>

<div class="checkout-page">
    <div class="container">
        <h1>Checkout</h1>
        
        <div class="checkout-steps">
            <div class="step active">
                <span class="step-number">1</span>
                <span class="step-label">Cart Review</span>
            </div>
            <div class="step active">
                <span class="step-number">2</span>
                <span class="step-label">Checkout</span>
            </div>
            <div class="step">
                <span class="step-number">3</span>
                <span class="step-label">Payment</span>
            </div>
            <div class="step">
                <span class="step-number">4</span>
                <span class="step-label">Confirmation</span>
            </div>
        </div>
        
        <?php if($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <div class="checkout-grid">
            <div class="checkout-form">
                <form method="POST" action="" id="checkoutForm">
                    <div class="form-section">
                        <h3>Contact Information</h3>
                        <div class="form-group">
                            <label for="email">Email</label>
                            <input type="email" id="email" value="<?php echo $user['email']; ?>" readonly>
                        </div>
                        
                        <div class="form-group">
                            <label for="phone">Phone Number *</label>
                            <input type="tel" id="phone" name="phone" 
                                   value="<?php echo $user['phone']; ?>" 
                                   placeholder="98XXXXXXXX" required>
                            <small>Format: 98XXXXXXXX or 97XXXXXXXX</small>
                        </div>
                    </div>
                    
                    <div class="form-section">
                        <h3>Delivery Address</h3>
                        <div class="form-group">
                            <label for="address">Full Address *</label>
                            <textarea id="address" name="address" rows="3" required><?php echo $user['address']; ?></textarea>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="delivery_date">Preferred Delivery Date *</label>
                                <input type="date" id="delivery_date" name="delivery_date" 
                                       min="<?php echo date('Y-m-d', strtotime('+2 days')); ?>" 
                                       max="<?php echo date('Y-m-d', strtotime('+30 days')); ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="delivery_time">Preferred Delivery Time</label>
                                <select id="delivery_time" name="delivery_time">
                                    <option value="morning">Morning (9 AM - 12 PM)</option>
                                    <option value="afternoon">Afternoon (12 PM - 3 PM)</option>
                                    <option value="evening">Evening (3 PM - 6 PM)</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-section">
                        <h3>Payment Method</h3>
                        <div class="payment-options">
                            <label class="payment-option">
                                <input type="radio" name="payment_method" value="cash" checked>
                                <div class="payment-detail">
                                    <i class="fas fa-money-bill-wave"></i>
                                    <div>
                                        <strong>Cash on Delivery</strong>
                                        <small>Pay when you receive your order</small>
                                    </div>
                                </div>
                            </label>
                            
                            <label class="payment-option">
                                <input type="radio" name="payment_method" value="esewa">
                                <div class="payment-detail">
                                    <i class="fas fa-mobile-alt"></i>
                                    <div>
                                        <strong>eSewa</strong>
                                        <small>Pay via eSewa mobile wallet</small>
                                    </div>
                                </div>
                            </label>
                            
                            <label class="payment-option">
                                <input type="radio" name="payment_method" value="khalti">
                                <div class="payment-detail">
                                    <i class="fas fa-mobile-alt"></i>
                                    <div>
                                        <strong>Khalti</strong>
                                        <small>Pay via Khalti digital wallet</small>
                                    </div>
                                </div>
                            </label>
                            
                            <label class="payment-option">
                                <input type="radio" name="payment_method" value="bank">
                                <div class="payment-detail">
                                    <i class="fas fa-university"></i>
                                    <div>
                                        <strong>Bank Transfer</strong>
                                        <small>Transfer to our bank account</small>
                                    </div>
                                </div>
                            </label>
                        </div>
                    </div>
                    
                    <div class="form-section">
                        <h3>Additional Information</h3>
                        <div class="form-group">
                            <label for="special_instructions">Special Instructions (Optional)</label>
                            <textarea id="special_instructions" name="special_instructions" rows="3" 
                                      placeholder="Any special requests or instructions for delivery..."></textarea>
                        </div>
                    </div>
                </form>
            </div>
            
            <div class="order-summary">
                <h3>Your Order</h3>
                
                <!-- Coupon Code Section -->
                <div class="coupon-section">
                    <form method="POST" action="" class="coupon-form">
                        <div class="coupon-input-group">
                            <input type="text" name="coupon_code" placeholder="Enter coupon code" 
                                   value="<?php echo isset($applied_coupon_code) ? $applied_coupon_code : ''; ?>">
                            <button type="submit" name="apply_coupon" class="btn-apply">Apply</button>
                        </div>
                    </form>
                </div>
                
                <div class="order-items">
                    <?php foreach($cart_items as $item): ?>
                        <div class="order-item">
                            <img src="assets/images/products/<?php echo $item['image'] ?: 'default-product.jpg'; ?>" 
                                 alt="<?php echo $item['name']; ?>">
                            <div class="item-details">
                                <h4><?php echo $item['name']; ?></h4>
                                <div class="item-meta">
                                    <span>Qty: <?php echo $item['quantity']; ?></span>
                                    <span>NPR <?php echo number_format($item['price'] * $item['quantity']); ?></span>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <div class="summary-totals">
                    <div class="summary-row">
                        <span>Subtotal</span>
                        <span>NPR <?php echo number_format($subtotal); ?></span>
                    </div>
                    
                    <?php if($discount > 0): ?>
                        <div class="summary-row discount">
                            <span>Discount (<?php echo $applied_coupon_code; ?>)</span>
                            <span>-NPR <?php echo number_format($discount); ?></span>
                        </div>
                    <?php endif; ?>
                    
                    <div class="summary-row">
                        <span>Delivery Charge</span>
                        <span>NPR <?php echo number_format($delivery_charge); ?></span>
                    </div>
                    
                    <div class="summary-row total">
                        <span>Total</span>
                        <span>NPR <?php echo number_format($total); ?></span>
                    </div>
                </div>
                
                <button type="submit" name="place_order" form="checkoutForm" class="btn-place-order">
                    <i class="fas fa-check-circle"></i> Place Order
                </button>
                
                <p class="terms">
                    By placing your order, you agree to our 
                    <a href="terms.php">Terms and Conditions</a> and 
                    <a href="privacy.php">Privacy Policy</a>.
                </p>
            </div>
        </div>
    </div>
</div>

<style>
.checkout-page {
    padding: 40px 0;
    background: #f8f9fa;
}

.checkout-steps {
    display: flex;
    justify-content: space-between;
    margin: 40px 0;
    position: relative;
}

.checkout-steps::before {
    content: '';
    position: absolute;
    top: 25px;
    left: 0;
    right: 0;
    height: 2px;
    background: #e0e0e0;
    z-index: 1;
}

.step {
    position: relative;
    z-index: 2;
    background: #f8f9fa;
    padding: 0 20px;
    text-align: center;
}

.step-number {
    display: block;
    width: 50px;
    height: 50px;
    background: #e0e0e0;
    color: #7f8c8d;
    border-radius: 50%;
    line-height: 50px;
    font-size: 1.2rem;
    font-weight: bold;
    margin: 0 auto 10px;
}

.step.active .step-number {
    background: #27ae60;
    color: white;
}

.step-label {
    color: #7f8c8d;
    font-size: 0.9rem;
}

.step.active .step-label {
    color: #27ae60;
    font-weight: 600;
}

.checkout-grid {
    display: grid;
    grid-template-columns: 1fr 400px;
    gap: 30px;
}

.checkout-form {
    background: white;
    padding: 30px;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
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

.form-section h3 {
    color: #2c3e50;
    margin-bottom: 20px;
}

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 15px;
}

.form-group {
    margin-bottom: 15px;
}

.form-group label {
    display: block;
    margin-bottom: 5px;
    color: #2c3e50;
    font-weight: 500;
}

.form-group input,
.form-group select,
.form-group textarea {
    width: 100%;
    padding: 12px;
    border: 2px solid #e0e0e0;
    border-radius: 5px;
    font-size: 1rem;
    transition: border-color 0.3s;
}

.form-group input:focus,
.form-group select:focus,
.form-group textarea:focus {
    outline: none;
    border-color: #3498db;
}

.form-group small {
    display: block;
    margin-top: 5px;
    color: #7f8c8d;
    font-size: 0.85rem;
}

.payment-options {
    display: grid;
    gap: 15px;
}

.payment-option {
    display: block;
    padding: 15px;
    border: 2px solid #e0e0e0;
    border-radius: 8px;
    cursor: pointer;
    transition: all 0.3s;
}

.payment-option:hover {
    border-color: #3498db;
}

.payment-option input[type="radio"] {
    display: none;
}

.payment-option input[type="radio"]:checked + .payment-detail {
    color: #3498db;
}

.payment-detail {
    display: flex;
    align-items: center;
    gap: 15px;
}

.payment-detail i {
    font-size: 1.5rem;
    width: 30px;
    color: #7f8c8d;
}

.payment-detail small {
    display: block;
    color: #95a5a6;
    font-size: 0.85rem;
}

.order-summary {
    background: white;
    padding: 25px;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    position: sticky;
    top: 20px;
    height: fit-content;
}

.coupon-section {
    margin-bottom: 20px;
    padding-bottom: 20px;
    border-bottom: 1px solid #ecf0f1;
}

.coupon-input-group {
    display: flex;
    gap: 10px;
}

.coupon-input-group input {
    flex: 1;
    padding: 10px;
    border: 2px solid #e0e0e0;
    border-radius: 5px;
    font-size: 0.95rem;
}

.btn-apply {
    padding: 10px 20px;
    background: #3498db;
    color: white;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    transition: background 0.3s;
}

.btn-apply:hover {
    background: #2980b9;
}

.order-items {
    max-height: 400px;
    overflow-y: auto;
    margin: 20px 0;
}

.order-item {
    display: flex;
    gap: 15px;
    padding: 15px 0;
    border-bottom: 1px solid #ecf0f1;
}

.order-item img {
    width: 60px;
    height: 60px;
    object-fit: cover;
    border-radius: 5px;
}

.item-details {
    flex: 1;
}

.item-details h4 {
    font-size: 1rem;
    margin-bottom: 5px;
    color: #2c3e50;
}

.item-meta {
    display: flex;
    justify-content: space-between;
    color: #7f8c8d;
    font-size: 0.9rem;
}

.summary-totals {
    margin: 20px 0;
}

.summary-row {
    display: flex;
    justify-content: space-between;
    padding: 10px 0;
    color: #7f8c8d;
}

.summary-row.discount {
    color: #27ae60;
    font-weight: 600;
}

.summary-row.total {
    font-size: 1.2rem;
    font-weight: bold;
    color: #2c3e50;
    border-top: 2px solid #ecf0f1;
    padding-top: 15px;
    margin-top: 10px;
}

.btn-place-order {
    width: 100%;
    padding: 15px;
    background: #27ae60;
    color: white;
    border: none;
    border-radius: 5px;
    font-size: 1.1rem;
    cursor: pointer;
    transition: background 0.3s;
    margin: 20px 0;
}

.btn-place-order:hover {
    background: #229954;
}

.terms {
    text-align: center;
    color: #7f8c8d;
    font-size: 0.9rem;
}

.terms a {
    color: #3498db;
    text-decoration: none;
}

.terms a:hover {
    text-decoration: underline;
}

.alert {
    padding: 15px;
    border-radius: 5px;
    margin-bottom: 20px;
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

@media (max-width: 768px) {
    .checkout-grid {
        grid-template-columns: 1fr;
    }
    
    .checkout-steps {
        flex-wrap: wrap;
        gap: 10px;
    }
    
    .step {
        flex: 1;
        min-width: 120px;
    }
    
    .form-row {
        grid-template-columns: 1fr;
    }
}
</style>

<?php require_once 'includes/footer.php'; ?>