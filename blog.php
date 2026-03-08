<?php
require_once 'includes/config.php';

// Pagination settings
$posts_per_page = 9;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $posts_per_page;

// Category filter
$category_slug = isset($_GET['category']) ? sanitize($_GET['category']) : '';
$category_id = 0;
$category_name = '';

if ($category_slug) {
    $cat_query = "SELECT id, name FROM blog_categories WHERE slug = '$category_slug'";
    $cat_result = mysqli_query($conn, $cat_query);
    if (mysqli_num_rows($cat_result) > 0) {
        $cat = mysqli_fetch_assoc($cat_result);
        $category_id = $cat['id'];
        $category_name = $cat['name'];
    }
}

// Tag filter
$tag_slug = isset($_GET['tag']) ? sanitize($_GET['tag']) : '';
$tag_id = 0;
$tag_name = '';

if ($tag_slug) {
    $tag_query = "SELECT id, name FROM blog_tags WHERE slug = '$tag_slug'";
    $tag_result = mysqli_query($conn, $tag_query);
    if (mysqli_num_rows($tag_result) > 0) {
        $tag = mysqli_fetch_assoc($tag_result);
        $tag_id = $tag['id'];
        $tag_name = $tag['name'];
    }
}

// Search
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';

// Build query conditions
$where_conditions = ["p.status = 'published'"];

if ($category_id) {
    $where_conditions[] = "p.category_id = $category_id";
}

if ($tag_id) {
    $where_conditions[] = "p.id IN (SELECT post_id FROM blog_post_tags WHERE tag_id = $tag_id)";
}

if ($search) {
    $where_conditions[] = "(p.title LIKE '%$search%' OR p.content LIKE '%$search%' OR p.excerpt LIKE '%$search%' OR p.author LIKE '%$search%')";
}

$where_clause = "WHERE " . implode(" AND ", $where_conditions);

// Get total posts count
$count_query = "SELECT COUNT(*) as total FROM blog_posts p $where_clause";
$count_result = mysqli_query($conn, $count_query);
$total_posts = mysqli_fetch_assoc($count_result)['total'];
$total_pages = ceil($total_posts / $posts_per_page);

// Get posts for current page
$posts_query = "SELECT p.*, c.name as category_name, c.slug as category_slug,
                (SELECT COUNT(*) FROM blog_comments WHERE post_id = p.id AND status = 'approved') as comment_count
                FROM blog_posts p
                LEFT JOIN blog_categories c ON p.category_id = c.id
                $where_clause
                ORDER BY p.published_at DESC
                LIMIT $offset, $posts_per_page";
$posts_result = mysqli_query($conn, $posts_query);

// Get all categories for sidebar (with post counts)
$categories_query = "SELECT c.*, COUNT(p.id) as post_count 
                     FROM blog_categories c
                     LEFT JOIN blog_posts p ON c.id = p.category_id AND p.status = 'published'
                     GROUP BY c.id
                     HAVING post_count > 0
                     ORDER BY c.name";
$categories_result = mysqli_query($conn, $categories_query);

// Get popular tags
$tags_query = "SELECT t.*, COUNT(pt.post_id) as post_count 
               FROM blog_tags t
               JOIN blog_post_tags pt ON t.id = pt.tag_id
               JOIN blog_posts p ON pt.post_id = p.id AND p.status = 'published'
               GROUP BY t.id
               ORDER BY post_count DESC
               LIMIT 15";
$tags_result = mysqli_query($conn, $tags_query);

// Get recent posts for sidebar
$recent_query = "SELECT id, title, slug, featured_image, published_at 
                 FROM blog_posts 
                 WHERE status = 'published' 
                 ORDER BY published_at DESC 
                 LIMIT 5";
$recent_result = mysqli_query($conn, $recent_query);

// Get popular posts (most viewed)
$popular_query = "SELECT id, title, slug, featured_image, views 
                  FROM blog_posts 
                  WHERE status = 'published' 
                  ORDER BY views DESC 
                  LIMIT 5";
