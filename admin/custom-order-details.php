<?php
require_once '../includes/config.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit();
}

$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$order_id) {
    header('Location: custom-orders.php');
    exit();
}

// Get custom order details
$query = "SELECT c.*, u.username, u.email, u.phone, u.address 
          FROM custom_orders c 
          JOIN users u ON c.user_id = u.id 
          WHERE c.id = $order_id";
$result = mysqli_query($conn, $query);

if (mysqli_num_rows($result) == 0) {
    $_SESSION['error'] = "Custom order not found";
    header('Location: custom-orders.php');
    exit();
}

$order = mysqli_fetch_assoc($result);

// Handle status update
if (isset($_POST['update_status'])) {
    $new_status = sanitize($_POST['status']);
    
    $update_query = "UPDATE custom_orders SET status = '$new_status' WHERE id = $order_id";
    if (mysqli_query($conn, $update_query)) {
        $_SESSION['success'] = "Order status updated to " . ucfirst(str_replace('_', ' ', $new_status));
        
        // Send email notification to customer
        $subject = "Custom Order Status Update - " . $order['order_number'];
        $message = "Dear {$order['username']},\n\n";
        $message .= "Your custom order #{$order['order_number']} status has been updated to: " . ucfirst(str_replace('_', ' ', $new_status)) . "\n\n";
        
        if ($new_status == 'quoted') {
            $message .= "We have prepared a quote for your custom order. Please log in to your account to review and approve.\n\n";
        } elseif ($new_status == 'approved') {
            $message .= "Great news! Your custom order has been approved and will begin production soon.\n\n";
        } elseif ($new_status == 'in_production') {
            $message .= "Your custom order is now in production. We'll keep you updated on the progress.\n\n";
        } elseif ($new_status == 'completed') {
            $message .= "Your custom order is complete and ready for delivery! Our team will contact you to arrange delivery.\n\n";
        } elseif ($new_status == 'cancelled') {
            $message .= "Your custom order has been cancelled. If you have any questions, please contact us.\n\n";
        }
        
        $message .= "Thank you for choosing " . SITE_NAME . "!\n";
        $message .= "View your order: " . SITE_URL . "my-custom-order.php?id=" . $order_id;
        
        sendEmailNotification($order['email'], $subject, $message);
        
        header("Location: custom-order-details.php?id=$order_id");
        exit();
    } else {
        $error = "Error updating status: " . mysqli_error($conn);
    }
}

// Handle add note
if (isset($_POST['add_note'])) {
    $note = sanitize($_POST['admin_note']);
    $timestamp = date('Y-m-d H:i:s');
    
    $current_notes = $order['admin_notes'];
    $new_note = "\n[$timestamp] Admin: $note";
    
    $update_query = "UPDATE custom_orders SET admin_notes = CONCAT(IFNULL(admin_notes, ''), '$new_note') WHERE id = $order_id";
    if (mysqli_query($conn, $update_query)) {
        $_SESSION['success'] = "Note added successfully";
        header("Location: custom-order-details.php?id=$order_id");
        exit();
    } else {
        $error = "Error adding note: " . mysqli_error($conn);
    }
}

// Handle send message to customer
if (isset($_POST['send_message'])) {
    $subject = sanitize($_POST['message_subject']);
    $message = sanitize($_POST['message_content']);
    
    $email_message = "Dear {$order['username']},\n\n";
    $email_message .= "$message\n\n";
    $email_message .= "Regarding your custom order #{$order['order_number']}\n";
    $email_message .= "Order Type: " . ucfirst($order['furniture_type']) . "\n\n";
    $email_message .= "Thank you,\n" . SITE_NAME . " Team";
    
    if (sendEmailNotification($order['email'], $subject, $email_message)) {
        $_SESSION['success'] = "Message sent to customer";
    } else {
        $error = "Error sending message";
    }
    header("Location: custom-order-details.php?id=$order_id");
    exit();
}

