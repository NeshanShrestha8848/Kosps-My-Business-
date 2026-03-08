<?php
require_once '../includes/config.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit();
}

$message = '';
$error = '';

// Date range filter
$date_from = isset($_GET['date_from']) ? sanitize($_GET['date_from']) : date('Y-m-01');
$date_to = isset($_GET['date_to']) ? sanitize($_GET['date_to']) : date('Y-m-d');
$report_type = isset($_GET['type']) ? sanitize($_GET['type']) : 'sales';

// Sales Report
if ($report_type == 'sales') {
    // Daily sales for the period
    $daily_sales_query = "SELECT 
                          DATE(order_date) as sale_date,
                          COUNT(*) as order_count,
                          SUM(total_amount) as total_sales,
                          AVG(total_amount) as average_order,
                          SUM(CASE WHEN status = 'completed' THEN total_amount ELSE 0 END) as completed_sales
                          FROM orders 
                          WHERE DATE(order_date) BETWEEN '$date_from' AND '$date_to'
                          GROUP BY DATE(order_date)
                          ORDER BY sale_date DESC";
    $daily_sales = mysqli_query($conn, $daily_sales_query);
    
    // Summary stats
    $summary_query = "SELECT 
                     COUNT(*) as total_orders,
                     SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_orders,
                     SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_orders,
                     SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled_orders,
                     SUM(total_amount) as gross_sales,
                     SUM(CASE WHEN status = 'completed' THEN total_amount ELSE 0 END) as net_sales,
                     AVG(total_amount) as avg_order_value
                     FROM orders 
                     WHERE DATE(order_date) BETWEEN '$date_from' AND '$date_to'";
    $summary_result = mysqli_query($conn, $summary_query);
    $summary = mysqli_fetch_assoc($summary_result);
}

// Products Report
if ($report_type == 'products') {
    // Top selling products
    $top_products_query = "SELECT 
                          p.id,
                          p.name,
                          p.price,
                          p.stock,
                          COUNT(oi.id) as order_count,
                          SUM(oi.quantity) as total_quantity,
                          SUM(oi.price * oi.quantity) as total_revenue
                          FROM products p
                          LEFT JOIN order_items oi ON p.id = oi.product_id
                          LEFT JOIN orders o ON oi.order_id = o.id AND DATE(o.order_date) BETWEEN '$date_from' AND '$date_to'
                          GROUP BY p.id
                          ORDER BY total_quantity DESC
                          LIMIT 20";
    $top_products = mysqli_query($conn, $top_products_query);
    
    // Category performance
    $category_query = "SELECT 
                      p.category,
                      COUNT(DISTINCT p.id) as product_count,
                      COUNT(oi.id) as order_count,
                      SUM(oi.quantity) as units_sold,
                      SUM(oi.price * oi.quantity) as revenue
                      FROM products p
                      LEFT JOIN order_items oi ON p.id = oi.product_id
                      LEFT JOIN orders o ON oi.order_id = o.id AND DATE(o.order_date) BETWEEN '$date_from' AND '$date_to'
                      WHERE p.category IS NOT NULL AND p.category != ''
                      GROUP BY p.category
                      ORDER BY revenue DESC";
    $category_performance = mysqli_query($conn, $category_query);
    
    // Stock status
    $stock_query = "SELECT 
                   COUNT(*) as total_products,
                   SUM(CASE WHEN stock = 0 THEN 1 ELSE 0 END) as out_of_stock,
                   SUM(CASE WHEN stock > 0 AND stock < 5 THEN 1 ELSE 0 END) as low_stock,
                   SUM(CASE WHEN stock >= 5 THEN 1 ELSE 0 END) as in_stock,
                   SUM(stock) as total_units,
                   SUM(price * stock) as inventory_value
                   FROM products";
    $stock_result = mysqli_query($conn, $stock_query);
    $stock_stats = mysqli_fetch_assoc($stock_result);
}