$popular_result = mysqli_query($conn, $popular_query);

// Get featured post
$featured_query = "SELECT * FROM blog_posts 
                   WHERE status = 'published' 
                   ORDER BY views DESC, published_at DESC 
                   LIMIT 1";
$featured_result = mysqli_query($conn, $featured_query);
$featured_post = mysqli_fetch_assoc($featured_result);

require_once 'includes/header.php';
?>

<div class="blog-page">
    <div class="container">
        <!-- Page Header -->
        <div class="page-header">
            <h1><i class="fas fa-blog"></i> Our Blog</h1>
            <p>Tips, inspiration, and advice for your home</p>
            
            <!-- Search Bar -->
            <form method="GET" action="" class="blog-search">
                <div class="search-box">
                    <input type="text" name="search" placeholder="Search articles..." 
                           value="<?php echo htmlspecialchars($search); ?>">
                    <button type="submit"><i class="fas fa-search"></i></button>
                </div>
                <?php if($category_slug || $tag_slug || $search): ?>
                    <a href="blog.php" class="clear-search">Clear Filters</a>
                <?php endif; ?>
            </form>
            
            <!-- Active Filters -->
            <?php if($category_name || $tag_name || $search): ?>
                <div class="active-filters">
                    <span class="filter-label">Active Filters:</span>
                    <?php if($category_name): ?>
                        <span class="filter-tag">
                            Category: <?php echo $category_name; ?>
                            <a href="blog.php?<?php echo $tag_slug ? 'tag='.$tag_slug : ''; ?><?php echo $search ? '&search='.urlencode($search) : ''; ?>"><i class="fas fa-times"></i></a>
                        </span>
                    <?php endif; ?>
                    <?php if($tag_name): ?>
                        <span class="filter-tag">
                            Tag: <?php echo $tag_name; ?>
                            <a href="blog.php?<?php echo $category_slug ? 'category='.$category_slug : ''; ?><?php echo $search ? '&search='.urlencode($search) : ''; ?>"><i class="fas fa-times"></i></a>
                        </span>
                    <?php endif; ?>
                    <?php if($search): ?>
                        <span class="filter-tag">
                            Search: "<?php echo $search; ?>"
                            <a href="blog.php?<?php echo $category_slug ? 'category='.$category_slug : ''; ?><?php echo $tag_slug ? '&tag='.$tag_slug : ''; ?>"><i class="fas fa-times"></i></a>
                        </span>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Featured Post (if no filters applied) -->
        <?php if($featured_post && !$category_slug && !$tag_slug && !$search && $page == 1): ?>
        <div class="featured-post">
            <div class="featured-image">
                <img src="assets/images/blog/<?php echo $featured_post['featured_image'] ?: 'default-blog.jpg'; ?>" 
                     alt="<?php echo htmlspecialchars($featured_post['title']); ?>">
            </div>
            <div class="featured-content">
                <span class="featured-badge"><i class="fas fa-star"></i> Featured Post</span>
                <h2><?php echo htmlspecialchars($featured_post['title']); ?></h2>
                <p><?php echo htmlspecialchars($featured_post['excerpt'] ?: substr(strip_tags($featured_post['content']), 0, 200) . '...'); ?></p>
                <div class="featured-meta">
                    <span><i class="far fa-calendar"></i> <?php echo date('F j, Y', strtotime($featured_post['published_at'])); ?></span>
                    <span><i class="far fa-eye"></i> <?php echo number_format($featured_post['views']); ?> views</span>
                </div>
                <a href="blog-single.php?slug=<?php echo $featured_post['slug']; ?>" class="read-more-btn">
                    Read Article <i class="fas fa-arrow-right"></i>
                </a>
            </div>
        </div>
        <?php endif; ?>

        <div class="blog-layout">
            <!-- Main Content - Blog Posts Grid -->
            <div class="blog-main">
                <?php if(mysqli_num_rows($posts_result) > 0): ?>
                    <div class="blog-grid">
                        <?php while($post = mysqli_fetch_assoc($posts_result)): ?>
                            <article class="blog-card">
                                <div class="blog-image">
                                    <a href="blog-single.php?slug=<?php echo $post['slug']; ?>">
                                        <img src="assets/images/blog/<?php echo $post['featured_image'] ?: 'default-blog.jpg'; ?>" 
                                             alt="<?php echo htmlspecialchars($post['title']); ?>">
                                    </a>
                                    <?php if($post['category_name']): ?>
                                        <div class="blog-category">
                                            <a href="blog.php?category=<?php echo $post['category_slug']; ?>">
                                                <?php echo $post['category_name']; ?>
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="blog-content">
                                    <div class="blog-meta">
                                        <span><i class="far fa-calendar"></i> <?php echo date('M d, Y', strtotime($post['published_at'])); ?></span>
                                        <span><i class="far fa-comment"></i> <?php echo $post['comment_count']; ?> comments</span>
                                    </div>
                                    
                                    <h2 class="blog-title">
                                        <a href="blog-single.php?slug=<?php echo $post['slug']; ?>">
                                            <?php echo htmlspecialchars($post['title']); ?>
                                        </a>
                                    </h2>
                                    
                                    <p class="blog-excerpt">
                                        <?php echo htmlspecialchars($post['excerpt'] ?: substr(strip_tags($post['content']), 0, 120) . '...'); ?>
                                    </p>
                                    
                                    <div class="blog-footer">
                                        <a href="blog-single.php?slug=<?php echo $post['slug']; ?>" class="read-more">
                                            Read More <i class="fas fa-arrow-right"></i>
                                        </a>
                                        <span class="blog-views"><i class="far fa-eye"></i> <?php echo number_format($post['views']); ?></span>
                                    </div>
                                </div>
                            </article>
                        <?php endwhile; ?>
                    </div>
                    
                    <!-- Pagination -->
                    <?php if($total_pages > 1): ?>
                        <div class="blog-pagination">
                            <?php if($page > 1): ?>
                                <a href="?page=<?php echo ($page - 1); ?>&category=<?php echo $category_slug; ?>&tag=<?php echo $tag_slug; ?>&search=<?php echo urlencode($search); ?>" 
                                   class="page-link prev">
                                    <i class="fas fa-chevron-left"></i> Previous
                                </a>
                            <?php endif; ?>
                            
                            <div class="page-numbers">
                                <?php for($i = 1; $i <= $total_pages; $i++): ?>
                                    <?php if($i == $page): ?>
                                        <span class="page-number active"><?php echo $i; ?></span>
                                    <?php else: ?>
                                        <a href="?page=<?php echo $i; ?>&category=<?php echo $category_slug; ?>&tag=<?php echo $tag_slug; ?>&search=<?php echo urlencode($search); ?>" 
                                           class="page-number">
                                            <?php echo $i; ?>
                                        </a>
                                    <?php endif; ?>
                                <?php endfor; ?>
                            </div>
                            
                            <?php if($page < $total_pages): ?>
                                <a href="?page=<?php echo ($page + 1); ?>&category=<?php echo $category_slug; ?>&tag=<?php echo $tag_slug; ?>&search=<?php echo urlencode($search); ?>" 
                                   class="page-link next">
                                    Next <i class="fas fa-chevron-right"></i>
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                    
                <?php else: ?>
                    <div class="no-posts">
                        <i class="fas fa-blog"></i>
                        <h2>No Posts Found</h2>
                        <p>Check back later for new articles or try a different search.</p>
                        <a href="blog.php" class="btn btn-primary">View All Posts</a>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Sidebar -->
            <aside class="blog-sidebar">
                <!-- Categories Widget -->
                <div class="sidebar-widget">
                    <h3><i class="fas fa-folder"></i> Categories</h3>
                    <ul class="category-list">
                        <?php if(mysqli_num_rows($categories_result) > 0): ?>
                            <?php while($cat = mysqli_fetch_assoc($categories_result)): ?>
                                <li>
                                    <a href="blog.php?category=<?php echo $cat['slug']; ?>" 
                                       class="<?php echo ($category_id == $cat['id']) ? 'active' : ''; ?>">
                                        <?php echo $cat['name']; ?>
                                        <span class="count">(<?php echo $cat['post_count']; ?>)</span>
                                    </a>
                                </li>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <li>No categories yet</li>
                        <?php endif; ?>
                    </ul>
                </div>
                
                <!-- Recent Posts Widget -->
                <div class="sidebar-widget">
                    <h3><i class="fas fa-clock"></i> Recent Posts</h3>
                    <div class="recent-posts">
                        <?php if(mysqli_num_rows($recent_result) > 0): ?>
                            <?php while($recent = mysqli_fetch_assoc($recent_result)): ?>
                                <div class="recent-post">
                                    <a href="blog-single.php?slug=<?php echo $recent['slug']; ?>" class="recent-post-image">
                                        <img src="assets/images/blog/<?php echo $recent['featured_image'] ?: 'default-blog.jpg'; ?>" 
                                             alt="<?php echo htmlspecialchars($recent['title']); ?>">
                                    </a>
                                    <div class="recent-post-content">
                                        <h4>
                                            <a href="blog-single.php?slug=<?php echo $recent['slug']; ?>">
                                                <?php echo htmlspecialchars($recent['title']); ?>
                                            </a>
                                        </h4>
                                        <span class="date"><i class="far fa-calendar-alt"></i> <?php echo date('M d, Y', strtotime($recent['published_at'])); ?></span>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <p>No recent posts</p>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Popular Posts Widget -->
                <div class="sidebar-widget">
                    <h3><i class="fas fa-fire"></i> Popular Posts</h3>
                    <div class="popular-posts">
                        <?php if(mysqli_num_rows($popular_result) > 0): ?>
                            <?php while($popular = mysqli_fetch_assoc($popular_result)): ?>
                                <div class="popular-post">
                                    <div class="popular-post-content">
                                        <h4>
                                            <a href="blog-single.php?slug=<?php echo $popular['slug']; ?>">
                                                <?php echo htmlspecialchars($popular['title']); ?>
                                            </a>
                                        </h4>
                                        <span class="views"><i class="far fa-eye"></i> <?php echo number_format($popular['views']); ?> views</span>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <p>No popular posts</p>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Tags Widget -->
                <div class="sidebar-widget">
                    <h3><i class="fas fa-tags"></i> Popular Tags</h3>
                    <div class="tag-cloud">
                        <?php if(mysqli_num_rows($tags_result) > 0): ?>
                            <?php while($tag = mysqli_fetch_assoc($tags_result)): ?>
                                <a href="blog.php?tag=<?php echo $tag['slug']; ?>" class="tag-link <?php echo ($tag_id == $tag['id']) ? 'active' : ''; ?>">
                                    #<?php echo $tag['name']; ?>
                                </a>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <p>No tags yet</p>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Newsletter Widget -->
                <div class="sidebar-widget newsletter-widget">
                    <h3><i class="fas fa-envelope"></i> Newsletter</h3>
                    <p>Get the latest posts delivered to your inbox.</p>
                    <form class="sidebar-newsletter" method="POST" action="subscribe.php">
                        <input type="email" name="email" placeholder="Your email address" required>
                        <button type="submit"><i class="fas fa-paper-plane"></i> Subscribe</button>
                    </form>
                </div>
            </aside>
        </div>
    </div>
