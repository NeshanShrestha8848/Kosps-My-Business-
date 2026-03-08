<?php
require_once 'includes/config.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id > 0 && $id != 1) { // Prevent deleting main admin
    // Check if admin has any orders
    $check_query = "SELECT id FROM orders WHERE user_id = $id";
    $check_result = mysqli_query($conn, $check_query);
    
    if (mysqli_num_rows($check_result) > 0) {
        $_SESSION['error'] = "Cannot delete admin with existing orders.";
    } else {
        $query = "DELETE FROM users WHERE id = $id AND role = 'admin'";
        
        if (mysqli_query($conn, $query)) {
            $_SESSION['success'] = "Admin deleted successfully";
        } else {
            $_SESSION['error'] = "Error deleting admin: " . mysqli_error($conn);
        }
    }
}

header('Location: setup_admin_complete.php');
exit();
?>