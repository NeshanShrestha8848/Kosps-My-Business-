<?php
require_once '../includes/config.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit();
}

$message = '';
$error = '';

// Handle delete post
if (isset($_GET['delete'])) {
    $post_id = (int)$_GET['delete'];
    
    // Get featured image to delete
    $img_query = "SELECT featured_image FROM blog_posts WHERE id = $post_id";
    $img_result = mysqli_query($conn, $img_query);
    $post = mysqli_fetch_assoc($img_result);
    
    if (!empty($post['featured_image']) && file_exists('../assets/images/blog/' . $post['featured_image'])) {
        unlink('../assets/images/blog/' . $post['featured_image']);
    }
    
    // Delete post (tags will be auto-deleted due to foreign key)
    $delete_query = "DELETE FROM blog_posts WHERE id = $post_id";
    if (mysqli_query($conn, $delete_query)) {
        $message = "Post deleted successfully!";
    } else {
        $error = "Error deleting post: " . mysqli_error($conn);
    }
}

// Handle bulk delete
if (isset($_POST['bulk_delete']) && isset($_POST['selected_posts'])) {
    $selected = $_POST['selected_posts'];
    $ids = implode(',', array_map('intval', $selected));
    
    // Get images to delete
    $img_query = "SELECT featured_image FROM blog_posts WHERE id IN ($ids)";
    $img_result = mysqli_query($conn, $img_query);
    while ($row = mysqli_fetch_assoc($img_result)) {
        if (!empty($row['featured_image']) && file_exists('../assets/images/blog/' . $row['featured_image'])) {
            unlink('../assets/images/blog/' . $row['featured_image']);
        }
    }
    
    $query = "DELETE FROM blog_posts WHERE id IN ($ids)";
    if (mysqli_query($conn, $query)) {
        $message = "Selected posts deleted successfully!";
    } else {
        $error = "Error deleting posts: " . mysqli_error($conn);
    }
}

// Handle status update
if (isset($_POST['update_status'])) {
    $post_id = (int)$_POST['post_id'];
    $status = sanitize($_POST['status']);
    
    $update_query = "UPDATE blog_posts SET status = '$status' WHERE id = $post_id";
    if (mysqli_query($conn, $update_query)) {
        $message = "Post status updated to $status";
    } else {
        $error = "Error updating status: " . mysqli_error($conn);
    }
}

// Search and filters
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$category_filter = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$status_filter = isset($_GET['status']) ? sanitize($_GET['status']) : '';

$where_conditions = [];
if ($search) {
    $where_conditions[] = "(title LIKE '%$search%' OR content LIKE '%$search%')";
}
if ($category_filter) {
    $where_conditions[] = "category_id = $category_filter";
}
if ($status_filter) {
    $where_conditions[] = "status = '$status_filter'";
}

$where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";

// Pagination
$posts_per_page = 15;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $posts_per_page;

// Get total posts count
$count_query = "SELECT COUNT(*) as total FROM blog_posts $where_clause";
$count_result = mysqli_query($conn, $count_query);
$total_posts = mysqli_fetch_assoc($count_result)['total'];
$total_pages = ceil($total_posts / $posts_per_page);

// Get posts
$posts_query = "SELECT p.*, c.name as category_name, 
                (SELECT COUNT(*) FROM blog_comments WHERE post_id = p.id AND status = 'approved') as comment_count
                FROM blog_posts p
                LEFT JOIN blog_categories c ON p.category_id = c.id
                $where_clause
                ORDER BY p.created_at DESC
                LIMIT $offset, $posts_per_page";
$posts_result = mysqli_query($conn, $posts_query);

// Get categories for filter
$categories_query = "SELECT * FROM blog_categories ORDER BY name";
$categories_result = mysqli_query($conn, $categories_query);

// Get statistics
$stats_query = "SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN status = 'published' THEN 1 ELSE 0 END) as published,
                SUM(CASE WHEN status = 'draft' THEN 1 ELSE 0 END) as draft,
                SUM(CASE WHEN created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) THEN 1 ELSE 0 END) as recent
                FROM blog_posts";
