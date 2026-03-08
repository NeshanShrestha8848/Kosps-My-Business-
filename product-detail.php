<?php
require_once 'includes/config.php';

// Get product ID from URL
$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$product_id) {
    header('Location: products.php');
    exit();
}

// Fetch product details with category info
$query = "SELECT p.*, c.name as category_name, c.id as category_id 
          FROM products p 
          LEFT JOIN categories c ON p.category = c.name 
          WHERE p.id = $product_id";
$result = mysqli_query($conn, $query);

if (mysqli_num_rows($result) == 0) {
    header('Location: products.php');
    exit();
}

$product = mysqli_fetch_assoc($result);

// Parse images from JSON
$product_images = [];
if (!empty($product['images'])) {
    $product_images = json_decode($product['images'], true);
} elseif (!empty($product['image'])) {
    $product_images = [$product['image']];
}

// Get product reviews
$reviews_query = "SELECT r.*, u.username 
                  FROM reviews r 
                  JOIN users u ON r.user_id = u.id 
                  WHERE r.product_id = $product_id AND r.status = 'approved'
                  ORDER BY r.created_at DESC";
$reviews_result = mysqli_query($conn, $reviews_query);

// Calculate average rating
$rating_query = "SELECT AVG(rating) as avg_rating, COUNT(*) as total_reviews 
                 FROM reviews 
                 WHERE product_id = $product_id AND status = 'approved'";
$rating_result = mysqli_query($conn, $rating_query);
$rating_data = mysqli_fetch_assoc($rating_result);
$avg_rating = round($rating_data['avg_rating'] ?? 0, 1);
$total_reviews = $rating_data['total_reviews'] ?? 0;

// Get related products (same category)
$related_query = "SELECT * FROM products WHERE category = '{$product['category']}' AND id != $product_id LIMIT 4";
$related_result = mysqli_query($conn, $related_query);

// Check if product is in wishlist
$in_wishlist = false;
if (isset($_SESSION['user_id'])) {
    $wishlist_check = "SELECT id FROM wishlist WHERE user_id = {$_SESSION['user_id']} AND product_id = $product_id";
    $wishlist_result = mysqli_query($conn, $wishlist_check);
    $in_wishlist = mysqli_num_rows($wishlist_result) > 0;
}

require_once 'includes/header.php';
?>

