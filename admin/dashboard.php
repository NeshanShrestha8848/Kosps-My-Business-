<?php
require_once '../includes/config.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit();
}

// Get statistics with error handling
$total_orders = 0;
$pending_orders = 0;
$total_users = 0;
$total_products = 0;
$total_revenue = 0;
$total_categories = 0;
$low_stock_products = 0;
$today_orders = 0;
$this_month_orders = 0;
$this_month_revenue = 0;

// Custom Orders Statistics
$total_custom_orders = 0;
$pending_custom_orders = 0;
$quoted_custom_orders = 0;
$approved_custom_orders = 0;
$production_custom_orders = 0;
$completed_custom_orders = 0;

// Blog Statistics
$total_blog_posts = 0;
$published_posts = 0;
$draft_posts = 0;
$total_comments = 0;
$pending_comments = 0;
$total_categories_blog = 0;
$total_tags = 0;

// Total Orders
$result = mysqli_query($conn, "SELECT COUNT(*) as count FROM orders");
if ($result) $total_orders = mysqli_fetch_assoc($result)['count'];

// Pending Orders
$result = mysqli_query($conn, "SELECT COUNT(*) as count FROM orders WHERE status='pending'");
if ($result) $pending_orders = mysqli_fetch_assoc($result)['count'];

// Processing Orders
$result = mysqli_query($conn, "SELECT COUNT(*) as count FROM orders WHERE status='processing'");
$processing_orders = $result ? mysqli_fetch_assoc($result)['count'] : 0;

// Completed Orders
$result = mysqli_query($conn, "SELECT COUNT(*) as count FROM orders WHERE status='completed'");
$completed_orders = $result ? mysqli_fetch_assoc($result)['count'] : 0;

// Cancelled Orders
$result = mysqli_query($conn, "SELECT COUNT(*) as count FROM orders WHERE status='cancelled'");
$cancelled_orders = $result ? mysqli_fetch_assoc($result)['count'] : 0;

// Total Users
$result = mysqli_query($conn, "SELECT COUNT(*) as count FROM users WHERE role='user'");
if ($result) $total_users = mysqli_fetch_assoc($result)['count'];

// Total Products
$result = mysqli_query($conn, "SELECT COUNT(*) as count FROM products");
if ($result) $total_products = mysqli_fetch_assoc($result)['count'];

// Total Categories (product categories)
$result = mysqli_query($conn, "SELECT COUNT(*) as count FROM categories");
if ($result) $total_categories = mysqli_fetch_assoc($result)['count'];

// Low Stock Products (less than 5)
$result = mysqli_query($conn, "SELECT COUNT(*) as count FROM products WHERE stock < 5 AND stock > 0");
if ($result) $low_stock_products = mysqli_fetch_assoc($result)['count'];

// Out of Stock Products
$result = mysqli_query($conn, "SELECT COUNT(*) as count FROM products WHERE stock = 0");
$out_of_stock = $result ? mysqli_fetch_assoc($result)['count'] : 0;

// Total Revenue (completed orders)
$result = mysqli_query($conn, "SELECT SUM(total_amount) as total FROM orders WHERE status='completed'");
if ($result) $total_revenue = mysqli_fetch_assoc($result)['total'];

// Today's Orders
$today = date('Y-m-d');
$result = mysqli_query($conn, "SELECT COUNT(*) as count FROM orders WHERE DATE(order_date) = '$today'");
if ($result) $today_orders = mysqli_fetch_assoc($result)['count'];

// This Month Orders
$first_day = date('Y-m-01');
$last_day = date('Y-m-t');
$result = mysqli_query($conn, "SELECT COUNT(*) as count FROM orders WHERE DATE(order_date) BETWEEN '$first_day' AND '$last_day'");
if ($result) $this_month_orders = mysqli_fetch_assoc($result)['count'];

// This Month Revenue
$result = mysqli_query($conn, "SELECT SUM(total_amount) as total FROM orders WHERE status='completed' AND DATE(order_date) BETWEEN '$first_day' AND '$last_day'");
if ($result) $this_month_revenue = mysqli_fetch_assoc($result)['total'];

