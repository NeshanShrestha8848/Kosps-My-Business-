<?php
require_once 'includes/config.php';

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
    exit();
}

$user_id = $_SESSION['user_id'];
$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Validate order ID
if ($order_id <= 0) {
    $_SESSION['error'] = "Invalid order ID.";
    header('Location: order-history.php');
    exit();
}

// Get order details with user information
$order_query = "SELECT o.*, u.username, u.email, u.phone, u.address 
                FROM orders o 
                JOIN users u ON o.user_id = u.id 
                WHERE o.id = $order_id AND o.user_id = $user_id";
$order_result = mysqli_query($conn, $order_query);

if (!$order_result || mysqli_num_rows($order_result) == 0) {
    $_SESSION['error'] = "Order not found or you don't have permission to view it.";
    header('Location: order-history.php');
    exit();
}

$order = mysqli_fetch_assoc($order_result);

// Get order items
$items_query = "SELECT oi.*, p.name, p.image, p.description 
                FROM order_items oi 
                JOIN products p ON oi.product_id = p.id 
                WHERE oi.order_id = $order_id";
$items_result = mysqli_query($conn, $items_query);

// Calculate totals
$subtotal = 0;
$items = [];
while ($item = mysqli_fetch_assoc($items_result)) {
    $subtotal += $item['price'] * $item['quantity'];
    $items[] = $item;
}
$delivery_charge = 100; // Standard delivery charge
$total = $subtotal + $delivery_charge;

// Check if order can be cancelled (within 24 hours and pending status)
$can_cancel = false;
$hours_remaining = 0;
if ($order['status'] == 'pending') {
    $order_time = strtotime($order['order_date']);
    $current_time = time();
    $hours_passed = ($current_time - $order_time) / 3600;
    
    if ($hours_passed <= 24) {
        $can_cancel = true;
        $hours_remaining = 24 - floor($hours_passed);
    }
}

require_once 'includes/header.php';
?>

