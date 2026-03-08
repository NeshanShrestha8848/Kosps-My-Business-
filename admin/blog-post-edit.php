<?php
require_once '../includes/config.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit();
}

$message = '';
$error = '';

$post_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$edit_post = null;

if ($post_id) {
    $query = "SELECT * FROM blog_posts WHERE id = $post_id";
    $result = mysqli_query($conn, $query);
    $edit_post = mysqli_fetch_assoc($result);
    
    // Get tags for this post
    $tags_query = "SELECT t.name FROM blog_tags t 
                   JOIN blog_post_tags pt ON t.id = pt.tag_id 
                   WHERE pt.post_id = $post_id";
    $tags_result = mysqli_query($conn, $tags_query);
    $post_tags = [];
    while($tag = mysqli_fetch_assoc($tags_result)) {
        $post_tags[] = $tag['name'];
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Escape all input values properly
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    
    // Generate slug from title
    $base_slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $title)));
    $slug = $base_slug;
    $counter = 1;
    
    // Check if slug exists (for new posts or if title changed)
    if (!$post_id) {
        // New post - check if slug exists
        $slug_check = mysqli_query($conn, "SELECT id FROM blog_posts WHERE slug = '$slug'");
        while (mysqli_num_rows($slug_check) > 0) {
            $slug = $base_slug . '-' . $counter;
            $counter++;
            $slug_check = mysqli_query($conn, "SELECT id FROM blog_posts WHERE slug = '$slug'");
        }
    } else {
        // Editing existing post - check if slug exists for OTHER posts
        $slug_check = mysqli_query($conn, "SELECT id FROM blog_posts WHERE slug = '$slug' AND id != $post_id");
        if (mysqli_num_rows($slug_check) > 0) {
            // Another post has this slug, make it unique
            while (mysqli_num_rows($slug_check) > 0) {
                $slug = $base_slug . '-' . $counter;
                $counter++;
                $slug_check = mysqli_query($conn, "SELECT id FROM blog_posts WHERE slug = '$slug' AND id != $post_id");
            }
        }
    }
    
    $slug = mysqli_real_escape_string($conn, $slug);
    
    $category_id = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : 'NULL';
    $excerpt = mysqli_real_escape_string($conn, $_POST['excerpt']);
    $content = mysqli_real_escape_string($conn, $_POST['content']);
    $author = mysqli_real_escape_string($conn, $_POST['author']);
    $status = mysqli_real_escape_string($conn, $_POST['status']);
    $published_at = $status == 'published' ? 'NOW()' : 'NULL';
    $tags = isset($_POST['tags']) ? explode(',', $_POST['tags']) : [];
    
    // Handle image upload
    $featured_image = $edit_post['featured_image'] ?? '';
    if (isset($_FILES['featured_image']) && $_FILES['featured_image']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $filename = $_FILES['featured_image']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        if (in_array($ext, $allowed)) {
            $new_filename = 'blog_' . time() . '_' . uniqid() . '.' . $ext;
            $upload_path = '../assets/images/blog/' . $new_filename;
            
            // Create directory if not exists
            $blog_dir = '../assets/images/blog/';
            if (!file_exists($blog_dir)) {
                mkdir($blog_dir, 0777, true);
            }
            
            if (move_uploaded_file($_FILES['featured_image']['tmp_name'], $upload_path)) {
                // Delete old image
                if (!empty($featured_image) && file_exists('../assets/images/blog/' . $featured_image)) {
                    unlink('../assets/images/blog/' . $featured_image);
                }
                $featured_image = $new_filename;
            } else {
                $error = "Failed to upload image";
            }
        } else {
            $error = "Invalid file type. Only JPG, PNG, GIF, WEBP allowed";
        }
    }
    
    if (empty($error)) {
        if ($post_id) {
            // Update existing post
            $query = "UPDATE blog_posts SET 
                      title = '$title',
                      slug = '$slug',
                      category_id = $category_id,
                      excerpt = '$excerpt',
                      content = '$content',
                      featured_image = '$featured_image',
                      author = '$author',
                      status = '$status'";
            
            if ($status == 'published' && $edit_post['status'] != 'published') {
                $query .= ", published_at = NOW()";
            }
            
            $query .= " WHERE id = $post_id";
        } else {
            // Insert new post
            $query = "INSERT INTO blog_posts (title, slug, category_id, excerpt, content, featured_image, author, status, published_at, created_at) 
                      VALUES ('$title', '$slug', $category_id, '$excerpt', '$content', '$featured_image', '$author', '$status', $published_at, NOW())";
        }
        
        if (mysqli_query($conn, $query)) {
            if (!$post_id) {
                $post_id = mysqli_insert_id($conn);
            }
            
            // Update tags
            mysqli_query($conn, "DELETE FROM blog_post_tags WHERE post_id = $post_id");
            
            foreach ($tags as $tag_name) {
                $tag_name = trim($tag_name);
                if (!empty($tag_name)) {
                    $tag_slug = strtolower(str_replace(' ', '-', $tag_name));
                    
                    // Check if tag exists
                    $tag_query = "SELECT id FROM blog_tags WHERE slug = '$tag_slug'";
                    $tag_result = mysqli_query($conn, $tag_query);
                    
                    if (mysqli_num_rows($tag_result) > 0) {
                        $tag = mysqli_fetch_assoc($tag_result);
                        $tag_id = $tag['id'];
                    } else {
                        // Insert new tag
                        mysqli_query($conn, "INSERT INTO blog_tags (name, slug) VALUES ('$tag_name', '$tag_slug')");
                        $tag_id = mysqli_insert_id($conn);
                    }
                    
                    // Link post to tag
                    mysqli_query($conn, "INSERT INTO blog_post_tags (post_id, tag_id) VALUES ($post_id, $tag_id)");
                }
            }
            
            $message = "Post saved successfully!";
        } else {
            $error = "Error saving post: " . mysqli_error($conn);
        }
    }
}

