<?php
require_once 'includes/config.php';

$slug = isset($_GET['slug']) ? sanitize($_GET['slug']) : '';

if (!$slug) {
    header('Location: blog.php');
    exit();
}

// Get post details
$query = "SELECT p.*, c.name as category_name, c.slug as category_slug
          FROM blog_posts p
          LEFT JOIN blog_categories c ON p.category_id = c.id
          WHERE p.slug = '$slug' AND p.status = 'published'";
$result = mysqli_query($conn, $query);

if (mysqli_num_rows($result) == 0) {
    header('Location: blog.php');
    exit();
}

$post = mysqli_fetch_assoc($result);

// Update view count
mysqli_query($conn, "UPDATE blog_posts SET views = views + 1 WHERE id = {$post['id']}");

// Get tags for this post
$tags_query = "SELECT t.name, t.slug FROM blog_tags t 
               JOIN blog_post_tags pt ON t.id = pt.tag_id 
               WHERE pt.post_id = {$post['id']}";
$tags_result = mysqli_query($conn, $tags_query);

// Get approved comments
$comments_query = "SELECT c.*, u.username 
                   FROM blog_comments c
                   LEFT JOIN users u ON c.user_id = u.id
                   WHERE c.post_id = {$post['id']} AND c.status = 'approved'
                   ORDER BY c.created_at DESC";
$comments_result = mysqli_query($conn, $comments_query);

// Get related posts (same category, excluding current)
$related_query = "SELECT id, title, slug, featured_image, excerpt 
                  FROM blog_posts 
                  WHERE category_id = {$post['category_id']} 
                  AND id != {$post['id']} 
                  AND status = 'published'
                  LIMIT 3";
$related_result = mysqli_query($conn, $related_query);

// Get next and previous posts
$prev_query = "SELECT id, title, slug FROM blog_posts 
               WHERE id < {$post['id']} AND status = 'published' 
               ORDER BY id DESC LIMIT 1";
$prev_result = mysqli_query($conn, $prev_query);
$prev_post = mysqli_fetch_assoc($prev_result);

$next_query = "SELECT id, title, slug FROM blog_posts 
               WHERE id > {$post['id']} AND status = 'published' 
               ORDER BY id ASC LIMIT 1";
$next_result = mysqli_query($conn, $next_query);
$next_post = mysqli_fetch_assoc($next_result);

require_once 'includes/header.php';
?>

