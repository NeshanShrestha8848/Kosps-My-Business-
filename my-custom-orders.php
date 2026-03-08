<?php
require_once 'includes/config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Get user's custom orders
$orders_query = "SELECT * FROM custom_orders WHERE user_id = $user_id ORDER BY created_at DESC";
$orders_result = mysqli_query($conn, $orders_query);

require_once 'includes/header.php';
?>

<div class="my-orders-page">
    <div class="container">
        <div class="page-header">
            <h1><i class="fas fa-pencil-ruler"></i> My Custom Orders</h1>
            <p>Track and manage your custom furniture orders</p>
        </div>
        
        <?php if(mysqli_num_rows($orders_result) > 0): ?>
            <div class="orders-grid">
                <?php while($order = mysqli_fetch_assoc($orders_result)): 
                    $status_class = str_replace('_', '-', $order['status']);
                    $can_cancel = in_array($order['status'], ['pending', 'contacted', 'quoted']);
                ?>
                    <div class="order-card">
                        <div class="order-header">
                            <span class="order-number"><?php echo $order['order_number']; ?></span>
                            <span class="order-status status-<?php echo $status_class; ?>">
                                <?php 
                                $status_labels = [
                                    'pending' => 'Pending',
                                    'contacted' => 'Contacted',
                                    'quoted' => 'Quote Sent',
                                    'approved' => 'Approved',
                                    'in_production' => 'In Production',
                                    'completed' => 'Completed',
                                    'cancelled' => 'Cancelled',
                                    'cancelled_by_user' => 'Cancelled'
                                ];
                                echo $status_labels[$order['status']] ?? ucfirst(str_replace('_', ' ', $order['status']));
                                ?>
                            </span>
                        </div>
                        
                        <div class="order-body">
                            <div class="order-detail">
                                <i class="fas fa-couch"></i>
                                <span><?php echo ucfirst(str_replace('_', ' ', $order['furniture_type'])); ?></span>
                            </div>
                            <div class="order-detail">
                                <i class="fas fa-calendar"></i>
                                <span><?php echo date('M d, Y', strtotime($order['created_at'])); ?></span>
                            </div>
                            <?php if($order['budget'] > 0): ?>
                                <div class="order-detail">
                                    <i class="fas fa-money-bill-wave"></i>
                                    <span>NPR <?php echo number_format($order['budget']); ?></span>
                                </div>
                            <?php endif; ?>
                            <div class="order-detail">
                                <i class="fas fa-cubes"></i>
                                <span>Qty: <?php echo $order['quantity']; ?></span>
                            </div>
                        </div>
                        
                        <div class="order-footer">
                            <a href="custom-order-details.php?id=<?php echo $order['id']; ?>" class="btn-view">
                                <i class="fas fa-eye"></i> View Details
                            </a>
                            <?php if($can_cancel): ?>
                                <a href="custom-order.php?cancel=1&id=<?php echo $order['id']; ?>" 
                                   class="btn-cancel"
                                   onclick="return confirm('Cancel this order?')">
                                    <i class="fas fa-times"></i> Cancel
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="no-orders">
                <i class="fas fa-pencil-ruler"></i>
                <h2>No Custom Orders Yet</h2>
                <p>You haven't placed any custom orders. Create your first custom furniture piece!</p>
                <a href="custom-order.php" class="btn btn-primary">Start Custom Order</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<style>
.my-orders-page {
    padding: 60px 0;
    background: #f8f9fa;
    min-height: 80vh;
}

.page-header {
    text-align: center;
    margin-bottom: 50px;
}

.page-header h1 {
    font-size: 2.5rem;
    color: #2c3e50;
    margin-bottom: 10px;
}

.page-header h1 i {
    color: #c9a96b;
}

.page-header p {
    color: #7f8c8d;
    font-size: 1.1rem;
}

.orders-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
    gap: 30px;
    max-width: 1200px;
    margin: 0 auto;
}

.order-card {
    background: white;
    border-radius: 15px;
    overflow: hidden;
    box-shadow: 0 5px 20px rgba(0,0,0,0.1);
    transition: all 0.3s;
}

.order-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.15);
}

.order-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 20px;
    background: #f8f9fa;
    border-bottom: 1px solid #ecf0f1;
}

.order-number {
    font-weight: 700;
    color: #2c3e50;
    font-size: 1rem;
}

.order-status {
    padding: 5px 15px;
    border-radius: 30px;
    font-size: 0.85rem;
    font-weight: 600;
}

.order-body {
    padding: 20px;
}

.order-detail {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 12px;
    color: #7f8c8d;
}

.order-detail i {
    width: 20px;
    color: #c9a96b;
}

.order-footer {
    display: flex;
    gap: 10px;
    padding: 20px;
    background: #f8f9fa;
    border-top: 1px solid #ecf0f1;
}

.btn-view, .btn-cancel {
    flex: 1;
    padding: 10px;
    text-align: center;
    border-radius: 5px;
    text-decoration: none;
    font-size: 0.9rem;
    transition: all 0.3s;
}

.btn-view {
    background: #3498db;
    color: white;
}

.btn-view:hover {
    background: #2980b9;
}

.btn-cancel {
    background: #e74c3c;
    color: white;
}

.btn-cancel:hover {
    background: #c0392b;
}

.no-orders {
    text-align: center;
    padding: 80px 20px;
    background: white;
    border-radius: 15px;
    max-width: 600px;
    margin: 0 auto;
}

.no-orders i {
    font-size: 5rem;
    color: #c9a96b;
    margin-bottom: 20px;
}

.no-orders h2 {
    color: #2c3e50;
    margin-bottom: 10px;
}

.no-orders p {
    color: #7f8c8d;
    margin-bottom: 30px;
}

.btn-primary {
    display: inline-block;
    padding: 12px 30px;
    background: #c9a96b;
    color: white;
    text-decoration: none;
    border-radius: 5px;
    font-size: 1rem;
    transition: all 0.3s;
}

.btn-primary:hover {
    background: #b89456;
    transform: translateY(-2px);
}

@media (max-width: 768px) {
    .page-header h1 {
        font-size: 2rem;
    }
    
    .orders-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<?php require_once 'includes/footer.php'; ?>