<?php
require_once 'includes/config.php';

// Pagination settings
$products_per_page = 12;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $products_per_page;

// Initialize filter variables
$category_filter = isset($_GET['category']) ? sanitize($_GET['category']) : '';
$search_query = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$sort_by = isset($_GET['sort']) ? sanitize($_GET['sort']) : 'newest';

// Build the WHERE clause for filters
$where_conditions = [];

if (!empty($category_filter)) {
    $where_conditions[] = "category = '$category_filter'";
}

if (!empty($search_query)) {
    $where_conditions[] = "(name LIKE '%$search_query%' OR description LIKE '%$search_query%')";
}

$where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";

// Build ORDER BY clause
switch ($sort_by) {
    case 'price_low':
        $order_by = "ORDER BY price ASC";
        break;
    case 'price_high':
        $order_by = "ORDER BY price DESC";
        break;
    case 'name_asc':
        $order_by = "ORDER BY name ASC";
        break;
    case 'name_desc':
        $order_by = "ORDER BY name DESC";
        break;
    default: // newest
        $order_by = "ORDER BY id DESC";
}

// Get total number of products for pagination
$count_query = "SELECT COUNT(*) as total FROM products $where_clause";
$count_result = mysqli_query($conn, $count_query);
$total_products = mysqli_fetch_assoc($count_result)['total'];
$total_pages = ceil($total_products / $products_per_page);

// Get products for current page
$query = "SELECT * FROM products $where_clause $order_by LIMIT $offset, $products_per_page";
$result = mysqli_query($conn, $query);

// Get all unique categories for filter dropdown
$categories_query = "SELECT DISTINCT category FROM products WHERE category IS NOT NULL AND category != '' ORDER BY category";
$categories_result = mysqli_query($conn, $categories_query);

// Get user's wishlist items if logged in
$wishlist_items = [];
if (isset($_SESSION['user_id'])) {
    $wishlist_query = "SELECT product_id FROM wishlist WHERE user_id = {$_SESSION['user_id']}";
    $wishlist_result = mysqli_query($conn, $wishlist_query);
    while($wish = mysqli_fetch_assoc($wishlist_result)) {
        $wishlist_items[] = $wish['product_id'];
    }
}

require_once 'includes/header.php';
?>