<div class="product-detail-page">
    <div class="container">
        <!-- Breadcrumb -->
        <div class="breadcrumb">
            <a href="index.php"><i class="fas fa-home"></i> Home</a>
            <i class="fas fa-chevron-right"></i>
            <a href="products.php">Products</a>
            <i class="fas fa-chevron-right"></i>
            <?php if($product['category']): ?>
                <a href="products.php?category=<?php echo urlencode($product['category']); ?>">
                    <?php echo htmlspecialchars($product['category']); ?>
                </a>
                <i class="fas fa-chevron-right"></i>
            <?php endif; ?>
            <span><?php echo htmlspecialchars($product['name']); ?></span>
        </div>

        <!-- Product Detail Section -->
        <div class="product-detail">
            <div class="product-gallery">
                <!-- Main Image -->
                <div class="main-image-container">
                    <img src="assets/images/products/<?php echo !empty($product_images) ? $product_images[0] : 'default-product.jpg'; ?>" 
                         alt="<?php echo htmlspecialchars($product['name']); ?>" 
                         class="main-image" 
                         id="mainProductImage"
                         onclick="openLightbox()">
                    
                    <?php if($product['stock'] <= 0): ?>
                        <span class="out-of-stock-badge">Out of Stock</span>
                    <?php elseif($product['stock'] < 5): ?>
                        <span class="low-stock-badge">Only <?php echo $product['stock']; ?> left</span>
                    <?php endif; ?>
                </div>
                
                <!-- Thumbnail Images -->
                <?php if(count($product_images) > 1): ?>
                    <div class="thumbnail-grid">
                        <?php foreach($product_images as $index => $image): ?>
                            <div class="thumbnail <?php echo $index == 0 ? 'active' : ''; ?>" 
                                 onclick="changeMainImage('<?php echo $image; ?>', this)">
                                <img src="assets/images/products/<?php echo $image; ?>" 
                                     alt="<?php echo htmlspecialchars($product['name']) . ' - Image ' . ($index + 1); ?>">
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="product-info">
                <!-- Product Title and Ratings -->
                <h1><?php echo htmlspecialchars($product['name']); ?></h1>
                
                <div class="product-ratings">
                    <div class="stars">
                        <?php for($i = 1; $i <= 5; $i++): ?>
                            <?php if($i <= $avg_rating): ?>
                                <i class="fas fa-star"></i>
                            <?php elseif($i - 0.5 <= $avg_rating): ?>
                                <i class="fas fa-star-half-alt"></i>
                            <?php else: ?>
                                <i class="far fa-star"></i>
                            <?php endif; ?>
                        <?php endfor; ?>
                    </div>
                    <a href="#reviews" class="rating-count">(<?php echo $total_reviews; ?> reviews)</a>
                </div>
                
                <div class="product-meta">
                    <?php if($product['category']): ?>
                        <span class="category">
                            <i class="fas fa-tag"></i> 
                            <a href="products.php?category=<?php echo urlencode($product['category']); ?>">
                                <?php echo htmlspecialchars($product['category']); ?>
                            </a>
                        </span>
                    <?php endif; ?>
                    
                    <span class="product-id">
                        <i class="fas fa-barcode"></i> SKU: FUR-<?php echo str_pad($product['id'], 4, '0', STR_PAD_LEFT); ?>
                    </span>
                </div>

                <div class="price-section">
                    <div class="current-price">
                        NPR <?php echo number_format($product['price']); ?>
                    </div>
                    <?php if($product['stock'] > 0): ?>
                        <div class="stock-status in-stock">
                            <i class="fas fa-check-circle"></i> In Stock
                        </div>
                    <?php else: ?>
                        <div class="stock-status out-of-stock">
                            <i class="fas fa-times-circle"></i> Out of Stock
                        </div>
                    <?php endif; ?>
                </div>

                <div class="description">
                    <h3><i class="fas fa-align-left"></i> Product Description</h3>
                    <div class="description-content">
                        <?php echo nl2br(htmlspecialchars($product['description'])); ?>
                    </div>
                </div>

                <div class="purchase-actions">
                    <?php if($product['stock'] > 0): ?>
                        <div class="quantity-selector">
                            <label for="quantity"><i class="fas fa-sort-numeric-up"></i> Quantity:</label>
                            <div class="quantity-controls">
                                <button type="button" class="qty-btn minus" onclick="decreaseQuantity()">−</button>
                                <input type="number" id="quantity" name="quantity" 
                                       value="1" min="1" max="<?php echo $product['stock']; ?>" 
                                       readonly>
                                <button type="button" class="qty-btn plus" onclick="increaseQuantity(<?php echo $product['stock']; ?>)">+</button>
                            </div>
                            <span class="stock-available"><?php echo $product['stock']; ?> available</span>
                        </div>
                        
                        <div class="action-buttons">
                            <a href="order.php?product=<?php echo $product['id']; ?>&quantity=1" 
                               class="btn-order" id="orderNowBtn">
                                <i class="fas fa-bolt"></i> Buy Now
                            </a>
                            
                           
                            
                            <button class="btn-wishlist <?php echo $in_wishlist ? 'in-wishlist' : ''; ?>" 
                                    onclick="toggleWishlist(<?php echo $product['id']; ?>, this)">
                                <i class="fas <?php echo $in_wishlist ? 'fa-heart' : 'fa-heart'; ?>"></i>
                                <span><?php echo $in_wishlist ? 'In Wishlist' : 'Add to Wishlist'; ?></span>
                            </button>
                        </div>
                        
                        <!-- Delivery Estimate -->
                        <div class="delivery-estimate">
                            <i class="fas fa-truck"></i>
                            <div>
                                <strong>Estimated Delivery:</strong>
                                <?php 
                                $delivery_date = date('d M', strtotime('+3 days'));
                                $max_date = date('d M', strtotime('+7 days'));
                                echo "$delivery_date - $max_date";
                                ?>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="out-of-stock-message">
                            <i class="fas fa-exclamation-circle"></i>
                            <p>This product is currently out of stock.</p>
                            <button class="btn-notify" onclick="notifyWhenAvailable(<?php echo $product['id']; ?>)">
                                <i class="far fa-bell"></i> Notify Me When Available
                            </button>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Additional Information -->
                <div class="additional-info">
                    <div class="info-item">
                        <i class="fas fa-truck"></i>
                        <div>
                            <strong>Free Delivery</strong>
                            <span>Within Kathmandu Valley</span>
                        </div>
                    </div>
                    <div class="info-item">
                        <i class="fas fa-shield-alt"></i>
                        <div>
                            <strong>1 Year Warranty</strong>
                            <span>On all furniture</span>
                        </div>
                    </div>
                    <div class="info-item">
                        <i class="fas fa-undo"></i>
                        <div>
                            <strong>7 Days Return</strong>
                            <span>Easy return policy</span>
                        </div>
                    </div>
                    <div class="info-item">
                        <i class="fas fa-clock"></i>
                        <div>
                            <strong>Secure Payment</strong>
                            <span>100% secure checkout</span>
                        </div>
                    </div>
                </div>
                
                <!-- Share Product -->
                <div class="share-product">
                    <span>Share:</span>
                    <a href="#" onclick="shareOnFacebook(<?php echo $product['id']; ?>)" class="share-facebook">
                        <i class="fab fa-facebook-f"></i>
                    </a>
                    <a href="#" onclick="shareOnTwitter(<?php echo $product['id']; ?>)" class="share-twitter">
                        <i class="fab fa-twitter"></i>
                    </a>
                    <a href="#" onclick="shareOnWhatsApp(<?php echo $product['id']; ?>)" class="share-whatsapp">
                        <i class="fab fa-whatsapp"></i>
                    </a>
                    <a href="#" onclick="shareByEmail(<?php echo $product['id']; ?>)" class="share-email">
                        <i class="fas fa-envelope"></i>
                    </a>
                </div>
            </div>
        </div>

        <!-- Product Tabs -->
        <div class="product-tabs">
            <div class="tab-headers">
                <button class="tab-header active" onclick="openTab(event, 'description')">
                    <i class="fas fa-align-left"></i> Description
                </button>
                <button class="tab-header" onclick="openTab(event, 'specifications')">
                    <i class="fas fa-clipboard-list"></i> Specifications
                </button>
                <button class="tab-header" onclick="openTab(event, 'reviews')">
                    <i class="fas fa-star"></i> Reviews (<?php echo $total_reviews; ?>)
                </button>
                <button class="tab-header" onclick="openTab(event, 'shipping')">
                    <i class="fas fa-shipping-fast"></i> Shipping
                </button>
            </div>
            
            <div class="tab-content">
                <!-- Description Tab -->
                <div id="description" class="tab-pane active">
                    <h3>Product Description</h3>
                    <?php echo nl2br(htmlspecialchars($product['description'])); ?>
                </div>
                
                <!-- Specifications Tab -->
                <div id="specifications" class="tab-pane">
                    <h3>Product Specifications</h3>
                    <table class="specs-table">
                        <tr>
                            <th>Category</th>
                            <td><?php echo htmlspecialchars($product['category'] ?: 'Uncategorized'); ?></td>
                        </tr>
                        <tr>
                            <th>Stock Status</th>
                            <td>
                                <?php if($product['stock'] > 0): ?>
                                    <span style="color: #27ae60;">In Stock (<?php echo $product['stock']; ?> units)</span>
                                <?php else: ?>
                                    <span style="color: #e74c3c;">Out of Stock</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <tr>
                            <th>SKU</th>
                            <td>FUR-<?php echo str_pad($product['id'], 4, '0', STR_PAD_LEFT); ?></td>
                        </tr>
                        <tr>
                            <th>Material</th>
                            <td>Premium Quality Wood</td>
                        </tr>
                        <tr>
                            <th>Assembly</th>
                            <td>Free Assembly Included</td>
                        </tr>
                        <tr>
                            <th>Warranty</th>
                            <td>1 Year Warranty</td>
                        </tr>
                    </table>
                </div>
                
                <!-- Reviews Tab -->
                <div id="reviews" class="tab-pane">
                    <div class="reviews-summary">
                        <div class="average-rating">
                            <span class="big-rating"><?php echo $avg_rating; ?></span>
                            <span class="out-of">/5</span>
                            <div class="stars-large">
                                <?php for($i = 1; $i <= 5; $i++): ?>
                                    <?php if($i <= $avg_rating): ?>
                                        <i class="fas fa-star"></i>
                                    <?php elseif($i - 0.5 <= $avg_rating): ?>
                                        <i class="fas fa-star-half-alt"></i>
                                    <?php else: ?>
                                        <i class="far fa-star"></i>
                                    <?php endif; ?>
                                <?php endfor; ?>
                            </div>
                            <p>Based on <?php echo $total_reviews; ?> reviews</p>
                        </div>
                        
                        <?php if(isset($_SESSION['user_id'])): ?>
                            <button class="btn-write-review" onclick="showReviewForm()">
                                <i class="fas fa-pen"></i> Write a Review
                            </button>
                        <?php else: ?>
                            <a href="login.php?redirect=product-detail.php?id=<?php echo $product_id; ?>" class="btn-login-to-review">
                                <i class="fas fa-sign-in-alt"></i> Login to Write Review
                            </a>
                        <?php endif; ?>
                    </div>
                 <!-- Review Form -->
