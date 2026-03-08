<?php
require_once '../includes/config.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit();
}

$message = '';
$error = '';

// Handle add coupon
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_coupon'])) {
    $code = strtoupper(sanitize($_POST['code']));
    $description = sanitize($_POST['description']);
    $discount_type = sanitize($_POST['discount_type']);
    $discount_value = (float)$_POST['discount_value'];
    $min_order = (float)$_POST['min_order'];
    $max_discount = !empty($_POST['max_discount']) ? (float)$_POST['max_discount'] : 'NULL';
    $usage_limit = !empty($_POST['usage_limit']) ? (int)$_POST['usage_limit'] : 'NULL';
    $usage_per_user = (int)$_POST['usage_per_user'];
    $applies_to = sanitize($_POST['applies_to']);
    $applies_to_id = !empty($_POST['applies_to_id']) ? (int)$_POST['applies_to_id'] : 'NULL';
    $start_date = sanitize($_POST['start_date']);
    $end_date = sanitize($_POST['end_date']);
    $status = sanitize($_POST['status']);
    
    $query = "INSERT INTO coupons (code, description, discount_type, discount_value, 
              min_order_amount, max_discount_amount, usage_limit, usage_per_user, 
              applies_to, applies_to_id, start_date, end_date, status) 
              VALUES ('$code', '$description', '$discount_type', $discount_value, 
              $min_order, $max_discount, $usage_limit, $usage_per_user, 
              '$applies_to', $applies_to_id, '$start_date', '$end_date', '$status')";
    
    if (mysqli_query($conn, $query)) {
        $message = "Coupon added successfully!";
    } else {
        $error = "Error adding coupon: " . mysqli_error($conn);
    }
}

// Handle edit coupon
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    $edit_query = "SELECT * FROM coupons WHERE id = $edit_id";
    $edit_result = mysqli_query($conn, $edit_query);
    $edit_coupon = mysqli_fetch_assoc($edit_result);
}

// Handle update coupon
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_coupon'])) {
    $id = (int)$_POST['id'];
    $code = strtoupper(sanitize($_POST['code']));
    $description = sanitize($_POST['description']);
    $discount_type = sanitize($_POST['discount_type']);
    $discount_value = (float)$_POST['discount_value'];
    $min_order = (float)$_POST['min_order'];
    $max_discount = !empty($_POST['max_discount']) ? (float)$_POST['max_discount'] : 'NULL';
    $usage_limit = !empty($_POST['usage_limit']) ? (int)$_POST['usage_limit'] : 'NULL';
    $usage_per_user = (int)$_POST['usage_per_user'];
    $applies_to = sanitize($_POST['applies_to']);
    $applies_to_id = !empty($_POST['applies_to_id']) ? (int)$_POST['applies_to_id'] : 'NULL';
    $start_date = sanitize($_POST['start_date']);
    $end_date = sanitize($_POST['end_date']);
    $status = sanitize($_POST['status']);
    
    $query = "UPDATE coupons SET 
              code = '$code',
              description = '$description',
              discount_type = '$discount_type',
              discount_value = $discount_value,
              min_order_amount = $min_order,
              max_discount_amount = $max_discount,
              usage_limit = $usage_limit,
              usage_per_user = $usage_per_user,
              applies_to = '$applies_to',
              applies_to_id = $applies_to_id,
              start_date = '$start_date',
              end_date = '$end_date',
              status = '$status'
              WHERE id = $id";
    
    if (mysqli_query($conn, $query)) {
        $message = "Coupon updated successfully!";
    } else {
        $error = "Error updating coupon: " . mysqli_error($conn);
    }
}

// Handle delete
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    
    // First delete coupon usage records
    mysqli_query($conn, "DELETE FROM coupon_usage WHERE coupon_id = $id");
    
    // Then delete coupon
    $delete_query = "DELETE FROM coupons WHERE id = $id";
    
    if (mysqli_query($conn, $delete_query)) {
        $message = "Coupon deleted successfully!";
    } else {
        $error = "Error deleting coupon: " . mysqli_error($conn);
    }
}

// Get all coupons
$coupons_query = "SELECT * FROM coupons ORDER BY created_at DESC";
$coupons_result = mysqli_query($conn, $coupons_query);

