<?php
require_once 'includes/config.php';

$new_password = password_hash('admin123', PASSWORD_DEFAULT);

$query = "UPDATE users SET password = '$new_password' WHERE role = 'admin'";

if (mysqli_query($conn, $query)) {
    $affected = mysqli_affected_rows($conn);
    $_SESSION['success'] = "Password reset successfully for $affected admin(s)";
} else {
    $_SESSION['error'] = "Error resetting passwords: " . mysqli_error($conn);
}

header('Location: setup_admin_complete.php');
exit();
?>