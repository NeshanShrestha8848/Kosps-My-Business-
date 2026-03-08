<?php
require_once '../includes/config.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit();
}

$message = '';
$error = '';

// Handle Add Product
if (isset($_POST['add_product'])) {
    $name = sanitize($_POST['name']);
    $description = sanitize($_POST['description']);
    $price = (float)$_POST['price'];
    $category = sanitize($_POST['category']);
    $stock = (int)$_POST['stock'];
    
    // Handle multiple image upload
    $uploaded_images = [];
    $image_error = '';
    
    if (isset($_FILES['images']) && !empty($_FILES['images']['name'][0])) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $total_files = count($_FILES['images']['name']);
        
        // Check if more than 6 images
        if ($total_files > 6) {
            $error = "Maximum 6 images allowed. You selected $total_files images.";
        } else {
            // Create product directory if not exists
            $product_dir = '../assets/images/products/';
            if (!file_exists($product_dir)) {
                mkdir($product_dir, 0777, true);
            }
            
            for ($i = 0; $i < $total_files; $i++) {
                $filename = $_FILES['images']['name'][$i];
                $file_tmp = $_FILES['images']['tmp_name'][$i];
                $file_error = $_FILES['images']['error'][$i];
                $file_size = $_FILES['images']['size'][$i];
                
                if ($file_error == 0) {
                    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
                    
                    // Validate file type
                    if (in_array($ext, $allowed)) {
                        // Validate file size (max 5MB)
                        if ($file_size <= 5 * 1024 * 1024) {
                            // Generate unique filename
                            $new_filename = time() . '_' . uniqid() . '_' . $i . '.' . $ext;
                            $upload_path = $product_dir . $new_filename;
                            
                            if (move_uploaded_file($file_tmp, $upload_path)) {
                                $uploaded_images[] = $new_filename;
                            } else {
                                $image_error = "Failed to upload image: $filename";
                                break;
                            }
                        } else {
                            $image_error = "Image $filename is too large. Max 5MB allowed.";
                            break;
                        }
                    } else {
                        $image_error = "Invalid file type for $filename. Only JPG, PNG, GIF, WEBP allowed.";
                        break;
                    }
                }
            }
        }
    }
    
    if (empty($error) && empty($image_error)) {
        // Convert images array to JSON for storage
        $images_json = !empty($uploaded_images) ? json_encode($uploaded_images) : '';
        
        $query = "INSERT INTO products (name, description, price, category, stock, images) 
                  VALUES ('$name', '$description', $price, '$category', $stock, '$images_json')";
        
        if (mysqli_query($conn, $query)) {
            $message = "Product added successfully with " . count($uploaded_images) . " images!";
        } else {
            $error = "Error adding product: " . mysqli_error($conn);
            
            // Delete uploaded images if database insert fails
            foreach ($uploaded_images as $img) {
                $img_path = '../assets/images/products/' . $img;
                if (file_exists($img_path)) {
                    unlink($img_path);
                }
            }
        }
    } else {
        $error = $image_error ?: $error;
    }
}

