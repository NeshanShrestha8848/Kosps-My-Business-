<?php
require_once 'includes/config.php';

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
    exit();
}

$user_id = $_SESSION['user_id'];
$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Verify order belongs to user and is pending
$query = "SELECT * FROM orders WHERE id = $order_id AND user_id = $user_id AND status = 'pending'";
$result = mysqli_query($conn, $query);

if (mysqli_num_rows($result) == 0) {
    $_SESSION['error'] = "Order not found or cannot be cancelled.";
    header('Location: order-history.php');
    exit();
}

$order = mysqli_fetch_assoc($result);

require_once 'includes/header.php';
?>

<div class="cancel-order-page">
    <div class="container">
        <div class="cancel-form-container">
            <h1>Cancel Order</h1>
            <p>Are you sure you want to cancel order #<?php echo $order['order_number']; ?>?</p>
            
            <form action="cancel-order.php" method="POST" class="cancel-form">
                <input type="hidden" name="order_id" value="<?php echo $order_id; ?>">
                
                <div class="form-group">
                    <label for="reason">Reason for cancellation (optional):</label>
                    <select id="reason" name="reason">
                        <option value="">Select a reason</option>
                        <option value="changed_mind">Changed my mind</option>
                        <option value="found_cheaper">Found cheaper elsewhere</option>
                        <option value="delivery_time">Delivery time too long</option>
                        <option value="ordering_error">Ordered by mistake</option>
                        <option value="other">Other</option>
                    </select>
                </div>
                
                <div class="form-actions">
                    <button type="submit" name="confirm_cancel" class="btn-cancel">
                        <i class="fas fa-check"></i> Yes, Cancel Order
                    </button>
                    <a href="order-history.php" class="btn-back">
                        <i class="fas fa-arrow-left"></i> No, Go Back
                    </a>
                </div>
            </form>
            
            <div class="order-summary">
                <h3>Order Summary</h3>
                <p><strong>Total Amount:</strong> NPR <?php echo number_format($order['total_amount']); ?></p>
                <p><strong>Order Date:</strong> <?php echo date('F j, Y', strtotime($order['order_date'])); ?></p>
            </div>
        </div>
    </div>
</div>

<style>
.cancel-order-page {
    padding: 60px 0;
    background: #f8f9fa;
    min-height: 60vh;
}

.cancel-form-container {
    max-width: 500px;
    margin: 0 auto;
    background: white;
    padding: 40px;
    border-radius: 10px;
    box-shadow: 0 2px 20px rgba(0,0,0,0.1);
}

.cancel-form-container h1 {
    color: #2c3e50;
    margin-bottom: 15px;
    text-align: center;
}

.cancel-form-container p {
    color: #7f8c8d;
    margin-bottom: 30px;
    text-align: center;
}

.cancel-form {
    margin-bottom: 30px;
}

.form-group {
    margin-bottom: 20px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    color: #2c3e50;
    font-weight: 500;
}

.form-group select {
    width: 100%;
    padding: 12px;
    border: 2px solid #e0e0e0;
    border-radius: 5px;
    font-size: 1rem;
}

.form-actions {
    display: flex;
    gap: 15px;
}

.btn-cancel, .btn-back {
    flex: 1;
    padding: 12px;
    text-align: center;
    text-decoration: none;
    border-radius: 5px;
    font-size: 1rem;
    transition: all 0.3s;
    border: none;
    cursor: pointer;
}

.btn-cancel {
    background: #e74c3c;
    color: white;
}

.btn-cancel:hover {
    background: #c0392b;
}

.btn-back {
    background: #3498db;
    color: white;
}

.btn-back:hover {
    background: #2980b9;
}

.order-summary {
    background: #f8f9fa;
    padding: 20px;
    border-radius: 5px;
}

.order-summary h3 {
    color: #2c3e50;
    margin-bottom: 15px;
    padding-bottom: 10px;
    border-bottom: 1px solid #e0e0e0;
}

.order-summary p {
    color: #2c3e50;
    margin-bottom: 10px;
    text-align: left;
}

@media (max-width: 768px) {
    .form-actions {
        flex-direction: column;
    }
}
</style>

<?php require_once 'includes/footer.php'; ?>