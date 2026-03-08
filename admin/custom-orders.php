<?php
require_once '../includes/config.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit();
}

$message = '';
$error = '';

// Handle status update
if (isset($_POST['update_status'])) {
    $order_id = (int)$_POST['order_id'];
    $status = sanitize($_POST['status']);
    
    $update_query = "UPDATE custom_orders SET status = '$status' WHERE id = $order_id";
    if (mysqli_query($conn, $update_query)) {
        $message = "Custom order #$order_id status updated to " . ucfirst(str_replace('_', ' ', $status));
        
        // Send email notification to customer
        $order_query = "SELECT c.*, u.email, u.username 
                        FROM custom_orders c 
                        JOIN users u ON c.user_id = u.id 
                        WHERE c.id = $order_id";
        $order_result = mysqli_query($conn, $order_query);
        $order = mysqli_fetch_assoc($order_result);
        
        if ($order) {
            $subject = "Custom Order Status Update - " . $order['order_number'];
            $email_message = "Dear {$order['username']},\n\n";
            $email_message .= "Your custom order #{$order['order_number']} status has been updated to: " . ucfirst(str_replace('_', ' ', $status)) . "\n\n";
            
            // Add status-specific message
            if ($status == 'quoted') {
                $email_message .= "We have prepared a quote for your custom order. Please log in to your account to review and approve.\n\n";
            } elseif ($status == 'approved') {
                $email_message .= "Great news! Your custom order has been approved and will begin production soon.\n\n";
            } elseif ($status == 'in_production') {
                $email_message .= "Your custom order is now in production. We'll keep you updated on the progress.\n\n";
            } elseif ($status == 'completed') {
                $email_message .= "Your custom order is complete and ready for delivery! Our team will contact you to arrange delivery.\n\n";
            } elseif ($status == 'cancelled') {
                $email_message .= "Your custom order has been cancelled. If you have any questions, please contact us.\n\n";
            } elseif ($status == 'cancelled_by_user') {
                $email_message .= "Your custom order cancellation has been confirmed.\n\n";
            }
            
            $email_message .= "You can track your order status by logging into your account.\n\n";
            $email_message .= "Thank you for choosing " . SITE_NAME . "!\n";
            
            sendEmailNotification($order['email'], $subject, $email_message);
        }
    } else {
        $error = "Error updating status: " . mysqli_error($conn);
    }
}

// Handle add admin note
if (isset($_POST['add_note'])) {
    $order_id = (int)$_POST['order_id'];
    $admin_note = sanitize($_POST['admin_note']);
    
    $update_query = "UPDATE custom_orders SET admin_notes = CONCAT(IFNULL(admin_notes,''), '\n[" . date('Y-m-d H:i:s') . "] Admin: $admin_note') WHERE id = $order_id";
    if (mysqli_query($conn, $update_query)) {
        $message = "Note added successfully";
    } else {
        $error = "Error adding note: " . mysqli_error($conn);
    }
}

// Handle delete
if (isset($_GET['delete'])) {
    $order_id = (int)$_GET['delete'];
    
    // Get images to delete if exists
    $img_query = "SELECT reference_images FROM custom_orders WHERE id = $order_id";
    $img_result = mysqli_query($conn, $img_query);
    $order = mysqli_fetch_assoc($img_result);
    
    if (!empty($order['reference_images'])) {
        $images = json_decode($order['reference_images'], true);
        if (is_array($images)) {
            foreach ($images as $image) {
                $image_path = '../assets/images/custom-orders/' . $image;
                if (file_exists($image_path)) {
                    unlink($image_path);
                }
            }
        }
    }
    
    $delete_query = "DELETE FROM custom_orders WHERE id = $order_id";
    if (mysqli_query($conn, $delete_query)) {
        $message = "Custom order deleted successfully!";
    } else {
        $error = "Error deleting order: " . mysqli_error($conn);
    }
}