// Handle Edit Product
if (isset($_POST['edit_product'])) {
    $id = (int)$_POST['id'];
    $name = sanitize($_POST['name']);
    $description = sanitize($_POST['description']);
    $price = (float)$_POST['price'];
    $category = sanitize($_POST['category']);
    $stock = (int)$_POST['stock'];
    
    // Get existing images
    $existing_images = isset($_POST['existing_images']) ? $_POST['existing_images'] : '';
    $current_images = !empty($existing_images) ? json_decode($existing_images, true) : [];
    
    // Handle deleted images
    $deleted_images = isset($_POST['deleted_images']) ? explode(',', $_POST['deleted_images']) : [];
    foreach ($deleted_images as $del_img) {
        if (!empty($del_img)) {
            $img_path = '../assets/images/products/' . $del_img;
            if (file_exists($img_path)) {
                unlink($img_path);
            }
            // Remove from current images array
            $key = array_search($del_img, $current_images);
            if ($key !== false) {
                unset($current_images[$key]);
            }
        }
    }
    
    // Handle new image uploads
    $new_images = [];
    if (isset($_FILES['new_images']) && !empty($_FILES['new_images']['name'][0])) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $total_files = count($_FILES['new_images']['name']);
        $total_images = count($current_images) + $total_files;
        
        // Check if total images would exceed 6
        if ($total_images > 6) {
            $error = "Total images cannot exceed 6. You currently have " . count($current_images) . " images and are adding $total_files more.";
        } else {
            for ($i = 0; $i < $total_files; $i++) {
                $filename = $_FILES['new_images']['name'][$i];
                $file_tmp = $_FILES['new_images']['tmp_name'][$i];
                $file_error = $_FILES['new_images']['error'][$i];
                $file_size = $_FILES['new_images']['size'][$i];
                
                if ($file_error == 0) {
                    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
                    
                    if (in_array($ext, $allowed)) {
                        if ($file_size <= 5 * 1024 * 1024) {
                            $new_filename = time() . '_' . uniqid() . '_' . $i . '.' . $ext;
                            $upload_path = '../assets/images/products/' . $new_filename;
                            
                            if (move_uploaded_file($file_tmp, $upload_path)) {
                                $new_images[] = $new_filename;
                            } else {
                                $error = "Failed to upload image: $filename";
                                break;
                            }
                        } else {
                            $error = "Image $filename is too large. Max 5MB allowed.";
                            break;
                        }
                    } else {
                        $error = "Invalid file type for $filename";
                        break;
                    }
                }
            }
        }
    }
    
    if (empty($error)) {
        // Merge existing and new images
        $all_images = array_merge($current_images, $new_images);
        $images_json = !empty($all_images) ? json_encode(array_values($all_images)) : '';
        
        $query = "UPDATE products SET 
                  name = '$name',
                  description = '$description',
                  price = $price,
                  category = '$category',
                  stock = $stock,
                  images = '$images_json'
                  WHERE id = $id";
        
        if (mysqli_query($conn, $query)) {
            $message = "Product updated successfully with " . count($all_images) . " images!";
        } else {
            $error = "Error updating product: " . mysqli_error($conn);
            
            // Delete newly uploaded images if update fails
            foreach ($new_images as $img) {
                $img_path = '../assets/images/products/' . $img;
                if (file_exists($img_path)) {
                    unlink($img_path);
                }
            }
        }
    }
}

// Handle Delete Product
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    
    // First check if product exists in any orders
    $check_query = "SELECT COUNT(*) as count FROM order_items WHERE product_id = $id";
    $check_result = mysqli_query($conn, $check_query);
    $order_count = mysqli_fetch_assoc($check_result)['count'];
    
    if ($order_count > 0) {
        $error = "Cannot delete product #$id because it exists in $order_count order(s).";
    } else {
        // Get all images to delete
        $img_query = "SELECT images FROM products WHERE id = $id";
        $img_result = mysqli_query($conn, $img_query);
        $product_data = mysqli_fetch_assoc($img_result);
        
        if (!empty($product_data['images'])) {
            $images = json_decode($product_data['images'], true);
            foreach ($images as $img) {
                $img_path = '../assets/images/products/' . $img;
                if (file_exists($img_path)) {
                    unlink($img_path);
                }
            }
        }
        
        // Delete from wishlist and cart
        mysqli_query($conn, "DELETE FROM wishlist WHERE product_id = $id");
        mysqli_query($conn, "DELETE FROM cart WHERE product_id = $id");
        
        // Delete product
        $query = "DELETE FROM products WHERE id = $id";
        if (mysqli_query($conn, $query)) {
            $message = "Product deleted successfully!";
        } else {
            $error = "Error deleting product: " . mysqli_error($conn);
        }
    }
}

// Handle Bulk Delete
if (isset($_POST['bulk_delete']) && isset($_POST['selected_products'])) {
    $selected = $_POST['selected_products'];
    $ids = implode(',', array_map('intval', $selected));
    
    // Check which products are in orders
    $check_query = "SELECT DISTINCT product_id FROM order_items WHERE product_id IN ($ids)";
    $check_result = mysqli_query($conn, $check_query);
    $products_in_orders = [];
    while ($row = mysqli_fetch_assoc($check_result)) {
        $products_in_orders[] = $row['product_id'];
    }
    
    if (!empty($products_in_orders)) {
        $error = "Cannot delete products that exist in orders. Product IDs: " . implode(', ', $products_in_orders);
    } else {
        // Get all images to delete
        $img_query = "SELECT images FROM products WHERE id IN ($ids)";
        $img_result = mysqli_query($conn, $img_query);
        while ($row = mysqli_fetch_assoc($img_result)) {
            if (!empty($row['images'])) {
                $images = json_decode($row['images'], true);
                foreach ($images as $img) {
                    $img_path = '../assets/images/products/' . $img;
                    if (file_exists($img_path)) {
                        unlink($img_path);
                    }
                }
            }
        }
        
        // Delete from wishlist and cart
        mysqli_query($conn, "DELETE FROM wishlist WHERE product_id IN ($ids)");
        mysqli_query($conn, "DELETE FROM cart WHERE product_id IN ($ids)");
        
        // Delete products
        $query = "DELETE FROM products WHERE id IN ($ids)";
        if (mysqli_query($conn, $query)) {
            $message = "Selected products deleted successfully!";
        } else {
            $error = "Error deleting products: " . mysqli_error($conn);
        }
    }
}