<div id="reviewForm" class="review-form" style="display: none;">
    <h4>Write Your Review</h4>
    <form action="submit_review.php" method="POST">
        <input type="hidden" name="product_id" value="<?php echo $product_id; ?>">
        
        <div class="rating-select">
            <label>Your Rating *</label>
            <div class="star-rating">
                <input type="radio" name="rating" id="star5" value="5" required>
                <label for="star5"><i class="fas fa-star"></i></label>
                <input type="radio" name="rating" id="star4" value="4">
                <label for="star4"><i class="fas fa-star"></i></label>
                <input type="radio" name="rating" id="star3" value="3">
                <label for="star3"><i class="fas fa-star"></i></label>
                <input type="radio" name="rating" id="star2" value="2">
                <label for="star2"><i class="fas fa-star"></i></label>
                <input type="radio" name="rating" id="star1" value="1">
                <label for="star1"><i class="fas fa-star"></i></label>
            </div>
        </div>
        
        <div class="form-group">
            <label for="review_comment">Your Review *</label>
            <textarea name="comment" id="review_comment" rows="5" required 
                      placeholder="Share your experience with this product..."></textarea>
        </div>
        
        <button type="submit" name="submit_review" class="btn-submit-review">
            <i class="fas fa-paper-plane"></i> Submit Review
        </button>
    </form>
