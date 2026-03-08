<?php
require_once '../includes/config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

// Clear various caches
try {
    // Clear compiled template cache if using template engine
    $cache_dir = __DIR__ . '/../cache/';
    if (file_exists($cache_dir)) {
        $files = glob($cache_dir . '*');
        foreach($files as $file) {
            if(is_file($file)) {
                unlink($file);
            }
        }
    }
    
    // Clear session cache
    // You can add more cache clearing logic here
    
    echo json_encode(['success' => true, 'message' => 'Cache cleared successfully']);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error clearing cache: ' . $e->getMessage()]);
}
?>