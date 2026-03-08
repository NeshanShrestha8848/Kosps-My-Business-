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
                            <?php while($category = mysqli_fetch_assoc($categories_result)): ?>
                                <option value="<?php echo $category['category']; ?>" 
                                    <?php echo $category_filter == $category['category'] ? 'selected' : ''; ?>>
                                    <?php echo $category['category']; ?>
                                </option>
                            <?php endwhile; ?>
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
                ?>
                    <div class="product-item" data-product-id="<?php echo $product['id']; ?>">
                        <div class="product-image">
                            <img src="assets/images/products/<?php echo $product['image'] ?: 'default-product.jpg'; ?>" 
                                 alt="<?php echo $product['name']; ?>">
                            <?php if($product['stock'] <= 0): ?>
                                <span class="out-of-stock">Out of Stock</span>
                            <?php elseif($product['stock'] < 5): ?>
                                <span class="low-stock">Only <?php echo $product['stock']; ?> left</span>
                            <?php endif; ?>
                        </div>
                        
                        <div class="product-info">
                            <h3 class="product-title">
                                <a href="product-detail.php?id=<?php echo $product['id']; ?>">
                                    <?php echo $product['name']; ?>
                                </a>
                            </h3>
                            
                            <div class="product-category">
                                <i class="fas fa-tag"></i> <?php echo $product['category'] ?: 'Uncategorized'; ?>
                            </div>
                            
                            <p class="product-description">
                                <?php echo substr($product['description'], 0, 100); ?>...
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
                           class="page-link">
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
                           class="page-link">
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

<!-- Notification container -->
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
    
    // Create notification element
    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    notification.innerHTML = `
        <i class="fas ${type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'}"></i>
        <span>${message}</span>
    `;
    
    // Add to container
    container.appendChild(notification);
    
    // Show notification
    setTimeout(() => {
        notification.classList.add('show');
    }, 100);
    
    // Remove after 3 seconds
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
                // Show success message
                showNotification(data.message, 'success');
                
                // Change button appearance
                button.innerHTML = '<i class="fas fa-heart"></i>';
                button.classList.add('in-wishlist');
                
                // Update wishlist count in header if exists
                updateWishlistCount();
            } else {
                // Show error message
                showNotification(data.message, 'error');
                
                // Restore button
                button.innerHTML = '<i class="far fa-heart"></i>';
                button.disabled = false;
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showNotification('An error occurred. Please try again.', 'error');
            
            // Restore button
            button.innerHTML = '<i class="far fa-heart"></i>';
            button.disabled = false;
        });
        
    <?php else: ?>
        // Redirect to login if not logged in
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
        const wishlistCountElement = document.querySelector('.wishlist-count');
        if (wishlistCountElement) {
            if (data.count > 0) {
                wishlistCountElement.textContent = data.count;
                wishlistCountElement.style.display = 'inline';
            } else {
                wishlistCountElement.style.display = 'none';
            }
        }
    });
}
</script>

<style>
/* Products Page Styles */
.products-page {
    padding: 40px 0;
    background: #f8f9fa;
}

.page-header {
    text-align: center;
    margin-bottom: 40px;
}

.page-header h1 {
    font-size: 2.5rem;
    color: #2c3e50;
    margin-bottom: 10px;
}

.page-header p {
    color: #7f8c8d;
    font-size: 1.1rem;
}

/* Filters Section */
.filters-section {
    background: white;
    padding: 20px;
    border-radius: 10px;
    margin-bottom: 30px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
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
    border: 2px solid #e0e0e0;
    border-radius: 8px;
    font-size: 1rem;
    transition: border-color 0.3s;
}

.search-box input:focus {
    outline: none;
    border-color: #3498db;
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
    color: #7f8c8d;
}

.search-btn:hover {
    color: #3498db;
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
    color: #7f8c8d;
    font-weight: 500;
}

.filter-group select {
    padding: 10px 15px;
    border: 2px solid #e0e0e0;
    border-radius: 8px;
    font-size: 0.95rem;
    background: white;
    cursor: pointer;
    min-width: 150px;
}

.filter-group select:focus {
    outline: none;
    border-color: #3498db;
}

.btn-reset {
    padding: 10px 20px;
    background: #ecf0f1;
    border: none;
    border-radius: 8px;
    color: #7f8c8d;
    cursor: pointer;
    font-size: 0.95rem;
    transition: all 0.3s;
    display: flex;
    align-items: center;
    gap: 5px;
}

.btn-reset:hover {
    background: #bdc3c7;
    color: #2c3e50;
}