</div>
                    
                    <!-- Reviews List -->
                    <div class="reviews-list">
                        <?php if(mysqli_num_rows($reviews_result) > 0): ?>
                            <?php while($review = mysqli_fetch_assoc($reviews_result)): ?>
                                <div class="review-item">
                                    <div class="review-header">
                                        <div class="reviewer-info">
                                            <strong><?php echo htmlspecialchars($review['username']); ?></strong>
                                            <span class="review-date"><?php echo timeAgo($review['created_at']); ?></span>
                                        </div>
                                        <div class="review-rating">
                                            <?php for($i = 1; $i <= 5; $i++): ?>
                                                <?php if($i <= $review['rating']): ?>
                                                    <i class="fas fa-star"></i>
                                                <?php else: ?>
                                                    <i class="far fa-star"></i>
                                                <?php endif; ?>
                                            <?php endfor; ?>
                                        </div>
                                    </div>
                                    <?php if(!empty($review['title'])): ?>
                                        <h4 class="review-title"><?php echo htmlspecialchars($review['title']); ?></h4>
                                    <?php endif; ?>
                                    <p class="review-comment"><?php echo nl2br(htmlspecialchars($review['comment'])); ?></p>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <div class="no-reviews">
                                <i class="far fa-smile"></i>
                                <p>No reviews yet. Be the first to review this product!</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Shipping Tab -->
                <div id="shipping" class="tab-pane">
                    <h3>Shipping Information</h3>
                    <div class="shipping-info">
                        <div class="shipping-item">
                            <i class="fas fa-map-marker-alt"></i>
                            <div>
                                <strong>Delivery Areas</strong>
                                <p>We deliver all over Nepal with special focus on Kathmandu Valley</p>
                            </div>
                        </div>
                        <div class="shipping-item">
                            <i class="fas fa-clock"></i>
                            <div>
                                <strong>Delivery Time</strong>
                                <p>3-7 business days within Kathmandu Valley<br>5-10 business days outside Valley</p>
                            </div>
                        </div>
                        <div class="shipping-item">
                            <i class="fas fa-truck"></i>
                            <div>
                                <strong>Delivery Charges</strong>
                                <p>Free delivery within Kathmandu Valley<br>NPR 500 for outside Valley</p>
                            </div>
                        </div>
                        <div class="shipping-item">
                            <i class="fas fa-box"></i>
                            <div>
                                <strong>Assembly</strong>
                                <p>Free assembly service included for all furniture items</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Related Products -->
        <?php if(mysqli_num_rows($related_result) > 0): ?>
            <div class="related-products">
                <h2><i class="fas fa-link"></i> You May Also Like</h2>
                <div class="products-grid">
                    <?php while($related = mysqli_fetch_assoc($related_result)): 
                        $related_images = [];
                        if (!empty($related['images'])) {
                            $related_images = json_decode($related['images'], true);
                        } elseif (!empty($related['image'])) {
                            $related_images = [$related['image']];
                        }
                    ?>
                        <div class="product-card">
                            <div class="product-image">
                                <img src="assets/images/products/<?php echo !empty($related_images) ? $related_images[0] : 'default-product.jpg'; ?>" 
                                     alt="<?php echo htmlspecialchars($related['name']); ?>">
                                <?php if($related['stock'] <= 0): ?>
                                    <span class="out-of-stock">Out of Stock</span>
                                <?php elseif($related['stock'] < 5): ?>
                                    <span class="low-stock">Only <?php echo $related['stock']; ?> left</span>
                                <?php endif; ?>
                            </div>
                            <div class="product-card-info">
                                <h3>
                                    <a href="product-detail.php?id=<?php echo $related['id']; ?>">
                                        <?php echo htmlspecialchars($related['name']); ?>
                                    </a>
                                </h3>
                                <div class="price">NPR <?php echo number_format($related['price']); ?></div>
                                <div class="product-card-actions">
                                    <a href="product-detail.php?id=<?php echo $related['id']; ?>" class="btn-view">
                                        <i class="fas fa-eye"></i> View Details
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Lightbox Modal for Images -->
<div id="imageLightbox" class="lightbox" onclick="closeLightbox()">
    <span class="lightbox-close">&times;</span>
    <img class="lightbox-content" id="lightboxImage">
    <div class="lightbox-controls">
        <button class="lightbox-prev" onclick="changeLightboxImage(-1)">&#10094;</button>
        <button class="lightbox-next" onclick="changeLightboxImage(1)">&#10095;</button>
    </div>
</div>

<style>
/* Product Detail Page Styles */
.product-detail-page {
    padding: 40px 0;
    background: #f8f9fa;
}

.container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 20px;
}

/* Breadcrumb */
.breadcrumb {
    margin-bottom: 30px;
    color: #7f8c8d;
    font-size: 0.95rem;
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
}

.breadcrumb a {
    color: #3498db;
    text-decoration: none;
    transition: color 0.3s;
}

.breadcrumb a:hover {
    color: #2980b9;
    text-decoration: underline;
}

.breadcrumb i {
    font-size: 0.8rem;
    color: #c9a96b;
}

/* Product Detail Layout */
.product-detail {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 40px;
    margin-bottom: 50px;
    background: white;
    padding: 30px;
    border-radius: 15px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.1);
}

/* Gallery Styles */
.product-gallery {
    position: relative;
}

.main-image-container {
    position: relative;
    width: 100%;
    height: 450px;
    border-radius: 10px;
    overflow: hidden;
    cursor: zoom-in;
    margin-bottom: 15px;
    border: 1px solid #ecf0f1;
}

.main-image {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.3s;
}

.main-image:hover {
    transform: scale(1.05);
}

.out-of-stock-badge,
.low-stock-badge {
    position: absolute;
    top: 20px;
    right: 20px;
    padding: 8px 15px;
    border-radius: 30px;
    font-size: 0.9rem;
    font-weight: 600;
    z-index: 2;
}

.out-of-stock-badge {
    background: #e74c3c;
    color: white;
}

.low-stock-badge {
    background: #f39c12;
    color: white;
}

.thumbnail-grid {
    display: grid;
    grid-template-columns: repeat(5, 1fr);
    gap: 10px;
}

.thumbnail {
    width: 100%;
    height: 80px;
    border-radius: 5px;
    overflow: hidden;
    cursor: pointer;
    border: 2px solid transparent;
    transition: all 0.3s;
}

