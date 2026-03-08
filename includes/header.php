<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="<?php echo SITE_URL; ?>assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700&family=Playfair+Display:wght@400;500;600;700&display=swap" rel="stylesheet">
    <?php
    // Get favicon from settings
    $favicon_query = "SELECT site_favicon FROM settings WHERE id = 1";
    $favicon_result = mysqli_query($conn, $favicon_query);
    $favicon = mysqli_fetch_assoc($favicon_result);
    $favicon_file = $favicon['site_favicon'] ?? 'favicon.ico';
    ?>
    <link rel="icon" type="image/x-icon" href="<?php echo SITE_URL; ?>assets/images/<?php echo $favicon_file; ?>">
    <link rel="shortcut icon" href="<?php echo SITE_URL; ?>assets/images/<?php echo $favicon_file; ?>">
</head>
<body>
    <header>
        <div class="container">
            <div class="header-left">
                <div class="logo-container">
                    <div class="logo-icon">
                        <a href="index.php">
                        <img src="<?php echo SITE_URL; ?>assets/images/logo.png" alt="Kathmandu Om Shree"></a>
                    </div>
                    <div class="brand-text">
                        <a href="index.php" style="text-decoration: none;">
                            <h1 class="brand-name">Kathmandu Om Shree</h1>
                            <p class="brand-tagline">Parquet and Suppliers</p>
                            <span class="brand-motto">Your Comfort, Our Priority</span>
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Mobile Menu Toggle -->
            <div class="menu-toggle" id="menuToggle">
                <i class="fas fa-bars"></i>
            </div>
            
            <nav id="mainNav">
                <ul>
                    <li><a href="<?php echo SITE_URL; ?>" class="<?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : ''; ?>"><i class="fas fa-home"></i> <span>Home</span></a></li>
                    <li><a href="<?php echo SITE_URL; ?>products.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'products.php' ? 'active' : ''; ?>"><i class="fas fa-chair"></i> <span>Products</span></a></li>
                    
                    <!-- Blog Dropdown -->
                    <li class="dropdown">
                        <a href="#" class="dropdown-toggle">
                            <i class="fas fa-blog"></i> <span>Blog</span>
                            <i class="fas fa-chevron-down"></i>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a href="<?php echo SITE_URL; ?>blog.php"><i class="fas fa-newspaper"></i> All Posts</a></li>
                            <li><a href="<?php echo SITE_URL; ?>blog.php?category=buying-guides"><i class="fas fa-shopping-cart"></i> Buying Guides</a></li>
                            <li><a href="<?php echo SITE_URL; ?>blog.php?category=care-maintenance"><i class="fas fa-tools"></i> Care & Maintenance</a></li>
                            <li><a href="<?php echo SITE_URL; ?>blog.php?category=design-inspiration"><i class="fas fa-paint-brush"></i> Design Inspiration</a></li>
                            <li><a href="<?php echo SITE_URL; ?>blog.php?category=nepali-decor"><i class="fas fa-map-marker-alt"></i> Nepali Decor</a></li>
                            <li class="divider"></li>
                            <li><a href="<?php echo SITE_URL; ?>blog.php?tag=furniture-tips"><i class="fas fa-tag"></i> Popular Tags</a></li>
                        </ul>
                    </li>
                    
                    <?php if(isset($_SESSION['user_id'])): ?>
                       
                        
                        <!-- Wishlist with count -->
                        <li>
                            <a href="<?php echo SITE_URL; ?>wishlist.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'wishlist.php' ? 'active' : ''; ?>">
                                <i class="fas fa-heart"></i> <span>Wishlist</span>
                                <?php
                                // Get wishlist count
                                $wishlist_count_query = "SELECT COUNT(*) as count FROM wishlist WHERE user_id = {$_SESSION['user_id']}";
                                $wishlist_count_result = mysqli_query($conn, $wishlist_count_query);
                                if ($wishlist_count_result && mysqli_num_rows($wishlist_count_result) > 0) {
                                    $wishlist_count = mysqli_fetch_assoc($wishlist_count_result)['count'];
                                    if($wishlist_count > 0): ?>
                                        <span class="wishlist-count"><?php echo $wishlist_count; ?></span>
                                    <?php endif;
                                } ?>
                            </a>
                        </li>
                        
                        <!-- Custom Orders Link -->
                        <li>
                            <a href="<?php echo SITE_URL; ?>custom-order.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'custom-order.php' ? 'active' : ''; ?>">
                                <i class="fas fa-pencil-ruler"></i> <span>Custom Order</span>
                            </a>
                        </li>
                        
                        <!-- User dropdown -->
                        <li class="dropdown">
                            <a href="#" class="dropdown-toggle">
                                <i class="fas fa-user-circle"></i> <span><?php echo htmlspecialchars($_SESSION['username']); ?></span>
                                <i class="fas fa-chevron-down"></i>
                            </a>
                            <ul class="dropdown-menu">
                                <li><a href="<?php echo SITE_URL; ?>order-history.php"><i class="fas fa-history"></i> My Orders</a></li>
                                <li><a href="<?php echo SITE_URL; ?>my-custom-orders.php"><i class="fas fa-pencil-ruler"></i> Custom Orders</a></li>
                                <li><a href="<?php echo SITE_URL; ?>wishlist.php"><i class="fas fa-heart"></i> Wishlist</a></li>
                                <li><a href="<?php echo SITE_URL; ?>profile.php"><i class="fas fa-user-cog"></i> My Profile</a></li>
                                <li class="divider"></li>
                                <li><a href="<?php echo SITE_URL; ?>logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
                            </ul>
                        </li>
                        
                    <?php else: ?>
                        <!-- Not logged in -->
                        <li><a href="<?php echo SITE_URL; ?>login.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'login.php' ? 'active' : ''; ?>"><i class="fas fa-sign-in-alt"></i> <span>Login</span></a></li>
                        <li><a href="<?php echo SITE_URL; ?>register.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'register.php' ? 'active' : ''; ?>"><i class="fas fa-user-plus"></i> <span>Register</span></a></li>
                    <?php endif; ?>
                    
                    <!-- Admin Panel Link -->
                    <?php if(isset($_SESSION['role']) && $_SESSION['role'] == 'admin'): ?>
                        <li class="dropdown">
                            <a href="#" class="dropdown-toggle">
                                <i class="fas fa-shield-alt"></i> <span>Admin</span>
                                <i class="fas fa-chevron-down"></i>
                            </a>
                            <ul class="dropdown-menu">
                                <li><a href="<?php echo SITE_URL; ?>admin/dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                                <li><a href="<?php echo SITE_URL; ?>admin/manage_orders.php"><i class="fas fa-shopping-cart"></i> Orders</a></li>
                                <li><a href="<?php echo SITE_URL; ?>admin/manage_products.php"><i class="fas fa-chair"></i> Products</a></li>
                                <li><a href="<?php echo SITE_URL; ?>admin/custom-orders.php"><i class="fas fa-pencil-ruler"></i> Custom Orders</a></li>
                                <li><a href="<?php echo SITE_URL; ?>admin/blog-posts.php"><i class="fas fa-blog"></i> Blog Posts</a></li>
                                <li><a href="<?php echo SITE_URL; ?>admin/categories.php"><i class="fas fa-tags"></i> Categories</a></li>
                                <li><a href="<?php echo SITE_URL; ?>admin/coupons.php"><i class="fas fa-ticket-alt"></i> Coupons</a></li>
                                <li><a href="<?php echo SITE_URL; ?>admin/offers.php"><i class="fas fa-gift"></i> Offers</a></li>
                                <li><a href="<?php echo SITE_URL; ?>admin/manage_users.php"><i class="fas fa-users"></i> Users</a></li>
                                <li><a href="<?php echo SITE_URL; ?>admin/reports.php"><i class="fas fa-chart-bar"></i> Reports</a></li>
                                <li><a href="<?php echo SITE_URL; ?>admin/settings.php"><i class="fas fa-cog"></i> Settings</a></li>
                            </ul>
                        </li>
                    <?php endif; ?>
                </ul>
            </nav>
        </div>
    </header>
    
    <main>

