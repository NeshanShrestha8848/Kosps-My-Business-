<?php
require_once 'includes/config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    $_SESSION['error'] = "Please login to place a custom order";
    header('Location: login.php?redirect=custom-order.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$success = '';
$error = '';

// Handle order cancellation
if (isset($_GET['cancel']) && isset($_GET['id'])) {
    $order_id = (int)$_GET['id'];
    
    // Verify the order belongs to the user and is cancellable (pending or contacted or quoted)
    $check_query = "SELECT id, status FROM custom_orders WHERE id = $order_id AND user_id = $user_id";
    $check_result = mysqli_query($conn, $check_query);
    
    if (mysqli_num_rows($check_result) > 0) {
        $order = mysqli_fetch_assoc($check_result);
        
        // Only allow cancellation if status is pending, contacted, or quoted
        if (in_array($order['status'], ['pending', 'contacted', 'quoted'])) {
            $update_query = "UPDATE custom_orders SET status = 'cancelled_by_user' WHERE id = $order_id";
            
            if (mysqli_query($conn, $update_query)) {
                $success = "Your custom order has been cancelled successfully.";
                
                // Send notification to admin
                $admin_email = "admin@omshreefurniture.com";
                $subject = "Custom Order Cancelled by User - Order #$order_id";
                $message = "A custom order has been cancelled by the user.\n\n";
                $message .= "Order ID: $order_id\n";
                $message .= "User ID: $user_id\n";
                $message .= "Previous Status: {$order['status']}\n";
                
                sendEmailNotification($admin_email, $subject, $message);
            } else {
                $error = "Error cancelling order: " . mysqli_error($conn);
            }
        } else {
            $error = "This order cannot be cancelled as it is already " . str_replace('_', ' ', $order['status']);
        }
    } else {
        $error = "Order not found or you don't have permission to cancel it.";
    }
}

// Get user details
$user_query = "SELECT * FROM users WHERE id = $user_id";
$user_result = mysqli_query($conn, $user_query);
$user = mysqli_fetch_assoc($user_result);

// Get user's custom orders
$orders_query = "SELECT * FROM custom_orders WHERE user_id = $user_id ORDER BY created_at DESC";
$orders_result = mysqli_query($conn, $orders_query);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $furniture_type = sanitize($_POST['furniture_type']);
    $material = sanitize($_POST['material']);
    $dimensions = sanitize($_POST['dimensions']);
    $color = sanitize($_POST['color']);
    $finish = sanitize($_POST['finish']);
    $quantity = (int)$_POST['quantity'];
    $description = sanitize($_POST['description']);
    $reference_images = [];
    $budget = (float)$_POST['budget'];
    $delivery_date = sanitize($_POST['delivery_date']);
    $special_instructions = sanitize($_POST['special_instructions']);
    
    // Handle multiple reference images upload (max 5)
    if (isset($_FILES['reference_images']) && !empty($_FILES['reference_images']['name'][0])) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $total_files = count($_FILES['reference_images']['name']);
        
        // Check if more than 5 images
        if ($total_files > 5) {
            $error = "Maximum 5 images allowed. You selected $total_files images.";
        } else {
            // Create directory if not exists
            $custom_dir = 'assets/images/custom-orders/';
            if (!file_exists($custom_dir)) {
                mkdir($custom_dir, 0777, true);
            }
            
            for ($i = 0; $i < $total_files; $i++) {
                $filename = $_FILES['reference_images']['name'][$i];
                $file_tmp = $_FILES['reference_images']['tmp_name'][$i];
                $file_error = $_FILES['reference_images']['error'][$i];
                $file_size = $_FILES['reference_images']['size'][$i];
                
                if ($file_error == 0) {
                    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
                    
                    // Validate file type
                    if (in_array($ext, $allowed)) {
                        // Validate file size (max 5MB)
                        if ($file_size <= 5 * 1024 * 1024) {
                            // Generate unique filename
                            $new_filename = 'custom_' . time() . '_' . uniqid() . '_' . $i . '.' . $ext;
                            $upload_path = $custom_dir . $new_filename;
                            
                            if (move_uploaded_file($file_tmp, $upload_path)) {
                                $reference_images[] = $new_filename;
                            } else {
                                $error = "Failed to upload image: $filename";
                                break;
                            }
                        } else {
                            $error = "Image $filename is too large. Max 5MB allowed.";
                            break;
                        }
                    } else {
                        $error = "Invalid file type for $filename. Only JPG, PNG, GIF, WEBP allowed.";
                        break;
                    }
                }
            }
        }
    }
    
    if (empty($error)) {
        // Convert images array to JSON for storage
        $images_json = !empty($reference_images) ? json_encode($reference_images) : '';
        
        // Generate custom order number
        $order_number = 'CUST-' . date('Ymd') . '-' . rand(1000, 9999);
        
        $query = "INSERT INTO custom_orders (
                    user_id, order_number, furniture_type, material, dimensions, 
                    color, finish, quantity, description, reference_images, 
                    budget, delivery_date, special_instructions, status, created_at
                  ) VALUES (
                    $user_id, '$order_number', '$furniture_type', '$material', '$dimensions',
                    '$color', '$finish', $quantity, '$description', '$images_json',
                    $budget, '$delivery_date', '$special_instructions', 'pending', NOW()
                  )";
        
        if (mysqli_query($conn, $query)) {
            $custom_order_id = mysqli_insert_id($conn);
            $success = "Your custom order request has been submitted successfully! Order Number: $order_number";
            
            // Send email notification to admin
            $admin_email = "admin@omshreefurniture.com";
            $subject = "New Custom Order Request - $order_number";
            $message = "A new custom order has been submitted.\n\n";
            $message .= "Order Number: $order_number\n";
            $message .= "Customer: {$user['username']}\n";
            $message .= "Furniture Type: $furniture_type\n";
            $message .= "Budget: NPR " . number_format($budget) . "\n";
            $message .= "Images uploaded: " . count($reference_images) . "\n";
            $message .= "View details: " . SITE_URL . "admin/custom-order-details.php?id=$custom_order_id";
            
            sendEmailNotification($admin_email, $subject, $message);
            
            // Clear POST data
            $_POST = array();
        } else {
            $error = "Error submitting custom order: " . mysqli_error($conn);
            
            // Delete uploaded images if database insert fails
            foreach ($reference_images as $img) {
                $img_path = 'assets/images/custom-orders/' . $img;
                if (file_exists($img_path)) {
                    unlink($img_path);
                }
            }
        }
    }
}