.results-count {
    margin-top: 15px;
    color: #7f8c8d;
    font-size: 0.95rem;
    border-top: 1px solid #ecf0f1;
    padding-top: 15px;
}

/* Products Grid */
.products-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    gap: 30px;
    margin-bottom: 40px;
}

.product-item {
    background: white;
    border-radius: 10px;
    overflow: hidden;
    box-shadow: 0 3px 15px rgba(0,0,0,0.1);
    transition: transform 0.3s, box-shadow 0.3s;
}

.product-item:hover {
    transform: translateY(-5px);
    box-shadow: 0 5px 25px rgba(0,0,0,0.15);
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

.product-item:hover .product-image img {
    transform: scale(1.1);
}

.out-of-stock,
.low-stock {
    position: absolute;
    top: 10px;
    right: 10px;
    padding: 5px 10px;
    border-radius: 5px;
    font-size: 0.85rem;
    font-weight: 600;
    z-index: 1;
}

.out-of-stock {
    background: #e74c3c;
    color: white;
}

.low-stock {
    background: #f39c12;
    color: white;
}

.product-info {
    padding: 20px;
}

.product-title {
    margin-bottom: 10px;
    font-size: 1.2rem;
}

.product-title a {
    color: #2c3e50;
    text-decoration: none;
    transition: color 0.3s;
}

.product-title a:hover {
    color: #3498db;
}

.product-category {
    color: #7f8c8d;
    font-size: 0.9rem;
    margin-bottom: 10px;
}

.product-category i {
    margin-right: 5px;
}

.product-description {
    color: #7f8c8d;
    font-size: 0.95rem;
    margin-bottom: 15px;
    line-height: 1.6;
}

.product-price {
    font-size: 1.5rem;
    font-weight: bold;
    color: #e74c3c;
    margin-bottom: 15px;
}

.product-actions {
    display: flex;
    gap: 10px;
}

.btn-order {
    flex: 1;
    padding: 12px;
    background: #3498db;
    color: white;
    text-decoration: none;
    text-align: center;
    border-radius: 5px;
    transition: background 0.3s;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 5px;
}

.btn-order:hover:not(.disabled) {
    background: #2980b9;
}

.btn-order.disabled {
    background: #bdc3c7;
    cursor: not-allowed;
    opacity: 0.6;
}

.btn-wishlist {
    width: 45px;
    padding: 12px;
    background: #ecf0f1;
    border: none;
    border-radius: 5px;
    color: #7f8c8d;
    cursor: pointer;
    transition: all 0.3s;
    font-size: 1.1rem;
}

.btn-wishlist:hover:not(:disabled) {
    background: #e74c3c;
    color: white;
}

.btn-wishlist.in-wishlist {
    background: #f8d7da;
    color: #e74c3c;
}

.btn-wishlist.in-wishlist:hover:not(:disabled) {
    background: #e74c3c;
    color: white;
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
    border-radius: 10px;
}

.no-products i {
    font-size: 5rem;
    color: #bdc3c7;
    margin-bottom: 20px;
}

.no-products h2 {
    color: #2c3e50;
    margin-bottom: 10px;
}

.no-products p {
    color: #7f8c8d;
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
    border: 2px solid #e0e0e0;
    border-radius: 5px;
    color: #7f8c8d;
    text-decoration: none;
    transition: all 0.3s;
    min-width: 40px;
    text-align: center;
}

.page-link:hover:not(.active) {
    background: #3498db;
    border-color: #3498db;
    color: white;
}

.page-link.active {
    background: #3498db;
    border-color: #3498db;
    color: white;
    cursor: default;
}

/* Notification Styles */
#notification-container {
    position: fixed;
    top: 20px;
    right: 20px;
    z-index: 9999;
}

.notification {
    padding: 15px 25px;
    background: white;
    border-radius: 5px;
    box-shadow: 0 5px 15px rgba(0,0,0,0.2);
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
    border-left-color: #27ae60;
}

.notification-success i {
    color: #27ae60;
    font-size: 1.2rem;
}

.notification-error {
    border-left-color: #e74c3c;
}

.notification-error i {
    color: #e74c3c;
    font-size: 1.2rem;
}

.notification span {
    color: #2c3e50;
    font-size: 0.95rem;
    flex: 1;
}

/* Animations */
@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

.fa-spinner {
    animation: spin 1s linear infinite;
}

/* Responsive Design */
@media (max-width: 768px) {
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
    
    .page-header h1 {
        font-size: 2rem;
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
}
</style>

<?php require_once 'includes/footer.php'; ?>