// Custom Orders Statistics
$custom_table_check = mysqli_query($conn, "SHOW TABLES LIKE 'custom_orders'");
if (mysqli_num_rows($custom_table_check) > 0) {
    $result = mysqli_query($conn, "SELECT COUNT(*) as count FROM custom_orders");
    if ($result) $total_custom_orders = mysqli_fetch_assoc($result)['count'];
    
    $result = mysqli_query($conn, "SELECT COUNT(*) as count FROM custom_orders WHERE status='pending'");
    if ($result) $pending_custom_orders = mysqli_fetch_assoc($result)['count'];
    
    $result = mysqli_query($conn, "SELECT COUNT(*) as count FROM custom_orders WHERE status='quoted'");
    if ($result) $quoted_custom_orders = mysqli_fetch_assoc($result)['count'];
    
    $result = mysqli_query($conn, "SELECT COUNT(*) as count FROM custom_orders WHERE status='approved'");
    if ($result) $approved_custom_orders = mysqli_fetch_assoc($result)['count'];
    
    $result = mysqli_query($conn, "SELECT COUNT(*) as count FROM custom_orders WHERE status='in_production'");
    if ($result) $production_custom_orders = mysqli_fetch_assoc($result)['count'];
    
    $result = mysqli_query($conn, "SELECT COUNT(*) as count FROM custom_orders WHERE status='completed'");
    if ($result) $completed_custom_orders = mysqli_fetch_assoc($result)['count'];
}

// Blog Statistics
$blog_table_check = mysqli_query($conn, "SHOW TABLES LIKE 'blog_posts'");
if (mysqli_num_rows($blog_table_check) > 0) {
    // Total blog posts
    $result = mysqli_query($conn, "SELECT COUNT(*) as count FROM blog_posts");
    if ($result) $total_blog_posts = mysqli_fetch_assoc($result)['count'];
    
    // Published posts
    $result = mysqli_query($conn, "SELECT COUNT(*) as count FROM blog_posts WHERE status='published'");
    if ($result) $published_posts = mysqli_fetch_assoc($result)['count'];
    
    // Draft posts
    $result = mysqli_query($conn, "SELECT COUNT(*) as count FROM blog_posts WHERE status='draft'");
    if ($result) $draft_posts = mysqli_fetch_assoc($result)['count'];
    
    // Total comments
    $result = mysqli_query($conn, "SELECT COUNT(*) as count FROM blog_comments");
    if ($result) $total_comments = mysqli_fetch_assoc($result)['count'];
    
    // Pending comments
    $result = mysqli_query($conn, "SELECT COUNT(*) as count FROM blog_comments WHERE status='pending'");
    if ($result) $pending_comments = mysqli_fetch_assoc($result)['count'];
    
    // Blog categories
    $result = mysqli_query($conn, "SELECT COUNT(*) as count FROM blog_categories");
    if ($result) $total_categories_blog = mysqli_fetch_assoc($result)['count'];
    
    // Blog tags
    $result = mysqli_query($conn, "SELECT COUNT(*) as count FROM blog_tags");
    if ($result) $total_tags = mysqli_fetch_assoc($result)['count'];
}

// Get recent orders
$recent_orders = mysqli_query($conn, "SELECT o.*, u.username FROM orders o JOIN users u ON o.user_id = u.id ORDER BY o.order_date DESC LIMIT 10");

