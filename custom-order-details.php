<?php
require_once 'includes/config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    $_SESSION['error'] = "Please login to view order details";
    header('Location: login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
    exit();
}

$user_id = $_SESSION['user_id'];
$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$order_id) {
    $_SESSION['error'] = "Invalid order ID";
    header('Location: my-custom-orders.php');
    exit();
}

// Get custom order details - verify it belongs to the logged-in user
$query = "SELECT c.*, u.username, u.email, u.phone, u.address 
          FROM custom_orders c 
          JOIN users u ON c.user_id = u.id 
          WHERE c.id = $order_id AND c.user_id = $user_id";
$result = mysqli_query($conn, $query);

if (mysqli_num_rows($result) == 0) {
    $_SESSION['error'] = "Order not found or you don't have permission to view it";
    header('Location: my-custom-orders.php');
    exit();
}

$order = mysqli_fetch_assoc($result);

// Parse reference images from JSON
$reference_images = [];
if (!empty($order['reference_images'])) {
    $reference_images = json_decode($order['reference_images'], true);
    if (!is_array($reference_images)) {
        $reference_images = [];
    }
}

// Parse admin notes
$admin_notes = [];
if (!empty($order['admin_notes'])) {
    $admin_notes = explode("\n", $order['admin_notes']);
}

// Check if order can be cancelled
$can_cancel = in_array($order['status'], ['pending', 'contacted', 'quoted']);

require_once 'includes/header.php';
?>

