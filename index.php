<?php
require_once 'includes/config.php';
require_once 'includes/header.php';

// Fetch featured products (latest 6 products)
$featured_query = "SELECT * FROM products WHERE status = 'active' ORDER BY id DESC LIMIT 6";
$featured_result = mysqli_query($conn, $featured_query);

// Fetch special offers/ promotions
$offers_query = "SELECT * FROM offers WHERE status = 'active' AND start_date <= NOW() AND end_date >= NOW() ORDER BY id DESC LIMIT 3";
$offers_result = mysqli_query($conn, $offers_query);

// Fetch categories with product counts
$categories_query = "SELECT c.*, COUNT(p.id) as product_count 
                     FROM categories c 
                     LEFT JOIN products p ON c.name = p.category 
                     WHERE c.status = 'active' 
                     GROUP BY c.id 
                     ORDER BY c.name ASC 
                     LIMIT 8";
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
?>

<!-- Hero Slider/Carousel -->
<div class="hero-slider">
    <div class="slider-container">
        <div class="slide active" style="background-image: linear-gradient(rgba(0, 0, 0, 0.5), rgba(0, 0, 0, 0.5)), url('assets/images/hero/hero-bg-1.jpg');">
            <div class="slide-content">
                <span class="slide-subtitle">Welcome to</span>
                <h1 class="slide-title">Kathmandu Om Shree</h1>
                <p class="slide-description">Your trusted partner for quality furniture and parquet flooring</p>
                <div class="slide-buttons">
                    <a href="products.php" class="btn btn-primary">View Products</a>
                    <a href="contact.php" class="btn btn-outline">Contact Us</a>
                </div>
            </div>
        </div>
        <!-- Add more slides as needed -->
    </div>
    <div class="slider-controls">
        <button class="slider-prev"><i class="fas fa-chevron-left"></i></button>
        <button class="slider-next"><i class="fas fa-chevron-right"></i></button>
    </div>
</div>

<!-- Special Offers/Promotions Banner -->
<?php if($offers_result && mysqli_num_rows($offers_result) > 0): ?>
<section class="promo-banner">
    <div class="container">
        <div class="promo-grid">
            <?php while($offer = mysqli_fetch_assoc($offers_result)): ?>
            <div class="promo-card" style="background: linear-gradient(135deg, <?php echo $offer['bg_color'] ?? '#c9a96b'; ?> 0%, <?php echo $offer['bg_color_dark'] ?? '#b89456'; ?> 100%);">
                <div class="promo-content">
                    <h3><?php echo htmlspecialchars($offer['title']); ?></h3>
                    <p><?php echo htmlspecialchars($offer['description']); ?></p>
                    <?php if($offer['coupon_code']): ?>
                        <div class="promo-code">
                            <span>Use Code:</span>
                            <strong><?php echo $offer['coupon_code']; ?></strong>
                        </div>
                    <?php endif; ?>
                    <a href="products.php?offer=<?php echo $offer['id']; ?>" class="btn btn-light">Shop Now</a>
                </div>
                <?php if($offer['banner_image']): ?>
                <img src="assets/images/offers/<?php echo $offer['banner_image']; ?>" alt="<?php echo $offer['title']; ?>" class="promo-image">
                <?php endif; ?>
            </div>
            <?php endwhile; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Featured Products Section -->
<section class="featured-products">
    <div class="container">
        <div class="section-header">
            <h2>Featured Products</h2>
            <p>Discover our handpicked selection of premium furniture</p>
            <div class="section-line"></div>
        </div>
        
        <?php if(mysqli_num_rows($featured_result) > 0): ?>
        <div class="product-grid">
            <?php while($product = mysqli_fetch_assoc($featured_result)): 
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
                        <?php else: ?>
                            <span class="product-badge badge-instock">In Stock</span>
                        <?php endif; ?>
                        
                        <?php if($product['id'] <= 3): // Example condition for new products ?>
                            <span class="product-badge badge-new">New</span>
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
                        
                        <div class="product-rating">
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star-half-alt"></i>
                            <span>(4.5)</span>
                        </div>
                        
                        <p class="product-description">
                            <?php echo htmlspecialchars(substr($product['description'], 0, 60)); ?>...
                        </p>
                        
                        <div class="product-price">
                            NPR <?php echo number_format($product['price']); ?>
                        </div>
                        
                        <div class="product-actions">
                            <a href="order.php?product=<?php echo $product['id']; ?>" 
                               class="btn-order <?php echo $product['stock'] <= 0 ? 'disabled' : ''; ?>"
                               <?php echo $product['stock'] <= 0 ? 'onclick="return false;"' : ''; ?>>
                                <i class="fas fa-shopping-cart"></i> Buy Now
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
        
        <div class="section-footer">
            <a href="products.php" class="btn btn-outline">View All Products <i class="fas fa-arrow-right"></i></a>
        </div>
        <?php else: ?>
        <p class="no-products-message">No featured products available at the moment.</p>
        <?php endif; ?>
    </div>
