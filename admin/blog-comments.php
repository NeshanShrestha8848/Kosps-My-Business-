<?php
require_once '../includes/config.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit();
}

$message = '';
$error = '';

// Handle comment status update
if (isset($_POST['update_status'])) {
    $comment_id = (int)$_POST['comment_id'];
    $status = sanitize($_POST['status']);
    
    $query = "UPDATE blog_comments SET status = '$status' WHERE id = $comment_id";
    if (mysqli_query($conn, $query)) {
        $message = "Comment status updated to $status";
    } else {
        $error = "Error updating comment: " . mysqli_error($conn);
    }
}

// Handle comment delete
if (isset($_GET['delete'])) {
    $comment_id = (int)$_GET['delete'];
    
    $query = "DELETE FROM blog_comments WHERE id = $comment_id";
    if (mysqli_query($conn, $query)) {
        $message = "Comment deleted successfully!";
    } else {
        $error = "Error deleting comment: " . mysqli_error($conn);
    }
}

// Handle bulk action
if (isset($_POST['bulk_action']) && isset($_POST['selected_comments'])) {
    $action = $_POST['bulk_action'];
    $selected = $_POST['selected_comments'];
    $ids = implode(',', array_map('intval', $selected));
    
    if ($action == 'delete') {
        $query = "DELETE FROM blog_comments WHERE id IN ($ids)";
        $message = "Selected comments deleted successfully";
    } else {
        $query = "UPDATE blog_comments SET status = '$action' WHERE id IN ($ids)";
        $message = "Selected comments status updated to $action";
    }
    
    if (mysqli_query($conn, $query)) {
        $message = $message;
    } else {
        $error = "Error processing bulk action: " . mysqli_error($conn);
    }
}

// Search and filters
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$status_filter = isset($_GET['status']) ? sanitize($_GET['status']) : '';
$post_filter = isset($_GET['post_id']) ? (int)$_GET['post_id'] : 0;

$where_conditions = [];
if ($search) {
    $where_conditions[] = "(c.comment LIKE '%$search%' OR c.name LIKE '%$search%' OR c.email LIKE '%$search%')";
}
if ($status_filter) {
    $where_conditions[] = "c.status = '$status_filter'";
}
if ($post_filter) {
    $where_conditions[] = "c.post_id = $post_filter";
}

$where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";

// Pagination
$comments_per_page = 20;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $comments_per_page;

// Get total comments count
$count_query = "SELECT COUNT(*) as total FROM blog_comments c $where_clause";
$count_result = mysqli_query($conn, $count_query);
$total_comments = mysqli_fetch_assoc($count_result)['total'];
$total_pages = ceil($total_comments / $comments_per_page);

// Get comments
$comments_query = "SELECT c.*, p.title as post_title, p.slug 
                   FROM blog_comments c
                   LEFT JOIN blog_posts p ON c.post_id = p.id
                   $where_clause
                   ORDER BY c.created_at DESC
                   LIMIT $offset, $comments_per_page";
$comments_result = mysqli_query($conn, $comments_query);

// Get statistics
$stats_query = "SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved,
                SUM(CASE WHEN status = 'spam' THEN 1 ELSE 0 END) as spam
                FROM blog_comments";
$stats_result = mysqli_query($conn, $stats_query);
$stats = mysqli_fetch_assoc($stats_result);