// Pagination settings
$products_per_page = 15;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $products_per_page;

// Search and filter
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$category_filter = isset($_GET['category']) ? sanitize($_GET['category']) : '';
$stock_filter = isset($_GET['stock']) ? sanitize($_GET['stock']) : '';

$where_conditions = [];
if ($search) {
    $where_conditions[] = "(name LIKE '%$search%' OR description LIKE '%$search%' OR category LIKE '%$search%')";
}
if ($category_filter) {
    $where_conditions[] = "category = '$category_filter'";
}
if ($stock_filter == 'low') {
    $where_conditions[] = "stock > 0 AND stock < 5";
} elseif ($stock_filter == 'out') {
    $where_conditions[] = "stock = 0";
} elseif ($stock_filter == 'in') {
    $where_conditions[] = "stock > 5";
}

$where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";

// Get total products count
$count_query = "SELECT COUNT(*) as total FROM products $where_clause";
$count_result = mysqli_query($conn, $count_query);
$total_products = mysqli_fetch_assoc($count_result)['total'];
$total_pages = ceil($total_products / $products_per_page);

// Get products for current page with additional info
$products_query = "SELECT p.*, 
                   (SELECT COUNT(*) FROM order_items WHERE product_id = p.id) as order_count,
                   (SELECT COUNT(*) FROM wishlist WHERE product_id = p.id) as wishlist_count
                   FROM products p 
                   $where_clause 
                   ORDER BY p.id DESC 
                   LIMIT $offset, $products_per_page";
$products = mysqli_query($conn, $products_query);

// Get all categories for filter
$categories_query = "SELECT DISTINCT category FROM products WHERE category IS NOT NULL AND category != '' ORDER BY category";
$categories_result = mysqli_query($conn, $categories_query);

// Get product statistics
$stats_query = "SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN stock = 0 THEN 1 ELSE 0 END) as out_of_stock,
                SUM(CASE WHEN stock > 0 AND stock < 5 THEN 1 ELSE 0 END) as low_stock,
                SUM(stock) as total_stock,
                SUM(price * stock) as inventory_value
                FROM products";
$stats_result = mysqli_query($conn, $stats_query);
$stats = mysqli_fetch_assoc($stats_result);