// Handle bulk action
if (isset($_POST['bulk_action']) && isset($_POST['selected_orders'])) {
    $action = $_POST['bulk_action'];
    $selected = $_POST['selected_orders'];
    $order_ids = implode(',', array_map('intval', $selected));
    
    if ($action == 'delete') {
        // Get images to delete
        $img_query = "SELECT reference_images FROM custom_orders WHERE id IN ($order_ids)";
        $img_result = mysqli_query($conn, $img_query);
        while ($row = mysqli_fetch_assoc($img_result)) {
            if (!empty($row['reference_images'])) {
                $images = json_decode($row['reference_images'], true);
                if (is_array($images)) {
                    foreach ($images as $image) {
                        $image_path = '../assets/images/custom-orders/' . $image;
                        if (file_exists($image_path)) {
                            unlink($image_path);
                        }
                    }
                }
            }
        }
        
        $query = "DELETE FROM custom_orders WHERE id IN ($order_ids)";
        $message = "Selected orders deleted successfully";
    } else {
        $query = "UPDATE custom_orders SET status = '$action' WHERE id IN ($order_ids)";
        $message = "Selected orders status updated to " . ucfirst(str_replace('_', ' ', $action));
    }
    
    if (mysqli_query($conn, $query)) {
        $message = $message;
    } else {
        $error = "Error processing bulk action: " . mysqli_error($conn);
    }
}

// Search and filters
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$status_filter = isset($_GET['status']) ? sanitize($_GET['status']) : '';
$date_from = isset($_GET['date_from']) ? sanitize($_GET['date_from']) : '';
$date_to = isset($_GET['date_to']) ? sanitize($_GET['date_to']) : '';

// Build query with filters
$where_conditions = [];
if ($search) {
    $where_conditions[] = "(c.order_number LIKE '%$search%' OR c.furniture_type LIKE '%$search%' OR u.username LIKE '%$search%' OR u.email LIKE '%$search%')";
}
if ($status_filter) {
    $where_conditions[] = "c.status = '$status_filter'";
}
if ($date_from) {
    $where_conditions[] = "DATE(c.created_at) >= '$date_from'";
}
if ($date_to) {
    $where_conditions[] = "DATE(c.created_at) <= '$date_to'";
}

$where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";

// Pagination
$orders_per_page = 20;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $orders_per_page;

// Get total count
$count_query = "SELECT COUNT(*) as total FROM custom_orders c 
                JOIN users u ON c.user_id = u.id 
                $where_clause";
$count_result = mysqli_query($conn, $count_query);
$total_orders = mysqli_fetch_assoc($count_result)['total'];
$total_pages = ceil($total_orders / $orders_per_page);

// Get custom orders
$orders_query = "SELECT c.*, u.username, u.email, u.phone 
                 FROM custom_orders c 
                 JOIN users u ON c.user_id = u.id 
                 $where_clause 
                 ORDER BY c.created_at DESC 
                 LIMIT $offset, $orders_per_page";
$orders = mysqli_query($conn, $orders_query);

// Get statistics - Updated to include cancelled_by_user
$stats_query = "SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                SUM(CASE WHEN status = 'contacted' THEN 1 ELSE 0 END) as contacted,
                SUM(CASE WHEN status = 'quoted' THEN 1 ELSE 0 END) as quoted,
                SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved,
                SUM(CASE WHEN status = 'in_production' THEN 1 ELSE 0 END) as in_production,
                SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
                SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled,
                SUM(CASE WHEN status = 'cancelled_by_user' THEN 1 ELSE 0 END) as cancelled_by_user
                FROM custom_orders";
