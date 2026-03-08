<?php
require_once '../includes/config.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit();
}

$message = '';
$error = '';

// Check if status column exists, add it if not
$check_column = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'status'");
if (mysqli_num_rows($check_column) == 0) {
    $add_column = "ALTER TABLE users ADD COLUMN status ENUM('active', 'inactive') DEFAULT 'active' AFTER role";
    mysqli_query($conn, $add_column);
}

// Handle user status update
if (isset($_POST['update_status'])) {
    $user_id = (int)$_POST['user_id'];
    $status = sanitize($_POST['status']);
    
    $query = "UPDATE users SET status = '$status' WHERE id = $user_id";
    if (mysqli_query($conn, $query)) {
        $message = "User status updated successfully!";
    } else {
        $error = "Error updating user status: " . mysqli_error($conn);
    }
}

// Handle user role update
if (isset($_POST['update_role'])) {
    $user_id = (int)$_POST['user_id'];
    $role = sanitize($_POST['role']);
    
    // Prevent changing own role
    if ($user_id == $_SESSION['admin_id']) {
        $error = "You cannot change your own role!";
    } else {
        $query = "UPDATE users SET role = '$role' WHERE id = $user_id";
        if (mysqli_query($conn, $query)) {
            $message = "User role updated successfully!";
        } else {
            $error = "Error updating user role: " . mysqli_error($conn);
        }
    }
}

// Handle user delete
if (isset($_GET['delete'])) {
    $user_id = (int)$_GET['delete'];
    
    // Prevent deleting own account
    if ($user_id == $_SESSION['admin_id']) {
        $error = "You cannot delete your own account!";
    } else {
        // Check if user has orders
        $check_orders = "SELECT COUNT(*) as count FROM orders WHERE user_id = $user_id";
        $orders_result = mysqli_query($conn, $check_orders);
        $orders_count = mysqli_fetch_assoc($orders_result)['count'];
        
        if ($orders_count > 0) {
            $error = "Cannot delete user with $orders_count order(s). Anonymize or reassign orders first.";
        } else {
            // Begin transaction
            mysqli_begin_transaction($conn);
            
            try {
                // Delete user's wishlist and cart first
                mysqli_query($conn, "DELETE FROM wishlist WHERE user_id = $user_id");
                mysqli_query($conn, "DELETE FROM cart WHERE user_id = $user_id");
                mysqli_query($conn, "DELETE FROM reviews WHERE user_id = $user_id");
                
                // Delete user
                $query = "DELETE FROM users WHERE id = $user_id";
                mysqli_query($conn, $query);
                
                mysqli_commit($conn);
                $message = "User deleted successfully!";
            } catch (Exception $e) {
                mysqli_rollback($conn);
                $error = "Error deleting user: " . $e->getMessage();
            }
        }
    }
}

// Handle bulk actions
if (isset($_POST['bulk_action']) && isset($_POST['selected_users'])) {
    $action = $_POST['bulk_action'];
    $selected = $_POST['selected_users'];
    $user_ids = implode(',', array_map('intval', $selected));
    
    // Remove current admin from selection
    $user_ids = str_replace($_SESSION['admin_id'], '', $user_ids);
    $user_ids = trim($user_ids, ',');
    
    if (empty($user_ids)) {
        $error = "No valid users selected for bulk action";
    } else {
        if ($action == 'delete') {
            // Check if any have orders
            $check_query = "SELECT COUNT(*) as count FROM orders WHERE user_id IN ($user_ids)";
            $check_result = mysqli_query($conn, $check_query);
            $order_count = mysqli_fetch_assoc($check_result)['count'];
            
            if ($order_count > 0) {
                $error = "Cannot delete users with existing orders";
            } else {
                mysqli_query($conn, "DELETE FROM wishlist WHERE user_id IN ($user_ids)");
                mysqli_query($conn, "DELETE FROM cart WHERE user_id IN ($user_ids)");
                mysqli_query($conn, "DELETE FROM reviews WHERE user_id IN ($user_ids)");
                mysqli_query($conn, "DELETE FROM users WHERE id IN ($user_ids)");
                $message = "Selected users deleted successfully!";
            }
        } else {
            // Update status
            $query = "UPDATE users SET status = '$action' WHERE id IN ($user_ids)";
            if (mysqli_query($conn, $query)) {
                $message = "Selected users status updated to $action!";
            } else {
                $error = "Error updating users: " . mysqli_error($conn);
            }
        }
    }
}