</div>

<style>
.blog-page {
    padding: 60px 0;
    background: #f8f9fa;
    min-height: 100vh;
}

.container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 20px;
}

/* Page Header */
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
    margin-bottom: 30px;
    font-size: 1.1rem;
}

.blog-search {
    max-width: 500px;
    margin: 0 auto 20px;
    position: relative;
}

.search-box {
    display: flex;
    gap: 10px;
}

.search-box input {
    flex: 1;
    padding: 15px 20px;
    border: 2px solid #e0e0e0;
    border-radius: 8px;
    font-size: 1rem;
    transition: all 0.3s;
}

.search-box input:focus {
    outline: none;
    border-color: #c9a96b;
    box-shadow: 0 0 0 3px rgba(201, 169, 107, 0.1);
}

.search-box button {
    padding: 0 30px;
    background: #c9a96b;
    color: white;
    border: none;
    border-radius: 8px;
    cursor: pointer;
    transition: all 0.3s;
    font-size: 1rem;
}

.search-box button:hover {
    background: #b89456;
    transform: translateY(-2px);
}

.clear-search {
    display: inline-block;
    margin-top: 10px;
    color: #e74c3c;
    text-decoration: none;
    font-size: 0.9rem;
}

.clear-search:hover {
    text-decoration: underline;
}