</section>

<!-- Category Showcase -->
<?php if($categories_result && mysqli_num_rows($categories_result) > 0): ?>
<section class="category-showcase">
    <div class="container">
        <div class="section-header">
            <h2>Shop by Category</h2>
            <p>Browse our wide range of furniture categories</p>
            <div class="section-line"></div>
        </div>
        
        <div class="category-grid">
            <?php while($category = mysqli_fetch_assoc($categories_result)): ?>
            <a href="products.php?category=<?php echo urlencode($category['name']); ?>" class="category-card">
                <div class="category-icon">
                    <i class="fas <?php 
                        echo $category['icon'] ?? 
                        (rand(0, 1) ? 'fa-couch' : 
                        (rand(0, 1) ? 'fa-bed' : 
                        (rand(0, 1) ? 'fa-utensils' : 'fa-chair'))); 
                    ?>"></i>
                </div>
                <h3><?php echo htmlspecialchars($category['name']); ?></h3>
                <span class="category-count"><?php echo $category['product_count']; ?> Products</span>
            </a>
            <?php endwhile; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Services Section -->
<section class="services">
    <div class="container">
        <div class="section-header">
            <h2>Our Services</h2>
            <p>We provide complete furniture solutions for your home</p>
            <div class="section-line"></div>
        </div>
        
        <div class="service-grid">
            <div class="service-card">
                <div class="service-icon">
                    <i class="fas fa-couch"></i>
                </div>
                <h3>Custom Furniture</h3>
                <p>Get furniture made to your exact specifications with premium materials</p>
                <a href="custom-order.php" class="service-link">Learn More <i class="fas fa-arrow-right"></i></a>
            </div>
            
            <div class="service-card">
                <div class="service-icon">
                    <i class="fas fa-truck"></i>
                </div>
                <h3>Fast Delivery</h3>
                <p>Minimum delivery charge within Kathmandu valley for all orders above NPR 10,000</p>
                <a href="delivery.php" class="service-link">Learn More <i class="fas fa-arrow-right"></i></a>
            </div>
            
            <div class="service-card">
                <div class="service-icon">
                    <i class="fas fa-tools"></i>
                </div>
                <h3>Installation Service</h3>
                <p>Professional installation at your home by our trained technicians</p>
                <a href="installation.php" class="service-link">Learn More <i class="fas fa-arrow-right"></i></a>
            </div>
            
            <div class="service-card">
                <div class="service-icon">
                    <i class="fas fa-clock"></i>
                </div>
                <h3>Timely Delivery</h3>
                <p>We respect your time and deliver on schedule, every single time</p>
                <a href="delivery.php" class="service-link">Learn More <i class="fas fa-arrow-right"></i></a>
            </div>
            
            <div class="service-card">
                <div class="service-icon">
                    <i class="fas fa-shield-alt"></i>
                </div>
                <h3>1 Year Warranty</h3>
                <p>All our products come with comprehensive warranty coverage</p>
                <a href="warranty.php" class="service-link">Learn More <i class="fas fa-arrow-right"></i></a>
            </div>
            
            <div class="service-card">
                <div class="service-icon">
                    <i class="fas fa-undo"></i>
                </div>
                <h3>7 Days Return</h3>
                <p>Easy return policy within 7 days if you're not completely satisfied</p>
                <a href="returns.php" class="service-link">Learn More <i class="fas fa-arrow-right"></i></a>
            </div>
        </div>
    </div>
</section>

