<?php
require_once '../includes/config.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit();
}

$message = '';
$error = '';

// Handle Add Offer
if (isset($_POST['add_offer'])) {
    $title = sanitize($_POST['title']);
    $description = sanitize($_POST['description']);
    $discount_type = sanitize($_POST['discount_type']);
    $discount_value = (float)$_POST['discount_value'];
    $coupon_code = !empty($_POST['coupon_code']) ? strtoupper(sanitize($_POST['coupon_code'])) : 'NULL';
    $start_date = sanitize($_POST['start_date']);
    $end_date = sanitize($_POST['end_date']);
    $position = sanitize($_POST['position']);
    $status = sanitize($_POST['status']);
    $bg_color = sanitize($_POST['bg_color']);
    $bg_color_dark = sanitize($_POST['bg_color_dark']);
    $link_url = sanitize($_POST['link_url']);
    $btn_text = sanitize($_POST['btn_text']);
    
    // Handle image upload
    $banner_image = '';
    if (isset($_FILES['banner_image']) && $_FILES['banner_image']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $filename = $_FILES['banner_image']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        if (in_array($ext, $allowed)) {
            $new_filename = 'offer_' . time() . '_' . uniqid() . '.' . $ext;
            $upload_path = '../assets/images/offers/' . $new_filename;
            
            // Create directory if not exists
            $offer_dir = '../assets/images/offers/';
            if (!file_exists($offer_dir)) {
                mkdir($offer_dir, 0777, true);
            }
            
            if (move_uploaded_file($_FILES['banner_image']['tmp_name'], $upload_path)) {
                $banner_image = $new_filename;
            } else {
                $error = "Failed to upload banner image";
            }
        } else {
            $error = "Invalid file type. Only JPG, PNG, GIF, WEBP allowed";
        }
    }
    
    if (empty($error)) {
        $query = "INSERT INTO offers (title, description, discount_type, discount_value, 
                  coupon_code, banner_image, start_date, end_date, position, status, 
                  bg_color, bg_color_dark, link_url, btn_text, created_at) 
                  VALUES ('$title', '$description', '$discount_type', $discount_value, 
                  $coupon_code, '$banner_image', '$start_date', '$end_date', '$position', '$status',
                  '$bg_color', '$bg_color_dark', '$link_url', '$btn_text', NOW())";
        
        if (mysqli_query($conn, $query)) {
            $message = "Offer added successfully!";
        } else {
            $error = "Error adding offer: " . mysqli_error($conn);
        }
    }
}

// Handle Edit Offer
if (isset($_POST['edit_offer'])) {
    $id = (int)$_POST['id'];
    $title = sanitize($_POST['title']);
    $description = sanitize($_POST['description']);
    $discount_type = sanitize($_POST['discount_type']);
    $discount_value = (float)$_POST['discount_value'];
    $coupon_code = !empty($_POST['coupon_code']) ? strtoupper(sanitize($_POST['coupon_code'])) : 'NULL';
    $start_date = sanitize($_POST['start_date']);
    $end_date = sanitize($_POST['end_date']);
    $position = sanitize($_POST['position']);
    $status = sanitize($_POST['status']);
    $bg_color = sanitize($_POST['bg_color']);
    $bg_color_dark = sanitize($_POST['bg_color_dark']);
    $link_url = sanitize($_POST['link_url']);
    $btn_text = sanitize($_POST['btn_text']);
    
    // Handle image upload
    $banner_image = $_POST['existing_image'];
    if (isset($_FILES['banner_image']) && $_FILES['banner_image']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $filename = $_FILES['banner_image']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        if (in_array($ext, $allowed)) {
            $new_filename = 'offer_' . time() . '_' . uniqid() . '.' . $ext;
            $upload_path = '../assets/images/offers/' . $new_filename;
            
            if (move_uploaded_file($_FILES['banner_image']['tmp_name'], $upload_path)) {
                // Delete old image
                if (!empty($banner_image) && file_exists('../assets/images/offers/' . $banner_image)) {
                    unlink('../assets/images/offers/' . $banner_image);
                }
                $banner_image = $new_filename;
            }
        }
    }
    
    $query = "UPDATE offers SET 
              title = '$title',
              description = '$description',
              discount_type = '$discount_type',
              discount_value = $discount_value,
              coupon_code = $coupon_code,
              banner_image = '$banner_image',
              start_date = '$start_date',
              end_date = '$end_date',
              position = '$position',
              status = '$status',
              bg_color = '$bg_color',
              bg_color_dark = '$bg_color_dark',
              link_url = '$link_url',
              btn_text = '$btn_text',
              updated_at = NOW()
              WHERE id = $id";
    
    if (mysqli_query($conn, $query)) {
        $message = "Offer updated successfully!";
    } else {
        $error = "Error updating offer: " . mysqli_error($conn);
    }
}