/* Active Filters */
.active-filters {
    margin-top: 20px;
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
}

.filter-label {
    font-weight: 600;
    color: #2c3e50;
}

.filter-tag {
    background: #c9a96b;
    color: white;
    padding: 5px 15px;
    border-radius: 30px;
    font-size: 0.9rem;
    display: inline-flex;
    align-items: center;
    gap: 8px;
}

.filter-tag a {
    color: white;
    text-decoration: none;
    font-size: 1rem;
}

.filter-tag a:hover {
    color: #e74c3c;
}

/* Featured Post */
.featured-post {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 40px;
    background: white;
    border-radius: 15px;
    overflow: hidden;
    box-shadow: 0 5px 20px rgba(0,0,0,0.1);
    margin-bottom: 50px;
}

.featured-image {
    height: 400px;
    overflow: hidden;
}

.featured-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.5s;
}

.featured-post:hover .featured-image img {
    transform: scale(1.05);
}

.featured-content {
    padding: 40px;
    display: flex;
    flex-direction: column;
    justify-content: center;
}

.featured-badge {
    display: inline-block;
    background: #c9a96b;
    color: white;
    padding: 5px 15px;
    border-radius: 30px;
    font-size: 0.85rem;
    margin-bottom: 20px;
    width: fit-content;
}