// Search and filters
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$role_filter = isset($_GET['role']) ? sanitize($_GET['role']) : '';
$status_filter = isset($_GET['status']) ? sanitize($_GET['status']) : '';

$where_conditions = ["1=1"];
if ($search) {
    $where_conditions[] = "(username LIKE '%$search%' OR email LIKE '%$search%' OR phone LIKE '%$search%')";
}
if ($role_filter) {
    $where_conditions[] = "role = '$role_filter'";
}
if ($status_filter) {
    $where_conditions[] = "status = '$status_filter'";
}

$where_clause = "WHERE " . implode(" AND ", $where_conditions);

// Pagination
$users_per_page = 20;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $users_per_page;

// Get total users count
$count_query = "SELECT COUNT(*) as total FROM users $where_clause";
$count_result = mysqli_query($conn, $count_query);
$total_users = mysqli_fetch_assoc($count_result)['count'];
$total_pages = ceil($total_users / $users_per_page);

// Get users with order statistics
$users_query = "SELECT u.*, 
                (SELECT COUNT(*) FROM orders WHERE user_id = u.id) as total_orders,
                (SELECT SUM(total_amount) FROM orders WHERE user_id = u.id AND status = 'completed') as total_spent,
                (SELECT COUNT(*) FROM wishlist WHERE user_id = u.id) as wishlist_count,
                (SELECT COUNT(*) FROM reviews WHERE user_id = u.id) as review_count
                FROM users u 
                $where_clause 
                ORDER BY u.id DESC 
                LIMIT $offset, $users_per_page";
$users_result = mysqli_query($conn, $users_query);

// Get user statistics
$stats_query = "SELECT 
                COUNT(*) as total_users,
                SUM(CASE WHEN role = 'user' THEN 1 ELSE 0 END) as regular_users,
                SUM(CASE WHEN role = 'admin' THEN 1 ELSE 0 END) as admins,
                SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_users,
                SUM(CASE WHEN status = 'inactive' THEN 1 ELSE 0 END) as inactive_users,
                SUM(CASE WHEN created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) THEN 1 ELSE 0 END) as new_users_30d
                FROM users";
$stats_result = mysqli_query($conn, $stats_query);
$stats = mysqli_fetch_assoc($stats_result);