<!-- Testimonials Section -->
<!-- <section class="testimonials">
    <div class="container">
        <div class="section-header">
            <h2>What Our Customers Say</h2>
            <p>Trusted by hundreds of happy customers across Nepal</p>
            <div class="section-line"></div>
        </div>
        
        <div class="testimonial-grid">
            <div class="testimonial-card">
                <div class="testimonial-rating">
                    <i class="fas fa-star"></i>
                    <i class="fas fa-star"></i>
                    <i class="fas fa-star"></i>
                    <i class="fas fa-star"></i>
                    <i class="fas fa-star"></i>
                </div>
                <p class="testimonial-text">"Excellent quality furniture and great service. The delivery was on time and the installation team was very professional."</p>
                <div class="testimonial-author">
                    <div class="author-avatar">RP</div>
                    <div class="author-info">
                        <h4>Ram Prasad</h4>
                        <span>Kathmandu</span>
                    </div>
                </div>
            </div>
            
            <div class="testimonial-card">
                <div class="testimonial-rating">
                    <i class="fas fa-star"></i>
                    <i class="fas fa-star"></i>
                    <i class="fas fa-star"></i>
                    <i class="fas fa-star"></i>
                    <i class="fas fa-star"></i>
                </div>
                <p class="testimonial-text">"Ordered a modular kitchen and it exceeded my expectations. The team was very helpful in designing it according to my space."</p>
                <div class="testimonial-author">
                    <div class="author-avatar">SS</div>
                    <div class="author-info">
                        <h4>Shristi Sharma</h4>
                        <span>Patan</span>
                    </div>
                </div>
            </div>
            
            <div class="testimonial-card">
                <div class="testimonial-rating">
                    <i class="fas fa-star"></i>
                    <i class="fas fa-star"></i>
                    <i class="fas fa-star"></i>
                    <i class="fas fa-star"></i>
                    <i class="fas fa-star-half-alt"></i>
                </div>
                <p class="testimonial-text">"Great collection of furniture at reasonable prices. The customer support was very responsive to all my queries."</p>
                <div class="testimonial-author">
                    <div class="author-avatar">BG</div>
                    <div class="author-info">
                        <h4>Bikash Gurung</h4>
                        <span>Pokhara</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section> -->

<!-- Newsletter Section -->
<section class="newsletter">
    <div class="container">
        <div class="newsletter-content">
            <h2>Subscribe to Our Newsletter</h2>
            <p>Get updates about new products, special offers, and furniture care tips</p>
            <form class="newsletter-form" method="POST" action="subscribe.php">
                <div class="newsletter-input-group">
                    <input type="email" name="email" placeholder="Enter your email address" required>
                    <button type="submit" class="btn btn-primary">Subscribe</button>
                </div>
                <label class="checkbox-container">
                    <input type="checkbox" required>
                    <span class="checkmark"></span>
                    I agree to receive marketing emails and accept the privacy policy
                </label>
            </form>
        </div>
    </div>
</section>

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

<style>
/* Hero Slider Styles */
.hero-slider {
    position: relative;
    height: 600px;
    overflow: hidden;
}

.slider-container {
    height: 100%;
    position: relative;
}

.slide {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background-size: cover;
    background-position: center;
    opacity: 0;
    transition: opacity 0.5s ease;
    display: flex;
    align-items: center;
    justify-content: center;
    text-align: center;
}

.slide.active {
    opacity: 1;
}

.slide-content {
    color: white;
    max-width: 800px;
    padding: 0 20px;
    animation: fadeInUp 1s ease;
}