<div class="products-page">
    <div class="container">
        <!-- Page Header -->
        <div class="page-header">
            <h1>Our Furniture Collection</h1>
            <p>Discover high-quality furniture for every room in your home</p>
        </div>

        <!-- Filters and Search Section -->
        <div class="filters-section">
            <div class="filters-wrapper">
                <!-- Search Form -->
                <form method="GET" action="" class="search-form">
                    <div class="search-box">
                        <input type="text" 
                               name="search" 
                               placeholder="Search products..." 
                               value="<?php echo htmlspecialchars($search_query); ?>">
                        <button type="submit" class="search-btn">
                            <i class="fas fa-search"></i>
                        </button>
                    </div>
                </form>

                <!-- Filter and Sort Controls -->
                <div class="filter-controls">
                    <div class="filter-group">
                        <label for="category">Category:</label>
                        <select name="category" id="category" onchange="applyFilter()">
                            <option value="">All Categories</option>
                            <?php 
                            if ($categories_result && mysqli_num_rows($categories_result) > 0) {
                                while($category = mysqli_fetch_assoc($categories_result)): 
                            ?>
                                <option value="<?php echo htmlspecialchars($category['category']); ?>" 
                                    <?php echo $category_filter == $category['category'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($category['category']); ?>
                                </option>
                            <?php 
                                endwhile;
                            } 
                            ?>
                        </select>
                    </div>

                    <div class="filter-group">
                        <label for="sort">Sort by:</label>
                        <select name="sort" id="sort" onchange="applyFilter()">
                            <option value="newest" <?php echo $sort_by == 'newest' ? 'selected' : ''; ?>>Newest First</option>
                            <option value="price_low" <?php echo $sort_by == 'price_low' ? 'selected' : ''; ?>>Price: Low to High</option>
                            <option value="price_high" <?php echo $sort_by == 'price_high' ? 'selected' : ''; ?>>Price: High to Low</option>
                            <option value="name_asc" <?php echo $sort_by == 'name_asc' ? 'selected' : ''; ?>>Name: A to Z</option>
                            <option value="name_desc" <?php echo $sort_by == 'name_desc' ? 'selected' : ''; ?>>Name: Z to A</option>
                        </select>
                    </div>

                    <button type="button" class="btn-reset" onclick="resetFilters()">
                        <i class="fas fa-redo-alt"></i> Reset
                    </button>
                </div>
            </div>

            <!-- Results count -->
            <div class="results-count">
                Showing <?php echo min($products_per_page, mysqli_num_rows($result)); ?> of <?php echo $total_products; ?> products
            </div>
        </div>

        <!-- Products Grid -->
        <?php if(mysqli_num_rows($result) > 0): ?>
            <div class="products-grid">
                <?php while($product = mysqli_fetch_assoc($result)): 
                    $in_wishlist = in_array($product['id'], $wishlist_items);
                    $product_images = [];
                    if (!empty($product['images'])) {
                        $product_images = json_decode($product['images'], true);
                    } elseif (!empty($product['image'])) {
                        $product_images = [$product['image']];
                    }
                    $first_image = !empty($product_images) ? $product_images[0] : 'default-product.jpg';
                ?>
                    <div class="product-card">
                        <div class="product-badge-container">
                            <?php if($product['stock'] <= 0): ?>
                                <span class="product-badge badge-out">Out of Stock</span>
                            <?php elseif($product['stock'] < 5): ?>
                                <span class="product-badge badge-low">Only <?php echo $product['stock']; ?> left</span>
                            <?php endif; ?>
                            
                            <?php if($product['stock'] > 0): ?>
                                <span class="product-badge badge-instock">In Stock</span>
                            <?php endif; ?>
                        </div>
                        
                        <div class="product-image">
                            <a href="product-detail.php?id=<?php echo $product['id']; ?>">
                                <img src="assets/images/products/<?php echo $first_image; ?>" 
                                     alt="<?php echo htmlspecialchars($product['name']); ?>">
                            </a>
                            <button class="quick-view-btn" onclick="quickView(<?php echo $product['id']; ?>)">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                        
                        <div class="product-info">
                            <h3 class="product-title">
                                <a href="product-detail.php?id=<?php echo $product['id']; ?>">
                                    <?php echo htmlspecialchars($product['name']); ?>
                                </a>
                            </h3>
                            
                            <div class="product-category">
                                <i class="fas fa-tag"></i> 
                                <a href="?category=<?php echo urlencode($product['category']); ?>">
                                    <?php echo htmlspecialchars($product['category'] ?: 'Uncategorized'); ?>
                                </a>
                            </div>
                            
                            <p class="product-description">
                                <?php echo htmlspecialchars(substr($product['description'], 0, 80)); ?>...
                            </p>
                            
                            <div class="product-price">
                                NPR <?php echo number_format($product['price']); ?>
                            </div>
                            
                            <div class="product-actions">
                                <a href="order.php?product=<?php echo $product['id']; ?>" 
                                   class="btn-order <?php echo $product['stock'] <= 0 ? 'disabled' : ''; ?>"
                                   <?php echo $product['stock'] <= 0 ? 'onclick="return false;"' : ''; ?>>
                                    <i class="fas fa-shopping-cart"></i> Order Now
                                </a>
                                <button class="btn-wishlist <?php echo $in_wishlist ? 'in-wishlist' : ''; ?>" 
                                        onclick="addToWishlist(<?php echo $product['id']; ?>, this)"
                                        <?php echo $in_wishlist ? 'disabled' : ''; ?>>
                                    <i class="<?php echo $in_wishlist ? 'fas' : 'far'; ?> fa-heart"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>

            <!-- Pagination -->
            <?php if($total_pages > 1): ?>
                <div class="pagination">
                    <?php if($page > 1): ?>
                        <a href="?page=<?php echo ($page - 1); ?>&category=<?php echo urlencode($category_filter); ?>&search=<?php echo urlencode($search_query); ?>&sort=<?php echo urlencode($sort_by); ?>" 
                           class="page-link prev">
                            <i class="fas fa-chevron-left"></i> Previous
                        </a>
                    <?php endif; ?>

                    <?php for($i = 1; $i <= $total_pages; $i++): ?>
                        <?php if($i == $page): ?>
                            <span class="page-link active"><?php echo $i; ?></span>
                        <?php else: ?>
                            <a href="?page=<?php echo $i; ?>&category=<?php echo urlencode($category_filter); ?>&search=<?php echo urlencode($search_query); ?>&sort=<?php echo urlencode($sort_by); ?>" 
                               class="page-link">
                                <?php echo $i; ?>
                            </a>
                        <?php endif; ?>
                    <?php endfor; ?>

                    <?php if($page < $total_pages): ?>
                        <a href="?page=<?php echo ($page + 1); ?>&category=<?php echo urlencode($category_filter); ?>&search=<?php echo urlencode($search_query); ?>&sort=<?php echo urlencode($sort_by); ?>" 
                           class="page-link next">
                            Next <i class="fas fa-chevron-right"></i>
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

        <?php else: ?>
            <!-- No products found -->
            <div class="no-products">
                <i class="fas fa-box-open"></i>
                <h2>No Products Found</h2>
                <p>We couldn't find any products matching your criteria.</p>
                <button onclick="resetFilters()" class="btn btn-primary">Clear Filters</button>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Quick View Modal -->
<div id="quickViewModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeQuickView()">&times;</span>
        <div id="quickViewContent" class="quick-view-content">
            <!-- Content will be loaded dynamically -->
        </div>
    </div>
</div>

<!-- Notification Container -->
<div id="notification-container"></div>

<script>
// Function to apply filters when dropdown changes
function applyFilter() {
    const category = document.getElementById('category').value;
    const sort = document.getElementById('sort').value;
    const search = document.querySelector('input[name="search"]').value;
    
    let url = 'products.php?';
    if (category) url += 'category=' + encodeURIComponent(category) + '&';
    if (sort) url += 'sort=' + encodeURIComponent(sort) + '&';
    if (search) url += 'search=' + encodeURIComponent(search) + '&';
    
    // Remove trailing & or ? and redirect
    window.location.href = url.slice(0, -1);
}

// Function to reset all filters
function resetFilters() {
    window.location.href = 'products.php';
}

// Function to show notifications
function showNotification(message, type) {
    const container = document.getElementById('notification-container');
    
    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    notification.innerHTML = `
        <i class="fas ${type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'}"></i>
        <span>${message}</span>
    `;
    
    container.appendChild(notification);
    
    setTimeout(() => {
        notification.classList.add('show');
    }, 100);
    
    setTimeout(() => {
        notification.classList.remove('show');
        setTimeout(() => {
            notification.remove();
        }, 300);
    }, 3000);
}

// Function to add to wishlist using AJAX
function addToWishlist(productId, button) {
    <?php if(isset($_SESSION['user_id'])): ?>
        
        // Disable button and show loading state
        const originalHtml = button.innerHTML;
        button.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
        button.disabled = true;
        
        // Create form data
        const formData = new FormData();
        formData.append('product_id', productId);
        
        // Send AJAX request
        fetch('add_to_wishlist.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showNotification(data.message, 'success');
                
                button.innerHTML = '<i class="fas fa-heart"></i>';
                button.classList.add('in-wishlist');
                
                // Update wishlist count in header
                updateWishlistCount();
            } else {
                showNotification(data.message, 'error');
                
                button.innerHTML = '<i class="far fa-heart"></i>';
                button.disabled = false;
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showNotification('An error occurred. Please try again.', 'error');
            
            button.innerHTML = '<i class="far fa-heart"></i>';
            button.disabled = false;
        });
        
    <?php else: ?>
        if(confirm('Please login to add items to wishlist. Go to login page?')) {
            window.location.href = 'login.php?redirect=' + encodeURIComponent(window.location.href);
        }
    <?php endif; ?>
}