<style>
/* Import Professional Fonts */
@import url('https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700&family=Playfair+Display:wght@400;500;600;700&display=swap');

/* Reset and Base Styles */
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Montserrat', sans-serif;
    line-height: 1.6;
    color: #2c3e50;
    background: #f5f7fa;
}

/* Header Styles - Professional Dark Theme */
header {
    background: linear-gradient(135deg, #1a2634 0%, #2c3e50 100%);
    color: white;
    padding: 0;
    box-shadow: 0 4px 20px rgba(0,0,0,0.15);
    position: sticky;
    top: 0;
    z-index: 1000;
    border-bottom: 3px solid #c9a96b;
    height: 120px;
    display: flex;
    align-items: center;
}

header .container {
    display: flex;
    justify-content: space-between;
    align-items: center;
    max-width: 1400px;
    margin: 0 auto;
    padding: 0 40px;
    width: 100%;
    height: 100%;
}

/* Header Left Section with Logo and Brand */
.header-left {
    flex: 0 0 auto;
}

.logo-container {
    display: flex;
    align-items: center;
    gap: 20px;
}

.logo-icon {
    width: 90px;
    height: 90px;
    background: transparent;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    transition: transform 0.3s ease;
    filter: drop-shadow(0 4px 8px rgba(0, 0, 0, 0.2));
}

.logo-icon:hover {
    transform: scale(1.05);
}

.logo-icon img {
    width: 100%;
    height: 100%;
    object-fit: contain;
    image-rendering: -webkit-optimize-contrast;
    image-rendering: crisp-edges;
}

.brand-text a {
    text-decoration: none;
}

.brand-name {
    font-family: 'Playfair Display', serif;
    font-size: 2rem;
    font-weight: 700;
    margin: 0;
    line-height: 1.2;
    background: linear-gradient(135deg, #ffffff 0%, #f5e6d3 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    text-shadow: 2px 2px 4px rgba(0,0,0,0.2);
    letter-spacing: -0.5px;
}

.brand-tagline {
    font-size: 0.95rem;
    font-weight: 500;
    margin: 2px 0;
    color: #e0e0e0;
    letter-spacing: 1px;
    text-transform: uppercase;
}

.brand-motto {
    font-size: 0.8rem;
    color: #c9a96b;
    font-style: italic;
    display: inline-block;
    background: rgba(0,0,0,0.3);
    padding: 3px 12px;
    border-radius: 20px;
    margin-top: 3px;
    font-weight: 400;
    letter-spacing: 0.5px;
}

/* Desktop Navigation */
nav ul {
    display: flex;
    list-style: none;
    gap: 5px;
    margin: 0;
    padding: 0;
    align-items: center;
}

nav a {
    color: #ecf0f1;
    text-decoration: none;
    padding: 10px 18px;
    transition: all 0.3s ease;
    border-radius: 40px;
    font-size: 0.95rem;
    font-weight: 500;
    display: flex;
    align-items: center;
    gap: 8px;
    position: relative;
    border: 1px solid transparent;
}

nav a i {
    font-size: 1.1rem;
    transition: all 0.3s ease;
    color: #c9a96b;
}

nav a:hover {
    background: rgba(201, 169, 107, 0.1);
    border-color: #c9a96b;
    transform: translateY(-2px);
}

nav a:hover i {
    transform: translateY(-2px);
    color: #d4b27e;
}

nav a.active {
    background: #c9a96b;
    color: #1a2634;
    font-weight: 600;
    border-color: #c9a96b;
}

nav a.active i {
    color: #1a2634;
}

nav a.active::after {
    display: none;
}

/* Dropdown Styles */
.dropdown {
    position: relative;
}

.dropdown-menu {
    display: none;
    position: absolute;
    top: 100%;
    right: 0;
    background: #ffffff;
    min-width: 240px;
    box-shadow: 0 15px 40px rgba(0,0,0,0.15);
    border-radius: 12px;
    z-index: 1000;
    padding: 10px 0;
    border: 1px solid rgba(201, 169, 107, 0.2);
    animation: slideDown 0.3s ease;
}

@keyframes slideDown {
    from {
        opacity: 0;
        transform: translateY(-10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.dropdown:hover .dropdown-menu {
    display: block;
}

.dropdown-menu li {
    display: block;
    margin: 0;
}

.dropdown-menu li a {
    color: #2c3e50;
    padding: 12px 20px;
    display: flex;
    align-items: center;
    gap: 12px;
    font-size: 0.95rem;
    border-radius: 0;
    background: transparent;
    transition: all 0.3s ease;
    border: none;
    transform: none;
}

.dropdown-menu li a i {
    width: 20px;
    color: #c9a96b;
    transition: all 0.3s ease;
}

.dropdown-menu li a:hover {
    background: #f8f4ed;
    color: #1a2634;
    padding-left: 25px;
    border: none;
}

.dropdown-menu li a:hover i {
    color: #c9a96b;
}

.dropdown-menu .divider {
    height: 1px;
    background: linear-gradient(to right, transparent, #c9a96b, transparent);
    margin: 8px 20px;
}

/* Count Badges - Updated to Gold Theme */
.cart-count,
.wishlist-count {
    background: #c9a96b;
    color: #1a2634;
    border-radius: 50%;
    padding: 2px 6px;
    font-size: 0.7rem;
    margin-left: 5px;
    position: relative;
    top: -1px;
    display: inline-block;
    min-width: 18px;
    text-align: center;
    font-weight: 700;
    box-shadow: 0 2px 5px rgba(201, 169, 107, 0.3);
    animation: gentlePulse 3s infinite;
}

@keyframes gentlePulse {
    0%, 100% {
        transform: scale(1);
    }
    50% {
        transform: scale(1.05);
    }
}

/* Mobile Menu Toggle */
.menu-toggle {
    display: none;
    font-size: 1.8rem;
    cursor: pointer;
    color: white;
    padding: 10px 15px;
    transition: all 0.3s ease;
    background: rgba(201, 169, 107, 0.1);
    border-radius: 40px;
    border: 1px solid rgba(201, 169, 107, 0.3);
}

.menu-toggle:hover {
    background: #c9a96b;
    color: #1a2634;
    transform: translateY(-2px);
}

/* Desktop Navigation - Hover Effects */
@media (min-width: 769px) {
    nav a::before {
        content: '';
        position: absolute;
        bottom: 0;
        left: 50%;
        transform: translateX(-50%);
        width: 0;
        height: 2px;
        background: #c9a96b;
        transition: width 0.3s ease;
    }
    
    nav a:hover::before {
        width: 30px;
    }
    
    nav a.active::before {
        display: none;
    }
}

/* Tablet Navigation */
@media (max-width: 992px) {
    header .container {
        padding: 0 25px;
    }
    
    .logo-icon {
        width: 75px;
        height: 75px;
    }
    
    .brand-name {
        font-size: 1.6rem;
    }
    
    .brand-tagline {
        font-size: 0.85rem;
    }
    
    .brand-motto {
        font-size: 0.75rem;
    }
    
    nav a {
        padding: 8px 14px;
        font-size: 0.9rem;
    }
}

/* Mobile Navigation */
@media (max-width: 768px) {
    header {
        height: 100px;
    }
    
    header .container {
        padding: 0 20px;
    }
    
    .logo-icon {
        width: 65px;
        height: 65px;
    }
    
    .brand-name {
        font-size: 1.3rem;
    }
    
    .brand-tagline {
        font-size: 0.8rem;
    }
    
    .brand-motto {
        font-size: 0.7rem;
        padding: 2px 8px;
    }
    
    .menu-toggle {
        display: block;
        margin-left: 0;
        margin-top: 0;
    }
    
    nav {
        position: absolute;
        top: 100%;
        left: 0;
        right: 0;
        background: #1a2634;
        padding: 0;
        max-height: 0;
        overflow: hidden;
        transition: max-height 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        box-shadow: 0 20px 30px rgba(0,0,0,0.2);
        z-index: 999;
        border-top: 2px solid #c9a96b;
    }
    
    nav.active {
        max-height: 600px;
        overflow-y: auto;
    }
    
    nav ul {
        flex-direction: column;
        padding: 20px;
        gap: 8px;
    }
    
    nav ul li {
        width: 100%;
    }
    
    nav ul li a {
        padding: 15px 20px;
        border-radius: 12px;
        justify-content: flex-start;
        border: 1px solid transparent;
    }
    
    nav ul li a i {
        width: 25px;
    }
    
    nav ul li a:hover {
        background: rgba(201, 169, 107, 0.15);
        border-color: #c9a96b;
    }
    
    nav a.active {
        background: #c9a96b;
        color: #1a2634;
    }
    
    nav a.active i {
        color: #1a2634;
    }
    
    /* Mobile Dropdown */
    .dropdown-menu {
        position: static;
        box-shadow: none;
        background: rgba(0,0,0,0.2);
        margin: 5px 0 5px 20px;
        border-radius: 12px;
        display: none;
        width: calc(100% - 20px);
        animation: none;
        border: 1px solid rgba(201, 169, 107, 0.2);
    }
    
    .dropdown.active .dropdown-menu {
        display: block;
    }
    
    .dropdown-menu li a {
        color: #ecf0f1;
        padding: 12px 20px 12px 45px;
    }
    
    .dropdown-menu li a i {
        color: #c9a96b;
    }
    
    .dropdown-menu li a:hover {
        background: rgba(201, 169, 107, 0.15);
        color: #c9a96b;
    }
    
    .dropdown-menu .divider {
        background: rgba(201, 169, 107, 0.3);
        margin: 8px 20px;
    }
    
    .dropdown-toggle {
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    
    .dropdown-toggle .fa-chevron-down {
        transition: transform 0.3s;
        font-size: 0.9rem;
    }
    
    .dropdown.active .dropdown-toggle .fa-chevron-down {
        transform: rotate(180deg);
    }
    
    /* Count badges in mobile */
    .cart-count,
    .wishlist-count {
        margin-left: auto;
        background: #c9a96b;
        color: #1a2634;
    }
}

/* Small Mobile Devices */
@media (max-width: 480px) {
    header {
        height: 90px;
    }
    
    .logo-container {
        gap: 10px;
    }
    
    .logo-icon {
        width: 55px;
        height: 55px;
    }
    
    .brand-name {
        font-size: 1.1rem;
    }
    
    .brand-tagline,
    .brand-motto {
        display: none;
    }
}

/* Active page indicator - Updated to Gold */
nav a.active {
    background: #c9a96b;
    color: #1a2634;
    font-weight: 600;
}

/* Scrollbar Styling */
::-webkit-scrollbar {
    width: 10px;
}

::-webkit-scrollbar-track {
    background: #f1f1f1;
}

::-webkit-scrollbar-thumb {
    background: #c9a96b;
    border-radius: 5px;
}

::-webkit-scrollbar-thumb:hover {
    background: #b89456;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Mobile menu toggle
    const menuToggle = document.getElementById('menuToggle');
    const mainNav = document.getElementById('mainNav');
    const dropdownToggles = document.querySelectorAll('.dropdown-toggle');
    
    // Toggle main menu
    if (menuToggle) {
        menuToggle.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            mainNav.classList.toggle('active');
            
            // Change icon
            const icon = this.querySelector('i');
            if (mainNav.classList.contains('active')) {
                icon.className = 'fas fa-times';
                document.body.style.overflow = 'hidden';
            } else {
                icon.className = 'fas fa-bars';
                document.body.style.overflow = '';
                
                // Close all dropdowns when closing menu
                document.querySelectorAll('.dropdown.active').forEach(drop => {
                    drop.classList.remove('active');
                });
            }
        });
    }
    
    // Handle dropdown toggles for mobile
    dropdownToggles.forEach(toggle => {
        toggle.addEventListener('click', function(e) {
            if (window.innerWidth <= 768) {
                e.preventDefault();
                e.stopPropagation();
                
                const dropdown = this.closest('.dropdown');
                
                // Close other dropdowns
                dropdownToggles.forEach(otherToggle => {
                    const otherDropdown = otherToggle.closest('.dropdown');
                    if (otherDropdown !== dropdown && otherDropdown.classList.contains('active')) {
                        otherDropdown.classList.remove('active');
                    }
                });
                
                // Toggle current dropdown
                dropdown.classList.toggle('active');
            }
        });
    });
    
    // Close menu when clicking outside
    document.addEventListener('click', function(event) {
        if (window.innerWidth <= 768) {
            const isClickInside = menuToggle?.contains(event.target) || mainNav?.contains(event.target);
            
            if (!isClickInside && mainNav?.classList.contains('active')) {
                mainNav.classList.remove('active');
                if (menuToggle) {
                    const icon = menuToggle.querySelector('i');
                    icon.className = 'fas fa-bars';
                }
                document.body.style.overflow = '';
                
                // Close all dropdowns
                document.querySelectorAll('.dropdown.active').forEach(drop => {
                    drop.classList.remove('active');
                });
            }
        }
    });
    
    // Handle window resize
    window.addEventListener('resize', function() {
        if (window.innerWidth > 768) {
            // Reset mobile menu state on desktop
            if (mainNav?.classList.contains('active')) {
                mainNav.classList.remove('active');
                if (menuToggle) {
                    const icon = menuToggle.querySelector('i');
                    icon.className = 'fas fa-bars';
                }
                document.body.style.overflow = '';
            }
            
            // Reset dropdowns
            document.querySelectorAll('.dropdown.active').forEach(drop => {
                drop.classList.remove('active');
            });
        }
    });
    
    // Add smooth scrolling for anchor links
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            e.preventDefault();
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                target.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        });
    });
});
</script>