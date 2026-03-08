<?php
require_once '../includes/config.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit();
}

$message = '';
$error = '';

// Handle add/edit category
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_category'])) {
        $name = sanitize($_POST['name']);
        $slug = sanitize(strtolower(str_replace(' ', '-', $name)));
        $description = sanitize($_POST['description']);
        $parent_id = !empty($_POST['parent_id']) ? (int)$_POST['parent_id'] : 'NULL';
        $status = sanitize($_POST['status']);
        
        $query = "INSERT INTO categories (name, slug, description, parent_id, status) 
                  VALUES ('$name', '$slug', '$description', $parent_id, '$status')";
        
        if (mysqli_query($conn, $query)) {
            $message = "Category added successfully!";
        } else {
            $error = "Error adding category: " . mysqli_error($conn);
        }
    }
    
    if (isset($_POST['edit_category'])) {
        $id = (int)$_POST['id'];
        $name = sanitize($_POST['name']);
        $slug = sanitize(strtolower(str_replace(' ', '-', $name)));
        $description = sanitize($_POST['description']);
        $parent_id = !empty($_POST['parent_id']) ? (int)$_POST['parent_id'] : 'NULL';
        $status = sanitize($_POST['status']);
        
        $query = "UPDATE categories SET 
                  name = '$name',
                  slug = '$slug',
                  description = '$description',
                  parent_id = $parent_id,
                  status = '$status'
                  WHERE id = $id";
        
        if (mysqli_query($conn, $query)) {
            $message = "Category updated successfully!";
        } else {
            $error = "Error updating category: " . mysqli_error($conn);
        }
    }
}

// Handle delete
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    
    // Check if category has products
    $check_query = "SELECT COUNT(*) as count FROM products WHERE category = (SELECT name FROM categories WHERE id = $id)";
    $check_result = mysqli_query($conn, $check_query);
    $check = mysqli_fetch_assoc($check_result);
    
    // Check if category has subcategories
    $check_sub = "SELECT COUNT(*) as count FROM categories WHERE parent_id = $id";
    $check_sub_result = mysqli_query($conn, $check_sub);
    $sub_count = mysqli_fetch_assoc($check_sub_result);
    
    if ($check['count'] > 0) {
        $error = "Cannot delete category with $check[count] product(s). Move products first.";
    } elseif ($sub_count['count'] > 0) {
        $error = "Cannot delete category with $sub_count[count] subcategory(ies). Delete or move subcategories first.";
    } else {
        $delete_query = "DELETE FROM categories WHERE id = $id";
        if (mysqli_query($conn, $delete_query)) {
            $message = "Category deleted successfully!";
        } else {
            $error = "Error deleting category: " . mysqli_error($conn);
        }
    }
}

// Get edit data
$edit_category = null;
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    $edit_query = "SELECT * FROM categories WHERE id = $edit_id";
    $edit_result = mysqli_query($conn, $edit_query);
    $edit_category = mysqli_fetch_assoc($edit_result);
}

// Get all categories with parent info
$categories_query = "SELECT c.*, p.name as parent_name 
                     FROM categories c 
                     LEFT JOIN categories p ON c.parent_id = p.id 
                     ORDER BY 
                        CASE 
                            WHEN c.parent_id IS NULL THEN c.id 
                            ELSE c.parent_id 
                        END, 
                        c.name";
$categories_result = mysqli_query($conn, $categories_query);

// Get categories for dropdown (excluding current category if editing)
$dropdown_query = "SELECT id, name FROM categories WHERE status = 'active'";
if ($edit_category) {
    $dropdown_query .= " AND id != {$edit_category['id']}";
}
$dropdown_query .= " ORDER BY name";
$dropdown_result = mysqli_query($conn, $dropdown_query);

// Get statistics
$stats_query = "SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN parent_id IS NULL THEN 1 ELSE 0 END) as main_categories,
                SUM(CASE WHEN parent_id IS NOT NULL THEN 1 ELSE 0 END) as subcategories,
                SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active
                FROM categories";