<div class="blog-single-page">
    <div class="container">
        <!-- Breadcrumb -->
        <div class="breadcrumb">
            <a href="index.php"><i class="fas fa-home"></i> Home</a>
            <i class="fas fa-chevron-right"></i>
            <a href="blog.php">Blog</a>
            <i class="fas fa-chevron-right"></i>
            <?php if($post['category_name']): ?>
                <a href="blog.php?category=<?php echo $post['category_slug']; ?>">
                    <?php echo $post['category_name']; ?>
                </a>
                <i class="fas fa-chevron-right"></i>
            <?php endif; ?>
            <span><?php echo htmlspecialchars($post['title']); ?></span>
        </div>

        <div class="blog-layout">
            <!-- Main Content -->
            <div class="blog-main">
                <article class="blog-post">
                    <!-- Post Header -->
                    <header class="post-header">
                        <?php if($post['category_name']): ?>
                            <div class="post-category">
                                <a href="blog.php?category=<?php echo $post['category_slug']; ?>">
                                    <?php echo $post['category_name']; ?>
                                </a>
                            </div>
                        <?php endif; ?>
                        
                        <h1 class="post-title"><?php echo htmlspecialchars($post['title']); ?></h1>
                        
                        <div class="post-meta">
                            <span><i class="far fa-calendar-alt"></i> <?php echo date('F j, Y', strtotime($post['published_at'])); ?></span>
                            <span><i class="far fa-user"></i> <?php echo $post['author'] ?: 'Admin'; ?></span>
                            <span><i class="far fa-eye"></i> <?php echo number_format($post['views']); ?> views</span>
                            <span><i class="far fa-comment"></i> <?php echo mysqli_num_rows($comments_result); ?> comments</span>
                        </div>
                        
                        <?php if($post['featured_image']): ?>
                            <div class="post-featured-image">
                                <img src="assets/images/blog/<?php echo $post['featured_image']; ?>" 
                                     alt="<?php echo htmlspecialchars($post['title']); ?>">
                            </div>
                        <?php endif; ?>
                    </header>
                    
                    <!-- Post Content -->
                    <div class="post-content">
                        <?php echo $post['content']; ?>
                    </div>
                    
                    <!-- Post Tags -->
                    <?php if(mysqli_num_rows($tags_result) > 0): ?>
                        <div class="post-tags">
                            <h3><i class="fas fa-tags"></i> Tags:</h3>
                            <div class="tag-list">
                                <?php while($tag = mysqli_fetch_assoc($tags_result)): ?>
                                    <a href="blog.php?tag=<?php echo $tag['slug']; ?>" class="tag">
                                        #<?php echo $tag['name']; ?>
                                    </a>
                                <?php endwhile; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Post Navigation -->
                    <div class="post-navigation">
                        <?php if($prev_post): ?>
                            <a href="blog-single.php?slug=<?php echo $prev_post['slug']; ?>" class="nav-link prev">
                                <i class="fas fa-arrow-left"></i>
                                <div class="nav-content">
                                    <span>Previous Post</span>
                                    <strong><?php echo htmlspecialchars($prev_post['title']); ?></strong>
                                </div>
                            </a>
                        <?php endif; ?>
                        
                        <?php if($next_post): ?>
                            <a href="blog-single.php?slug=<?php echo $next_post['slug']; ?>" class="nav-link next">
                                <div class="nav-content">
                                    <span>Next Post</span>
                                    <strong><?php echo htmlspecialchars($next_post['title']); ?></strong>
                                </div>
                                <i class="fas fa-arrow-right"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Share Buttons -->
                    <div class="post-share">
                        <h3>Share this post:</h3>
                        <div class="share-buttons">
                            <a href="#" onclick="shareOnFacebook('<?php echo urlencode(SITE_URL . 'blog-single.php?slug=' . $post['slug']); ?>', '<?php echo urlencode($post['title']); ?>')" class="share-btn facebook">
                                <i class="fab fa-facebook-f"></i>
                            </a>
                            <a href="#" onclick="shareOnTwitter('<?php echo urlencode(SITE_URL . 'blog-single.php?slug=' . $post['slug']); ?>', '<?php echo urlencode($post['title']); ?>')" class="share-btn twitter">
                                <i class="fab fa-twitter"></i>
                            </a>
                            <a href="#" onclick="shareOnWhatsApp('<?php echo urlencode(SITE_URL . 'blog-single.php?slug=' . $post['slug']); ?>', '<?php echo urlencode($post['title']); ?>')" class="share-btn whatsapp">
                                <i class="fab fa-whatsapp"></i>
                            </a>
                            <a href="#" onclick="shareOnLinkedIn('<?php echo urlencode(SITE_URL . 'blog-single.php?slug=' . $post['slug']); ?>', '<?php echo urlencode($post['title']); ?>')" class="share-btn linkedin">
                                <i class="fab fa-linkedin-in"></i>
                            </a>
                            <a href="#" onclick="shareByEmail('<?php echo urlencode(SITE_URL . 'blog-single.php?slug=' . $post['slug']); ?>', '<?php echo urlencode($post['title']); ?>')" class="share-btn email">
                                <i class="fas fa-envelope"></i>
                            </a>
                        </div>
                    </div>
                    
                    <!-- Comments Section -->
                    <div class="post-comments">
                        <h2><i class="far fa-comments"></i> Comments (<?php echo mysqli_num_rows($comments_result); ?>)</h2>
                        
                        <?php if(mysqli_num_rows($comments_result) > 0): ?>
                            <div class="comments-list">
                                <?php while($comment = mysqli_fetch_assoc($comments_result)): ?>
                                    <div class="comment">
                                        <div class="comment-avatar">
                                            <?php echo strtoupper(substr($comment['name'] ?: $comment['username'] ?: 'G', 0, 1)); ?>
                                        </div>
                                        <div class="comment-content">
                                            <div class="comment-header">
                                                <strong><?php echo htmlspecialchars($comment['name'] ?: $comment['username'] ?: 'Guest'); ?></strong>
                                                <span><?php echo timeAgo($comment['created_at']); ?></span>
                                            </div>
                                            <p><?php echo nl2br(htmlspecialchars($comment['comment'])); ?></p>
                                        </div>
                                    </div>
                                <?php endwhile; ?>
                            </div>
                        <?php else: ?>
                            <p class="no-comments">No comments yet. Be the first to comment!</p>
                        <?php endif; ?>
                        
                        <!-- Comment Form -->
                        <div class="comment-form">
                            <h3>Leave a Comment</h3>
                            <?php if(isset($_SESSION['user_id'])): ?>
                                <form method="POST" action="submit_comment.php" id="commentForm">
                                    <input type="hidden" name="post_id" value="<?php echo $post['id']; ?>">
                                    <div class="form-group">
                                        <textarea name="comment" rows="5" placeholder="Your comment..." required></textarea>
                                    </div>
                                    <button type="submit" name="submit_comment" class="btn-submit">
                                        <i class="fas fa-paper-plane"></i> Post Comment
                                    </button>
                                </form>
                            <?php else: ?>
                                <p>Please <a href="login.php?redirect=<?php echo urlencode($_SERVER['REQUEST_URI']); ?>">login</a> to leave a comment.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </article>
            </div>
            
            <!-- Sidebar -->
            <aside class="blog-sidebar">
                <!-- About Author Widget -->
                <div class="sidebar-widget author-widget">
                    <h3><i class="fas fa-user"></i> About the Author</h3>
                    <div class="author-info">
                        <div class="author-avatar">
                            <?php echo strtoupper(substr($post['author'] ?: 'A', 0, 1)); ?>
                        </div>
                        <div class="author-details">
                            <h4><?php echo $post['author'] ?: 'Admin'; ?></h4>
                            <p>Furniture expert and design enthusiast at Kathmandu Om Shree.</p>
                        </div>
                    </div>
                </div>
                
                <!-- Categories Widget -->
                <div class="sidebar-widget">
                    <h3><i class="fas fa-folder"></i> Categories</h3>
                    <?php
                    $cats_query = "SELECT c.*, COUNT(p.id) as post_count 
                                   FROM blog_categories c
                                   LEFT JOIN blog_posts p ON c.id = p.category_id AND p.status = 'published'
                                   GROUP BY c.id
                                   HAVING post_count > 0
                                   ORDER BY c.name";
                    $cats_result = mysqli_query($conn, $cats_query);
                    ?>
                    <ul class="category-list">
                        <?php while($cat = mysqli_fetch_assoc($cats_result)): ?>
                            <li>
                                <a href="blog.php?category=<?php echo $cat['slug']; ?>">
                                    <?php echo $cat['name']; ?>
                                    <span class="count">(<?php echo $cat['post_count']; ?>)</span>
                                </a>
                            </li>
                        <?php endwhile; ?>
                    </ul>
                </div>
                
                <!-- Recent Posts Widget -->
                <div class="sidebar-widget">
                    <h3><i class="fas fa-clock"></i> Recent Posts</h3>
                    <?php
                    $recent_query = "SELECT id, title, slug, featured_image, published_at 
                                     FROM blog_posts 
                                     WHERE status = 'published' AND id != {$post['id']}
                                     ORDER BY published_at DESC 
                                     LIMIT 5";
                    $recent_result = mysqli_query($conn, $recent_query);
                    ?>
                    <div class="recent-posts">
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
                    </div>
                </div>
                
                <!-- Tags Widget -->
                <div class="sidebar-widget">
                    <h3><i class="fas fa-tags"></i> Popular Tags</h3>
                    <?php
                    $tags_query = "SELECT t.*, COUNT(pt.post_id) as post_count 
                                   FROM blog_tags t
                                   JOIN blog_post_tags pt ON t.id = pt.tag_id
                                   JOIN blog_posts p ON pt.post_id = p.id AND p.status = 'published'
                                   GROUP BY t.id
                                   ORDER BY post_count DESC
                                   LIMIT 15";
                    $tags_result = mysqli_query($conn, $tags_query);
                    ?>
                    <div class="tag-cloud">
                        <?php while($tag = mysqli_fetch_assoc($tags_result)): ?>
                            <a href="blog.php?tag=<?php echo $tag['slug']; ?>" class="tag-link">
                                #<?php echo $tag['name']; ?>
                            </a>
                        <?php endwhile; ?>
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
        
        <!-- Related Posts -->
        <?php if(mysqli_num_rows($related_result) > 0): ?>
            <section class="related-posts">
                <h2><i class="fas fa-link"></i> You May Also Like</h2>
                <div class="related-grid">
                    <?php while($related = mysqli_fetch_assoc($related_result)): ?>
                        <div class="related-card">
                            <a href="blog-single.php?slug=<?php echo $related['slug']; ?>" class="related-image">
                                <img src="assets/images/blog/<?php echo $related['featured_image'] ?: 'default-blog.jpg'; ?>" 
                                     alt="<?php echo htmlspecialchars($related['title']); ?>">
                            </a>
                            <div class="related-content">
                                <h3>
                                    <a href="blog-single.php?slug=<?php echo $related['slug']; ?>">
                                        <?php echo htmlspecialchars($related['title']); ?>
                                    </a>
                                </h3>
                                <p><?php echo htmlspecialchars(substr($related['excerpt'] ?: strip_tags($related['content']), 0, 100)); ?>...</p>
                                <a href="blog-single.php?slug=<?php echo $related['slug']; ?>" class="read-more">
                                    Read More <i class="fas fa-arrow-right"></i>
                                </a>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            </section>
        <?php endif; ?>
    </div>
