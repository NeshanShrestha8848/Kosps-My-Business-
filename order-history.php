<?php
require_once 'includes/config.php';

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php?redirect=order-history.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Get success/error messages from session
$success = isset($_SESSION['success']) ? $_SESSION['success'] : '';
$error = isset($_SESSION['error']) ? $_SESSION['error'] : '';

// Clear messages after retrieving
unset($_SESSION['success']);
unset($_SESSION['error']);

// Get all orders for the user
$orders_query = "SELECT DISTINCT o.*, 
                 (SELECT COUNT(*) FROM order_items WHERE order_id = o.id) as item_count
                 FROM orders o 
                 WHERE o.user_id = $user_id 
                 ORDER BY o.order_date DESC";
$orders_result = mysqli_query($conn, $orders_query);

// Check for query error
if (!$orders_result) {
    $error = "Error fetching orders: " . mysqli_error($conn);
}

require_once 'includes/header.php';
?>

<div class="order-history-page">
    <div class="container">
        <h1>My Orders</h1>
        
        <!-- Display success/error messages -->
        <?php if($success): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <?php echo htmlspecialchars($success); ?>
            </div>
        <?php endif; ?>
        
        <?php if($error): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        
        <?php if(mysqli_num_rows($orders_result) > 0): ?>
            <div class="orders-list">
                <?php while($order = mysqli_fetch_assoc($orders_result)): 
                    // Get items for this order
                    $items_query = "SELECT oi.*, p.name, p.image 
                                   FROM order_items oi 
                                   JOIN products p ON oi.product_id = p.id 
                                   WHERE oi.order_id = {$order['id']}";
                    $items_result = mysqli_query($conn, $items_query);
                ?>
                    <div class="order-card">
                        <div class="order-header">
                            <div class="order-info">
                                <h3>Order #<?php echo htmlspecialchars($order['order_number']); ?></h3>
                                <span class="order-date">
                                    <i class="far fa-calendar-alt"></i> 
                                    <?php echo date('F j, Y', strtotime($order['order_date'])); ?>
                                </span>
                            </div>
                            <div class="order-status">
                                <span class="status-badge status-<?php echo $order['status']; ?>">
                                    <?php echo ucfirst($order['status']); ?>
                                </span>
                            </div>
                        </div>
                        
                        <div class="order-items">
                            <?php 
                            $items_count = mysqli_num_rows($items_result);
                            $display_count = 0;
                            while($item = mysqli_fetch_assoc($items_result)): 
                                $display_count++;
                                // Show only first 3 items, then show "+X more"
                                if ($display_count <= 3):
                            ?>
                                <div class="order-item">
                                    <img src="assets/images/products/<?php echo $item['image'] ?: 'default-product.jpg'; ?>" 
                                         alt="<?php echo htmlspecialchars($item['name']); ?>">
                                    <div class="item-details">
                                        <h4><?php echo htmlspecialchars($item['name']); ?></h4>
                                        <div class="item-meta">
                                            <span>Qty: <?php echo $item['quantity']; ?></span>
                                            <span>NPR <?php echo number_format($item['price']); ?></span>
                                        </div>
                                    </div>
                                </div>
                            <?php 
                                endif;
                            endwhile; 
                            
                            // Show count of remaining items
                            if ($items_count > 3):
                            ?>
                                <div class="more-items">
                                    <i class="fas fa-ellipsis-h"></i>
                                    +<?php echo ($items_count - 3); ?> more item(s)
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="order-footer">
                            <div class="order-total">
                                <strong>Total Amount:</strong> 
                                NPR <?php echo number_format($order['total_amount']); ?>
                                <br>
                                <small class="item-count"><?php echo $order['item_count']; ?> item(s)</small>
                            </div>
                            <div class="order-actions">
                                <a href="order-details.php?id=<?php echo $order['id']; ?>" class="btn-view">
                                    <i class="fas fa-eye"></i> View Details
                                </a>
                                <?php if($order['status'] == 'pending'): ?>
                                    <a href="cancel-order.php?id=<?php echo $order['id']; ?>" 
                                       class="btn-cancel" 
                                       onclick="return confirm('Are you sure you want to cancel this order? This action cannot be undone.')">
                                        <i class="fas fa-times"></i> Cancel Order
                                    </a>
                                <?php endif; ?>
                                <?php if($order['status'] == 'completed'): ?>
                                    <a href="review.php?order=<?php echo $order['id']; ?>" class="btn-review">
                                        <i class="fas fa-star"></i> Write Review
                                    </a>
                                <?php endif; ?>
                                <?php if($order['status'] == 'cancelled'): ?>
                                    <span class="cancelled-label">
                                        <i class="fas fa-ban"></i> Order Cancelled
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
            
            <!-- Order summary stats -->
            <div class="order-stats">
                <?php
                // Calculate order statistics
                $stats_query = "SELECT 
                                COUNT(*) as total_orders,
                                SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
                                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                                SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled,
                                SUM(total_amount) as total_spent
                                FROM orders WHERE user_id = $user_id";
                $stats_result = mysqli_query($conn, $stats_query);
                
                if ($stats_result && mysqli_num_rows($stats_result) > 0) {
                    $stats = mysqli_fetch_assoc($stats_result);
                } else {
                    $stats = [
                        'total_orders' => 0,
                        'completed' => 0,
                        'pending' => 0,
                        'cancelled' => 0,
                        'total_spent' => 0
                    ];
                }
                ?>
                <div class="stats-grid">
                    <div class="stat-item">
                        <span class="stat-value"><?php echo $stats['total_orders']; ?></span>
                        <span class="stat-label">Total Orders</span>
                    </div>
                    <div class="stat-item">
                        <span class="stat-value"><?php echo $stats['completed']; ?></span>
                        <span class="stat-label">Completed</span>
                    </div>
                    <div class="stat-item">
                        <span class="stat-value"><?php echo $stats['pending']; ?></span>
                        <span class="stat-label">Pending</span>
                    </div>
                    <div class="stat-item">
                        <span class="stat-value">NPR <?php echo number_format($stats['total_spent'] ?: 0); ?></span>
                        <span class="stat-label">Total Spent</span>
                    </div>
                </div>
            </div>
            
        <?php else: ?>
            <div class="no-orders">
                <i class="fas fa-box-open"></i>
                <h2>No Orders Yet</h2>
                <p>You haven't placed any orders yet. Start shopping to see your orders here!</p>
                <a href="products.php" class="btn btn-primary">Browse Products</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<style>