.featured-content h2 {
    font-size: 2rem;
    color: #2c3e50;
    margin-bottom: 20px;
}

.featured-content p {
    color: #7f8c8d;
    line-height: 1.8;
    margin-bottom: 20px;
}

.featured-meta {
    display: flex;
    gap: 20px;
    margin-bottom: 25px;
    color: #7f8c8d;
    font-size: 0.95rem;
}

.featured-meta i {
    color: #c9a96b;
    margin-right: 5px;
}

.read-more-btn {
    display: inline-block;
    padding: 12px 30px;
    background: #c9a96b;
    color: white;
    text-decoration: none;
    border-radius: 8px;
    font-weight: 600;
    transition: all 0.3s;
    width: fit-content;
}

.read-more-btn:hover {
    background: #b89456;
    transform: translateY(-2px);
}

.read-more-btn i {
    transition: transform 0.3s;
    margin-left: 5px;
}

.read-more-btn:hover i {
    transform: translateX(5px);
}

/* Blog Layout */
.blog-layout {
    display: grid;
    grid-template-columns: 1fr 350px;
    gap: 40px;
}

/* Blog Grid */
.blog-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    gap: 30px;
}

.blog-card {
    background: white;
    border-radius: 15px;
    overflow: hidden;
    box-shadow: 0 5px 20px rgba(0,0,0,0.1);
    transition: all 0.3s;
    display: flex;
    flex-direction: column;
}

.blog-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.15);
}

.blog-image {
    position: relative;
    height: 200px;
    overflow: hidden;
}

.blog-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.5s;
}

.blog-card:hover .blog-image img {
    transform: scale(1.1);
}

.blog-category {
    position: absolute;
    bottom: 15px;
    left: 15px;
    z-index: 2;
}

.blog-category a {
    background: #c9a96b;
    color: white;
    padding: 5px 15px;
    border-radius: 30px;
    font-size: 0.8rem;
    text-decoration: none;
    transition: all 0.3s;
}

.blog-category a:hover {
    background: #b89456;
}