</div>

<style>
.blog-single-page {
    padding: 40px 0;
    background: #f8f9fa;
    min-height: 100vh;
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
    color: #c9a96b;
    text-decoration: none;
    transition: color 0.3s;
}

.breadcrumb a:hover {
    color: #b89456;
    text-decoration: underline;
}

.breadcrumb i {
    font-size: 0.8rem;
    color: #c9a96b;
}

/* Blog Layout */
.blog-layout {
    display: grid;
    grid-template-columns: 1fr 350px;
    gap: 40px;
}

/* Post Header */
.post-header {
    margin-bottom: 30px;
}

.post-category {
    margin-bottom: 15px;
}

.post-category a {
    background: #c9a96b;
    color: white;
    padding: 5px 15px;
    border-radius: 30px;
    text-decoration: none;
    font-size: 0.9rem;
    transition: all 0.3s;
    display: inline-block;
}

.post-category a:hover {
    background: #b89456;
    transform: translateY(-2px);
}

.post-title {
    font-size: 2.5rem;
    color: #2c3e50;
    margin-bottom: 15px;
    line-height: 1.3;
}

.post-meta {
    display: flex;
    gap: 20px;
    color: #7f8c8d;
    margin-bottom: 30px;
    flex-wrap: wrap;
}

.post-meta i {
    color: #c9a96b;
    margin-right: 5px;
}