// Handle Delete Offer
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    
    // Get image to delete
    $img_query = "SELECT banner_image FROM offers WHERE id = $id";
    $img_result = mysqli_query($conn, $img_query);
    $offer = mysqli_fetch_assoc($img_result);
    
    $delete_query = "DELETE FROM offers WHERE id = $id";
    if (mysqli_query($conn, $delete_query)) {
        // Delete image file
        if (!empty($offer['banner_image']) && file_exists('../assets/images/offers/' . $offer['banner_image'])) {
            unlink('../assets/images/offers/' . $offer['banner_image']);
        }
        $message = "Offer deleted successfully!";
    } else {
        $error = "Error deleting offer: " . mysqli_error($conn);
    }
}

// Handle Bulk Delete
if (isset($_POST['bulk_delete']) && isset($_POST['selected_offers'])) {
    $selected = $_POST['selected_offers'];
    $ids = implode(',', array_map('intval', $selected));
    
    // Get images to delete
    $img_query = "SELECT banner_image FROM offers WHERE id IN ($ids)";
    $img_result = mysqli_query($conn, $img_query);
    while ($row = mysqli_fetch_assoc($img_result)) {
        if (!empty($row['banner_image']) && file_exists('../assets/images/offers/' . $row['banner_image'])) {
            unlink('../assets/images/offers/' . $row['banner_image']);
        }
    }
    
    $query = "DELETE FROM offers WHERE id IN ($ids)";
    if (mysqli_query($conn, $query)) {
        $message = "Selected offers deleted successfully!";
    } else {
        $error = "Error deleting offers: " . mysqli_error($conn);
    }
}

// Get edit data
$edit_offer = null;
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    $edit_query = "SELECT * FROM offers WHERE id = $edit_id";
    $edit_result = mysqli_query($conn, $edit_query);
    $edit_offer = mysqli_fetch_assoc($edit_result);
}

// Get all offers
$offers_query = "SELECT * FROM offers ORDER BY 
                 CASE 
                    WHEN status = 'active' AND start_date <= NOW() AND end_date >= NOW() THEN 1
                    WHEN status = 'active' AND start_date > NOW() THEN 2
                    ELSE 3
                 END,
                 start_date DESC";
$offers_result = mysqli_query($conn, $offers_query);

// Get active coupons for dropdown
$coupons_query = "SELECT id, code FROM coupons WHERE status = 'active' AND end_date >= NOW() ORDER BY code";
$coupons_result = mysqli_query($conn, $coupons_query);

// Pagination
$offers_per_page = 12;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $offers_per_page;

// Get total count
$count_query = "SELECT COUNT(*) as total FROM offers";
$count_result = mysqli_query($conn, $count_query);
$total_offers = mysqli_fetch_assoc($count_result)['total'];
$total_pages = ceil($total_offers / $offers_per_page);