.blog-content {
    padding: 25px;
    flex: 1;
    display: flex;
    flex-direction: column;
}

.blog-meta {
    display: flex;
    gap: 15px;
    margin-bottom: 15px;
    color: #7f8c8d;
    font-size: 0.85rem;
}

.blog-meta i {
    color: #c9a96b;
    margin-right: 3px;
}

.blog-title {
    margin-bottom: 15px;
    font-size: 1.2rem;
    line-height: 1.4;
}

.blog-title a {
    color: #2c3e50;
    text-decoration: none;
    transition: color 0.3s;
}

.blog-title a:hover {
    color: #c9a96b;
}

.blog-excerpt {
    color: #7f8c8d;
    font-size: 0.95rem;
    line-height: 1.6;
    margin-bottom: 20px;
    flex: 1;
}

.blog-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-top: auto;
}

.read-more {
    color: #c9a96b;
    text-decoration: none;
    font-weight: 600;
    font-size: 0.95rem;
    display: inline-flex;
    align-items: center;
    gap: 5px;
    transition: all 0.3s;
}

.read-more:hover {
    color: #b89456;
    gap: 10px;
}

.blog-views {
    color: #7f8c8d;
    font-size: 0.85rem;
}

.blog-views i {
    margin-right: 3px;
}

/* Pagination */
.blog-pagination {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-top: 50px;
    padding: 20px 0;
}

.page-link {
    padding: 10px 25px;
    background: white;
    border: 2px solid #e0e0e0;
    border-radius: 8px;
    color: #7f8c8d;
    text-decoration: none;
    transition: all 0.3s;
    font-weight: 500;
}

.page-link:hover:not(.disabled) {
    background: #c9a96b;
    border-color: #c9a96b;
    color: white;
}

.page-numbers {
    display: flex;
    gap: 10px;
}

.page-number {
    width: 40px;
    height: 40px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: white;
    border: 2px solid #e0e0e0;
    border-radius: 8px;
    color: #7f8c8d;
    text-decoration: none;
    transition: all 0.3s;
}

.page-number:hover:not(.active) {
    background: #c9a96b;
    border-color: #c9a96b;
    color: white;
}

.page-number.active {
    background: #c9a96b;
    border-color: #c9a96b;
    color: white;
}

/* No Posts */
.no-posts {
    text-align: center;
    padding: 80px 20px;
    background: white;
    border-radius: 15px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.1);
}

.no-posts i {
    font-size: 4rem;
    color: #c9a96b;
    margin-bottom: 20px;
}

.no-posts h2 {
    color: #2c3e50;
    margin-bottom: 10px;
}

.no-posts p {
    color: #7f8c8d;
    margin-bottom: 30px;
}

/* Sidebar */
.blog-sidebar {
    position: sticky;
    top: 140px;
    height: fit-content;
}

.sidebar-widget {
    background: white;
    border-radius: 15px;
    padding: 25px;
    margin-bottom: 30px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.1);
}

.sidebar-widget h3 {
    color: #2c3e50;
    margin-bottom: 20px;
    padding-bottom: 10px;
    border-bottom: 2px solid #ecf0f1;
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 1.2rem;
}

.sidebar-widget h3 i {
    color: #c9a96b;
}

/* Category List */
.category-list {
    list-style: none;
}

.category-list li {
    margin-bottom: 10px;
}

.category-list a {
    display: flex;
    justify-content: space-between;
    color: #7f8c8d;
    text-decoration: none;
    padding: 8px 0;
    transition: all 0.3s;
}

.category-list a:hover,
.category-list a.active {
    color: #c9a96b;
    padding-left: 5px;
}

.category-list .count {
    color: #95a5a6;
    font-size: 0.9rem;
}

/* Recent Posts */
.recent-posts {
    display: flex;
    flex-direction: column;
    gap: 15px;
}

.recent-post {
    display: flex;
    gap: 15px;
    align-items: center;
}

