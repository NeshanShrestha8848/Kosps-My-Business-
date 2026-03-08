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
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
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
    
    // Check if coupon code already exists
    $check_query = "SELECT id FROM coupons WHERE code = '$code'";
    $check_result = mysqli_query($conn, $check_query);
    
    if (mysqli_num_rows($check_result) > 0) {
        $error = "Coupon code '$code' already exists. Please use a different code.";
    } else {
        $query = "INSERT INTO coupons (code, description, discount_type, discount_value, 
                  min_order_amount, max_discount_amount, usage_limit, usage_per_user, 
                  applies_to, applies_to_id, start_date, end_date, status, created_at) 
                  VALUES ('$code', '$description', '$discount_type', $discount_value, 
                  $min_order, $max_discount, $usage_limit, $usage_per_user, 
                  '$applies_to', $applies_to_id, '$start_date', '$end_date', '$status', NOW())";
        
        if (mysqli_query($conn, $query)) {
            $coupon_id = mysqli_insert_id($conn);
            $message = "Coupon '$code' added successfully!";
            
            // Clear POST data to reset form
            $_POST = array();
        } else {
            $error = "Error adding coupon: " . mysqli_error($conn);
        }
    }
}

// Get categories for dropdown
$categories_query = "SELECT id, name FROM categories ORDER BY name";
$categories_result = mysqli_query($conn, $categories_query);