// Get offers for current page
$offers_page_query = "SELECT * FROM offers ORDER BY created_at DESC LIMIT $offset, $offers_per_page";
$offers_page_result = mysqli_query($conn, $offers_page_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Offers - Admin Dashboard</title>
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

        /* Form Styles */
        .form-popup {
            background: white;
            padding: 30px;
            border-radius: 15px;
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
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .admin-form h3 i {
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
            font-weight: 600;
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

        .form-group small {
            display: block;
            margin-top: 5px;
            color: #7f8c8d;
            font-size: 0.8rem;
        }

        .color-input-group {
            display: flex;
            gap: 10px;
            align-items: center;
        }

        .color-input-group input[type="color"] {
            width: 60px;
            height: 45px;
            padding: 5px;
        }

        .image-preview {
            max-width: 200px;
            max-height: 100px;
            object-fit: cover;
            border-radius: 8px;
            margin-top: 10px;
            border: 2px solid #ecf0f1;
        }

        .image-preview.large {
            max-width: 100%;
            max-height: 200px;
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

        /* Offers Grid */
        .offers-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 25px;
            margin-top: 30px;
        }

        .offer-card {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transition: all 0.3s;
            position: relative;
            border: 1px solid rgba(201, 169, 107, 0.2);
        }

        .offer-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }

        .offer-badge {
            position: absolute;
            top: 15px;
            right: 15px;
            padding: 5px 15px;
            border-radius: 30px;
            font-size: 0.8rem;
            font-weight: 600;
            z-index: 2;
        }

        .offer-badge.active {
            background: #27ae60;
            color: white;
        }

        .offer-badge.scheduled {
            background: #f39c12;
            color: white;
        }

        .offer-badge.expired {
            background: #7f8c8d;
            color: white;
        }

        .offer-image {
            height: 150px;
            overflow: hidden;
            position: relative;
        }

        .offer-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s;
        }

        .offer-card:hover .offer-image img {
            transform: scale(1.1);
        }

        .offer-content {
            padding: 20px;
        }

        .offer-title {
            font-size: 1.2rem;
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 10px;
            padding-right: 80px;
        }

        .offer-description {
            color: #7f8c8d;
            font-size: 0.9rem;
            line-height: 1.6;
            margin-bottom: 15px;
        }

        .offer-details {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 15px;
        }

        .offer-detail-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
            font-size: 0.9rem;
        }

        .offer-detail-item:last-child {
            margin-bottom: 0;
        }

        .offer-label {
            color: #7f8c8d;
        }

        .offer-value {
            font-weight: 600;
            color: #2c3e50;
        }

        .offer-discount {
            font-size: 1.1rem;
            color: #e74c3c;
        }

        .offer-coupon {
            background: #c9a96b;
            color: white;
            padding: 3px 10px;
            border-radius: 5px;
            font-family: monospace;
            font-size: 0.9rem;
        }

        .offer-actions {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }

        .btn-edit {
            flex: 1;
            padding: 8px;
            background: #3498db;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            font-size: 0.9rem;
            text-align: center;
            transition: all 0.3s;
        }

        .btn-edit:hover {
            background: #2980b9;
        }

        .btn-delete {
            flex: 1;
            padding: 8px;
            background: #e74c3c;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            font-size: 0.9rem;
            text-align: center;
            transition: all 0.3s;
        }

        .btn-delete:hover {
            background: #c0392b;
        }

        .btn-duplicate {
            padding: 8px 12px;
            background: #f39c12;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            font-size: 0.9rem;
            transition: all 0.3s;
        }

        .btn-duplicate:hover {
            background: #e67e22;
        }

        .position-badge {
            display: inline-block;
            padding: 3px 10px;
            background: #c9a96b;
            color: white;
            border-radius: 30px;
            font-size: 0.7rem;
            font-weight: 600;
            margin-right: 5px;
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

        /* No Offers */
        .no-offers {
            text-align: center;
            padding: 60px;
            background: white;
            border-radius: 15px;
        }

        .no-offers i {
            font-size: 4rem;
            color: #bdc3c7;
            margin-bottom: 20px;
        }

        .no-offers p {
            color: #7f8c8d;
            font-size: 1.1rem;
        }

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
            
            .offers-grid {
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
        <nav class="admin-sidebar">
            <div class="sidebar-header">
                <h3>Admin Panel</h3>
            </div>
            <ul class="sidebar-menu">
                <li><a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li><a href="manage_orders.php"><i class="fas fa-shopping-cart"></i> Manage Orders</a></li>
                <li><a href="manage_products.php"><i class="fas fa-chair"></i> Manage Products</a></li>
                <li><a href="custom-orders.php"><i class="fas fa-pencil-ruler"></i> Custom Orders</a></li>
                <li><a href="categories.php"><i class="fas fa-tags"></i> Categories</a></li>
                <li><a href="coupons.php"><i class="fas fa-ticket-alt"></i> Coupons</a></li>
                <li><a href="offers.php" class="active"><i class="fas fa-gift"></i> Offers</a></li>
                <li><a href="manage_users.php"><i class="fas fa-users"></i> Manage Users</a></li>
                <li><a href="reports.php"><i class="fas fa-chart-bar"></i> Reports</a></li>
                <li><a href="settings.php"><i class="fas fa-cog"></i> Settings</a></li>
                <li><a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </nav>
        
        <main class="admin-content">
            <header class="admin-header">
                <h2><i class="fas fa-gift"></i> Manage Offers & Promotions</h2>
                <div class="header-actions">
                    <button onclick="showAddForm()" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Add New Offer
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
            
            <!-- Add/Edit Offer Form -->
            <div id="offerForm" class="form-popup" style="display: <?php echo (isset($_GET['add']) || $edit_offer) ? 'block' : 'none'; ?>;">
                <form method="POST" enctype="multipart/form-data" class="admin-form">
                    <h3><i class="fas fa-<?php echo $edit_offer ? 'edit' : 'plus'; ?>"></i> 
                        <?php echo $edit_offer ? 'Edit Offer' : 'Create New Offer'; ?>
                    </h3>
                    
                    <?php if($edit_offer): ?>
                        <input type="hidden" name="id" value="<?php echo $edit_offer['id']; ?>">
                        <input type="hidden" name="existing_image" value="<?php echo $edit_offer['banner_image']; ?>">
                    <?php endif; ?>
                    
                    <div class="form-grid">
                        <div class="form-group full-width">
                            <label><i class="fas fa-heading"></i> Offer Title *</label>
                            <input type="text" name="title" required 
                                   value="<?php echo $edit_offer ? htmlspecialchars($edit_offer['title']) : ''; ?>"
                                   placeholder="e.g., Summer Sale 2024">
                        </div>
                        
                        <div class="form-group full-width">
                            <label><i class="fas fa-align-left"></i> Description</label>
                            <textarea name="description" rows="3" 
                                      placeholder="Brief description of the offer"><?php echo $edit_offer ? htmlspecialchars($edit_offer['description']) : ''; ?></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label><i class="fas fa-percent"></i> Discount Type</label>
                            <select name="discount_type">
                                <option value="percentage" <?php echo ($edit_offer && $edit_offer['discount_type'] == 'percentage') ? 'selected' : ''; ?>>Percentage (%)</option>
                                <option value="fixed" <?php echo ($edit_offer && $edit_offer['discount_type'] == 'fixed') ? 'selected' : ''; ?>>Fixed Amount (NPR)</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label><i class="fas fa-calculator"></i> Discount Value *</label>
                            <input type="number" name="discount_value" step="0.01" min="0" required 
                                   value="<?php echo $edit_offer ? $edit_offer['discount_value'] : ''; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label><i class="fas fa-ticket-alt"></i> Associated Coupon</label>
                            <select name="coupon_code">
                                <option value="">No Coupon (Show on banner)</option>
                                <?php 
                                if ($coupons_result && mysqli_num_rows($coupons_result) > 0) {
                                    mysqli_data_seek($coupons_result, 0);
                                    while($coupon = mysqli_fetch_assoc($coupons_result)) {
                                        $selected = ($edit_offer && $edit_offer['coupon_code'] == $coupon['code']) ? 'selected' : '';
                                        echo "<option value=\"{$coupon['code']}\" $selected>{$coupon['code']}</option>";
                                    }
                                }
                                ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label><i class="fas fa-map-pin"></i> Display Position</label>
                            <select name="position">
                                <option value="home_top" <?php echo ($edit_offer && $edit_offer['position'] == 'home_top') ? 'selected' : ''; ?>>Home Page - Top Banner</option>
                                <option value="home_middle" <?php echo ($edit_offer && $edit_offer['position'] == 'home_middle') ? 'selected' : ''; ?>>Home Page - Middle Banner</option>
                                <option value="home_bottom" <?php echo ($edit_offer && $edit_offer['position'] == 'home_bottom') ? 'selected' : ''; ?>>Home Page - Bottom Banner</option>
                                <option value="sidebar" <?php echo ($edit_offer && $edit_offer['position'] == 'sidebar') ? 'selected' : ''; ?>>Sidebar</option>
                                <option value="popup" <?php echo ($edit_offer && $edit_offer['position'] == 'popup') ? 'selected' : ''; ?>>Popup Modal</option>
                                <option value="category" <?php echo ($edit_offer && $edit_offer['position'] == 'category') ? 'selected' : ''; ?>>Category Pages</option>
                                <option value="product" <?php echo ($edit_offer && $edit_offer['position'] == 'product') ? 'selected' : ''; ?>>Product Pages</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label><i class="fas fa-link"></i> Link URL</label>
                            <input type="text" name="link_url" 
                                   value="<?php echo $edit_offer ? htmlspecialchars($edit_offer['link_url']) : ''; ?>"
                                   placeholder="e.g., products.php?category=sale">
                        </div>
                        
                        <div class="form-group">
                            <label><i class="fas fa-button"></i> Button Text</label>
                            <input type="text" name="btn_text" 
                                   value="<?php echo $edit_offer ? htmlspecialchars($edit_offer['btn_text']) : ''; ?>"
                                   placeholder="Shop Now">
                        </div>
                        
                        <div class="form-group">
                            <label><i class="fas fa-palette"></i> Background Color</label>
                            <div class="color-input-group">
                                <input type="color" name="bg_color" 
                                       value="<?php echo $edit_offer ? $edit_offer['bg_color'] : '#c9a96b'; ?>">
                                <input type="color" name="bg_color_dark" 
                                       value="<?php echo $edit_offer ? $edit_offer['bg_color_dark'] : '#b89456'; ?>">
                            </div>
                            <small>Primary and gradient colors</small>
                        </div>
                        
                        <div class="form-group">
                            <label><i class="fas fa-calendar-alt"></i> Start Date *</label>
                            <input type="datetime-local" name="start_date" required 
                                   value="<?php echo $edit_offer ? date('Y-m-d\TH:i', strtotime($edit_offer['start_date'])) : ''; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label><i class="fas fa-calendar-check"></i> End Date *</label>
                            <input type="datetime-local" name="end_date" required 
                                   value="<?php echo $edit_offer ? date('Y-m-d\TH:i', strtotime($edit_offer['end_date'])) : ''; ?>">
                        </div>
                        
                        <div class="form-group full-width">
                            <label><i class="fas fa-image"></i> Banner Image</label>
                            <input type="file" name="banner_image" accept="image/*" onchange="previewImage(this)">
                            <?php if($edit_offer && $edit_offer['banner_image']): ?>
                                <div>
                                    <img src="../assets/images/offers/<?php echo $edit_offer['banner_image']; ?>" 
                                         class="image-preview large" id="imagePreview">
                                </div>
                            <?php else: ?>
                                <div>
                                    <img src="../assets/images/offers/default-offer.jpg" 
                                         class="image-preview large" id="imagePreview">
                                </div>
                            <?php endif; ?>
                            <small>Recommended size: 1200x400 pixels</small>
                        </div>
                        
                        <div class="form-group">
                            <label><i class="fas fa-power-off"></i> Status</label>
                            <select name="status">
                                <option value="active" <?php echo ($edit_offer && $edit_offer['status'] == 'active') ? 'selected' : ''; ?>>Active</option>
                                <option value="inactive" <?php echo ($edit_offer && $edit_offer['status'] == 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" name="<?php echo $edit_offer ? 'edit_offer' : 'add_offer'; ?>" class="btn-save">
                            <i class="fas fa-save"></i> <?php echo $edit_offer ? 'Update Offer' : 'Save Offer'; ?>
                        </button>
                        <a href="offers.php" class="btn-cancel">
                            <i class="fas fa-times"></i> Cancel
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
                    <button type="submit" name="bulk_delete" class="btn btn-danger" 
                            onclick="return confirm('Delete selected offers?')">
                        <i class="fas fa-trash"></i> Delete Selected
                    </button>
                </div>
                
                <!-- Offers Grid -->
                <div class="offers-grid">
                    <?php if($offers_page_result && mysqli_num_rows($offers_page_result) > 0): ?>
                        <?php while($offer = mysqli_fetch_assoc($offers_page_result)): 
                            $now = date('Y-m-d H:i:s');
                            if ($offer['status'] == 'active' && $offer['start_date'] <= $now && $offer['end_date'] >= $now) {
                                $status_class = 'active';
                                $status_text = 'Active';
                            } elseif ($offer['status'] == 'active' && $offer['start_date'] > $now) {
                                $status_class = 'scheduled';
                                $status_text = 'Scheduled';
                            } else {
                                $status_class = 'expired';
                                $status_text = 'Expired';
                            }
                        ?>
                            <div class="offer-card">
                                <input type="checkbox" name="selected_offers[]" value="<?php echo $offer['id']; ?>" 
                                       class="offer-checkbox" style="position: absolute; top: 15px; left: 15px; z-index: 3;">
                                
                                <span class="offer-badge <?php echo $status_class; ?>"><?php echo $status_text; ?></span>
                                
                                <div class="offer-image">
                                    <img src="../assets/images/offers/<?php echo $offer['banner_image'] ?: 'default-offer.jpg'; ?>" 
                                         alt="<?php echo htmlspecialchars($offer['title']); ?>">
                                </div>
                                
                                <div class="offer-content">
                                    <h3 class="offer-title"><?php echo htmlspecialchars($offer['title']); ?></h3>
                                    <p class="offer-description"><?php echo htmlspecialchars($offer['description']); ?></p>
                                    
                                    <div class="offer-details">
                                        <div class="offer-detail-item">
                                            <span class="offer-label">Discount:</span>
                                            <span class="offer-value offer-discount">
                                                <?php if($offer['discount_type'] == 'percentage'): ?>
                                                    <?php echo $offer['discount_value']; ?>% OFF
                                                <?php else: ?>
                                                    NPR <?php echo number_format($offer['discount_value']); ?> OFF
                                                <?php endif; ?>
                                            </span>
                                        </div>
                                        
                                        <?php if($offer['coupon_code']): ?>
                                        <div class="offer-detail-item">
                                            <span class="offer-label">Coupon:</span>
                                            <span class="offer-value">
                                                <span class="offer-coupon"><?php echo $offer['coupon_code']; ?></span>
                                            </span>
                                        </div>
                                        <?php endif; ?>
                                        
                                        <div class="offer-detail-item">
                                            <span class="offer-label">Position:</span>
                                            <span class="offer-value">
                                                <span class="position-badge"><?php echo ucfirst(str_replace('_', ' ', $offer['position'])); ?></span>
                                            </span>
                                        </div>
                                        
                                        <div class="offer-detail-item">
                                            <span class="offer-label">Valid From:</span>
                                            <span class="offer-value"><?php echo date('M d, Y', strtotime($offer['start_date'])); ?></span>
                                        </div>
                                        
                                        <div class="offer-detail-item">
                                            <span class="offer-label">Valid Until:</span>
                                            <span class="offer-value"><?php echo date('M d, Y', strtotime($offer['end_date'])); ?></span>
                                        </div>
                                    </div>
                                    
                                    <div class="offer-actions">
                                        <a href="?edit=<?php echo $offer['id']; ?>" class="btn-edit">
                                            <i class="fas fa-edit"></i> Edit
                                        </a>
                                        <a href="?delete=<?php echo $offer['id']; ?>" 
                                           class="btn-delete"
                                           onclick="return confirm('Delete this offer?')">
                                            <i class="fas fa-trash"></i> Delete
                                        </a>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="no-offers" style="grid-column: 1/-1;">
                            <i class="fas fa-gift"></i>
                            <p>No offers found. Click "Add New Offer" to create one.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </form>
            
            <!-- Pagination -->
            <?php if($total_pages > 1): ?>
                <div class="pagination">
                    <?php for($i = 1; $i <= $total_pages; $i++): ?>
                        <a href="?page=<?php echo $i; ?>" 
                           class="page-link <?php echo $i == $page ? 'active' : ''; ?>">
                            <?php echo $i; ?>
                        </a>
                    <?php endfor; ?>
                </div>
            <?php endif; ?>
        </main>
    </div>

    <script>
        function showAddForm() {
            window.location.href = 'offers.php?add=1';
        }
        
        function previewImage(input) {
            if (input.files && input.files[0]) {
                var reader = new FileReader();
                reader.onload = function(e) {
                    document.getElementById('imagePreview').src = e.target.result;
                }
                reader.readAsDataURL(input.files[0]);
            }
        }
        
        // Toggle all checkboxes
        function toggleAll(source) {
            const checkboxes = document.getElementsByClassName('offer-checkbox');
            for(let i = 0; i < checkboxes.length; i++) {
                checkboxes[i].checked = source.checked;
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
        
        // Set default dates if not set
        document.addEventListener('DOMContentLoaded', function() {
            const startDateInput = document.querySelector('input[name="start_date"]');
            const endDateInput = document.querySelector('input[name="end_date"]');
            
            if (startDateInput && !startDateInput.value) {
                const now = new Date();
                now.setMinutes(now.getMinutes() - now.getTimezoneOffset());
                startDateInput.value = now.toISOString().slice(0, 16);
            }
            
            if (endDateInput && !endDateInput.value) {
                const future = new Date();
                future.setMonth(future.getMonth() + 1);
                future.setMinutes(future.getMinutes() - future.getTimezoneOffset());
                endDateInput.value = future.toISOString().slice(0, 16);
            }
        });
    </script>
</body>
</html>