<?php
require_once 'includes/config.php';

// Handle password reset
if (isset($_POST['reset'])) {
    $username = sanitize($_POST['username']);
    $new_password = $_POST['new_password'];
    
    // Hash the new password
    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
    
    // Update the password
    $query = "UPDATE users SET password = '$hashed_password' WHERE username = '$username' AND role = 'admin'";
    
    if (mysqli_query($conn, $query)) {
        if (mysqli_affected_rows($conn) > 0) {
            $success = "Password updated successfully for username: $username";
        } else {
            $error = "No admin user found with username: $username";
        }
    } else {
        $error = "Error updating password: " . mysqli_error($conn);
    }
}

// Check if admin exists
$check_query = "SELECT id, username, email FROM users WHERE role = 'admin'";
$check_result = mysqli_query($conn, $check_query);
$admin_count = mysqli_num_rows($check_result);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Password Reset</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            margin: 0;
            padding: 40px 20px;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
        }
        .container {
            max-width: 600px;
            width: 100%;
        }
        .card {
            background: white;
            border-radius: 15px;
            padding: 40px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            animation: slideIn 0.5s ease;
        }
        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        h1 {
            color: #2c3e50;
            margin-bottom: 30px;
            text-align: center;
            font-size: 2rem;
            border-bottom: 3px solid #c9a96b;
            padding-bottom: 15px;
        }
        h2 {
            color: #34495e;
            font-size: 1.3rem;
            margin-bottom: 20px;
        }
        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 10px;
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
        .form-group {
            margin-bottom: 25px;
        }
        label {
            display: block;
            margin-bottom: 8px;
            color: #2c3e50;
            font-weight: 500;
        }
        input, select {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s;
        }
        input:focus, select:focus {
            outline: none;
            border-color: #c9a96b;
            box-shadow: 0 0 0 3px rgba(201, 169, 107, 0.1);
        }
        .btn {
            background: #c9a96b;
            color: white;
            border: none;
            padding: 14px 30px;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            width: 100%;
        }
        .btn:hover {
            background: #b89456;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(201, 169, 107, 0.3);
        }
        .info-box {
            background: #f8f9fa;
            border-left: 4px solid #c9a96b;
            padding: 20px;
            border-radius: 8px;
            margin: 30px 0;
        }
        .info-box h3 {
            color: #2c3e50;
            margin-bottom: 10px;
        }
        .info-box p {
            color: #7f8c8d;
            margin: 5px 0;
        }
        .admin-list {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 20px;
            margin: 20px 0;
        }
        .admin-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px;
            border-bottom: 1px solid #ecf0f1;
        }
        .admin-item:last-child {
            border-bottom: none;
        }
        .admin-username {
            font-weight: 600;
            color: #2c3e50;
        }
        .admin-email {
            color: #7f8c8d;
            font-size: 0.9rem;
        }
        .badge {
            background: #c9a96b;
            color: white;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
        }
        .login-link {
            text-align: center;
            margin-top: 20px;
        }
        .login-link a {
            color: #c9a96b;
            text-decoration: none;
            font-weight: 500;
        }
        .login-link a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <h1>🔐 Admin Password Reset</h1>
            
            <?php if(isset($success)): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo $success; ?>
                </div>
            <?php endif; ?>
            
            <?php if(isset($error)): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <!-- Current Admins List -->
            <div class="admin-list">
                <h3>📋 Current Admin Accounts</h3>
                <?php if($admin_count > 0): ?>
                    <?php while($admin = mysqli_fetch_assoc($check_result)): ?>
                        <div class="admin-item">
                            <div>
                                <span class="admin-username"><?php echo $admin['username']; ?></span>
                                <span class="admin-email">(<?php echo $admin['email']; ?>)</span>
                            </div>
                            <span class="badge">ID: <?php echo $admin['id']; ?></span>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p style="color: #e74c3c;">No admin accounts found!</p>
                <?php endif; ?>
            </div>
            
            <!-- Reset Password Form -->
            <div class="info-box">
                <h3>⚠️ Important</h3>
                <p>• Default password will be set to: <strong>admin123</strong></p>
                <p>• Change this password after first login</p>
                <p>• Make sure to use the exact username from above</p>
            </div>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label for="username">👤 Admin Username</label>
                    <select name="username" id="username" required>
                        <option value="">Select admin username</option>
                        <?php 
                        // Reset the result pointer
                        mysqli_data_seek($check_result, 0);
                        while($admin = mysqli_fetch_assoc($check_result)): 
                        ?>
                            <option value="<?php echo $admin['username']; ?>">
                                <?php echo $admin['username']; ?> (<?php echo $admin['email']; ?>)
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="new_password">🔑 New Password</label>
                    <input type="text" id="new_password" name="new_password" value="admin123" required>
                </div>
                
                <button type="submit" name="reset" class="btn">
                    <i class="fas fa-sync-alt"></i> Reset Password
                </button>
            </form>
            
            <div class="login-link">
                <p>After reset, <a href="admin/login.php">click here to login</a></p>
            </div>
        </div>
    </div>
</body>
</html>