// Get categories for dropdown
$categories_query = "SELECT * FROM blog_categories ORDER BY name";
$categories_result = mysqli_query($conn, $categories_query);

// Get all tags for reference
$all_tags_query = "SELECT name FROM blog_tags ORDER BY name";
$all_tags_result = mysqli_query($conn, $all_tags_query);
$all_tags = [];
while($tag = mysqli_fetch_assoc($all_tags_result)) {
    $all_tags[] = $tag['name'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $post_id ? 'Edit' : 'New'; ?> Blog Post - Admin Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Using a working TinyMCE API key -->
    <script src="https://cdn.tiny.cloud/1/l94o8ml1t42x5kfhp0fpkfom8oygi1o5ikkbqhi2nsyauldp/tinymce/6/tinymce.min.js" referrerpolicy="origin"></script>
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

        /* Form Styles */
        .form-container {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.05);
        }

        .form-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 30px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #2c3e50;
            font-weight: 600;
        }

        .form-group label i {
            color: #c9a96b;
            margin-right: 8px;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 0.95rem;
            transition: all 0.3s;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #c9a96b;
            box-shadow: 0 0 0 3px rgba(201, 169, 107, 0.1);
        }

        .image-preview {
            max-width: 200px;
            margin-top: 10px;
            border-radius: 5px;
            border: 2px solid #ecf0f1;
        }

        .form-actions {
            display: flex;
            gap: 15px;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 2px solid #ecf0f1;
        }

        .btn-save {
            padding: 12px 30px;
            background: #27ae60;
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 1rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
        }

        .btn-save:hover {
            background: #229954;
            transform: translateY(-2px);
        }

        .btn-cancel {
            padding: 12px 30px;
            background: #e74c3c;
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 1rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
        }

        .btn-cancel:hover {
            background: #c0392b;
        }

        /* Tag Input */
        .tags-input {
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            padding: 10px;
        }

        .tags-list {
            display: flex;
            flex-wrap: wrap;
            gap: 5px;
            margin-bottom: 10px;
        }

        .tag-item {
            background: #c9a96b;
            color: white;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.85rem;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .tag-item i {
            cursor: pointer;
        }

        .tag-item i:hover {
            color: #e74c3c;
        }

        .tag-input-field {
            width: 100%;
            padding: 8px;
            border: 1px solid #e0e0e0;
            border-radius: 5px;
        }

        .suggested-tags {
            margin-top: 10px;
        }

        .suggested-tag {
            display: inline-block;
            background: #ecf0f1;
            color: #2c3e50;
            padding: 3px 10px;
            border-radius: 15px;
            font-size: 0.8rem;
            margin: 0 5px 5px 0;
            cursor: pointer;
        }

        .suggested-tag:hover {
            background: #c9a96b;
            color: white;
        }

        @media (max-width: 768px) {
            .admin-sidebar {
                width: 0;
                display: none;
            }
            
            .admin-content {
                margin-left: 0;
            }
            
            .form-grid {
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
                <h2><i class="fas fa-<?php echo $post_id ? 'edit' : 'plus'; ?>"></i> <?php echo $post_id ? 'Edit Post' : 'New Post'; ?></h2>
                <div class="header-actions">
                    <a href="blog-posts.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Back to Posts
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
            
            <div class="form-container">
                <form method="POST" enctype="multipart/form-data" id="postForm">
                    <div class="form-grid">
                        <!-- Main Content Column -->
                        <div>
                            <div class="form-group">
                                <label><i class="fas fa-heading"></i> Post Title *</label>
                                <input type="text" name="title" required 
                                       value="<?php echo $edit_post ? htmlspecialchars($edit_post['title']) : ''; ?>"
                                       placeholder="Enter post title">
                            </div>
                            
                            <div class="form-group">
                                <label><i class="fas fa-align-left"></i> Excerpt</label>
                                <textarea name="excerpt" rows="3" placeholder="Brief summary of the post"><?php echo $edit_post ? htmlspecialchars($edit_post['excerpt']) : ''; ?></textarea>
                            </div>
                            
                            <div class="form-group">
                                <label><i class="fas fa-edit"></i> Content *</label>
                                <textarea name="content" id="content" rows="15"><?php echo $edit_post ? $edit_post['content'] : ''; ?></textarea>
                            </div>
                        </div>
                        
                        <!-- Sidebar Column -->
                        <div>
                            <div class="form-group">
                                <label><i class="fas fa-folder"></i> Category</label>
                                <select name="category_id">
                                    <option value="">Uncategorized</option>
                                    <?php while($cat = mysqli_fetch_assoc($categories_result)): ?>
                                        <option value="<?php echo $cat['id']; ?>" 
                                            <?php echo ($edit_post && $edit_post['category_id'] == $cat['id']) ? 'selected' : ''; ?>>
                                            <?php echo $cat['name']; ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label><i class="fas fa-user"></i> Author</label>
                                <input type="text" name="author" 
                                       value="<?php echo $edit_post ? htmlspecialchars($edit_post['author']) : 'Admin'; ?>">
                            </div>
                            
                            <div class="form-group">
                                <label><i class="fas fa-image"></i> Featured Image</label>
                                <input type="file" name="featured_image" accept="image/*" onchange="previewImage(this)">
                                <?php if($edit_post && $edit_post['featured_image']): ?>
                                    <img src="../assets/images/blog/<?php echo $edit_post['featured_image']; ?>" 
                                         class="image-preview" id="imagePreview">
                                <?php else: ?>
                                    <img src="../assets/images/blog/default.jpg" 
                                         class="image-preview" id="imagePreview" style="display: none;">
                                <?php endif; ?>
                            </div>
                            
                            <div class="form-group">
                                <label><i class="fas fa-tags"></i> Tags</label>
                                <div class="tags-input">
                                    <div class="tags-list" id="tagsList">
                                        <?php if(isset($post_tags)): ?>
                                            <?php foreach($post_tags as $tag): ?>
                                                <span class="tag-item">
                                                    <?php echo $tag; ?>
                                                    <i class="fas fa-times" onclick="removeTag(this)"></i>
                                                </span>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </div>
                                    <input type="text" class="tag-input-field" id="tagInput" 
                                           placeholder="Add tag and press Enter">
                                    <input type="hidden" name="tags" id="tagsHidden" 
                                           value="<?php echo isset($post_tags) ? implode(',', $post_tags) : ''; ?>">
                                    
                                    <div class="suggested-tags">
                                        <small>Suggested tags:</small>
                                        <?php foreach($all_tags as $tag): ?>
                                            <span class="suggested-tag" onclick="addSuggestedTag('<?php echo $tag; ?>')">
                                                <?php echo $tag; ?>
                                            </span>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label><i class="fas fa-power-off"></i> Status</label>
                                <select name="status">
                                    <option value="draft" <?php echo (!$edit_post || $edit_post['status'] == 'draft') ? 'selected' : ''; ?>>Draft</option>
                                    <option value="published" <?php echo ($edit_post && $edit_post['status'] == 'published') ? 'selected' : ''; ?>>Published</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn-save">
                            <i class="fas fa-save"></i> Save Post
                        </button>
                        <a href="blog-posts.php" class="btn-cancel">
                            <i class="fas fa-times"></i> Cancel
                        </a>
                    </div>
                </form>
            </div>
        </main>
    </div>

    <script>
        // Initialize TinyMCE
        tinymce.init({
            selector: '#content',
            height: 500,
            menubar: true,
            plugins: [
                'advlist', 'autolink', 'lists', 'link', 'image', 'charmap', 'preview',
                'anchor', 'searchreplace', 'visualblocks', 'code', 'fullscreen',
                'insertdatetime', 'media', 'table', 'help', 'wordcount'
            ],
            toolbar: 'undo redo | blocks | ' +
                'bold italic underline | alignleft aligncenter ' +
                'alignright alignjustify | bullist numlist outdent indent | ' +
                'link image media | forecolor backcolor | removeformat | help',
            content_style: 'body { font-family:Helvetica,Arial,sans-serif; font-size:16px; line-height:1.6; }',
            branding: false,
            promotion: false
        });

        // Preview image
        function previewImage(input) {
            if (input.files && input.files[0]) {
                var reader = new FileReader();
                reader.onload = function(e) {
                    document.getElementById('imagePreview').src = e.target.result;
                    document.getElementById('imagePreview').style.display = 'block';
                }
                reader.readAsDataURL(input.files[0]);
            }
        }

        // Tag management
        const tagInput = document.getElementById('tagInput');
        const tagsList = document.getElementById('tagsList');
        const tagsHidden = document.getElementById('tagsHidden');
        let tags = [];

        <?php if(isset($post_tags)): ?>
            tags = <?php echo json_encode($post_tags); ?>;
        <?php endif; ?>

        tagInput.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                const tag = this.value.trim();
                if (tag && !tags.includes(tag) && tags.length < 10) {
                    addTag(tag);
                    this.value = '';
                }
            }
        });

        function addTag(tag) {
            tags.push(tag);
            const span = document.createElement('span');
            span.className = 'tag-item';
            span.innerHTML = `${tag} <i class="fas fa-times" onclick="removeTag(this)"></i>`;
            tagsList.appendChild(span);
            updateTagsHidden();
        }

        function removeTag(element) {
            const tagItem = element.parentElement;
            const tag = tagItem.textContent.replace('×', '').trim();
            tags = tags.filter(t => t !== tag);
            tagItem.remove();
            updateTagsHidden();
        }

        function addSuggestedTag(tag) {
            if (!tags.includes(tag) && tags.length < 10) {
                addTag(tag);
            }
        }

        function updateTagsHidden() {
            tagsHidden.value = tags.join(',');
        }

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
</body>
</html>