.recent-post-image {
    width: 70px;
    height: 70px;
    flex-shrink: 0;
    border-radius: 8px;
    overflow: hidden;
}

.recent-post-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.3s;
}

.recent-post:hover .recent-post-image img {
    transform: scale(1.1);
}

.recent-post-content {
    flex: 1;
}

.recent-post-content h4 {
    font-size: 0.95rem;
    margin-bottom: 5px;
    line-height: 1.4;
}

.recent-post-content h4 a {
    color: #2c3e50;
    text-decoration: none;
    transition: color 0.3s;
}

.recent-post-content h4 a:hover {
    color: #c9a96b;
}

.recent-post-content .date {
    color: #7f8c8d;
    font-size: 0.8rem;
}

.recent-post-content .date i {
    margin-right: 3px;
    color: #c9a96b;
}

/* Popular Posts */
.popular-posts {
    display: flex;
    flex-direction: column;
    gap: 15px;
}

.popular-post {
    padding: 10px 0;
    border-bottom: 1px solid #ecf0f1;
}

.popular-post:last-child {
    border-bottom: none;
}

.popular-post-content h4 {
    font-size: 0.95rem;
    margin-bottom: 5px;
}

.popular-post-content h4 a {
    color: #2c3e50;
    text-decoration: none;
    transition: color 0.3s;
}

.popular-post-content h4 a:hover {
    color: #c9a96b;
}

.popular-post-content .views {
    color: #7f8c8d;
    font-size: 0.8rem;
}

.popular-post-content .views i {
    color: #c9a96b;
    margin-right: 3px;
}

/* Tag Cloud */
.tag-cloud {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}

.tag-link {
    padding: 5px 12px;
    background: #ecf0f1;
    color: #2c3e50;
    text-decoration: none;
    border-radius: 30px;
    font-size: 0.85rem;
    transition: all 0.3s;
}

.tag-link:hover,
.tag-link.active {
    background: #c9a96b;
    color: white;
}

/* Newsletter Widget */
.newsletter-widget {
    background: linear-gradient(135deg, #c9a96b 0%, #b89456 100%);
    color: white;
}

.newsletter-widget h3 {
    color: white;
    border-bottom-color: rgba(255,255,255,0.2);
}

.newsletter-widget h3 i {
    color: white;
}

.newsletter-widget p {
    color: rgba(255,255,255,0.9);
    margin-bottom: 20px;
}

.sidebar-newsletter {
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.sidebar-newsletter input {
    padding: 12px 15px;
    border: none;
    border-radius: 8px;
    font-size: 0.95rem;
}

.sidebar-newsletter input:focus {
    outline: none;
}

.sidebar-newsletter button {
    padding: 12px;
    background: #2c3e50;
    color: white;
    border: none;
    border-radius: 8px;
    cursor: pointer;
    transition: all 0.3s;
    font-weight: 600;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
}

.sidebar-newsletter button:hover {
    background: #1a2634;
    transform: translateY(-2px);
}

/* Responsive Design */
@media (max-width: 992px) {
    .blog-layout {
        grid-template-columns: 1fr;
    }
    
    .blog-sidebar {
        position: static;
    }
    
    .featured-post {
        grid-template-columns: 1fr;
    }
    
    .featured-image {
        height: 300px;
    }
}

@media (max-width: 768px) {
    .page-header h1 {
        font-size: 2rem;
    }
    
    .blog-grid {
        grid-template-columns: 1fr;
    }
    
    .blog-pagination {
        flex-direction: column;
        gap: 20px;
    }
    
    .page-numbers {
        order: -1;
    }
    
    .featured-content {
        padding: 30px;
    }
    
    .featured-content h2 {
        font-size: 1.5rem;
    }
}

@media (max-width: 480px) {
    .search-box {
        flex-direction: column;
    }
    
    .search-box button {
        padding: 15px;
    }
    
    .recent-post {
        flex-direction: column;
        text-align: center;
    }
    
    .recent-post-image {
        width: 100%;
        height: 150px;
    }
}
</style>

<?php require_once 'includes/footer.php'; ?>