<?php
require_once 'includes/config.php';

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php?redirect=wishlist.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$message = '';
$error = '';

// Handle remove from wishlist
if (isset($_GET['remove'])) {
    $product_id = (int)$_GET['remove'];
    $delete_query = "DELETE FROM wishlist WHERE user_id = $user_id AND product_id = $product_id";
    if (mysqli_query($conn, $delete_query)) {
        $_SESSION['success'] = "Product removed from wishlist";
    }
    header('Location: wishlist.php');
    exit();
}

// Handle add to cart from wishlist
if (isset($_POST['add_to_cart'])) {
    $product_id = (int)$_POST['product_id'];
    
    // Check if already in cart
    $check_query = "SELECT * FROM cart WHERE user_id = $user_id AND product_id = $product_id";
    $check_result = mysqli_query($conn, $check_query);
    
    if (mysqli_num_rows($check_result) > 0) {
        $update_query = "UPDATE cart SET quantity = quantity + 1 WHERE user_id = $user_id AND product_id = $product_id";
        mysqli_query($conn, $update_query);
        $_SESSION['success'] = "Product quantity updated in cart";
    } else {
        $insert_query = "INSERT INTO cart (user_id, product_id, quantity) VALUES ($user_id, $product_id, 1)";
        mysqli_query($conn, $insert_query);
        $_SESSION['success'] = "Product added to cart";
    }
    
    // Remove from wishlist
    $delete_query = "DELETE FROM wishlist WHERE user_id = $user_id AND product_id = $product_id";
    mysqli_query($conn, $delete_query);
    
    header('Location: cart.php');
    exit();
}

// Handle add all to cart
if (isset($_POST['add_all_to_cart'])) {
    $selected_items = isset($_POST['selected_items']) ? $_POST['selected_items'] : [];
    
    if (!empty($selected_items)) {
        foreach ($selected_items as $product_id) {
            $product_id = (int)$product_id;
            
            // Check stock
            $stock_check = mysqli_query($conn, "SELECT stock FROM products WHERE id = $product_id");
            $stock = mysqli_fetch_assoc($stock_check)['stock'];
            
            if ($stock > 0) {
                // Check if already in cart
                $check_query = "SELECT * FROM cart WHERE user_id = $user_id AND product_id = $product_id";
                $check_result = mysqli_query($conn, $check_query);
                
                if (mysqli_num_rows($check_result) > 0) {
                    mysqli_query($conn, "UPDATE cart SET quantity = quantity + 1 WHERE user_id = $user_id AND product_id = $product_id");
                } else {
                    mysqli_query($conn, "INSERT INTO cart (user_id, product_id, quantity) VALUES ($user_id, $product_id, 1)");
                }
                
                // Remove from wishlist
                mysqli_query($conn, "DELETE FROM wishlist WHERE user_id = $user_id AND product_id = $product_id");
            }
        }
        $_SESSION['success'] = "Selected items moved to cart";
    } else {
        $_SESSION['error'] = "Please select items to add to cart";
    }
    header('Location: wishlist.php');
    exit();
}

// Get messages from session
$success = isset($_SESSION['success']) ? $_SESSION['success'] : '';
$error = isset($_SESSION['error']) ? $_SESSION['error'] : '';
unset($_SESSION['success']);
unset($_SESSION['error']);

// Get wishlist items with product details
$wishlist_query = "SELECT w.*, p.name, p.price, p.image, p.images, p.description, p.stock, p.category 
                   FROM wishlist w 
                   JOIN products p ON w.product_id = p.id 
                   WHERE w.user_id = $user_id 
                   ORDER BY w.added_date DESC";
$wishlist_result = mysqli_query($conn, $wishlist_query);

// Calculate totals
$total_items = mysqli_num_rows($wishlist_result);
$total_value = 0;
$in_stock_count = 0;

require_once 'includes/header.php';
?>