<div class="order-details-page">
    <div class="container">
        <!-- Breadcrumb Navigation -->
        <div class="breadcrumb">
            <a href="index.php">Home</a> &gt;
            <a href="order-history.php">My Orders</a> &gt;
            <span>Order Details</span>
        </div>

        <!-- Order Header -->
        <div class="order-header">
            <div class="header-left">
                <h1>Order Details</h1>
                <p class="order-number">Order #<?php echo htmlspecialchars($order['order_number']); ?></p>
            </div>
            <div class="header-right">
                <a href="order-history.php" class="btn-back">
                    <i class="fas fa-arrow-left"></i> Back to Orders
                </a>
                <?php if($can_cancel): ?>
                    <a href="cancel-order.php?id=<?php echo $order['id']; ?>" 
                       class="btn-cancel"
                       onclick="return confirm('Are you sure you want to cancel this order? This action cannot be undone.')">
                        <i class="fas fa-times"></i> Cancel Order
                        <?php if($hours_remaining > 0): ?>
                            <small>(<?php echo $hours_remaining; ?>h remaining)</small>
                        <?php endif; ?>
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <!-- Order Status Timeline -->
        <div class="status-timeline">
            <div class="timeline-steps">
                <div class="timeline-step <?php echo in_array($order['status'], ['pending', 'processing', 'completed']) ? 'completed' : ''; ?>">
                    <div class="step-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="step-label">Order Placed</div>
                    <div class="step-date"><?php echo date('M d, Y', strtotime($order['order_date'])); ?></div>
                </div>
                
                <div class="timeline-step <?php echo in_array($order['status'], ['processing', 'completed']) ? 'completed' : ''; ?>">
                    <div class="step-icon">
                        <i class="fas fa-cog"></i>
                    </div>
                    <div class="step-label">Processing</div>
                </div>
                
                <div class="timeline-step <?php echo $order['status'] == 'completed' ? 'completed' : ''; ?>">
                    <div class="step-icon">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="step-label">Delivered</div>
                </div>
                
                <?php if($order['status'] == 'cancelled'): ?>
                    <div class="timeline-step cancelled">
                        <div class="step-icon">
                            <i class="fas fa-ban"></i>
                        </div>
                        <div class="step-label">Cancelled</div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Order Information Grid -->
        <div class="order-details-grid">
            <!-- Left Column - Order Items -->
            <div class="details-section items-section">
                <h2>
                    <i class="fas fa-shopping-bag"></i>
                    Order Items
                </h2>
                
                <div class="items-list">
                    <?php foreach($items as $item): ?>
                        <div class="order-item">
                            <div class="item-image">
                                <img src="assets/images/products/<?php echo $item['image'] ?: 'default-product.jpg'; ?>" 
                                     alt="<?php echo htmlspecialchars($item['name']); ?>">
                            </div>
                            <div class="item-info">
                                <div class="item-header">
                                    <h3><?php echo htmlspecialchars($item['name']); ?></h3>
                                    <span class="item-price">NPR <?php echo number_format($item['price']); ?></span>
                                </div>
                                <p class="item-description">
                                    <?php echo htmlspecialchars(substr($item['description'], 0, 100)); ?>
                                </p>
                                <div class="item-meta">
                                    <span class="quantity">
                                        <i class="fas fa-times"></i> <?php echo $item['quantity']; ?>
                                    </span>
                                    <span class="item-total">
                                        Total: NPR <?php echo number_format($item['price'] * $item['quantity']); ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Order Summary -->
                <div class="order-summary">
                    <h3>Order Summary</h3>
                    <div class="summary-row">
                        <span>Subtotal (<?php echo count($items); ?> items)</span>
                        <span>NPR <?php echo number_format($subtotal); ?></span>
                    </div>
                    <div class="summary-row">
                        <span>Delivery Charge</span>
                        <span>NPR <?php echo number_format($delivery_charge); ?></span>
                    </div>
                    <?php if($order['discount_amount'] > 0): ?>
                        <div class="summary-row discount">
                            <span>Discount (<?php echo $order['coupon_code']; ?>)</span>
                            <span>-NPR <?php echo number_format($order['discount_amount']); ?></span>
                        </div>
                    <?php endif; ?>
                    <div class="summary-row grand-total">
                        <span>Total Amount</span>
                        <span>NPR <?php echo number_format($order['total_amount']); ?></span>
                    </div>
                </div>
            </div>

            <!-- Right Column - Order Information -->
            <div class="details-section info-section">
                <!-- Order Status Card -->
                <div class="info-card status-card status-<?php echo $order['status']; ?>">
                    <div class="card-icon">
                        <i class="fas <?php 
                            echo $order['status'] == 'pending' ? 'fa-clock' : 
                                ($order['status'] == 'processing' ? 'fa-cog' : 
                                ($order['status'] == 'completed' ? 'fa-check-circle' : 'fa-ban')); 
                        ?>"></i>
                    </div>
                    <div class="card-content">
                        <span class="label">Order Status</span>
                        <span class="value"><?php echo ucfirst($order['status']); ?></span>
                    </div>
                </div>

                <!-- Payment Information -->
                <div class="info-card">
                    <h3>
                        <i class="fas fa-credit-card"></i>
                        Payment Information
                    </h3>
                    <div class="info-row">
                        <span class="label">Payment Method:</span>
                        <span class="value"><?php echo ucfirst($order['payment_method']); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="label">Payment Status:</span>
                        <span class="value <?php echo $order['status'] == 'completed' ? 'text-success' : 'text-warning'; ?>">
                            <?php echo $order['status'] == 'completed' ? 'Paid' : 'Pending'; ?>
                        </span>
                    </div>
                    <?php if($order['coupon_code']): ?>
                        <div class="info-row">
                            <span class="label">Coupon Applied:</span>
                            <span class="value coupon-code"><?php echo $order['coupon_code']; ?></span>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Delivery Information -->
                <div class="info-card">
                    <h3>
                        <i class="fas fa-truck"></i>
                        Delivery Information
                    </h3>
                    <div class="info-row">
                        <span class="label">Delivery Date:</span>
                        <span class="value">
                            <?php echo isset($order['delivery_date']) ? date('F j, Y', strtotime($order['delivery_date'])) : 'To be confirmed'; ?>
                        </span>
                    </div>
                    <div class="info-row">
                        <span class="label">Delivery Time:</span>
                        <span class="value"><?php echo isset($order['delivery_time']) ? ucfirst($order['delivery_time']) : 'To be confirmed'; ?></span>
                    </div>
                    <div class="info-row">
                        <span class="label">Recipient Name:</span>
                        <span class="value"><?php echo htmlspecialchars($order['username']); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="label">Phone Number:</span>
                        <span class="value"><?php echo htmlspecialchars($order['phone']); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="label">Email:</span>
                        <span class="value"><?php echo htmlspecialchars($order['email']); ?></span>
                    </div>
                    <div class="info-row address-row">
                        <span class="label">Delivery Address:</span>
                        <span class="value"><?php echo nl2br(htmlspecialchars($order['address'])); ?></span>
                    </div>
                </div>

                <!-- Special Instructions -->
                <?php if(!empty($order['special_instructions'])): ?>
                    <div class="info-card">
                        <h3>
                            <i class="fas fa-sticky-note"></i>
                            Special Instructions
                        </h3>
                        <p class="instructions">
                            <?php echo nl2br(htmlspecialchars($order['special_instructions'])); ?>
                        </p>
                    </div>
                <?php endif; ?>

                <!-- Order Timeline -->
                <div class="info-card">
                    <h3>
                        <i class="fas fa-history"></i>
                        Order Timeline
                    </h3>
                    <div class="timeline">
                        <div class="timeline-item">
                            <div class="timeline-icon">
                                <i class="fas fa-check-circle"></i>
                            </div>
                            <div class="timeline-content">
                                <span class="timeline-title">Order Placed</span>
                                <span class="timeline-date">
                                    <?php echo date('F j, Y \a\t g:i a', strtotime($order['order_date'])); ?>
                                </span>
                            </div>
                        </div>
                        
                        <?php if($order['status'] != 'pending'): ?>
                            <div class="timeline-item">
                                <div class="timeline-icon">
                                    <i class="fas fa-cog"></i>
                                </div>
                                <div class="timeline-content">
                                    <span class="timeline-title">Order Processing</span>
                                    <span class="timeline-date">In progress</span>
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <?php if($order['status'] == 'completed'): ?>
                            <div class="timeline-item">
                                <div class="timeline-icon">
                                    <i class="fas fa-check-circle"></i>
                                </div>
                                <div class="timeline-content">
                                    <span class="timeline-title">Order Delivered</span>
                                    <span class="timeline-date">Completed</span>
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <?php if($order['status'] == 'cancelled'): ?>
                            <div class="timeline-item cancelled">
                                <div class="timeline-icon">
                                    <i class="fas fa-ban"></i>
                                </div>
                                <div class="timeline-content">
                                    <span class="timeline-title">Order Cancelled</span>
                                    <span class="timeline-date">
                                        <?php echo isset($order['cancelled_date']) ? date('F j, Y', strtotime($order['cancelled_date'])) : 'Cancelled'; ?>
                                    </span>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Need Help? -->
                <div class="info-card help-card">
                    <h3>
                        <i class="fas fa-question-circle"></i>
                        Need Help?
                    </h3>
                    <p>If you have any questions about your order, please contact our support team.</p>
                    <div class="help-actions">
                        <a href="tel:+9779812345678" class="help-btn">
                            <i class="fas fa-phone"></i> Call Us
                        </a>
                        <a href="mailto:support@omshreefurniture.com" class="help-btn">
                            <i class="fas fa-envelope"></i> Email
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Action Buttons (Bottom) -->
        <div class="action-buttons">
            <?php if($order['status'] == 'completed'): ?>
                <a href="review.php?order=<?php echo $order['id']; ?>" class="btn-review">
                    <i class="fas fa-star"></i> Write a Review
                </a>
                <a href="reorder.php?id=<?php echo $order['id']; ?>" class="btn-reorder">
                    <i class="fas fa-redo"></i> Reorder
                </a>
            <?php endif; ?>
            
            <a href="products.php" class="btn-shop">
                <i class="fas fa-shopping-bag"></i> Continue Shopping
            </a>
            
            <button onclick="window.print()" class="btn-print">
                <i class="fas fa-print"></i> Print Order
            </button>
        </div>
    </div>
