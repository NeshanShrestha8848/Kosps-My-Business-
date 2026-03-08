<?php
require_once 'includes/config.php';

// Check if order was just placed
if (!isset($_SESSION['order_success'])) {
    header('Location: index.php');
    exit();
}

$order_number = $_SESSION['order_success'];
unset($_SESSION['order_success']);

// Get order details
$query = "SELECT o.*, u.username, u.email, u.phone, u.address 
          FROM orders o 
          JOIN users u ON o.user_id = u.id 
          WHERE o.order_number = '$order_number'";
$result = mysqli_query($conn, $query);
$order = mysqli_fetch_assoc($result);

// Get order items
$items_query = "SELECT oi.*, p.name, p.image 
                FROM order_items oi 
                JOIN products p ON oi.product_id = p.id 
                WHERE oi.order_id = {$order['id']}";
$items_result = mysqli_query($conn, $items_query);

require_once 'includes/header.php';
?>

<div class="order-success-page">
    <div class="container">
        <div class="success-card">
            <div class="success-icon">
                <i class="fas fa-check-circle"></i>
            </div>
            
            <h1>Order Placed Successfully!</h1>
            <p>Thank you for your order. We'll start processing it right away.</p>
            
            <div class="order-info">
                <div class="info-row">
                    <span>Order Number:</span>
                    <strong><?php echo $order['order_number']; ?></strong>
                </div>
                <div class="info-row">
                    <span>Order Date:</span>
                    <strong><?php echo date('F j, Y, g:i a', strtotime($order['order_date'])); ?></strong>
                </div>
                <div class="info-row">
                    <span>Total Amount:</span>
                    <strong>NPR <?php echo number_format($order['total_amount']); ?></strong>
                </div>
                <div class="info-row">
                    <span>Payment Method:</span>
                    <strong><?php echo ucfirst($order['payment_method']); ?></strong>
                </div>
                <div class="info-row">
                    <span>Status:</span>
                    <strong class="status-<?php echo $order['status']; ?>"><?php echo ucfirst($order['status']); ?></strong>
                </div>
            </div>
            
            <div class="delivery-info">
                <h3>Delivery Information</h3>
                <p><i class="fas fa-user"></i> <?php echo $order['username']; ?></p>
                <p><i class="fas fa-phone"></i> <?php echo $order['phone']; ?></p>
                <p><i class="fas fa-map-marker-alt"></i> <?php echo $order['address']; ?></p>
                <p><i class="fas fa-envelope"></i> <?php echo $order['email']; ?></p>
            </div>
            
            <div class="order-items">
                <h3>Order Summary</h3>
                <table class="items-table">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Quantity</th>
                            <th>Price</th>
                            <th>Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($item = mysqli_fetch_assoc($items_result)): ?>
                            <tr>
                                <td>
                                    <div class="item-name">
                                        <img src="assets/images/products/<?php echo $item['image'] ?: 'default-product.jpg'; ?>" 
                                             alt="<?php echo $item['name']; ?>">
                                        <?php echo $item['name']; ?>
                                    </div>
                                </td>
                                <td><?php echo $item['quantity']; ?></td>
                                <td>NPR <?php echo number_format($item['price']); ?></td>
                                <td>NPR <?php echo number_format($item['price'] * $item['quantity']); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            
            <div class="next-steps">
                <h3>What's Next?</h3>
                <div class="steps-grid">
                    <div class="step-item">
                        <div class="step-icon">1</div>
                        <p>You'll receive an order confirmation email</p>
                    </div>
                    <div class="step-item">
                        <div class="step-icon">2</div>
                        <p>We'll process your order within 24 hours</p>
                    </div>
                    <div class="step-item">
                        <div class="step-icon">3</div>
                        <p>You'll get a delivery confirmation call</p>
                    </div>
                    <div class="step-item">
                        <div class="step-icon">4</div>
                        <p>Your furniture will be delivered on schedule</p>
                    </div>
                </div>
            </div>
            
            <div class="action-buttons">
                <a href="order-history.php" class="btn-history">
                    <i class="fas fa-history"></i> View Order History
                </a>
                <a href="products.php" class="btn-continue">
                    <i class="fas fa-shopping-bag"></i> Continue Shopping
                </a>
            </div>
            
            <div class="need-help">
                <p>Need help with your order? <a href="contact.php">Contact Us</a></p>
            </div>
        </div>
    </div>
