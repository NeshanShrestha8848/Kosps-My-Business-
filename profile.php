<?php
require_once 'includes/config.php';

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php?redirect=profile.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$success = '';
$error = '';

// Get user details
$query = "SELECT * FROM users WHERE id = $user_id";
$result = mysqli_query($conn, $query);
$user = mysqli_fetch_assoc($result);

// Handle profile picture upload
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['upload_picture'])) {
    if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] == 0) {
        $allowed_types = ['image/jpeg', 'image/png', 'image/jpg', 'image/gif'];
        $file_type = $_FILES['profile_picture']['type'];
        $file_size = $_FILES['profile_picture']['size'];
        $max_size = 5 * 1024 * 1024; // 5MB
        
        if (in_array($file_type, $allowed_types)) {
            if ($file_size <= $max_size) {
                // Create upload directory if it doesn't exist
                $upload_dir = 'assets/images/profiles/';
                if (!file_exists($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                
                // Generate unique filename
                $extension = pathinfo($_FILES['profile_picture']['name'], PATHINFO_EXTENSION);
                $filename = 'user_' . $user_id . '_' . time() . '.' . $extension;
                $target_file = $upload_dir . $filename;
                
                // Move uploaded file
                if (move_uploaded_file($_FILES['profile_picture']['tmp_name'], $target_file)) {
                    // Delete old profile picture if exists
                    if (!empty($user['profile_picture']) && file_exists($user['profile_picture'])) {
                        unlink($user['profile_picture']);
                    }
                    
                    // Update database with new profile picture path
                    $update_query = "UPDATE users SET profile_picture = '$target_file' WHERE id = $user_id";
                    if (mysqli_query($conn, $update_query)) {
                        $success = "Profile picture updated successfully!";
                        // Refresh user data
                        $result = mysqli_query($conn, $query);
                        $user = mysqli_fetch_assoc($result);
                    } else {
                        $error = "Database error: " . mysqli_error($conn);
                    }
                } else {
                    $error = "Failed to upload image. Please try again.";
                }
            } else {
                $error = "File size too large. Maximum size is 5MB.";
            }
        } else {
            $error = "Invalid file type. Only JPG, PNG, and GIF are allowed.";
        }
    } else {
        $error = "Please select an image to upload.";
    }
}

// Handle profile picture removal
if (isset($_GET['remove_picture'])) {
    if (!empty($user['profile_picture']) && file_exists($user['profile_picture'])) {
        unlink($user['profile_picture']);
    }
    
    $update_query = "UPDATE users SET profile_picture = NULL WHERE id = $user_id";
    if (mysqli_query($conn, $update_query)) {
        $success = "Profile picture removed successfully!";
        // Refresh user data
        $result = mysqli_query($conn, $query);
        $user = mysqli_fetch_assoc($result);
    }
}

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['update_profile'])) {
        $username = sanitize($_POST['username']);
        $email = sanitize($_POST['email']);
        $phone = sanitize($_POST['phone']);
        $address = sanitize($_POST['address']);
        
        // Validate phone
        if (!preg_match('/^[9][8][0-9]{8}$|^[9][7][0-9]{8}$/', $phone)) {
            $error = "Please enter a valid Nepali phone number";
        } else {
            $update_query = "UPDATE users SET 
                            username = '$username',
                            email = '$email',
                            phone = '$phone',
                            address = '$address'
                            WHERE id = $user_id";
            
            if (mysqli_query($conn, $update_query)) {
                $_SESSION['username'] = $username;
                $success = "Profile updated successfully!";
                // Refresh user data
                $result = mysqli_query($conn, $query);
                $user = mysqli_fetch_assoc($result);
            } else {
                $error = "Error updating profile. Username or email might already exist.";
            }
        }
    }
    
    // Handle password change
    if (isset($_POST['change_password'])) {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        // Verify current password
        if (password_verify($current_password, $user['password'])) {
            if ($new_password == $confirm_password) {
                if (strlen($new_password) >= 6) {
                    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                    $update_query = "UPDATE users SET password = '$hashed_password' WHERE id = $user_id";
                    mysqli_query($conn, $update_query);
                    $success = "Password changed successfully!";
                } else {
                    $error = "New password must be at least 6 characters long.";
                }
            } else {
                $error = "New passwords do not match.";
            }
        } else {
            $error = "Current password is incorrect.";
        }
    }
}