</div>

<style>
.order-details-page {
    padding: 40px 0;
    background: #f8f9fa;
    min-height: 100vh;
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
}

.breadcrumb a {
    color: #3498db;
    text-decoration: none;
    transition: color 0.3s;
}

.breadcrumb a:hover {
    color: #2980b9;
    text-decoration: underline;
}

/* Order Header */
.order-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
    background: white;
    padding: 25px;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

.header-left h1 {
    color: #2c3e50;
    font-size: 2rem;
    margin-bottom: 5px;
}

.order-number {
    color: #7f8c8d;
    font-size: 1.1rem;
}

.header-right {
    display: flex;
    gap: 15px;
}

.btn-back, .btn-cancel {
    padding: 12px 25px;
    border-radius: 5px;
    text-decoration: none;
    font-size: 1rem;
    transition: all 0.3s;
    display: inline-flex;
    align-items: center;
    gap: 8px;
}

.btn-back {
    background: #3498db;
    color: white;
}

.btn-back:hover {
    background: #2980b9;
    transform: translateY(-2px);
}

.btn-cancel {
    background: #e74c3c;
    color: white;
}

.btn-cancel:hover {
    background: #c0392b;
    transform: translateY(-2px);
}

.btn-cancel small {
    font-size: 0.8rem;
    opacity: 0.9;
}