.post-featured-image {
    margin-bottom: 30px;
    border-radius: 15px;
    overflow: hidden;
}

.post-featured-image img {
    width: 100%;
    max-height: 500px;
    object-fit: cover;
}

/* Post Content */
.post-content {
    font-size: 1.1rem;
    line-height: 1.8;
    color: #2c3e50;
    margin-bottom: 40px;
}

.post-content h2 {
    font-size: 1.8rem;
    margin: 40px 0 20px;
    color: #2c3e50;
}

.post-content h3 {
    font-size: 1.4rem;
    margin: 30px 0 15px;
    color: #2c3e50;
}

.post-content p {
    margin-bottom: 20px;
}

.post-content img {
    max-width: 100%;
    border-radius: 8px;
    margin: 20px 0;
}

.post-content ul,
.post-content ol {
    margin: 20px 0 20px 20px;
}

.post-content li {
    margin-bottom: 10px;
}

.post-content blockquote {
    background: #f8f9fa;
    border-left: 4px solid #c9a96b;
    padding: 20px;
    margin: 20px 0;
    font-style: italic;
}

/* Post Tags */
.post-tags {
    margin-bottom: 40px;
    padding: 20px 0;
    border-top: 1px solid #ecf0f1;
    border-bottom: 1px solid #ecf0f1;
}

.post-tags h3 {
    display: inline-block;
    margin-right: 15px;
    font-size: 1rem;
    color: #7f8c8d;
}

.tag-list {
    display: inline-block;
}