// Customers Report
if ($report_type == 'customers') {
    // Top customers
    $top_customers_query = "SELECT 
                           u.id,
                           u.username,
                           u.email,
                           u.phone,
                           COUNT(o.id) as order_count,
                           SUM(o.total_amount) as total_spent,
                           AVG(o.total_amount) as avg_order,
                           MAX(o.order_date) as last_order
                           FROM users u
                           LEFT JOIN orders o ON u.id = o.user_id AND DATE(o.order_date) BETWEEN '$date_from' AND '$date_to'
                           WHERE u.role = 'user'
                           GROUP BY u.id
                           HAVING order_count > 0
                           ORDER BY total_spent DESC
                           LIMIT 20";
    $top_customers = mysqli_query($conn, $top_customers_query);
    
    // New customers
    $new_customers_query = "SELECT 
                           COUNT(*) as new_customers,
                           SUM(CASE WHEN created_at >= '$date_from' AND created_at <= '$date_to 23:59:59' THEN 1 ELSE 0 END) as new_in_period
                           FROM users 
                           WHERE role = 'user'";
    $new_customers_result = mysqli_query($conn, $new_customers_query);
    $new_customers = mysqli_fetch_assoc($new_customers_result);
    
    // Customer retention
    $retention_query = "SELECT 
                       COUNT(DISTINCT user_id) as active_customers,
                       COUNT(DISTINCT CASE WHEN order_count = 1 THEN user_id END) as one_time,
                       COUNT(DISTINCT CASE WHEN order_count >= 2 THEN user_id END) as repeat_customers
                       FROM (
                           SELECT user_id, COUNT(*) as order_count
                           FROM orders
                           WHERE DATE(order_date) BETWEEN '$date_from' AND '$date_to'
                           GROUP BY user_id
                       ) as customer_orders";
    $retention_result = mysqli_query($conn, $retention_query);
    $retention = mysqli_fetch_assoc($retention_result);
}