<div class="wishlist-page">
    <div class="container">
        <!-- Page Header -->
        <div class="page-header">
            <h1><i class="fas fa-heart"></i> My Wishlist</h1>
            <p>Save your favorite items and shop them later</p>
            <div class="header-stats">
                <span class="stat-badge">
                    <i class="fas fa-box"></i> <?php echo $total_items; ?> items
                </span>
            </div>
        </div>
        
        <!-- Alert Messages -->
        <?php if($success): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?php echo $success; ?>
            </div>
        <?php endif; ?>
        
        <?php if($error): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <?php if($total_items > 0): ?>
            <!-- Bulk Actions -->
            <div class="bulk-actions">
                <form method="POST" id="bulkForm">
                    <div class="bulk-header">
                        <div class="checkbox-wrapper">
                            <input type="checkbox" id="selectAll" onclick="toggleAll(this)">
                            <label for="selectAll">Select All</label>
                        </div>
                        <button type="submit" name="add_all_to_cart" class="btn-add-selected" onclick="return confirmBulkAction()">
                            <i class="fas fa-shopping-cart"></i> Add Selected to Cart
                        </button>
                        <span class="selected-count" id="selectedCount">0 selected</span>
                    </div>
                </form>
            </div>
            
            <!-- Wishlist Grid -->
            <div class="wishlist-grid">
                <?php 
                mysqli_data_seek($wishlist_result, 0);
                while($item = mysqli_fetch_assoc($wishlist_result)): 
                    $in_stock = $item['stock'] > 0;
                    if ($in_stock) $in_stock_count++;
                    $total_value += $item['price'];
                    
                    // Get product image
                    $product_images = [];
                    if (!empty($item['images'])) {
                        $product_images = json_decode($item['images'], true);
                    } elseif (!empty($item['image'])) {
                        $product_images = [$item['image']];
                    }
                    $first_image = !empty($product_images) ? $product_images[0] : 'default-product.jpg';
                ?>
                    <div class="wishlist-item <?php echo !$in_stock ? 'out-of-stock-item' : ''; ?>">
                        <!-- Selection Checkbox -->
                        <div class="item-select">
                            <input type="checkbox" name="item_<?php echo $item['product_id']; ?>" 
                                   value="<?php echo $item['product_id']; ?>" 
                                   class="item-checkbox" 
                                   form="bulkForm"
                                   <?php echo !$in_stock ? 'disabled' : ''; ?>
                                   onchange="updateSelectedCount()">
                        </div>
                        
                        <!-- Product Image with Badge -->
                        <div class="item-image">
                            <img src="assets/images/products/<?php echo $first_image; ?>" 
                                 alt="<?php echo htmlspecialchars($item['name']); ?>">
                            
                            <!-- Stock Badge -->
                            <?php if(!$in_stock): ?>
                                <span class="badge out-of-stock-badge">Out of Stock</span>
                            <?php elseif($item['stock'] < 5): ?>
                                <span class="badge low-stock-badge">Only <?php echo $item['stock']; ?> left</span>
                            <?php else: ?>
                                <span class="badge in-stock-badge">In Stock</span>
                            <?php endif; ?>
                            
                            <!-- Quick View Button -->
                            <button class="quick-view-btn" onclick="quickView(<?php echo $item['product_id']; ?>)">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                        
                        <!-- Item Details -->
                        <div class="item-details">
                            <!-- Category -->
                            <div class="item-category">
                                <i class="fas fa-tag"></i>
                                <a href="products.php?category=<?php echo urlencode($item['category']); ?>">
                                    <?php echo htmlspecialchars($item['category'] ?: 'Uncategorized'); ?>
                                </a>
                            </div>
                            
                            <!-- Title -->
                            <h3 class="item-title">
                                <a href="product-detail.php?id=<?php echo $item['product_id']; ?>">
                                    <?php echo htmlspecialchars($item['name']); ?>
                                </a>
                            </h3>
                            
                            <!-- Description -->
                            <p class="item-description">
                                <?php echo htmlspecialchars(substr($item['description'], 0, 80)); ?>...
                            </p>
                            
                            <!-- Price -->
                            <div class="item-price">
                                <?php if($in_stock): ?>
                                    <span class="current-price">NPR <?php echo number_format($item['price']); ?></span>
                                <?php else: ?>
                                    <span class="current-price muted">NPR <?php echo number_format($item['price']); ?></span>
                                <?php endif; ?>
                            </div>
                            
                            <!-- Stock Status -->
                            <div class="stock-status <?php echo $in_stock ? 'in-stock' : 'out-of-stock'; ?>">
                                <i class="fas <?php echo $in_stock ? 'fa-check-circle' : 'fa-times-circle'; ?>"></i>
                                <?php echo $in_stock ? 'In Stock' : 'Out of Stock'; ?>
                            </div>
                            
                            <!-- Action Buttons -->
                            <div class="item-actions">
                               
                                
                                <a href="?remove=<?php echo $item['product_id']; ?>" 
                                   class="btn-remove"
                                   onclick="return confirm('Remove this item from wishlist?')">
                                    <i class="fas fa-trash"></i> Remove
                                </a>
                                
                                <a href="product-detail.php?id=<?php echo $item['product_id']; ?>" class="btn-view">
                                    <i class="fas fa-eye"></i> Details
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
            
            <!-- Wishlist Summary -->
            <div class="wishlist-summary">
                <div class="summary-card">
                    <h3>Wishlist Summary</h3>
                    <div class="summary-row">
                        <span>Total Items:</span>
                        <span class="summary-value"><?php echo $total_items; ?></span>
                    </div>
                    <div class="summary-row">
                        <span>In Stock:</span>
                        <span class="summary-value success"><?php echo $in_stock_count; ?></span>
                    </div>
                    <div class="summary-row">
                        <span>Out of Stock:</span>
                        <span class="summary-value danger"><?php echo $total_items - $in_stock_count; ?></span>
                    </div>
                    <div class="summary-row total">
                        <span>Total Value:</span>
                        <span class="summary-value">NPR <?php echo number_format($total_value); ?></span>
                    </div>
                    
                    <div class="summary-actions">
                        <a href="products.php" class="btn-continue">
                            <i class="fas fa-arrow-left"></i> Continue Shopping
                        </a>
                        <?php if($in_stock_count > 0): ?>
                            <button onclick="addAllInStock()" class="btn-add-all">
                                <i class="fas fa-cart-plus"></i> Add All In Stock
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Share Wishlist -->
                <div class="share-card">
                    <h4>Share Your Wishlist</h4>
                    <div class="share-buttons">
                        <a href="#" onclick="shareOnFacebook()" class="share-btn facebook">
                            <i class="fab fa-facebook-f"></i>
                        </a>
                        <a href="#" onclick="shareOnTwitter()" class="share-btn twitter">
                            <i class="fab fa-twitter"></i>
                        </a>
                        <a href="#" onclick="shareOnWhatsApp()" class="share-btn whatsapp">
                            <i class="fab fa-whatsapp"></i>
                        </a>
                        <a href="#" onclick="shareByEmail()" class="share-btn email">
                            <i class="fas fa-envelope"></i>
                        </a>
                    </div>
                </div>
            </div>
            
        <?php else: ?>
            <!-- Empty Wishlist -->
            <div class="empty-wishlist">
                <div class="empty-icon">
                    <i class="fas fa-heart-broken"></i>
                </div>
                <h2>Your Wishlist is Empty</h2>
                <p>Save your favorite items here to order later! Browse our collection and add items you love.</p>
                
                <div class="empty-suggestions">
                    <h3>You might like:</h3>
                    <?php
                    // Fetch some random products as suggestions
                    $suggest_query = "SELECT id, name, price, image FROM products WHERE stock > 0 ORDER BY RAND() LIMIT 3";
                    $suggest_result = mysqli_query($conn, $suggest_query);
                    if(mysqli_num_rows($suggest_result) > 0):
                    ?>
                    <div class="suggestion-grid">
                        <?php while($suggest = mysqli_fetch_assoc($suggest_result)): ?>
                        <div class="suggestion-item">
                            <img src="assets/images/products/<?php echo $suggest['image'] ?: 'default-product.jpg'; ?>" 
                                 alt="<?php echo $suggest['name']; ?>">
                            <div class="suggestion-info">
                                <h4><?php echo htmlspecialchars($suggest['name']); ?></h4>
                                <p class="suggestion-price">NPR <?php echo number_format($suggest['price']); ?></p>
                                <a href="product-detail.php?id=<?php echo $suggest['id']; ?>" class="btn-view-small">View</a>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    </div>
                    <?php endif; ?>
                </div>
                
                <div class="empty-actions">
                    <a href="products.php" class="btn-primary">
                        <i class="fas fa-shopping-bag"></i> Browse Products
                    </a>
                    <a href="categories.php" class="btn-secondary">
                        <i class="fas fa-th-large"></i> Shop by Category
                    </a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Quick View Modal -->