.order-history-page {
    padding: 40px 0;
    background: #f8f9fa;
    min-height: 60vh;
}

.order-history-page h1 {
    text-align: center;
    color: #2c3e50;
    margin-bottom: 40px;
    font-size: 2.5rem;
}

/* Alert Styles */
.alert {
    padding: 15px 20px;
    border-radius: 5px;
    margin-bottom: 30px;
    display: flex;
    align-items: center;
    gap: 10px;
    max-width: 900px;
    margin-left: auto;
    margin-right: auto;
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

.alert i {
    font-size: 1.2rem;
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

.orders-list {
    max-width: 900px;
    margin: 0 auto;
}

.order-card {
    background: white;
    border-radius: 10px;
    margin-bottom: 30px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    overflow: hidden;
    transition: transform 0.3s, box-shadow 0.3s;
}

.order-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 20px rgba(0,0,0,0.15);
}

.order-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 20px;
    background: #f8f9fa;
    border-bottom: 1px solid #e0e0e0;
}

.order-info h3 {
    color: #2c3e50;
    margin-bottom: 5px;
    font-size: 1.2rem;
}

.order-date {
    color: #7f8c8d;
    font-size: 0.9rem;
}

.order-date i {
    margin-right: 5px;
}

/* Status Badges */
.status-badge {
    padding: 5px 10px;
    border-radius: 5px;
    font-size: 0.85rem;
    font-weight: 600;
    text-transform: uppercase;
}

.status-pending {
    background: #fff3cd;
    color: #856404;
}

.status-processing {
    background: #cce5ff;
    color: #004085;
}

.status-completed {
    background: #d4edda;
    color: #155724;
}

.status-cancelled {
    background: #f8d7da;
    color: #721c24;
}

.order-items {
    padding: 20px;
}

.order-item {
    display: flex;
    gap: 15px;
    padding: 10px 0;
    border-bottom: 1px solid #ecf0f1;
}

.order-item:last-child {
    border-bottom: none;
}

.order-item img {
    width: 60px;
    height: 60px;
    object-fit: cover;
    border-radius: 5px;
    border: 1px solid #ecf0f1;
}

.item-details {
    flex: 1;
}

.item-details h4 {
    color: #2c3e50;
    margin-bottom: 5px;
    font-size: 1rem;
}

.item-meta {
    display: flex;
    gap: 20px;
    color: #7f8c8d;
    font-size: 0.9rem;
}

