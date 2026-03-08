<?php
require_once 'includes/config.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id > 0) {
    $new_password = password_hash('admin123', PASSWORD_DEFAULT);
    
    $query = "UPDATE users SET password = '$new_password' WHERE id = $id AND role = 'admin'";
    
    if (mysqli_query($conn, $query)) {
        $_SESSION['success'] = "Password reset successfully for admin ID: $id";
    } else {
        $_SESSION['error'] = "Error resetting password: " . mysqli_error($conn);
    }
}

header('Location: setup_admin_complete.php');
exit();
?>