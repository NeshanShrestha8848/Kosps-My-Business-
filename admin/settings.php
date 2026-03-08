<?php
require_once '../includes/config.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit();
}

$message = '';
$error = '';

// Check if settings table exists, create if not
$table_check = mysqli_query($conn, "SHOW TABLES LIKE 'settings'");
if (mysqli_num_rows($table_check) == 0) {
    // Create settings table with all necessary columns
    $create_table = "CREATE TABLE IF NOT EXISTS settings (
        id INT PRIMARY KEY DEFAULT 1,
        site_name VARCHAR(255) DEFAULT 'Kathmandu Om Shree',
        site_email VARCHAR(255),
        site_phone VARCHAR(50),
        site_address TEXT,
        site_logo VARCHAR(255) DEFAULT 'logo.png',
        site_favicon VARCHAR(255) DEFAULT 'favicon.ico',
        delivery_charge DECIMAL(10,2) DEFAULT 100.00,
        free_delivery_threshold DECIMAL(10,2) DEFAULT 0,
        currency VARCHAR(10) DEFAULT 'NPR',
        timezone VARCHAR(50) DEFAULT 'Asia/Kathmandu',
        date_format VARCHAR(20) DEFAULT 'Y-m-d',
        
        -- Payment settings
        cod_enabled TINYINT(1) DEFAULT 1,
        esewa_enabled TINYINT(1) DEFAULT 0,
        khalti_enabled TINYINT(1) DEFAULT 0,
        bank_enabled TINYINT(1) DEFAULT 0,
        esewa_merchant_id VARCHAR(100),
        khalti_merchant_id VARCHAR(100),
        bank_name VARCHAR(255),
        bank_account VARCHAR(100),
        bank_account_name VARCHAR(255),
        
        -- Shipping settings
        free_delivery_enabled TINYINT(1) DEFAULT 1,
        inside_valley_charge DECIMAL(10,2) DEFAULT 100.00,
        outside_valley_charge DECIMAL(10,2) DEFAULT 300.00,
        delivery_days_inside INT DEFAULT 3,
        delivery_days_outside INT DEFAULT 7,
        delivery_cutoff_time TIME DEFAULT '14:00:00',
        sunday_delivery TINYINT(1) DEFAULT 0,
        
        -- Email settings
        smtp_host VARCHAR(255),
        smtp_port INT DEFAULT 587,
        smtp_user VARCHAR(255),
        smtp_pass VARCHAR(255),
        smtp_encryption VARCHAR(10) DEFAULT 'tls',
        order_email_subject VARCHAR(255) DEFAULT 'Your Order Confirmation',
        order_email_template TEXT,
        
        -- Tax settings
        tax_enabled TINYINT(1) DEFAULT 0,
        tax_rate DECIMAL(5,2) DEFAULT 13.00,
        tax_name VARCHAR(50) DEFAULT 'VAT',
        tax_inclusive TINYINT(1) DEFAULT 0,
        tax_shipping TINYINT(1) DEFAULT 0,
        
        -- Social media
        facebook_url VARCHAR(255),
        instagram_url VARCHAR(255),
        twitter_url VARCHAR(255),
        youtube_url VARCHAR(255),
        linkedin_url VARCHAR(255),
        
        -- SEO settings
        meta_title VARCHAR(255),
        meta_description TEXT,
        meta_keywords TEXT,
        google_analytics TEXT,
        facebook_pixel TEXT,
        
        -- Maintenance mode
        maintenance_mode TINYINT(1) DEFAULT 0,
        maintenance_message TEXT,
        
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    
    mysqli_query($conn, $create_table);
    
    // Insert default settings
    $insert_default = "INSERT INTO settings (id, site_name) VALUES (1, 'Kathmandu Om Shree')";
    mysqli_query($conn, $insert_default);
}

// Handle general settings update
if (isset($_POST['update_general'])) {
    $site_name = sanitize($_POST['site_name']);
    $site_email = sanitize($_POST['site_email']);
    $site_phone = sanitize($_POST['site_phone']);
    $site_address = sanitize($_POST['site_address']);
    $delivery_charge = (float)$_POST['delivery_charge'];
    $free_delivery_threshold = (float)$_POST['free_delivery_threshold'];
    $currency = sanitize($_POST['currency']);
    $timezone = sanitize($_POST['timezone']);
    $date_format = sanitize($_POST['date_format']);
    
    $query = "UPDATE settings SET 
              site_name = '$site_name',
              site_email = '$site_email',
              site_phone = '$site_phone',
              site_address = '$site_address',
              delivery_charge = $delivery_charge,
              free_delivery_threshold = $free_delivery_threshold,
              currency = '$currency',
              timezone = '$timezone',
              date_format = '$date_format',
              updated_at = NOW()
              WHERE id = 1";
    
    if (mysqli_query($conn, $query)) {
        $message = "General settings updated successfully!";
    } else {
        $error = "Error updating settings: " . mysqli_error($conn);
    }
}

// Handle payment settings update
if (isset($_POST['update_payment'])) {
    $cod_enabled = isset($_POST['cod_enabled']) ? 1 : 0;
    $esewa_enabled = isset($_POST['esewa_enabled']) ? 1 : 0;
    $khalti_enabled = isset($_POST['khalti_enabled']) ? 1 : 0;
    $bank_enabled = isset($_POST['bank_enabled']) ? 1 : 0;
    $esewa_merchant_id = sanitize($_POST['esewa_merchant_id']);
    $khalti_merchant_id = sanitize($_POST['khalti_merchant_id']);
    $bank_name = sanitize($_POST['bank_name']);
    $bank_account = sanitize($_POST['bank_account']);
    $bank_account_name = sanitize($_POST['bank_account_name']);
    
    $query = "UPDATE settings SET 
              cod_enabled = $cod_enabled,
              esewa_enabled = $esewa_enabled,
              khalti_enabled = $khalti_enabled,
              bank_enabled = $bank_enabled,
              esewa_merchant_id = '$esewa_merchant_id',
              khalti_merchant_id = '$khalti_merchant_id',
              bank_name = '$bank_name',
              bank_account = '$bank_account',
              bank_account_name = '$bank_account_name',
              updated_at = NOW()
              WHERE id = 1";
    
    if (mysqli_query($conn, $query)) {
        $message = "Payment settings updated successfully!";
    } else {
        $error = "Error updating payment settings: " . mysqli_error($conn);
    }
}

// Handle shipping settings update
if (isset($_POST['update_shipping'])) {
    $free_delivery_enabled = isset($_POST['free_delivery_enabled']) ? 1 : 0;
    $inside_valley_charge = (float)$_POST['inside_valley_charge'];
    $outside_valley_charge = (float)$_POST['outside_valley_charge'];
    $delivery_days_inside = (int)$_POST['delivery_days_inside'];
    $delivery_days_outside = (int)$_POST['delivery_days_outside'];
    $delivery_cutoff_time = sanitize($_POST['delivery_cutoff_time']);
    $sunday_delivery = isset($_POST['sunday_delivery']) ? 1 : 0;
    
    $query = "UPDATE settings SET 
              free_delivery_enabled = $free_delivery_enabled,
              inside_valley_charge = $inside_valley_charge,
              outside_valley_charge = $outside_valley_charge,
              delivery_days_inside = $delivery_days_inside,
              delivery_days_outside = $delivery_days_outside,
              delivery_cutoff_time = '$delivery_cutoff_time',
              sunday_delivery = $sunday_delivery,
              updated_at = NOW()
              WHERE id = 1";
    
    if (mysqli_query($conn, $query)) {
        $message = "Shipping settings updated successfully!";
    } else {
        $error = "Error updating shipping settings: " . mysqli_error($conn);
    }
}