// Get categories for dropdown - FIXED: removed 'status' column
$categories_query = "SELECT id, name FROM categories ORDER BY name";
$categories_result = mysqli_query($conn, $categories_query);

// Get products for dropdown
$products_query = "SELECT id, name FROM products ORDER BY name";
$products_result = mysqli_query($conn, $products_query);

// Get all coupons with usage count
$coupons_list_query = "SELECT c.*, 
                      (SELECT COUNT(*) FROM coupon_usage WHERE coupon_id = c.id) as used_count
                      FROM coupons c 
                      ORDER BY c.created_at DESC";
$coupons_list_result = mysqli_query($conn, $coupons_list_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Coupons - Admin Dashboard</title>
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

        .btn-add {
            padding: 12px 25px;
            background: #27ae60;
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            margin-bottom: 20px;
            font-size: 1rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
        }

        .btn-add:hover {
            background: #229954;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(39, 174, 96, 0.3);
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

        /* Form Popup */
        .form-popup {
            background: white;
            padding: 25px;
            border-radius: 12px;
            margin-bottom: 30px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            border: 1px solid rgba(201, 169, 107, 0.2);
            animation: fadeIn 0.3s ease;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .admin-form {
            max-width: 900px;
            margin: 0 auto;
        }

        .admin-form h3 {
            color: #2c3e50;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid #ecf0f1;
            font-size: 1.3rem;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #2c3e50;
            font-weight: 500;
            font-size: 0.95rem;
        }

        .form-group label i {
            color: #c9a96b;
            margin-right: 5px;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 0.95rem;
            transition: all 0.3s;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #c9a96b;
            box-shadow: 0 0 0 3px rgba(201, 169, 107, 0.1);
        }

        .form-group small {
            display: block;
            margin-top: 5px;
            color: #7f8c8d;
            font-size: 0.8rem;
        }

        .form-actions {
            display: flex;
            gap: 15px;
            margin-top: 25px;
            padding-top: 20px;
            border-top: 2px solid #ecf0f1;
        }

        .btn-save {
            padding: 12px 30px;
            background: #27ae60;
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 1rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
            flex: 1;
        }

        .btn-save:hover {
            background: #229954;
            transform: translateY(-2px);
        }

        .btn-cancel {
            padding: 12px 30px;
            background: #e74c3c;
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 1rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
        }

        .btn-cancel:hover {
            background: #c0392b;
            transform: translateY(-2px);
        }

        /* Coupons Table */
        .coupons-list {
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

        .coupon-code {
            font-weight: 700;
            color: #c9a96b;
            background: #f8f4ed;
            padding: 5px 10px;
            border-radius: 5px;
            display: inline-block;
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

        .valid-badge {
            padding: 3px 8px;
            border-radius: 3px;
            font-size: 0.75rem;
            font-weight: 600;
            margin-left: 5px;
        }

        .valid-yes {
            background: #d4edda;
            color: #155724;
        }

        .valid-no {
            background: #f8d7da;
            color: #721c24;
        }

        .btn-edit {
            padding: 6px 12px;
            background: #3498db;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            font-size: 0.85rem;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            margin-right: 5px;
            transition: all 0.3s;
        }

        .btn-edit:hover {
            background: #2980b9;
            transform: translateY(-2px);
        }

        .btn-delete {
            padding: 6px 12px;
            background: #e74c3c;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            font-size: 0.85rem;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: all 0.3s;
        }

        .btn-delete:hover {
            background: #c0392b;
            transform: translateY(-2px);
        }

        .usage-bar {
            width: 100%;
            height: 5px;
            background: #ecf0f1;
            border-radius: 5px;
            margin-top: 5px;
            overflow: hidden;
        }

        .usage-fill {
            height: 100%;
            background: #c9a96b;
            border-radius: 5px;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .admin-sidebar {
                width: 0;
                display: none;
            }
            
            .admin-content {
                margin-left: 0;
            }
            
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .form-actions {
                flex-direction: column;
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
                <!-- <li><a href="categories.php"><i class="fas fa-tags"></i> Categories</a></li> -->
                <li><a href="coupons.php" class="active"><i class="fas fa-ticket-alt"></i> Coupons</a></li>
                <li><a href="offers.php"><i class="fas fa-gift"></i> Offers</a></li>
                <li><a href="manage_users.php"><i class="fas fa-users"></i> Manage Users</a></li>
                <li><a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </nav>
        
        <main class="admin-content">
            <header class="admin-header">
                <h2><i class="fas fa-ticket-alt"></i> Manage Coupons & Discounts</h2>
                <div class="header-actions">
                    <button onclick="showAddForm()" class="btn btn-primary">
                        <a href="add_coupon.php" style="color: white; text-decoration: none;">
                        <i class="fas fa-plus"></i> Add New Coupon
                    </button>
                </div>
            </header>
            
            <?php if($message): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>
            
            <?php if($error): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <!-- Add/Edit Coupon Form -->
            <div id="couponForm" class="form-popup" style="display: <?php echo isset($edit_coupon) ? 'block' : 'none'; ?>;">
                <form method="POST" action="" class="admin-form">
                    <h3><i class="fas fa-<?php echo isset($edit_coupon) ? 'edit' : 'plus'; ?>"></i> 
                        <?php echo isset($edit_coupon) ? 'Edit Coupon' : 'Create New Coupon'; ?>
                    </h3>
                    
                    <?php if(isset($edit_coupon)): ?>
                        <input type="hidden" name="id" value="<?php echo $edit_coupon['id']; ?>">
                    <?php endif; ?>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-tag"></i> Coupon Code *</label>
                            <input type="text" name="code" required 
                                   value="<?php echo isset($edit_coupon) ? $edit_coupon['code'] : ''; ?>"
                                   placeholder="e.g., SUMMER20" style="text-transform: uppercase;">
                            <small>Unique code customers will enter</small>
                        </div>
                        
                        <div class="form-group">
                            <label><i class="fas fa-percent"></i> Discount Type</label>
                            <select name="discount_type" onchange="toggleMaxDiscountField()">
                                <option value="percentage" <?php echo (isset($edit_coupon) && $edit_coupon['discount_type'] == 'percentage') ? 'selected' : ''; ?>>Percentage (%)</option>
                                <option value="fixed" <?php echo (isset($edit_coupon) && $edit_coupon['discount_type'] == 'fixed') ? 'selected' : ''; ?>>Fixed Amount (NPR)</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-calculator"></i> Discount Value *</label>
                            <input type="number" name="discount_value" 
                                   value="<?php echo isset($edit_coupon) ? $edit_coupon['discount_value'] : ''; ?>"
                                   step="0.01" min="0" required>
                        </div>
                        
                        <div class="form-group" id="max_discount_field" style="display: <?php echo (isset($edit_coupon) && $edit_coupon['discount_type'] == 'percentage') ? 'block' : 'none'; ?>;">
                            <label><i class="fas fa-arrow-up"></i> Maximum Discount (NPR)</label>
                            <input type="number" name="max_discount" 
                                   value="<?php echo isset($edit_coupon) ? $edit_coupon['max_discount_amount'] : ''; ?>"
                                   step="0.01" min="0" placeholder="Unlimited">
                            <small>Maximum discount amount for percentage coupons</small>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-align-left"></i> Description</label>
                        <textarea name="description" rows="2" 
                                  placeholder="Brief description of the coupon"><?php echo isset($edit_coupon) ? $edit_coupon['description'] : ''; ?></textarea>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-coins"></i> Minimum Order Amount</label>
                            <input type="number" name="min_order" 
                                   value="<?php echo isset($edit_coupon) ? $edit_coupon['min_order_amount'] : '0'; ?>"
                                   step="0.01" min="0">
                            <small>Minimum cart total to apply coupon (0 = no minimum)</small>
                        </div>
                        
                        <div class="form-group">
                            <label><i class="fas fa-users"></i> Total Usage Limit</label>
                            <input type="number" name="usage_limit" 
                                   value="<?php echo isset($edit_coupon) ? $edit_coupon['usage_limit'] : ''; ?>"
                                   min="0" placeholder="Unlimited">
                            <small>Maximum number of times coupon can be used</small>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-user-check"></i> Usage Per User</label>
                            <input type="number" name="usage_per_user" 
                                   value="<?php echo isset($edit_coupon) ? $edit_coupon['usage_per_user'] : '1'; ?>"
                                   min="1">
                        </div>
                        
                        <div class="form-group">
                            <label><i class="fas fa-filter"></i> Applies To</label>
                            <select name="applies_to" onchange="toggleAppliesTo()">
                                <option value="all" <?php echo (isset($edit_coupon) && $edit_coupon['applies_to'] == 'all') ? 'selected' : ''; ?>>All Products</option>
                                <option value="category" <?php echo (isset($edit_coupon) && $edit_coupon['applies_to'] == 'category') ? 'selected' : ''; ?>>Specific Category</option>
                                <option value="product" <?php echo (isset($edit_coupon) && $edit_coupon['applies_to'] == 'product') ? 'selected' : ''; ?>>Specific Product</option>
                            </select>
                        </div>
                    </div>
                    
                    <div id="category_select" class="form-group" style="display: <?php echo (isset($edit_coupon) && $edit_coupon['applies_to'] == 'category') ? 'block' : 'none'; ?>;">
                        <label><i class="fas fa-folder"></i> Select Category</label>
                        <select name="applies_to_id">
                            <option value="">Select Category</option>
                            <?php 
                            // Reset pointer
                            if (isset($categories_result) && mysqli_num_rows($categories_result) > 0) {
                                mysqli_data_seek($categories_result, 0);
                                while($cat = mysqli_fetch_assoc($categories_result)): 
                                    $selected = (isset($edit_coupon) && $edit_coupon['applies_to_id'] == $cat['id']) ? 'selected' : '';
                            ?>
                                <option value="<?php echo $cat['id']; ?>" <?php echo $selected; ?>><?php echo htmlspecialchars($cat['name']); ?></option>
                            <?php 
                                endwhile;
                            } 
                            ?>
                        </select>
                    </div>
                    
                    <div id="product_select" class="form-group" style="display: <?php echo (isset($edit_coupon) && $edit_coupon['applies_to'] == 'product') ? 'block' : 'none'; ?>;">
                        <label><i class="fas fa-chair"></i> Select Product</label>
                        <select name="applies_to_id">
                            <option value="">Select Product</option>
                            <?php 
                            // Reset pointer
                            if (isset($products_result) && mysqli_num_rows($products_result) > 0) {
                                mysqli_data_seek($products_result, 0);
                                while($product = mysqli_fetch_assoc($products_result)): 
                                    $selected = (isset($edit_coupon) && $edit_coupon['applies_to_id'] == $product['id']) ? 'selected' : '';
                            ?>
                                <option value="<?php echo $product['id']; ?>" <?php echo $selected; ?>><?php echo htmlspecialchars($product['name']); ?></option>
                            <?php 
                                endwhile;
                            } 
                            ?>
                        </select>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-calendar-alt"></i> Start Date *</label>
                            <input type="datetime-local" name="start_date" 
                                   value="<?php echo isset($edit_coupon) ? date('Y-m-d\TH:i', strtotime($edit_coupon['start_date'])) : ''; ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label><i class="fas fa-calendar-check"></i> End Date *</label>
                            <input type="datetime-local" name="end_date" 
                                   value="<?php echo isset($edit_coupon) ? date('Y-m-d\TH:i', strtotime($edit_coupon['end_date'])) : ''; ?>" required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-power-off"></i> Status</label>
                            <select name="status">
                                <option value="active" <?php echo (isset($edit_coupon) && $edit_coupon['status'] == 'active') ? 'selected' : ''; ?>>Active</option>
                                <option value="inactive" <?php echo (isset($edit_coupon) && $edit_coupon['status'] == 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" name="<?php echo isset($edit_coupon) ? 'update_coupon' : 'add_coupon'; ?>" class="btn-save">
                            <i class="fas fa-save"></i> <?php echo isset($edit_coupon) ? 'Update Coupon' : 'Save Coupon'; ?>
                        </button>
                        <button type="button" onclick="hideForm()" class="btn-cancel">
                            <i class="fas fa-times"></i> Cancel
                        </button>
                    </div>
                </form>
            </div>
            
            <!-- Coupons Table -->
            <div class="coupons-list">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Code</th>
                            <th>Type</th>
                            <th>Value</th>
                            <th>Min Order</th>
                            <th>Valid Period</th>
                            <th>Usage</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(isset($coupons_list_result) && mysqli_num_rows($coupons_list_result) > 0): ?>
                            <?php while($coupon = mysqli_fetch_assoc($coupons_list_result)): 
                                $now = date('Y-m-d H:i:s');
                                $is_valid = ($coupon['status'] == 'active' && 
                                            $coupon['start_date'] <= $now && 
                                            $coupon['end_date'] >= $now);
                                $usage_percent = $coupon['usage_limit'] > 0 ? min(100, ($coupon['used_count'] / $coupon['usage_limit']) * 100) : 0;
                            ?>
                                <tr>
                                    <td>
                                        <span class="coupon-code"><?php echo htmlspecialchars($coupon['code']); ?></span>
                                    </td>
                                    <td><?php echo ucfirst($coupon['discount_type']); ?></td>
                                    <td>
                                        <?php if($coupon['discount_type'] == 'percentage'): ?>
                                            <strong><?php echo $coupon['discount_value']; ?>%</strong>
                                            <?php if($coupon['max_discount_amount']): ?>
                                                <br><small>Max: NPR <?php echo number_format($coupon['max_discount_amount']); ?></small>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <strong>NPR <?php echo number_format($coupon['discount_value']); ?></strong>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if($coupon['min_order_amount'] > 0): ?>
                                            NPR <?php echo number_format($coupon['min_order_amount']); ?>
                                        <?php else: ?>
                                            <span style="color: #7f8c8d;">No minimum</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div><?php echo date('M d, Y', strtotime($coupon['start_date'])); ?></div>
                                        <div style="font-size: 0.8rem; color: #7f8c8d;">to</div>
                                        <div><?php echo date('M d, Y', strtotime($coupon['end_date'])); ?></div>
                                        <span class="valid-badge valid-<?php echo $is_valid ? 'yes' : 'no'; ?>">
                                            <?php echo $is_valid ? '✓ Active' : '✗ Expired'; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div><?php echo $coupon['used_count']; ?>/<?php echo $coupon['usage_limit'] ?: '∞'; ?></div>
                                        <?php if($coupon['usage_limit'] > 0): ?>
                                            <div class="usage-bar">
                                                <div class="usage-fill" style="width: <?php echo $usage_percent; ?>%;"></div>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="status-badge status-<?php echo $coupon['status']; ?>">
                                            <?php echo ucfirst($coupon['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="?edit=<?php echo $coupon['id']; ?>" class="btn-edit">
                                            <i class="fas fa-edit"></i> Edit
                                        </a>
                                        <a href="?delete=<?php echo $coupon['id']; ?>" 
                                           class="btn-delete"
                                           onclick="return confirm('Are you sure you want to delete this coupon? This action cannot be undone.')">
                                            <i class="fas fa-trash"></i> Delete
                                        </a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" style="text-align: center; padding: 50px;">
                                    <i class="fas fa-ticket-alt" style="font-size: 3rem; color: #bdc3c7;"></i>
                                    <p style="margin-top: 15px; color: #7f8c8d;">No coupons found. Click "Add New Coupon" to create one.</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
    
    <script>
    function showAddForm() {
        window.location.href = 'coupons.php?add=1';
    }
    
    function hideForm() {
        window.location.href = 'coupons.php';
    }
    
    function toggleMaxDiscountField() {
        var discountType = document.getElementById('discount_type').value;
        var maxDiscountField = document.getElementById('max_discount_field');
        
        if (discountType == 'percentage') {
            maxDiscountField.style.display = 'block';
        } else {
            maxDiscountField.style.display = 'none';
        }
    }
    
    function toggleAppliesTo() {
        var appliesTo = document.getElementById('applies_to').value;
        document.getElementById('category_select').style.display = appliesTo == 'category' ? 'block' : 'none';
        document.getElementById('product_select').style.display = appliesTo == 'product' ? 'block' : 'none';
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