// Get order statistics
$stats_query = "SELECT 
                COUNT(*) as total_orders,
                SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_orders,
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_orders,
                SUM(total_amount) as total_spent
                FROM orders WHERE user_id = $user_id";
$stats_result = mysqli_query($conn, $stats_query);
$stats = mysqli_fetch_assoc($stats_result);

require_once 'includes/header.php';
?>

<div class="profile-page">
    <div class="container">
        <h1>My Profile</h1>
        
        <?php if($success): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <?php echo $success; ?>
            </div>
        <?php endif; ?>
        
        <?php if($error): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <div class="profile-grid">
            <!-- Sidebar -->
            <div class="profile-sidebar">
                <div class="profile-picture-container">
                    <?php if(!empty($user['profile_picture']) && file_exists($user['profile_picture'])): ?>
                        <img src="<?php echo $user['profile_picture']; ?>" alt="Profile Picture" class="profile-picture">
                    <?php else: ?>
                        <div class="default-avatar">
                            <i class="fas fa-user-circle"></i>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Upload button -->
                    <button class="upload-btn" onclick="document.getElementById('pictureUpload').click();">
                        <i class="fas fa-camera"></i>
                    </button>
                    
                    <!-- Hidden file input -->
                    <form id="uploadForm" method="POST" enctype="multipart/form-data" style="display: none;">
                        <input type="file" id="pictureUpload" name="profile_picture" accept="image/*" onchange="this.form.submit()">
                        <input type="hidden" name="upload_picture" value="1">
                    </form>
                    
                    <!-- Remove picture button (if picture exists) -->
                    <?php if(!empty($user['profile_picture'])): ?>
                        <a href="?remove_picture=1" class="remove-btn" onclick="return confirm('Remove profile picture?')">
                            <i class="fas fa-times"></i>
                        </a>
                    <?php endif; ?>
                </div>
                
                <h3><?php echo htmlspecialchars($user['username']); ?></h3>
                <p class="user-email"><?php echo htmlspecialchars($user['email']); ?></p>
                <p class="member-since">Member since <?php echo date('F Y', strtotime($user['created_at'])); ?></p>
                
                <div class="profile-stats">
                    <div class="stat-item">
                        <span class="stat-value"><?php echo $stats['total_orders'] ?: 0; ?></span>
                        <span class="stat-label">Total Orders</span>
                    </div>
                    <div class="stat-item">
                        <span class="stat-value">NPR <?php echo number_format($stats['total_spent'] ?: 0); ?></span>
                        <span class="stat-label">Total Spent</span>
                    </div>
                </div>
                
                <div class="sidebar-menu">
                    <a href="#profile-info" class="active" onclick="showSection('profile-info')">
                        <i class="fas fa-user"></i> Profile Information
                    </a>
                    <a href="#change-password" onclick="showSection('change-password')">
                        <i class="fas fa-lock"></i> Change Password
                    </a>
                    <a href="#order-stats" onclick="showSection('order-stats')">
                        <i class="fas fa-chart-bar"></i> Order Statistics
                    </a>
                    <a href="order-history.php">
                        <i class="fas fa-history"></i> View All Orders
                    </a>
                    <a href="wishlist.php">
                        <i class="fas fa-heart"></i> My Wishlist
                    </a>
                </div>
            </div>
            
            <!-- Main Content -->
            <div class="profile-content">
                <!-- Profile Information Section -->
                <div id="profile-info" class="profile-section active">
                    <h2>Profile Information</h2>
                    <form method="POST" action="" class="profile-form">
                        <div class="form-group">
                            <label for="username">Username</label>
                            <input type="text" id="username" name="username" value="<?php echo htmlspecialchars($user['username']); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="email">Email Address</label>
                            <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="phone">Phone Number</label>
                            <input type="tel" id="phone" name="phone" value="<?php echo htmlspecialchars($user['phone']); ?>" required>
                            <small>Format: 98XXXXXXXX or 97XXXXXXXX</small>
                        </div>
                        
                        <div class="form-group">
                            <label for="address">Delivery Address</label>
                            <textarea id="address" name="address" rows="3" required><?php echo htmlspecialchars($user['address']); ?></textarea>
                        </div>
                        
                        <button type="submit" name="update_profile" class="btn-save">
                            <i class="fas fa-save"></i> Save Changes
                        </button>
                    </form>
                </div>
                
                <!-- Change Password Section -->
                <div id="change-password" class="profile-section">
                    <h2>Change Password</h2>
                    <form method="POST" action="" class="profile-form">
                        <div class="form-group">
                            <label for="current_password">Current Password</label>
                            <input type="password" id="current_password" name="current_password" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="new_password">New Password</label>
                            <input type="password" id="new_password" name="new_password" required>
                            <small>Minimum 6 characters</small>
                        </div>
                        
                        <div class="form-group">
                            <label for="confirm_password">Confirm New Password</label>
                            <input type="password" id="confirm_password" name="confirm_password" required>
                        </div>
                        
                        <button type="submit" name="change_password" class="btn-save">
                            <i class="fas fa-key"></i> Change Password
                        </button>
                    </form>
                </div>
                
                <!-- Order Statistics Section -->
                <div id="order-stats" class="profile-section">
                    <h2>Order Statistics</h2>
                    
                    <div class="stats-grid">
                        <div class="stat-card">
                            <div class="stat-icon pending">
                                <i class="fas fa-clock"></i>
                            </div>
                            <div class="stat-detail">
                                <h3>Pending Orders</h3>
                                <p><?php echo $stats['pending_orders'] ?: 0; ?></p>
                            </div>
                        </div>
                        
                        <div class="stat-card">
                            <div class="stat-icon completed">
                                <i class="fas fa-check-circle"></i>
                            </div>
                            <div class="stat-detail">
                                <h3>Completed Orders</h3>
                                <p><?php echo $stats['completed_orders'] ?: 0; ?></p>
                            </div>
                        </div>
                        
                        <div class="stat-card">
                            <div class="stat-icon total">
                                <i class="fas fa-shopping-bag"></i>
                            </div>
                            <div class="stat-detail">
                                <h3>Total Orders</h3>
                                <p><?php echo $stats['total_orders'] ?: 0; ?></p>
                            </div>
                        </div>
                        
                        <div class="stat-card">
                            <div class="stat-icon spent">
                                <i class="fas fa-money-bill-wave"></i>
                            </div>
                            <div class="stat-detail">
                                <h3>Total Spent</h3>
                                <p>NPR <?php echo number_format($stats['total_spent'] ?: 0); ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Recent Orders -->
                    <h3 style="margin-top: 30px;">Recent Orders</h3>
                    <?php
                    $recent_query = "SELECT * FROM orders WHERE user_id = $user_id ORDER BY order_date DESC LIMIT 5";
                    $recent_result = mysqli_query($conn, $recent_query);
                    
                    if(mysqli_num_rows($recent_result) > 0):
                    ?>
                        <table class="recent-orders-table">
                            <thead>
                                <tr>
                                    <th>Order #</th>
                                    <th>Date</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while($order = mysqli_fetch_assoc($recent_result)): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($order['order_number']); ?></td>
                                        <td><?php echo date('Y-m-d', strtotime($order['order_date'])); ?></td>
                                        <td>NPR <?php echo number_format($order['total_amount']); ?></td>
                                        <td>
                                            <span class="status-badge status-<?php echo $order['status']; ?>">
                                                <?php echo ucfirst($order['status']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <a href="order-details.php?id=<?php echo $order['id']; ?>" class="btn-view">View</a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <p>No orders yet.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Image Preview Modal -->
<div id="imageModal" class="modal">
    <span class="close">&times;</span>
    <img class="modal-content" id="modalImage">
</div>

<script>
function showSection(sectionId) {
    // Hide all sections
    document.querySelectorAll('.profile-section').forEach(section => {
        section.classList.remove('active');
    });
    
    // Remove active class from all sidebar links
    document.querySelectorAll('.sidebar-menu a').forEach(link => {
        link.classList.remove('active');
    });
    
    // Show selected section
    document.getElementById(sectionId).classList.add('active');
    
    // Add active class to clicked link
    event.target.classList.add('active');
}

// Image preview modal
document.addEventListener('DOMContentLoaded', function() {
    const modal = document.getElementById('imageModal');
    const modalImg = document.getElementById('modalImage');
    
    // Click on profile picture to enlarge
    const profilePic = document.querySelector('.profile-picture');
    if (profilePic) {
        profilePic.addEventListener('click', function() {
            modal.style.display = 'block';
            modalImg.src = this.src;
        });
    }
    
    // Close modal
    const closeBtn = document.querySelector('.close');
    if (closeBtn) {
        closeBtn.addEventListener('click', function() {
            modal.style.display = 'none';
        });
    }
    
    // Click outside to close
    window.addEventListener('click', function(event) {
        if (event.target == modal) {
            modal.style.display = 'none';
        }
    });
});
</script>

<style>
.profile-page {
    padding: 40px 0;
    background: #f8f9fa;
    min-height: 80vh;
}

.profile-page h1 {
    text-align: center;
    color: #2c3e50;
    margin-bottom: 40px;
    font-size: 2.5rem;
}

/* Alert Styles */
.alert {
    padding: 15px 20px;
    border-radius: 8px;
    margin-bottom: 30px;
    display: flex;
    align-items: center;
    gap: 10px;
    max-width: 900px;
    margin-left: auto;
    margin-right: auto;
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

.alert i {
    font-size: 1.2rem;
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

.profile-grid {
    display: grid;
    grid-template-columns: 300px 1fr;
    gap: 30px;
    max-width: 1200px;
    margin: 0 auto;
}

/* Profile Sidebar */
.profile-sidebar {
    background: white;
    border-radius: 15px;
    padding: 30px;
    text-align: center;
    box-shadow: 0 5px 20px rgba(0,0,0,0.1);
    height: fit-content;
    position: sticky;
    top: 100px;
}

/* Profile Picture Container */
.profile-picture-container {
    position: relative;
    width: 150px;
    height: 150px;
    margin: 0 auto 20px;
}

.profile-picture {
    width: 150px;
    height: 150px;
    border-radius: 50%;
    object-fit: cover;
    border: 4px solid #fff;
    box-shadow: 0 5px 15px rgba(0,0,0,0.2);
    transition: transform 0.3s ease;
    cursor: pointer;
}

.profile-picture:hover {
    transform: scale(1.05);
}

.default-avatar {
    width: 150px;
    height: 150px;
    border-radius: 50%;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto;
    box-shadow: 0 5px 15px rgba(0,0,0,0.2);
}

.default-avatar i {
    font-size: 5rem;
    color: white;
}

/* Upload and Remove Buttons */
.upload-btn, .remove-btn {
    position: absolute;
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: #3498db;
    color: white;
    border: 3px solid white;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.3s ease;
    box-shadow: 0 2px 10px rgba(0,0,0,0.2);
}

.upload-btn {
    bottom: 5px;
    right: 5px;
    background: #3498db;
}

.upload-btn:hover {
    background: #2980b9;
    transform: scale(1.1);
}

.remove-btn {
    bottom: 5px;
    left: 5px;
    background: #e74c3c;
    text-decoration: none;
    color: white;
}

.remove-btn:hover {
    background: #c0392b;
    transform: scale(1.1);
}

.upload-btn i, .remove-btn i {
    font-size: 1.2rem;
}

.profile-sidebar h3 {
    color: #2c3e50;
    margin-bottom: 5px;
    font-size: 1.3rem;
}

.user-email {
    color: #7f8c8d;
    font-size: 0.95rem;
    margin-bottom: 5px;
}

.member-since {
    color: #95a5a6;
    font-size: 0.85rem;
    margin-bottom: 20px;
}

.profile-stats {
    display: flex;
    justify-content: space-around;
    padding: 20px 0;
    border-top: 1px solid #ecf0f1;
    border-bottom: 1px solid #ecf0f1;
    margin-bottom: 20px;
}

.stat-item {
    text-align: center;
}

.stat-value {
    display: block;
    font-size: 1.3rem;
    font-weight: bold;
    color: #2c3e50;
}

.stat-label {
    font-size: 0.85rem;
    color: #7f8c8d;
}

.sidebar-menu {
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.sidebar-menu a {
    padding: 12px 15px;
    color: #7f8c8d;
    text-decoration: none;
    border-radius: 8px;
    transition: all 0.3s;
    text-align: left;
    font-weight: 500;
}

.sidebar-menu a i {
    margin-right: 10px;
    width: 20px;
    font-size: 1.1rem;
}

.sidebar-menu a:hover,
.sidebar-menu a.active {
    background: #3498db;
    color: white;
    transform: translateX(5px);
}

/* Profile Content */
.profile-content {
    background: white;
    border-radius: 15px;
    padding: 30px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.1);
}

.profile-section {
    display: none;
}

.profile-section.active {
    display: block;
    animation: fadeIn 0.3s ease;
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

.profile-section h2 {
    color: #2c3e50;
    margin-bottom: 25px;
    padding-bottom: 15px;
    border-bottom: 2px solid #ecf0f1;
    font-size: 1.5rem;
}

.profile-form {
    max-width: 500px;
}

.form-group {
    margin-bottom: 20px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    color: #2c3e50;
    font-weight: 500;
}

.form-group input,
.form-group textarea {
    width: 100%;
    padding: 12px 15px;
    border: 2px solid #e0e0e0;
    border-radius: 8px;
    font-size: 1rem;
    transition: all 0.3s;
}

.form-group input:focus,
.form-group textarea:focus {
    outline: none;
    border-color: #3498db;
    box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
}

.form-group small {
    display: block;
    margin-top: 5px;
    color: #7f8c8d;
    font-size: 0.85rem;
}

.btn-save {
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

.btn-save:hover {
    background: #229954;
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(39, 174, 96, 0.3);
}

/* Stats Grid */
.stats-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 20px;
    margin-bottom: 30px;
}

.stat-card {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 20px;
    background: #f8f9fa;
    border-radius: 10px;
    transition: transform 0.3s;
}

.stat-card:hover {
    transform: translateY(-5px);
}

.stat-icon {
    width: 60px;
    height: 60px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.8rem;
}

.stat-icon.pending {
    background: #fff3cd;
    color: #856404;
}

.stat-icon.completed {
    background: #d4edda;
    color: #155724;
}

.stat-icon.total {
    background: #cce5ff;
    color: #004085;
}

.stat-icon.spent {
    background: #d1ecf1;
    color: #0c5460;
}

.stat-detail h3 {
    font-size: 0.95rem;
    color: #7f8c8d;
    margin-bottom: 5px;
}

.stat-detail p {
    font-size: 1.3rem;
    font-weight: bold;
    color: #2c3e50;
}

/* Recent Orders Table */
.recent-orders-table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 20px;
    background: #f8f9fa;
    border-radius: 10px;
    overflow: hidden;
}

.recent-orders-table th {
    background: #2c3e50;
    color: white;
    padding: 15px;
    text-align: left;
    font-weight: 600;
}

.recent-orders-table td {
    padding: 15px;
    border-bottom: 1px solid #ecf0f1;
}

.recent-orders-table tr:hover {
    background: #f1f3f5;
}

.status-badge {
    padding: 5px 12px;
    border-radius: 20px;
    font-size: 0.85rem;
    font-weight: 600;
    display: inline-block;
}

.status-pending {
    background: #fff3cd;
    color: #856404;
}

.status-processing {
    background: #cce5ff;
    color: #004085;
}

.status-completed {
    background: #d4edda;
    color: #155724;
}

.status-cancelled {
    background: #f8d7da;
    color: #721c24;
}

.btn-view {
    padding: 6px 15px;
    background: #3498db;
    color: white;
    text-decoration: none;
    border-radius: 5px;
    font-size: 0.9rem;
    transition: all 0.3s;
    display: inline-block;
}

.btn-view:hover {
    background: #2980b9;
    transform: translateY(-2px);
}

/* Modal Styles */
.modal {
    display: none;
    position: fixed;
    z-index: 2000;
    padding-top: 50px;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0,0,0,0.9);
    animation: fadeIn 0.3s;
}

.modal-content {
    margin: auto;
    display: block;
    max-width: 90%;
    max-height: 90%;
    border-radius: 10px;
    border: 3px solid white;
}

.close {
    position: absolute;
    top: 20px;
    right: 35px;
    color: #f1f1f1;
    font-size: 40px;
    font-weight: bold;
    cursor: pointer;
    transition: color 0.3s;
}

.close:hover {
    color: #e74c3c;
}

/* Responsive Design */
@media (max-width: 992px) {
    .profile-grid {
        grid-template-columns: 1fr;
        gap: 20px;
    }
    
    .profile-sidebar {
        position: static;
    }
}

@media (max-width: 768px) {
    .profile-page h1 {
        font-size: 2rem;
    }
    
    .stats-grid {
        grid-template-columns: 1fr;
    }
    
    .recent-orders-table {
        display: block;
        overflow-x: auto;
    }
    
    .profile-picture-container {
        width: 120px;
        height: 120px;
    }
    
    .profile-picture, .default-avatar {
        width: 120px;
        height: 120px;
    }
    
    .default-avatar i {
        font-size: 4rem;
    }
}

@media (max-width: 480px) {
    .profile-page h1 {
        font-size: 1.5rem;
    }
    
    .profile-content {
        padding: 20px;
    }
    
    .profile-form {
        max-width: 100%;
    }
}
</style>

<?php require_once 'includes/footer.php'; ?>