// Handle email settings update
if (isset($_POST['update_email'])) {
    $smtp_host = sanitize($_POST['smtp_host']);
    $smtp_port = (int)$_POST['smtp_port'];
    $smtp_user = sanitize($_POST['smtp_user']);
    $smtp_pass = sanitize($_POST['smtp_pass']);
    $smtp_encryption = sanitize($_POST['smtp_encryption']);
    $order_email_subject = sanitize($_POST['order_email_subject']);
    $order_email_template = sanitize($_POST['order_email_template']);
    
    $query = "UPDATE settings SET 
              smtp_host = '$smtp_host',
              smtp_port = $smtp_port,
              smtp_user = '$smtp_user',
              smtp_pass = '$smtp_pass',
              smtp_encryption = '$smtp_encryption',
              order_email_subject = '$order_email_subject',
              order_email_template = '$order_email_template',
              updated_at = NOW()
              WHERE id = 1";
    
    if (mysqli_query($conn, $query)) {
        $message = "Email settings updated successfully!";
    } else {
        $error = "Error updating email settings: " . mysqli_error($conn);
    }
}

// Handle tax settings update
if (isset($_POST['update_tax'])) {
    $tax_enabled = isset($_POST['tax_enabled']) ? 1 : 0;
    $tax_rate = (float)$_POST['tax_rate'];
    $tax_name = sanitize($_POST['tax_name']);
    $tax_inclusive = isset($_POST['tax_inclusive']) ? 1 : 0;
    $tax_shipping = isset($_POST['tax_shipping']) ? 1 : 0;
    
    $query = "UPDATE settings SET 
              tax_enabled = $tax_enabled,
              tax_rate = $tax_rate,
              tax_name = '$tax_name',
              tax_inclusive = $tax_inclusive,
              tax_shipping = $tax_shipping,
              updated_at = NOW()
              WHERE id = 1";
    
    if (mysqli_query($conn, $query)) {
        $message = "Tax settings updated successfully!";
    } else {
        $error = "Error updating tax settings: " . mysqli_error($conn);
    }
}

// Handle social media settings update
if (isset($_POST['update_social'])) {
    $facebook_url = sanitize($_POST['facebook_url']);
    $instagram_url = sanitize($_POST['instagram_url']);
    $twitter_url = sanitize($_POST['twitter_url']);
    $youtube_url = sanitize($_POST['youtube_url']);
    $linkedin_url = sanitize($_POST['linkedin_url']);
    
    $query = "UPDATE settings SET 
              facebook_url = '$facebook_url',
              instagram_url = '$instagram_url',
              twitter_url = '$twitter_url',
              youtube_url = '$youtube_url',
              linkedin_url = '$linkedin_url',
              updated_at = NOW()
              WHERE id = 1";
    
    if (mysqli_query($conn, $query)) {
        $message = "Social media settings updated successfully!";
    } else {
        $error = "Error updating social media settings: " . mysqli_error($conn);
    }
}

// Handle SEO settings update
if (isset($_POST['update_seo'])) {
    $meta_title = sanitize($_POST['meta_title']);
    $meta_description = sanitize($_POST['meta_description']);
    $meta_keywords = sanitize($_POST['meta_keywords']);
    $google_analytics = sanitize($_POST['google_analytics']);
    $facebook_pixel = sanitize($_POST['facebook_pixel']);
    
    $query = "UPDATE settings SET 
              meta_title = '$meta_title',
              meta_description = '$meta_description',
              meta_keywords = '$meta_keywords',
              google_analytics = '$google_analytics',
              facebook_pixel = '$facebook_pixel',
              updated_at = NOW()
              WHERE id = 1";
    
    if (mysqli_query($conn, $query)) {
        $message = "SEO settings updated successfully!";
    } else {
        $error = "Error updating SEO settings: " . mysqli_error($conn);
    }
}

// Handle maintenance mode update
if (isset($_POST['update_maintenance'])) {
    $maintenance_mode = isset($_POST['maintenance_mode']) ? 1 : 0;
    $maintenance_message = sanitize($_POST['maintenance_message']);
    
    $query = "UPDATE settings SET 
              maintenance_mode = $maintenance_mode,
              maintenance_message = '$maintenance_message',
              updated_at = NOW()
              WHERE id = 1";
    
    if (mysqli_query($conn, $query)) {
        $message = "Maintenance settings updated successfully!";
    } else {
        $error = "Error updating maintenance settings: " . mysqli_error($conn);
    }
}

// Handle logo upload
if (isset($_POST['upload_logo'])) {
    if (isset($_FILES['site_logo']) && $_FILES['site_logo']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'svg', 'webp'];
        $filename = $_FILES['site_logo']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        if (in_array($ext, $allowed)) {
            $new_filename = 'logo_' . time() . '.' . $ext;
            $upload_path = '../assets/images/' . $new_filename;
            
            // Create directory if not exists
            $upload_dir = '../assets/images/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            if (move_uploaded_file($_FILES['site_logo']['tmp_name'], $upload_path)) {
                // Delete old logo
                $old_logo_query = "SELECT site_logo FROM settings WHERE id = 1";
                $old_logo_result = mysqli_query($conn, $old_logo_query);
                $old_logo = mysqli_fetch_assoc($old_logo_result);
                
                if (!empty($old_logo['site_logo']) && $old_logo['site_logo'] != 'logo.png' && file_exists('../assets/images/' . $old_logo['site_logo'])) {
                    unlink('../assets/images/' . $old_logo['site_logo']);
                }
                
                $update_query = "UPDATE settings SET site_logo = '$new_filename' WHERE id = 1";
                if (mysqli_query($conn, $update_query)) {
                    $message = "Logo uploaded successfully!";
                } else {
                    $error = "Error updating logo in database";
                }
            } else {
                $error = "Failed to upload logo";
            }
        } else {
            $error = "Invalid file type. Only JPG, PNG, GIF, SVG, WEBP allowed";
        }
    }
}