<div id="quickViewModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeQuickView()">&times;</span>
        <div id="quickViewContent" class="quick-view-content">
            <!-- Content loaded dynamically -->
        </div>
    </div>
</div>

<!-- Notification Container -->
<div id="notification-container"></div>

<style>
.wishlist-page {
    padding: 40px 0;
    background: #f8f9fa;
    min-height: 80vh;
}

/* Page Header */
.page-header {
    text-align: center;
    margin-bottom: 40px;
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
    margin-bottom: 15px;
}

.header-stats {
    display: flex;
    justify-content: center;
    gap: 15px;
}

.stat-badge {
    background: white;
    padding: 8px 20px;
    border-radius: 30px;
    color: #2c3e50;
    font-weight: 600;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

.stat-badge i {
    color: #c9a96b;
    margin-right: 5px;
}

/* Alert Messages */
.alert {
    padding: 15px 20px;
    border-radius: 10px;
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

/* Bulk Actions */
.bulk-actions {
    background: white;
    border-radius: 12px;
    padding: 20px;
    margin-bottom: 30px;
    box-shadow: 0 2px 15px rgba(0,0,0,0.05);
    border: 1px solid #ecf0f1;
}

.bulk-header {
    display: flex;
    align-items: center;
    gap: 20px;
    flex-wrap: wrap;
}

.checkbox-wrapper {
    display: flex;
    align-items: center;
    gap: 8px;
}

.checkbox-wrapper input[type="checkbox"] {
    width: 18px;
    height: 18px;
    cursor: pointer;
    accent-color: #c9a96b;
}

.btn-add-selected {
    padding: 10px 25px;
    background: #27ae60;
    color: white;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    font-weight: 600;
    transition: all 0.3s;
}

.btn-add-selected:hover {
    background: #229954;
    transform: translateY(-2px);
}

.selected-count {
    color: #7f8c8d;
    font-size: 0.95rem;
}

/* Wishlist Grid */
.wishlist-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(400px, 1fr));
    gap: 30px;
    margin-bottom: 40px;
}

