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

// Verify order belongs to user and can be cancelled
$query = "SELECT * FROM orders WHERE id = $order_id AND user_id = $user_id";
$result = mysqli_query($conn, $query);

if (!$result) {
    $_SESSION['error'] = "Database error: " . mysqli_error($conn);
    header('Location: order-history.php');
    exit();
}

if (mysqli_num_rows($result) == 0) {
    $_SESSION['error'] = "Order not found or you don't have permission to cancel it.";
    header('Location: order-history.php');
    exit();
}

$order = mysqli_fetch_assoc($result);

// Check if order can be cancelled (only pending orders can be cancelled)
if ($order['status'] != 'pending') {
    $_SESSION['error'] = "Only pending orders can be cancelled. This order is already " . $order['status'] . ".";
    header('Location: order-history.php');
    exit();
}

// Check if order is older than 24 hours (optional cancellation policy)
$order_date = strtotime($order['order_date']);
$current_time = time();
$hours_diff = ($current_time - $order_date) / 3600;

if ($hours_diff > 24) {
    $_SESSION['error'] = "Orders can only be cancelled within 24 hours of placing them.";
    header('Location: order-history.php');
    exit();
}

// Begin transaction
mysqli_begin_transaction($conn);

try {
    // Get order items to restore stock
    $items_query = "SELECT product_id, quantity FROM order_items WHERE order_id = $order_id";
    $items_result = mysqli_query($conn, $items_query);
    
    if (!$items_result) {
        throw new Exception("Error fetching order items: " . mysqli_error($conn));
    }
    
    $restored_items = [];
    while ($item = mysqli_fetch_assoc($items_result)) {
        // Restore product stock
        $update_stock = "UPDATE products SET stock = stock + {$item['quantity']} WHERE id = {$item['product_id']}";
        if (!mysqli_query($conn, $update_stock)) {
            throw new Exception("Error restoring stock for product ID {$item['product_id']}: " . mysqli_error($conn));
        }
        $restored_items[] = $item;
    }
    
    // Update order status to cancelled
    $update_query = "UPDATE orders SET status = 'cancelled' WHERE id = $order_id";
    if (!mysqli_query($conn, $update_query)) {
        throw new Exception("Error updating order status: " . mysqli_error($conn));
    }
    
    // If coupon was used, restore coupon usage (optional)
    if (!empty($order['coupon_code'])) {
        // You might want to delete or mark the coupon usage as cancelled
        $delete_usage = "DELETE FROM coupon_usage WHERE order_id = $order_id";
        mysqli_query($conn, $delete_usage); // Non-critical, don't throw exception if fails
    }
    
    // Commit transaction
    mysqli_commit($conn);
    
    // Send email notification
    $user_query = "SELECT email, username FROM users WHERE id = $user_id";
    $user_result = mysqli_query($conn, $user_query);
    
    if ($user_result && mysqli_num_rows($user_result) > 0) {
        $user = mysqli_fetch_assoc($user_result);
        
        $subject = "Order Cancelled - " . $order['order_number'];
        
        // Build email message with better formatting
        $message = "
        <!DOCTYPE html>
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #f8f9fa; padding: 20px; text-align: center; border-bottom: 3px solid #e74c3c; }
                .content { padding: 30px 20px; }
                .order-details { background: #f8f9fa; padding: 20px; border-radius: 5px; margin: 20px 0; }
                .order-details ul { list-style: none; padding: 0; }
                .order-details li { padding: 8px 0; border-bottom: 1px solid #dee2e6; }
                .order-details li:last-child { border-bottom: none; }
                .footer { text-align: center; padding: 20px; color: #6c757d; font-size: 0.9rem; border-top: 1px solid #dee2e6; }
                .badge { background: #e74c3c; color: white; padding: 5px 10px; border-radius: 3px; display: inline-block; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h2>Order Cancellation Confirmation</h2>
                </div>
                <div class='content'>
                    <p>Dear <strong>{$user['username']}</strong>,</p>
                    <p>Your order has been successfully cancelled as requested.</p>
                    
                    <div class='order-details'>
                        <h3>Cancelled Order Details</h3>
                        <ul>
                            <li><strong>Order Number:</strong> {$order['order_number']}</li>
                            <li><strong>Order Date:</strong> " . date('F j, Y \a\t g:i a', strtotime($order['order_date'])) . "</li>
                            <li><strong>Cancellation Date:</strong> " . date('F j, Y \a\t g:i a') . "</li>
                            <li><strong>Total Amount:</strong> NPR " . number_format($order['total_amount']) . "</li>
                            <li><strong>Payment Method:</strong> " . ucfirst($order['payment_method']) . "</li>
                        </ul>
                    </div>
                    
                    <div class='restored-items'>
                        <h4>Items Cancelled:</h4>
                        <ul>
        ";
        
        foreach ($restored_items as $item) {
            // Get product name
            $prod_query = "SELECT name FROM products WHERE id = {$item['product_id']}";
            $prod_result = mysqli_query($conn, $prod_query);
            $product_name = ($prod_result && mysqli_num_rows($prod_result) > 0) 
                ? mysqli_fetch_assoc($prod_result)['name'] 
                : "Product #{$item['product_id']}";
            
            $message .= "<li>{$product_name} - Quantity: {$item['quantity']}</li>";
        }
        
        $message .= "
                        </ul>
                    </div>
                    
                    <p>If you have any questions about this cancellation, please don't hesitate to contact our customer support.</p>
                    <p>We hope to serve you again soon!</p>
                </div>
                <div class='footer'>
                    <p>&copy; " . date('Y') . " " . SITE_NAME . ". All rights reserved.</p>
                    <p><small>This is an automated message, please do not reply.</small></p>
                </div>
            </div>
        </body>
        </html>
        ";
        
        sendEmailNotification($user['email'], $subject, $message);
    }
    
    $_SESSION['success'] = "Order #{$order['order_number']} has been cancelled successfully. The items have been returned to stock.";
    
} catch (Exception $e) {
    mysqli_rollback($conn);
    $_SESSION['error'] = "Error cancelling order: " . $e->getMessage();
    
    // Log the error for debugging
    error_log("Order cancellation error: " . $e->getMessage() . " - Order ID: $order_id");
}

// Redirect back to order history
header('Location: order-history.php');
exit();
?>