$stats_result = mysqli_query($conn, $stats_query);
$stats = mysqli_fetch_assoc($stats_result);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Custom Orders - Admin Dashboard</title>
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

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 15px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 15px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            border: 1px solid rgba(201, 169, 107, 0.1);
            text-align: center;
        }

        .stat-card h3 {
            font-size: 0.85rem;
            color: #7f8c8d;
            margin-bottom: 5px;
        }

        .stat-value {
            font-size: 1.5rem;
            font-weight: 700;
            color: #2c3e50;
        }

        .stat-badge {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 0.65rem;
            font-weight: 600;
            margin-top: 3px;
        }

        .badge-pending { background: #fff3cd; color: #856404; }
        .badge-contacted { background: #cce5ff; color: #004085; }
        .badge-quoted { background: #d4edda; color: #155724; }
        .badge-approved { background: #d4edda; color: #155724; }
        .badge-production { background: #e8f4fd; color: #3498db; }
        .badge-completed { background: #27ae60; color: white; }
        .badge-cancelled { background: #f8d7da; color: #721c24; }
        .badge-cancelled-by-user { background: #f8d7da; color: #c0392b; }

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
            padding: 8px 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 0.95rem;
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
            flex-wrap: wrap;
        }

        .checkbox-all {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .bulk-select {
            padding: 8px 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            min-width: 150px;
        }

        /* Orders Table */
        .orders-list {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.05);
            overflow-x: auto;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
        }

        .data-table th {
            text-align: left;
            padding: 12px 10px;
            background: #f8f9fa;
            color: #2c3e50;
            font-weight: 600;
            font-size: 0.85rem;
        }

        .data-table td {
            padding: 12px 10px;
            border-bottom: 1px solid #ecf0f1;
            vertical-align: middle;
        }

        .data-table tr:hover {
            background: #f8f9fa;
        }

        .order-number {
            font-weight: 600;
            color: #c9a96b;
            font-size: 0.9rem;
        }

        .customer-info {
            display: flex;
            flex-direction: column;
        }

        .customer-name {
            font-weight: 600;
            color: #2c3e50;
            font-size: 0.9rem;
        }

        .customer-email {
            font-size: 0.8rem;
            color: #7f8c8d;
        }

        .furniture-type {
            font-weight: 500;
            font-size: 0.9rem;
        }

        .furniture-type i {
            color: #c9a96b;
            margin-right: 5px;
        }

        .budget {
            font-weight: 600;
            color: #27ae60;
            font-size: 0.9rem;
        }

        .status-badge {
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            display: inline-block;
            white-space: nowrap;
        }

        .status-pending { background: #fff3cd; color: #856404; }
        .status-contacted { background: #cce5ff; color: #004085; }
        .status-quoted { background: #d4edda; color: #155724; }
        .status-approved { background: #d4edda; color: #155724; }
        .status-in_production { background: #e8f4fd; color: #3498db; }
        .status-completed { background: #27ae60; color: white; }
        .status-cancelled { background: #f8d7da; color: #721c24; }
        .status-cancelled_by_user { background: #f8d7da; color: #c0392b; }

        .status-select {
            padding: 4px 8px;
            border: 2px solid #e0e0e0;
            border-radius: 5px;
            font-size: 0.8rem;
            cursor: pointer;
            width: 130px;
        }

        .status-select:focus {
            outline: none;
            border-color: #c9a96b;
        }

        .action-buttons {
            display: flex;
            gap: 5px;
        }

        .btn-small {
            padding: 5px 10px;
            border: none;
            border-radius: 5px;
            font-size: 0.8rem;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 3px;
            transition: all 0.3s;
        }

        .btn-view {
            background: #3498db;
            color: white;
        }

        .btn-note {
            background: #f39c12;
            color: white;
        }

        .btn-delete {
            background: #e74c3c;
            color: white;
        }

        .btn-small:hover {
            transform: translateY(-2px);
        }

        /* Note Modal */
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

        .modal textarea {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            margin-bottom: 20px;
            font-family: inherit;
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

        @media (max-width: 768px) {
            .admin-sidebar {
                width: 0;
                display: none;
            }
            
            .admin-content {
                margin-left: 0;
            }
            
            .filter-form {
                grid-template-columns: 1fr;
            }
            
            .bulk-actions {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .action-buttons {
                flex-wrap: wrap;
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
            <header class="admin-header">
                <h2><i class="fas fa-pencil-ruler"></i> Manage Custom Orders</h2>
                <div class="header-actions">
                    <a href="export_custom_orders.php" class="btn btn-secondary">
                        <i class="fas fa-download"></i> Export
                    </a>
                </div>
            </header>
            
            <?php if($message): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> <?php echo $message; ?>
                </div>
            <?php endif; ?>
            
            <?php if($error): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <!-- Statistics Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <h3>Total</h3>
                    <div class="stat-value"><?php echo $stats['total']; ?></div>
                </div>
                <div class="stat-card">
                    <h3>Pending</h3>
                    <div class="stat-value"><?php echo $stats['pending']; ?></div>
                    <span class="stat-badge badge-pending">New</span>
                </div>
                <div class="stat-card">
                    <h3>Contacted</h3>
                    <div class="stat-value"><?php echo $stats['contacted']; ?></div>
                    <span class="stat-badge badge-contacted">Call</span>
                </div>
                <div class="stat-card">
                    <h3>Quoted</h3>
                    <div class="stat-value"><?php echo $stats['quoted']; ?></div>
                    <span class="stat-badge badge-quoted">Price</span>
                </div>
                <div class="stat-card">
                    <h3>Approved</h3>
                    <div class="stat-value"><?php echo $stats['approved']; ?></div>
                    <span class="stat-badge badge-approved">Ready</span>
                </div>
                <div class="stat-card">
                    <h3>Production</h3>
                    <div class="stat-value"><?php echo $stats['in_production']; ?></div>
                    <span class="stat-badge badge-production">Making</span>
                </div>
                <div class="stat-card">
                    <h3>Completed</h3>
                    <div class="stat-value"><?php echo $stats['completed']; ?></div>
                    <span class="stat-badge badge-completed">Done</span>
                </div>
                <div class="stat-card">
                    <h3>Cancelled</h3>
                    <div class="stat-value"><?php echo $stats['cancelled'] + $stats['cancelled_by_user']; ?></div>
                    <span class="stat-badge badge-cancelled"><?php echo $stats['cancelled']; ?> Admin</span>
                    <span class="stat-badge badge-cancelled-by-user"><?php echo $stats['cancelled_by_user']; ?> User</span>
                </div>
            </div>
            
            <!-- Filter Section -->
            <div class="filter-section">
                <form method="GET" class="filter-form">
                    <div class="filter-group">
                        <label>Search</label>
                        <input type="text" name="search" placeholder="Order #, Customer, Type..." 
                               value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    <div class="filter-group">
                        <label>Status</label>
                        <select name="status">
                            <option value="">All Status</option>
                            <option value="pending" <?php echo $status_filter == 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="contacted" <?php echo $status_filter == 'contacted' ? 'selected' : ''; ?>>Contacted</option>
                            <option value="quoted" <?php echo $status_filter == 'quoted' ? 'selected' : ''; ?>>Quoted</option>
                            <option value="approved" <?php echo $status_filter == 'approved' ? 'selected' : ''; ?>>Approved</option>
                            <option value="in_production" <?php echo $status_filter == 'in_production' ? 'selected' : ''; ?>>In Production</option>
                            <option value="completed" <?php echo $status_filter == 'completed' ? 'selected' : ''; ?>>Completed</option>
                            <option value="cancelled" <?php echo $status_filter == 'cancelled' ? 'selected' : ''; ?>>Cancelled (Admin)</option>
                            <option value="cancelled_by_user" <?php echo $status_filter == 'cancelled_by_user' ? 'selected' : ''; ?>>Cancelled (User)</option>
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
                        <a href="custom-orders.php" class="btn btn-secondary">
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
                        <label for="selectAll"><strong>Select All</strong></label>
                    </div>
                    <select name="bulk_action" class="bulk-select">
                        <option value="">Bulk Actions</option>
                        <option value="pending">Mark Pending</option>
                        <option value="contacted">Mark Contacted</option>
                        <option value="quoted">Mark Quoted</option>
                        <option value="approved">Mark Approved</option>
                        <option value="in_production">Mark In Production</option>
                        <option value="completed">Mark Completed</option>
                        <option value="cancelled">Mark Cancelled</option>
                        <option value="delete">Delete Selected</option>
                    </select>
                    <button type="submit" class="btn btn-primary" onclick="return confirmBulkAction()">
                        Apply
                    </button>
                    <span class="selected-count" id="selectedCount">0 selected</span>
                </div>
                
                <!-- Orders Table -->
                <div class="orders-list">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th width="30"></th>
                                <th>Order #</th>
                                <th>Customer</th>
                                <th>Furniture Type</th>
                                <th>Qty</th>
                                <th>Budget</th>
                                <th>Status</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(mysqli_num_rows($orders) > 0): ?>
                                <?php while($order = mysqli_fetch_assoc($orders)): ?>
                                <tr>
                                    <td>
                                        <input type="checkbox" name="selected_orders[]" value="<?php echo $order['id']; ?>" 
                                               class="order-checkbox" onchange="updateSelectedCount()">
                                    </td>
                                    <td>
                                        <span class="order-number"><?php echo $order['order_number']; ?></span>
                                    </td>
                                    <td>
                                        <div class="customer-info">
                                            <span class="customer-name"><?php echo htmlspecialchars($order['username']); ?></span>
                                            <span class="customer-email"><?php echo $order['email']; ?></span>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="furniture-type">
                                            <i class="fas fa-couch"></i>
                                            <?php echo ucfirst(str_replace('_', ' ', $order['furniture_type'])); ?>
                                        </div>
                                    </td>
                                    <td><?php echo $order['quantity']; ?></td>
                                    <td>
                                        <?php if($order['budget'] > 0): ?>
                                            <span class="budget">NPR <?php echo number_format($order['budget']); ?></span>
                                        <?php else: ?>
                                            <span style="color: #95a5a6;">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                            <select name="status" onchange="this.form.submit()" class="status-select">
                                                <option value="pending" <?php echo $order['status']=='pending'?'selected':''; ?>>Pending</option>
                                                <option value="contacted" <?php echo $order['status']=='contacted'?'selected':''; ?>>Contacted</option>
                                                <option value="quoted" <?php echo $order['status']=='quoted'?'selected':''; ?>>Quoted</option>
                                                <option value="approved" <?php echo $order['status']=='approved'?'selected':''; ?>>Approved</option>
                                                <option value="in_production" <?php echo $order['status']=='in_production'?'selected':''; ?>>In Production</option>
                                                <option value="completed" <?php echo $order['status']=='completed'?'selected':''; ?>>Completed</option>
                                                <option value="cancelled" <?php echo $order['status']=='cancelled'?'selected':''; ?>>Cancelled</option>
                                                <option value="cancelled_by_user" <?php echo $order['status']=='cancelled_by_user'?'selected':''; ?>>Cancelled (User)</option>
                                            </select>
                                            <input type="hidden" name="update_status" value="1">
                                        </form>
                                    </td>
                                    <td><?php echo date('M d, Y', strtotime($order['created_at'])); ?></td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="custom-order-details.php?id=<?php echo $order['id']; ?>" class="btn-small btn-view" title="View Details">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <button onclick="showNoteModal(<?php echo $order['id']; ?>)" class="btn-small btn-note" title="Add Note">
                                                <i class="fas fa-sticky-note"></i>
                                            </button>
                                            <a href="?delete=<?php echo $order['id']; ?>" 
                                               class="btn-small btn-delete" 
                                               title="Delete"
                                               onclick="return confirm('Are you sure you want to delete this custom order?')">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="9" style="text-align: center; padding: 50px;">
                                        <i class="fas fa-pencil-ruler" style="font-size: 3rem; color: #bdc3c7;"></i>
                                        <p style="margin-top: 15px; color: #7f8c8d;">No custom orders found</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </form>
            
            <!-- Pagination -->
            <?php if($total_pages > 1): ?>
                <div class="pagination">
                    <?php for($i = 1; $i <= $total_pages; $i++): ?>
                        <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($status_filter); ?>&date_from=<?php echo urlencode($date_from); ?>&date_to=<?php echo urlencode($date_to); ?>" 
                           class="page-link <?php echo $i == $page ? 'active' : ''; ?>">
                            <?php echo $i; ?>
                        </a>
                    <?php endfor; ?>
                </div>
            <?php endif; ?>
        </main>
    </div>

    <!-- Note Modal -->
    <div id="noteModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-sticky-note"></i> Add Admin Note</h3>
                <span class="close" onclick="closeNoteModal()">&times;</span>
            </div>
            <form method="POST">
                <input type="hidden" name="order_id" id="noteOrderId">
                <textarea name="admin_note" rows="5" placeholder="Enter your note here..." required></textarea>
                <button type="submit" name="add_note" class="btn btn-primary" style="width: 100%;">
                    <i class="fas fa-save"></i> Save Note
                </button>
            </form>
        </div>
    </div>

    <script>
        // Toggle all checkboxes
        function toggleAll(source) {
            const checkboxes = document.getElementsByClassName('order-checkbox');
            for(let i = 0; i < checkboxes.length; i++) {
                checkboxes[i].checked = source.checked;
            }
            updateSelectedCount();
        }
        
        // Update selected count
        function updateSelectedCount() {
            const checkboxes = document.getElementsByClassName('order-checkbox');
            let count = 0;
            for(let i = 0; i < checkboxes.length; i++) {
                if(checkboxes[i].checked) count++;
            }
            document.getElementById('selectedCount').textContent = count + ' selected';
        }
        
        // Confirm bulk action
        function confirmBulkAction() {
            const action = document.querySelector('select[name="bulk_action"]').value;
            const checkboxes = document.getElementsByClassName('order-checkbox');
            let count = 0;
            for(let i = 0; i < checkboxes.length; i++) {
                if(checkboxes[i].checked) count++;
            }
            
            if(count === 0) {
                alert('Please select at least one order');
                return false;
            }
            
            if(action === 'delete') {
                return confirm('Delete ' + count + ' selected custom order(s)? This action cannot be undone!');
            } else if(action) {
                return confirm('Update status to "' + action + '" for ' + count + ' selected order(s)?');
            } else {
                alert('Please select an action');
                return false;
            }
        }
        
        // Note modal
        function showNoteModal(orderId) {
            document.getElementById('noteOrderId').value = orderId;
            document.getElementById('noteModal').style.display = 'flex';
        }
        
        function closeNoteModal() {
            document.getElementById('noteModal').style.display = 'none';
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('noteModal');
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
        
        // Initialize selected count
        document.addEventListener('DOMContentLoaded', function() {
            updateSelectedCount();
        });
    </script>
</body>
</html>