.wishlist-item {
    background: white;
    border-radius: 15px;
    overflow: hidden;
    box-shadow: 0 5px 20px rgba(0,0,0,0.1);
    display: flex;
    transition: all 0.3s;
    position: relative;
    border: 1px solid #ecf0f1;
}

.wishlist-item:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.15);
    border-color: #c9a96b;
}

.wishlist-item.out-of-stock-item {
    opacity: 0.8;
    background: #f8f9fa;
}

.item-select {
    position: absolute;
    top: 15px;
    left: 15px;
    z-index: 2;
}

.item-select input[type="checkbox"] {
    width: 20px;
    height: 20px;
    cursor: pointer;
    accent-color: #c9a96b;
}

.item-select input[type="checkbox"]:disabled {
    opacity: 0.5;
    cursor: not-allowed;
}

.item-image {
    width: 180px;
    position: relative;
    overflow: hidden;
}

.item-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.5s;
}

.wishlist-item:hover .item-image img {
    transform: scale(1.1);
}

/* Badges */
.badge {
    position: absolute;
    top: 15px;
    right: 15px;
    padding: 5px 12px;
    border-radius: 30px;
    font-size: 0.8rem;
    font-weight: 600;
    z-index: 2;
}

.in-stock-badge {
    background: #27ae60;
    color: white;
}

.low-stock-badge {
    background: #f39c12;
    color: white;
}

.out-of-stock-badge {
    background: #e74c3c;
    color: white;
}

.quick-view-btn {
    position: absolute;
    bottom: -40px;
    left: 50%;
    transform: translateX(-50%);
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: #c9a96b;
    color: white;
    border: none;
    cursor: pointer;
    transition: all 0.3s;
    opacity: 0;
}

.wishlist-item:hover .quick-view-btn {
    bottom: 20px;
    opacity: 1;
}

.quick-view-btn:hover {
    background: #b89456;
    transform: translateX(-50%) scale(1.1);
}