// Function to update wishlist count in header
function updateWishlistCount() {
    fetch('get_wishlist_count.php')
    .then(response => response.json())
    .then(data => {
        const wishlistCount = document.querySelector('.wishlist-count');
        if (wishlistCount) {
            if (data.count > 0) {
                wishlistCount.textContent = data.count;
                wishlistCount.style.display = 'inline';
            } else {
                wishlistCount.style.display = 'none';
            }
        }
    });
}

// Quick view function
function quickView(productId) {
    const modal = document.getElementById('quickViewModal');
    const content = document.getElementById('quickViewContent');
    
    // Show loading state
    content.innerHTML = '<div class="loading-spinner"><i class="fas fa-spinner fa-spin"></i> Loading...</div>';
    modal.style.display = 'block';
    
    // Fetch product details
    fetch('get_product_details.php?id=' + productId)
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            displayQuickView(data.product);
        } else {
            content.innerHTML = '<p class="error-message">Failed to load product details.</p>';
        }
    })
    .catch(error => {
        content.innerHTML = '<p class="error-message">Error loading product details.</p>';
    });
}

function displayQuickView(product) {
    const content = document.getElementById('quickViewContent');
    const images = product.images ? JSON.parse(product.images) : [product.image || 'default-product.jpg'];
    
    let html = `
        <div class="quick-view-grid">
            <div class="quick-view-gallery">
                <img src="assets/images/products/${images[0]}" alt="${product.name}" class="quick-view-main-image">
                ${images.length > 1 ? `
                    <div class="quick-view-thumbnails">
                        ${images.map((img, index) => `
                            <img src="assets/images/products/${img}" alt="Thumbnail" onclick="this.parentElement.previousElementSibling.src=this.src">
                        `).join('')}
                    </div>
                ` : ''}
            </div>
            <div class="quick-view-info">
                <h2>${product.name}</h2>
                <div class="quick-view-price">NPR ${Number(product.price).toLocaleString()}</div>
                <div class="quick-view-stock ${product.stock > 0 ? 'in-stock' : 'out-of-stock'}">
                    <i class="fas ${product.stock > 0 ? 'fa-check-circle' : 'fa-times-circle'}"></i>
                    ${product.stock > 0 ? 'In Stock (' + product.stock + ' available)' : 'Out of Stock'}
                </div>
                <p class="quick-view-description">${product.description.substring(0, 200)}...</p>
                <div class="quick-view-actions">
                    <a href="product-detail.php?id=${product.id}" class="btn-view-details">View Full Details</a>
                    <a href="order.php?product=${product.id}" class="btn-quick-order ${product.stock <= 0 ? 'disabled' : ''}">Order Now</a>
                </div>
            </div>
        </div>
    `;
    
    content.innerHTML = html;
}