// Handle favicon upload (NEW)
if (isset($_POST['upload_favicon'])) {
    if (isset($_FILES['site_favicon']) && $_FILES['site_favicon']['error'] == 0) {
        $allowed = ['ico', 'png', 'gif', 'jpg', 'jpeg'];
        $filename = $_FILES['site_favicon']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        if (in_array($ext, $allowed)) {
            $new_filename = 'favicon_' . time() . '.' . $ext;
            $upload_path = '../assets/images/' . $new_filename;
            
            // Create directory if not exists
            $upload_dir = '../assets/images/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            if (move_uploaded_file($_FILES['site_favicon']['tmp_name'], $upload_path)) {
                // Delete old favicon
                $old_favicon_query = "SELECT site_favicon FROM settings WHERE id = 1";
                $old_favicon_result = mysqli_query($conn, $old_favicon_query);
                $old_favicon = mysqli_fetch_assoc($old_favicon_result);
                
                if (!empty($old_favicon['site_favicon']) && $old_favicon['site_favicon'] != 'favicon.ico' && file_exists('../assets/images/' . $old_favicon['site_favicon'])) {
                    unlink('../assets/images/' . $old_favicon['site_favicon']);
                }
                
                $update_query = "UPDATE settings SET site_favicon = '$new_filename' WHERE id = 1";
                if (mysqli_query($conn, $update_query)) {
                    $message = "Favicon uploaded successfully!";
                } else {
                    $error = "Error updating favicon in database";
                }
            } else {
                $error = "Failed to upload favicon";
            }
        } else {
            $error = "Invalid file type. Only ICO, PNG, JPG allowed";
        }
    }
}

// Handle backup database
if (isset($_POST['backup_database'])) {
    // Set timeout to unlimited
    set_time_limit(0);
    
    // Get all tables
    $tables = [];
    $result = mysqli_query($conn, "SHOW TABLES");
    while ($row = mysqli_fetch_row($result)) {
        $tables[] = $row[0];
    }
    
    // Start building SQL dump
    $sql = "-- Database Backup for " . SITE_NAME . "\n";
    $sql .= "-- Generated: " . date('Y-m-d H:i:s') . "\n";
    $sql .= "-- --------------------------------------------------\n\n";
    
    // Loop through tables
    foreach ($tables as $table) {
        // Get create table syntax
        $result = mysqli_query($conn, "SHOW CREATE TABLE $table");
        $row = mysqli_fetch_row($result);
        $sql .= "\n-- Table structure for table `$table`\n";
        $sql .= "DROP TABLE IF EXISTS `$table`;\n";
        $sql .= $row[1] . ";\n\n";
        
        // Get table data
        $result = mysqli_query($conn, "SELECT * FROM $table");
        $num_fields = mysqli_num_fields($result);
        
        if (mysqli_num_rows($result) > 0) {
            $sql .= "-- Dumping data for table `$table`\n";
            
            while ($row = mysqli_fetch_row($result)) {
                $sql .= "INSERT INTO `$table` VALUES(";
                for ($j = 0; $j < $num_fields; $j++) {
                    $row[$j] = addslashes($row[$j]);
                    $row[$j] = str_replace("\n", "\\n", $row[$j]);
                    if (isset($row[$j])) {
                        $sql .= '"' . $row[$j] . '"';
                    } else {
                        $sql .= 'NULL';
                    }
                    if ($j < ($num_fields - 1)) {
                        $sql .= ',';
                    }
                }
                $sql .= ");\n";
            }
        }
        $sql .= "\n";
    }
    
    // Set headers for download
    $filename = 'backup_' . date('Y-m-d_H-i-s') . '.sql';
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Content-Length: ' . strlen($sql));
    
    echo $sql;
    exit();
}

// Handle clear cache
if (isset($_POST['clear_cache'])) {
    $cache_dir = __DIR__ . '/../cache/';
    $deleted = 0;
    
    if (file_exists($cache_dir)) {
        $files = glob($cache_dir . '*');
        foreach($files as $file) {
            if(is_file($file)) {
                if(unlink($file)) {
                    $deleted++;
                }
            }
        }
    }
    
    // Also clear compiled templates if using any
    $message = "Cache cleared! $deleted files removed.";
}

// Get current settings
$settings_query = "SELECT * FROM settings WHERE id = 1";
$settings_result = mysqli_query($conn, $settings_query);
$settings = mysqli_fetch_assoc($settings_result);

// Get system info
$system_info = [
    'php_version' => phpversion(),
    'mysql_version' => mysqli_get_server_info($conn),
    'server_software' => $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown',
    'max_upload_size' => ini_get('upload_max_filesize'),
    'max_execution_time' => ini_get('max_execution_time') . ' seconds',
    'memory_limit' => ini_get('memory_limit'),
    'server_time' => date('Y-m-d H:i:s'),
    'server_timezone' => date_default_timezone_get()
];

