<?php
require_once '../includes/config.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit();
}

// Handle status update
if (isset($_POST['update_status'])) {
    $order_id = (int)$_POST['order_id'];
    $new_status = sanitize($_POST['status']);
    
    // Get current order status
    $current_query = "SELECT status FROM orders WHERE id = $order_id";
    $current_result = mysqli_query($conn, $current_query);
    $current = mysqli_fetch_assoc($current_result);
    $old_status = $current['status'];
    
    // Begin transaction
    mysqli_begin_transaction($conn);
    
    try {
        // If changing from cancelled to something else, restore stock
        if ($old_status == 'cancelled' && $new_status != 'cancelled') {
            $items_query = "SELECT product_id, quantity FROM order_items WHERE order_id = $order_id";
            $items_result = mysqli_query($conn, $items_query);
            
            while ($item = mysqli_fetch_assoc($items_result)) {
                // Decrease stock (remove from inventory)
                $update_stock = "UPDATE products SET stock = stock - {$item['quantity']} WHERE id = {$item['product_id']}";
                mysqli_query($conn, $update_stock);
            }
        }
        
        // If changing to cancelled, restore stock
        if ($old_status != 'cancelled' && $new_status == 'cancelled') {
            $items_query = "SELECT product_id, quantity FROM order_items WHERE order_id = $order_id";
            $items_result = mysqli_query($conn, $items_query);
            
            while ($item = mysqli_fetch_assoc($items_result)) {
                // Restore stock
                $update_stock = "UPDATE products SET stock = stock + {$item['quantity']} WHERE id = {$item['product_id']}";
                mysqli_query($conn, $update_stock);
            }
        }
        
        // Update order status
        $update_query = "UPDATE orders SET status = '$new_status' WHERE id = $order_id";
        mysqli_query($conn, $update_query);
        
        mysqli_commit($conn);
        $_SESSION['success'] = "Order #$order_id status updated from $old_status to $new_status";
        
    } catch (Exception $e) {
        mysqli_rollback($conn);
        $_SESSION['error'] = "Error updating order status: " . $e->getMessage();
    }
    
    header('Location: manage_orders.php');
    exit();
}

// Handle bulk action
if (isset($_POST['bulk_action']) && isset($_POST['selected_orders'])) {
    $action = $_POST['bulk_action'];
    $selected = $_POST['selected_orders'];
    $order_ids = implode(',', array_map('intval', $selected));
    
    mysqli_begin_transaction($conn);
    
    try {
        if ($action == 'delete') {
            // Only allow deletion of cancelled orders
            $check_query = "SELECT id FROM orders WHERE id IN ($order_ids) AND status != 'cancelled'";
            $check_result = mysqli_query($conn, $check_query);
            
            if (mysqli_num_rows($check_result) > 0) {
                throw new Exception("Only cancelled orders can be deleted. Some selected orders are not cancelled.");
            }
            
            // First delete order items
            mysqli_query($conn, "DELETE FROM order_items WHERE order_id IN ($order_ids)");
            // Then delete orders
            mysqli_query($conn, "DELETE FROM orders WHERE id IN ($order_ids)");
            
            $_SESSION['success'] = "Selected cancelled orders deleted successfully";
        } else {
            // Bulk status update - handle stock changes
            foreach ($selected as $order_id) {
                // Get current status
                $current_query = "SELECT status FROM orders WHERE id = $order_id";
                $current_result = mysqli_query($conn, $current_query);
                $current = mysqli_fetch_assoc($current_result);
                $old_status = $current['status'];
                
                // Handle stock changes
                if ($old_status == 'cancelled' && $action != 'cancelled') {
                    // Moving from cancelled to active - decrease stock
                    $items_query = "SELECT product_id, quantity FROM order_items WHERE order_id = $order_id";
                    $items_result = mysqli_query($conn, $items_query);
                    
                    while ($item = mysqli_fetch_assoc($items_result)) {
                        mysqli_query($conn, "UPDATE products SET stock = stock - {$item['quantity']} WHERE id = {$item['product_id']}");
                    }
                }
                
                if ($old_status != 'cancelled' && $action == 'cancelled') {
                    // Moving to cancelled - restore stock
                    $items_query = "SELECT product_id, quantity FROM order_items WHERE order_id = $order_id";
                    $items_result = mysqli_query($conn, $items_query);
                    
                    while ($item = mysqli_fetch_assoc($items_result)) {
                        mysqli_query($conn, "UPDATE products SET stock = stock + {$item['quantity']} WHERE id = {$item['product_id']}");
                    }
                }
                
                // Update status
                mysqli_query($conn, "UPDATE orders SET status = '$action' WHERE id = $order_id");
            }
            
            $_SESSION['success'] = "Selected orders status updated to $action";
        }
        
        mysqli_commit($conn);
        
    } catch (Exception $e) {
        mysqli_rollback($conn);
        $_SESSION['error'] = "Error processing bulk action: " . $e->getMessage();
    }
    
    header('Location: manage_orders.php');
    exit();
}