.tag {
    display: inline-block;
    background: #ecf0f1;
    color: #2c3e50;
    padding: 5px 12px;
    border-radius: 30px;
    margin-right: 8px;
    margin-bottom: 5px;
    text-decoration: none;
    font-size: 0.9rem;
    transition: all 0.3s;
}

.tag:hover {
    background: #c9a96b;
    color: white;
}

/* Post Navigation */
.post-navigation {
    display: flex;
    justify-content: space-between;
    margin-bottom: 40px;
    gap: 20px;
}

.nav-link {
    flex: 1;
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 20px;
    background: white;
    border-radius: 10px;
    text-decoration: none;
    transition: all 0.3s;
    border: 1px solid #ecf0f1;
}

.nav-link:hover {
    background: #f8f9fa;
    transform: translateY(-2px);
    border-color: #c9a96b;
}

.nav-link.prev {
    text-align: left;
}

.nav-link.next {
    text-align: right;
    justify-content: flex-end;
}

.nav-link i {
    font-size: 1.2rem;
    color: #c9a96b;
}

.nav-content {
    flex: 1;
}

.nav-content span {
    display: block;
    font-size: 0.85rem;
    color: #7f8c8d;
    margin-bottom: 5px;
}

.nav-content strong {
    color: #2c3e50;
    font-size: 1rem;
}

/* Share Buttons */
.post-share {
    margin-bottom: 50px;
    text-align: center;
    padding: 30px;
    background: white;
    border-radius: 15px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.05);
}

.post-share h3 {
    margin-bottom: 20px;
    color: #2c3e50;
}

.share-buttons {
    display: flex;
    gap: 15px;
    justify-content: center;
    flex-wrap: wrap;
}

.share-btn {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    text-decoration: none;
    transition: all 0.3s;
    font-size: 1.2rem;
}

.share-btn.facebook { background: #3b5998; }
.share-btn.twitter { background: #1da1f2; }
.share-btn.whatsapp { background: #25d366; }
.share-btn.linkedin { background: #0077b5; }
.share-btn.email { background: #7f8c8d; }

.share-btn:hover {
    transform: translateY(-5px) scale(1.1);
    box-shadow: 0 5px 15px rgba(0,0,0,0.2);
}

/* Comments */
.post-comments {
    margin-top: 50px;
    padding-top: 30px;
    border-top: 2px solid #ecf0f1;
}

.post-comments h2 {
    margin-bottom: 30px;
    color: #2c3e50;
}

.comments-list {
    margin-bottom: 40px;
}

.comment {
    display: flex;
    gap: 20px;
    padding: 20px;
    background: #f8f9fa;
    border-radius: 10px;
    margin-bottom: 20px;
}

.comment-avatar {
    width: 50px;
    height: 50px;
    background: #c9a96b;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-weight: 600;
    font-size: 1.2rem;
    flex-shrink: 0;
}

.comment-content {
    flex: 1;
}

.comment-header {
    display: flex;
    justify-content: space-between;
    margin-bottom: 10px;
    flex-wrap: wrap;
    gap: 10px;
}

.comment-header strong {
    color: #2c3e50;
    font-size: 1rem;
}

.comment-header span {
    color: #7f8c8d;
    font-size: 0.9rem;
}

.comment p {
    color: #2c3e50;
    line-height: 1.6;
    margin: 0;
}

.no-comments {
    text-align: center;
    padding: 40px;
    background: #f8f9fa;
    border-radius: 10px;
    color: #7f8c8d;
}

/* Comment Form */
.comment-form {
    background: white;
    padding: 30px;
    border-radius: 15px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.1);
}

.comment-form h3 {
    margin-bottom: 20px;
    color: #2c3e50;
}

.form-group {
    margin-bottom: 20px;
}

.form-group textarea {
    width: 100%;
    padding: 15px;
    border: 2px solid #e0e0e0;
    border-radius: 8px;
    font-family: inherit;
    font-size: 1rem;
    resize: vertical;
    transition: all 0.3s;
}

.form-group textarea:focus {
    outline: none;
    border-color: #c9a96b;
    box-shadow: 0 0 0 3px rgba(201, 169, 107, 0.1);
}

.btn-submit {
    padding: 12px 30px;
    background: #27ae60;
    color: white;
    border: none;
    border-radius: 8px;
    font-size: 1rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s;
    display: inline-flex;
    align-items: center;
    gap: 8px;
}

.btn-submit:hover {
    background: #229954;
    transform: translateY(-2px);
}

/* Author Widget */
.author-widget {
    background: linear-gradient(135deg, #f8f9fa 0%, #ecf0f1 100%);
}

.author-info {
    display: flex;
    gap: 15px;
    align-items: center;
}

.author-avatar {
    width: 60px;
    height: 60px;
    background: #c9a96b;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-weight: 600;
    font-size: 1.5rem;
}

.author-details h4 {
    color: #2c3e50;
    margin-bottom: 5px;
}

.author-details p {
    color: #7f8c8d;
    font-size: 0.9rem;
    line-height: 1.5;
}

/* Related Posts */
.related-posts {
    margin-top: 60px;
}

.related-posts h2 {
    text-align: center;
    margin-bottom: 30px;
    color: #2c3e50;
}

.related-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 30px;
}

.related-card {
    background: white;
    border-radius: 15px;
    overflow: hidden;
    box-shadow: 0 5px 20px rgba(0,0,0,0.1);
    transition: all 0.3s;
}

.related-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.15);
}

.related-image {
    display: block;
    height: 200px;
    overflow: hidden;
}

.related-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.5s;
}

.related-card:hover .related-image img {
    transform: scale(1.1);
}

.related-content {
    padding: 20px;
}

.related-content h3 {
    margin-bottom: 10px;
    font-size: 1.1rem;
}

.related-content h3 a {
    color: #2c3e50;
    text-decoration: none;
    transition: color 0.3s;
}

.related-content h3 a:hover {
    color: #c9a96b;
}

.related-content p {
    color: #7f8c8d;
    font-size: 0.9rem;
    margin-bottom: 15px;
    line-height: 1.5;
}

.related-content .read-more {
    color: #c9a96b;
    text-decoration: none;
    font-weight: 600;
    font-size: 0.9rem;
    display: inline-flex;
    align-items: center;
    gap: 5px;
}

.related-content .read-more:hover {
    color: #b89456;
    gap: 10px;
}

/* Sidebar (reuse styles from blog.php) */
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

.category-list a:hover {
    color: #c9a96b;
    padding-left: 5px;
}

.category-list .count {
    color: #95a5a6;
}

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
}