.thumbnail:hover {
    transform: translateY(-2px);
}

.thumbnail.active {
    border-color: #c9a96b;
}

.thumbnail img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

/* Product Info Styles */
.product-info h1 {
    font-size: 2rem;
    color: #2c3e50;
    margin-bottom: 10px;
    line-height: 1.2;
}

.product-ratings {
    display: flex;
    align-items: center;
    gap: 15px;
    margin-bottom: 15px;
}

.stars {
    color: #f39c12;
    font-size: 1.1rem;
}

.rating-count {
    color: #7f8c8d;
    text-decoration: none;
    font-size: 0.95rem;
}

.rating-count:hover {
    color: #3498db;
    text-decoration: underline;
}

.product-meta {
    display: flex;
    gap: 20px;
    margin-bottom: 20px;
    padding-bottom: 20px;
    border-bottom: 1px solid #ecf0f1;
}

.category a {
    color: #7f8c8d;
    text-decoration: none;
}

.category a:hover {
    color: #3498db;
}

.product-id {
    color: #7f8c8d;
}

.price-section {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 25px;
}

.current-price {
    font-size: 2.5rem;
    font-weight: 700;
    color: #e74c3c;
}

.stock-status {
    padding: 8px 15px;
    border-radius: 30px;
    font-size: 0.95rem;
    font-weight: 600;
}

.stock-status.in-stock {
    background: #d4edda;
    color: #155724;
}

.stock-status.out-of-stock {
    background: #f8d7da;
    color: #721c24;
}

.description {
    margin-bottom: 25px;
}

.description h3 {
    color: #2c3e50;
    margin-bottom: 15px;
    font-size: 1.2rem;
}

.description-content {
    color: #7f8c8d;
    line-height: 1.8;
    max-height: 150px;
    overflow-y: auto;
    padding-right: 10px;
}

.description-content::-webkit-scrollbar {
    width: 5px;
}

.description-content::-webkit-scrollbar-track {
    background: #f1f1f1;
}

.description-content::-webkit-scrollbar-thumb {
    background: #c9a96b;
    border-radius: 5px;
}

/* Purchase Actions */
.purchase-actions {
    margin-bottom: 25px;
    padding: 20px;
    background: #f8f9fa;
    border-radius: 10px;
}

.quantity-selector {
    display: flex;
    align-items: center;
    gap: 20px;
    margin-bottom: 20px;
    flex-wrap: wrap;
}

.quantity-selector label {
    font-weight: 600;
    color: #2c3e50;
}

.quantity-controls {
    display: flex;
    align-items: center;
    gap: 5px;
}

.qty-btn {
    width: 35px;
    height: 35px;
    background: white;
    border: 2px solid #e0e0e0;
    border-radius: 5px;
    cursor: pointer;
    font-size: 1.2rem;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.3s;
}

.qty-btn:hover {
    background: #c9a96b;
    color: white;
    border-color: #c9a96b;
}

.quantity-controls input {
    width: 60px;
    height: 35px;
    text-align: center;
    border: 2px solid #e0e0e0;
    border-radius: 5px;
    font-size: 1rem;
    background: white;
}

.stock-available {
    color: #27ae60;
    font-size: 0.95rem;
}

.action-buttons {
    display: flex;
    gap: 10px;
    margin-bottom: 15px;
    flex-wrap: wrap;
}

.btn-order,
.btn-add-to-cart,
.btn-wishlist {
    padding: 15px 25px;
    border: none;
    border-radius: 8px;
    font-size: 1rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    flex: 1;
}

.btn-order {
    background: #c9a96b;
    color: white;
}

.btn-order:hover {
    background: #b89456;
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(201, 169, 107, 0.3);
}

.btn-add-to-cart {
    background: #3498db;
    color: white;
}

.btn-add-to-cart:hover {
    background: #2980b9;
    transform: translateY(-2px);
}

.btn-wishlist {
    background: #ecf0f1;
    color: #7f8c8d;
}

.btn-wishlist:hover {
    background: #e74c3c;
    color: white;
    transform: translateY(-2px);
}

.btn-wishlist.in-wishlist {
    background: #f8d7da;
    color: #e74c3c;
}

.btn-wishlist.in-wishlist:hover {
    background: #e74c3c;
    color: white;
}

.delivery-estimate {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 10px;
    background: #e8f4fd;
    border-radius: 5px;
    color: #2c3e50;
}

.delivery-estimate i {
    color: #3498db;
    font-size: 1.2rem;
}

.out-of-stock-message {
    text-align: center;
    padding: 30px;
}

.out-of-stock-message i {
    font-size: 3rem;
    color: #e74c3c;
    margin-bottom: 15px;
}

.out-of-stock-message p {
    color: #2c3e50;
    font-size: 1.1rem;
    margin-bottom: 20px;
}

.btn-notify {
    padding: 12px 30px;
    background: #f39c12;
    color: white;
    border: none;
    border-radius: 5px;
    font-size: 1rem;
    cursor: pointer;
    transition: all 0.3s;
}

.btn-notify:hover {
    background: #e67e22;
    transform: translateY(-2px);
}

/* Additional Info */
.additional-info {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 15px;
    margin-bottom: 25px;
    padding: 20px;
    background: #f8f9fa;
    border-radius: 10px;
}

.info-item {
    display: flex;
    align-items: center;
    gap: 10px;
    color: #7f8c8d;
}