// Get product for editing
$edit_product = null;
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    $edit_query = "SELECT * FROM products WHERE id = $edit_id";
    $edit_result = mysqli_query($conn, $edit_query);
    $edit_product = mysqli_fetch_assoc($edit_result);
    
    // Decode images for editing
    if ($edit_product && !empty($edit_product['images'])) {
        $edit_product['images_array'] = json_decode($edit_product['images'], true);
    } else {
        $edit_product['images_array'] = [];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Products - Admin Dashboard</title>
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
            transition: transform 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-card h3 {
            font-size: 0.9rem;
            color: #7f8c8d;
            margin-bottom: 10px;
        }

        .stat-card .stat-value {
            font-size: 1.8rem;
            font-weight: 700;
            color: #2c3e50;
        }

        .stat-card .stat-label {
            font-size: 0.85rem;
            color: #95a5a6;
        }

        /* Product Form Modal */
        .modal {
            display: <?php echo $edit_product ? 'flex' : 'none'; ?>;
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
            max-width: 700px;
            width: 90%;
            max-height: 90vh;
            overflow-y: auto;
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
            font-size: 1.3rem;
        }

        .close {
            font-size: 1.5rem;
            cursor: pointer;
            color: #7f8c8d;
            transition: color 0.3s;
        }

        .close:hover {
            color: #e74c3c;
        }

        /* Form Styles */
        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group.full-width {
            grid-column: span 2;
        }

        .form-group label {
            display: block;
            margin-bottom: 5px;
            color: #2c3e50;
            font-weight: 500;
            font-size: 0.9rem;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 10px 12px;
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
        }

        /* Image Upload Styles */
        .image-upload-section {
            border: 2px dashed #c9a96b;
            padding: 20px;
            border-radius: 8px;
            text-align: center;
            margin-bottom: 15px;
            cursor: pointer;
            transition: all 0.3s;
        }

        .image-upload-section:hover {
            background: rgba(201, 169, 107, 0.1);
        }

        .image-upload-section i {
            font-size: 2rem;
            color: #c9a96b;
            margin-bottom: 10px;
        }

        .image-upload-section p {
            color: #7f8c8d;
        }

        .image-preview-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(100px, 1fr));
            gap: 10px;
            margin-top: 15px;
        }

        .image-preview-item {
            position: relative;
            border: 1px solid #ecf0f1;
            border-radius: 5px;
            overflow: hidden;
            aspect-ratio: 1;
        }

        .image-preview-item img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .image-preview-item .remove-image {
            position: absolute;
            top: 5px;
            right: 5px;
            width: 20px;
            height: 20px;
            background: #e74c3c;
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.8rem;
            cursor: pointer;
            transition: all 0.3s;
        }

        .image-preview-item .remove-image:hover {
            background: #c0392b;
            transform: scale(1.1);
        }

        .image-counter {
            font-size: 0.85rem;
            color: #7f8c8d;
            margin-top: 5px;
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
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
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

        .checkbox-all {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        /* Products Table */
        .products-list {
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

        .product-image {
            width: 50px;
            height: 50px;
            object-fit: cover;
            border-radius: 5px;
        }

        .product-image-stack {
            display: flex;
            gap: 2px;
        }

        .product-image-stack img {
            width: 30px;
            height: 30px;
            object-fit: cover;
            border-radius: 3px;
            border: 1px solid #ecf0f1;
        }

        .product-name {
            font-weight: 600;
            color: #2c3e50;
        }

        .product-category {
            font-size: 0.85rem;
            color: #7f8c8d;
        }

        .price {
            font-weight: 700;
            color: #27ae60;
        }

        .stock {
            font-weight: 600;
        }

        .stock.low {
            color: #e67e22;
        }
        .stock.out {
            color: #e74c3c;
        }
        .stock.good {
            color: #27ae60;
        }

        .order-count {
            display: inline-block;
            background: #3498db;
            color: white;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 0.75rem;
            margin-left: 5px;
        }

        .action-buttons {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        .btn-small {
            padding: 5px 10px;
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
            background: #c9a96b;
            color: white;
        }

        .btn-delete {
            background: #e74c3c;
            color: white;
        }

        .btn-view {
            background: #3498db;
            color: white;
        }

        .btn-disable {
            background: #95a5a6;
            color: white;
            cursor: not-allowed;
            opacity: 0.6;
        }

        .btn-small:hover:not(.btn-disable) {
            transform: translateY(-2px);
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
                <li><a href="manage_orders.php"><i class="fas fa-shopping-cart"></i> Manage Orders</a></li>
                <li><a href="manage_products.php" class="active"><i class="fas fa-chair"></i> Manage Products</a></li>
                <!-- <li><a href="categories.php"><i class="fas fa-tags"></i> Categories</a></li> -->
                <li><a href="coupons.php"><i class="fas fa-ticket-alt"></i> Coupons</a></li>
                <li><a href="manage_users.php"><i class="fas fa-users"></i> Manage Users</a></li>
                <li><a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </nav>
        
        <!-- Main Content -->
        <main class="admin-content">
            <header class="admin-header">
                <h2><i class="fas fa-chair"></i> Manage Products</h2>
                <div class="header-actions">
                    <a href="add_product.php" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Add New Product
                    </a>
                    <a href="dashboard.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Back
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
            
            <!-- Statistics Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <h3>Total Products</h3>
                    <div class="stat-value"><?php echo $stats['total']; ?></div>
                    <div class="stat-label">all products</div>
                </div>
                <div class="stat-card">
                    <h3>Total Stock</h3>
                    <div class="stat-value"><?php echo $stats['total_stock']; ?></div>
                    <div class="stat-label">units available</div>
                </div>
                <div class="stat-card">
                    <h3>Low Stock</h3>
                    <div class="stat-value" style="color: #e67e22;"><?php echo $stats['low_stock']; ?></div>
                    <div class="stat-label">items below 5</div>
                </div>
                <div class="stat-card">
                    <h3>Out of Stock</h3>
                    <div class="stat-value" style="color: #e74c3c;"><?php echo $stats['out_of_stock']; ?></div>
                    <div class="stat-label">need restock</div>
                </div>
                <div class="stat-card">
                    <h3>Inventory Value</h3>
                    <div class="stat-value">NPR <?php echo number_format($stats['inventory_value'] ?: 0); ?></div>
                    <div class="stat-label">total value</div>
                </div>
            </div>
            
            <!-- Filter Section -->
            <div class="filter-section">
                <form method="GET" class="filter-form">
                    <div class="filter-group">
                        <label>Search</label>
                        <input type="text" name="search" placeholder="Name, description, category" 
                               value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    <div class="filter-group">
                        <label>Category</label>
                        <select name="category">
                            <option value="">All Categories</option>
                            <?php 
                            mysqli_data_seek($categories_result, 0);
                            while($cat = mysqli_fetch_assoc($categories_result)): 
                            ?>
                                <option value="<?php echo $cat['category']; ?>" 
                                    <?php echo $category_filter == $cat['category'] ? 'selected' : ''; ?>>
                                    <?php echo $cat['category']; ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label>Stock Status</label>
                        <select name="stock">
                            <option value="">All</option>
                            <option value="in" <?php echo $stock_filter == 'in' ? 'selected' : ''; ?>>In Stock (>5)</option>
                            <option value="low" <?php echo $stock_filter == 'low' ? 'selected' : ''; ?>>Low Stock (<5)</option>
                            <option value="out" <?php echo $stock_filter == 'out' ? 'selected' : ''; ?>>Out of Stock</option>
                        </select>
                    </div>
                    <div class="filter-group">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search"></i> Filter
                        </button>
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
                    <button type="submit" name="bulk_delete" class="btn btn-danger" 
                            onclick="return confirm('Delete selected products? This will fail if any product exists in orders.')">
                        <i class="fas fa-trash"></i> Delete Selected
                    </button>
                </div>
                
                <!-- Products Table -->
                <div class="products-list">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th width="30"></th>
                                <th>Images</th>
                                <th>Product</th>
                                <th>Category</th>
                                <th>Price</th>
                                <th>Stock</th>
                                <th>Orders</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(mysqli_num_rows($products) > 0): ?>
                                <?php while($product = mysqli_fetch_assoc($products)): 
                                    $has_orders = $product['order_count'] > 0;
                                    $product_images = !empty($product['images']) ? json_decode($product['images'], true) : [];
                                ?>
                                <tr>
                                    <td>
                                        <input type="checkbox" name="selected_products[]" value="<?php echo $product['id']; ?>" 
                                               class="product-checkbox" <?php echo $has_orders ? 'disabled' : ''; ?>>
                                        <?php if($has_orders): ?>
                                            <small style="color: #e74c3c;" title="Cannot delete - in orders">⚠️</small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="product-image-stack">
                                            <?php 
                                            $display_images = array_slice($product_images, 0, 3);
                                            foreach ($display_images as $img): 
                                            ?>
                                                <img src="../assets/images/products/<?php echo $img; ?>" 
                                                     alt="Product" class="product-image">
                                            <?php endforeach; ?>
                                            <?php if(count($product_images) > 3): ?>
                                                <span style="font-size: 0.8rem;">+<?php echo count($product_images) - 3; ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="product-name"><?php echo htmlspecialchars($product['name']); ?></div>
                                        <div class="product-category">ID: #<?php echo $product['id']; ?></div>
                                    </td>
                                    <td><?php echo $product['category'] ?: 'Uncategorized'; ?></td>
                                    <td class="price">NPR <?php echo number_format($product['price']); ?></td>
                                    <td>
                                        <?php 
                                        $stock_class = 'good';
                                        if ($product['stock'] == 0) $stock_class = 'out';
                                        elseif ($product['stock'] < 5) $stock_class = 'low';
                                        ?>
                                        <span class="stock <?php echo $stock_class; ?>">
                                            <?php echo $product['stock']; ?> units
                                        </span>
                                    </td>
                                    <td>
                                        <?php if($product['order_count'] > 0): ?>
                                            <span class="order-count" title="In <?php echo $product['order_count']; ?> orders">
                                                <?php echo $product['order_count']; ?> orders
                                            </span>
                                        <?php else: ?>
                                            <span style="color: #95a5a6;">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="?edit=<?php echo $product['id']; ?>" class="btn-small btn-edit">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            
                                            <?php if($has_orders): ?>
                                                <span class="btn-small btn-disable" title="Cannot delete - product exists in orders">
                                                    <i class="fas fa-trash"></i>
                                                </span>
                                            <?php else: ?>
                                                <a href="?delete=<?php echo $product['id']; ?>" 
                                                   class="btn-small btn-delete"
                                                   onclick="return confirm('Delete this product? This action cannot be undone.')">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            <?php endif; ?>
                                            
                                            <a href="../product-detail.php?id=<?php echo $product['id']; ?>" 
                                               target="_blank" class="btn-small btn-view">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8" style="text-align: center; padding: 50px;">
                                        <i class="fas fa-box-open" style="font-size: 3rem; color: #bdc3c7;"></i>
                                        <p style="margin-top: 15px;">No products found</p>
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
                    <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo urlencode($category_filter); ?>&stock=<?php echo urlencode($stock_filter); ?>" 
                       class="page-link <?php echo $i == $page ? 'active' : ''; ?>">
                        <?php echo $i; ?>
                    </a>
                <?php endfor; ?>
            </div>
            <?php endif; ?>
        </main>
    </div>

    <!-- Add/Edit Product Modal -->
    <div id="productModal" class="modal" style="display: <?php echo $edit_product ? 'flex' : 'none'; ?>;">
        <div class="modal-content">
            <div class="modal-header">
                <h3><?php echo $edit_product ? 'Edit Product' : 'Add New Product'; ?></h3>
                <span class="close" onclick="closeModal()">&times;</span>
            </div>
            
            <form method="POST" enctype="multipart/form-data" id="productForm">
                <?php if($edit_product): ?>
                    <input type="hidden" name="id" value="<?php echo $edit_product['id']; ?>">
                    <input type="hidden" name="existing_images" id="existing_images" value='<?php echo $edit_product['images']; ?>'>
                    <input type="hidden" name="deleted_images" id="deleted_images" value="">
                <?php endif; ?>
                
                <div class="form-grid">
                    <div class="form-group full-width">
                        <label>Product Name</label>
                        <input type="text" name="name" required 
                               value="<?php echo $edit_product ? htmlspecialchars($edit_product['name']) : ''; ?>">
                    </div>
                    
                    <div class="form-group full-width">
                        <label>Description</label>
                        <textarea name="description" rows="4" required><?php echo $edit_product ? htmlspecialchars($edit_product['description']) : ''; ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label>Price (NPR)</label>
                        <input type="number" name="price" step="0.01" min="0" required 
                               value="<?php echo $edit_product ? $edit_product['price'] : ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label>Stock Quantity</label>
                        <input type="number" name="stock" min="0" required 
                               value="<?php echo $edit_product ? $edit_product['stock'] : ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label>Category</label>
                        <input type="text" name="category" list="categories" 
                               value="<?php echo $edit_product ? htmlspecialchars($edit_product['category']) : ''; ?>">
                        <datalist id="categories">
                            <?php 
                            mysqli_data_seek($categories_result, 0);
                            while($cat = mysqli_fetch_assoc($categories_result)): 
                            ?>
                                <option value="<?php echo $cat['category']; ?>">
                            <?php endwhile; ?>
                        </datalist>
                    </div>
                    
                    <div class="form-group full-width">
                        <label>Product Images (Max 6 images)</label>
                        
                        <!-- Existing Images Preview -->
                        <?php if($edit_product && !empty($edit_product['images_array'])): ?>
                            <div class="image-preview-grid" id="existingImagesGrid">
                                <?php foreach($edit_product['images_array'] as $img): ?>
                                    <div class="image-preview-item" data-image="<?php echo $img; ?>">
                                        <img src="../assets/images/products/<?php echo $img; ?>" alt="Product">
                                        <span class="remove-image" onclick="removeExistingImage(this)">×</span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        
                        <!-- New Images Preview -->
                        <div class="image-preview-grid" id="newImagesPreview"></div>
                        
                        <!-- Image Upload Area -->
                        <div class="image-upload-section" onclick="document.getElementById('imageUpload').click()">
                            <i class="fas fa-cloud-upload-alt"></i>
                            <p>Click to upload images (Max 6 total)</p>
                            <p class="image-counter"><span id="imageCount"><?php echo $edit_product ? count($edit_product['images_array']) : 0; ?></span>/6 images</p>
                        </div>
                        
                        <input type="file" name="<?php echo $edit_product ? 'new_images[]' : 'images[]'; ?>" 
                               id="imageUpload" accept="image/*" multiple style="display: none;" 
                               onchange="previewNewImages(this)">
                        
                        <small>Supported formats: JPG, PNG, GIF, WEBP (Max 5MB per image)</small>
                    </div>
                </div>
                
                <div style="display: flex; gap: 10px; margin-top: 20px;">
                    <button type="submit" name="<?php echo $edit_product ? 'edit_product' : 'add_product'; ?>" 
                            class="btn btn-primary" style="flex: 1;">
                        <i class="fas fa-save"></i> <?php echo $edit_product ? 'Update Product' : 'Save Product'; ?>
                    </button>
                    <button type="button" onclick="closeModal()" class="btn btn-secondary">
                        Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Store deleted images
        let deletedImages = [];
        
        // Toggle all checkboxes
        function toggleAll(source) {
            checkboxes = document.getElementsByClassName('product-checkbox');
            for(var i=0; i<checkboxes.length; i++) {
                if (!checkboxes[i].disabled) {
                    checkboxes[i].checked = source.checked;
                }
            }
        }
        
        // Show add modal
        function showAddModal() {
            window.location.href = 'manage_products.php?add=1';
        }
        
        // Close modal
        function closeModal() {
            window.location.href = 'manage_products.php';
        }
        
        // Preview new images
        function previewNewImages(input) {
            const previewGrid = document.getElementById('newImagesPreview');
            const existingCount = <?php echo $edit_product ? count($edit_product['images_array']) : 0; ?>;
            const totalCount = existingCount + input.files.length;
            
            if (totalCount > 6) {
                alert('Maximum 6 images allowed. You already have ' + existingCount + ' images.');
                input.value = '';
                return;
            }
            
            previewGrid.innerHTML = '';
            
            for (let i = 0; i < input.files.length; i++) {
                const file = input.files[i];
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    const previewItem = document.createElement('div');
                    previewItem.className = 'image-preview-item';
                    previewItem.innerHTML = `
                        <img src="${e.target.result}" alt="Preview">
                        <span class="remove-image" onclick="removeNewImage(this)">×</span>
                    `;
                    previewGrid.appendChild(previewItem);
                }
                
                reader.readAsDataURL(file);
            }
            
            document.getElementById('imageCount').textContent = totalCount;
        }
        
        // Remove existing image
        function removeExistingImage(element) {
            if (confirm('Remove this image?')) {
                const previewItem = element.closest('.image-preview-item');
                const imageName = previewItem.dataset.image;
                deletedImages.push(imageName);
                document.getElementById('deleted_images').value = deletedImages.join(',');
                previewItem.remove();
                
                const currentCount = document.querySelectorAll('#existingImagesGrid .image-preview-item').length;
                const newCount = document.querySelectorAll('#newImagesPreview .image-preview-item').length;
                document.getElementById('imageCount').textContent = currentCount + newCount;
            }
        }
        
        // Remove new image
        function removeNewImage(element) {
            const previewItem = element.closest('.image-preview-item');
            previewItem.remove();
            
            // Update file input
            const fileInput = document.getElementById('imageUpload');
            const dt = new DataTransfer();
            
            for (let i = 0; i < fileInput.files.length; i++) {
                if (i !== Array.from(previewItem.parentNode.children).indexOf(previewItem)) {
                    dt.items.add(fileInput.files[i]);
                }
            }
            
            fileInput.files = dt.files;
            
            const existingCount = <?php echo $edit_product ? count($edit_product['images_array']) : 0; ?>;
            const newCount = document.querySelectorAll('#newImagesPreview .image-preview-item').length;
            document.getElementById('imageCount').textContent = existingCount + newCount - deletedImages.length;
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