// Get messages from session
$success = isset($_SESSION['success']) ? $_SESSION['success'] : '';
$error = isset($error) ? $error : (isset($_SESSION['error']) ? $_SESSION['error'] : '');
unset($_SESSION['success']);
unset($_SESSION['error']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Custom Order Details - Admin Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Montserrat', sans-serif;
            background: #f5f7fa;
            color: #2c3e50;
        }

        .admin-wrapper {
            display: flex;
            min-height: 100vh;
        }

        .admin-sidebar {
            width: 280px;
            background: linear-gradient(135deg, #1a2634 0%, #2c3e50 100%);
            color: white;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            box-shadow: 2px 0 20px rgba(0,0,0,0.1);
        }

        .sidebar-header {
            padding: 30px 20px;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        .sidebar-header h3 {
            font-size: 1.5rem;
            font-weight: 600;
            color: #c9a96b;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .sidebar-menu {
            list-style: none;
            padding: 20px 0;
        }

        .sidebar-menu li {
            margin: 5px 15px;
        }

        .sidebar-menu li a {
            display: flex;
            align-items: center;
            padding: 12px 20px;
            color: rgba(255,255,255,0.8);
            text-decoration: none;
            border-radius: 10px;
            transition: all 0.3s ease;
            gap: 12px;
        }

        .sidebar-menu li a i {
            width: 20px;
            font-size: 1.1rem;
            color: #c9a96b;
        }

        .sidebar-menu li a:hover,
        .sidebar-menu li a.active {
            background: #c9a96b;
            color: #1a2634;
        }

        .sidebar-menu li a:hover i,
        .sidebar-menu li a.active i {
            color: #1a2634;
        }

        .admin-content {
            flex: 1;
            margin-left: 280px;
            padding: 30px;
        }

        .page-header {
            background: white;
            padding: 25px 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 15px rgba(0,0,0,0.05);
            border-left: 4px solid #c9a96b;
        }

        .page-header h2 {
            color: #2c3e50;
            font-size: 1.8rem;
            font-weight: 600;
        }

        .header-actions {
            display: flex;
            gap: 15px;
        }

        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            font-size: 0.95rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
        }

        .btn-primary {
            background: #c9a96b;
            color: white;
        }

        .btn-primary:hover {
            background: #b89456;
            transform: translateY(-2px);
        }

        .btn-secondary {
            background: #3498db;
            color: white;
        }

        .btn-secondary:hover {
            background: #2980b9;
        }

        .btn-danger {
            background: #e74c3c;
            color: white;
        }

        .btn-danger:hover {
            background: #c0392b;
        }

        .btn-success {
            background: #27ae60;
            color: white;
        }

        .btn-success:hover {
            background: #229954;
        }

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

        /* Order Info Cards */
        .order-info-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 30px;
            margin-bottom: 30px;
        }

        .info-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.05);
        }

        .info-card h3 {
            color: #2c3e50;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #ecf0f1;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .info-card h3 i {
            color: #c9a96b;
        }

        .info-row {
            display: flex;
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 1px solid #ecf0f1;
        }

        .info-row:last-child {
            border-bottom: none;
        }

        .info-label {
            width: 140px;
            color: #7f8c8d;
            font-weight: 500;
        }

        .info-value {
            flex: 1;
            color: #2c3e50;
            font-weight: 600;
        }

        .status-badge {
            display: inline-block;
            padding: 6px 15px;
            border-radius: 30px;
            font-size: 0.9rem;
            font-weight: 600;
        }

        .status-pending { background: #fff3cd; color: #856404; }
        .status-contacted { background: #cce5ff; color: #004085; }
        .status-quoted { background: #d4edda; color: #155724; }
        .status-approved { background: #d4edda; color: #155724; }
        .status-in_production { background: #e8f4fd; color: #3498db; }
        .status-completed { background: #27ae60; color: white; }
        .status-cancelled { background: #f8d7da; color: #721c24; }

        /* Status Timeline */
        .timeline {
            margin: 30px 0;
            position: relative;
        }

        .timeline::before {
            content: '';
            position: absolute;
            left: 20px;
            top: 0;
            bottom: 0;
            width: 2px;
            background: #ecf0f1;
        }

        .timeline-item {
            position: relative;
            padding-left: 50px;
            margin-bottom: 25px;
        }

        .timeline-icon {
            position: absolute;
            left: 10px;
            width: 24px;
            height: 24px;
            background: white;
            border: 2px solid #c9a96b;
            border-radius: 50%;
            z-index: 1;
        }

        .timeline-icon.completed {
            background: #27ae60;
            border-color: #27ae60;
        }

        .timeline-content {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
        }

        .timeline-title {
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 5px;
        }

        .timeline-date {
            font-size: 0.85rem;
            color: #7f8c8d;
        }

        /* Reference Image */
        .reference-image {
            max-width: 100%;
            max-height: 300px;
            border-radius: 8px;
            margin-top: 15px;
            border: 2px solid #ecf0f1;
        }

        /* Notes Section */
        .notes-section {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.05);
        }

        .note-item {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 15px;
            border-left: 4px solid #c9a96b;
        }

        .note-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            font-size: 0.85rem;
            color: #7f8c8d;
        }

        .note-content {
            color: #2c3e50;
            line-height: 1.6;
        }

        .add-note-form {
            margin-top: 20px;
        }

        .add-note-form textarea {
            width: 100%;
            padding: 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-family: inherit;
            margin-bottom: 15px;
        }

        /* Message Modal */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.5);
            align-items: center;
            justify-content: center;
            z-index: 1000;
        }

        .modal-content {
            background: white;
            border-radius: 15px;
            padding: 30px;
            max-width: 500px;
            width: 90%;
            animation: modalSlideIn 0.3s ease;
        }

        @keyframes modalSlideIn {
            from {
                transform: translateY(-50px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #ecf0f1;
        }

        .modal-header h3 {
            color: #2c3e50;
        }

        .close {
            font-size: 1.5rem;
            cursor: pointer;
            color: #7f8c8d;
        }

        .close:hover {
            color: #e74c3c;
        }

        .modal input,
        .modal textarea {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            margin-bottom: 15px;
            font-family: inherit;
        }

        @media (max-width: 992px) {
            .order-info-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            .admin-sidebar {
                width: 0;
                display: none;
            }
            
            .admin-content {
                margin-left: 0;
            }
            
            .info-row {
                flex-direction: column;
            }
            
            .info-label {
                width: 100%;
                margin-bottom: 5px;
            }
        }
    </style>
</head>
<body>
    <div class="admin-wrapper">
        <nav class="admin-sidebar">
            <div class="sidebar-header">
                <h3>Admin Panel</h3>
            </div>
            <ul class="sidebar-menu">
                <li><a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li><a href="manage_orders.php"><i class="fas fa-shopping-cart"></i> Manage Orders</a></li>
                <li><a href="manage_products.php"><i class="fas fa-chair"></i> Manage Products</a></li>
                <li><a href="custom-orders.php" class="active"><i class="fas fa-pencil-ruler"></i> Custom Orders</a></li>
                <li><a href="categories.php"><i class="fas fa-tags"></i> Categories</a></li>
                <li><a href="coupons.php"><i class="fas fa-ticket-alt"></i> Coupons</a></li>
                <li><a href="manage_users.php"><i class="fas fa-users"></i> Manage Users</a></li>
                <li><a href="reports.php"><i class="fas fa-chart-bar"></i> Reports</a></li>
                <li><a href="settings.php"><i class="fas fa-cog"></i> Settings</a></li>
                <li><a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </nav>
        
        <main class="admin-content">
            <div class="page-header">
                <h2><i class="fas fa-pencil-ruler"></i> Custom Order Details</h2>
                <div class="header-actions">
                    <a href="custom-orders.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Back to List
                    </a>
                    <button onclick="showMessageModal()" class="btn btn-primary">
                        <i class="fas fa-envelope"></i> Message Customer
                    </button>
                </div>
            </div>
            
            <?php if($success): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                </div>
            <?php endif; ?>
            
            <?php if($error): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <!-- Order Information -->
            <div class="order-info-grid">
                <!-- Main Order Details -->
                <div class="info-card">
                    <h3><i class="fas fa-info-circle"></i> Order Information</h3>
                    
                    <div class="info-row">
                        <span class="info-label">Order Number:</span>
                        <span class="info-value"><?php echo $order['order_number']; ?></span>
                    </div>
                    
                    <div class="info-row">
                        <span class="info-label">Status:</span>
                        <span class="info-value">
                            <form method="POST" style="display: inline;">
                                <select name="status" onchange="this.form.submit()" class="status-select" style="padding: 8px; border-radius: 5px;">
                                    <option value="pending" <?php echo $order['status']=='pending'?'selected':''; ?>>Pending</option>
                                    <option value="contacted" <?php echo $order['status']=='contacted'?'selected':''; ?>>Contacted</option>
                                    <option value="quoted" <?php echo $order['status']=='quoted'?'selected':''; ?>>Quoted</option>
                                    <option value="approved" <?php echo $order['status']=='approved'?'selected':''; ?>>Approved</option>
                                    <option value="in_production" <?php echo $order['status']=='in_production'?'selected':''; ?>>In Production</option>
                                    <option value="completed" <?php echo $order['status']=='completed'?'selected':''; ?>>Completed</option>
                                    <option value="cancelled" <?php echo $order['status']=='cancelled'?'selected':''; ?>>Cancelled</option>
                                </select>
                                <input type="hidden" name="update_status" value="1">
                            </form>
                        </span>
                    </div>
                    
                    <div class="info-row">
                        <span class="info-label">Created Date:</span>
                        <span class="info-value"><?php echo date('F j, Y \a\t g:i a', strtotime($order['created_at'])); ?></span>
                    </div>
                    
                    <div class="info-row">
                        <span class="info-label">Last Updated:</span>
                        <span class="info-value"><?php echo date('F j, Y \a\t g:i a', strtotime($order['updated_at'])); ?></span>
                    </div>
                    
                    <h3 style="margin-top: 25px;"><i class="fas fa-couch"></i> Product Details</h3>
                    
                    <div class="info-row">
                        <span class="info-label">Furniture Type:</span>
                        <span class="info-value"><?php echo ucfirst(str_replace('_', ' ', $order['furniture_type'])); ?></span>
                    </div>
                    
                    <div class="info-row">
                        <span class="info-label">Material:</span>
                        <span class="info-value"><?php echo $order['material'] ?: 'Not specified'; ?></span>
                    </div>
                    
                    <div class="info-row">
                        <span class="info-label">Dimensions:</span>
                        <span class="info-value"><?php echo $order['dimensions'] ?: 'Not specified'; ?></span>
                    </div>
                    
                    <div class="info-row">
                        <span class="info-label">Color/Finish:</span>
                        <span class="info-value"><?php echo $order['color'] ?: 'Not specified'; ?></span>
                    </div>
                    
                    <div class="info-row">
                        <span class="info-label">Finish Type:</span>
                        <span class="info-value"><?php echo $order['finish'] ?: 'Not specified'; ?></span>
                    </div>
                    
                    <div class="info-row">
                        <span class="info-label">Quantity:</span>
                        <span class="info-value"><?php echo $order['quantity']; ?></span>
                    </div>
                    
                    <div class="info-row">
                        <span class="info-label">Budget:</span>
                        <span class="info-value">
                            <?php if($order['budget'] > 0): ?>
                                <strong style="color: #27ae60;">NPR <?php echo number_format($order['budget']); ?></strong>
                            <?php else: ?>
                                Not specified
                            <?php endif; ?>
                        </span>
                    </div>
                    
                    <div class="info-row">
                        <span class="info-label">Need By Date:</span>
                        <span class="info-value">
                            <?php echo $order['delivery_date'] ? date('F j, Y', strtotime($order['delivery_date'])) : 'Not specified'; ?>
                        </span>
                    </div>
                    
                    <div class="info-row">
                        <span class="info-label">Description:</span>
                        <span class="info-value" style="line-height: 1.6;"><?php echo nl2br(htmlspecialchars($order['description'])); ?></span>
                    </div>
                    
                    <?php if($order['special_instructions']): ?>
                    <div class="info-row">
                        <span class="info-label">Special Instructions:</span>
                        <span class="info-value" style="line-height: 1.6;"><?php echo nl2br(htmlspecialchars($order['special_instructions'])); ?></span>
                    </div>
                    <?php endif; ?>
                    
                    <?php if($order['reference_image']): ?>
                    <div class="info-row">
                        <span class="info-label">Reference Image:</span>
                        <span class="info-value">
                            <img src="../assets/images/custom-orders/<?php echo $order['reference_image']; ?>" 
                                 alt="Reference Image" class="reference-image">
                        </span>
                    </div>
                    <?php endif; ?>
                </div>
                
                <!-- Customer Information -->
                <div class="info-card">
                    <h3><i class="fas fa-user"></i> Customer Information</h3>
                    
                    <div class="info-row">
                        <span class="info-label">Name:</span>
                        <span class="info-value"><?php echo htmlspecialchars($order['username']); ?></span>
                    </div>
                    
                    <div class="info-row">
                        <span class="info-label">Email:</span>
                        <span class="info-value">
                            <a href="mailto:<?php echo $order['email']; ?>"><?php echo $order['email']; ?></a>
                        </span>
                    </div>
                    
                    <div class="info-row">
                        <span class="info-label">Phone:</span>
                        <span class="info-value">
                            <?php if($order['phone']): ?>
                                <a href="tel:<?php echo $order['phone']; ?>"><?php echo $order['phone']; ?></a>
                            <?php else: ?>
                                Not provided
                            <?php endif; ?>
                        </span>
                    </div>
                    
                    <div class="info-row">
                        <span class="info-label">Address:</span>
                        <span class="info-value"><?php echo nl2br(htmlspecialchars($order['address'] ?: 'Not provided')); ?></span>
                    </div>
                    
                    <div class="info-row">
                        <span class="info-label">Customer ID:</span>
                        <span class="info-value">#<?php echo $order['user_id']; ?></span>
                    </div>
                    
                    <div style="margin-top: 20px; display: flex; gap: 10px;">
                        <a href="mailto:<?php echo $order['email']; ?>" class="btn btn-secondary" style="flex: 1;">
                            <i class="fas fa-envelope"></i> Email
                        </a>
                        <?php if($order['phone']): ?>
                        <a href="tel:<?php echo $order['phone']; ?>" class="btn btn-secondary" style="flex: 1;">
                            <i class="fas fa-phone"></i> Call
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Admin Notes Section -->
            <div class="notes-section">
                <h3><i class="fas fa-sticky-note"></i> Admin Notes</h3>
                
                <?php if($order['admin_notes']): ?>
                    <?php 
                    $notes = explode("\n", $order['admin_notes']);
                    foreach($notes as $note): 
                        if(trim($note)):
                    ?>
                    <div class="note-item">
                        <?php
                        if(preg_match('/\[(.*?)\]\s*(.*?):\s*(.*)/', $note, $matches)) {
                            $date = $matches[1];
                            $author = $matches[2];
                            $content = $matches[3];
                        ?>
                        <div class="note-header">
                            <span><i class="far fa-clock"></i> <?php echo date('F j, Y \a\t g:i a', strtotime($date)); ?></span>
                            <span><i class="fas fa-user"></i> <?php echo $author; ?></span>
                        </div>
                        <div class="note-content"><?php echo nl2br(htmlspecialchars($content)); ?></div>
                        <?php } else { ?>
                        <div class="note-content"><?php echo nl2br(htmlspecialchars($note)); ?></div>
                        <?php } ?>
                    </div>
                    <?php 
                        endif;
                    endforeach; 
                    ?>
                <?php else: ?>
                    <p style="color: #7f8c8d; text-align: center; padding: 20px;">No notes yet</p>
                <?php endif; ?>
                
                <form method="POST" class="add-note-form">
                    <textarea name="admin_note" rows="3" placeholder="Add a note..." required></textarea>
                    <button type="submit" name="add_note" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Add Note
                    </button>
                </form>
            </div>
            
            <!-- Quick Actions -->
            <div style="display: flex; gap: 15px; justify-content: center; margin-top: 20px;">
                <a href="custom-orders.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to List
                </a>
                <a href="?delete=<?php echo $order['id']; ?>" 
                   class="btn btn-danger"
                   onclick="return confirm('Are you sure you want to delete this custom order?')">
                    <i class="fas fa-trash"></i> Delete Order
                </a>
                <button onclick="window.print()" class="btn btn-primary">
                    <i class="fas fa-print"></i> Print Details
                </button>
            </div>
        </main>
    </div>

    <!-- Message Modal -->
    <div id="messageModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-envelope"></i> Send Message to Customer</h3>
                <span class="close" onclick="closeMessageModal()">&times;</span>
            </div>
            <form method="POST">
                <input type="text" name="message_subject" placeholder="Subject" required>
                <textarea name="message_content" rows="5" placeholder="Your message..." required></textarea>
                <button type="submit" name="send_message" class="btn btn-primary" style="width: 100%;">
                    <i class="fas fa-paper-plane"></i> Send Message
                </button>
            </form>
        </div>
    </div>

    <script>
        function showMessageModal() {
            document.getElementById('messageModal').style.display = 'flex';
        }
        
        function closeMessageModal() {
            document.getElementById('messageModal').style.display = 'none';
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('messageModal');
            if (event.target == modal) {
                modal.style.display = 'none';
            }
        }
        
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
</body>
</html>