.info-item i {
    font-size: 1.2rem;
    color: #c9a96b;
    width: 25px;
}

.info-item div {
    display: flex;
    flex-direction: column;
}

.info-item strong {
    color: #2c3e50;
    font-size: 0.9rem;
}

.info-item span {
    font-size: 0.85rem;
}

/* Share Product */
.share-product {
    display: flex;
    align-items: center;
    gap: 10px;
    padding-top: 15px;
    border-top: 1px solid #ecf0f1;
}

.share-product span {
    color: #7f8c8d;
    font-weight: 600;
}

.share-product a {
    width: 35px;
    height: 35px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    text-decoration: none;
    transition: all 0.3s;
}

.share-product a:hover {
    transform: translateY(-3px);
}

.share-facebook {
    background: #3b5998;
}

.share-twitter {
    background: #1da1f2;
}

.share-whatsapp {
    background: #25d366;
}

.share-email {
    background: #7f8c8d;
}

/* Product Tabs */
.product-tabs {
    background: white;
    border-radius: 15px;
    margin-bottom: 50px;
    overflow: hidden;
    box-shadow: 0 5px 20px rgba(0,0,0,0.1);
}

.tab-headers {
    display: flex;
    border-bottom: 1px solid #ecf0f1;
    background: #f8f9fa;
}

.tab-header {
    padding: 15px 25px;
    background: none;
    border: none;
    cursor: pointer;
    font-size: 1rem;
    font-weight: 600;
    color: #7f8c8d;
    transition: all 0.3s;
    display: flex;
    align-items: center;
    gap: 8px;
}

.tab-header:hover {
    color: #c9a96b;
}

.tab-header.active {
    color: #c9a96b;
    border-bottom: 3px solid #c9a96b;
}

.tab-content {
    padding: 30px;
}

.tab-pane {
    display: none;
}

.tab-pane.active {
    display: block;
    animation: fadeIn 0.5s ease;
}

@keyframes fadeIn {
    from {
        opacity: 0;
        transform: translateY(10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

/* Specifications Table */
.specs-table {
    width: 100%;
    border-collapse: collapse;
}

.specs-table tr {
    border-bottom: 1px solid #ecf0f1;
}

.specs-table th {
    width: 150px;
    padding: 12px;
    color: #2c3e50;
    font-weight: 600;
    background: #f8f9fa;
}

.specs-table td {
    padding: 12px;
    color: #7f8c8d;
}

/* Reviews Section */
.reviews-summary {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
    padding: 20px;
    background: #f8f9fa;
    border-radius: 10px;
}

.average-rating {
    text-align: center;
}

.big-rating {
    font-size: 3rem;
    font-weight: 700;
    color: #2c3e50;
}

.out-of {
    font-size: 1rem;
    color: #7f8c8d;
}

.stars-large {
    color: #f39c12;
    font-size: 1.2rem;
    margin: 5px 0;
}

.average-rating p {
    color: #7f8c8d;
    font-size: 0.9rem;
}

.btn-write-review,
.btn-login-to-review {
    padding: 12px 25px;
    border: none;
    border-radius: 5px;
    font-size: 1rem;
    cursor: pointer;
    transition: all 0.3s;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 8px;
}

.btn-write-review {
    background: #c9a96b;
    color: white;
}

.btn-write-review:hover {
    background: #b89456;
}

.btn-login-to-review {
    background: #3498db;
    color: white;
}

.btn-login-to-review:hover {
    background: #2980b9;
}

/* Review Form */
.review-form {
    background: #f8f9fa;
    padding: 25px;
    border-radius: 10px;
    margin-bottom: 30px;
}

.review-form h4 {
    color: #2c3e50;
    margin-bottom: 20px;
}

.rating-select {
    margin-bottom: 20px;
}

.rating-select label {
    display: block;
    margin-bottom: 10px;
    color: #2c3e50;
    font-weight: 600;
}

.star-rating {
    display: flex;
    flex-direction: row-reverse;
    justify-content: flex-start;
    gap: 5px;
}

.star-rating input {
    display: none;
}

.star-rating label {
    font-size: 1.5rem;
    color: #ddd;
    cursor: pointer;
    transition: color 0.3s;
}

.star-rating label:hover,
.star-rating label:hover ~ label,
.star-rating input:checked ~ label {
    color: #f39c12;
}

.btn-submit-review {
    padding: 12px 30px;
    background: #27ae60;
    color: white;
    border: none;
    border-radius: 5px;
    font-size: 1rem;
    cursor: pointer;
    transition: all 0.3s;
}

.btn-submit-review:hover {
    background: #229954;
}

/* Reviews List */
.reviews-list {
    margin-top: 30px;
}

.review-item {
    padding: 20px;
    border-bottom: 1px solid #ecf0f1;
}

.review-item:last-child {
    border-bottom: none;
}

.review-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 10px;
}

.reviewer-info strong {
    color: #2c3e50;
    font-size: 1rem;
}

.review-date {
    color: #7f8c8d;
    font-size: 0.85rem;
    margin-left: 15px;
}

.review-rating {
    color: #f39c12;
}

.review-title {
    color: #2c3e50;
    margin-bottom: 10px;
    font-size: 1.1rem;
}

.review-comment {
    color: #7f8c8d;
    line-height: 1.6;
}

.no-reviews {
    text-align: center;
    padding: 40px;
}

.no-reviews i {
    font-size: 3rem;
    color: #bdc3c7;
    margin-bottom: 15px;
}

.no-reviews p {
    color: #7f8c8d;
}

/* Shipping Info */
.shipping-info {
    display: grid;
    gap: 20px;
}

.shipping-item {
    display: flex;
    align-items: flex-start;
    gap: 15px;
    padding: 15px;
    background: #f8f9fa;
    border-radius: 8px;
}

.shipping-item i {
    font-size: 1.5rem;
    color: #c9a96b;
}

.shipping-item strong {
    display: block;
    color: #2c3e50;
    margin-bottom: 5px;
}

.shipping-item p {
    color: #7f8c8d;
    line-height: 1.5;
}

/* Related Products */
.related-products {
    margin-top: 50px;
}

.related-products h2 {
    color: #2c3e50;
    margin-bottom: 30px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.related-products .products-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 20px;
}

.product-card {
    background: white;
    border-radius: 10px;
    overflow: hidden;
    box-shadow: 0 3px 10px rgba(0,0,0,0.1);
    transition: all 0.3s;
}

.product-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 5px 20px rgba(0,0,0,0.15);
}

.product-card .product-image {
    height: 200px;
    position: relative;
    overflow: hidden;
}

.product-card .product-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.5s;
}