// Handle single order deletion
if (isset($_GET['delete'])) {
    $order_id = (int)$_GET['delete'];
    
    // Check if order is cancelled
    $check_query = "SELECT status FROM orders WHERE id = $order_id";
    $check_result = mysqli_query($conn, $check_query);
    $order = mysqli_fetch_assoc($check_result);
    
    if ($order['status'] != 'cancelled') {
        $_SESSION['error'] = "Only cancelled orders can be deleted. This order is " . $order['status'] . ".";
        header('Location: manage_orders.php');
        exit();
    }
    
    mysqli_begin_transaction($conn);
    
    try {
        // Delete order items first
        mysqli_query($conn, "DELETE FROM order_items WHERE order_id = $order_id");
        // Delete order
        mysqli_query($conn, "DELETE FROM orders WHERE id = $order_id");
        
        mysqli_commit($conn);
        $_SESSION['success'] = "Order #$order_id deleted successfully";
        
    } catch (Exception $e) {
        mysqli_rollback($conn);
        $_SESSION['error'] = "Error deleting order: " . $e->getMessage();
    }
    
    header('Location: manage_orders.php');
    exit();
}

// Handle search and filters
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$status_filter = isset($_GET['status']) ? sanitize($_GET['status']) : '';
$date_from = isset($_GET['date_from']) ? sanitize($_GET['date_from']) : '';
$date_to = isset($_GET['date_to']) ? sanitize($_GET['date_to']) : '';

// Build query with filters
$where_conditions = [];
if ($search) {
    $where_conditions[] = "(o.order_number LIKE '%$search%' OR u.username LIKE '%$search%' OR u.phone LIKE '%$search%')";
}
if ($status_filter) {
    $where_conditions[] = "o.status = '$status_filter'";
}
if ($date_from) {
    $where_conditions[] = "DATE(o.order_date) >= '$date_from'";
}
if ($date_to) {
    $where_conditions[] = "DATE(o.order_date) <= '$date_to'";
}

$where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";

// Get all orders with user details
$orders_query = "SELECT o.*, u.username, u.phone, u.address,
                 (SELECT COUNT(*) FROM order_items WHERE order_id = o.id) as item_count
                 FROM orders o 
                 JOIN users u ON o.user_id = u.id 
                 $where_clause
                 ORDER BY o.order_date DESC";
$orders = mysqli_query($conn, $orders_query);

// Get statistics
$stats_query = "SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                SUM(CASE WHEN status = 'processing' THEN 1 ELSE 0 END) as processing,
                SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
                SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled
                FROM orders";
$stats_result = mysqli_query($conn, $stats_query);
$stats = mysqli_fetch_assoc($stats_result);