/* Status Timeline */
.status-timeline {
    background: white;
    padding: 30px;
    border-radius: 10px;
    margin-bottom: 30px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

.timeline-steps {
    display: flex;
    justify-content: space-between;
    position: relative;
}

.timeline-steps::before {
    content: '';
    position: absolute;
    top: 25px;
    left: 50px;
    right: 50px;
    height: 2px;
    background: #e0e0e0;
    z-index: 1;
}

.timeline-step {
    position: relative;
    z-index: 2;
    background: white;
    text-align: center;
    padding: 0 20px;
}

.step-icon {
    width: 50px;
    height: 50px;
    background: #e0e0e0;
    color: white;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 10px;
    font-size: 1.2rem;
    transition: all 0.3s;
}

.timeline-step.completed .step-icon {
    background: #27ae60;
}

.timeline-step.cancelled .step-icon {
    background: #e74c3c;
}

.step-label {
    font-weight: 600;
    color: #2c3e50;
    margin-bottom: 5px;
}

.step-date {
    font-size: 0.85rem;
    color: #7f8c8d;
}

/* Order Details Grid */
.order-details-grid {
    display: grid;
    grid-template-columns: 2fr 1fr;
    gap: 30px;
    margin-bottom: 30px;
}

.details-section {
    background: white;
    padding: 25px;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

.details-section h2 {
    color: #2c3e50;
    margin-bottom: 20px;
    padding-bottom: 10px;
    border-bottom: 2px solid #ecf0f1;
    display: flex;
    align-items: center;
    gap: 10px;
}

.details-section h2 i {
    color: #3498db;
}

/* Items List */
.items-list {
    margin-bottom: 20px;
}

.order-item {
    display: flex;
    gap: 20px;
    padding: 20px 0;
    border-bottom: 1px solid #ecf0f1;
}

.order-item:last-child {
    border-bottom: none;
}

.item-image {
    width: 100px;
    height: 100px;
    flex-shrink: 0;
}

.item-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    border-radius: 5px;
}

.item-info {
    flex: 1;
}

.item-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 10px;
}

.item-header h3 {
    color: #2c3e50;
    font-size: 1.1rem;
}

.item-price {
    font-weight: bold;
    color: #e74c3c;
}

.item-description {
    color: #7f8c8d;
    font-size: 0.9rem;
    margin-bottom: 10px;
    line-height: 1.5;
}