// Get products for dropdown
$products_query = "SELECT id, name FROM products ORDER BY name";
$products_result = mysqli_query($conn, $products_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add New Coupon - Admin Dashboard</title>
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
            z-index: 100;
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

        .btn-success {
            background: #27ae60;
            color: white;
        }

        .btn-success:hover {
            background: #229954;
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

        /* Form Container */
        .form-container {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.05);
            max-width: 900px;
            margin: 0 auto;
        }

        .form-container h3 {
            color: #2c3e50;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid #ecf0f1;
            font-size: 1.3rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .form-container h3 i {
            color: #c9a96b;
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group.full-width {
            grid-column: span 2;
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
            margin-right: 8px;
            width: 20px;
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

        .form-group input[type="number"] {
            -moz-appearance: textfield;
        }

        .form-group input[type="number"]::-webkit-outer-spin-button,
        .form-group input[type="number"]::-webkit-inner-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }

        .form-group small {
            display: block;
            margin-top: 5px;
            color: #7f8c8d;
            font-size: 0.8rem;
        }

        /* Help Box */
        .help-box {
            background: #f8f9fa;
            border-left: 4px solid #c9a96b;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 25px;
        }

        .help-box h4 {
            color: #2c3e50;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .help-box ul {
            list-style: none;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 10px;
        }

        .help-box li {
            color: #7f8c8d;
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 0.9rem;
        }

        .help-box li i {
            color: #27ae60;
        }

        /* Form Actions */
        .form-actions {
            display: flex;
            gap: 15px;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 2px solid #ecf0f1;
        }

        .form-actions .btn {
            flex: 1;
            padding: 15px;
            font-size: 1rem;
            justify-content: center;
        }

        /* Code Preview */
        .code-preview {
            background: #f8f9fa;
            border: 2px dashed #c9a96b;
            border-radius: 8px;
            padding: 20px;
            text-align: center;
            margin-bottom: 20px;
        }

        .code-preview span {
            font-size: 2rem;
            font-weight: 700;
            color: #c9a96b;
            letter-spacing: 2px;
            font-family: monospace;
        }

        /* Toggle Sections */
        .toggle-section {
            display: none;
            animation: fadeIn 0.3s ease;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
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
            
            .form-grid {
                grid-template-columns: 1fr;
            }
            
            .form-group.full-width {
                grid-column: span 1;
            }
            
            .form-actions {
                flex-direction: column;
            }
            
            .help-box ul {
                grid-template-columns: 1fr;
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
                <li><a href="manage_orders.php"><i class="fas fa-shopping-cart"></i> Manage Orders</a></li>
                <li><a href="manage_products.php"><i class="fas fa-chair"></i> Manage Products</a></li>
                <li><a href="categories.php"><i class="fas fa-tags"></i> Categories</a></li>
                <li><a href="coupons.php"><i class="fas fa-ticket-alt"></i> Coupons</a></li>
                <li><a href="add_coupon.php" class="active"><i class="fas fa-plus-circle"></i> Add Coupon</a></li>
                <li><a href="manage_users.php"><i class="fas fa-users"></i> Manage Users</a></li>
                <li><a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </nav>
        
        <!-- Main Content -->
        <main class="admin-content">
            <header class="admin-header">
                <h2><i class="fas fa-plus-circle"></i> Add New Coupon</h2>
                <div class="header-actions">
                    <a href="coupons.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Back to Coupons
                    </a>
                </div>
            </header>
            
            <!-- Alert Messages -->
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
            
            <!-- Help Box -->
            <div class="help-box">
                <h4><i class="fas fa-lightbulb"></i> Coupon Creation Tips</h4>
                <ul>
                    <li><i class="fas fa-check"></i> Use uppercase letters for coupon codes (e.g., SUMMER20)</li>
                    <li><i class="fas fa-check"></i> Set appropriate start and end dates</li>
                    <li><i class="fas fa-check"></i> Percentage coupons can have maximum discount limits</li>
                    <li><i class="fas fa-check"></i> Limit usage to prevent abuse</li>
                    <li><i class="fas fa-check"></i> Test coupons before publishing</li>
                </ul>
            </div>
            
            <!-- Add Coupon Form -->
            <div class="form-container">
                <h3><i class="fas fa-ticket-alt"></i> Coupon Information</h3>
                
                <form method="POST" action="" id="couponForm">
                    <div class="form-grid">
                        <!-- Coupon Code -->
                        <div class="form-group">
                            <label><i class="fas fa-tag"></i> Coupon Code *</label>
                            <input type="text" name="code" id="code" required 
                                   value="<?php echo isset($_POST['code']) ? htmlspecialchars($_POST['code']) : ''; ?>"
                                   placeholder="e.g., SUMMER20" style="text-transform: uppercase;"
                                   onkeyup="updateCodePreview(this.value)">
                            <small>Unique code customers will enter at checkout</small>
                        </div>
                        
                        <!-- Discount Type -->
                        <div class="form-group">
                            <label><i class="fas fa-percent"></i> Discount Type *</label>
                            <select name="discount_type" id="discount_type" onchange="toggleDiscountFields()">
                                <option value="percentage" <?php echo (isset($_POST['discount_type']) && $_POST['discount_type'] == 'percentage') ? 'selected' : ''; ?>>Percentage (%)</option>
                                <option value="fixed" <?php echo (isset($_POST['discount_type']) && $_POST['discount_type'] == 'fixed') ? 'selected' : ''; ?>>Fixed Amount (NPR)</option>
                            </select>
                        </div>
                        
                        <!-- Code Preview -->
                        <div class="form-group full-width">
                            <div class="code-preview">
                                <span id="codePreview"><?php echo isset($_POST['code']) ? strtoupper($_POST['code']) : 'COUPON CODE'; ?></span>
                            </div>
                        </div>
                        
                        <!-- Discount Value -->
                        <div class="form-group">
                            <label><i class="fas fa-calculator"></i> Discount Value *</label>
                            <input type="number" name="discount_value" id="discount_value" 
                                   value="<?php echo isset($_POST['discount_value']) ? $_POST['discount_value'] : ''; ?>"
                                   step="0.01" min="0" required>
                        </div>
                        
                        <!-- Max Discount (for percentage) -->
                        <div class="form-group" id="max_discount_field" style="display: <?php echo (isset($_POST['discount_type']) && $_POST['discount_type'] == 'percentage') ? 'block' : 'none'; ?>;">
                            <label><i class="fas fa-arrow-up"></i> Maximum Discount (NPR)</label>
                            <input type="number" name="max_discount" id="max_discount"
                                   value="<?php echo isset($_POST['max_discount']) ? $_POST['max_discount'] : ''; ?>"
                                   step="0.01" min="0" placeholder="Unlimited">
                            <small>Maximum discount amount for percentage coupons (leave empty for no limit)</small>
                        </div>
                        
                        <!-- Description -->
                        <div class="form-group full-width">
                            <label><i class="fas fa-align-left"></i> Description</label>
                            <textarea name="description" rows="3" 
                                      placeholder="Brief description of the coupon (e.g., Summer Sale 2024)"><?php echo isset($_POST['description']) ? htmlspecialchars($_POST['description']) : ''; ?></textarea>
                        </div>
                        
                        <!-- Minimum Order -->
                        <div class="form-group">
                            <label><i class="fas fa-coins"></i> Minimum Order Amount</label>
                            <input type="number" name="min_order" 
                                   value="<?php echo isset($_POST['min_order']) ? $_POST['min_order'] : '0'; ?>"
                                   step="0.01" min="0">
                            <small>Minimum cart total to apply coupon (0 = no minimum)</small>
                        </div>
                        
                        <!-- Usage Limit -->
                        <div class="form-group">
                            <label><i class="fas fa-users"></i> Total Usage Limit</label>
                            <input type="number" name="usage_limit" 
                                   value="<?php echo isset($_POST['usage_limit']) ? $_POST['usage_limit'] : ''; ?>"
                                   min="0" placeholder="Unlimited">
                            <small>Maximum number of times coupon can be used overall</small>
                        </div>
                        
                        <!-- Usage Per User -->
                        <div class="form-group">
                            <label><i class="fas fa-user-check"></i> Usage Per User</label>
                            <input type="number" name="usage_per_user" 
                                   value="<?php echo isset($_POST['usage_per_user']) ? $_POST['usage_per_user'] : '1'; ?>"
                                   min="1">
                            <small>How many times each user can use this coupon</small>
                        </div>
                        
                        <!-- Applies To -->
                        <div class="form-group">
                            <label><i class="fas fa-filter"></i> Applies To</label>
                            <select name="applies_to" id="applies_to" onchange="toggleAppliesTo()">
                                <option value="all" <?php echo (isset($_POST['applies_to']) && $_POST['applies_to'] == 'all') ? 'selected' : ''; ?>>All Products</option>
                                <option value="category" <?php echo (isset($_POST['applies_to']) && $_POST['applies_to'] == 'category') ? 'selected' : ''; ?>>Specific Category</option>
                                <option value="product" <?php echo (isset($_POST['applies_to']) && $_POST['applies_to'] == 'product') ? 'selected' : ''; ?>>Specific Product</option>
                            </select>
                        </div>
                        
                        <!-- Category Select (hidden by default) -->
                        <div id="category_select" class="form-group full-width toggle-section" style="display: none;">
                            <label><i class="fas fa-folder"></i> Select Category</label>
                            <select name="applies_to_id">
                                <option value="">-- Select Category --</option>
                                <?php 
                                if ($categories_result && mysqli_num_rows($categories_result) > 0) {
                                    mysqli_data_seek($categories_result, 0);
                                    while($cat = mysqli_fetch_assoc($categories_result)): 
                                        $selected = (isset($_POST['applies_to_id']) && $_POST['applies_to_id'] == $cat['id']) ? 'selected' : '';
                                ?>
                                    <option value="<?php echo $cat['id']; ?>" <?php echo $selected; ?>><?php echo htmlspecialchars($cat['name']); ?></option>
                                <?php 
                                    endwhile;
                                } else {
                                ?>
                                    <option value="" disabled>No categories found</option>
                                <?php } ?>
                            </select>
                        </div>
                        
                        <!-- Product Select (hidden by default) -->
                        <div id="product_select" class="form-group full-width toggle-section" style="display: none;">
                            <label><i class="fas fa-chair"></i> Select Product</label>
                            <select name="applies_to_id">
                                <option value="">-- Select Product --</option>
                                <?php 
                                if ($products_result && mysqli_num_rows($products_result) > 0) {
                                    mysqli_data_seek($products_result, 0);
                                    while($product = mysqli_fetch_assoc($products_result)): 
                                        $selected = (isset($_POST['applies_to_id']) && $_POST['applies_to_id'] == $product['id']) ? 'selected' : '';
                                ?>
                                    <option value="<?php echo $product['id']; ?>" <?php echo $selected; ?>><?php echo htmlspecialchars($product['name']); ?></option>
                                <?php 
                                    endwhile;
                                } else {
                                ?>
                                    <option value="" disabled>No products found</option>
                                <?php } ?>
                            </select>
                        </div>
                        
                        <!-- Start Date -->
                        <div class="form-group">
                            <label><i class="fas fa-calendar-alt"></i> Start Date *</label>
                            <input type="datetime-local" name="start_date" 
                                   value="<?php echo isset($_POST['start_date']) ? $_POST['start_date'] : ''; ?>" 
                                   required>
                        </div>
                        
                        <!-- End Date -->
                        <div class="form-group">
                            <label><i class="fas fa-calendar-check"></i> End Date *</label>
                            <input type="datetime-local" name="end_date" 
                                   value="<?php echo isset($_POST['end_date']) ? $_POST['end_date'] : ''; ?>" 
                                   required>
                        </div>
                        
                        <!-- Status -->
                        <div class="form-group">
                            <label><i class="fas fa-power-off"></i> Status</label>
                            <select name="status">
                                <option value="active" <?php echo (isset($_POST['status']) && $_POST['status'] == 'active') ? 'selected' : ''; ?>>Active</option>
                                <option value="inactive" <?php echo (isset($_POST['status']) && $_POST['status'] == 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                            </select>
                        </div>
                    </div>
                    
                    <!-- Summary Section -->
                    <div class="help-box" style="margin-top: 20px;">
                        <h4><i class="fas fa-clipboard-list"></i> Coupon Summary</h4>
                        <div id="summary">
                            <p>Fill in the form to see coupon summary</p>
                        </div>
                    </div>
                    
                    <!-- Form Actions -->
                    <div class="form-actions">
                        <button type="submit" name="add_coupon" class="btn btn-primary">
                            <i class="fas fa-save"></i> Create Coupon
                        </button>
                        <button type="reset" class="btn btn-secondary" onclick="resetForm()">
                            <i class="fas fa-undo"></i> Reset Form
                        </button>
                        <a href="coupons.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Cancel
                        </a>
                    </div>
                </form>
            </div>
        </main>
    </div>

    <script>
        // Update code preview
        function updateCodePreview(code) {
            const preview = document.getElementById('codePreview');
            if (code.trim() === '') {
                preview.textContent = 'COUPON CODE';
            } else {
                preview.textContent = code.toUpperCase();
            }
        }
        
        // Toggle discount fields based on type
        function toggleDiscountFields() {
            const discountType = document.getElementById('discount_type').value;
            const maxDiscountField = document.getElementById('max_discount_field');
            
            if (discountType === 'percentage') {
                maxDiscountField.style.display = 'block';
            } else {
                maxDiscountField.style.display = 'none';
                document.getElementById('max_discount').value = '';
            }
            
            updateSummary();
        }
        
        // Toggle applies to sections
        function toggleAppliesTo() {
            const appliesTo = document.getElementById('applies_to').value;
            const categorySelect = document.getElementById('category_select');
            const productSelect = document.getElementById('product_select');
            
            categorySelect.style.display = 'none';
            productSelect.style.display = 'none';
            
            if (appliesTo === 'category') {
                categorySelect.style.display = 'block';
            } else if (appliesTo === 'product') {
                productSelect.style.display = 'block';
            }
            
            updateSummary();
        }
        
        // Update summary
        function updateSummary() {
            const code = document.getElementById('code').value || 'Not set';
            const discountType = document.getElementById('discount_type').value;
            const discountValue = document.getElementById('discount_value').value || '0';
            const maxDiscount = document.getElementById('max_discount').value;
            const minOrder = document.querySelector('input[name="min_order"]').value || '0';
            const usageLimit = document.querySelector('input[name="usage_limit"]').value || 'Unlimited';
            const usagePerUser = document.querySelector('input[name="usage_per_user"]').value || '1';
            const appliesTo = document.getElementById('applies_to').value;
            const startDate = document.querySelector('input[name="start_date"]').value || 'Not set';
            const endDate = document.querySelector('input[name="end_date"]').value || 'Not set';
            const status = document.querySelector('select[name="status"]').value;
            
            let summary = '<ul style="list-style: none; padding: 0;">';
            summary += `<li><strong>Code:</strong> ${code.toUpperCase()}</li>`;
            summary += `<li><strong>Discount:</strong> ${discountValue}${discountType === 'percentage' ? '%' : ' NPR'}`;
            if (discountType === 'percentage' && maxDiscount) {
                summary += ` (Max: NPR ${parseFloat(maxDiscount).toFixed(2)})`;
            }
            summary += `</li>`;
            summary += `<li><strong>Minimum Order:</strong> NPR ${parseFloat(minOrder).toFixed(2)}</li>`;
            summary += `<li><strong>Usage Limit:</strong> ${usagePerUser} per user, ${usageLimit} total</li>`;
            summary += `<li><strong>Applies To:</strong> ${appliesTo}</li>`;
            summary += `<li><strong>Valid From:</strong> ${startDate.replace('T', ' ')}</li>`;
            summary += `<li><strong>Valid Until:</strong> ${endDate.replace('T', ' ')}</li>`;
            summary += `<li><strong>Status:</strong> <span style="color: ${status === 'active' ? '#27ae60' : '#e74c3c'};">${status}</span></li>`;
            summary += '</ul>';
            
            document.getElementById('summary').innerHTML = summary;
        }
        
        // Reset form
        function resetForm() {
            if (confirm('Reset all fields? This will clear all entered data.')) {
                document.getElementById('couponForm').reset();
                document.getElementById('codePreview').textContent = 'COUPON CODE';
                document.getElementById('max_discount_field').style.display = 'none';
                document.getElementById('category_select').style.display = 'none';
                document.getElementById('product_select').style.display = 'none';
                updateSummary();
            }
        }
        
        // Form validation
        document.getElementById('couponForm').addEventListener('submit', function(e) {
            const code = document.getElementById('code').value.trim();
            const discountValue = parseFloat(document.getElementById('discount_value').value);
            const startDate = new Date(document.querySelector('input[name="start_date"]').value);
            const endDate = new Date(document.querySelector('input[name="end_date"]').value);
            const now = new Date();
            
            // Check if code is empty
            if (!code) {
                e.preventDefault();
                alert('Please enter a coupon code');
                return;
            }
            
            // Check discount value
            if (discountValue <= 0) {
                e.preventDefault();
                alert('Discount value must be greater than 0');
                return;
            }
            
            // Check if discount type is percentage and value > 100
            if (document.getElementById('discount_type').value === 'percentage' && discountValue > 100) {
                e.preventDefault();
                alert('Percentage discount cannot exceed 100%');
                return;
            }
            
            // Check dates
            if (endDate <= startDate) {
                e.preventDefault();
                alert('End date must be after start date');
                return;
            }
            
            // Confirm submission
            if (!confirm('Create this coupon? Review the summary before confirming.')) {
                e.preventDefault();
            }
        });
        
        // Add input listeners for real-time summary
        document.querySelectorAll('#couponForm input, #couponForm select').forEach(element => {
            element.addEventListener('input', updateSummary);
            element.addEventListener('change', updateSummary);
        });
        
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
        
        // Set default dates if not set
        document.addEventListener('DOMContentLoaded', function() {
            const startDateInput = document.querySelector('input[name="start_date"]');
            const endDateInput = document.querySelector('input[name="end_date"]');
            
            if (!startDateInput.value) {
                const now = new Date();
                now.setMinutes(now.getMinutes() - now.getTimezoneOffset());
                startDateInput.value = now.toISOString().slice(0, 16);
            }
            
            if (!endDateInput.value) {
                const future = new Date();
                future.setMonth(future.getMonth() + 1);
                future.setMinutes(future.getMinutes() - future.getTimezoneOffset());
                endDateInput.value = future.toISOString().slice(0, 16);
            }
            
            updateSummary();
        });
    </script>
</body>
</html>