$stats_result = mysqli_query($conn, $stats_query);
$stats = mysqli_fetch_assoc($stats_result);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Blog Posts - Admin Dashboard</title>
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

        .admin-sidebar {
            width: 280px;
            background: linear-gradient(135deg, #1a2634 0%, #2c3e50 100%);
            color: white;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            box-shadow: 2px 0 20px rgba(0,0,0,0.1);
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

        .btn-danger {
            background: #e74c3c;
            color: white;
        }

        .btn-danger:hover {
            background: #c0392b;
        }

        .btn-success {
            background: #27ae60;
            color: white;
        }

        .btn-success:hover {
            background: #229954;
        }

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

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            border: 1px solid rgba(201, 169, 107, 0.1);
            text-align: center;
        }

        .stat-card h3 {
            font-size: 0.9rem;
            color: #7f8c8d;
            margin-bottom: 10px;
        }

        .stat-value {
            font-size: 1.8rem;
            font-weight: 700;
            color: #2c3e50;
        }

        /* Filter Section */
        .filter-section {
            background: white;
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .filter-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            align-items: end;
        }

        .filter-group {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }

        .filter-group label {
            font-size: 0.85rem;
            font-weight: 600;
            color: #7f8c8d;
        }

        .filter-group input,
        .filter-group select {
            padding: 10px 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 0.95rem;
        }

        .filter-group input:focus,
        .filter-group select:focus {
            outline: none;
            border-color: #c9a96b;
        }

        .filter-actions {
            display: flex;
            gap: 10px;
        }

        /* Bulk Actions */
        .bulk-actions {
            background: white;
            padding: 15px 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 15px;
            border: 1px dashed #c9a96b;
            flex-wrap: wrap;
        }

        .checkbox-all {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        /* Posts Table */
        .posts-list {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.05);
            overflow-x: auto;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
        }

        .data-table th {
            text-align: left;
            padding: 15px 10px;
            background: #f8f9fa;
            color: #2c3e50;
            font-weight: 600;
            font-size: 0.9rem;
        }

        .data-table td {
            padding: 15px 10px;
            border-bottom: 1px solid #ecf0f1;
            vertical-align: middle;
        }

        .data-table tr:hover {
            background: #f8f9fa;
        }

        .post-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .post-thumb {
            width: 50px;
            height: 50px;
            object-fit: cover;
            border-radius: 5px;
        }

        .post-title {
            font-weight: 600;
            color: #2c3e50;
        }

        .post-meta {
            font-size: 0.85rem;
            color: #7f8c8d;
        }

        .status-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            display: inline-block;
        }

        .status-published {
            background: #d4edda;
            color: #155724;
        }

        .status-draft {
            background: #f8d7da;
            color: #721c24;
        }

        .action-buttons {
            display: flex;
            gap: 8px;
        }

        .btn-small {
            padding: 6px 12px;
            border: none;
            border-radius: 5px;
            font-size: 0.85rem;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: all 0.3s;
        }

        .btn-edit {
            background: #3498db;
            color: white;
        }

        .btn-delete {
            background: #e74c3c;
            color: white;
        }

        .btn-view {
            background: #c9a96b;
            color: white;
        }

        .btn-small:hover {
            transform: translateY(-2px);
        }

        /* Pagination */
        .pagination {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-top: 30px;
        }

        .page-link {
            padding: 8px 15px;
            background: white;
            border: 1px solid #e0e0e0;
            border-radius: 5px;
            color: #7f8c8d;
            text-decoration: none;
            transition: all 0.3s;
        }

        .page-link:hover,
        .page-link.active {
            background: #c9a96b;
            color: white;
            border-color: #c9a96b;
        }

        @media (max-width: 768px) {
            .admin-sidebar {
                width: 0;
                display: none;
            }
            
            .admin-content {
                margin-left: 0;
            }
            
            .filter-form {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="admin-wrapper">
        <nav class="admin-sidebar">
            <div class="sidebar-header">
                <h3>Admin Panel</h3>
            </div>
            <ul class="sidebar-menu">
                <li><a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li><a href="manage_orders.php"><i class="fas fa-shopping-cart"></i> Manage Orders</a></li>
                <li><a href="manage_products.php"><i class="fas fa-chair"></i> Manage Products</a></li>
                <li><a href="custom-orders.php"><i class="fas fa-pencil-ruler"></i> Custom Orders</a></li>
                <li><a href="categories.php"><i class="fas fa-tags"></i> Categories</a></li>
                <li><a href="coupons.php"><i class="fas fa-ticket-alt"></i> Coupons</a></li>
                <li><a href="offers.php"><i class="fas fa-gift"></i> Offers</a></li>
                <li><a href="blog-posts.php" class="active"><i class="fas fa-blog"></i> Blog Posts</a></li>
                <li><a href="blog-categories.php"><i class="fas fa-folder"></i> Blog Categories</a></li>
                <li><a href="blog-comments.php"><i class="fas fa-comments"></i> Comments</a></li>
                <li><a href="manage_users.php"><i class="fas fa-users"></i> Manage Users</a></li>
                <li><a href="reports.php"><i class="fas fa-chart-bar"></i> Reports</a></li>
                <li><a href="settings.php"><i class="fas fa-cog"></i> Settings</a></li>
                <li><a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </nav>
        
        <main class="admin-content">
            <header class="admin-header">
                <h2><i class="fas fa-blog"></i> Manage Blog Posts</h2>
                <div class="header-actions">
                    <a href="blog-post-edit.php" class="btn btn-primary">
                        <i class="fas fa-plus"></i> New Post
                    </a>
                </div>
            </header>
            
            <?php if($message): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> <?php echo $message; ?>
                </div>
            <?php endif; ?>
            
            <?php if($error): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <!-- Statistics Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <h3>Total Posts</h3>
                    <div class="stat-value"><?php echo $stats['total']; ?></div>
                </div>
                <div class="stat-card">
                    <h3>Published</h3>
                    <div class="stat-value" style="color: #27ae60;"><?php echo $stats['published']; ?></div>
                </div>
                <div class="stat-card">
                    <h3>Drafts</h3>
                    <div class="stat-value" style="color: #f39c12;"><?php echo $stats['draft']; ?></div>
                </div>
                <div class="stat-card">
                    <h3>Recent (30d)</h3>
                    <div class="stat-value"><?php echo $stats['recent']; ?></div>
                </div>
            </div>
            
            <!-- Filter Section -->
            <div class="filter-section">
                <form method="GET" class="filter-form">
                    <div class="filter-group">
                        <label>Search</label>
                        <input type="text" name="search" placeholder="Search posts..." 
                               value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    <div class="filter-group">
                        <label>Category</label>
                        <select name="category">
                            <option value="">All Categories</option>
                            <?php while($cat = mysqli_fetch_assoc($categories_result)): ?>
                                <option value="<?php echo $cat['id']; ?>" <?php echo $category_filter == $cat['id'] ? 'selected' : ''; ?>>
                                    <?php echo $cat['name']; ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label>Status</label>
                        <select name="status">
                            <option value="">All</option>
                            <option value="published" <?php echo $status_filter == 'published' ? 'selected' : ''; ?>>Published</option>
                            <option value="draft" <?php echo $status_filter == 'draft' ? 'selected' : ''; ?>>Draft</option>
                        </select>
                    </div>
                    <div class="filter-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search"></i> Filter
                        </button>
                        <a href="blog-posts.php" class="btn btn-secondary">
                            <i class="fas fa-redo"></i> Reset
                        </a>
                    </div>
                </form>
            </div>
            
            <!-- Bulk Actions -->
            <form method="POST" id="bulkForm">
                <div class="bulk-actions">
                    <div class="checkbox-all">
                        <input type="checkbox" id="selectAll" onclick="toggleAll(this)">
                        <label for="selectAll"><strong>Select All</strong></label>
                    </div>
                    <button type="submit" name="bulk_delete" class="btn btn-danger" 
                            onclick="return confirm('Delete selected posts?')">
                        <i class="fas fa-trash"></i> Delete Selected
                    </button>
                </div>
                
                <!-- Posts Table -->
                <div class="posts-list">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th width="40"></th>
                                <th>Post</th>
                                <th>Category</th>
                                <th>Author</th>
                                <th>Views</th>
                                <th>Comments</th>
                                <th>Status</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if($posts_result && mysqli_num_rows($posts_result) > 0): ?>
                                <?php while($post = mysqli_fetch_assoc($posts_result)): ?>
                                    <tr>
                                        <td>
                                            <input type="checkbox" name="selected_posts[]" value="<?php echo $post['id']; ?>" 
                                                   class="post-checkbox">
                                        </td>
                                        <td>
                                            <div class="post-info">
                                                <?php if($post['featured_image']): ?>
                                                    <img src="../assets/images/blog/<?php echo $post['featured_image']; ?>" 
                                                         alt="<?php echo $post['title']; ?>" class="post-thumb">
                                                <?php else: ?>
                                                    <div class="post-thumb" style="background: #ecf0f1; display: flex; align-items: center; justify-content: center;">
                                                        <i class="fas fa-image" style="color: #bdc3c7;"></i>
                                                    </div>
                                                <?php endif; ?>
                                                <div>
                                                    <div class="post-title"><?php echo htmlspecialchars($post['title']); ?></div>
                                                    <div class="post-meta"><?php echo substr(strip_tags($post['excerpt']), 0, 50); ?>...</div>
                                                </div>
                                            </div>
                                        </td>
                                        <td><?php echo $post['category_name'] ?: 'Uncategorized'; ?></td>
                                        <td><?php echo $post['author'] ?: 'Admin'; ?></td>
                                        <td><?php echo number_format($post['views']); ?></td>
                                        <td><?php echo $post['comment_count']; ?></td>
                                        <td>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="post_id" value="<?php echo $post['id']; ?>">
                                                <select name="status" onchange="this.form.submit()" class="status-select" style="padding: 5px; border-radius: 5px;">
                                                    <option value="published" <?php echo $post['status'] == 'published' ? 'selected' : ''; ?>>Published</option>
                                                    <option value="draft" <?php echo $post['status'] == 'draft' ? 'selected' : ''; ?>>Draft</option>
                                                </select>
                                                <input type="hidden" name="update_status" value="1">
                                            </form>
                                        </td>
                                        <td><?php echo date('M d, Y', strtotime($post['published_at'] ?: $post['created_at'])); ?></td>
                                        <td>
                                            <div class="action-buttons">
                                                <a href="blog-post-edit.php?id=<?php echo $post['id']; ?>" class="btn-small btn-edit">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <a href="../blog-single.php?slug=<?php echo $post['slug']; ?>" target="_blank" class="btn-small btn-view">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <a href="?delete=<?php echo $post['id']; ?>" 
                                                   class="btn-small btn-delete"
                                                   onclick="return confirm('Delete this post?')">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="9" style="text-align: center; padding: 50px;">
                                        <i class="fas fa-blog" style="font-size: 3rem; color: #bdc3c7;"></i>
                                        <p style="margin-top: 15px;">No blog posts found</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </form>
            
            <!-- Pagination -->
            <?php if($total_pages > 1): ?>
                <div class="pagination">
                    <?php for($i = 1; $i <= $total_pages; $i++): ?>
                        <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo $category_filter; ?>&status=<?php echo $status_filter; ?>" 
                           class="page-link <?php echo $i == $page ? 'active' : ''; ?>">
                            <?php echo $i; ?>
                        </a>
                    <?php endfor; ?>
                </div>
            <?php endif; ?>
        </main>
    </div>

    <script>
        function toggleAll(source) {
            const checkboxes = document.getElementsByClassName('post-checkbox');
            for(let i = 0; i < checkboxes.length; i++) {
                checkboxes[i].checked = source.checked;
            }
        }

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