// Get posts for filter
$posts_query = "SELECT id, title FROM blog_posts ORDER BY title";
$posts_result = mysqli_query($conn, $posts_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Comments - Admin Dashboard</title>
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

        .bulk-select {
            padding: 8px 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            min-width: 150px;
        }

        /* Comments Table */
        .comments-list {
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

        .comment-author {
            font-weight: 600;
            color: #2c3e50;
        }

        .comment-email {
            font-size: 0.85rem;
            color: #7f8c8d;
        }

        .comment-content {
            max-width: 300px;
            color: #2c3e50;
            line-height: 1.5;
        }

        .comment-meta {
            font-size: 0.85rem;
            color: #7f8c8d;
        }

        .post-link {
            color: #c9a96b;
            text-decoration: none;
            font-weight: 500;
        }

        .post-link:hover {
            text-decoration: underline;
        }

        .status-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            display: inline-block;
        }

        .status-pending {
            background: #fff3cd;
            color: #856404;
        }

        .status-approved {
            background: #d4edda;
            color: #155724;
        }

        .status-spam {
            background: #f8d7da;
            color: #721c24;
        }

        .action-buttons {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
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

        .btn-approve {
            background: #27ae60;
            color: white;
        }

        .btn-pending {
            background: #f39c12;
            color: white;
        }

        .btn-spam {
            background: #7f8c8d;
            color: white;
        }

        .btn-delete {
            background: #e74c3c;
            color: white;
        }

        .btn-view {
            background: #3498db;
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
            
            .bulk-actions {
                flex-direction: column;
                align-items: flex-start;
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
                <li><a href="blog-posts.php"><i class="fas fa-blog"></i> Blog Posts</a></li>
                <li><a href="blog-categories.php"><i class="fas fa-folder"></i> Blog Categories</a></li>
                <li><a href="blog-comments.php" class="active"><i class="fas fa-comments"></i> Comments</a></li>
                <li><a href="manage_users.php"><i class="fas fa-users"></i> Manage Users</a></li>
                <li><a href="reports.php"><i class="fas fa-chart-bar"></i> Reports</a></li>
                <li><a href="settings.php"><i class="fas fa-cog"></i> Settings</a></li>
                <li><a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </nav>
        
        <main class="admin-content">
            <header class="admin-header">
                <h2><i class="fas fa-comments"></i> Manage Comments</h2>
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
                    <h3>Total Comments</h3>
                    <div class="stat-value"><?php echo $stats['total']; ?></div>
                </div>
                <div class="stat-card">
                    <h3>Pending</h3>
                    <div class="stat-value" style="color: #f39c12;"><?php echo $stats['pending']; ?></div>
                </div>
                <div class="stat-card">
                    <h3>Approved</h3>
                    <div class="stat-value" style="color: #27ae60;"><?php echo $stats['approved']; ?></div>
                </div>
                <div class="stat-card">
                    <h3>Spam</h3>
                    <div class="stat-value" style="color: #e74c3c;"><?php echo $stats['spam']; ?></div>
                </div>
            </div>
            
            <!-- Filter Section -->
            <div class="filter-section">
                <form method="GET" class="filter-form">
                    <div class="filter-group">
                        <label>Search</label>
                        <input type="text" name="search" placeholder="Comment, name, email..." 
                               value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    <div class="filter-group">
                        <label>Status</label>
                        <select name="status">
                            <option value="">All</option>
                            <option value="pending" <?php echo $status_filter == 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="approved" <?php echo $status_filter == 'approved' ? 'selected' : ''; ?>>Approved</option>
                            <option value="spam" <?php echo $status_filter == 'spam' ? 'selected' : ''; ?>>Spam</option>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label>Post</label>
                        <select name="post_id">
                            <option value="">All Posts</option>
                            <?php while($post = mysqli_fetch_assoc($posts_result)): ?>
                                <option value="<?php echo $post['id']; ?>" <?php echo $post_filter == $post['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($post['title']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="filter-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search"></i> Filter
                        </button>
                        <a href="blog-comments.php" class="btn btn-secondary">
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
                    <select name="bulk_action" class="bulk-select">
                        <option value="">Bulk Actions</option>
                        <option value="approved">Approve</option>
                        <option value="pending">Mark Pending</option>
                        <option value="spam">Mark Spam</option>
                        <option value="delete">Delete</option>
                    </select>
                    <button type="submit" class="btn btn-primary" onclick="return confirmBulkAction()">
                        Apply
                    </button>
                    <span class="selected-count" id="selectedCount">0 selected</span>
                </div>
                
                <!-- Comments Table -->
                <div class="comments-list">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th width="40"></th>
                                <th>Author</th>
                                <th>Comment</th>
                                <th>Post</th>
                                <th>Date</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if($comments_result && mysqli_num_rows($comments_result) > 0): ?>
                                <?php while($comment = mysqli_fetch_assoc($comments_result)): ?>
                                    <tr>
                                        <td>
                                            <input type="checkbox" name="selected_comments[]" value="<?php echo $comment['id']; ?>" 
                                                   class="comment-checkbox" onchange="updateSelectedCount()">
                                        </td>
                                        <td>
                                            <div class="comment-author"><?php echo htmlspecialchars($comment['name'] ?: 'Guest'); ?></div>
                                            <div class="comment-email"><?php echo htmlspecialchars($comment['email']); ?></div>
                                            <?php if($comment['user_id']): ?>
                                                <small>Registered User</small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="comment-content">
                                                <?php echo nl2br(htmlspecialchars(substr($comment['comment'], 0, 100))); ?>
                                                <?php if(strlen($comment['comment']) > 100): ?>...<?php endif; ?>
                                            </div>
                                            <div class="comment-meta">
                                                IP: <?php echo $comment['ip_address'] ?? 'N/A'; ?>
                                            </div>
                                        </td>
                                        <td>
                                            <a href="../blog-single.php?slug=<?php echo $comment['slug']; ?>" target="_blank" class="post-link">
                                                <?php echo htmlspecialchars(substr($comment['post_title'], 0, 30)); ?>...
                                            </a>
                                        </td>
                                        <td><?php echo date('M d, Y', strtotime($comment['created_at'])); ?></td>
                                        <td>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="comment_id" value="<?php echo $comment['id']; ?>">
                                                <select name="status" onchange="this.form.submit()" class="status-select" style="padding: 5px; border-radius: 5px;">
                                                    <option value="pending" <?php echo $comment['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                                    <option value="approved" <?php echo $comment['status'] == 'approved' ? 'selected' : ''; ?>>Approved</option>
                                                    <option value="spam" <?php echo $comment['status'] == 'spam' ? 'selected' : ''; ?>>Spam</option>
                                                </select>
                                                <input type="hidden" name="update_status" value="1">
                                            </form>
                                        </td>
                                        <td>
                                            <div class="action-buttons">
                                                <a href="?delete=<?php echo $comment['id']; ?>" 
                                                   class="btn-small btn-delete"
                                                   onclick="return confirm('Delete this comment?')">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" style="text-align: center; padding: 50px;">
                                        <i class="fas fa-comments" style="font-size: 3rem; color: #bdc3c7;"></i>
                                        <p style="margin-top: 15px;">No comments found</p>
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
                        <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo $status_filter; ?>&post_id=<?php echo $post_filter; ?>" 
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
            const checkboxes = document.getElementsByClassName('comment-checkbox');
            for(let i = 0; i < checkboxes.length; i++) {
                checkboxes[i].checked = source.checked;
            }
            updateSelectedCount();
        }
        
        function updateSelectedCount() {
            const checkboxes = document.getElementsByClassName('comment-checkbox');
            let count = 0;
            for(let i = 0; i < checkboxes.length; i++) {
                if(checkboxes[i].checked) count++;
            }
            document.getElementById('selectedCount').textContent = count + ' selected';
        }
        
        function confirmBulkAction() {
            const action = document.querySelector('select[name="bulk_action"]').value;
            const checkboxes = document.getElementsByClassName('comment-checkbox');
            let count = 0;
            for(let i = 0; i < checkboxes.length; i++) {
                if(checkboxes[i].checked) count++;
            }
            
            if(count === 0) {
                alert('Please select at least one comment');
                return false;
            }
            
            if(action === 'delete') {
                return confirm('Delete ' + count + ' selected comment(s)?');
            } else if(action) {
                return confirm('Update status to "' + action + '" for ' + count + ' selected comment(s)?');
            } else {
                alert('Please select an action');
                return false;
            }
        }
        
        document.addEventListener('DOMContentLoaded', function() {
            updateSelectedCount();
        });
        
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