// Function to export CSV
if (isset($_GET['export'])) {
    $filename = $report_type . '_report_' . date('Y-m-d') . '.csv';
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    $output = fopen('php://output', 'w');
    
    if ($report_type == 'sales') {
        fputcsv($output, ['Date', 'Orders', 'Gross Sales', 'Completed Sales', 'Average Order']);
        $data = mysqli_query($conn, $daily_sales_query);
        while ($row = mysqli_fetch_assoc($data)) {
            fputcsv($output, [
                $row['sale_date'],
                $row['order_count'],
                $row['total_sales'],
                $row['completed_sales'],
                $row['average_order']
            ]);
        }
    }
    // Add other export types as needed
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - Admin Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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

        .btn-success {
            background: #27ae60;
            color: white;
        }

        .btn-success:hover {
            background: #229954;
        }

        /* Report Controls */
        .report-controls {
            background: white;
            padding: 25px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.05);
        }

        .report-tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            border-bottom: 2px solid #ecf0f1;
            padding-bottom: 15px;
        }

        .report-tab {
            padding: 10px 20px;
            border: none;
            background: none;
            cursor: pointer;
            font-size: 1rem;
            font-weight: 600;
            color: #7f8c8d;
            border-radius: 30px;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .report-tab:hover {
            color: #c9a96b;
            background: #f8f4ed;
        }

        .report-tab.active {
            background: #c9a96b;
            color: white;
        }

        .date-filter {
            display: flex;
            gap: 15px;
            align-items: flex-end;
            flex-wrap: wrap;
        }

        .date-group {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }

        .date-group label {
            font-size: 0.85rem;
            font-weight: 600;
            color: #7f8c8d;
        }

        .date-group input {
            padding: 10px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 0.95rem;
        }

        .date-group input:focus {
            outline: none;
            border-color: #c9a96b;
        }

        /* Summary Cards */
        .summary-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .summary-card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            border: 1px solid rgba(201, 169, 107, 0.1);
        }

        .summary-card h3 {
            font-size: 0.9rem;
            color: #7f8c8d;
            margin-bottom: 10px;
        }

        .summary-value {
            font-size: 2rem;
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 5px;
        }

        .summary-label {
            font-size: 0.85rem;
            color: #95a5a6;
        }

        /* Chart Container */
        .chart-container {
            background: white;
            padding: 25px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.05);
        }

        .chart-wrapper {
            height: 400px;
            margin-top: 20px;
        }

        /* Data Tables */
        .data-section {
            background: white;
            padding: 25px;
            border-radius: 15px;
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

        .text-right {
            text-align: right;
        }

        .text-success {
            color: #27ae60;
        }

        .text-danger {
            color: #e74c3c;
        }

        .text-warning {
            color: #f39c12;
        }

        .progress-bar {
            width: 100%;
            height: 8px;
            background: #ecf0f1;
            border-radius: 4px;
            overflow: hidden;
        }

        .progress-fill {
            height: 100%;
            background: #c9a96b;
            border-radius: 4px;
        }

        @media (max-width: 768px) {
            .admin-sidebar {
                width: 0;
                display: none;
            }
            
            .admin-content {
                margin-left: 0;
            }
            
            .date-filter {
                flex-direction: column;
                align-items: stretch;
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
                <li><a href="reports.php" class="active"><i class="fas fa-chart-bar"></i> Reports</a></li>
                <li><a href="settings.php"><i class="fas fa-cog"></i> Settings</a></li>
                <li><a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </nav>
        
        <main class="admin-content">
            <header class="admin-header">
                <h2><i class="fas fa-chart-bar"></i> Reports & Analytics</h2>
                <div class="header-actions">
                    <a href="?export=1&type=<?php echo $report_type; ?>&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>" 
                       class="btn btn-success">
                        <i class="fas fa-download"></i> Export CSV
                    </a>
                </div>
            </header>
            
            <!-- Report Controls -->
            <div class="report-controls">
                <div class="report-tabs">
                    <a href="?type=sales&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>" 
                       class="report-tab <?php echo $report_type == 'sales' ? 'active' : ''; ?>">
                        <i class="fas fa-chart-line"></i> Sales Report
                    </a>
                    <a href="?type=products&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>" 
                       class="report-tab <?php echo $report_type == 'products' ? 'active' : ''; ?>">
                        <i class="fas fa-chair"></i> Products Report
                    </a>
                    <a href="?type=customers&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>" 
                       class="report-tab <?php echo $report_type == 'customers' ? 'active' : ''; ?>">
                        <i class="fas fa-users"></i> Customers Report
                    </a>
                </div>
                
                <form method="GET" class="date-filter">
                    <input type="hidden" name="type" value="<?php echo $report_type; ?>">
                    <div class="date-group">
                        <label>From Date</label>
                        <input type="date" name="date_from" value="<?php echo $date_from; ?>" required>
                    </div>
                    <div class="date-group">
                        <label>To Date</label>
                        <input type="date" name="date_to" value="<?php echo $date_to; ?>" required>
                    </div>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-filter"></i> Apply
                    </button>
                </form>
            </div>
            
            <?php if($report_type == 'sales'): ?>
                <!-- Sales Summary -->
                <div class="summary-grid">
                    <div class="summary-card">
                        <h3>Total Orders</h3>
                        <div class="summary-value"><?php echo $summary['total_orders'] ?: 0; ?></div>
                        <div class="summary-label">
                            <?php echo $summary['completed_orders'] ?: 0; ?> completed
                        </div>
                    </div>
                    <div class="summary-card">
                        <h3>Gross Sales</h3>
                        <div class="summary-value">NPR <?php echo number_format($summary['gross_sales'] ?: 0); ?></div>
                        <div class="summary-label">before cancellations</div>
                    </div>
                    <div class="summary-card">
                        <h3>Net Sales</h3>
                        <div class="summary-value text-success">NPR <?php echo number_format($summary['net_sales'] ?: 0); ?></div>
                        <div class="summary-label">completed orders only</div>
                    </div>
                    <div class="summary-card">
                        <h3>Average Order</h3>
                        <div class="summary-value">NPR <?php echo number_format($summary['avg_order_value'] ?: 0); ?></div>
                        <div class="summary-label">per order</div>
                    </div>
                </div>
                
                <!-- Sales Chart -->
                <div class="chart-container">
                    <h3><i class="fas fa-chart-line"></i> Daily Sales Trend</h3>
                    <div class="chart-wrapper">
                        <canvas id="salesChart"></canvas>
                    </div>
                </div>
                
                <!-- Daily Sales Table -->
                <div class="data-section">
                    <div class="section-header">
                        <h3><i class="fas fa-calendar-alt"></i> Daily Sales Breakdown</h3>
                    </div>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th class="text-right">Orders</th>
                                <th class="text-right">Gross Sales</th>
                                <th class="text-right">Completed Sales</th>
                                <th class="text-right">Average Order</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if($daily_sales && mysqli_num_rows($daily_sales) > 0): ?>
                                <?php while($day = mysqli_fetch_assoc($daily_sales)): ?>
                                    <tr>
                                        <td><?php echo date('M d, Y', strtotime($day['sale_date'])); ?></td>
                                        <td class="text-right"><?php echo $day['order_count']; ?></td>
                                        <td class="text-right">NPR <?php echo number_format($day['total_sales']); ?></td>
                                        <td class="text-right text-success">NPR <?php echo number_format($day['completed_sales']); ?></td>
                                        <td class="text-right">NPR <?php echo number_format($day['average_order']); ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" style="text-align: center; padding: 30px;">
                                        No sales data for selected period
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
            
            <?php if($report_type == 'products'): ?>
                <!-- Stock Summary -->
                <div class="summary-grid">
                    <div class="summary-card">
                        <h3>Total Products</h3>
                        <div class="summary-value"><?php echo $stock_stats['total_products']; ?></div>
                        <div class="summary-label">in catalog</div>
                    </div>
                    <div class="summary-card">
                        <h3>Total Units</h3>
                        <div class="summary-value"><?php echo $stock_stats['total_units']; ?></div>
                        <div class="summary-label">in stock</div>
                    </div>
                    <div class="summary-card">
                        <h3>Inventory Value</h3>
                        <div class="summary-value">NPR <?php echo number_format($stock_stats['inventory_value'] ?: 0); ?></div>
                        <div class="summary-label">total value</div>
                    </div>
                    <div class="summary-card">
                        <h3>Stock Status</h3>
                        <div class="summary-value">
                            <span class="text-success"><?php echo $stock_stats['in_stock']; ?></span> / 
                            <span class="text-warning"><?php echo $stock_stats['low_stock']; ?></span> / 
                            <span class="text-danger"><?php echo $stock_stats['out_of_stock']; ?></span>
                        </div>
                        <div class="summary-label">in / low / out</div>
                    </div>
                </div>
                
                <!-- Top Products -->
                <div class="data-section">
                    <div class="section-header">
                        <h3><i class="fas fa-star"></i> Top Selling Products</h3>
                    </div>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th class="text-right">Orders</th>
                                <th class="text-right">Units Sold</th>
                                <th class="text-right">Revenue</th>
                                <th>Stock Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if($top_products && mysqli_num_rows($top_products) > 0): ?>
                                <?php while($product = mysqli_fetch_assoc($top_products)): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo htmlspecialchars($product['name']); ?></strong>
                                            <br><small>Price: NPR <?php echo number_format($product['price']); ?></small>
                                        </td>
                                        <td class="text-right"><?php echo $product['order_count'] ?: 0; ?></td>
                                        <td class="text-right"><?php echo $product['total_quantity'] ?: 0; ?></td>
                                        <td class="text-right">NPR <?php echo number_format($product['total_revenue'] ?: 0); ?></td>
                                        <td>
                                            <?php 
                                            if ($product['stock'] <= 0) {
                                                echo '<span class="text-danger">Out of Stock</span>';
                                            } elseif ($product['stock'] < 5) {
                                                echo '<span class="text-warning">Low Stock (' . $product['stock'] . ')</span>';
                                            } else {
                                                echo '<span class="text-success">In Stock (' . $product['stock'] . ')</span>';
                                            }
                                            ?>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Category Performance -->
                <div class="data-section">
                    <div class="section-header">
                        <h3><i class="fas fa-folder"></i> Category Performance</h3>
                    </div>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Category</th>
                                <th class="text-right">Products</th>
                                <th class="text-right">Orders</th>
                                <th class="text-right">Units Sold</th>
                                <th class="text-right">Revenue</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if($category_performance && mysqli_num_rows($category_performance) > 0): ?>
                                <?php while($cat = mysqli_fetch_assoc($category_performance)): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($cat['category']); ?></td>
                                        <td class="text-right"><?php echo $cat['product_count']; ?></td>
                                        <td class="text-right"><?php echo $cat['order_count'] ?: 0; ?></td>
                                        <td class="text-right"><?php echo $cat['units_sold'] ?: 0; ?></td>
                                        <td class="text-right">NPR <?php echo number_format($cat['revenue'] ?: 0); ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
            
            <?php if($report_type == 'customers'): ?>
                <!-- Customer Summary -->
                <div class="summary-grid">
                    <div class="summary-card">
                        <h3>New Customers</h3>
                        <div class="summary-value"><?php echo $new_customers['new_in_period']; ?></div>
                        <div class="summary-label">in selected period</div>
                    </div>
                    <div class="summary-card">
                        <h3>Active Customers</h3>
                        <div class="summary-value"><?php echo $retention['active_customers'] ?: 0; ?></div>
                        <div class="summary-label">placed orders</div>
                    </div>
                    <div class="summary-card">
                        <h3>Repeat Customers</h3>
                        <div class="summary-value"><?php echo $retention['repeat_customers'] ?: 0; ?></div>
                        <div class="summary-label">multiple orders</div>
                    </div>
                    <div class="summary-card">
                        <h3>Retention Rate</h3>
                        <div class="summary-value">
                            <?php 
                            $rate = $retention['active_customers'] > 0 
                                ? round(($retention['repeat_customers'] / $retention['active_customers']) * 100, 1)
                                : 0;
                            echo $rate . '%';
                            ?>
                        </div>
                        <div class="summary-label">repeat customers</div>
                    </div>
                </div>
                
                <!-- Top Customers -->
                <div class="data-section">
                    <div class="section-header">
                        <h3><i class="fas fa-crown"></i> Top Customers</h3>
                    </div>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Customer</th>
                                <th>Contact</th>
                                <th class="text-right">Orders</th>
                                <th class="text-right">Total Spent</th>
                                <th class="text-right">Avg Order</th>
                                <th>Last Order</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if($top_customers && mysqli_num_rows($top_customers) > 0): ?>
                                <?php while($customer = mysqli_fetch_assoc($top_customers)): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo htmlspecialchars($customer['username']); ?></strong>
                                            <br><small><?php echo htmlspecialchars($customer['email']); ?></small>
                                        </td>
                                        <td><?php echo $customer['phone'] ?: 'N/A'; ?></td>
                                        <td class="text-right"><?php echo $customer['order_count']; ?></td>
                                        <td class="text-right">NPR <?php echo number_format($customer['total_spent']); ?></td>
                                        <td class="text-right">NPR <?php echo number_format($customer['avg_order']); ?></td>
                                        <td><?php echo $customer['last_order'] ? date('M d, Y', strtotime($customer['last_order'])) : 'N/A'; ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </main>
    </div>

    <?php if($report_type == 'sales' && $daily_sales && mysqli_num_rows($daily_sales) > 0): ?>
    <script>
        // Prepare chart data
        const dates = [];
        const sales = [];
        const orders = [];
        
        <?php 
        mysqli_data_seek($daily_sales, 0);
        while($day = mysqli_fetch_assoc($daily_sales)): 
        ?>
            dates.unshift('<?php echo date('M d', strtotime($day['sale_date'])); ?>');
            sales.unshift(<?php echo $day['total_sales']; ?>);
            orders.unshift(<?php echo $day['order_count']; ?>);
        <?php endwhile; ?>
        
        // Create chart
        const ctx = document.getElementById('salesChart').getContext('2d');
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: dates,
                datasets: [{
                    label: 'Sales (NPR)',
                    data: sales,
                    borderColor: '#c9a96b',
                    backgroundColor: 'rgba(201, 169, 107, 0.1)',
                    borderWidth: 2,
                    fill: true,
                    yAxisID: 'y-sales'
                }, {
                    label: 'Orders',
                    data: orders,
                    borderColor: '#3498db',
                    backgroundColor: 'rgba(52, 152, 219, 0.1)',
                    borderWidth: 2,
                    fill: true,
                    yAxisID: 'y-orders'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    mode: 'index',
                    intersect: false,
                },
                plugins: {
                    legend: {
                        position: 'top',
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                let label = context.dataset.label || '';
                                if (label) {
                                    label += ': ';
                                }
                                if (context.dataset.label.includes('Sales')) {
                                    label += 'NPR ' + context.parsed.y.toLocaleString();
                                } else {
                                    label += context.parsed.y;
                                }
                                return label;
                            }
                        }
                    }
                },
                scales: {
                    'y-sales': {
                        type: 'linear',
                        display: true,
                        position: 'left',
                        title: {
                            display: true,
                            text: 'Sales (NPR)'
                        },
                        ticks: {
                            callback: function(value) {
                                return 'NPR ' + value.toLocaleString();
                            }
                        }
                    },
                    'y-orders': {
                        type: 'linear',
                        display: true,
                        position: 'right',
                        title: {
                            display: true,
                            text: 'Number of Orders'
                        },
                        grid: {
                            drawOnChartArea: false
                        },
                        ticks: {
                            stepSize: 1
                        }
                    }
                }
            }
        });
    </script>
    <?php endif; ?>
    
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