<div class="custom-order-details-page">
    <div class="container">
        <!-- Breadcrumb -->
        <div class="breadcrumb">
            <a href="index.php"><i class="fas fa-home"></i> Home</a>
            <i class="fas fa-chevron-right"></i>
            <a href="my-custom-orders.php">My Custom Orders</a>
            <i class="fas fa-chevron-right"></i>
            <span>Order #<?php echo $order['order_number']; ?></span>
        </div>

        <!-- Header with Actions -->
        <div class="order-header">
            <div class="header-left">
                <h1><i class="fas fa-pencil-ruler"></i> Custom Order Details</h1>
                <p class="order-number">Order #: <strong><?php echo $order['order_number']; ?></strong></p>
            </div>
            <div class="header-right">
                <a href="my-custom-orders.php" class="btn-back">
                    <i class="fas fa-arrow-left"></i> Back to Orders
                </a>
                <?php if($can_cancel): ?>
                    <a href="custom-order.php?cancel=1&id=<?php echo $order['id']; ?>" 
                       class="btn-cancel"
                       onclick="return confirm('Are you sure you want to cancel this order? This action cannot be undone.')">
                        <i class="fas fa-times"></i> Cancel Order
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <!-- Status Timeline -->
        <div class="status-timeline-card">
            <h3><i class="fas fa-clock"></i> Order Timeline</h3>
            <div class="timeline">
                <?php
                $status_flow = [
                    'pending' => ['label' => 'Order Placed', 'icon' => 'fa-clock', 'color' => '#f39c12'],
                    'contacted' => ['label' => 'Contacted', 'icon' => 'fa-phone', 'color' => '#3498db'],
                    'quoted' => ['label' => 'Quote Sent', 'icon' => 'fa-file-invoice', 'color' => '#9b59b6'],
                    'approved' => ['label' => 'Approved', 'icon' => 'fa-check-circle', 'color' => '#27ae60'],
                    'in_production' => ['label' => 'In Production', 'icon' => 'fa-cog', 'color' => '#e67e22'],
                    'completed' => ['label' => 'Completed', 'icon' => 'fa-check-double', 'color' => '#27ae60'],
                    'cancelled' => ['label' => 'Cancelled (Admin)', 'icon' => 'fa-ban', 'color' => '#e74c3c'],
                    'cancelled_by_user' => ['label' => 'Cancelled by You', 'icon' => 'fa-ban', 'color' => '#e74c3c']
                ];
                
                $current_status = $order['status'];
                $status_reached = true;
                
                foreach ($status_flow as $status_key => $status_info):
                    if (in_array($status_key, ['cancelled', 'cancelled_by_user'])) continue;
                    
                    $is_completed = false;
                    $is_active = false;
                    
                    if ($status_key == $current_status) {
                        $is_active = true;
                        $status_reached = false;
                    } elseif (array_search($status_key, array_keys($status_flow)) < array_search($current_status, array_keys($status_flow))) {
                        $is_completed = true;
                    }
                    
                    if (in_array($current_status, ['cancelled', 'cancelled_by_user']) && $status_reached) {
                        $is_completed = false;
                        $is_active = false;
                    }
                ?>
                    <div class="timeline-item <?php echo $is_completed ? 'completed' : ($is_active ? 'active' : ''); ?>">
                        <div class="timeline-icon" style="background: <?php echo $is_completed ? '#27ae60' : ($is_active ? $status_info['color'] : '#bdc3c7'); ?>">
                            <i class="fas <?php echo $status_info['icon']; ?>"></i>
                        </div>
                        <div class="timeline-content">
                            <h4><?php echo $status_info['label']; ?></h4>
                            <?php if($is_completed): ?>
                                <span class="timeline-date">Completed</span>
                            <?php elseif($is_active): ?>
                                <span class="timeline-date current">Current Status</span>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
                
                <?php if(in_array($current_status, ['cancelled', 'cancelled_by_user'])): ?>
                    <div class="timeline-item cancelled">
                        <div class="timeline-icon" style="background: #e74c3c;">
                            <i class="fas fa-ban"></i>
                        </div>
                        <div class="timeline-content">
                            <h4><?php echo $status_flow[$current_status]['label']; ?></h4>
                            <span class="timeline-date">Order Cancelled</span>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Main Content Grid -->
        <div class="details-grid">
            <!-- Left Column - Order Information -->
            <div class="details-card">
                <h3><i class="fas fa-info-circle"></i> Order Information</h3>
                
                <div class="info-group">
                    <div class="info-row">
                        <span class="info-label">Status:</span>
                        <span class="info-value">
                            <span class="status-badge status-<?php echo str_replace('_', '-', $order['status']); ?>">
                                <?php 
                                $status_display = [
                                    'pending' => 'Pending Review',
                                    'contacted' => 'Contacted',
                                    'quoted' => 'Quote Sent',
                                    'approved' => 'Approved',
                                    'in_production' => 'In Production',
                                    'completed' => 'Completed',
                                    'cancelled' => 'Cancelled',
                                    'cancelled_by_user' => 'Cancelled by You'
                                ];
                                echo $status_display[$order['status']] ?? ucfirst(str_replace('_', ' ', $order['status']));
                                ?>
                            </span>
                        </span>
                    </div>
                    
                    <div class="info-row">
                        <span class="info-label">Order Date:</span>
                        <span class="info-value"><?php echo date('F j, Y \a\t g:i a', strtotime($order['created_at'])); ?></span>
                    </div>
                    
                    <div class="info-row">
                        <span class="info-label">Last Updated:</span>
                        <span class="info-value"><?php echo date('F j, Y \a\t g:i a', strtotime($order['updated_at'])); ?></span>
                    </div>
                </div>

                <h3 style="margin-top: 25px;"><i class="fas fa-couch"></i> Furniture Details</h3>
                
                <div class="info-group">
                    <div class="info-row">
                        <span class="info-label">Furniture Type:</span>
                        <span class="info-value"><?php echo ucfirst(str_replace('_', ' ', $order['furniture_type'])); ?></span>
                    </div>
                    
                    <div class="info-row">
                        <span class="info-label">Material:</span>
                        <span class="info-value"><?php echo $order['material'] ?: 'Not specified'; ?></span>
                    </div>
                    
                    <div class="info-row">
                        <span class="info-label">Dimensions:</span>
                        <span class="info-value"><?php echo $order['dimensions'] ?: 'Not specified'; ?></span>
                    </div>
                    
                    <div class="info-row">
                        <span class="info-label">Color/Finish:</span>
                        <span class="info-value"><?php echo $order['color'] ?: 'Not specified'; ?></span>
                    </div>
                    
                    <div class="info-row">
                        <span class="info-label">Finish Type:</span>
                        <span class="info-value"><?php echo $order['finish'] ?: 'Not specified'; ?></span>
                    </div>
                    
                    <div class="info-row">
                        <span class="info-label">Quantity:</span>
                        <span class="info-value"><?php echo $order['quantity']; ?></span>
                    </div>
                    
                    <div class="info-row">
                        <span class="info-label">Budget:</span>
                        <span class="info-value budget">
                            <?php if($order['budget'] > 0): ?>
                                NPR <?php echo number_format($order['budget']); ?>
                            <?php else: ?>
                                Not specified
                            <?php endif; ?>
                        </span>
                    </div>
                    
                    <div class="info-row">
                        <span class="info-label">Need By Date:</span>
                        <span class="info-value">
                            <?php echo $order['delivery_date'] ? date('F j, Y', strtotime($order['delivery_date'])) : 'Not specified'; ?>
                        </span>
                    </div>
                </div>

                <h3 style="margin-top: 25px;"><i class="fas fa-align-left"></i> Description</h3>
                <div class="description-box">
                    <?php echo nl2br(htmlspecialchars($order['description'])); ?>
                </div>

                <?php if($order['special_instructions']): ?>
                    <h3 style="margin-top: 25px;"><i class="fas fa-sticky-note"></i> Special Instructions</h3>
                    <div class="description-box">
                        <?php echo nl2br(htmlspecialchars($order['special_instructions'])); ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Right Column - Customer & Admin Info -->
            <div>
                <!-- Customer Information -->
                <div class="details-card">
                    <h3><i class="fas fa-user"></i> Your Information</h3>
                    
                    <div class="info-group">
                        <div class="info-row">
                            <span class="info-label">Name:</span>
                            <span class="info-value"><?php echo htmlspecialchars($order['username']); ?></span>
                        </div>
                        
                        <div class="info-row">
                            <span class="info-label">Email:</span>
                            <span class="info-value"><?php echo htmlspecialchars($order['email']); ?></span>
                        </div>
                        
                        <div class="info-row">
                            <span class="info-label">Phone:</span>
                            <span class="info-value"><?php echo $order['phone'] ?: 'Not provided'; ?></span>
                        </div>
                        
                        <div class="info-row">
                            <span class="info-label">Address:</span>
                            <span class="info-value"><?php echo nl2br(htmlspecialchars($order['address'] ?: 'Not provided')); ?></span>
                        </div>
                    </div>
                </div>

                <!-- Admin Notes Section -->
                <div class="details-card">
                    <h3><i class="fas fa-clipboard-list"></i> Admin Updates & Notes</h3>
                    
                    <?php if(!empty($admin_notes)): ?>
                        <div class="notes-timeline">
                            <?php foreach(array_reverse($admin_notes) as $note): ?>
                                <?php if(trim($note)): ?>
                                    <div class="note-item">
                                        <?php
                                        // Parse note format: [timestamp] Author: message
                                        if(preg_match('/\[(.*?)\]\s*(.*?):\s*(.*)/', $note, $matches)) {
                                            $note_date = $matches[1];
                                            $note_author = $matches[2];
                                            $note_message = $matches[3];
                                        ?>
                                            <div class="note-header">
                                                <span class="note-date">
                                                    <i class="far fa-clock"></i> <?php echo date('F j, Y \a\t g:i a', strtotime($note_date)); ?>
                                                </span>
                                                <span class="note-author">
                                                    <i class="fas fa-user"></i> <?php echo htmlspecialchars($note_author); ?>
                                                </span>
                                            </div>
                                            <div class="note-content">
                                                <?php echo nl2br(htmlspecialchars($note_message)); ?>
                                            </div>
                                        <?php } else { ?>
                                            <div class="note-content">
                                                <?php echo nl2br(htmlspecialchars($note)); ?>
                                            </div>
                                        <?php } ?>
                                    </div>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="no-notes">
                            <i class="fas fa-comment-dots"></i>
                            <p>No updates from admin yet. We'll notify you when there's an update.</p>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Reference Images -->
                <?php if(!empty($reference_images)): ?>
                    <div class="details-card">
                        <h3><i class="fas fa-images"></i> Reference Images (<?php echo count($reference_images); ?>)</h3>
                        <div class="image-gallery">
                            <?php foreach($reference_images as $image): ?>
                                <div class="gallery-item">
                                    <img src="assets/images/custom-orders/<?php echo $image; ?>" 
                                         alt="Reference Image" 
                                         onclick="openLightbox('assets/images/custom-orders/<?php echo $image; ?>')">
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Quick Actions -->
                <div class="action-buttons">
                    <a href="my-custom-orders.php" class="action-btn secondary">
                        <i class="fas fa-list"></i> View All Orders
                    </a>
                    <a href="custom-order.php" class="action-btn primary">
                        <i class="fas fa-plus"></i> New Custom Order
                    </a>
                    <?php if($can_cancel): ?>
                        <a href="custom-order.php?cancel=1&id=<?php echo $order['id']; ?>" 
                           class="action-btn danger"
                           onclick="return confirm('Are you sure you want to cancel this order?')">
                            <i class="fas fa-times"></i> Cancel Order
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Status Guide -->
        <div class="status-guide-card">
            <h4><i class="fas fa-question-circle"></i> What do these statuses mean?</h4>
            <div class="status-guide-grid">
                <div class="guide-item">
                    <span class="guide-badge status-pending">Pending</span>
                    <span>Your order is awaiting review by our team</span>
                </div>
                <div class="guide-item">
                    <span class="guide-badge status-contacted">Contacted</span>
                    <span>We've reached out to discuss your requirements</span>
                </div>
                <div class="guide-item">
                    <span class="guide-badge status-quoted">Quote Sent</span>
                    <span>Price quote has been sent for your approval</span>
                </div>
                <div class="guide-item">
                    <span class="guide-badge status-approved">Approved</span>
                    <span>You've approved the quote, production will begin</span>
                </div>
                <div class="guide-item">
                    <span class="guide-badge status-in_production">In Production</span>
                    <span>Your furniture is being crafted</span>
                </div>
                <div class="guide-item">
                    <span class="guide-badge status-completed">Completed</span>
                    <span>Order is ready for delivery</span>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Lightbox Modal -->