.item-details {
    flex: 1;
    padding: 25px;
}

.item-category {
    margin-bottom: 10px;
    font-size: 0.9rem;
}

.item-category i {
    color: #c9a96b;
    margin-right: 5px;
}

.item-category a {
    color: #7f8c8d;
    text-decoration: none;
    transition: color 0.3s;
}

.item-category a:hover {
    color: #c9a96b;
}

.item-title {
    margin-bottom: 10px;
    font-size: 1.2rem;
}

.item-title a {
    color: #2c3e50;
    text-decoration: none;
    transition: color 0.3s;
}

.item-title a:hover {
    color: #c9a96b;
}

.item-description {
    color: #7f8c8d;
    font-size: 0.9rem;
    margin-bottom: 15px;
    line-height: 1.6;
}

.item-price {
    margin-bottom: 15px;
}

.current-price {
    font-size: 1.3rem;
    font-weight: 700;
    color: #e74c3c;
}

.current-price.muted {
    color: #95a5a6;
    text-decoration: line-through;
}

.stock-status {
    font-size: 0.9rem;
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 5px;
}

.stock-status.in-stock {
    color: #27ae60;
}

.stock-status.out-of-stock {
    color: #e74c3c;
}

.item-actions {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

.btn-add-to-cart,
.btn-remove,
.btn-view {
    padding: 10px 20px;
    border: none;
    border-radius: 5px;
    font-size: 0.9rem;
    cursor: pointer;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    transition: all 0.3s;
    font-weight: 500;
}

.btn-add-to-cart {
    background: #27ae60;
    color: white;
    flex: 2;
}

.btn-add-to-cart:hover {
    background: #229954;
    transform: translateY(-2px);
}

.btn-remove {
    background: #e74c3c;
    color: white;
    flex: 1;
}

.btn-remove:hover {
    background: #c0392b;
    transform: translateY(-2px);
}

.btn-view {
    background: #3498db;
    color: white;
    flex: 1;
}

.btn-view:hover {
    background: #2980b9;
    transform: translateY(-2px);
}

/* Wishlist Summary */
.wishlist-summary {
    display: grid;
    grid-template-columns: 1fr 300px;
    gap: 30px;
    margin-top: 40px;
}

.summary-card {
    background: white;
    border-radius: 15px;
    padding: 25px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.1);
}

.summary-card h3 {
    color: #2c3e50;
    margin-bottom: 20px;
    padding-bottom: 15px;
    border-bottom: 2px solid #ecf0f1;
}

.summary-row {
    display: flex;
    justify-content: space-between;
    margin-bottom: 15px;
    color: #7f8c8d;
}

.summary-row.total {
    margin-top: 15px;
    padding-top: 15px;
    border-top: 2px solid #ecf0f1;
    font-weight: 700;
    color: #2c3e50;
}

.summary-value {
    font-weight: 600;
}

.summary-value.success {
    color: #27ae60;
}

.summary-value.danger {
    color: #e74c3c;
}

.summary-actions {
    display: flex;
    gap: 15px;
    margin-top: 25px;
}

.btn-continue,
.btn-add-all {
    flex: 1;
    padding: 12px;
    border-radius: 5px;
    text-decoration: none;
    text-align: center;
    font-weight: 600;
    transition: all 0.3s;
}

.btn-continue {
    background: #3498db;
    color: white;
}

.btn-continue:hover {
    background: #2980b9;
    transform: translateY(-2px);
}

.btn-add-all {
    background: #27ae60;
    color: white;
    border: none;
    cursor: pointer;
}

.btn-add-all:hover {
    background: #229954;
    transform: translateY(-2px);
}

/* Share Card */
.share-card {
    background: white;
    border-radius: 15px;
    padding: 25px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.1);
}

.share-card h4 {
    color: #2c3e50;
    margin-bottom: 20px;
    text-align: center;
}

.share-buttons {
    display: flex;
    gap: 15px;
    justify-content: center;
}

.share-btn {
    width: 45px;
    height: 45px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    text-decoration: none;
    transition: all 0.3s;
}

.share-btn.facebook {
    background: #3b5998;
}

.share-btn.twitter {
    background: #1da1f2;
}