$stats_result = mysqli_query($conn, $stats_query);
$stats = mysqli_fetch_assoc($stats_result);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Categories - Admin Dashboard</title>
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
            margin-bottom: 5px;
        }

        .stat-value {
            font-size: 1.8rem;
            font-weight: 700;
            color: #2c3e50;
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
            max-width: 600px;
            margin: 0 auto;
        }

        .admin-form h3 {
            color: #2c3e50;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid #ecf0f1;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .admin-form h3 i {
            color: #c9a96b;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #2c3e50;
            font-weight: 500;
        }

        .form-group label i {
            color: #c9a96b;
            margin-right: 8px;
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

        /* Categories Table */
        .categories-list {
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

        .category-name {
            font-weight: 600;
            color: #2c3e50;
        }

        .category-slug {
            color: #7f8c8d;
            font-size: 0.85rem;
        }

        .parent-name {
            color: #7f8c8d;
            font-style: italic;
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

        .product-count {
            display: inline-block;
            background: #3498db;
            color: white;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .action-buttons {
            display: flex;
            gap: 8px;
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

        /* Hierarchy Indicator */
        .hierarchy-indent {
            display: inline-block;
            width: 20px;
            margin-right: 5px;
            color: #c9a96b;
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
                <li><a href="categories.php" class="active"><i class="fas fa-tags"></i> Categories</a></li>
                <li><a href="coupons.php"><i class="fas fa-ticket-alt"></i> Coupons</a></li>
                <li><a href="offers.php"><i class="fas fa-gift"></i> Offers</a></li>
                <li><a href="manage_users.php"><i class="fas fa-users"></i> Manage Users</a></li>
                <li><a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </nav>
        
        <main class="admin-content">
            <header class="admin-header">
                <h2><i class="fas fa-tags"></i> Manage Categories</h2>
                <div class="header-actions">
                    <button onclick="showAddForm()" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Add New Category
                    </button>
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
                    <h3><i class="fas fa-tags"></i> Total Categories</h3>
                    <div class="stat-value"><?php echo $stats['total']; ?></div>
                </div>
                <div class="stat-card">
                    <h3><i class="fas fa-folder"></i> Main Categories</h3>
                    <div class="stat-value"><?php echo $stats['main_categories']; ?></div>
                </div>
                <div class="stat-card">
                    <h3><i class="fas fa-folder-open"></i> Subcategories</h3>
                    <div class="stat-value"><?php echo $stats['subcategories']; ?></div>
                </div>
                <div class="stat-card">
                    <h3><i class="fas fa-check-circle"></i> Active</h3>
                    <div class="stat-value"><?php echo $stats['active']; ?></div>
                </div>
            </div>
            
            <!-- Add/Edit Category Form -->
            <div id="addForm" class="form-popup" style="display: <?php echo $edit_category ? 'block' : 'none'; ?>;">
                <form method="POST" action="" class="admin-form">
                    <h3><i class="fas fa-<?php echo $edit_category ? 'edit' : 'plus'; ?>"></i> 
                        <?php echo $edit_category ? 'Edit Category' : 'Add New Category'; ?>
                    </h3>
                    
                    <?php if($edit_category): ?>
                        <input type="hidden" name="id" value="<?php echo $edit_category['id']; ?>">
                    <?php endif; ?>
                    
                    <div class="form-group">
                        <label><i class="fas fa-tag"></i> Category Name *</label>
                        <input type="text" name="name" required 
                               value="<?php echo $edit_category ? htmlspecialchars($edit_category['name']) : ''; ?>"
                               placeholder="e.g., Living Room, Bedroom, Office">
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-align-left"></i> Description</label>
                        <textarea name="description" rows="3" 
                                  placeholder="Brief description of this category"><?php echo $edit_category ? htmlspecialchars($edit_category['description']) : ''; ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-sitemap"></i> Parent Category</label>
                        <select name="parent_id">
                            <option value="">None (Top Level Category)</option>
                            <?php 
                            if ($dropdown_result && mysqli_num_rows($dropdown_result) > 0) {
                                mysqli_data_seek($dropdown_result, 0);
                                while($cat = mysqli_fetch_assoc($dropdown_result)): 
                                    $selected = ($edit_category && $edit_category['parent_id'] == $cat['id']) ? 'selected' : '';
                            ?>
                                <option value="<?php echo $cat['id']; ?>" <?php echo $selected; ?>>
                                    <?php echo htmlspecialchars($cat['name']); ?>
                                </option>
                            <?php 
                                endwhile;
                            } 
                            ?>
                        </select>
                        <small>Select a parent category to create a subcategory</small>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-power-off"></i> Status</label>
                        <select name="status">
                            <option value="active" <?php echo ($edit_category && $edit_category['status'] == 'active') ? 'selected' : ''; ?>>Active</option>
                            <option value="inactive" <?php echo ($edit_category && $edit_category['status'] == 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                        </select>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" name="<?php echo $edit_category ? 'edit_category' : 'add_category'; ?>" class="btn-save">
                            <i class="fas fa-save"></i> <?php echo $edit_category ? 'Update Category' : 'Save Category'; ?>
                        </button>
                        <?php if($edit_category): ?>
                            <a href="categories.php" class="btn-cancel">
                                <i class="fas fa-times"></i> Cancel
                            </a>
                        <?php else: ?>
                            <button type="button" onclick="hideAddForm()" class="btn-cancel">
                                <i class="fas fa-times"></i> Cancel
                            </button>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
            
            <!-- Categories Table -->
            <div class="categories-list">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Category Name</th>
                            <th>Slug</th>
                            <th>Parent</th>
                            <th>Products</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if($categories_result && mysqli_num_rows($categories_result) > 0): ?>
                            <?php while($category = mysqli_fetch_assoc($categories_result)): 
                                // Count products in this category
                                $count_query = "SELECT COUNT(*) as count FROM products WHERE category LIKE '%{$category['name']}%' OR category = '{$category['name']}'";
                                $count_result = mysqli_query($conn, $count_query);
                                $count = $count_result ? mysqli_fetch_assoc($count_result) : ['count' => 0];
                                
                                // Check if this is a subcategory
                                $is_sub = $category['parent_id'] ? true : false;
                            ?>
                                <tr>
                                    <td>#<?php echo $category['id']; ?></td>
                                    <td>
                                        <?php if($is_sub): ?>
                                            <span class="hierarchy-indent">
                                                <i class="fas fa-level-down-alt fa-rotate-90"></i>
                                            </span>
                                        <?php endif; ?>
                                        <span class="category-name"><?php echo htmlspecialchars($category['name']); ?></span>
                                        <div class="category-slug"><?php echo $category['slug']; ?></div>
                                    </td>
                                    <td><?php echo $category['slug']; ?></td>
                                    <td>
                                        <?php if($category['parent_name']): ?>
                                            <span class="parent-name">
                                                <i class="fas fa-folder-open"></i> <?php echo htmlspecialchars($category['parent_name']); ?>
                                            </span>
                                        <?php else: ?>
                                            <span style="color: #95a5a6;">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="product-count"><?php echo $count['count']; ?> products</span>
                                    </td>
                                    <td>
                                        <span class="status-badge status-<?php echo $category['status']; ?>">
                                            <?php echo ucfirst($category['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="?edit=<?php echo $category['id']; ?>" class="btn-edit">
                                                <i class="fas fa-edit"></i> Edit
                                            </a>
                                            <a href="?delete=<?php echo $category['id']; ?>" 
                                               class="btn-delete"
                                               onclick="return confirm('Delete this category? This will not delete products but they will become uncategorized.')">
                                                <i class="fas fa-trash"></i> Delete
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" style="text-align: center; padding: 50px;">
                                    <i class="fas fa-folder-open" style="font-size: 3rem; color: #bdc3c7;"></i>
                                    <p style="margin-top: 15px; color: #7f8c8d;">No categories found. Click "Add New Category" to create one.</p>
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
        window.location.href = 'categories.php?add=1';
    }
    
    function hideAddForm() {
        window.location.href = 'categories.php';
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
    
    // Form validation
    document.querySelector('.admin-form')?.addEventListener('submit', function(e) {
        const name = document.querySelector('input[name="name"]').value.trim();
        if (!name) {
            e.preventDefault();
            alert('Please enter a category name');
        }
    });
    </script>
</body>
</html>