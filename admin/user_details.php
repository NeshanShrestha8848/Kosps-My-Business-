<?php
require_once '../includes/config.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$user_id) {
    header('Location: manage_users.php');
    exit();
}

// Get user details
$user_query = "SELECT * FROM users WHERE id = $user_id";
$user_result = mysqli_query($conn, $user_query);

if (mysqli_num_rows($user_result) == 0) {
    $_SESSION['error'] = "User not found";
    header('Location: manage_users.php');
    exit();
}

$user = mysqli_fetch_assoc($user_result);

// Get user statistics
$stats_query = "SELECT 
                COUNT(*) as total_orders,
                SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_orders,
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_orders,
                SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled_orders,
                SUM(total_amount) as total_spent,
                AVG(total_amount) as avg_order_value,
                MIN(order_date) as first_order,
                MAX(order_date) as last_order
                FROM orders WHERE user_id = $user_id";
$stats_result = mysqli_query($conn, $stats_query);
$stats = mysqli_fetch_assoc($stats_result);

// Get user's orders
$orders_query = "SELECT * FROM orders WHERE user_id = $user_id ORDER BY order_date DESC LIMIT 10";
$orders_result = mysqli_query($conn, $orders_query);

// Get wishlist items
$wishlist_query = "SELECT w.*, p.name, p.price, p.image 
                   FROM wishlist w 
                   JOIN products p ON w.product_id = p.id 
                   WHERE w.user_id = $user_id 
                   ORDER BY w.added_date DESC";
$wishlist_result = mysqli_query($conn, $wishlist_query);

// Get cart items
$cart_query = "SELECT c.*, p.name, p.price, p.image 
               FROM cart c 
               JOIN products p ON c.product_id = p.id 
               WHERE c.user_id = $user_id 
               ORDER BY c.added_date DESC";
$cart_result = mysqli_query($conn, $cart_query);

// Handle user status update
if (isset($_POST['update_status'])) {
    $new_status = sanitize($_POST['status']);
    
    // Check if status column exists
    $check_column = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'status'");
    if (mysqli_num_rows($check_column) > 0) {
        $update_query = "UPDATE users SET status = '$new_status' WHERE id = $user_id";
        if (mysqli_query($conn, $update_query)) {
            $_SESSION['success'] = "User status updated successfully!";
            header("Location: user_details.php?id=$user_id");
            exit();
        } else {
            $error = "Error updating status: " . mysqli_error($conn);
        }
    } else {
        $error = "Status column does not exist in users table";
    }
}