.share-btn.whatsapp {
    background: #25d366;
}

.share-btn.email {
    background: #7f8c8d;
}

.share-btn:hover {
    transform: translateY(-3px) scale(1.1);
}

/* Empty Wishlist */
.empty-wishlist {
    text-align: center;
    padding: 60px 30px;
    background: white;
    border-radius: 15px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.1);
    max-width: 800px;
    margin: 0 auto;
}

.empty-icon {
    font-size: 5rem;
    color: #c9a96b;
    margin-bottom: 20px;
    animation: heartbeat 1.5s ease infinite;
}

@keyframes heartbeat {
    0%, 100% { transform: scale(1); }
    50% { transform: scale(1.1); }
}

.empty-wishlist h2 {
    color: #2c3e50;
    margin-bottom: 15px;
    font-size: 2rem;
}

.empty-wishlist p {
    color: #7f8c8d;
    margin-bottom: 30px;
    font-size: 1.1rem;
    max-width: 500px;
    margin-left: auto;
    margin-right: auto;
}

.empty-suggestions {
    margin: 40px 0;
}

.empty-suggestions h3 {
    color: #2c3e50;
    margin-bottom: 20px;
}

.suggestion-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 20px;
}

.suggestion-item {
    background: #f8f9fa;
    border-radius: 10px;
    overflow: hidden;
    transition: all 0.3s;
}

.suggestion-item:hover {
    transform: translateY(-3px);
    box-shadow: 0 5px 15px rgba(0,0,0,0.1);
}

.suggestion-item img {
    width: 100%;
    height: 120px;
    object-fit: cover;
}

.suggestion-info {
    padding: 15px;
}

.suggestion-info h4 {
    color: #2c3e50;
    font-size: 1rem;
    margin-bottom: 5px;
}

.suggestion-price {
    color: #e74c3c;
    font-weight: 600;
    font-size: 0.9rem;
    margin-bottom: 10px;
}

.btn-view-small {
    display: inline-block;
    padding: 5px 15px;
    background: #3498db;
    color: white;
    text-decoration: none;
    border-radius: 3px;
    font-size: 0.85rem;
    transition: all 0.3s;
}

.btn-view-small:hover {
    background: #2980b9;
}

.empty-actions {
    display: flex;
    gap: 20px;
    justify-content: center;
    margin-top: 30px;
}

.btn-primary,
.btn-secondary {
    padding: 12px 30px;
    border-radius: 5px;
    text-decoration: none;
    font-weight: 600;
    transition: all 0.3s;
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
    transform: translateY(-2px);
}

/* Modal Styles */
.modal {
    display: none;
    position: fixed;
    z-index: 2000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0,0,0,0.5);
    animation: fadeIn 0.3s ease;
}

@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}

.modal-content {
    background-color: white;
    margin: 5% auto;
    padding: 30px;
    border-radius: 15px;
    width: 90%;
    max-width: 800px;
    max-height: 90vh;
    overflow-y: auto;
    position: relative;
}

.close {
    position: absolute;
    right: 20px;
    top: 10px;
    font-size: 2rem;
    cursor: pointer;
    color: #7f8c8d;
    z-index: 1;
}

.close:hover {
    color: #e74c3c;
}

