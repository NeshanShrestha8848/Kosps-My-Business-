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
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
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
        
        $query = "INSERT INTO products (name, description, price, category, stock, images, created_at) 
                  VALUES ('$name', '$description', $price, '$category', $stock, '$images_json', NOW())";
        
        if (mysqli_query($conn, $query)) {
            $product_id = mysqli_insert_id($conn);
            $message = "Product added successfully with ID: #$product_id and " . count($uploaded_images) . " images!";
            
            // Clear POST data to reset form
            $_POST = array();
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

// Get all categories for dropdown
$categories_query = "SELECT DISTINCT category FROM products WHERE category IS NOT NULL AND category != '' ORDER BY category";
$categories_result = mysqli_query($conn, $categories_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add New Product - Admin Dashboard</title>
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
            max-width: 800px;
            margin: 0 auto;
        }

        .form-container h3 {
            color: #2c3e50;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid #ecf0f1;
            font-size: 1.3rem;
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

        .form-group input[type="number"] {
            -moz-appearance: textfield;
        }

        .form-group input[type="number"]::-webkit-outer-spin-button,
        .form-group input[type="number"]::-webkit-inner-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }

        /* Image Upload Section */
        .image-upload-section {
            border: 2px dashed #c9a96b;
            padding: 30px;
            border-radius: 8px;
            text-align: center;
            margin-bottom: 20px;
            cursor: pointer;
            transition: all 0.3s;
            background: #f8f9fa;
        }

        .image-upload-section:hover {
            background: rgba(201, 169, 107, 0.1);
            border-color: #b89456;
        }

        .image-upload-section i {
            font-size: 3rem;
            color: #c9a96b;
            margin-bottom: 10px;
        }

        .image-upload-section p {
            color: #7f8c8d;
            margin-bottom: 5px;
        }

        .image-counter {
            font-size: 0.9rem;
            color: #2c3e50;
            font-weight: 600;
        }

        .image-counter span {
            color: #c9a96b;
            font-size: 1.2rem;
        }

        /* Image Preview Grid */
        .image-preview-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));
            gap: 15px;
            margin-top: 20px;
            margin-bottom: 20px;
        }

        .image-preview-item {
            position: relative;
            border: 1px solid #ecf0f1;
            border-radius: 8px;
            overflow: hidden;
            aspect-ratio: 1;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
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
            width: 24px;
            height: 24px;
            background: #e74c3c;
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.9rem;
            cursor: pointer;
            transition: all 0.3s;
            border: 2px solid white;
        }

        .image-preview-item .remove-image:hover {
            background: #c0392b;
            transform: scale(1.1);
        }

        .image-preview-item .image-name {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            background: rgba(0,0,0,0.7);
            color: white;
            padding: 3px;
            font-size: 0.7rem;
            text-align: center;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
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
        }

        /* Help Text */
        .help-text {
            font-size: 0.85rem;
            color: #7f8c8d;
            margin-top: 5px;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .help-text i {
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
            
            .form-grid {
                grid-template-columns: 1fr;
            }
            
            .form-group.full-width {
                grid-column: span 1;
            }
            
            .form-actions {
                flex-direction: column;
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
                <li><a href="manage_users.php"><i class="fas fa-users"></i> Manage Users</a></li>
                <li><a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </nav>
        
        <!-- Main Content -->
        <main class="admin-content">
            <header class="admin-header">
                <h2><i class="fas fa-plus-circle"></i> Add New Product</h2>
                <div class="header-actions">
                    <a href="manage_products.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Back to Products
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
            
            <!-- Add Product Form -->
            <div class="form-container">
                <h3><i class="fas fa-info-circle"></i> Product Information</h3>
                
                <form method="POST" enctype="multipart/form-data" id="productForm">
                    <div class="form-grid">
                        <div class="form-group full-width">
                            <label>
                                <i class="fas fa-tag"></i> Product Name *
                            </label>
                            <input type="text" name="name" required 
                                   value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>"
                                   placeholder="Enter product name">
                        </div>
                        
                        <div class="form-group full-width">
                            <label>
                                <i class="fas fa-align-left"></i> Description *
                            </label>
                            <textarea name="description" rows="5" required 
                                      placeholder="Enter product description"><?php echo isset($_POST['description']) ? htmlspecialchars($_POST['description']) : ''; ?></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label>
                                <i class="fas fa-rupee-sign"></i> Price (NPR) *
                            </label>
                            <input type="number" name="price" step="0.01" min="0" required 
                                   value="<?php echo isset($_POST['price']) ? $_POST['price'] : ''; ?>"
                                   placeholder="0.00">
                        </div>
                        
                        <div class="form-group">
                            <label>
                                <i class="fas fa-cubes"></i> Stock Quantity *
                            </label>
                            <input type="number" name="stock" min="0" required 
                                   value="<?php echo isset($_POST['stock']) ? $_POST['stock'] : '0'; ?>"
                                   placeholder="0">
                        </div>
                        
                        <div class="form-group full-width">
                            <label>
                                <i class="fas fa-folder"></i> Category
                            </label>
                            <input type="text" name="category" list="categories" 
                                   value="<?php echo isset($_POST['category']) ? htmlspecialchars($_POST['category']) : ''; ?>"
                                   placeholder="Enter or select category">
                            <datalist id="categories">
                                <?php 
                                if ($categories_result && mysqli_num_rows($categories_result) > 0) {
                                    mysqli_data_seek($categories_result, 0);
                                    while($cat = mysqli_fetch_assoc($categories_result)): 
                                ?>
                                    <option value="<?php echo htmlspecialchars($cat['category']); ?>">
                                <?php 
                                    endwhile;
                                } 
                                ?>
                            </datalist>
                            <div class="help-text">
                                <i class="fas fa-info-circle"></i>
                                You can enter a new category or select from existing ones
                            </div>
                        </div>
                        
                        <div class="form-group full-width">
                            <label>
                                <i class="fas fa-images"></i> Product Images (Max 6 images)
                            </label>
                            
                            <!-- Image Preview Grid -->
                            <div class="image-preview-grid" id="imagePreviewGrid"></div>
                            
                            <!-- Image Upload Area -->
                            <div class="image-upload-section" onclick="document.getElementById('imageUpload').click()">
                                <i class="fas fa-cloud-upload-alt"></i>
                                <p>Click to upload images</p>
                                <p class="image-counter">
                                    <span id="imageCount">0</span>/6 images selected
                                </p>
                                <div class="help-text">
                                    <i class="fas fa-info-circle"></i>
                                    Supported: JPG, PNG, GIF, WEBP (Max 5MB each)
                                </div>
                            </div>
                            
                            <input type="file" name="images[]" id="imageUpload" 
                                   accept="image/jpeg,image/png,image/gif,image/webp" 
                                   multiple style="display: none;" onchange="handleImageSelect(this)">
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" name="add_product" class="btn btn-primary">
                            <i class="fas fa-save"></i> Save Product
                        </button>
                        <button type="reset" class="btn btn-secondary" onclick="resetForm()">
                            <i class="fas fa-undo"></i> Reset
                        </button>
                        <a href="manage_products.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Cancel
                        </a>
                    </div>
                </form>
            </div>
            
           
        </main>
    </div>

    <script>
        // Store selected files
        let selectedFiles = [];
        
        // Handle image selection
        function handleImageSelect(input) {
            const files = Array.from(input.files);
            const totalImages = selectedFiles.length + files.length;
            
            // Check if total exceeds 6
            if (totalImages > 6) {
                alert('Maximum 6 images allowed. You already have ' + selectedFiles.length + ' images selected.');
                input.value = '';
                return;
            }
            
            // Validate each file
            for (let file of files) {
                // Check file type
                const validTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
                if (!validTypes.includes(file.type)) {
                    alert('Invalid file type: ' + file.name + '. Only JPG, PNG, GIF, WEBP allowed.');
                    input.value = '';
                    return;
                }
                
                // Check file size (5MB)
                if (file.size > 5 * 1024 * 1024) {
                    alert('File too large: ' + file.name + '. Maximum size is 5MB.');
                    input.value = '';
                    return;
                }
                
                selectedFiles.push(file);
            }
            
            updatePreview();
            
            // Clear input to allow selecting same files again
            input.value = '';
        }
        
        // Update image preview
        function updatePreview() {
            const previewGrid = document.getElementById('imagePreviewGrid');
            previewGrid.innerHTML = '';
            
            for (let i = 0; i < selectedFiles.length; i++) {
                const file = selectedFiles[i];
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    const previewItem = document.createElement('div');
                    previewItem.className = 'image-preview-item';
                    previewItem.innerHTML = `
                        <img src="${e.target.result}" alt="Preview">
                        <span class="remove-image" onclick="removeImage(${i})">×</span>
                        <div class="image-name">${file.name.substring(0, 15)}${file.name.length > 15 ? '...' : ''}</div>
                    `;
                    previewGrid.appendChild(previewItem);
                }
                
                reader.readAsDataURL(file);
            }
            
            document.getElementById('imageCount').textContent = selectedFiles.length;
            
            // Update the actual file input
            updateFileInput();
        }
        
        // Remove image
        function removeImage(index) {
            selectedFiles.splice(index, 1);
            updatePreview();
        }
        
        // Update file input with selected files
        function updateFileInput() {
            const fileInput = document.getElementById('imageUpload');
            const dt = new DataTransfer();
            
            for (let file of selectedFiles) {
                dt.items.add(file);
            }
            
            fileInput.files = dt.files;
        }
        
        // Reset form
        function resetForm() {
            if (confirm('Reset all fields? This will clear all entered data.')) {
                document.getElementById('productForm').reset();
                selectedFiles = [];
                updatePreview();
            }
        }
        
        // Form validation before submit
        document.getElementById('productForm').addEventListener('submit', function(e) {
            const name = document.querySelector('input[name="name"]').value.trim();
            const price = document.querySelector('input[name="price"]').value;
            
            if (!name) {
                e.preventDefault();
                alert('Please enter product name');
                return;
            }
            
            if (!price || price <= 0) {
                e.preventDefault();
                alert('Please enter a valid price');
                return;
            }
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
    </script>
</body>
</html>