.product-card:hover .product-image img {
    transform: scale(1.1);
}

.product-card-info {
    padding: 15px;
}

.product-card-info h3 {
    font-size: 1rem;
    margin-bottom: 10px;
}

.product-card-info h3 a {
    color: #2c3e50;
    text-decoration: none;
}

.product-card-info h3 a:hover {
    color: #c9a96b;
}

.product-card-info .price {
    font-size: 1.1rem;
    font-weight: 700;
    color: #e74c3c;
    margin-bottom: 10px;
}

.product-card-actions {
    display: flex;
    gap: 10px;
}

.btn-view {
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

.btn-view:hover {
    background: #2980b9;
}

/* Lightbox */
.lightbox {
    display: none;
    position: fixed;
    z-index: 2000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background: rgba(0,0,0,0.9);
    animation: fadeIn 0.3s;
}

.lightbox-content {
    margin: auto;
    display: block;
    max-width: 90%;
    max-height: 90%;
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    border: 3px solid white;
    border-radius: 5px;
}

.lightbox-close {
    position: absolute;
    top: 20px;
    right: 35px;
    color: white;
    font-size: 40px;
    font-weight: bold;
    cursor: pointer;
    transition: color 0.3s;
}

.lightbox-close:hover {
    color: #e74c3c;
}

.lightbox-controls {
    position: absolute;
    top: 50%;
    left: 0;
    right: 0;
    transform: translateY(-50%);
    display: flex;
    justify-content: space-between;
    padding: 0 20px;
}

.lightbox-prev,
.lightbox-next {
    background: rgba(255,255,255,0.2);
    color: white;
    border: none;
    padding: 15px 20px;
    font-size: 1.5rem;
    cursor: pointer;
    border-radius: 5px;
    transition: all 0.3s;
}

.lightbox-prev:hover,
.lightbox-next:hover {
    background: #c9a96b;
}

/* Responsive Design */
@media (max-width: 992px) {
    .related-products .products-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 768px) {
    .product-detail {
        grid-template-columns: 1fr;
        gap: 30px;
    }
    
    .main-image-container {
        height: 350px;
    }
    
    .thumbnail-grid {
        grid-template-columns: repeat(5, 1fr);
    }
    
    .thumbnail {
        height: 60px;
    }
    
    .action-buttons {
        flex-direction: column;
    }
    
    .additional-info {
        grid-template-columns: 1fr;
    }
    
    .tab-headers {
        flex-wrap: wrap;
    }
    
    .tab-header {
        flex: 1;
        padding: 12px;
        font-size: 0.9rem;
    }
    
    .reviews-summary {
        flex-direction: column;
        gap: 15px;
        text-align: center;
    }
    
    .related-products .products-grid {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 480px) {
    .product-detail {
        padding: 15px;
    }
    
    .main-image-container {
        height: 250px;
    }
    
    .thumbnail-grid {
        grid-template-columns: repeat(3, 1fr);
    }
    
    .price-section {
        flex-direction: column;
        align-items: flex-start;
        gap: 10px;
    }
    
    .quantity-selector {
        flex-direction: column;
        align-items: flex-start;
    }
}
</style>

<script>
// Image gallery functions
function changeMainImage(imageSrc, thumbnail) {
    document.getElementById('mainProductImage').src = 'assets/images/products/' + imageSrc;
    
    // Update active thumbnail
    document.querySelectorAll('.thumbnail').forEach(thumb => {
        thumb.classList.remove('active');
    });
    thumbnail.classList.add('active');
}

// Lightbox functions
let currentImageIndex = 0;
let productImages = <?php echo json_encode($product_images); ?>;

function openLightbox() {
    document.getElementById('imageLightbox').style.display = 'block';
    document.getElementById('lightboxImage').src = document.getElementById('mainProductImage').src;
    currentImageIndex = 0;
}

function closeLightbox() {
    document.getElementById('imageLightbox').style.display = 'none';
}

function changeLightboxImage(direction) {
    currentImageIndex += direction;
    if (currentImageIndex < 0) {
        currentImageIndex = productImages.length - 1;
    } else if (currentImageIndex >= productImages.length) {
        currentImageIndex = 0;
    }
    document.getElementById('lightboxImage').src = 'assets/images/products/' + productImages[currentImageIndex];
}

// Quantity controls
function decreaseQuantity() {
    const input = document.getElementById('quantity');
    let value = parseInt(input.value);
    if (value > 1) {
        input.value = value - 1;
        updateOrderLink();
    }
}

function increaseQuantity(max) {
    const input = document.getElementById('quantity');
    let value = parseInt(input.value);
    if (value < max) {
        input.value = value + 1;
        updateOrderLink();
    }
}

function updateOrderLink() {
    const quantity = document.getElementById('quantity').value;
    const orderBtn = document.getElementById('orderNowBtn');
    if (orderBtn) {
        orderBtn.href = 'order.php?product=<?php echo $product['id']; ?>&quantity=' + quantity;
    }
}

// Add to cart
function addToCart(event, productId) {
    event.preventDefault();
    const quantity = document.getElementById('quantity').value;
    
    fetch('add_to_cart.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'product_id=' + productId + '&quantity=' + quantity
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification('Product added to cart!', 'success');
            updateCartCount();
        } else {
            showNotification(data.message || 'Error adding to cart', 'error');
        }
    });
}