<div id="lightbox" class="lightbox" onclick="closeLightbox()">
    <span class="lightbox-close">&times;</span>
    <img class="lightbox-content" id="lightbox-img">
</div>

<style>
.custom-order-details-page {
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

/* Order Header */
.order-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
    background: white;
    padding: 25px 30px;
    border-radius: 15px;
    box-shadow: 0 2px 15px rgba(0,0,0,0.05);
    border-left: 4px solid #c9a96b;
}

.header-left h1 {
    color: #2c3e50;
    font-size: 1.8rem;
    margin-bottom: 5px;
}

.order-number {
    color: #7f8c8d;
    font-size: 1.1rem;
}

.header-right {
    display: flex;
    gap: 15px;
}

.btn-back, .btn-cancel {
    padding: 12px 25px;
    border-radius: 8px;
    text-decoration: none;
    font-size: 0.95rem;
    transition: all 0.3s;
    display: inline-flex;
    align-items: center;
    gap: 8px;
}

.btn-back {
    background: #3498db;
    color: white;
}

.btn-back:hover {
    background: #2980b9;
    transform: translateY(-2px);
}

.btn-cancel {
    background: #e74c3c;
    color: white;
}

.btn-cancel:hover {
    background: #c0392b;
    transform: translateY(-2px);
}

