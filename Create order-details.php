<?php
require_once 'includes/config.php';

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
    exit();
}

$user_id = $_SESSION['user_id'];
$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Get order details
$order_query = "SELECT o.*, u.username, u.email, u.phone, u.address 
                FROM orders o 
                JOIN users u ON o.user_id = u.id 
                WHERE o.id = $order_id AND o.user_id = $user_id";
$order_result = mysqli_query($conn, $order_query);

if (mysqli_num_rows($order_result) == 0) {
    header('Location: order-history.php');
    exit();
}

$order = mysqli_fetch_assoc($order_result);

// Get order items
$items_query = "SELECT oi.*, p.name, p.image 
                FROM order_items oi 
                JOIN products p ON oi.product_id = p.id 
                WHERE oi.order_id = $order_id";
$items_result = mysqli_query($conn, $items_query);

require_once 'includes/header.php';
?>

<div class="order-details-page">
    <div class="container">
        <div class="order-header">
            <h1>Order Details</h1>
            <a href="order-history.php" class="btn-back">
                <i class="fas fa-arrow-left"></i> Back to Orders
            </a>
        </div>
        
        <div class="order-info-card">
            <div class="order-status-section">
                <span class="order-number">Order #<?php echo $order['order_number']; ?></span>
                <span class="status-badge status-<?php echo $order['status']; ?>">
                    <?php echo ucfirst($order['status']); ?>
                </span>
            </div>
            
            <div class="order-date">
                <i class="far fa-calendar-alt"></i> 
                Placed on <?php echo date('F j, Y \a\t g:i a', strtotime($order['order_date'])); ?>
            </div>
            
            <?php if($order['status'] == 'pending'): ?>
                <div class="cancellation-notice">
                    <i class="fas fa-info-circle"></i>
                    You can cancel this order within 24 hours of placing it.
                    <a href="cancel-order.php?id=<?php echo $order['id']; ?>" 
                       class="btn-cancel-small"
                       onclick="return confirm('Are you sure you want to cancel this order?')">
                        <i class="fas fa-times"></i> Cancel Order
                    </a>
                </div>
            <?php endif; ?>
        </div>
        
        <div class="order-details-grid">
            <div class="details-section">
                <h3>Order Items</h3>
                <div class="items-list">
                    <?php while($item = mysqli_fetch_assoc($items_result)): ?>
                        <div class="order-item">
                            <img src="assets/images/products/<?php echo $item['image'] ?: 'default-product.jpg'; ?>" 
                                 alt="<?php echo $item['name']; ?>">
                            <div class="item-info">
                                <h4><?php echo $item['name']; ?></h4>
                                <div class="item-meta">
                                    <span>Quantity: <?php echo $item['quantity']; ?></span>
                                    <span>Price: NPR <?php echo number_format($item['price']); ?></span>
                                    <span class="item-total">
                                        Total: NPR <?php echo number_format($item['price'] * $item['quantity']); ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
                
                <div class="order-total">
                    <div class="total-row">
                        <span>Subtotal</span>
                        <span>NPR <?php echo number_format($order['total_amount']); ?></span>
                    </div>
                    <div class="total-row">
                        <span>Delivery Charge</span>
                        <span>NPR 100</span>
                    </div>
                    <div class="total-row grand-total">
                        <span>Total</span>
                        <span>NPR <?php echo number_format($order['total_amount'] + 100); ?></span>
                    </div>
                </div>
            </div>
            
            <div class="details-section">
                <h3>Delivery Information</h3>
                <div class="info-group">
                    <label>Customer Name</label>
                    <p><?php echo $order['username']; ?></p>
                </div>
                
                <div class="info-group">
                    <label>Phone Number</label>
                    <p><?php echo $order['phone']; ?></p>
                </div>
                
                <div class="info-group">
                    <label>Email</label>
                    <p><?php echo $order['email']; ?></p>
                </div>
                
                <div class="info-group">
                    <label>Delivery Address</label>
                    <p><?php echo nl2br($order['address']); ?></p>
                </div>
                
                <div class="info-group">
                    <label>Payment Method</label>
                    <p><?php echo ucfirst($order['payment_method']); ?></p>
                </div>
                
                <?php if(!empty($order['special_instructions'])): ?>
                    <div class="info-group">
                        <label>Special Instructions</label>
                        <p><?php echo nl2br($order['special_instructions']); ?></p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<style>
.order-details-page {
    padding: 40px 0;
    background: #f8f9fa;
    min-height: 80vh;
}

.order-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
}

.order-header h1 {
    color: #2c3e50;
}

.btn-back {
    padding: 10px 20px;
    background: #3498db;
    color: white;
    text-decoration: none;
    border-radius: 5px;
    transition: background 0.3s;
}

.btn-back:hover {
    background: #2980b9;
}

.order-info-card {
    background: white;
    padding: 25px;
    border-radius: 10px;
    margin-bottom: 30px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

.order-status-section {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 15px;
}

.order-number {
    font-size: 1.3rem;
    font-weight: bold;
    color: #2c3e50;
}

.order-date {
    color: #7f8c8d;
    margin-bottom: 15px;
}

.cancellation-notice {
    background: #fff3cd;
    border: 1px solid #ffeeba;
    color: #856404;
    padding: 15px;
    border-radius: 5px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.btn-cancel-small {
    margin-left: auto;
    padding: 8px 15px;
    background: #e74c3c;
    color: white;
    text-decoration: none;
    border-radius: 3px;
    font-size: 0.9rem;
}

.btn-cancel-small:hover {
    background: #c0392b;
}

.order-details-grid {
    display: grid;
    grid-template-columns: 2fr 1fr;
    gap: 30px;
}

.details-section {
    background: white;
    padding: 25px;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

.details-section h3 {
    color: #2c3e50;
    margin-bottom: 20px;
    padding-bottom: 10px;
    border-bottom: 2px solid #ecf0f1;
}

.items-list {
    margin-bottom: 20px;
}

.order-item {
    display: flex;
    gap: 15px;
    padding: 15px 0;
    border-bottom: 1px solid #ecf0f1;
}

.order-item:last-child {
    border-bottom: none;
}

.order-item img {
    width: 80px;
    height: 80px;
    object-fit: cover;
    border-radius: 5px;
}

.item-info h4 {
    color: #2c3e50;
    margin-bottom: 5px;
}

.item-meta {
    display: flex;
    gap: 20px;
    color: #7f8c8d;
    font-size: 0.95rem;
}

.item-total {
    color: #2c3e50;
    font-weight: 600;
}

.order-total {
    background: #f8f9fa;
    padding: 15px;
    border-radius: 5px;
    margin-top: 20px;
}

.total-row {
    display: flex;
    justify-content: space-between;
    padding: 8px 0;
    color: #7f8c8d;
}

.grand-total {
    font-size: 1.2rem;
    font-weight: bold;
    color: #2c3e50;
    border-top: 2px solid #e0e0e0;
    margin-top: 8px;
    padding-top: 15px;
}

.info-group {
    margin-bottom: 20px;
}

.info-group label {
    display: block;
    color: #7f8c8d;
    font-size: 0.9rem;
    margin-bottom: 5px;
}

.info-group p {
    color: #2c3e50;
    font-size: 1rem;
    line-height: 1.6;
}

@media (max-width: 768px) {
    .order-details-grid {
        grid-template-columns: 1fr;
    }
    
    .order-header {
        flex-direction: column;
        gap: 15px;
    }
    
    .item-meta {
        flex-direction: column;
        gap: 5px;
    }
}
</style>

<?php require_once 'includes/footer.php'; ?>