// Get database stats
$db_stats = [
    'products' => mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM products"))['count'] ?? 0,
    'orders' => mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM orders"))['count'] ?? 0,
    'users' => mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM users WHERE role='user'"))['count'] ?? 0,
    'categories' => mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM categories"))['count'] ?? 0,
    'coupons' => mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM coupons"))['count'] ?? 0
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - Admin Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="icon" type="image/x-icon" href="../assets/images/<?php echo $settings['site_favicon'] ?? 'favicon.ico'; ?>">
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

        .btn-warning {
            background: #f39c12;
            color: white;
        }

        .btn-warning:hover {
            background: #e67e22;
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

        /* Settings Dashboard */
        .settings-dashboard {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 25px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            border: 1px solid rgba(201, 169, 107, 0.1);
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            background: rgba(201, 169, 107, 0.1);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
            color: #c9a96b;
        }

        .stat-info h3 {
            font-size: 0.9rem;
            color: #7f8c8d;
            margin-bottom: 5px;
        }

        .stat-info p {
            font-size: 1.5rem;
            font-weight: 700;
            color: #2c3e50;
        }

        /* Settings Tabs */
        .settings-tabs {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 2px 15px rgba(0,0,0,0.05);
        }

        .tab-headers {
            display: flex;
            flex-wrap: wrap;
            background: #f8f9fa;
            border-bottom: 2px solid #ecf0f1;
            overflow-x: auto;
        }

        .tab-btn {
            padding: 15px 25px;
            background: none;
            border: none;
            cursor: pointer;
            font-size: 0.95rem;
            font-weight: 600;
            color: #7f8c8d;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 8px;
            white-space: nowrap;
        }

        .tab-btn:hover {
            color: #c9a96b;
            background: #f8f4ed;
        }

        .tab-btn.active {
            color: #c9a96b;
            border-bottom: 3px solid #c9a96b;
        }

        .tab-content {
            padding: 30px;
        }

        .tab-pane {
            display: none;
        }

        .tab-pane.active {
            display: block;
            animation: fadeIn 0.5s ease;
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

        /* Form Styles */
        .settings-form {
            max-width: 1000px;
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group.full-width {
            grid-column: span 2;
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

        .form-group.checkbox {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .form-group.checkbox input {
            width: auto;
        }

        .form-group.checkbox label {
            margin-bottom: 0;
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

        .btn-reset {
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

        .btn-reset:hover {
            background: #c0392b;
        }

        /* Image Upload */
        .upload-section {
            display: flex;
            align-items: center;
            gap: 30px;
            margin-bottom: 30px;
            padding: 25px;
            background: #f8f9fa;
            border-radius: 12px;
            flex-wrap: wrap;
        }

        .preview-box {
            text-align: center;
            min-width: 150px;
        }

        .preview-box h4 {
            color: #2c3e50;
            margin-bottom: 15px;
            font-size: 0.95rem;
        }

        .logo-preview {
            padding: 15px;
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .logo-preview img {
            max-width: 200px;
            max-height: 80px;
            object-fit: contain;
        }

        .favicon-preview {
            width: 64px;
            height: 64px;
            margin: 0 auto;
            background: white;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .favicon-preview img {
            max-width: 48px;
            max-height: 48px;
        }

        .upload-area {
            border: 2px dashed #c9a96b;
            padding: 20px 30px;
            border-radius: 8px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
            flex: 1;
        }

        .upload-area:hover {
            background: #f8f4ed;
            border-color: #b89456;
        }

        .upload-area i {
            font-size: 2rem;
            color: #c9a96b;
            margin-bottom: 10px;
        }

        .upload-area p {
            color: #2c3e50;
            font-weight: 600;
        }

        .upload-area small {
            color: #7f8c8d;
        }

        /* Payment Options */
        .payment-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin: 20px 0;
        }

        .payment-card {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            border: 2px solid transparent;
            transition: all 0.3s;
        }

        .payment-card.enabled {
            border-color: #27ae60;
            background: #f0f9f0;
        }

        .payment-card h4 {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 15px;
        }

        .payment-card h4 i {
            font-size: 1.5rem;
            color: #c9a96b;
        }

        .payment-status {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            margin-top: 10px;
        }

        .status-enabled {
            background: #d4edda;
            color: #155724;
        }

        .status-disabled {
            background: #f8d7da;
            color: #721c24;
        }

        /* Quick Actions */
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-top: 30px;
        }

        .action-btn {
            padding: 20px;
            background: white;
            border-radius: 10px;
            text-align: center;
            text-decoration: none;
            color: #2c3e50;
            transition: all 0.3s;
            border: 1px solid #ecf0f1;
        }

        .action-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            border-color: #c9a96b;
        }

        .action-btn i {
            font-size: 2rem;
            color: #c9a96b;
            margin-bottom: 10px;
        }

        .action-btn span {
            display: block;
            font-weight: 600;
        }

        .action-btn small {
            color: #7f8c8d;
            font-size: 0.85rem;
        }

        /* System Info */
        .system-info {
            background: #f8f9fa;
            padding: 25px;
            border-radius: 12px;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 15px;
            margin-top: 20px;
        }

        .info-item {
            display: flex;
            justify-content: space-between;
            padding: 12px;
            background: white;
            border-radius: 8px;
            border: 1px solid #ecf0f1;
        }

        .info-label {
            font-weight: 600;
            color: #2c3e50;
        }

        .info-value {
            color: #7f8c8d;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin: 20px 0;
        }

        .stat-box {
            background: white;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
        }

        .stat-box .stat-value {
            font-size: 2rem;
            font-weight: 700;
            color: #c9a96b;
        }

        .stat-box .stat-label {
            color: #7f8c8d;
            font-size: 0.9rem;
            margin-top: 5px;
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
            
            .form-group.full-width {
                grid-column: span 1;
            }
            
            .tab-headers {
                flex-wrap: nowrap;
            }
            
            .upload-section {
                flex-direction: column;
                text-align: center;
            }
            
            .payment-grid {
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
                <li><a href="categories.php"><i class="fas fa-tags"></i> Categories</a></li>
                <li><a href="coupons.php"><i class="fas fa-ticket-alt"></i> Coupons</a></li>
                <li><a href="offers.php"><i class="fas fa-gift"></i> Offers</a></li>
                <li><a href="manage_users.php"><i class="fas fa-users"></i> Manage Users</a></li>
                <li><a href="reports.php"><i class="fas fa-chart-bar"></i> Reports</a></li>
                <li><a href="settings.php" class="active"><i class="fas fa-cog"></i> Settings</a></li>
                <li><a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </nav>
        
        <main class="admin-content">
            <header class="admin-header">
                <h2><i class="fas fa-cog"></i> System Settings</h2>
                <div class="header-actions">
                    <button class="btn btn-secondary" onclick="window.location.href='?refresh=1'">
                        <i class="fas fa-sync-alt"></i> Refresh
                    </button>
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
            
            <!-- Settings Dashboard Stats -->
            <div class="settings-dashboard">
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-box"></i></div>
                    <div class="stat-info">
                        <h3>Products</h3>
                        <p><?php echo $db_stats['products']; ?></p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-shopping-cart"></i></div>
                    <div class="stat-info">
                        <h3>Orders</h3>
                        <p><?php echo $db_stats['orders']; ?></p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-users"></i></div>
                    <div class="stat-info">
                        <h3>Users</h3>
                        <p><?php echo $db_stats['users']; ?></p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-tags"></i></div>
                    <div class="stat-info">
                        <h3>Categories</h3>
                        <p><?php echo $db_stats['categories']; ?></p>
                    </div>
                </div>
            </div>
            
            <!-- Settings Tabs -->
            <div class="settings-tabs">
                <div class="tab-headers">
                    <button class="tab-btn active" onclick="openTab(event, 'branding')">
                        <i class="fas fa-paint-brush"></i> Branding
                    </button>
                    <button class="tab-btn" onclick="openTab(event, 'general')">
                        <i class="fas fa-globe"></i> General
                    </button>
                    <button class="tab-btn" onclick="openTab(event, 'payment')">
                        <i class="fas fa-credit-card"></i> Payment
                    </button>
                    <button class="tab-btn" onclick="openTab(event, 'shipping')">
                        <i class="fas fa-truck"></i> Shipping
                    </button>
                    <button class="tab-btn" onclick="openTab(event, 'email')">
                        <i class="fas fa-envelope"></i> Email
                    </button>
                    <button class="tab-btn" onclick="openTab(event, 'tax')">
                        <i class="fas fa-percent"></i> Tax
                    </button>
                    <button class="tab-btn" onclick="openTab(event, 'social')">
                        <i class="fas fa-share-alt"></i> Social
                    </button>
                    <button class="tab-btn" onclick="openTab(event, 'seo')">
                        <i class="fas fa-search"></i> SEO
                    </button>
                    <button class="tab-btn" onclick="openTab(event, 'maintenance')">
                        <i class="fas fa-tools"></i> Maintenance
                    </button>
                    <button class="tab-btn" onclick="openTab(event, 'system')">
                        <i class="fas fa-server"></i> System
                    </button>
                </div>
                
                <div class="tab-content">
                    <!-- Branding Tab (NEW) -->
                    <div id="branding" class="tab-pane active">
                        <h3 style="margin-bottom: 20px;"><i class="fas fa-paint-brush"></i> Branding Settings</h3>
                        
                        <!-- Logo Upload -->
                        <div class="upload-section">
                            <div class="preview-box">
                                <h4>Current Logo</h4>
                                <div class="logo-preview">
                                    <img src="../assets/images/<?php echo $settings['site_logo'] ?: 'logo.png'; ?>" 
                                         alt="Site Logo" id="logoPreview">
                                </div>
                            </div>
                            <form method="POST" enctype="multipart/form-data" class="upload-area">
                                <i class="fas fa-cloud-upload-alt"></i>
                                <p>Click to upload new logo</p>
                                <small>Recommended size: 200x60px (JPG, PNG, SVG)</small>
                                <input type="file" id="logoUpload" name="site_logo" accept="image/*" style="display: none;" onchange="this.form.submit()">
                                <input type="hidden" name="upload_logo" value="1">
                            </form>
                        </div>
                        
                        <!-- Favicon Upload -->
                        <div class="upload-section">
                            <div class="preview-box">
                                <h4>Current Favicon</h4>
                                <div class="favicon-preview">
                                    <img src="../assets/images/<?php echo $settings['site_favicon'] ?: 'favicon.ico'; ?>" 
                                         alt="Favicon" id="faviconPreview">
                                </div>
                                <small style="display: block; margin-top: 10px;">Shown in browser tab</small>
                            </div>
                            <form method="POST" enctype="multipart/form-data" class="upload-area">
                                <i class="fas fa-cloud-upload-alt"></i>
                                <p>Click to upload new favicon</p>
                                <small>ICO, PNG (32x32px or 16x16px)</small>
                                <input type="file" id="faviconUpload" name="site_favicon" accept=".ico,image/png,image/x-icon" style="display: none;" onchange="this.form.submit()">
                                <input type="hidden" name="upload_favicon" value="1">
                            </form>
                        </div>
                        
                        <!-- Brand Colors -->
                        <div class="form-grid" style="margin-top: 30px;">
                            <div class="form-group">
                                <label><i class="fas fa-palette"></i> Primary Color</label>
                                <input type="color" name="primary_color" value="#c9a96b" disabled>
                                <small>Primary brand color (gold)</small>
                            </div>
                            <div class="form-group">
                                <label><i class="fas fa-palette"></i> Secondary Color</label>
                                <input type="color" name="secondary_color" value="#3498db" disabled>
                                <small>Secondary accent color</small>
                            </div>
                        </div>
                    </div>
                    
                    <!-- General Settings Tab -->
                    <div id="general" class="tab-pane">
                        <h3 style="margin-bottom: 20px;"><i class="fas fa-globe"></i> General Settings</h3>
                        
                        <form method="POST" class="settings-form">
                            <div class="form-grid">
                                <div class="form-group full-width">
                                    <label><i class="fas fa-store"></i> Site Name</label>
                                    <input type="text" name="site_name" value="<?php echo htmlspecialchars($settings['site_name']); ?>" required>
                                </div>
                                
                                <div class="form-group">
                                    <label><i class="fas fa-envelope"></i> Site Email</label>
                                    <input type="email" name="site_email" value="<?php echo htmlspecialchars($settings['site_email']); ?>">
                                </div>
                                
                                <div class="form-group">
                                    <label><i class="fas fa-phone"></i> Site Phone</label>
                                    <input type="text" name="site_phone" value="<?php echo htmlspecialchars($settings['site_phone']); ?>">
                                </div>
                                
                                <div class="form-group full-width">
                                    <label><i class="fas fa-map-marker-alt"></i> Site Address</label>
                                    <textarea name="site_address" rows="2"><?php echo htmlspecialchars($settings['site_address']); ?></textarea>
                                </div>
                                
                                <div class="form-group">
                                    <label><i class="fas fa-truck"></i> Delivery Charge</label>
                                    <input type="number" name="delivery_charge" step="0.01" value="<?php echo $settings['delivery_charge'] ?: 100; ?>">
                                </div>
                                
                                <div class="form-group">
                                    <label><i class="fas fa-gift"></i> Free Delivery Threshold</label>
                                    <input type="number" name="free_delivery_threshold" step="0.01" value="<?php echo $settings['free_delivery_threshold'] ?: 0; ?>">
                                </div>
                                
                                <div class="form-group">
                                    <label><i class="fas fa-money-bill"></i> Currency</label>
                                    <select name="currency">
                                        <option value="NPR" <?php echo ($settings['currency'] == 'NPR') ? 'selected' : ''; ?>>NPR - Nepalese Rupee</option>
                                        <option value="USD" <?php echo ($settings['currency'] == 'USD') ? 'selected' : ''; ?>>USD - US Dollar</option>
                                        <option value="INR" <?php echo ($settings['currency'] == 'INR') ? 'selected' : ''; ?>>INR - Indian Rupee</option>
                                    </select>
                                </div>
                                
                                <div class="form-group">
                                    <label><i class="fas fa-clock"></i> Timezone</label>
                                    <select name="timezone">
                                        <option value="Asia/Kathmandu" <?php echo ($settings['timezone'] == 'Asia/Kathmandu') ? 'selected' : ''; ?>>Asia/Kathmandu (UTC+5:45)</option>
                                        <option value="Asia/Kolkata" <?php echo ($settings['timezone'] == 'Asia/Kolkata') ? 'selected' : ''; ?>>Asia/Kolkata (UTC+5:30)</option>
                                        <option value="UTC" <?php echo ($settings['timezone'] == 'UTC') ? 'selected' : ''; ?>>UTC</option>
                                    </select>
                                </div>
                                
                                <div class="form-group">
                                    <label><i class="fas fa-calendar"></i> Date Format</label>
                                    <select name="date_format">
                                        <option value="Y-m-d" <?php echo ($settings['date_format'] == 'Y-m-d') ? 'selected' : ''; ?>>YYYY-MM-DD</option>
                                        <option value="d/m/Y" <?php echo ($settings['date_format'] == 'd/m/Y') ? 'selected' : ''; ?>>DD/MM/YYYY</option>
                                        <option value="m/d/Y" <?php echo ($settings['date_format'] == 'm/d/Y') ? 'selected' : ''; ?>>MM/DD/YYYY</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="form-actions">
                                <button type="submit" name="update_general" class="btn-save">
                                    <i class="fas fa-save"></i> Save General Settings
                                </button>
                            </div>
                        </form>
                    </div>
                    
                    <!-- Payment Settings Tab -->
                    <div id="payment" class="tab-pane">
                        <h3 style="margin-bottom: 20px;"><i class="fas fa-credit-card"></i> Payment Settings</h3>
                        
                        <!-- Payment Methods Overview -->
                        <div class="payment-grid">
                            <div class="payment-card <?php echo $settings['cod_enabled'] ? 'enabled' : ''; ?>">
                                <h4><i class="fas fa-money-bill-wave"></i> Cash on Delivery</h4>
                                <p>Customers pay when they receive the order</p>
                                <span class="payment-status <?php echo $settings['cod_enabled'] ? 'status-enabled' : 'status-disabled'; ?>">
                                    <?php echo $settings['cod_enabled'] ? '✓ Enabled' : '✗ Disabled'; ?>
                                </span>
                            </div>
                            
                            <div class="payment-card <?php echo $settings['esewa_enabled'] ? 'enabled' : ''; ?>">
                                <h4><i class="fas fa-mobile-alt"></i> eSewa</h4>
                                <p>Nepal's leading digital wallet</p>
                                <span class="payment-status <?php echo $settings['esewa_enabled'] ? 'status-enabled' : 'status-disabled'; ?>">
                                    <?php echo $settings['esewa_enabled'] ? '✓ Enabled' : '✗ Disabled'; ?>
                                </span>
                            </div>
                            
                            <div class="payment-card <?php echo $settings['khalti_enabled'] ? 'enabled' : ''; ?>">
                                <h4><i class="fas fa-mobile-alt"></i> Khalti</h4>
                                <p>Digital wallet and payment gateway</p>
                                <span class="payment-status <?php echo $settings['khalti_enabled'] ? 'status-enabled' : 'status-disabled'; ?>">
                                    <?php echo $settings['khalti_enabled'] ? '✓ Enabled' : '✗ Disabled'; ?>
                                </span>
                            </div>
                            
                            <div class="payment-card <?php echo $settings['bank_enabled'] ? 'enabled' : ''; ?>">
                                <h4><i class="fas fa-university"></i> Bank Transfer</h4>
                                <p>Direct bank transfer</p>
                                <span class="payment-status <?php echo $settings['bank_enabled'] ? 'status-enabled' : 'status-disabled'; ?>">
                                    <?php echo $settings['bank_enabled'] ? '✓ Enabled' : '✗ Disabled'; ?>
                                </span>
                            </div>
                        </div>
                        
                        <form method="POST" class="settings-form">
                            <div class="form-grid">
                                <div class="form-group full-width checkbox">
                                    <input type="checkbox" name="cod_enabled" id="cod_enabled" value="1" <?php echo $settings['cod_enabled'] ? 'checked' : ''; ?>>
                                    <label for="cod_enabled">Enable Cash on Delivery</label>
                                </div>
                                
                                <div class="form-group full-width checkbox">
                                    <input type="checkbox" name="esewa_enabled" id="esewa_enabled" value="1" <?php echo $settings['esewa_enabled'] ? 'checked' : ''; ?>>
                                    <label for="esewa_enabled">Enable eSewa Payment</label>
                                </div>
                                
                                <div class="form-group">
                                    <label>eSewa Merchant ID</label>
                                    <input type="text" name="esewa_merchant_id" value="<?php echo htmlspecialchars($settings['esewa_merchant_id']); ?>" placeholder="eSewa Merchant Code">
                                </div>
                                
                                <div class="form-group full-width checkbox">
                                    <input type="checkbox" name="khalti_enabled" id="khalti_enabled" value="1" <?php echo $settings['khalti_enabled'] ? 'checked' : ''; ?>>
                                    <label for="khalti_enabled">Enable Khalti Payment</label>
                                </div>
                                
                                <div class="form-group">
                                    <label>Khalti Merchant ID</label>
                                    <input type="text" name="khalti_merchant_id" value="<?php echo htmlspecialchars($settings['khalti_merchant_id']); ?>" placeholder="Khalti Merchant ID">
                                </div>
                                
                                <div class="form-group full-width checkbox">
                                    <input type="checkbox" name="bank_enabled" id="bank_enabled" value="1" <?php echo $settings['bank_enabled'] ? 'checked' : ''; ?>>
                                    <label for="bank_enabled">Enable Bank Transfer</label>
                                </div>
                                
                                <div class="form-group">
                                    <label>Bank Name</label>
                                    <input type="text" name="bank_name" value="<?php echo htmlspecialchars($settings['bank_name']); ?>" placeholder="e.g., Nabil Bank">
                                </div>
                                
                                <div class="form-group">
                                    <label>Bank Account Number</label>
                                    <input type="text" name="bank_account" value="<?php echo htmlspecialchars($settings['bank_account']); ?>" placeholder="Account Number">
                                </div>
                                
                                <div class="form-group full-width">
                                    <label>Account Holder Name</label>
                                    <input type="text" name="bank_account_name" value="<?php echo htmlspecialchars($settings['bank_account_name']); ?>" placeholder="Name on Account">
                                </div>
                            </div>
                            
                            <div class="form-actions">
                                <button type="submit" name="update_payment" class="btn-save">
                                    <i class="fas fa-save"></i> Save Payment Settings
                                </button>
                            </div>
                        </form>
                    </div>
                    
                    <!-- Shipping Settings Tab -->
                    <div id="shipping" class="tab-pane">
                        <h3 style="margin-bottom: 20px;"><i class="fas fa-truck"></i> Shipping Settings</h3>
                        
                        <form method="POST" class="settings-form">
                            <div class="form-grid">
                                <div class="form-group full-width checkbox">
                                    <input type="checkbox" name="free_delivery_enabled" id="free_delivery_enabled" value="1" <?php echo $settings['free_delivery_enabled'] ? 'checked' : ''; ?>>
                                    <label for="free_delivery_enabled">Enable Free Delivery</label>
                                </div>
                                
                                <div class="form-group">
                                    <label>Inside Valley Delivery Charge</label>
                                    <input type="number" name="inside_valley_charge" step="0.01" value="<?php echo $settings['inside_valley_charge'] ?: 100; ?>">
                                </div>
                                
                                <div class="form-group">
                                    <label>Outside Valley Delivery Charge</label>
                                    <input type="number" name="outside_valley_charge" step="0.01" value="<?php echo $settings['outside_valley_charge'] ?: 300; ?>">
                                </div>
                                
                                <div class="form-group">
                                    <label>Delivery Days (Inside Valley)</label>
                                    <input type="number" name="delivery_days_inside" min="1" value="<?php echo $settings['delivery_days_inside'] ?: 3; ?>">
                                </div>
                                
                                <div class="form-group">
                                    <label>Delivery Days (Outside Valley)</label>
                                    <input type="number" name="delivery_days_outside" min="1" value="<?php echo $settings['delivery_days_outside'] ?: 7; ?>">
                                </div>
                                
                                <div class="form-group">
                                    <label>Order Cutoff Time</label>
                                    <input type="time" name="delivery_cutoff_time" value="<?php echo $settings['delivery_cutoff_time'] ?: '14:00'; ?>">
                                    <small>Orders after this time are processed next day</small>
                                </div>
                                
                                <div class="form-group full-width checkbox">
                                    <input type="checkbox" name="sunday_delivery" id="sunday_delivery" value="1" <?php echo $settings['sunday_delivery'] ? 'checked' : ''; ?>>
                                    <label for="sunday_delivery">Enable Sunday Delivery</label>
                                </div>
                            </div>
                            
                            <div class="form-actions">
                                <button type="submit" name="update_shipping" class="btn-save">
                                    <i class="fas fa-save"></i> Save Shipping Settings
                                </button>
                            </div>
                        </form>
                    </div>
                    
                    <!-- Email Settings Tab -->
                    <div id="email" class="tab-pane">
                        <h3 style="margin-bottom: 20px;"><i class="fas fa-envelope"></i> Email Settings</h3>
                        
                        <form method="POST" class="settings-form">
                            <div class="form-grid">
                                <div class="form-group">
                                    <label>SMTP Host</label>
                                    <input type="text" name="smtp_host" value="<?php echo htmlspecialchars($settings['smtp_host']); ?>" placeholder="smtp.gmail.com">
                                </div>
                                
                                <div class="form-group">
                                    <label>SMTP Port</label>
                                    <input type="number" name="smtp_port" value="<?php echo $settings['smtp_port'] ?: 587; ?>">
                                </div>
                                
                                <div class="form-group">
                                    <label>SMTP Username</label>
                                    <input type="text" name="smtp_user" value="<?php echo htmlspecialchars($settings['smtp_user']); ?>" placeholder="your-email@gmail.com">
                                </div>
                                
                                <div class="form-group">
                                    <label>SMTP Password</label>
                                    <input type="password" name="smtp_pass" value="<?php echo htmlspecialchars($settings['smtp_pass']); ?>" placeholder="App Password">
                                </div>
                                
                                <div class="form-group">
                                    <label>SMTP Encryption</label>
                                    <select name="smtp_encryption">
                                        <option value="tls" <?php echo ($settings['smtp_encryption'] == 'tls') ? 'selected' : ''; ?>>TLS</option>
                                        <option value="ssl" <?php echo ($settings['smtp_encryption'] == 'ssl') ? 'selected' : ''; ?>>SSL</option>
                                        <option value="none" <?php echo ($settings['smtp_encryption'] == 'none') ? 'selected' : ''; ?>>None</option>
                                    </select>
                                </div>
                                
                                <div class="form-group full-width">
                                    <label>Order Confirmation Email Subject</label>
                                    <input type="text" name="order_email_subject" value="<?php echo htmlspecialchars($settings['order_email_subject'] ?: 'Your Order Confirmation'); ?>">
                                </div>
                                
                                <div class="form-group full-width">
                                    <label>Order Email Template</label>
                                    <textarea name="order_email_template" rows="5"><?php echo htmlspecialchars($settings['order_email_template']); ?></textarea>
                                    <small>Available variables: {order_number}, {customer_name}, {total_amount}, {items}</small>
                                </div>
                            </div>
                            
                            <div class="form-actions">
                                <button type="submit" name="update_email" class="btn-save">
                                    <i class="fas fa-save"></i> Save Email Settings
                                </button>
                                <button type="button" class="btn btn-secondary" onclick="testEmailSettings()">
                                    <i class="fas fa-paper-plane"></i> Test Email
                                </button>
                            </div>
                        </form>
                    </div>
                    
                    <!-- Tax Settings Tab -->
                    <div id="tax" class="tab-pane">
                        <h3 style="margin-bottom: 20px;"><i class="fas fa-percent"></i> Tax Settings</h3>
                        
                        <form method="POST" class="settings-form">
                            <div class="form-grid">
                                <div class="form-group full-width checkbox">
                                    <input type="checkbox" name="tax_enabled" id="tax_enabled" value="1" <?php echo $settings['tax_enabled'] ? 'checked' : ''; ?>>
                                    <label for="tax_enabled">Enable Tax</label>
                                </div>
                                
                                <div class="form-group">
                                    <label>Tax Rate (%)</label>
                                    <input type="number" name="tax_rate" step="0.01" min="0" max="100" value="<?php echo $settings['tax_rate'] ?: 13; ?>">
                                </div>
                                
                                <div class="form-group">
                                    <label>Tax Name</label>
                                    <input type="text" name="tax_name" value="<?php echo htmlspecialchars($settings['tax_name'] ?: 'VAT'); ?>">
                                </div>
                                
                                <div class="form-group full-width checkbox">
                                    <input type="checkbox" name="tax_inclusive" id="tax_inclusive" value="1" <?php echo $settings['tax_inclusive'] ? 'checked' : ''; ?>>
                                    <label for="tax_inclusive">Prices include tax</label>
                                </div>
                                
                                <div class="form-group full-width checkbox">
                                    <input type="checkbox" name="tax_shipping" id="tax_shipping" value="1" <?php echo $settings['tax_shipping'] ? 'checked' : ''; ?>>
                                    <label for="tax_shipping">Apply tax to shipping</label>
                                </div>
                            </div>
                            
                            <div class="form-actions">
                                <button type="submit" name="update_tax" class="btn-save">
                                    <i class="fas fa-save"></i> Save Tax Settings
                                </button>
                            </div>
                        </form>
                    </div>
                    
                    <!-- Social Media Tab -->
                    <div id="social" class="tab-pane">
                        <h3 style="margin-bottom: 20px;"><i class="fas fa-share-alt"></i> Social Media Links</h3>
                        
                        <form method="POST" class="settings-form">
                            <div class="form-grid">
                                <div class="form-group">
                                    <label><i class="fab fa-facebook"></i> Facebook URL</label>
                                    <input type="url" name="facebook_url" value="<?php echo htmlspecialchars($settings['facebook_url']); ?>" placeholder="https://facebook.com/yourpage">
                                </div>
                                
                                <div class="form-group">
                                    <label><i class="fab fa-instagram"></i> Instagram URL</label>
                                    <input type="url" name="instagram_url" value="<?php echo htmlspecialchars($settings['instagram_url']); ?>" placeholder="https://instagram.com/yourpage">
                                </div>
                                
                                <div class="form-group">
                                    <label><i class="fab fa-twitter"></i> Twitter URL</label>
                                    <input type="url" name="twitter_url" value="<?php echo htmlspecialchars($settings['twitter_url']); ?>" placeholder="https://twitter.com/yourpage">
                                </div>
                                
                                <div class="form-group">
                                    <label><i class="fab fa-youtube"></i> YouTube URL</label>
                                    <input type="url" name="youtube_url" value="<?php echo htmlspecialchars($settings['youtube_url']); ?>" placeholder="https://youtube.com/yourchannel">
                                </div>
                                
                                <div class="form-group">
                                    <label><i class="fab fa-linkedin"></i> LinkedIn URL</label>
                                    <input type="url" name="linkedin_url" value="<?php echo htmlspecialchars($settings['linkedin_url']); ?>" placeholder="https://linkedin.com/company/yourcompany">
                                </div>
                            </div>
                            
                            <div class="form-actions">
                                <button type="submit" name="update_social" class="btn-save">
                                    <i class="fas fa-save"></i> Save Social Links
                                </button>
                            </div>
                        </form>
                    </div>
                    
                    <!-- SEO Settings Tab -->
                    <div id="seo" class="tab-pane">
                        <h3 style="margin-bottom: 20px;"><i class="fas fa-search"></i> SEO Settings</h3>
                        
                        <form method="POST" class="settings-form">
                            <div class="form-grid">
                                <div class="form-group full-width">
                                    <label>Meta Title</label>
                                    <input type="text" name="meta_title" value="<?php echo htmlspecialchars($settings['meta_title']); ?>" placeholder="Your Site Title - Best Furniture in Nepal">
                                </div>
                                
                                <div class="form-group full-width">
                                    <label>Meta Description</label>
                                    <textarea name="meta_description" rows="3"><?php echo htmlspecialchars($settings['meta_description']); ?></textarea>
                                </div>
                                
                                <div class="form-group full-width">
                                    <label>Meta Keywords</label>
                                    <input type="text" name="meta_keywords" value="<?php echo htmlspecialchars($settings['meta_keywords']); ?>" placeholder="furniture, home decor, nepal, kathmandu">
                                </div>
                                
                                <div class="form-group full-width">
                                    <label>Google Analytics Code</label>
                                    <textarea name="google_analytics" rows="3"><?php echo htmlspecialchars($settings['google_analytics']); ?></textarea>
                                </div>
                                
                                <div class="form-group full-width">
                                    <label>Facebook Pixel Code</label>
                                    <textarea name="facebook_pixel" rows="3"><?php echo htmlspecialchars($settings['facebook_pixel']); ?></textarea>
                                </div>
                            </div>
                            
                            <div class="form-actions">
                                <button type="submit" name="update_seo" class="btn-save">
                                    <i class="fas fa-save"></i> Save SEO Settings
                                </button>
                            </div>
                        </form>
                    </div>
                    
                    <!-- Maintenance Tab (NEW) -->
                    <div id="maintenance" class="tab-pane">
                        <h3 style="margin-bottom: 20px;"><i class="fas fa-tools"></i> Maintenance Mode</h3>
                        
                        <form method="POST" class="settings-form">
                            <div class="form-grid">
                                <div class="form-group full-width checkbox">
                                    <input type="checkbox" name="maintenance_mode" id="maintenance_mode" value="1" <?php echo $settings['maintenance_mode'] ? 'checked' : ''; ?>>
                                    <label for="maintenance_mode">Enable Maintenance Mode</label>
                                </div>
                                
                                <div class="form-group full-width">
                                    <label>Maintenance Message</label>
                                    <textarea name="maintenance_message" rows="3" placeholder="We are currently performing maintenance. Please check back soon."><?php echo htmlspecialchars($settings['maintenance_message']); ?></textarea>
                                </div>
                            </div>
                            
                            <div class="form-actions">
                                <button type="submit" name="update_maintenance" class="btn-save">
                                    <i class="fas fa-save"></i> Save Maintenance Settings
                                </button>
                            </div>
                        </form>
                    </div>
                    
                    <!-- System Info Tab -->
                    <div id="system" class="tab-pane">
                        <h3 style="margin-bottom: 20px;"><i class="fas fa-server"></i> System Information</h3>
                        
                        <div class="system-info">
                            <h4>Database Statistics</h4>
                            <div class="stats-grid">
                                <div class="stat-box">
                                    <div class="stat-value"><?php echo $db_stats['products']; ?></div>
                                    <div class="stat-label">Products</div>
                                </div>
                                <div class="stat-box">
                                    <div class="stat-value"><?php echo $db_stats['orders']; ?></div>
                                    <div class="stat-label">Orders</div>
                                </div>
                                <div class="stat-box">
                                    <div class="stat-value"><?php echo $db_stats['users']; ?></div>
                                    <div class="stat-label">Users</div>
                                </div>
                                <div class="stat-box">
                                    <div class="stat-value"><?php echo $db_stats['categories']; ?></div>
                                    <div class="stat-label">Categories</div>
                                </div>
                                <div class="stat-box">
                                    <div class="stat-value"><?php echo $db_stats['coupons']; ?></div>
                                    <div class="stat-label">Coupons</div>
                                </div>
                            </div>
                            
                            <h4 style="margin-top: 30px;">Server Information</h4>
                            <div class="info-grid">
                                <div class="info-item">
                                    <span class="info-label">PHP Version:</span>
                                    <span class="info-value"><?php echo $system_info['php_version']; ?></span>
                                </div>
                                <div class="info-item">
                                    <span class="info-label">MySQL Version:</span>
                                    <span class="info-value"><?php echo $system_info['mysql_version']; ?></span>
                                </div>
                                <div class="info-item">
                                    <span class="info-label">Server Software:</span>
                                    <span class="info-value"><?php echo $system_info['server_software']; ?></span>
                                </div>
                                <div class="info-item">
                                    <span class="info-label">Max Upload Size:</span>
                                    <span class="info-value"><?php echo $system_info['max_upload_size']; ?></span>
                                </div>
                                <div class="info-item">
                                    <span class="info-label">Max Execution Time:</span>
                                    <span class="info-value"><?php echo $system_info['max_execution_time']; ?></span>
                                </div>
                                <div class="info-item">
                                    <span class="info-label">Memory Limit:</span>
                                    <span class="info-value"><?php echo $system_info['memory_limit']; ?></span>
                                </div>
                                <div class="info-item">
                                    <span class="info-label">Server Time:</span>
                                    <span class="info-value"><?php echo $system_info['server_time']; ?></span>
                                </div>
                                <div class="info-item">
                                    <span class="info-label">Server Timezone:</span>
                                    <span class="info-value"><?php echo $system_info['server_timezone']; ?></span>
                                </div>
                            </div>
                            
                            <!-- Quick Actions -->
                            <h4 style="margin-top: 30px;">Quick Actions</h4>
                            <div class="quick-actions">
                                <form method="POST" style="display: inline;">
                                    <button type="submit" name="backup_database" class="action-btn">
                                        <i class="fas fa-database"></i>
                                        <span>Backup Database</span>
                                        <small>Download SQL backup</small>
                                    </button>
                                </form>
                                
                                <form method="POST" style="display: inline;">
                                    <button type="submit" name="clear_cache" class="action-btn">
                                        <i class="fas fa-broom"></i>
                                        <span>Clear Cache</span>
                                        <small>Remove temporary files</small>
                                    </button>
                                </form>
                                
                                <a href="system-logs.php" class="action-btn">
                                    <i class="fas fa-file-alt"></i>
                                    <span>View Logs</span>
                                    <small>System error logs</small>
                                </a>
                                
                                <a href="phpinfo.php" class="action-btn" target="_blank">
                                    <i class="fas fa-info-circle"></i>
                                    <span>PHP Info</span>
                                    <small>Server configuration</small>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script>
        function openTab(event, tabName) {
            // Hide all tabs
            document.querySelectorAll('.tab-pane').forEach(tab => {
                tab.classList.remove('active');
            });
            
            // Remove active class from all tab buttons
            document.querySelectorAll('.tab-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            
            // Show selected tab
            document.getElementById(tabName).classList.add('active');
            event.currentTarget.classList.add('active');
            
            // Save last opened tab in localStorage
            localStorage.setItem('lastSettingsTab', tabName);
        }
        
        // Restore last opened tab
        document.addEventListener('DOMContentLoaded', function() {
            const lastTab = localStorage.getItem('lastSettingsTab');
            if (lastTab) {
                const tabBtn = Array.from(document.querySelectorAll('.tab-btn')).find(
                    btn => btn.getAttribute('onclick')?.includes(lastTab)
                );
                if (tabBtn) {
                    tabBtn.click();
                }
            }
        });
        
        function testEmailSettings() {
            fetch('test_email.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('✅ Test email sent successfully! Check your inbox.');
                    } else {
                        alert('❌ Error sending test email: ' + data.message);
                    }
                })
                .catch(error => {
                    alert('❌ Error: ' + error);
                });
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