/* Status Timeline Card */
.status-timeline-card {
    background: white;
    border-radius: 15px;
    padding: 30px;
    margin-bottom: 30px;
    box-shadow: 0 2px 15px rgba(0,0,0,0.05);
}

.status-timeline-card h3 {
    color: #2c3e50;
    margin-bottom: 25px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.status-timeline-card h3 i {
    color: #c9a96b;
}

.timeline {
    display: flex;
    justify-content: space-between;
    position: relative;
    margin: 20px 0;
}

.timeline::before {
    content: '';
    position: absolute;
    top: 25px;
    left: 50px;
    right: 50px;
    height: 2px;
    background: #ecf0f1;
    z-index: 1;
}

.timeline-item {
    position: relative;
    z-index: 2;
    text-align: center;
    flex: 1;
}

.timeline-icon {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 15px;
    color: white;
    font-size: 1.2rem;
    transition: all 0.3s;
    border: 3px solid white;
    box-shadow: 0 2px 5px rgba(0,0,0,0.1);
}

.timeline-item.completed .timeline-icon {
    background: #27ae60 !important;
}

.timeline-item.active .timeline-icon {
    transform: scale(1.1);
    box-shadow: 0 0 0 3px rgba(201, 169, 107, 0.3);
}

.timeline-content h4 {
    font-size: 0.9rem;
    color: #2c3e50;
    margin-bottom: 5px;
}

.timeline-date {
    font-size: 0.8rem;
    color: #7f8c8d;
}

.timeline-date.current {
    color: #c9a96b;
    font-weight: 600;
}

/* Details Grid */
.details-grid {
    display: grid;
    grid-template-columns: 2fr 1fr;
    gap: 30px;
    margin-bottom: 30px;
}

.details-card {
    background: white;
    border-radius: 15px;
    padding: 25px;
    margin-bottom: 30px;
    box-shadow: 0 2px 15px rgba(0,0,0,0.05);
}

.details-card h3 {
    color: #2c3e50;
    margin-bottom: 20px;
    padding-bottom: 10px;
    border-bottom: 2px solid #ecf0f1;
    display: flex;
    align-items: center;
    gap: 10px;
}

.details-card h3 i {
    color: #c9a96b;
}

.info-group {
    margin-bottom: 20px;
}

.info-row {
    display: flex;
    padding: 10px 0;
    border-bottom: 1px solid #ecf0f1;
}

.info-row:last-child {
    border-bottom: none;
}

.info-label {
    width: 140px;
    color: #7f8c8d;
    font-weight: 500;
}

.info-value {
    flex: 1;
    color: #2c3e50;
    font-weight: 500;
}

.budget {
    color: #27ae60;
    font-weight: 700;
}

.description-box {
    background: #f8f9fa;
    padding: 20px;
    border-radius: 8px;
    line-height: 1.8;
    color: #2c3e50;
}

/* Status Badge */
.status-badge {
    display: inline-block;
    padding: 5px 15px;
    border-radius: 30px;
    font-size: 0.85rem;
    font-weight: 600;
}

.status-pending { background: #fff3cd; color: #856404; }
.status-contacted { background: #cce5ff; color: #004085; }
.status-quoted { background: #d4edda; color: #155724; }
.status-approved { background: #d4edda; color: #155724; }
.status-in-production { background: #e8f4fd; color: #3498db; }
.status-completed { background: #27ae60; color: white; }
.status-cancelled { background: #f8d7da; color: #721c24; }
.status-cancelled-by-user { background: #f8d7da; color: #c0392b; }

/* Admin Notes */
.notes-timeline {
    margin-top: 15px;
}

.note-item {
    background: #f8f9fa;
    border-radius: 8px;
    padding: 15px;
    margin-bottom: 15px;
    border-left: 4px solid #c9a96b;
}

.note-header {
    display: flex;
    justify-content: space-between;
    margin-bottom: 10px;
    font-size: 0.85rem;
}

.note-date {
    color: #7f8c8d;
}

.note-date i {
    margin-right: 5px;
}

.note-author {
    color: #c9a96b;
    font-weight: 600;
}

.note-author i {
    margin-right: 5px;
}

.note-content {
    color: #2c3e50;
    line-height: 1.6;
}

.no-notes {
    text-align: center;
    padding: 40px;
    color: #7f8c8d;
}

.no-notes i {
    font-size: 3rem;
    color: #bdc3c7;
    margin-bottom: 15px;
}

/* Image Gallery */
.image-gallery {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));
    gap: 15px;
    margin-top: 15px;
}

.gallery-item {
    aspect-ratio: 1;
    overflow: hidden;
    border-radius: 8px;
    cursor: pointer;
    border: 2px solid #ecf0f1;
    transition: all 0.3s;
}

.gallery-item:hover {
    transform: scale(1.05);
    border-color: #c9a96b;
}

.gallery-item img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

/* Action Buttons */
.action-buttons {
    display: flex;
    gap: 15px;
    margin-top: 30px;
}

.action-btn {
    flex: 1;
    padding: 12px;
    border-radius: 8px;
    text-decoration: none;
    text-align: center;
    font-size: 0.95rem;
    font-weight: 600;
    transition: all 0.3s;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
}

.action-btn.primary {
    background: #c9a96b;
    color: white;
}

.action-btn.primary:hover {
    background: #b89456;
    transform: translateY(-2px);
}

.action-btn.secondary {
    background: #3498db;
    color: white;
}

.action-btn.secondary:hover {
    background: #2980b9;
    transform: translateY(-2px);
}

.action-btn.danger {
    background: #e74c3c;
    color: white;
}

.action-btn.danger:hover {
    background: #c0392b;
    transform: translateY(-2px);
}

/* Status Guide Card */
.status-guide-card {
    background: white;
    border-radius: 15px;
    padding: 25px;
    margin-top: 30px;
    box-shadow: 0 2px 15px rgba(0,0,0,0.05);
}

.status-guide-card h4 {
    color: #2c3e50;
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.status-guide-card h4 i {
    color: #c9a96b;
}

.status-guide-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 15px;
}

.guide-item {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 10px;
    background: #f8f9fa;
    border-radius: 8px;
}

.guide-badge {
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 0.8rem;
    font-weight: 600;
    white-space: nowrap;
}

.guide-item span:last-child {
    color: #7f8c8d;
    font-size: 0.9rem;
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

/* Responsive */
@media (max-width: 992px) {
    .details-grid {
        grid-template-columns: 1fr;
    }
    
    .timeline {
        flex-direction: column;
        gap: 20px;
    }
    
    .timeline::before {
        display: none;
    }
    
    .timeline-item {
        display: flex;
        align-items: center;
        text-align: left;
        gap: 15px;
    }
    
    .timeline-icon {
        margin: 0;
    }
}

@media (max-width: 768px) {
    .order-header {
        flex-direction: column;
        gap: 15px;
        text-align: center;
    }
    
    .header-right {
        width: 100%;
        flex-direction: column;
    }
    
    .btn-back, .btn-cancel {
        width: 100%;
        justify-content: center;
    }
    
    .info-row {
        flex-direction: column;
        gap: 5px;
    }
    
    .info-label {
        width: 100%;
    }
    
    .action-buttons {
        flex-direction: column;
    }
    
    .status-guide-grid {
        grid-template-columns: 1fr;
    }
}

@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}
</style>

<script>
// Lightbox functions
function openLightbox(imageSrc) {
    document.getElementById('lightbox').style.display = 'block';
    document.getElementById('lightbox-img').src = imageSrc;
}

function closeLightbox() {
    document.getElementById('lightbox').style.display = 'none';
}

// Close lightbox with escape key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeLightbox();
    }
});

// Auto-hide alerts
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