// Handle user role update
if (isset($_POST['update_role'])) {
    $new_role = sanitize($_POST['role']);
    
    // Prevent changing own role
    if ($user_id == $_SESSION['admin_id']) {
        $error = "You cannot change your own role!";
    } else {
        $update_query = "UPDATE users SET role = '$new_role' WHERE id = $user_id";
        if (mysqli_query($conn, $update_query)) {
            $_SESSION['success'] = "User role updated successfully!";
            header("Location: user_details.php?id=$user_id");
            exit();
        } else {
            $error = "Error updating role: " . mysqli_error($conn);
        }
    }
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
    <title>User Details - Admin Dashboard</title>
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

        /* User Profile Header */
        .user-profile {
            background: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.05);
            display: flex;
            gap: 30px;
            align-items: center;
            flex-wrap: wrap;
        }

        .user-avatar-large {
            width: 120px;
            height: 120px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 3rem;
            font-weight: 600;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }

        .user-info-large {
            flex: 1;
        }

        .user-info-large h1 {
            font-size: 2rem;
            color: #2c3e50;
            margin-bottom: 5px;
        }

        .user-info-large .user-email {
            color: #7f8c8d;
            font-size: 1.1rem;
            margin-bottom: 10px;
        }

        .user-meta {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
        }

        .user-meta-item {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #7f8c8d;
            background: #f8f9fa;
            padding: 8px 15px;
            border-radius: 30px;
        }

        .user-meta-item i {
            color: #c9a96b;
        }

        .user-actions {
            display: flex;
            gap: 10px;
            margin-left: auto;
        }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            border: 1px solid rgba(201, 169, 107, 0.1);
            text-align: center;
        }

        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 5px;
        }

        .stat-label {
            color: #7f8c8d;
            font-size: 0.9rem;
        }

        .stat-icon {
            font-size: 2rem;
            color: #c9a96b;
            margin-bottom: 10px;
        }

        /* Detail Sections */
        .detail-section {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.05);
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #ecf0f1;
        }

        .section-header h3 {
            color: #2c3e50;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .section-header h3 i {
            color: #c9a96b;
        }

        /* Info Grid */
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
        }

        .info-item {
            display: flex;
            gap: 15px;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 8px;
        }

        .info-icon {
            width: 40px;
            height: 40px;
            background: rgba(201, 169, 107, 0.1);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #c9a96b;
            font-size: 1.2rem;
        }

        .info-content {
            flex: 1;
        }

        .info-label {
            font-size: 0.85rem;
            color: #7f8c8d;
            margin-bottom: 5px;
        }

        .info-value {
            font-weight: 600;
            color: #2c3e50;
        }

        /* Tables */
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
        }

        .data-table tr:hover {
            background: #f8f9fa;
        }

        .status-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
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

        .product-image-small {
            width: 50px;
            height: 50px;
            object-fit: cover;
            border-radius: 5px;
        }

        .empty-state {
            text-align: center;
            padding: 40px;
            color: #7f8c8d;
        }

        .empty-state i {
            font-size: 3rem;
            color: #bdc3c7;
            margin-bottom: 15px;
        }

        .action-buttons {
            display: flex;
            gap: 10px;
        }

        .btn-small {
            padding: 5px 10px;
            border-radius: 5px;
            font-size: 0.85rem;
            text-decoration: none;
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

        @media (max-width: 768px) {
            .admin-sidebar {
                width: 0;
                display: none;
            }
            
            .admin-content {
                margin-left: 0;
            }
            
            .user-profile {
                flex-direction: column;
                text-align: center;
            }
            
            .user-actions {
                margin-left: 0;
            }
            
            .info-grid {
                grid-template-columns: 1fr;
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
                <li><a href="categories.php"><i class="fas fa-tags"></i> Categories</a></li>
                <li><a href="coupons.php"><i class="fas fa-ticket-alt"></i> Coupons</a></li>
                <li><a href="offers.php"><i class="fas fa-gift"></i> Offers</a></li>
                <li><a href="manage_users.php"><i class="fas fa-users"></i> Manage Users</a></li>
                <li><a href="reports.php"><i class="fas fa-chart-bar"></i> Reports</a></li>
                <li><a href="settings.php"><i class="fas fa-cog"></i> Settings</a></li>
                <li><a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </nav>
        
        <main class="admin-content">
            <header class="admin-header">
                <h2><i class="fas fa-user-circle"></i> User Details</h2>
                <div class="header-actions">
                    <a href="manage_users.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Back to Users
                    </a>
                </div>
            </header>
            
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
            
            <!-- User Profile Header -->
            <div class="user-profile">
                <div class="user-avatar-large">
                    <?php echo strtoupper(substr($user['username'], 0, 1)); ?>
                </div>
                <div class="user-info-large">
                    <h1><?php echo htmlspecialchars($user['username']); ?></h1>
                    <div class="user-email"><?php echo htmlspecialchars($user['email']); ?></div>
                    <div class="user-meta">
                        <div class="user-meta-item">
                            <i class="fas fa-calendar-alt"></i>
                            Joined: <?php echo date('F j, Y', strtotime($user['created_at'])); ?>
                        </div>
                        <div class="user-meta-item">
                            <i class="fas fa-tag"></i>
                            Role: <?php echo ucfirst($user['role']); ?>
                        </div>
                        <?php 
                        // Check if status column exists
                        $check_column = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'status'");
                        if (mysqli_num_rows($check_column) > 0 && isset($user['status'])): 
                        ?>
                        <div class="user-meta-item">
                            <i class="fas fa-circle"></i>
                            Status: <?php echo ucfirst($user['status']); ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="user-actions">
                    <!-- Status Update Form (if column exists) -->
                    <?php 
                    $check_column = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'status'");
                    if (mysqli_num_rows($check_column) > 0): 
                    ?>
                    <form method="POST" style="display: inline;">
                        <select name="status" onchange="this.form.submit()" style="padding: 8px; border-radius: 5px; border: 2px solid #e0e0e0;">
                            <option value="active" <?php echo ($user['status'] == 'active') ? 'selected' : ''; ?>>Active</option>
                            <option value="inactive" <?php echo ($user['status'] == 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                        </select>
                        <input type="hidden" name="update_status" value="1">
                    </form>
                    <?php endif; ?>
                    
                    <?php if($user['id'] != $_SESSION['admin_id']): ?>
                    <form method="POST" style="display: inline;">
                        <select name="role" onchange="this.form.submit()" style="padding: 8px; border-radius: 5px; border: 2px solid #e0e0e0;">
                            <option value="user" <?php echo ($user['role'] == 'user') ? 'selected' : ''; ?>>User</option>
                            <option value="admin" <?php echo ($user['role'] == 'admin') ? 'selected' : ''; ?>>Admin</option>
                        </select>
                        <input type="hidden" name="update_role" value="1">
                    </form>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Statistics Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-shopping-bag"></i></div>
                    <div class="stat-value"><?php echo $stats['total_orders'] ?: 0; ?></div>
                    <div class="stat-label">Total Orders</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
                    <div class="stat-value"><?php echo $stats['completed_orders'] ?: 0; ?></div>
                    <div class="stat-label">Completed</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-clock"></i></div>
                    <div class="stat-value"><?php echo $stats['pending_orders'] ?: 0; ?></div>
                    <div class="stat-label">Pending</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-money-bill-wave"></i></div>
                    <div class="stat-value">NPR <?php echo number_format($stats['total_spent'] ?: 0); ?></div>
                    <div class="stat-label">Total Spent</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-chart-line"></i></div>
                    <div class="stat-value">NPR <?php echo number_format($stats['avg_order_value'] ?: 0); ?></div>
                    <div class="stat-label">Avg Order</div>
                </div>
            </div>
            
            <!-- Contact Information -->
            <div class="detail-section">
                <div class="section-header">
                    <h3><i class="fas fa-address-card"></i> Contact Information</h3>
                </div>
                <div class="info-grid">
                    <div class="info-item">
                        <div class="info-icon"><i class="fas fa-phone"></i></div>
                        <div class="info-content">
                            <div class="info-label">Phone Number</div>
                            <div class="info-value"><?php echo $user['phone'] ?: 'Not provided'; ?></div>
                        </div>
                    </div>
                    <div class="info-item">
                        <div class="info-icon"><i class="fas fa-envelope"></i></div>
                        <div class="info-content">
                            <div class="info-label">Email Address</div>
                            <div class="info-value"><?php echo htmlspecialchars($user['email']); ?></div>
                        </div>
                    </div>
                    <div class="info-item">
                        <div class="info-icon"><i class="fas fa-map-marker-alt"></i></div>
                        <div class="info-content">
                            <div class="info-label">Delivery Address</div>
                            <div class="info-value"><?php echo nl2br(htmlspecialchars($user['address'] ?: 'No address provided')); ?></div>
                        </div>
                    </div>
                    <div class="info-item">
                        <div class="info-icon"><i class="fas fa-calendar"></i></div>
                        <div class="info-content">
                            <div class="info-label">Member Since</div>
                            <div class="info-value"><?php echo date('F j, Y \a\t g:i a', strtotime($user['created_at'])); ?></div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Recent Orders -->
            <div class="detail-section">
                <div class="section-header">
                    <h3><i class="fas fa-shopping-cart"></i> Recent Orders</h3>
                    <?php if($stats['total_orders'] > 0): ?>
                    <a href="user_orders.php?id=<?php echo $user_id; ?>" class="btn-small btn-view">View All Orders</a>
                    <?php endif; ?>
                </div>
                
                <?php if(mysqli_num_rows($orders_result) > 0): ?>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Order #</th>
                                <th>Date</th>
                                <th>Amount</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($order = mysqli_fetch_assoc($orders_result)): ?>
                                <tr>
                                    <td><?php echo $order['order_number']; ?></td>
                                    <td><?php echo date('M d, Y', strtotime($order['order_date'])); ?></td>
                                    <td>NPR <?php echo number_format($order['total_amount']); ?></td>
                                    <td>
                                        <span class="status-badge status-<?php echo $order['status']; ?>">
                                            <?php echo ucfirst($order['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="view_order.php?id=<?php echo $order['id']; ?>" class="btn-small btn-view">
                                            <i class="fas fa-eye"></i> View
                                        </a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-box-open"></i>
                        <p>No orders yet</p>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Wishlist Items -->
            <div class="detail-section">
                <div class="section-header">
                    <h3><i class="fas fa-heart"></i> Wishlist (<?php echo mysqli_num_rows($wishlist_result); ?>)</h3>
                </div>
                
                <?php if(mysqli_num_rows($wishlist_result) > 0): ?>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Image</th>
                                <th>Product</th>
                                <th>Price</th>
                                <th>Added Date</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($item = mysqli_fetch_assoc($wishlist_result)): ?>
                                <tr>
                                    <td>
                                        <img src="../assets/images/products/<?php echo $item['image'] ?: 'default-product.jpg'; ?>" 
                                             alt="<?php echo $item['name']; ?>" class="product-image-small">
                                    </td>
                                    <td><?php echo htmlspecialchars($item['name']); ?></td>
                                    <td>NPR <?php echo number_format($item['price']); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($item['added_date'])); ?></td>
                                    <td>
                                        <a href="../product-detail.php?id=<?php echo $item['product_id']; ?>" class="btn-small btn-view" target="_blank">
                                            <i class="fas fa-eye"></i> View
                                        </a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-heart-broken"></i>
                        <p>No items in wishlist</p>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Cart Items -->
            <div class="detail-section">
                <div class="section-header">
                    <h3><i class="fas fa-shopping-cart"></i> Active Cart (<?php echo mysqli_num_rows($cart_result); ?>)</h3>
                </div>
                
                <?php if(mysqli_num_rows($cart_result) > 0): ?>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Image</th>
                                <th>Product</th>
                                <th>Price</th>
                                <th>Quantity</th>
                                <th>Total</th>
                                <th>Added Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($item = mysqli_fetch_assoc($cart_result)): ?>
                                <tr>
                                    <td>
                                        <img src="../assets/images/products/<?php echo $item['image'] ?: 'default-product.jpg'; ?>" 
                                             alt="<?php echo $item['name']; ?>" class="product-image-small">
                                    </td>
                                    <td><?php echo htmlspecialchars($item['name']); ?></td>
                                    <td>NPR <?php echo number_format($item['price']); ?></td>
                                    <td><?php echo $item['quantity']; ?></td>
                                    <td>NPR <?php echo number_format($item['price'] * $item['quantity']); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($item['added_date'])); ?></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-shopping-cart"></i>
                        <p>Cart is empty</p>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script>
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