require_once 'includes/header.php';
?>

<div class="custom-order-page">
    <div class="container">
        <div class="page-header">
            <h1><i class="fas fa-pencil-ruler"></i> Custom Furniture Order</h1>
            <p>Tell us what you need, and we'll create it just for you</p>
        </div>
        
        <?php if($success): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <?php echo $success; ?>
            </div>
        <?php endif; ?>
        
        <?php if($error): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <!-- My Custom Orders Section -->
        <?php if(mysqli_num_rows($orders_result) > 0): ?>
        <div class="my-orders-section">
            <h2><i class="fas fa-history"></i> My Custom Orders</h2>
            <div class="orders-grid">
                <?php while($order = mysqli_fetch_assoc($orders_result)): 
                    $can_cancel = in_array($order['status'], ['pending', 'contacted', 'quoted']);
                    $status_class = str_replace('_', '-', $order['status']);
                ?>
                <div class="order-card">
                    <div class="order-header">
                        <span class="order-number"><?php echo $order['order_number']; ?></span>
                        <span class="order-status status-<?php echo $status_class; ?>">
                            <?php echo ucfirst(str_replace('_', ' ', $order['status'])); ?>
                        </span>
                    </div>
                    <div class="order-body">
                        <p><i class="fas fa-couch"></i> <?php echo ucfirst(str_replace('_', ' ', $order['furniture_type'])); ?></p>
                        <p><i class="fas fa-calendar"></i> <?php echo date('M d, Y', strtotime($order['created_at'])); ?></p>
                        <?php if($order['budget'] > 0): ?>
                            <p><i class="fas fa-money-bill-wave"></i> NPR <?php echo number_format($order['budget']); ?></p>
                        <?php endif; ?>
                    </div>
                    <div class="order-footer">
                        <a href="custom-order-details.php?id=<?php echo $order['id']; ?>" class="btn-view">View Details</a>
                        <?php if($can_cancel): ?>
                            <a href="?cancel=1&id=<?php echo $order['id']; ?>" 
                               class="btn-cancel" 
                               onclick="return confirm('Are you sure you want to cancel this order? This action cannot be undone.')">
                                Cancel Order
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
        </div>
        <?php endif; ?>
        
        <div class="custom-order-container">
            <div class="info-section">
                <div class="info-card">
                    <h3><i class="fas fa-info-circle"></i> How It Works</h3>
                    <ul class="info-list">
                        <li><i class="fas fa-check-circle"></i> Tell us about your custom furniture needs</li>
                        <li><i class="fas fa-check-circle"></i> Upload up to 5 reference images</li>
                        <li><i class="fas fa-check-circle"></i> Our design team will contact you within 24 hours</li>
                        <li><i class="fas fa-check-circle"></i> We'll provide a quote and timeline</li>
                        <li><i class="fas fa-check-circle"></i> You can cancel anytime before approval</li>
                        <li><i class="fas fa-check-circle"></i> Approve the design and we'll start production</li>
                        <li><i class="fas fa-check-circle"></i> Your custom furniture will be delivered to your home</li>
                    </ul>
                </div>
                
                <div class="info-card">
                    <h3><i class="fas fa-clock"></i> Cancellation Policy</h3>
                    <ul class="info-list">
                        <li><i class="fas fa-check-circle text-success"></i> <strong>Pending/Contacted/Quoted:</strong> You can cancel anytime</li>
                        <li><i class="fas fa-times-circle text-danger"></i> <strong>Approved/In Production:</strong> Cannot be cancelled</li>
                        <li><i class="fas fa-times-circle text-danger"></i> <strong>Completed:</strong> Order is finished</li>
                    </ul>
                </div>
                
                <div class="info-card">
                    <h3><i class="fas fa-phone-alt"></i> Need Help?</h3>
                    <p>Contact our custom design team:</p>
                    <p><i class="fas fa-phone"></i> +977 9851172919 , 9845059549</p>
                    <p><i class="fas fa-envelope"></i> kosps33@gmail.com</p>
                </div>
            </div>
            
            <div class="form-section">
                <h2>Request New Custom Order</h2>
                <form method="POST" enctype="multipart/form-data" class="custom-order-form" id="customOrderForm">
                    <div class="form-grid">
                        <div class="form-group full-width">
                            <label for="furniture_type">
                                <i class="fas fa-couch"></i> Furniture Type <span class="required">*</span>
                            </label>
                            <select name="furniture_type" id="furniture_type" required>
                                <option value="">Select furniture type</option>
                                <option value="sofa" <?php echo (isset($_POST['furniture_type']) && $_POST['furniture_type'] == 'sofa') ? 'selected' : ''; ?>>Sofa / Sectional</option>
                                <option value="bed" <?php echo (isset($_POST['furniture_type']) && $_POST['furniture_type'] == 'bed') ? 'selected' : ''; ?>>Bed</option>
                                <option value="dining" <?php echo (isset($_POST['furniture_type']) && $_POST['furniture_type'] == 'dining') ? 'selected' : ''; ?>>Dining Table & Chairs</option>
                                <option value="wardrobe" <?php echo (isset($_POST['furniture_type']) && $_POST['furniture_type'] == 'wardrobe') ? 'selected' : ''; ?>>Wardrobe / Closet</option>
                                <option value="cabinet" <?php echo (isset($_POST['furniture_type']) && $_POST['furniture_type'] == 'cabinet') ? 'selected' : ''; ?>>Cabinet / Storage</option>
                                <option value="office" <?php echo (isset($_POST['furniture_type']) && $_POST['furniture_type'] == 'office') ? 'selected' : ''; ?>>Office Furniture</option>
                                <option value="kitchen" <?php echo (isset($_POST['furniture_type']) && $_POST['furniture_type'] == 'kitchen') ? 'selected' : ''; ?>>Modular Kitchen</option>
                                <option value="other" <?php echo (isset($_POST['furniture_type']) && $_POST['furniture_type'] == 'other') ? 'selected' : ''; ?>>Other</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="material">
                                <i class="fas fa-tree"></i> Preferred Material
                            </label>
                            <input type="text" id="material" name="material" 
                                   value="<?php echo isset($_POST['material']) ? htmlspecialchars($_POST['material']) : ''; ?>"
                                   placeholder="e.g., Solid Wood, Plywood, Metal">
                        </div>
                        
                        <div class="form-group">
                            <label for="dimensions">
                                <i class="fas fa-ruler"></i> Dimensions (L x W x H)
                            </label>
                            <input type="text" id="dimensions" name="dimensions" 
                                   value="<?php echo isset($_POST['dimensions']) ? htmlspecialchars($_POST['dimensions']) : ''; ?>"
                                   placeholder="e.g., 72&quot; x 36&quot; x 30&quot;">
                        </div>
                        
                        <div class="form-group">
                            <label for="color">
                                <i class="fas fa-palette"></i> Color / Finish
                            </label>
                            <input type="text" id="color" name="color" 
                                   value="<?php echo isset($_POST['color']) ? htmlspecialchars($_POST['color']) : ''; ?>"
                                   placeholder="e.g., Walnut, White, Natural">
                        </div>
                        
                        <div class="form-group">
                            <label for="finish">
                                <i class="fas fa-brush"></i> Finish Type
                            </label>
                            <select name="finish" id="finish">
                                <option value="">Select finish</option>
                                <option value="matte" <?php echo (isset($_POST['finish']) && $_POST['finish'] == 'matte') ? 'selected' : ''; ?>>Matte</option>
                                <option value="glossy" <?php echo (isset($_POST['finish']) && $_POST['finish'] == 'glossy') ? 'selected' : ''; ?>>Glossy</option>
                                <option value="laminated" <?php echo (isset($_POST['finish']) && $_POST['finish'] == 'laminated') ? 'selected' : ''; ?>>Laminated</option>
                                <option value="polished" <?php echo (isset($_POST['finish']) && $_POST['finish'] == 'polished') ? 'selected' : ''; ?>>Polished</option>
                                <option value="natural" <?php echo (isset($_POST['finish']) && $_POST['finish'] == 'natural') ? 'selected' : ''; ?>>Natural</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="quantity">
                                <i class="fas fa-sort-numeric-up"></i> Quantity <span class="required">*</span>
                            </label>
                            <input type="number" id="quantity" name="quantity" min="1" 
                                   value="<?php echo isset($_POST['quantity']) ? (int)$_POST['quantity'] : '1'; ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="budget">
                                <i class="fas fa-money-bill-wave"></i> Budget (NPR)
                            </label>
                            <input type="number" id="budget" name="budget" step="1000" min="0"
                                   value="<?php echo isset($_POST['budget']) ? (float)$_POST['budget'] : ''; ?>"
                                   placeholder="Estimated budget">
                        </div>
                        
                        <div class="form-group">
                            <label for="delivery_date">
                                <i class="fas fa-calendar-alt"></i> Need By Date
                            </label>
                            <input type="date" id="delivery_date" name="delivery_date" 
                                   min="<?php echo date('Y-m-d', strtotime('+15 days')); ?>" 
                                   value="<?php echo isset($_POST['delivery_date']) ? $_POST['delivery_date'] : ''; ?>">
                        </div>
                        
                        <div class="form-group full-width">
                            <label for="description">
                                <i class="fas fa-align-left"></i> Detailed Description <span class="required">*</span>
                            </label>
                            <textarea id="description" name="description" rows="5" required
                                      placeholder="Please describe your custom furniture needs in detail..."><?php echo isset($_POST['description']) ? htmlspecialchars($_POST['description']) : ''; ?></textarea>
                        </div>
                        
                        <div class="form-group full-width">
                            <label for="reference_images">
                                <i class="fas fa-images"></i> Reference Images (Max 5 images)
                            </label>
                            <div class="file-upload-area" onclick="document.getElementById('reference_images').click()">
                                <i class="fas fa-cloud-upload-alt"></i>
                                <p>Click to upload reference images</p>
                                <small>Supported: JPG, PNG, GIF, WEBP (Max 5MB each, up to 5 images)</small>
                            </div>
                            <input type="file" id="reference_images" name="reference_images[]" accept="image/*" multiple style="display: none;" onchange="previewImages(this)">
                            <div class="image-counter" id="imageCounter">0/5 images selected</div>
                            <div class="image-preview-grid" id="imagePreviewGrid"></div>
                        </div>
                        
                        <div class="form-group full-width">
                            <label for="special_instructions">
                                <i class="fas fa-sticky-note"></i> Special Instructions
                            </label>
                            <textarea id="special_instructions" name="special_instructions" rows="3"
                                      placeholder="Any special requirements or instructions..."><?php echo isset($_POST['special_instructions']) ? htmlspecialchars($_POST['special_instructions']) : ''; ?></textarea>
                        </div>
                    </div>
                    
                    <div class="terms-group">
                        <label class="checkbox-container">
                            <input type="checkbox" id="terms" name="terms" required>
                            <span class="checkmark"></span>
                            I confirm that the information provided is accurate and I agree to the 
                            <a href="terms.php" target="_blank">Terms & Conditions</a> for custom orders.
                        </label>
                    </div>
                    
                    <button type="submit" class="btn-submit" id="submitBtn">
                        <i class="fas fa-paper-plane"></i> Submit Custom Order Request
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<style>
.custom-order-page {
    padding: 60px 0;
    background: #f8f9fa;
}