.recent-post-content h4 {
    font-size: 0.95rem;
    margin-bottom: 5px;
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

.tag-link:hover {
    background: #c9a96b;
    color: white;
}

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

/* Responsive */
@media (max-width: 992px) {
    .blog-layout {
        grid-template-columns: 1fr;
    }
    
    .blog-sidebar {
        position: static;
    }
    
    .related-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 768px) {
    .post-title {
        font-size: 2rem;
    }
    
    .post-meta {
        flex-direction: column;
        gap: 10px;
    }
    
    .post-navigation {
        flex-direction: column;
    }
    
    .comment {
        flex-direction: column;
    }
    
    .related-grid {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 480px) {
    .share-buttons {
        gap: 10px;
    }
    
    .share-btn {
        width: 40px;
        height: 40px;
        font-size: 1rem;
    }
}
</style>

<script>
// Share functions
function shareOnFacebook(url, title) {
    window.open('https://www.facebook.com/sharer/sharer.php?u=' + url, '_blank', 'width=600,height=400');
}

function shareOnTwitter(url, title) {
    window.open('https://twitter.com/intent/tweet?url=' + url + '&text=' + title, '_blank', 'width=600,height=400');
}

function shareOnWhatsApp(url, title) {
    window.open('https://wa.me/?text=' + title + '%20' + url, '_blank');
}

function shareOnLinkedIn(url, title) {
    window.open('https://www.linkedin.com/sharing/share-offsite/?url=' + url, '_blank', 'width=600,height=400');
}

function shareByEmail(url, title) {
    window.location.href = 'mailto:?subject=' + title + '&body=' + title + '%0A%0A' + url;
}

// Comment form validation
document.getElementById('commentForm')?.addEventListener('submit', function(e) {
    const comment = this.querySelector('textarea[name="comment"]').value.trim();
    if (!comment) {
        e.preventDefault();
        alert('Please enter a comment');
    }
});
</script>

<?php require_once 'includes/footer.php'; ?>