.item-meta {
    display: flex;
    gap: 20px;
    color: #7f8c8d;
    font-size: 0.95rem;
}

.item-total {
    font-weight: 600;
    color: #2c3e50;
}

/* Order Summary */
.order-summary {
    background: #f8f9fa;
    padding: 20px;
    border-radius: 5px;
    margin-top: 20px;
}

.order-summary h3 {
    color: #2c3e50;
    margin-bottom: 15px;
}

.summary-row {
    display: flex;
    justify-content: space-between;
    padding: 10px 0;
    color: #7f8c8d;
    border-bottom: 1px solid #e0e0e0;
}

.summary-row:last-child {
    border-bottom: none;
}

.summary-row.discount {
    color: #27ae60;
}

.grand-total {
    font-size: 1.2rem;
    font-weight: bold;
    color: #2c3e50;
    border-top: 2px solid #e0e0e0;
    padding-top: 15px;
    margin-top: 10px;
}

/* Info Cards */
.info-card {
    margin-bottom: 20px;
    padding: 20px;
    background: #f8f9fa;
    border-radius: 5px;
}

.info-card h3 {
    color: #2c3e50;
    margin-bottom: 15px;
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 1.1rem;
}

.info-card h3 i {
    color: #3498db;
}

.status-card {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 20px;
}

.status-card .card-icon {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
}

.status-card.status-pending .card-icon {
    background: #fff3cd;
    color: #856404;
}

.status-card.status-processing .card-icon {
    background: #cce5ff;
    color: #004085;
}

.status-card.status-completed .card-icon {
    background: #d4edda;
    color: #155724;
}

.status-card.status-cancelled .card-icon {
    background: #f8d7da;
    color: #721c24;
}

.status-card .card-content {
    flex: 1;
}

.status-card .label {
    display: block;
    color: #7f8c8d;
    font-size: 0.9rem;
    margin-bottom: 5px;
}

.status-card .value {
    font-size: 1.2rem;
    font-weight: bold;
    color: #2c3e50;
}

.info-row {
    display: flex;
    margin-bottom: 10px;
    padding-bottom: 10px;
    border-bottom: 1px solid #ecf0f1;
}

.info-row:last-child {
    border-bottom: none;
}

.info-row .label {
    width: 120px;
    color: #7f8c8d;
    font-size: 0.95rem;
}

.info-row .value {
    flex: 1;
    color: #2c3e50;
    font-weight: 500;
}

.address-row .value {
    line-height: 1.6;
}

.coupon-code {
    background: #f39c12;
    color: white;
    padding: 3px 8px;
    border-radius: 3px;
    font-size: 0.85rem;
    font-weight: 600;
}

.instructions {
    color: #2c3e50;
    line-height: 1.6;
    font-style: italic;
    background: #fff3cd;
    padding: 15px;
    border-radius: 5px;
    border-left: 4px solid #ffc107;
}

/* Timeline */
.timeline {
    position: relative;
    padding-left: 30px;
}

.timeline::before {
    content: '';
    position: absolute;
    left: 10px;
    top: 5px;
    bottom: 5px;
    width: 2px;
    background: #e0e0e0;
}

.timeline-item {
    position: relative;
    margin-bottom: 20px;
    display: flex;
    align-items: flex-start;
}

.timeline-icon {
    position: absolute;
    left: -30px;
    width: 20px;
    height: 20px;
    background: white;
    border: 2px solid #3498db;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.8rem;
    color: #3498db;
    z-index: 1;
}

.timeline-item.cancelled .timeline-icon {
    border-color: #e74c3c;
    color: #e74c3c;
}

.timeline-content {
    flex: 1;
}

.timeline-title {
    display: block;
    font-weight: 600;
    color: #2c3e50;
    margin-bottom: 3px;
}

.timeline-date {
    font-size: 0.85rem;
    color: #7f8c8d;
}

/* Help Card */
.help-card {
    text-align: center;
}

.help-card p {
    color: #7f8c8d;
    margin-bottom: 20px;
}