// Get recent custom orders
$recent_custom_orders = false;
if (mysqli_num_rows($custom_table_check) > 0) {
    $recent_custom_orders = mysqli_query($conn, "SELECT c.*, u.username 
                                                 FROM custom_orders c 
                                                 JOIN users u ON c.user_id = u.id 
                                                 ORDER BY c.created_at DESC LIMIT 5");
}

// Get recent blog posts
$recent_blog_posts = false;
if (mysqli_num_rows($blog_table_check) > 0) {
    $recent_blog_posts = mysqli_query($conn, "SELECT id, title, author, views, status, created_at 
                                              FROM blog_posts 
                                              ORDER BY created_at DESC LIMIT 5");
}

// Get recent comments
$recent_comments = false;
$blog_comments_table = mysqli_query($conn, "SHOW TABLES LIKE 'blog_comments'");
if (mysqli_num_rows($blog_comments_table) > 0) {
    $recent_comments = mysqli_query($conn, "SELECT c.*, p.title as post_title 
                                           FROM blog_comments c 
                                           LEFT JOIN blog_posts p ON c.post_id = p.id 
                                           WHERE c.status = 'pending' 
                                           ORDER BY c.created_at DESC LIMIT 5");
}

// Get top selling products
$top_products = mysqli_query($conn, "SELECT p.name, p.image, SUM(oi.quantity) as total_sold, SUM(oi.price * oi.quantity) as revenue 
                                     FROM order_items oi 
                                     JOIN products p ON oi.product_id = p.id 
                                     JOIN orders o ON oi.order_id = o.id 
                                     WHERE o.status = 'completed' 
                                     GROUP BY oi.product_id 
                                     ORDER BY total_sold DESC 
                                     LIMIT 5");

// Get recent users
$recent_users = mysqli_query($conn, "SELECT id, username, email, created_at FROM users WHERE role='user' ORDER BY created_at DESC LIMIT 5");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - <?php echo SITE_NAME; ?></title>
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

        .sidebar-header p {
            font-size: 0.85rem;
            color: rgba(255,255,255,0.6);
            margin-top: 5px;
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
            transition: all 0.3s ease;
        }

        .sidebar-menu li a:hover {
            background: rgba(201, 169, 107, 0.15);
            color: white;
            transform: translateX(5px);
        }

        .sidebar-menu li a:hover i {
            color: #c9a96b;
            transform: scale(1.1);
        }

        .sidebar-menu li a.active {
            background: #c9a96b;
            color: #1a2634;
            font-weight: 600;
            box-shadow: 0 4px 15px rgba(201, 169, 107, 0.3);
        }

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

        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
            background: #f8f9fa;
            padding: 10px 20px;
            border-radius: 40px;
        }

        .user-info i {
            color: #c9a96b;
            font-size: 1.2rem;
        }

        .user-info span {
            font-weight: 600;
            color: #2c3e50;
        }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 25px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.05);
            display: flex;
            align-items: center;
            gap: 20px;
            transition: all 0.3s ease;
            border: 1px solid rgba(201, 169, 107, 0.1);
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(201, 169, 107, 0.2);
            border-color: #c9a96b;
        }

        .stat-icon {
            width: 70px;
            height: 70px;
            background: rgba(201, 169, 107, 0.1);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            color: #c9a96b;
            transition: all 0.3s ease;
        }

        .stat-card:hover .stat-icon {
            background: #c9a96b;
            color: white;
            transform: scale(1.1);
        }

        .stat-details h3 {
            font-size: 1rem;
            color: #7f8c8d;
            margin-bottom: 5px;
            font-weight: 500;
        }

        .stat-details p {
            font-size: 2rem;
            font-weight: 700;
            color: #2c3e50;
            line-height: 1.2;
        }

        .stat-details small {
            font-size: 0.85rem;
            color: #95a5a6;
        }

        /* Blog Stats Cards */
        .blog-stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .blog-stat-card {
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.05);
            border: 1px solid rgba(201, 169, 107, 0.1);
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .blog-stat-icon {
            width: 50px;
            height: 50px;
            background: rgba(201, 169, 107, 0.1);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: #c9a96b;
        }

        .blog-stat-details h3 {
            font-size: 0.9rem;
            color: #7f8c8d;
            margin-bottom: 5px;
        }

        .blog-stat-details p {
            font-size: 1.3rem;
            font-weight: 700;
            color: #2c3e50;
        }

        /* Section Headers */
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .section-header h3 {
            color: #2c3e50;
            font-size: 1.2rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .section-header h3 i {
            color: #c9a96b;
        }

        .view-all {
            color: #c9a96b;
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 600;
            padding: 5px 15px;
            border: 1px solid #c9a96b;
            border-radius: 20px;
            transition: all 0.3s;
        }

        .view-all:hover {
            background: #c9a96b;
            color: white;
        }

        /* Custom Orders Section */
        .custom-orders-section {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.05);
            border-left: 4px solid #c9a96b;
        }

        .custom-stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 15px;
            margin: 20px 0;
        }

        .custom-stat-card {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 10px;
            text-align: center;
            border: 1px solid rgba(201, 169, 107, 0.1);
        }

        .custom-stat-card .stat-label {
            font-size: 0.85rem;
            color: #7f8c8d;
            margin-bottom: 5px;
        }

        .custom-stat-card .stat-number {
            font-size: 1.5rem;
            font-weight: 700;
            color: #2c3e50;
        }

        .custom-stat-card .stat-badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 12px;
            font-size: 0.7rem;
            font-weight: 600;
            margin-top: 5px;
        }

        .badge-pending { background: #fff3cd; color: #856404; }
        .badge-quoted { background: #cce5ff; color: #004085; }
        .badge-approved { background: #d4edda; color: #155724; }
        .badge-production { background: #e8f4fd; color: #3498db; }
        .badge-completed { background: #d4edda; color: #155724; }

        .custom-order-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 12px;
            border-bottom: 1px solid #ecf0f1;
        }

        .custom-order-row:last-child {
            border-bottom: none;
        }

        .custom-order-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .custom-order-type {
            font-weight: 600;
            color: #2c3e50;
        }

        .custom-order-customer {
            color: #7f8c8d;
            font-size: 0.9rem;
        }

        .custom-order-status {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .status-pending { background: #fff3cd; color: #856404; }
        .status-quoted { background: #cce5ff; color: #004085; }
        .status-approved { background: #d4edda; color: #155724; }
        .status-in_production { background: #e8f4fd; color: #3498db; }
        .status-completed { background: #d4edda; color: #155724; }
        .status-cancelled { background: #f8d7da; color: #721c24; }

        /* Blog Section */
        .blog-section {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.05);
            border-left: 4px solid #c9a96b;
        }

        .blog-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin: 20px 0;
        }

        .blog-card {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 15px;
            border: 1px solid #ecf0f1;
            transition: all 0.3s;
        }

        .blog-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            border-color: #c9a96b;
        }

        .blog-card-title {
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 10px;
        }

        .blog-card-meta {
            display: flex;
            gap: 15px;
            color: #7f8c8d;
            font-size: 0.85rem;
            margin-bottom: 10px;
        }

        .blog-card-meta i {
            color: #c9a96b;
            margin-right: 3px;
        }

        .blog-card-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 10px;
            padding-top: 10px;
            border-top: 1px solid #ecf0f1;
        }

        .blog-status {
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .blog-status.published {
            background: #d4edda;
            color: #155724;
        }

        .blog-status.draft {
            background: #f8d7da;
            color: #721c24;
        }

        .comment-item {
            padding: 12px;
            background: #f8f9fa;
            border-radius: 8px;
            margin-bottom: 10px;
            border-left: 3px solid #f39c12;
        }

        .comment-author {
            font-weight: 600;
            color: #2c3e50;
        }

        .comment-preview {
            color: #7f8c8d;
            font-size: 0.9rem;
            margin: 5px 0;
        }

        .comment-meta {
            font-size: 0.8rem;
            color: #95a5a6;
        }

        /* Tables */
        .recent-orders, .top-products, .recent-users {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.05);
            margin-bottom: 30px;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
        }

        .data-table th {
            text-align: left;
            padding: 15px;
            background: #f8f9fa;
            color: #2c3e50;
            font-weight: 600;
            font-size: 0.9rem;
        }

        .data-table td {
            padding: 15px;
            border-bottom: 1px solid #ecf0f1;
        }

        .data-table tr:hover {
            background: #f8f9fa;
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

        .btn-small {
            padding: 5px 15px;
            background: #c9a96b;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            font-size: 0.85rem;
            transition: all 0.3s;
        }

        .btn-small:hover {
            background: #b89456;
            transform: translateY(-2px);
        }

        .btn-small.blue {
            background: #3498db;
        }

        .btn-small.blue:hover {
            background: #2980b9;
        }

        .product-info {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .product-info img {
            width: 40px;
            height: 40px;
            object-fit: cover;
            border-radius: 5px;
        }

        /* Charts Row */
        .charts-row {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 25px;
            margin-bottom: 30px;
        }

        .chart-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.05);
        }

        .chart-card h3 {
            color: #2c3e50;
            margin-bottom: 20px;
            font-size: 1.2rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .chart-card h3 i {
            color: #c9a96b;
        }

        /* Quick Actions */
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-top: 20px;
        }

        .quick-action-btn {
            background: #c9a96b;
            color: white;
            padding: 15px;
            border-radius: 10px;
            text-decoration: none;
            text-align: center;
            font-weight: 600;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .quick-action-btn:hover {
            background: #b89456;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(201, 169, 107, 0.3);
        }

        .quick-action-btn.blue { background: #3498db; }
        .quick-action-btn.blue:hover { background: #2980b9; }
        .quick-action-btn.green { background: #27ae60; }
        .quick-action-btn.green:hover { background: #229954; }
        .quick-action-btn.red { background: #e74c3c; }
        .quick-action-btn.red:hover { background: #c0392b; }
        .quick-action-btn.purple { background: #9b59b6; }
        .quick-action-btn.purple:hover { background: #8e44ad; }

        /* Responsive */
        @media (max-width: 1200px) {
            .charts-row {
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
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .custom-stats-grid {
                grid-template-columns: 1fr 1fr;
            }
            
            .blog-stats-grid {
                grid-template-columns: 1fr 1fr;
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
                <p><?php echo SITE_NAME; ?></p>
            </div>
            <ul class="sidebar-menu">
                <li><a href="dashboard.php" class="active"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li><a href="manage_orders.php"><i class="fas fa-shopping-cart"></i> Manage Orders</a></li>
                <li><a href="manage_products.php"><i class="fas fa-chair"></i> Manage Products</a></li>
                <li><a href="custom-orders.php"><i class="fas fa-pencil-ruler"></i> Custom Orders</a></li>
                <li><a href="categories.php"><i class="fas fa-tags"></i> Categories</a></li>
                <li><a href="coupons.php"><i class="fas fa-ticket-alt"></i> Coupons</a></li>
                <li><a href="offers.php"><i class="fas fa-gift"></i> Offers</a></li>
                <li><a href="blog-posts.php"><i class="fas fa-blog"></i> Blog Posts</a></li>
                <li><a href="blog-categories.php"><i class="fas fa-folder"></i> Blog Categories</a></li>
                <li><a href="blog-comments.php"><i class="fas fa-comments"></i> Blog Comments</a></li>
                <li><a href="manage_users.php"><i class="fas fa-users"></i> Manage Users</a></li>
                <li><a href="reports.php"><i class="fas fa-chart-bar"></i> Reports</a></li>
                <li><a href="settings.php"><i class="fas fa-cog"></i> Settings</a></li>
                <li><a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </nav>
        
        <!-- Main Content -->
        <main class="admin-content">
            <header class="admin-header">
                <h2>Dashboard</h2>
                <div class="user-info">
                    <i class="fas fa-user-circle"></i>
                    <span><?php echo htmlspecialchars($_SESSION['admin_username']); ?></span>
                    <small>(Admin)</small>
                </div>
            </header>
            
            <!-- Statistics Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-shopping-cart"></i></div>
                    <div class="stat-details">
                        <h3>Total Orders</h3>
                        <p><?php echo $total_orders; ?></p>
                        <small>↑ <?php echo $today_orders; ?> today</small>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-clock"></i></div>
                    <div class="stat-details">
                        <h3>Pending Orders</h3>
                        <p><?php echo $pending_orders; ?></p>
                        <small><?php echo $processing_orders; ?> processing</small>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
                    <div class="stat-details">
                        <h3>Completed</h3>
                        <p><?php echo $completed_orders; ?></p>
                        <small><?php echo $cancelled_orders; ?> cancelled</small>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-users"></i></div>
                    <div class="stat-details">
                        <h3>Total Users</h3>
                        <p><?php echo $total_users; ?></p>
                        <small>Registered customers</small>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-chair"></i></div>
                    <div class="stat-details">
                        <h3>Products</h3>
                        <p><?php echo $total_products; ?></p>
                        <small><?php echo $total_categories; ?> categories</small>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-exclamation-triangle"></i></div>
                    <div class="stat-details">
                        <h3>Low Stock</h3>
                        <p><?php echo $low_stock_products; ?></p>
                        <small><?php echo $out_of_stock; ?> out of stock</small>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-calendar-week"></i></div>
                    <div class="stat-details">
                        <h3>This Month</h3>
                        <p><?php echo $this_month_orders; ?> orders</p>
                        <small>NPR <?php echo number_format($this_month_revenue ?: 0); ?></small>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-money-bill-wave"></i></div>
                    <div class="stat-details">
                        <h3>Total Revenue</h3>
                        <p>NPR <?php echo number_format($total_revenue ?: 0); ?></p>
                        <small>Lifetime sales</small>
                    </div>
                </div>
            </div>
            
            <!-- Custom Orders Section -->
            <?php if (mysqli_num_rows($custom_table_check) > 0): ?>
            <div class="custom-orders-section">
                <div class="section-header">
                    <h3><i class="fas fa-pencil-ruler"></i> Custom Orders Overview</h3>
                    <a href="custom-orders.php" class="view-all">View All <i class="fas fa-arrow-right"></i></a>
                </div>
                
                <div class="custom-stats-grid">
                    <div class="custom-stat-card">
                        <div class="stat-label">Total Custom Orders</div>
                        <div class="stat-number"><?php echo $total_custom_orders; ?></div>
                    </div>
                    <div class="custom-stat-card">
                        <div class="stat-label">Pending</div>
                        <div class="stat-number"><?php echo $pending_custom_orders; ?></div>
                        <span class="stat-badge badge-pending">Awaiting Review</span>
                    </div>
                    <div class="custom-stat-card">
                        <div class="stat-label">Quoted</div>
                        <div class="stat-number"><?php echo $quoted_custom_orders; ?></div>
                        <span class="stat-badge badge-quoted">Price Sent</span>
                    </div>
                    <div class="custom-stat-card">
                        <div class="stat-label">Approved</div>
                        <div class="stat-number"><?php echo $approved_custom_orders; ?></div>
                        <span class="stat-badge badge-approved">Ready for Production</span>
                    </div>
                    <div class="custom-stat-card">
                        <div class="stat-label">In Production</div>
                        <div class="stat-number"><?php echo $production_custom_orders; ?></div>
                        <span class="stat-badge badge-production">Being Made</span>
                    </div>
                    <div class="custom-stat-card">
                        <div class="stat-label">Completed</div>
                        <div class="stat-number"><?php echo $completed_custom_orders; ?></div>
                        <span class="stat-badge badge-completed">Delivered</span>
                    </div>
                </div>
                
                <?php if ($recent_custom_orders && mysqli_num_rows($recent_custom_orders) > 0): ?>
                <h4 style="margin: 20px 0 15px; color: #2c3e50;">Recent Custom Orders</h4>
                <?php while($custom = mysqli_fetch_assoc($recent_custom_orders)): ?>
                    <div class="custom-order-row">
                        <div class="custom-order-info">
                            <i class="fas fa-pencil-ruler" style="color: #c9a96b;"></i>
                            <div>
                                <span class="custom-order-type"><?php echo ucfirst($custom['furniture_type']); ?></span>
                                <span class="custom-order-customer"> by <?php echo htmlspecialchars($custom['username']); ?></span>
                            </div>
                        </div>
                        <div>
                            <span class="custom-order-status status-<?php echo $custom['status']; ?>">
                                <?php echo ucfirst(str_replace('_', ' ', $custom['status'])); ?>
                            </span>
                            <a href="custom-order-details.php?id=<?php echo $custom['id']; ?>" class="btn-small" style="margin-left: 10px;">
                                <i class="fas fa-eye"></i> View
                            </a>
                        </div>
                    </div>
                <?php endwhile; ?>
                <?php endif; ?>
            </div>
            <?php endif; ?>
            
            <!-- Blog Section -->
            <?php if (mysqli_num_rows($blog_table_check) > 0): ?>
            <div class="blog-section">
                <div class="section-header">
                    <h3><i class="fas fa-blog"></i> Blog Overview</h3>
                    <div>
                        <a href="blog-posts.php" class="view-all" style="margin-right: 10px;">Manage Posts</a>
                        <a href="blog-post-edit.php" class="btn-small blue">
                            <i class="fas fa-plus"></i> New Post
                        </a>
                    </div>
                </div>
                
                <!-- Blog Stats Cards -->
                <div class="blog-stats-grid">
                    <div class="blog-stat-card">
                        <div class="blog-stat-icon"><i class="fas fa-file-alt"></i></div>
                        <div class="blog-stat-details">
                            <h3>Total Posts</h3>
                            <p><?php echo $total_blog_posts; ?></p>
                        </div>
                    </div>
                    <div class="blog-stat-card">
                        <div class="blog-stat-icon"><i class="fas fa-check-circle" style="color: #27ae60;"></i></div>
                        <div class="blog-stat-details">
                            <h3>Published</h3>
                            <p><?php echo $published_posts; ?></p>
                        </div>
                    </div>
                    <div class="blog-stat-card">
                        <div class="blog-stat-icon"><i class="fas fa-edit" style="color: #f39c12;"></i></div>
                        <div class="blog-stat-details">
                            <h3>Drafts</h3>
                            <p><?php echo $draft_posts; ?></p>
                        </div>
                    </div>
                    <div class="blog-stat-card">
                        <div class="blog-stat-icon"><i class="fas fa-comments" style="color: #3498db;"></i></div>
                        <div class="blog-stat-details">
                            <h3>Comments</h3>
                            <p><?php echo $total_comments; ?></p>
                        </div>
                    </div>
                    <div class="blog-stat-card">
                        <div class="blog-stat-icon"><i class="fas fa-clock" style="color: #e74c3c;"></i></div>
                        <div class="blog-stat-details">
                            <h3>Pending</h3>
                            <p><?php echo $pending_comments; ?></p>
                        </div>
                    </div>
                    <div class="blog-stat-card">
                        <div class="blog-stat-icon"><i class="fas fa-folder"></i></div>
                        <div class="blog-stat-details">
                            <h3>Categories</h3>
                            <p><?php echo $total_categories_blog; ?></p>
                        </div>
                    </div>
                    <div class="blog-stat-card">
                        <div class="blog-stat-icon"><i class="fas fa-tags"></i></div>
                        <div class="blog-stat-details">
                            <h3>Tags</h3>
                            <p><?php echo $total_tags; ?></p>
                        </div>
                    </div>
                </div>
                
                <!-- Recent Blog Posts -->
                <?php if ($recent_blog_posts && mysqli_num_rows($recent_blog_posts) > 0): ?>
                <h4 style="margin: 20px 0 15px; color: #2c3e50;">Recent Blog Posts</h4>
                <div class="blog-grid">
                    <?php while($post = mysqli_fetch_assoc($recent_blog_posts)): ?>
                        <div class="blog-card">
                            <div class="blog-card-title"><?php echo htmlspecialchars($post['title']); ?></div>
                            <div class="blog-card-meta">
                                <span><i class="fas fa-user"></i> <?php echo $post['author'] ?: 'Admin'; ?></span>
                                <span><i class="fas fa-eye"></i> <?php echo number_format($post['views']); ?></span>
                            </div>
                            <div class="blog-card-footer">
                                <span class="blog-status <?php echo $post['status']; ?>">
                                    <?php echo ucfirst($post['status']); ?>
                                </span>
                                <span><i class="far fa-calendar"></i> <?php echo date('M d, Y', strtotime($post['created_at'])); ?></span>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
                <?php endif; ?>
                
                <!-- Recent Comments -->
                <?php if ($recent_comments && mysqli_num_rows($recent_comments) > 0): ?>
                <h4 style="margin: 20px 0 15px; color: #2c3e50;">Pending Comments</h4>
                <?php while($comment = mysqli_fetch_assoc($recent_comments)): ?>
                    <div class="comment-item">
                        <div class="comment-author">
                            <?php echo htmlspecialchars($comment['name'] ?: 'Guest'); ?>
                            <small style="color: #95a5a6;"> on <?php echo htmlspecialchars(substr($comment['post_title'], 0, 30)); ?>...</small>
                        </div>
                        <div class="comment-preview">
                            <?php echo htmlspecialchars(substr($comment['comment'], 0, 100)); ?>...
                        </div>
                        <div class="comment-meta">
                            <span><i class="far fa-clock"></i> <?php echo timeAgo($comment['created_at']); ?></span>
                            <a href="blog-comments.php?post_id=<?php echo $comment['post_id']; ?>" class="btn-small" style="float: right; padding: 3px 10px;">
                                Moderate
                            </a>
                        </div>
                    </div>
                <?php endwhile; ?>
                <?php endif; ?>
            </div>
            <?php endif; ?>
            
            <!-- Recent Orders -->
            <div class="recent-orders">
                <div class="section-header">
                    <h3><i class="fas fa-history"></i> Recent Orders</h3>
                    <a href="manage_orders.php" class="view-all">View All <i class="fas fa-arrow-right"></i></a>
                </div>
                
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Order #</th>
                            <th>Customer</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(mysqli_num_rows($recent_orders) > 0): ?>
                            <?php while($order = mysqli_fetch_assoc($recent_orders)): ?>
                            <tr>
                                <td><strong><?php echo $order['order_number']; ?></strong></td>
                                <td><?php echo htmlspecialchars($order['username']); ?></td>
                                <td>NPR <?php echo number_format($order['total_amount']); ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo $order['status']; ?>">
                                        <?php echo ucfirst($order['status']); ?>
                                    </span>
                                </td>
                                <td><?php echo date('M d, Y', strtotime($order['order_date'])); ?></td>
                                <td>
                                    <a href="view_order.php?id=<?php echo $order['id']; ?>" class="btn-small">
                                        <i class="fas fa-eye"></i> View
                                    </a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" style="text-align: center; padding: 30px;">
                                    <i class="fas fa-box-open" style="font-size: 2rem; color: #bdc3c7;"></i>
                                    <p style="margin-top: 10px; color: #7f8c8d;">No orders found</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Charts Row -->
            <div class="charts-row">
                <!-- Top Selling Products -->
                <div class="chart-card">
                    <h3><i class="fas fa-chart-line"></i> Top Selling Products</h3>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Sold</th>
                                <th>Revenue</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(mysqli_num_rows($top_products) > 0): ?>
                                <?php while($product = mysqli_fetch_assoc($top_products)): ?>
                                <tr>
                                    <td>
                                        <div class="product-info">
                                            <img src="../assets/images/products/<?php echo $product['image'] ?: 'default-product.jpg'; ?>" 
                                                 alt="<?php echo $product['name']; ?>">
                                            <span><?php echo htmlspecialchars($product['name']); ?></span>
                                        </div>
                                    </td>
                                    <td><strong><?php echo $product['total_sold']; ?></strong></td>
                                    <td>NPR <?php echo number_format($product['revenue']); ?></td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="3" style="text-align: center; padding: 20px;">
                                        No sales data available
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Recent Users -->
                <div class="chart-card">
                    <h3><i class="fas fa-user-plus"></i> New Users</h3>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Username</th>
                                <th>Email</th>
                                <th>Joined</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(mysqli_num_rows($recent_users) > 0): ?>
                                <?php while($user = mysqli_fetch_assoc($recent_users)): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($user['username']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($user['email']); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="3" style="text-align: center; padding: 20px;">
                                        No new users
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <!-- Quick Actions -->
            <div class="quick-actions">
                <a href="manage_products.php?action=add" class="quick-action-btn">
                    <i class="fas fa-plus-circle"></i> Add New Product
                </a>
                <a href="categories.php" class="quick-action-btn blue">
                    <i class="fas fa-tags"></i> Manage Categories
                </a>
                <a href="coupons.php" class="quick-action-btn green">
                    <i class="fas fa-ticket-alt"></i> Create Coupon
                </a>
                <a href="offers.php" class="quick-action-btn purple">
                    <i class="fas fa-gift"></i> Create Offer
                </a>
                <a href="blog-post-edit.php" class="quick-action-btn" style="background: #9b59b6;">
                    <i class="fas fa-blog"></i> Write Blog Post
                </a>
                <a href="reports.php" class="quick-action-btn red">
                    <i class="fas fa-file-pdf"></i> Generate Report
                </a>
            </div>
        </main>
    </div>
</body>
</html>