/* Responsive Design */
@media (max-width: 992px) {
    .wishlist-summary {
        grid-template-columns: 1fr;
    }
    
    .suggestion-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 768px) {
    .page-header h1 {
        font-size: 2rem;
    }
    
    .wishlist-item {
        flex-direction: column;
    }
    
    .item-image {
        width: 100%;
        height: 200px;
    }
    
    .bulk-header {
        flex-direction: column;
        align-items: flex-start;
    }
    
    .summary-actions {
        flex-direction: column;
    }
    
    .empty-actions {
        flex-direction: column;
        gap: 10px;
    }
    
    .suggestion-grid {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 480px) {
    .item-actions {
        flex-direction: column;
    }
    
    .btn-add-to-cart,
    .btn-remove,
    .btn-view {
        width: 100%;
    }
}
</style>

<script>
// Toggle all checkboxes
function toggleAll(source) {
    const checkboxes = document.getElementsByClassName('item-checkbox');
    for(let i = 0; i < checkboxes.length; i++) {
        if (!checkboxes[i].disabled) {
            checkboxes[i].checked = source.checked;
        }
    }
    updateSelectedCount();
}

// Update selected count
function updateSelectedCount() {
    const checkboxes = document.getElementsByClassName('item-checkbox');
    let count = 0;
    for(let i = 0; i < checkboxes.length; i++) {
        if(checkboxes[i].checked) count++;
    }
    document.getElementById('selectedCount').textContent = count + ' selected';
}

// Confirm bulk action
function confirmBulkAction() {
    const checkboxes = document.getElementsByClassName('item-checkbox');
    let count = 0;
    for(let i = 0; i < checkboxes.length; i++) {
        if(checkboxes[i].checked) count++;
    }
    
    if(count === 0) {
        alert('Please select at least one item');
        return false;
    }
    return confirm('Add ' + count + ' selected item(s) to cart?');
}

// Add all in stock items
function addAllInStock() {
    if(confirm('Add all in-stock items to cart?')) {
        // Select all in-stock items
        const checkboxes = document.getElementsByClassName('item-checkbox');
        for(let i = 0; i < checkboxes.length; i++) {
            if (!checkboxes[i].disabled) {
                checkboxes[i].checked = true;
            }
        }
        // Submit the form
        document.getElementById('bulkForm').submit();
    }
}

// Quick view function
function quickView(productId) {
    const modal = document.getElementById('quickViewModal');
    const content = document.getElementById('quickViewContent');
    
    content.innerHTML = '<div style="text-align: center; padding: 40px;"><i class="fas fa-spinner fa-spin fa-3x"></i></div>';
    modal.style.display = 'block';
    
    fetch('get_product_details.php?id=' + productId)
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            displayQuickView(data.product);
        } else {
            content.innerHTML = '<p style="text-align: center; color: #e74c3c;">Failed to load product details.</p>';
        }
    })
    .catch(error => {
        content.innerHTML = '<p style="text-align: center; color: #e74c3c;">Error loading product details.</p>';
    });
}

function displayQuickView(product) {
    const content = document.getElementById('quickViewContent');
    const images = product.images ? JSON.parse(product.images) : [product.image || 'default-product.jpg'];
    
    let html = `
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px;">
            <div>
                <img src="assets/images/products/${images[0]}" alt="${product.name}" style="width: 100%; border-radius: 10px;">
            </div>
            <div>
                <h2>${product.name}</h2>
                <p style="font-size: 1.5rem; color: #e74c3c; margin: 15px 0;">NPR ${Number(product.price).toLocaleString()}</p>
                <p style="color: #7f8c8d; line-height: 1.6;">${product.description}</p>
                <div style="margin-top: 20px;">
                    <a href="product-detail.php?id=${product.id}" class="btn-view">View Details</a>
                </div>
            </div>
        </div>
    `;
    
    content.innerHTML = html;
}

function closeQuickView() {
    document.getElementById('quickViewModal').style.display = 'none';
}

// Share functions
function shareOnFacebook() {
    const url = encodeURIComponent(window.location.href);
    window.open('https://www.facebook.com/sharer/sharer.php?u=' + url, '_blank');
}

function shareOnTwitter() {
    const text = encodeURIComponent('Check out my wishlist on Kathmandu Om Shree!');
    const url = encodeURIComponent(window.location.href);
    window.open('https://twitter.com/intent/tweet?text=' + text + '&url=' + url, '_blank');
}

function shareOnWhatsApp() {
    const text = encodeURIComponent('Check out my wishlist on Kathmandu Om Shree: ' + window.location.href);
    window.open('https://wa.me/?text=' + text, '_blank');
}

function shareByEmail() {
    const subject = encodeURIComponent('My Wishlist - Kathmandu Om Shree');
    const body = encodeURIComponent('Check out my wishlist: ' + window.location.href);
    window.location.href = 'mailto:?subject=' + subject + '&body=' + body;
}

// Close modal when clicking outside
window.onclick = function(event) {
    const modal = document.getElementById('quickViewModal');
    if (event.target == modal) {
        modal.style.display = 'none';
    }
}

// Initialize selected count
document.addEventListener('DOMContentLoaded', function() {
    updateSelectedCount();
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