.page-header {
    text-align: center;
    margin-bottom: 50px;
}

.page-header h1 {
    font-size: 2.5rem;
    color: #2c3e50;
    margin-bottom: 10px;
}

.page-header h1 i {
    color: #c9a96b;
}

.page-header p {
    color: #7f8c8d;
    font-size: 1.1rem;
}

/* My Orders Section */
.my-orders-section {
    background: white;
    border-radius: 15px;
    padding: 30px;
    margin-bottom: 40px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.1);
}

.my-orders-section h2 {
    color: #2c3e50;
    margin-bottom: 25px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.my-orders-section h2 i {
    color: #c9a96b;
}

.orders-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    gap: 20px;
}

.order-card {
    background: #f8f9fa;
    border-radius: 10px;
    padding: 20px;
    border: 1px solid #ecf0f1;
    transition: all 0.3s;
}

.order-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 5px 15px rgba(0,0,0,0.1);
    border-color: #c9a96b;
}

.order-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 15px;
    padding-bottom: 10px;
    border-bottom: 1px solid #ecf0f1;
}

.order-number {
    font-weight: 700;
    color: #2c3e50;
    font-size: 0.95rem;
}

.order-status {
    padding: 4px 10px;
    border-radius: 20px;
    font-size: 0.75rem;
    font-weight: 600;
    text-transform: uppercase;
}