.more-items {
    padding: 10px 0 5px 75px;
    color: #7f8c8d;
    font-size: 0.9rem;
    font-style: italic;
}

.more-items i {
    margin-right: 5px;
}

.order-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 20px;
    background: #f8f9fa;
    border-top: 1px solid #e0e0e0;
}

.order-total {
    font-size: 1.1rem;
    color: #2c3e50;
}

.item-count {
    display: block;
    color: #7f8c8d;
    font-size: 0.85rem;
    margin-top: 5px;
}

.order-actions {
    display: flex;
    gap: 10px;
}

.btn-view, .btn-cancel, .btn-review {
    padding: 8px 15px;
    border-radius: 5px;
    text-decoration: none;
    font-size: 0.9rem;
    transition: all 0.3s;
    display: inline-flex;
    align-items: center;
    gap: 5px;
    border: none;
    cursor: pointer;
}

.btn-view {
    background: #3498db;
    color: white;
}

.btn-view:hover {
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

.btn-review {
    background: #f39c12;
    color: white;
}

.btn-review:hover {
    background: #e67e22;
    transform: translateY(-2px);
}

.cancelled-label {
    color: #7f8c8d;
    font-size: 0.9rem;
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 8px 0;
}

/* Order Stats */
.order-stats {
    max-width: 900px;
    margin: 40px auto 0;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 20px;
    background: white;
    padding: 20px;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

.stat-item {
    text-align: center;
}

.stat-value {
    display: block;
    font-size: 1.5rem;
    font-weight: bold;
    color: #2c3e50;
    margin-bottom: 5px;
}

.stat-label {
    color: #7f8c8d;
    font-size: 0.9rem;
}

/* No Orders */
.no-orders {
    text-align: center;
    padding: 80px 20px;
    background: white;
    border-radius: 10px;
    max-width: 600px;
    margin: 0 auto;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

.no-orders i {
    font-size: 5rem;
    color: #e74c3c;
    margin-bottom: 20px;
}

.no-orders h2 {
    color: #2c3e50;
    margin-bottom: 10px;
    font-size: 2rem;
}

.no-orders p {
    color: #7f8c8d;
    margin-bottom: 30px;
    font-size: 1.1rem;
}

.btn-primary {
    display: inline-block;
    padding: 12px 30px;
    background: #3498db;
    color: white;
    text-decoration: none;
    border-radius: 5px;
    font-size: 1rem;
    transition: all 0.3s;
    border: none;
    cursor: pointer;
}

.btn-primary:hover {
    background: #2980b9;
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(52, 152, 219, 0.3);
}

/* Responsive Design */
@media (max-width: 768px) {
    .order-history-page h1 {
        font-size: 2rem;
    }
    
    .order-header {
        flex-direction: column;
        align-items: flex-start;
        gap: 10px;
    }
    
    .order-footer {
        flex-direction: column;
        gap: 15px;
        align-items: flex-start;
    }
    
    .order-actions {
        width: 100%;
        flex-direction: column;
    }
    
    .btn-view, .btn-cancel, .btn-review {
        width: 100%;
        text-align: center;
        justify-content: center;
    }
    
    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
        gap: 15px;
    }
    
    .more-items {
        padding-left: 0;
        text-align: center;
    }
}

@media (max-width: 480px) {
    .order-item {
        flex-direction: column;
        align-items: center;
        text-align: center;
    }
    
    .order-item img {
        width: 80px;
        height: 80px;
    }
    
    .item-meta {
        flex-direction: column;
        gap: 5px;
    }
    
    .stats-grid {
        grid-template-columns: 1fr;
    }
    
    .stat-item {
        padding: 10px 0;
        border-bottom: 1px solid #ecf0f1;
    }
    
    .stat-item:last-child {
        border-bottom: none;
    }
}

/* Print Styles */
@media print {
    .order-actions,
    .btn-primary,
    .alert {
        display: none;
    }
    
    .order-card {
        box-shadow: none;
        border: 1px solid #ddd;
    }
}
</style>

<!-- Add Font Awesome if not already included -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

<!-- Optional JavaScript for any interactive features -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Auto-hide alerts after 5 seconds
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.transition = 'opacity 0.5s ease';
            alert.style.opacity = '0';
            setTimeout(() => {
                alert.style.display = 'none';
            }, 500);
        }, 5000);
    });
});
</script>

<?php require_once 'includes/footer.php'; ?>