// Get recent registrations
$recent_query = "SELECT id, username, email, created_at, status FROM users WHERE role = 'user' ORDER BY created_at DESC LIMIT 5";
$recent_result = mysqli_query($conn, $recent_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - Admin Dashboard</title>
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
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            border: 1px solid rgba(201, 169, 107, 0.1);
        }

        .stat-card h3 {
            font-size: 0.9rem;
            color: #7f8c8d;
            margin-bottom: 10px;
        }

        .stat-value {
            font-size: 1.8rem;
            font-weight: 700;
            color: #2c3e50;
        }

        .stat-label {
            font-size: 0.85rem;
            color: #95a5a6;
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

        /* Users Table */
        .users-list {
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

        .user-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .user-avatar {
            width: 45px;
            height: 45px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 1.1rem;
            text-transform: uppercase;
        }

        .user-details {
            display: flex;
            flex-direction: column;
        }

        .user-name {
            font-weight: 600;
            color: #2c3e50;
            font-size: 1rem;
        }

        .user-email {
            font-size: 0.85rem;
            color: #7f8c8d;
        }

        .user-phone {
            font-size: 0.8rem;
            color: #95a5a6;
            margin-top: 2px;
        }

        .role-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            display: inline-block;
        }

        .role-user {
            background: #e8f4fd;
            color: #3498db;
        }

        .role-admin {
            background: #fde8e8;
            color: #e74c3c;
        }

        .status-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            display: inline-block;
        }

        .status-active {
            background: #d4edda;
            color: #155724;
        }

        .status-inactive {
            background: #f8d7da;
            color: #721c24;
        }

        .stats-badge {
            background: #f39c12;
            color: white;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            display: inline-block;
            margin-right: 5px;
        }

        .action-buttons {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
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

        .btn-edit {
            background: #3498db;
            color: white;
        }

        .btn-delete {
            background: #e74c3c;
            color: white;
        }

        .btn-view {
            background: #c9a96b;
            color: white;
        }

        .btn-small:hover {
            transform: translateY(-2px);
        }

        .status-select {
            padding: 5px 10px;
            border: 2px solid #e0e0e0;
            border-radius: 5px;
            font-size: 0.85rem;
            cursor: pointer;
            min-width: 100px;
        }

        .status-select:focus {
            outline: none;
            border-color: #c9a96b;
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

        /* Recent Users */
        .recent-users {
            margin-top: 30px;
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.05);
        }

        .recent-users h3 {
            color: #2c3e50;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .recent-list {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 15px;
        }

        .recent-item {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 10px;
            transition: all 0.3s;
            border: 1px solid transparent;
        }

        .recent-item:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            border-color: #c9a96b;
        }

        .recent-avatar {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 1.2rem;
            text-transform: uppercase;
        }

        .recent-info {
            flex: 1;
        }

        .recent-name {
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 3px;
        }

        .recent-email {
            font-size: 0.85rem;
            color: #7f8c8d;
            margin-bottom: 3px;
        }

        .recent-date {
            font-size: 0.75rem;
            color: #95a5a6;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .recent-status {
            font-size: 0.7rem;
            padding: 2px 8px;
            border-radius: 12px;
            margin-left: 5px;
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
            
            .recent-list {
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
                <li><a href="manage_users.php" class="active"><i class="fas fa-users"></i> Manage Users</a></li>
                <li><a href="manage_reviews.php"><i class="fas fa-star"></i> Reviews</a></li>
                <li><a href="reports.php"><i class="fas fa-chart-bar"></i> Reports</a></li>
                <li><a href="settings.php"><i class="fas fa-cog"></i> Settings</a></li>
                <li><a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </nav>
        
        <main class="admin-content">
            <header class="admin-header">
                <h2><i class="fas fa-users"></i> Manage Users</h2>
                <div class="header-actions">
                    <a href="add_user.php" class="btn btn-primary">
                        <i class="fas fa-user-plus"></i> Add New User
                    </a>
                    <a href="export_users.php" class="btn btn-secondary">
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
                    <h3>Total Users</h3>
                    <div class="stat-value"><?php echo $stats['total_users']; ?></div>
                    <div class="stat-label">registered accounts</div>
                </div>
                <div class="stat-card">
                    <h3>Active Users</h3>
                    <div class="stat-value" style="color: #27ae60;"><?php echo $stats['active_users']; ?></div>
                    <div class="stat-label">currently active</div>
                </div>
                <div class="stat-card">
                    <h3>Inactive</h3>
                    <div class="stat-value" style="color: #e74c3c;"><?php echo $stats['inactive_users']; ?></div>
                    <div class="stat-label">inactive accounts</div>
                </div>
                <div class="stat-card">
                    <h3>Regular Users</h3>
                    <div class="stat-value"><?php echo $stats['regular_users']; ?></div>
                    <div class="stat-label">customers</div>
                </div>
                <div class="stat-card">
                    <h3>New (30d)</h3>
                    <div class="stat-value"><?php echo $stats['new_users_30d']; ?></div>
                    <div class="stat-label">last 30 days</div>
                </div>
                <div class="stat-card">
                    <h3>Admins</h3>
                    <div class="stat-value"><?php echo $stats['admins']; ?></div>
                    <div class="stat-label">administrators</div>
                </div>
            </div>
            
            <!-- Filter Section -->
            <div class="filter-section">
                <form method="GET" class="filter-form">
                    <div class="filter-group">
                        <label><i class="fas fa-search"></i> Search</label>
                        <input type="text" name="search" placeholder="Username, email, phone..." 
                               value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    <div class="filter-group">
                        <label><i class="fas fa-tag"></i> Role</label>
                        <select name="role">
                            <option value="">All Roles</option>
                            <option value="user" <?php echo $role_filter == 'user' ? 'selected' : ''; ?>>User</option>
                            <option value="admin" <?php echo $role_filter == 'admin' ? 'selected' : ''; ?>>Admin</option>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label><i class="fas fa-circle"></i> Status</label>
                        <select name="status">
                            <option value="">All Status</option>
                            <option value="active" <?php echo $status_filter == 'active' ? 'selected' : ''; ?>>Active</option>
                            <option value="inactive" <?php echo $status_filter == 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                        </select>
                    </div>
                    <div class="filter-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-filter"></i> Apply Filters
                        </button>
                        <a href="manage_users.php" class="btn btn-secondary">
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
                        <option value="active">Set Active</option>
                        <option value="inactive">Set Inactive</option>
                        <option value="delete">Delete Selected</option>
                    </select>
                    <button type="submit" class="btn btn-primary" onclick="return confirmBulkAction()">
                        Apply
                    </button>
                    <span class="selected-count" id="selectedCount">0 selected</span>
                </div>
                
                <!-- Users Table -->
                <div class="users-list">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th width="40"></th>
                                <th>User</th>
                                <th>Contact</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th>Orders</th>
                                <th>Total Spent</th>
                                <th>Joined</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if($users_result && mysqli_num_rows($users_result) > 0): ?>
                                <?php while($user = mysqli_fetch_assoc($users_result)): 
                                    $initial = strtoupper(substr($user['username'], 0, 1));
                                ?>
                                    <tr>
                                        <td>
                                            <?php if($user['id'] != $_SESSION['admin_id']): ?>
                                                <input type="checkbox" name="selected_users[]" value="<?php echo $user['id']; ?>" 
                                                       class="user-checkbox" onchange="updateSelectedCount()">
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="user-info">
                                                <div class="user-avatar"><?php echo $initial; ?></div>
                                                <div class="user-details">
                                                    <span class="user-name"><?php echo htmlspecialchars($user['username']); ?></span>
                                                    <span class="user-email"><?php echo htmlspecialchars($user['email']); ?></span>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="user-details">
                                                <span><i class="fas fa-phone"></i> <?php echo $user['phone'] ?: 'N/A'; ?></span>
                                                <span class="user-phone"><i class="fas fa-map-marker-alt"></i> 
                                                    <?php echo $user['address'] ? substr(htmlspecialchars($user['address']), 0, 30) . '...' : 'No address'; ?>
                                                </span>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="role-badge role-<?php echo $user['role']; ?>">
                                                <?php echo ucfirst($user['role']); ?>
                                            </span>
                                            <?php if($user['wishlist_count'] > 0 || $user['review_count'] > 0): ?>
                                                <br>
                                                <small>
                                                    <?php if($user['wishlist_count'] > 0): ?>
                                                        <span class="stats-badge">❤️ <?php echo $user['wishlist_count']; ?></span>
                                                    <?php endif; ?>
                                                    <?php if($user['review_count'] > 0): ?>
                                                        <span class="stats-badge">⭐ <?php echo $user['review_count']; ?></span>
                                                    <?php endif; ?>
                                                </small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if($user['id'] == $_SESSION['admin_id']): ?>
                                                <span class="status-badge status-active">Active (You)</span>
                                            <?php else: ?>
                                                <form method="POST" style="display: inline;">
                                                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                    <select name="status" onchange="this.form.submit()" class="status-select">
                                                        <option value="active" <?php echo ($user['status'] ?? 'active') == 'active' ? 'selected' : ''; ?>>Active</option>
                                                        <option value="inactive" <?php echo ($user['status'] ?? '') == 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                                                    </select>
                                                    <input type="hidden" name="update_status" value="1">
                                                </form>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="stats-badge"><?php echo $user['total_orders']; ?></span>
                                        </td>
                                        <td>
                                            <?php if($user['total_spent'] > 0): ?>
                                                <strong>NPR <?php echo number_format($user['total_spent']); ?></strong>
                                            <?php else: ?>
                                                <span style="color: #95a5a6;">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php echo date('M d, Y', strtotime($user['created_at'])); ?>
                                            <br><small><?php echo timeAgo($user['created_at']); ?></small>
                                        </td>
                                        <td>
                                            <div class="action-buttons">
                                                <?php if($user['id'] != $_SESSION['admin_id']): ?>
                                                    <form method="POST" style="display: inline;">
                                                        <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                        <select name="role" onchange="this.form.submit()" class="status-select" style="min-width: 70px;">
                                                            <option value="user" <?php echo $user['role'] == 'user' ? 'selected' : ''; ?>>User</option>
                                                            <option value="admin" <?php echo $user['role'] == 'admin' ? 'selected' : ''; ?>>Admin</option>
                                                        </select>
                                                        <input type="hidden" name="update_role" value="1">
                                                    </form>
                                                    <a href="?delete=<?php echo $user['id']; ?>" 
                                                       class="btn-small btn-delete"
                                                       onclick="return confirm('Delete this user? This will permanently remove all their data.')">
                                                        <i class="fas fa-trash"></i>
                                                    </a>
                                                <?php endif; ?>
                                                <a href="user_details.php?id=<?php echo $user['id']; ?>" class="btn-small btn-view" title="View Details">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="9" style="text-align: center; padding: 50px;">
                                        <i class="fas fa-users" style="font-size: 3rem; color: #bdc3c7;"></i>
                                        <p style="margin-top: 15px; color: #7f8c8d;">No users found matching your criteria</p>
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
                        <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&role=<?php echo urlencode($role_filter); ?>&status=<?php echo urlencode($status_filter); ?>" 
                           class="page-link <?php echo $i == $page ? 'active' : ''; ?>">
                            <?php echo $i; ?>
                        </a>
                    <?php endfor; ?>
                </div>
            <?php endif; ?>
            
            <!-- Recent Registrations -->
            <div class="recent-users">
                <h3><i class="fas fa-user-plus"></i> Recently Joined Users</h3>
                <div class="recent-list">
                    <?php if($recent_result && mysqli_num_rows($recent_result) > 0): ?>
                        <?php while($recent = mysqli_fetch_assoc($recent_result)): ?>
                            <div class="recent-item">
                                <div class="recent-avatar">
                                    <?php echo strtoupper(substr($recent['username'], 0, 1)); ?>
                                </div>
                                <div class="recent-info">
                                    <div class="recent-name"><?php echo htmlspecialchars($recent['username']); ?></div>
                                    <div class="recent-email"><?php echo htmlspecialchars($recent['email']); ?></div>
                                    <div class="recent-date">
                                        <i class="far fa-clock"></i> Joined <?php echo timeAgo($recent['created_at']); ?>
                                        <span class="recent-status status-<?php echo $recent['status'] ?? 'active'; ?>">
                                            <?php echo ucfirst($recent['status'] ?? 'active'); ?>
                                        </span>
                                    </div>
                                </div>
                                <a href="user_details.php?id=<?php echo $recent['id']; ?>" class="btn-small btn-view">
                                    <i class="fas fa-eye"></i>
                                </a>
                            </div>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>

    <script>
        // Toggle all checkboxes
        function toggleAll(source) {
            const checkboxes = document.getElementsByClassName('user-checkbox');
            for(let i = 0; i < checkboxes.length; i++) {
                checkboxes[i].checked = source.checked;
            }
            updateSelectedCount();
        }
        
        // Update selected count
        function updateSelectedCount() {
            const checkboxes = document.getElementsByClassName('user-checkbox');
            let count = 0;
            for(let i = 0; i < checkboxes.length; i++) {
                if(checkboxes[i].checked) count++;
            }
            document.getElementById('selectedCount').textContent = count + ' selected';
        }
        
        // Confirm bulk action
        function confirmBulkAction() {
            const action = document.querySelector('select[name="bulk_action"]').value;
            const checkboxes = document.getElementsByClassName('user-checkbox');
            let count = 0;
            for(let i = 0; i < checkboxes.length; i++) {
                if(checkboxes[i].checked) count++;
            }
            
            if(count === 0) {
                alert('Please select at least one user');
                return false;
            }
            
            if(action === 'delete') {
                return confirm('Delete ' + count + ' selected user(s)? This action cannot be undone!');
            } else if(action) {
                return confirm('Update status to "' + action + '" for ' + count + ' selected user(s)?');
            } else {
                alert('Please select an action');
                return false;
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