.help-actions {
    display: flex;
    gap: 10px;
    justify-content: center;
}

.help-btn {
    flex: 1;
    padding: 10px;
    background: white;
    border: 1px solid #3498db;
    color: #3498db;
    text-decoration: none;
    border-radius: 5px;
    transition: all 0.3s;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 5px;
}

.help-btn:hover {
    background: #3498db;
    color: white;
}

/* Action Buttons */
.action-buttons {
    display: flex;
    gap: 15px;
    justify-content: center;
    margin-top: 30px;
}

.btn-review, .btn-reorder, .btn-shop, .btn-print {
    padding: 12px 25px;
    border: none;
    border-radius: 5px;
    font-size: 1rem;
    cursor: pointer;
    transition: all 0.3s;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    text-decoration: none;
}

.btn-review {
    background: #f39c12;
    color: white;
}

.btn-review:hover {
    background: #e67e22;
    transform: translateY(-2px);
}

.btn-reorder {
    background: #27ae60;
    color: white;
}

.btn-reorder:hover {
    background: #229954;
    transform: translateY(-2px);
}

.btn-shop {
    background: #3498db;
    color: white;
}

.btn-shop:hover {
    background: #2980b9;
    transform: translateY(-2px);
}

.btn-print {
    background: #7f8c8d;
    color: white;
}

.btn-print:hover {
    background: #6c7a7d;
    transform: translateY(-2px);
}

/* Text Colors */
.text-success {
    color: #27ae60 !important;
}

.text-warning {
    color: #f39c12 !important;
}

.text-danger {
    color: #e74c3c !important;
}

/* Print Styles */
@media print {
    .btn-back, .btn-cancel, .action-buttons, .help-card, .breadcrumb {
        display: none !important;
    }
    
    .order-details-page {
        background: white;
        padding: 20px;
    }
    
    .details-section {
        box-shadow: none;
        border: 1px solid #ddd;
    }
}

/* Responsive Design */
@media (max-width: 992px) {
    .order-details-grid {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 768px) {
    .order-header {
        flex-direction: column;
        gap: 15px;
        text-align: center;
    }
    
    .header-right {
        width: 100%;
        flex-direction: column;
    }
    
    .btn-back, .btn-cancel {
        width: 100%;
        justify-content: center;
    }
    
    .timeline-steps {
        flex-direction: column;
        gap: 20px;
    }
    
    .timeline-steps::before {
        display: none;
    }
    
    .timeline-step {
        display: flex;
        align-items: center;
        gap: 15px;
        padding: 0;
    }
    
    .step-icon {
        margin: 0;
    }
    
    .order-item {
        flex-direction: column;
        align-items: center;
        text-align: center;
    }
    
    .item-header {
        flex-direction: column;
        gap: 5px;
    }
    
    .item-meta {
        flex-direction: column;
        gap: 5px;
        align-items: center;
    }
    
    .action-buttons {
        flex-direction: column;
    }
    
    .btn-review, .btn-reorder, .btn-shop, .btn-print {
        width: 100%;
        justify-content: center;
    }
    
    .info-row {
        flex-direction: column;
        gap: 5px;
    }
    
    .info-row .label {
        width: 100%;
    }
}

@media (max-width: 480px) {
    .order-header h1 {
        font-size: 1.5rem;
    }
    
    .details-section {
        padding: 15px;
    }
    
    .order-item {
        padding: 15px 0;
    }
    
    .item-image {
        width: 80px;
        height: 80px;
    }
}
</style>

<!-- Add Font Awesome -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Add any interactive features here
    
    // Print functionality
    const printBtn = document.querySelector('.btn-print');
    if (printBtn) {
        printBtn.addEventListener('click', function(e) {
            window.print();
        });
    }
    
    // Track order status updates (optional - for real-time updates)
    const orderStatus = '<?php echo $order['status']; ?>';
    if (orderStatus === 'pending' || orderStatus === 'processing') {
        // You could implement AJAX polling here to check for status updates
        console.log('Order is still processing');
    }
});
</script>

<?php require_once 'includes/footer.php'; ?>