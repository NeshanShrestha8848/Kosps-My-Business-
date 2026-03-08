<?php
require_once '../includes/config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

// Get admin email from session or settings
$admin_email = $_SESSION['admin_email'] ?? 'admin@omshreefurniture.com';

$subject = "Test Email from " . SITE_NAME;
$message = "This is a test email to confirm your SMTP settings are working correctly.\n\n";
$message .= "If you're reading this, your email configuration is working!\n\n";
$message .= "Regards,\n" . SITE_NAME . " Team";

$result = sendEmailNotification($admin_email, $subject, $message);

if ($result) {
    echo json_encode(['success' => true, 'message' => 'Test email sent successfully']);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to send test email']);
}
?>