// Wishlist toggle
function toggleWishlist(productId, button) {
    <?php if(isset($_SESSION['user_id'])): ?>
        fetch('toggle_wishlist.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'product_id=' + productId
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                if (data.action === 'added') {
                    button.classList.add('in-wishlist');
                    button.innerHTML = '<i class="fas fa-heart"></i> <span>In Wishlist</span>';
                    showNotification('Added to wishlist!', 'success');
                } else {
                    button.classList.remove('in-wishlist');
                    button.innerHTML = '<i class="far fa-heart"></i> <span>Add to Wishlist</span>';
                    showNotification('Removed from wishlist', 'success');
                }
            }
        });
    <?php else: ?>
        if (confirm('Please login to add items to wishlist')) {
            window.location.href = 'login.php?redirect=product-detail.php?id=<?php echo $product['id']; ?>';
        }
    <?php endif; ?>
}

// Notification function
function showNotification(message, type) {
    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    notification.innerHTML = `
        <i class="fas ${type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'}"></i>
        <span>${message}</span>
    `;
    
    document.body.appendChild(notification);
    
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

// Update cart count in header
function updateCartCount() {
    fetch('get_cart_count.php')
    .then(response => response.json())
    .then(data => {
        const cartCount = document.querySelector('.cart-count');
        if (cartCount) {
            if (data.count > 0) {
                cartCount.textContent = data.count;
                cartCount.style.display = 'inline';
            } else {
                cartCount.style.display = 'none';
            }
        }
    });
}

// Tab switching
function openTab(event, tabName) {
    // Hide all tabs
    document.querySelectorAll('.tab-pane').forEach(tab => {
        tab.classList.remove('active');
    });
    
    // Remove active class from all tab headers
    document.querySelectorAll('.tab-header').forEach(header => {
        header.classList.remove('active');
    });
    
    // Show selected tab
    document.getElementById(tabName).classList.add('active');
    event.currentTarget.classList.add('active');
}

// Review form
function showReviewForm() {
    document.getElementById('reviewForm').style.display = 'block';
    document.getElementById('reviewForm').scrollIntoView({ behavior: 'smooth' });
}

// Share functions
function shareOnFacebook(productId) {
    const url = encodeURIComponent(window.location.href);
    window.open('https://www.facebook.com/sharer/sharer.php?u=' + url, '_blank');
}

function shareOnTwitter(productId) {
    const text = encodeURIComponent('Check out this product: <?php echo addslashes($product['name']); ?>');
    const url = encodeURIComponent(window.location.href);
    window.open('https://twitter.com/intent/tweet?text=' + text + '&url=' + url, '_blank');
}

function shareOnWhatsApp(productId) {
    const text = encodeURIComponent('Check out this product: <?php echo addslashes($product['name']); ?> - ' + window.location.href);
    window.open('https://wa.me/?text=' + text, '_blank');
}

function shareByEmail(productId) {
    const subject = encodeURIComponent('Check out this product: <?php echo addslashes($product['name']); ?>');
    const body = encodeURIComponent('I thought you might like this product: ' + window.location.href);
    window.location.href = 'mailto:?subject=' + subject + '&body=' + body;
}

// Notify when available
function notifyWhenAvailable(productId) {
    <?php if(isset($_SESSION['user_id'])): ?>
        fetch('notify_me.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'product_id=' + productId
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showNotification('You will be notified when this product is back in stock!', 'success');
            } else {
                showNotification(data.message || 'Error setting notification', 'error');
            }
        });
    <?php else: ?>
        if (confirm('Please login to get notified')) {
            window.location.href = 'login.php?redirect=product-detail.php?id=<?php echo $product['id']; ?>';
        }
    <?php endif; ?>
}

// Keyboard navigation for lightbox
document.addEventListener('keydown', function(e) {
    if (document.getElementById('imageLightbox').style.display === 'block') {
        if (e.key === 'Escape') {
            closeLightbox();
        } else if (e.key === 'ArrowLeft') {
            changeLightboxImage(-1);
        } else if (e.key === 'ArrowRight') {
            changeLightboxImage(1);
        }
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

<?php require_once 'includes/footer.php'; ?>