.status-pending { background: #fff3cd; color: #856404; }
.status-contacted { background: #cce5ff; color: #004085; }
.status-quoted { background: #d4edda; color: #155724; }
.status-approved { background: #d4edda; color: #155724; }
.status-in-production { background: #e8f4fd; color: #3498db; }
.status-completed { background: #27ae60; color: white; }
.status-cancelled { background: #f8d7da; color: #721c24; }
.status-cancelled-by-user { background: #f8d7da; color: #721c24; }

.order-body {
    margin-bottom: 15px;
}

.order-body p {
    margin: 8px 0;
    color: #7f8c8d;
    font-size: 0.9rem;
}

.order-body i {
    width: 20px;
    color: #c9a96b;
    margin-right: 5px;
}

.order-footer {
    display: flex;
    gap: 10px;
}

.btn-view, .btn-cancel {
    flex: 1;
    padding: 8px;
    text-align: center;
    border-radius: 5px;
    font-size: 0.85rem;
    text-decoration: none;
    transition: all 0.3s;
}

.btn-view {
    background: #3498db;
    color: white;
}

.btn-view:hover {
    background: #2980b9;
}

.btn-cancel {
    background: #e74c3c;
    color: white;
}

.btn-cancel:hover {
    background: #c0392b;
}

/* Custom Order Container */
.custom-order-container {
    display: grid;
    grid-template-columns: 350px 1fr;
    gap: 30px;
    margin-bottom: 50px;
}

/* Info Section */
.info-section {
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.info-card {
    background: white;
    border-radius: 12px;
    padding: 25px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.1);
    border: 1px solid rgba(201, 169, 107, 0.1);
}

.info-card h3 {
    color: #2c3e50;
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.info-card h3 i {
    color: #c9a96b;
}

.info-list {
    list-style: none;
}

.info-list li {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 15px;
    color: #7f8c8d;
}

.info-list li i {
    color: #27ae60;
}

.info-list li i.text-danger {
    color: #e74c3c;
}

.text-success { color: #27ae60; }
.text-danger { color: #e74c3c; }

/* Form Section */
.form-section {
    background: white;
    border-radius: 12px;
    padding: 30px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.1);
}

.form-section h2 {
    color: #2c3e50;
    margin-bottom: 25px;
    padding-bottom: 15px;
    border-bottom: 2px solid #ecf0f1;
}

.form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
    margin-bottom: 25px;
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
    margin-right: 5px;
}

.required {
    color: #e74c3c;
}

.form-group select,
.form-group input,
.form-group textarea {
    width: 100%;
    padding: 12px 15px;
    border: 2px solid #e0e0e0;
    border-radius: 8px;
    font-size: 1rem;
    transition: all 0.3s;
}

.form-group select:focus,
.form-group input:focus,
.form-group textarea:focus {
    outline: none;
    border-color: #c9a96b;
    box-shadow: 0 0 0 3px rgba(201, 169, 107, 0.1);
}

/* File Upload */
.file-upload-area {
    border: 2px dashed #c9a96b;
    padding: 30px;
    border-radius: 8px;
    text-align: center;
    cursor: pointer;
    transition: all 0.3s;
    background: #f8f9fa;
}

.file-upload-area:hover {
    background: #f8f4ed;
    border-color: #b89456;
}

.file-upload-area i {
    font-size: 3rem;
    color: #c9a96b;
    margin-bottom: 10px;
}

.file-upload-area p {
    color: #2c3e50;
    font-weight: 600;
    margin-bottom: 5px;
}

.file-upload-area small {
    color: #7f8c8d;
}

.image-counter {
    text-align: right;
    font-size: 0.9rem;
    color: #7f8c8d;
    margin: 10px 0;
    font-weight: 600;
}

.image-preview-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(100px, 1fr));
    gap: 15px;
    margin-top: 15px;
}

.image-preview-item {
    position: relative;
    border: 2px solid #ecf0f1;
    border-radius: 8px;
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
    width: 24px;
    height: 24px;
    background: #e74c3c;
    color: white;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1rem;
    cursor: pointer;
    transition: all 0.3s;
    border: 2px solid white;
}

.image-preview-item .remove-image:hover {
    background: #c0392b;
    transform: scale(1.1);
}

/* Terms */
.terms-group {
    margin: 25px 0;
}

.checkbox-container {
    display: flex;
    align-items: center;
    gap: 10px;
    cursor: pointer;
    color: #7f8c8d;
}

.checkbox-container a {
    color: #c9a96b;
    text-decoration: none;
}

.checkbox-container a:hover {
    text-decoration: underline;
}

.checkbox-container input[type="checkbox"] {
    width: 18px;
    height: 18px;
    accent-color: #c9a96b;
}

/* Submit Button */
.btn-submit {
    width: 100%;
    padding: 15px;
    background: #c9a96b;
    color: white;
    border: none;
    border-radius: 8px;
    font-size: 1.1rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
}

.btn-submit:hover {
    background: #b89456;
    transform: translateY(-2px);
    box-shadow: 0 5px 20px rgba(201, 169, 107, 0.3);
}

.btn-submit:disabled {
    background: #bdc3c7;
    cursor: not-allowed;
    transform: none;
}

/* Alerts */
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

/* Responsive */
@media (max-width: 992px) {
    .custom-order-container {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 768px) {
    .page-header h1 {
        font-size: 2rem;
    }
    
    .form-grid {
        grid-template-columns: 1fr;
    }
    
    .form-group.full-width {
        grid-column: span 1;
    }
    
    .orders-grid {
        grid-template-columns: 1fr;
    }
    
    .order-footer {
        flex-direction: column;
    }
}

@media (max-width: 480px) {
    .page-header h1 {
        font-size: 1.5rem;
    }
}
</style>

<script>
// Store selected files
let selectedFiles = [];

// Preview uploaded images
function previewImages(input) {
    const files = Array.from(input.files);
    const totalImages = selectedFiles.length + files.length;
    
    // Check if total exceeds 5
    if (totalImages > 5) {
        alert('Maximum 5 images allowed. You already have ' + selectedFiles.length + ' images selected.');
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
    const counter = document.getElementById('imageCounter');
    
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
            `;
            previewGrid.appendChild(previewItem);
        }
        
        reader.readAsDataURL(file);
    }
    
    counter.textContent = selectedFiles.length + '/5 images selected';
    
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
    const fileInput = document.getElementById('reference_images');
    const dt = new DataTransfer();
    
    for (let file of selectedFiles) {
        dt.items.add(file);
    }
    
    fileInput.files = dt.files;
}

// Form validation
document.getElementById('customOrderForm').addEventListener('submit', function(e) {
    const furnitureType = document.getElementById('furniture_type').value;
    const description = document.getElementById('description').value;
    const quantity = document.getElementById('quantity').value;
    const terms = document.getElementById('terms').checked;
    
    if (!furnitureType) {
        e.preventDefault();
        alert('Please select furniture type');
        return;
    }
    
    if (!description) {
        e.preventDefault();
        alert('Please provide a description');
        return;
    }
    
    if (quantity < 1) {
        e.preventDefault();
        alert('Please enter a valid quantity');
        return;
    }
    
    if (!terms) {
        e.preventDefault();
        alert('Please agree to the terms and conditions');
        return;
    }
    
    // Disable button to prevent double submission
    document.getElementById('submitBtn').disabled = true;
    document.getElementById('submitBtn').innerHTML = '<i class="fas fa-spinner fa-spin"></i> Submitting...';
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

<?php require_once 'includes/footer.php'; ?>