</div>

<style>
.order-success-page {
    padding: 60px 0;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    min-height: 80vh;
}

.success-card {
    max-width: 800px;
    margin: 0 auto;
    background: white;
    border-radius: 15px;
    padding: 40px;
    box-shadow: 0 10px 40px rgba(0,0,0,0.2);
}

.success-icon {
    text-align: center;
    font-size: 5rem;
    color: #27ae60;
    margin-bottom: 20px;
}

.success-card h1 {
    text-align: center;
    color: #2c3e50;
    margin-bottom: 10px;
}

.success-card > p {
    text-align: center;
    color: #7f8c8d;
    margin-bottom: 30px;
}

.order-info {
    background: #f8f9fa;
    border-radius: 10px;
    padding: 20px;
    margin-bottom: 30px;
}

.info-row {
    display: flex;
    justify-content: space-between;
    padding: 10px 0;
    border-bottom: 1px solid #e0e0e0;
}

.info-row:last-child {
    border-bottom: none;
}

.status-pending {
    color: #f39c12;
}

.delivery-info {
    margin-bottom: 30px;
    padding: 20px;
    background: #e8f4fd;
    border-radius: 10px;
}

.delivery-info h3 {
    color: #2c3e50;
    margin-bottom: 15px;
}

.delivery-info p {
    margin: 10px 0;
    color: #34495e;
}

.delivery-info i {
    width: 25px;
    color: #3498db;
}

.order-items {
    margin-bottom: 30px;
}

.order-items h3 {
    color: #2c3e50;
    margin-bottom: 20px;
}

.items-table {
    width: 100%;
    border-collapse: collapse;
}

.items-table th {
    text-align: left;
    padding: 12px;
    background: #f8f9fa;
    color: #7f8c8d;
}

.items-table td {
    padding: 12px;
    border-bottom: 1px solid #ecf0f1;
}

.item-name {
    display: flex;
    align-items: center;
    gap: 10px;
}

.item-name img {
    width: 50px;
    height: 50px;
    object-fit: cover;
    border-radius: 5px;
}

.next-steps {
    margin-bottom: 30px;
}

.next-steps h3 {
    color: #2c3e50;
    margin-bottom: 20px;
}

.steps-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 20px;
}

.step-item {
    text-align: center;
    padding: 20px;
    background: #f8f9fa;
    border-radius: 10px;
}

.step-icon {
    width: 40px;
    height: 40px;
    background: #3498db;
    color: white;
    border-radius: 50%;
    line-height: 40px;
    text-align: center;
    font-weight: bold;
    margin: 0 auto 15px;
}

.action-buttons {
    display: flex;
    gap: 15px;
    justify-content: center;
    margin-bottom: 20px;
}

.btn-history, .btn-continue {
    padding: 12px 25px;
    border-radius: 5px;
    text-decoration: none;
    font-size: 1rem;
    transition: all 0.3s;
}

.btn-history {
    background: #3498db;
    color: white;
}

.btn-history:hover {
    background: #2980b9;
}

.btn-continue {
    background: #27ae60;
    color: white;
}

.btn-continue:hover {
    background: #229954;
}

.need-help {
    text-align: center;
    color: #7f8c8d;
}

.need-help a {
    color: #3498db;
    text-decoration: none;
}

.need-help a:hover {
    text-decoration: underline;
}

@media (max-width: 768px) {
    .steps-grid {
        grid-template-columns: 1fr;
    }
    
    .action-buttons {
        flex-direction: column;
    }
    
    .btn-history, .btn-continue {
        text-align: center;
    }
}
</style>

<?php require_once 'includes/footer.php'; ?>