// Get messages from session
$success = isset($_SESSION['success']) ? $_SESSION['success'] : '';
$error = isset($_SESSION['error']) ? $_SESSION['error'] : '';
unset($_SESSION['success']);
unset($_SESSION['error']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Orders - Admin Dashboard</title>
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

        /* Sidebar Styles */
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

        /* Main Content */
        .admin-content {
            flex: 1;
            margin-left: 280px;
            padding: 30px;
        }

        .admin-header {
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

        .admin-header h2 {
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

        .btn-warning {
            background: #f39c12;
            color: white;
        }

        .btn-warning:hover {
            background: #e67e22;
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

        .alert-warning {
            background: #fff3cd;
            color: #856404;
            border: 1px solid #ffeeba;
        }

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            display: flex;
            align-items: center;
            gap: 15px;
            border: 1px solid rgba(201, 169, 107, 0.1);
            transition: transform 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            background: rgba(201, 169, 107, 0.1);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.3rem;
            color: #c9a96b;
        }

        .stat-details h3 {
            font-size: 0.9rem;
            color: #7f8c8d;
            margin-bottom: 5px;
        }

        .stat-details p {
            font-size: 1.4rem;
            font-weight: 700;
            color: #2c3e50;
        }

        /* Filter Section */
        .filter-section {
            background: white;
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .filter-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            align-items: end;
        }

        .filter-group {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }

        .filter-group label {
            font-size: 0.85rem;
            font-weight: 600;
            color: #7f8c8d;
        }

        .filter-group input,
        .filter-group select {
            padding: 10px 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 0.95rem;
            transition: all 0.3s;
        }

        .filter-group input:focus,
        .filter-group select:focus {
            outline: none;
            border-color: #c9a96b;
        }

        .filter-actions {
            display: flex;
            gap: 10px;
        }

        /* Bulk Actions */
        .bulk-actions {
            background: white;
            padding: 15px 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 15px;
            border: 1px dashed #c9a96b;
        }

        .bulk-actions select {
            padding: 8px 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            min-width: 150px;
        }

        .checkbox-all {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        /* Orders Table */
        .orders-list {
            background: white;
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.05);
            overflow-x: auto;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
        }

        .data-table th {
            text-align: left;
            padding: 15px 10px;
            background: #f8f9fa;
            color: #2c3e50;
            font-weight: 600;
            font-size: 0.9rem;
        }

        .data-table td {
            padding: 15px 10px;
            border-bottom: 1px solid #ecf0f1;
            vertical-align: middle;
        }

        .data-table tr:hover {
            background: #f8f9fa;
        }

        .order-number {
            font-weight: 600;
            color: #2c3e50;
        }

        .customer-info {
            display: flex;
            flex-direction: column;
        }

        .customer-name {
            font-weight: 600;
        }

        .customer-phone {
            font-size: 0.85rem;
            color: #7f8c8d;
        }

        .address-preview {
            max-width: 200px;
            font-size: 0.9rem;
            color: #7f8c8d;
        }

        .amount {
            font-weight: 700;
            color: #27ae60;
        }

        .status-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            display: inline-block;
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

        .status-select {
            padding: 5px 10px;
            border: 2px solid #e0e0e0;
            border-radius: 5px;
            font-size: 0.9rem;
            cursor: pointer;
        }

        .status-select:focus {
            outline: none;
            border-color: #c9a96b;
        }

        .item-count {
            display: inline-block;
            background: #ecf0f1;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 0.8rem;
            color: #7f8c8d;
            margin-left: 5px;
        }

        .action-buttons {
            display: flex;
            gap: 8px;
        }

        .btn-small {
            padding: 6px 12px;
            border: none;
            border-radius: 5px;
            font-size: 0.85rem;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: all 0.3s;
        }

        .btn-view {
            background: #3498db;
            color: white;
        }

        .btn-edit {
            background: #c9a96b;
            color: white;
        }

        .btn-delete {
            background: #e74c3c;
            color: white;
        }

        .btn-delete:disabled,
        .btn-delete.disabled {
            background: #bdc3c7;
            cursor: not-allowed;
            opacity: 0.6;
            pointer-events: none;
        }

        .btn-small:hover:not(:disabled):not(.disabled) {
            transform: translateY(-2px);
        }

        .delete-note {
            font-size: 0.8rem;
            color: #e74c3c;
            margin-top: 5px;
            font-style: italic;
        }

        /* Stock Change Indicator */
        .stock-change {
            font-size: 0.8rem;
            margin-left: 5px;
            padding: 2px 5px;
            border-radius: 3px;
        }

        .stock-increase {
            background: #d4edda;
            color: #155724;
        }

        .stock-decrease {
            background: #fff3cd;
            color: #856404;
        }

        /* Pagination */
        .pagination {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-top: 30px;
        }

        .page-link {
            padding: 8px 15px;
            background: white;
            border: 1px solid #e0e0e0;
            border-radius: 5px;
            color: #7f8c8d;
            text-decoration: none;
            transition: all 0.3s;
        }

        .page-link:hover,
        .page-link.active {
            background: #c9a96b;
            color: white;
            border-color: #c9a96b;
        }

        /* Responsive */
        @media (max-width: 1200px) {
            .stats-grid {
                grid-template-columns: repeat(3, 1fr);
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
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .filter-form {
                grid-template-columns: 1fr;
            }
            
            .bulk-actions {
                flex-direction: column;
                align-items: flex-start;
            }
        }
    </style>
</head>
<body>
    <div class="admin-wrapper">
        <!-- Sidebar -->
        <nav class="admin-sidebar">
            <div class="sidebar-header">
                <h3>Admin Panel</h3>
            </div>
            <ul class="sidebar-menu">
                <li><a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li><a href="manage_orders.php" class="active"><i class="fas fa-shopping-cart"></i> Manage Orders</a></li>
                <li><a href="manage_products.php"><i class="fas fa-chair"></i> Manage Products</a></li>
                <!-- <li><a href="categories.php"><i class="fas fa-tags"></i> Categories</a></li> -->
                <li><a href="coupons.php"><i class="fas fa-ticket-alt"></i> Coupons</a></li>
                <li><a href="manage_users.php"><i class="fas fa-users"></i> Manage Users</a></li>
                <li><a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </nav>
        
        <!-- Main Content -->
        <main class="admin-content">
            <header class="admin-header">
                <h2><i class="fas fa-shopping-cart"></i> Manage Orders</h2>
                <div class="header-actions">
                    <a href="reports.php?type=orders" class="btn btn-secondary">
                        <i class="fas fa-download"></i> Export
                    </a>
                    <a href="dashboard.php" class="btn btn-primary">
                        <i class="fas fa-arrow-left"></i> Back to Dashboard
                    </a>
                </div>
            </header>
            
            <!-- Alert Messages -->
            <?php if($success): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo $success; ?>
                </div>
            <?php endif; ?>
            
            <?php if($error): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <!-- Statistics Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-shopping-bag"></i></div>
                    <div class="stat-details">
                        <h3>Total Orders</h3>
                        <p><?php echo $stats['total']; ?></p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-clock"></i></div>
                    <div class="stat-details">
                        <h3>Pending</h3>
                        <p><?php echo $stats['pending']; ?></p>
                        <small>Can't delete</small>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-spinner"></i></div>
                    <div class="stat-details">
                        <h3>Processing</h3>
                        <p><?php echo $stats['processing']; ?></p>
                        <small>Can't delete</small>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
                    <div class="stat-details">
                        <h3>Completed</h3>
                        <p><?php echo $stats['completed']; ?></p>
                        <small>Can't delete</small>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-ban"></i></div>
                    <div class="stat-details">
                        <h3>Cancelled</h3>
                        <p><?php echo $stats['cancelled']; ?></p>
                        <small>Can delete</small>
                    </div>
                </div>
            </div>
            
            <!-- Business Rules Info -->
            <div class="alert alert-warning" style="margin-bottom: 20px;">
                <i class="fas fa-info-circle"></i>
                <strong>Order Management Rules:</strong> 
                Only <strong>Cancelled</strong> orders can be deleted. 
                Pending, Processing, and Completed orders cannot be deleted for record keeping.
                Status changes automatically update product stock.
            </div>
            
            <!-- Filter Section -->
            <div class="filter-section">
                <form method="GET" class="filter-form">
                    <div class="filter-group">
                        <label>Search</label>
                        <input type="text" name="search" placeholder="Order #, Customer, Phone" 
                               value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    <div class="filter-group">
                        <label>Status</label>
                        <select name="status">
                            <option value="">All Status</option>
                            <option value="pending" <?php echo $status_filter == 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="processing" <?php echo $status_filter == 'processing' ? 'selected' : ''; ?>>Processing</option>
                            <option value="completed" <?php echo $status_filter == 'completed' ? 'selected' : ''; ?>>Completed</option>
                            <option value="cancelled" <?php echo $status_filter == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label>From Date</label>
                        <input type="date" name="date_from" value="<?php echo $date_from; ?>">
                    </div>
                    <div class="filter-group">
                        <label>To Date</label>
                        <input type="date" name="date_to" value="<?php echo $date_to; ?>">
                    </div>
                    <div class="filter-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search"></i> Filter
                        </button>
                        <a href="manage_orders.php" class="btn btn-secondary">
                            <i class="fas fa-redo"></i> Reset
                        </a>
                    </div>
                </form>
            </div>
            
            <!-- Bulk Actions -->
            <form method="POST" id="bulkForm">
                <div class="bulk-actions">
                    <div class="checkbox-all">
                        <input type="checkbox" id="selectAll" onclick="toggleAll(this)">
                        <label for="selectAll">Select All</label>
                    </div>
                    <select name="bulk_action">
                        <option value="">Bulk Actions</option>
                        <option value="pending">Mark Pending</option>
                        <option value="processing">Mark Processing</option>
                        <option value="completed">Mark Completed</option>
                        <option value="cancelled">Mark Cancelled</option>
                        <option value="delete">Delete Selected (Cancelled only)</option>
                    </select>
                    <button type="submit" class="btn btn-primary" onclick="return confirm('Apply bulk action? This will affect stock levels.')">
                        Apply
                    </button>
                </div>
                
                <!-- Orders Table -->
                <div class="orders-list">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th width="30"></th>
                                <th>Order #</th>
                                <th>Customer</th>
                                <th>Items</th>
                                <th>Amount</th>
                                <th>Status</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(mysqli_num_rows($orders) > 0): ?>
                                <?php while($order = mysqli_fetch_assoc($orders)): 
                                    $can_delete = ($order['status'] == 'cancelled');
                                ?>
                                <tr>
                                    <td>
                                        <input type="checkbox" name="selected_orders[]" value="<?php echo $order['id']; ?>" 
                                               class="order-checkbox" <?php echo !$can_delete ? 'disabled' : ''; ?>>
                                        <?php if(!$can_delete): ?>
                                            <small style="color: #e74c3c;" title="Only cancelled orders can be deleted">⚠️</small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="order-number"><?php echo $order['order_number']; ?></span>
                                    </td>
                                    <td>
                                        <div class="customer-info">
                                            <span class="customer-name"><?php echo htmlspecialchars($order['username']); ?></span>
                                            <span class="customer-phone"><?php echo $order['phone']; ?></span>
                                        </div>
                                    </td>
                                    <td>
                                        <?php echo $order['item_count']; ?> items
                                    </td>
                                    <td>
                                        <span class="amount">NPR <?php echo number_format($order['total_amount']); ?></span>
                                    </td>
                                    <td>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                            <select name="status" onchange="this.form.submit()" class="status-select">
                                                <option value="pending" <?php echo $order['status']=='pending'?'selected':''; ?>>Pending</option>
                                                <option value="processing" <?php echo $order['status']=='processing'?'selected':''; ?>>Processing</option>
                                                <option value="completed" <?php echo $order['status']=='completed'?'selected':''; ?>>Completed</option>
                                                <option value="cancelled" <?php echo $order['status']=='cancelled'?'selected':''; ?>>Cancelled</option>
                                            </select>
                                            <input type="hidden" name="update_status" value="1">
                                        </form>
                                        <?php if($order['status'] == 'cancelled'): ?>
                                            <div class="stock-change stock-increase">↻ Stock restored</div>
                                        <?php elseif($order['status'] == 'pending' || $order['status'] == 'processing'): ?>
                                            <div class="stock-change stock-decrease">▼ Stock reserved</div>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo date('M d, Y', strtotime($order['order_date'])); ?></td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="view_order.php?id=<?php echo $order['id']; ?>" class="btn-small btn-view" title="View Details">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <?php if($can_delete): ?>
                                                <a href="?delete=<?php echo $order['id']; ?>" 
                                                   class="btn-small btn-delete" 
                                                   title="Delete Order"
                                                   onclick="return confirm('Are you sure you want to delete this cancelled order? This action cannot be undone.')">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            <?php else: ?>
                                                <span class="btn-small btn-delete disabled" title="Only cancelled orders can be deleted">
                                                    <i class="fas fa-trash"></i>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8" style="text-align: center; padding: 50px;">
                                        <i class="fas fa-box-open" style="font-size: 3rem; color: #bdc3c7;"></i>
                                        <p style="margin-top: 15px; color: #7f8c8d;">No orders found</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </form>
            
            <!-- Pagination (if needed) -->
            <?php if(mysqli_num_rows($orders) > 20): ?>
            <div class="pagination">
                <a href="#" class="page-link"><i class="fas fa-chevron-left"></i></a>
                <a href="#" class="page-link active">1</a>
                <a href="#" class="page-link">2</a>
                <a href="#" class="page-link">3</a>
                <a href="#" class="page-link"><i class="fas fa-chevron-right"></i></a>
            </div>
            <?php endif; ?>
        </main>
    </div>

    <script>
        // Toggle all checkboxes (only enabled ones)
        function toggleAll(source) {
            checkboxes = document.getElementsByClassName('order-checkbox');
            for(var i=0; i<checkboxes.length; i++) {
                if (!checkboxes[i].disabled) {
                    checkboxes[i].checked = source.checked;
                }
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
        
        // Prevent bulk delete if no cancellable orders selected
        document.getElementById('bulkForm').addEventListener('submit', function(e) {
            const action = document.querySelector('select[name="bulk_action"]').value;
            if (action == 'delete') {
                const checkedBoxes = document.querySelectorAll('.order-checkbox:checked');
                if (checkedBoxes.length == 0) {
                    e.preventDefault();
                    alert('Please select at least one cancelled order to delete.');
                }
            }
        });
    </script>
</body>
</html>