function closeQuickView() {
    document.getElementById('quickViewModal').style.display = 'none';
}

// Close modal when clicking outside
window.onclick = function(event) {
    const modal = document.getElementById('quickViewModal');
    if (event.target == modal) {
        modal.style.display = 'none';
    }
}

// Auto-hide alerts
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

<style>
/* Products Page Specific Styles */
.products-page {
    padding: 40px 0;
    background: var(--light-bg, #f5f7fa);
}

.page-header {
    text-align: center;
    margin-bottom: 40px;
}

.page-header h1 {
    font-size: 2.5rem;
    color: var(--gray-900, #1a2634);
    margin-bottom: 10px;
    font-family: var(--font-secondary, 'Playfair Display', serif);
}

.page-header p {
    color: var(--gray-600, #7f8c8d);
    font-size: 1.1rem;
}

/* Filters Section */
.filters-section {
    background: white;
    padding: 25px;
    border-radius: var(--radius-lg, 10px);
    margin-bottom: 30px;
    box-shadow: var(--shadow-md, 0 5px 15px rgba(0,0,0,0.1));
}

.filters-wrapper {
    display: flex;
    flex-wrap: wrap;
    gap: 20px;
    align-items: center;
    justify-content: space-between;
}

.search-form {
    flex: 1;
    min-width: 250px;
}

.search-box {
    display: flex;
    position: relative;
}

.search-box input {
    width: 100%;
    padding: 12px 15px;
    border: 2px solid var(--gray-300, #e0e0e0);
    border-radius: var(--radius-md, 8px);
    font-size: 1rem;
    transition: border-color 0.3s;
}

.search-box input:focus {
    outline: none;
    border-color: var(--primary-gold, #c9a96b);
}

.search-btn {
    position: absolute;
    right: 5px;
    top: 50%;
    transform: translateY(-50%);
    background: none;
    border: none;
    padding: 8px 15px;
    cursor: pointer;
    color: var(--gray-500, #95a5a6);
    transition: color 0.3s;
}

.search-btn:hover {
    color: var(--primary-gold, #c9a96b);
}

.filter-controls {
    display: flex;
    gap: 15px;
    align-items: center;
    flex-wrap: wrap;
}

.filter-group {
    display: flex;
    align-items: center;
    gap: 10px;
}

.filter-group label {
    color: var(--gray-600, #7f8c8d);
    font-weight: 500;
}

.filter-group select {
    padding: 10px 15px;
    border: 2px solid var(--gray-300, #e0e0e0);
    border-radius: var(--radius-md, 8px);
    font-size: 0.95rem;
    background: white;
    cursor: pointer;
    min-width: 150px;
}

.filter-group select:focus {
    outline: none;
    border-color: var(--primary-gold, #c9a96b);
}

.btn-reset {
    padding: 10px 20px;
    background: var(--gray-200, #ecf0f1);
    border: none;
    border-radius: var(--radius-md, 8px);
    color: var(--gray-600, #7f8c8d);
    cursor: pointer;
    font-size: 0.95rem;
    transition: all 0.3s;
    display: flex;
    align-items: center;
    gap: 5px;
}

.btn-reset:hover {
    background: var(--gray-400, #bdc3c7);
    color: var(--gray-900, #1a2634);
}

.results-count {
    margin-top: 15px;
    color: var(--gray-500, #95a5a6);
    font-size: 0.95rem;
    border-top: 1px solid var(--gray-200, #ecf0f1);
    padding-top: 15px;
}

/* Products Grid */
.products-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    gap: 30px;
    margin-bottom: 40px;
}

.product-card {
    background: white;
    border-radius: var(--radius-lg, 10px);
    overflow: hidden;
    box-shadow: var(--shadow-md, 0 5px 15px rgba(0,0,0,0.1));
    transition: all 0.3s;
    position: relative;
    border: 1px solid transparent;
}

.product-card:hover {
    transform: translateY(-5px);
    box-shadow: var(--shadow-lg, 0 10px 25px rgba(0,0,0,0.15));
    border-color: var(--primary-gold, #c9a96b);
}

.product-badge-container {
    position: absolute;
    top: 10px;
    left: 10px;
    z-index: 2;
    display: flex;
    flex-direction: column;
    gap: 5px;
}

.product-badge {
    padding: 4px 10px;
    border-radius: var(--radius-round, 50px);
    font-size: 0.75rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.badge-out {
    background: var(--danger-red, #e74c3c);
    color: white;
}

.badge-low {
    background: var(--warning-orange, #f39c12);
    color: white;
}

.badge-instock {
    background: var(--success-green, #27ae60);
    color: white;
}

.product-image {
    position: relative;
    height: 250px;
    overflow: hidden;
}

.product-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.5s;
}

.product-card:hover .product-image img {
    transform: scale(1.1);
}

.quick-view-btn {
    position: absolute;
    bottom: -50px;
    left: 50%;
    transform: translateX(-50%);
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: var(--primary-gold, #c9a96b);
    color: white;
    border: none;
    cursor: pointer;
    transition: all 0.3s;
    display: flex;
    align-items: center;
    justify-content: center;
    opacity: 0;
}

.product-card:hover .quick-view-btn {
    bottom: 20px;
    opacity: 1;
}

.quick-view-btn:hover {
    background: var(--primary-gold-dark, #b89456);
    transform: translateX(-50%) scale(1.1);
}

.product-info {
    padding: 20px;
}

.product-title {
    margin-bottom: 10px;
    font-size: 1.2rem;
}

.product-title a {
    color: var(--gray-900, #1a2634);
    text-decoration: none;
    transition: color 0.3s;
}

.product-title a:hover {
    color: var(--primary-gold, #c9a96b);
}

.product-category {
    color: var(--gray-500, #95a5a6);
    font-size: 0.9rem;
    margin-bottom: 10px;
}

.product-category a {
    color: inherit;
    text-decoration: none;
}

.product-category a:hover {
    color: var(--primary-gold, #c9a96b);
}

.product-category i {
    margin-right: 5px;
    color: var(--primary-gold, #c9a96b);
}

.product-description {
    color: var(--gray-600, #7f8c8d);
    font-size: 0.9rem;
    margin-bottom: 15px;
    line-height: 1.6;
}

.product-price {
    font-size: 1.5rem;
    font-weight: bold;
    color: var(--danger-red, #e74c3c);
    margin-bottom: 15px;
}

.product-actions {
    display: flex;
    gap: 10px;
}

.btn-order {
    flex: 1;
    padding: 12px;
    background: var(--primary-gold, #c9a96b);
    color: white;
    text-decoration: none;
    text-align: center;
    border-radius: var(--radius-md, 8px);
    transition: all 0.3s;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 5px;
    font-weight: 600;
}

.btn-order:hover:not(.disabled) {
    background: var(--primary-gold-dark, #b89456);
    transform: translateY(-2px);
    box-shadow: var(--shadow-gold, 0 5px 15px rgba(201, 169, 107, 0.3));
}

.btn-order.disabled {
    background: var(--gray-400, #bdc3c7);
    cursor: not-allowed;
    opacity: 0.6;
}

.btn-wishlist {
    width: 45px;
    padding: 12px;
    background: var(--gray-200, #ecf0f1);
    border: none;
    border-radius: var(--radius-md, 8px);
    color: var(--gray-600, #7f8c8d);
    cursor: pointer;
    transition: all 0.3s;
    font-size: 1.1rem;
}

.btn-wishlist:hover:not(:disabled) {
    background: var(--danger-red, #e74c3c);
    color: white;
    transform: translateY(-2px);
}

.btn-wishlist.in-wishlist {
    background: #f8d7da;
    color: var(--danger-red, #e74c3c);
}

.btn-wishlist:disabled {
    opacity: 0.6;
    cursor: not-allowed;
}

/* No Products Found */
.no-products {
    text-align: center;
    padding: 80px 20px;
    background: white;
    border-radius: var(--radius-lg, 10px);
    box-shadow: var(--shadow-md, 0 5px 15px rgba(0,0,0,0.1));
}

.no-products i {
    font-size: 5rem;
    color: var(--gray-400, #bdc3c7);
    margin-bottom: 20px;
}

.no-products h2 {
    color: var(--gray-900, #1a2634);
    margin-bottom: 10px;
}

.no-products p {
    color: var(--gray-600, #7f8c8d);
    margin-bottom: 30px;
}

/* Pagination */
.pagination {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 10px;
    margin-top: 40px;
}

.page-link {
    padding: 10px 15px;
    background: white;
    border: 2px solid var(--gray-300, #e0e0e0);
    border-radius: var(--radius-md, 8px);
    color: var(--gray-600, #7f8c8d);
    text-decoration: none;
    transition: all 0.3s;
    min-width: 40px;
    text-align: center;
}

.page-link:hover:not(.active) {
    background: var(--primary-gold, #c9a96b);
    border-color: var(--primary-gold, #c9a96b);
    color: white;
}

.page-link.active {
    background: var(--primary-gold, #c9a96b);
    border-color: var(--primary-gold, #c9a96b);
    color: white;
    cursor: default;
}

.page-link.prev,
.page-link.next {
    padding: 10px 20px;
}

/* Quick View Modal */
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
    border-radius: var(--radius-lg, 10px);
    width: 90%;
    max-width: 900px;
    max-height: 90vh;
    overflow-y: auto;
    position: relative;
    animation: slideDown 0.3s ease;
}

@keyframes slideDown {
    from {
        transform: translateY(-50px);
        opacity: 0;
    }
    to {
        transform: translateY(0);
        opacity: 1;
    }
}

.close {
    position: absolute;
    right: 20px;
    top: 10px;
    font-size: 2rem;
    cursor: pointer;
    color: var(--gray-500, #95a5a6);
    transition: color 0.3s;
    z-index: 1;
}

.close:hover {
    color: var(--danger-red, #e74c3c);
}

.quick-view-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 30px;
}

.quick-view-gallery {
    position: relative;
}

.quick-view-main-image {
    width: 100%;
    height: 300px;
    object-fit: cover;
    border-radius: var(--radius-md, 8px);
    margin-bottom: 10px;
}

.quick-view-thumbnails {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 10px;
}

.quick-view-thumbnails img {
    width: 100%;
    height: 60px;
    object-fit: cover;
    border-radius: var(--radius-sm, 5px);
    cursor: pointer;
    transition: all 0.3s;
}

.quick-view-thumbnails img:hover {
    opacity: 0.8;
    transform: scale(0.95);
}

.quick-view-info h2 {
    color: var(--gray-900, #1a2634);
    margin-bottom: 15px;
}

.quick-view-price {
    font-size: 1.8rem;
    font-weight: bold;
    color: var(--danger-red, #e74c3c);
    margin-bottom: 15px;
}

.quick-view-stock {
    padding: 8px 15px;
    border-radius: var(--radius-round, 50px);
    font-size: 0.95rem;
    font-weight: 600;
    margin-bottom: 20px;
}

.quick-view-stock.in-stock {
    background: #d4edda;
    color: #155724;
}

.quick-view-stock.out-of-stock {
    background: #f8d7da;
    color: #721c24;
}

.quick-view-description {
    color: var(--gray-600, #7f8c8d);
    line-height: 1.8;
    margin-bottom: 20px;
}

.quick-view-actions {
    display: flex;
    gap: 15px;
}

.btn-view-details,
.btn-quick-order {
    flex: 1;
    padding: 12px;
    text-align: center;
    border-radius: var(--radius-md, 8px);
    font-size: 1rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s;
    text-decoration: none;
}

.btn-view-details {
    background: var(--secondary-blue, #3498db);
    color: white;
}

.btn-view-details:hover {
    background: var(--secondary-blue-dark, #2980b9);
    transform: translateY(-2px);
}

.btn-quick-order {
    background: var(--primary-gold, #c9a96b);
    color: white;
}

.btn-quick-order:hover:not(.disabled) {
    background: var(--primary-gold-dark, #b89456);
    transform: translateY(-2px);
}

.btn-quick-order.disabled {
    background: var(--gray-400, #bdc3c7);
    cursor: not-allowed;
    opacity: 0.6;
}

/* Loading Spinner */
.loading-spinner {
    text-align: center;
    padding: 40px;
    color: var(--gray-500, #95a5a6);
}

.loading-spinner i {
    font-size: 2rem;
    margin-bottom: 10px;
    color: var(--primary-gold, #c9a96b);
}

/* Notification Container */
#notification-container {
    position: fixed;
    top: 20px;
    right: 20px;
    z-index: 9999;
}

.notification {
    padding: 15px 25px;
    background: white;
    border-radius: var(--radius-md, 8px);
    box-shadow: var(--shadow-lg, 0 10px 25px rgba(0,0,0,0.15));
    display: flex;
    align-items: center;
    gap: 10px;
    transform: translateX(120%);
    transition: transform 0.3s ease;
    margin-bottom: 10px;
    max-width: 350px;
    border-left: 4px solid;
}

.notification.show {
    transform: translateX(0);
}

.notification-success {
    border-left-color: var(--success-green, #27ae60);
}

.notification-success i {
    color: var(--success-green, #27ae60);
}

.notification-error {
    border-left-color: var(--danger-red, #e74c3c);
}

.notification-error i {
    color: var(--danger-red, #e74c3c);
}

.notification i {
    font-size: 1.2rem;
}

.notification span {
    color: var(--gray-800, #2c3e50);
    font-size: 0.95rem;
    flex: 1;
}

/* Responsive Design */
@media (max-width: 992px) {
    .quick-view-grid {
        grid-template-columns: 1fr;
    }
    
    .quick-view-main-image {
        height: 250px;
    }
}

@media (max-width: 768px) {
    .page-header h1 {
        font-size: 2rem;
    }
    
    .filters-wrapper {
        flex-direction: column;
    }
    
    .filter-controls {
        width: 100%;
        flex-direction: column;
    }
    
    .filter-group {
        width: 100%;
    }
    
    .filter-group select {
        width: 100%;
    }
    
    .btn-reset {
        width: 100%;
        justify-content: center;
    }
    
    .products-grid {
        grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
        gap: 20px;
    }
    
    .modal-content {
        margin: 10% auto;
        padding: 20px;
        width: 95%;
    }
}

@media (max-width: 480px) {
    .products-grid {
        grid-template-columns: 1fr;
    }
    
    .product-actions {
        flex-direction: column;
    }
    
    .btn-wishlist {
        width: 100%;
    }
    
    .pagination {
        flex-wrap: wrap;
    }
    
    .page-link {
        padding: 8px 12px;
    }
    
    .quick-view-actions {
        flex-direction: column;
    }
}
</style>

<?php require_once 'includes/footer.php'; ?>