@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.slide-subtitle {
    font-size: 1.2rem;
    text-transform: uppercase;
    letter-spacing: 2px;
    margin-bottom: 15px;
    display: block;
    color: var(--primary-gold, #c9a96b);
}

.slide-title {
    font-size: 3.5rem;
    font-weight: 700;
    margin-bottom: 20px;
    font-family: var(--font-secondary, 'Playfair Display', serif);
}

.slide-description {
    font-size: 1.2rem;
    margin-bottom: 30px;
    opacity: 0.9;
}

.slide-buttons {
    display: flex;
    gap: 20px;
    justify-content: center;
}

.btn-outline {
    background: transparent;
    border: 2px solid white;
    color: white;
}

.btn-outline:hover {
    background: white;
    color: var(--gray-900, #1a2634);
}

.slider-controls {
    position: absolute;
    bottom: 30px;
    right: 30px;
    display: flex;
    gap: 10px;
    z-index: 10;
}

.slider-prev,
.slider-next {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.2);
    border: 2px solid white;
    color: white;
    cursor: pointer;
    transition: all 0.3s;
    display: flex;
    align-items: center;
    justify-content: center;
}

.slider-prev:hover,
.slider-next:hover {
    background: var(--primary-gold, #c9a96b);
    border-color: var(--primary-gold, #c9a96b);
}

/* Promo Banner */
.promo-banner {
    padding: 60px 0;
    background: linear-gradient(135deg, #f5f7fa, #eef2f7);
}

/* Grid Layout */
.promo-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
    gap: 35px;
}

/* Card */
.promo-card {
    border-radius: 16px;
    overflow: hidden;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 35px;
    color: white;
    position: relative;
    transition: all 0.35s ease;
    box-shadow: 0 10px 25px rgba(0,0,0,0.08);
}

/* Gradient backgrounds for cards */
.promo-card:nth-child(1){
    background: linear-gradient(135deg,#ff7a18,#ffb347);
}

.promo-card:nth-child(2){
    background: linear-gradient(135deg,#4facfe,#00f2fe);
}

.promo-card:nth-child(3){
    background: linear-gradient(135deg,#667eea,#764ba2);
}

/* Hover Effect */
.promo-card:hover{
    transform: translateY(-8px) scale(1.02);
    box-shadow: 0 20px 40px rgba(0,0,0,0.15);
}

/* Content */
.promo-content {
    flex: 1;
}

.promo-content h3 {
    font-size: 1.6rem;
    margin-bottom: 10px;
    font-weight: 600;
}

.promo-content p {
    margin-bottom: 18px;
    opacity: 0.9;
}

/* Promo Code */
.promo-code {
    background: rgba(255,255,255,0.25);
    backdrop-filter: blur(6px);
    padding: 8px 16px;
    border-radius: 50px;
    display: inline-block;
    margin-bottom: 18px;
}

.promo-code span {
    margin-right: 10px;
}

.promo-code strong {
    font-size: 1.2rem;
    letter-spacing: 2px;
}

/* Button */
.btn-light {
    background: white;
    color: #1a2634;
    padding: 10px 22px;
    border-radius: 30px;
    font-weight: 600;
    transition: all 0.3s ease;
}

.btn-light:hover {
    background: #f1f1f1;
    transform: translateY(-3px);
    box-shadow: 0 6px 15px rgba(0,0,0,0.15);
}

/* Image */
.promo-image {
    max-width: 150px;
    max-height: 150px;
    object-fit: contain;
    margin-left: 20px;
    transition: transform 0.4s ease;
}

/* Image hover animation */
.promo-card:hover .promo-image{
    transform: scale(1.1) rotate(-3deg);
}

/* Section Styles */
.section-header {
    text-align: center;
    margin-bottom: 50px;
}

.section-header h2 {
    font-size: 2.5rem;
    color: var(--gray-900, #1a2634);
    margin-bottom: 15px;
    font-family: var(--font-secondary, 'Playfair Display', serif);
}

.section-header p {
    color: var(--gray-600, #7f8c8d);
    font-size: 1.1rem;
    margin-bottom: 20px;
}

.section-line {
    width: 80px;
    height: 3px;
    background: var(--primary-gold, #c9a96b);
    margin: 0 auto;
}

.section-footer {
    text-align: center;
    margin-top: 40px;
}

/* Featured Products Section */
.featured-products {
    padding: 80px 0;
    background: white;
}

.product-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 30px;
}

.product-card {
    background: white;
    border-radius: var(--radius-lg, 10px);
    overflow: hidden;
    box-shadow: var(--shadow-md, 0 5px 15px rgba(0,0,0,0.1));
    transition: all 0.3s;
    position: relative;
    border: 1px solid var(--gray-200, #ecf0f1);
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
}

.badge-out { background: var(--danger-red, #e74c3c); color: white; }
.badge-low { background: var(--warning-orange, #f39c12); color: white; }
.badge-instock { background: var(--success-green, #27ae60); color: white; }
.badge-new { background: var(--primary-gold, #c9a96b); color: white; }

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

.product-rating {
    color: #f39c12;
    margin-bottom: 10px;
}

.product-rating span {
    color: var(--gray-600, #7f8c8d);
    margin-left: 5px;
}

.product-description {
    color: var(--gray-600, #7f8c8d);
    font-size: 0.9rem;
    margin-bottom: 15px;
    line-height: 1.6;
}

.product-price {
    font-size: 1.3rem;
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
    padding: 10px;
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
}

.btn-order:hover:not(.disabled) {
    background: var(--primary-gold-dark, #b89456);
    transform: translateY(-2px);
}

.btn-order.disabled {
    background: var(--gray-400, #bdc3c7);
    cursor: not-allowed;
}

.btn-wishlist {
    width: 45px;
    padding: 10px;
    background: var(--gray-200, #ecf0f1);
    border: none;
    border-radius: var(--radius-md, 8px);
    color: var(--gray-600, #7f8c8d);
    cursor: pointer;
    transition: all 0.3s;
}

.btn-wishlist:hover:not(:disabled) {
    background: var(--danger-red, #e74c3c);
    color: white;
}

.btn-wishlist.in-wishlist {
    background: #f8d7da;
    color: var(--danger-red, #e74c3c);
}

/* Category Showcase */
.category-showcase {
    padding: 80px 0;
    background: var(--light-bg, #f5f7fa);
}

.category-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 30px;
}

.category-card {
    background: white;
    padding: 30px 20px;
    border-radius: var(--radius-lg, 10px);
    text-align: center;
    text-decoration: none;
    color: inherit;
    transition: all 0.3s;
    border: 1px solid transparent;
}

.category-card:hover {
    transform: translateY(-5px);
    box-shadow: var(--shadow-lg, 0 10px 25px rgba(0,0,0,0.15));
    border-color: var(--primary-gold, #c9a96b);
}

.category-icon {
    width: 80px;
    height: 80px;
    background: var(--primary-gold-light, #f8f4ed);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 20px;
    transition: all 0.3s;
}

.category-card:hover .category-icon {
    background: var(--primary-gold, #c9a96b);
}

.category-icon i {
    font-size: 2.5rem;
    color: var(--primary-gold, #c9a96b);
    transition: all 0.3s;
}

.category-card:hover .category-icon i {
    color: white;
}

.category-card h3 {
    margin-bottom: 10px;
    font-size: 1.2rem;
}

.category-count {
    color: var(--gray-500, #95a5a6);
    font-size: 0.9rem;
}

/* Services Section */
.services {
    padding: 80px 0;
    background: white;
}

.service-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 30px;
}

.service-card {
    text-align: center;
    padding: 40px 30px;
    border-radius: var(--radius-lg, 10px);
    transition: all 0.3s;
    border: 1px solid var(--gray-200, #ecf0f1);
}

.service-card:hover {
    transform: translateY(-5px);
    box-shadow: var(--shadow-lg, 0 10px 25px rgba(0,0,0,0.15));
    border-color: var(--primary-gold, #c9a96b);
}

.service-icon {
    width: 100px;
    height: 100px;
    background: var(--primary-gold-light, #f8f4ed);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 25px;
    transition: all 0.3s;
}

.service-card:hover .service-icon {
    background: var(--primary-gold, #c9a96b);
}

.service-icon i {
    font-size: 3rem;
    color: var(--primary-gold, #c9a96b);
    transition: all 0.3s;
}

.service-card:hover .service-icon i {
    color: white;
}

.service-card h3 {
    margin-bottom: 15px;
    font-size: 1.3rem;
}

.service-card p {
    color: var(--gray-600, #7f8c8d);
    margin-bottom: 20px;
    line-height: 1.8;
}

.service-link {
    color: var(--primary-gold, #c9a96b);
    text-decoration: none;
    font-weight: 600;
    transition: all 0.3s;
    display: inline-flex;
    align-items: center;
    gap: 5px;
}

.service-link:hover {
    color: var(--primary-gold-dark, #b89456);
    gap: 10px;
}

/* Testimonials Section */
.testimonials {
    padding: 80px 0;
    background: linear-gradient(135deg, var(--dark-bg, #1a2634) 0%, var(--darker-bg, #2c3e50) 100%);
    color: white;
}

.testimonials .section-header h2,
.testimonials .section-header p {
    color: white;
}

.testimonial-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 30px;
}

.testimonial-card {
    background: rgba(255, 255, 255, 0.1);
    padding: 30px;
    border-radius: var(--radius-lg, 10px);
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255, 255, 255, 0.2);
    transition: all 0.3s;
}

.testimonial-card:hover {
    transform: translateY(-5px);
    background: rgba(255, 255, 255, 0.15);
}

.testimonial-rating {
    color: #f39c12;
    margin-bottom: 15px;
}

.testimonial-text {
    font-size: 1rem;
    line-height: 1.8;
    margin-bottom: 20px;
    font-style: italic;
}

.testimonial-author {
    display: flex;
    align-items: center;
    gap: 15px;
}

.author-avatar {
    width: 50px;
    height: 50px;
    background: var(--primary-gold, #c9a96b);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 600;
    font-size: 1.2rem;
}

.author-info h4 {
    margin-bottom: 5px;
}

.author-info span {
    font-size: 0.9rem;
    opacity: 0.8;
}

/* Newsletter Section */
.newsletter {
    padding: 60px 0;
    background: white;
}

.newsletter-content {
    max-width: 600px;
    margin: 0 auto;
    text-align: center;
}

.newsletter-content h2 {
    margin-bottom: 15px;
}

.newsletter-content p {
    color: var(--gray-600, #7f8c8d);
    margin-bottom: 30px;
}

.newsletter-form {
    text-align: left;
}

.newsletter-input-group {
    display: flex;
    gap: 10px;
    margin-bottom: 15px;
}

.newsletter-input-group input {
    flex: 1;
    padding: 15px;
    border: 2px solid var(--gray-300, #e0e0e0);
    border-radius: var(--radius-md, 8px);
    font-size: 1rem;
}

.newsletter-input-group input:focus {
    outline: none;
    border-color: var(--primary-gold, #c9a96b);
}

.checkbox-container {
    display: flex;
    align-items: center;
    gap: 10px;
    cursor: pointer;
    font-size: 0.9rem;
    color: var(--gray-600, #7f8c8d);
}

.checkbox-container input {
    width: auto;
    margin-right: 5px;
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
}

.modal-content {
    background-color: white;
    margin: 5% auto;
    padding: 30px;
    border-radius: var(--radius-lg, 10px);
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
    color: var(--gray-500, #95a5a6);
    z-index: 1;
}

.close:hover {
    color: var(--danger-red, #e74c3c);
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

/* Responsive Design */
@media (max-width: 768px) {
    .slide-title {
        font-size: 2rem;
    }
    
    .slide-buttons {
        flex-direction: column;
        gap: 10px;
    }
    
    .promo-card {
        flex-direction: column;
        text-align: center;
    }
    
    .promo-image {
        margin-left: 0;
        margin-top: 20px;
    }
    
    .section-header h2 {
        font-size: 2rem;
    }
    
    .newsletter-input-group {
        flex-direction: column;
    }
    
    .modal-content {
        margin: 10% auto;
        padding: 20px;
    }
}

@media (max-width: 480px) {
    .hero-slider {
        height: 500px;
    }
    
    .slide-title {
        font-size: 1.5rem;
    }
    
    .product-actions {
        flex-direction: column;
    }
    
    .btn-wishlist {
        width: 100%;
    }
}
</style>

<!-- JavaScript Functions -->
<script>
// Quick view function
function quickView(productId) {
    const modal = document.getElementById('quickViewModal');
    const content = document.getElementById('quickViewContent');
    
    content.innerHTML = '<div class="loading-spinner"><i class="fas fa-spinner fa-spin"></i> Loading...</div>';
    modal.style.display = 'block';
    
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

// Wishlist function
function addToWishlist(productId, button) {
    <?php if(isset($_SESSION['user_id'])): ?>
        
        const originalHtml = button.innerHTML;
        button.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
        button.disabled = true;
        
        const formData = new FormData();
        formData.append('product_id', productId);
        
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
            } else {
                showNotification(data.message, 'error');
                button.innerHTML = '<i class="far fa-heart"></i>';
                button.disabled = false;
            }
        })
        .catch(error => {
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

// Notification function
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

// Close modal when clicking outside
window.onclick = function(event) {
    const modal = document.getElementById('quickViewModal');
    if (event.target == modal) {
        modal.style.display = 'none';
    }
}

// Slider functionality (if needed)
document.addEventListener('DOMContentLoaded', function() {
    // Simple slider autoplay
    let currentSlide = 0;
    const slides = document.querySelectorAll('.slide');
    
    if (slides.length > 1) {
        setInterval(() => {
            slides[currentSlide].classList.remove('active');
            currentSlide = (currentSlide + 1) % slides.length;
            slides[currentSlide].classList.add('active');
        }, 5000);
    }
});
</script>

<?php require_once 'includes/footer.php'; ?>