<?php
require_once 'includes/config.php';

$message = '';
$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = sanitize($_POST['username']);
    $email = sanitize($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validate inputs
    if (empty($username) || empty($email) || empty($password)) {
        $error = "All fields are required!";
    } elseif ($password != $confirm_password) {
        $error = "Passwords do not match!";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters!";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format!";
    } else {
        // Check if username already exists
        $check_query = "SELECT id FROM users WHERE username = '$username' OR email = '$email'";
        $check_result = mysqli_query($conn, $check_query);
        
        if (mysqli_num_rows($check_result) > 0) {
            $error = "Username or email already exists!";
        } else {
            // Hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Insert new admin
            $insert_query = "INSERT INTO users (username, email, password, role, created_at) 
                            VALUES ('$username', '$email', '$hashed_password', 'admin', NOW())";
            
            if (mysqli_query($conn, $insert_query)) {
                $message = "✅ Admin account created successfully!";
                $message .= "<br>Username: <strong>$username</strong>";
                $message .= "<br>Email: <strong>$email</strong>";
                $message .= "<br>Password: <strong>$password</strong>";
            } else {
                $error = "Error creating admin: " . mysqli_error($conn);
            }
        }
    }
}

// Get existing admins
$admins_query = "SELECT id, username, email, created_at FROM users WHERE role = 'admin' ORDER BY id DESC";
$admins_result = mysqli_query($conn, $admins_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Setup - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 40px 20px;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .header {
            text-align: center;
            margin-bottom: 40px;
        }
        
        .header h1 {
            color: white;
            font-size: 2.5rem;
            margin-bottom: 10px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.2);
        }
        
        .header p {
            color: rgba(255,255,255,0.9);
            font-size: 1.1rem;
        }
        
        .grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
        }
        
        .card {
            background: white;
            border-radius: 15px;
            padding: 30px;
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
        
        .card h2 {
            color: #2c3e50;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 3px solid #c9a96b;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .card h2 i {
            color: #c9a96b;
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
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #2c3e50;
            font-weight: 500;
        }
        
        .form-group input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s;
        }
        
        .form-group input:focus {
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
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        
        .btn:hover {
            background: #b89456;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(201, 169, 107, 0.3);
        }
        
        .btn-secondary {
            background: #3498db;
            margin-top: 10px;
        }
        
        .btn-secondary:hover {
            background: #2980b9;
        }
        
        .btn-danger {
            background: #e74c3c;
        }
        
        .btn-danger:hover {
            background: #c0392b;
        }
        
        .admin-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        
        .admin-table th {
            background: #f8f9fa;
            padding: 12px;
            text-align: left;
            color: #2c3e50;
            font-weight: 600;
        }
        
        .admin-table td {
            padding: 12px;
            border-bottom: 1px solid #ecf0f1;
        }
        
        .admin-table tr:hover {
            background: #f8f9fa;
        }
        
        .badge {
            background: #c9a96b;
            color: white;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
            display: inline-block;
        }
        
        .action-btn {
            padding: 5px 10px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 0.9rem;
            margin: 0 2px;
            text-decoration: none;
            display: inline-block;
        }
        
        .edit-btn {
            background: #3498db;
            color: white;
        }
        
        .delete-btn {
            background: #e74c3c;
            color: white;
        }
        
        .reset-btn {
            background: #f39c12;
            color: white;
        }
        
        .info-box {
            background: #e8f4fd;
            border-left: 4px solid #3498db;
            padding: 20px;
            border-radius: 8px;
            margin: 20px 0;
        }
        
        .info-box h3 {
            color: #2c3e50;
            margin-bottom: 10px;
        }
        
        .info-box p {
            color: #7f8c8d;
            margin: 5px 0;
        }
        
        .login-link {
            text-align: center;
            margin-top: 30px;
        }
        
        .login-link a {
            color: white;
            text-decoration: none;
            font-size: 1.1rem;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 10px 20px;
            background: rgba(255,255,255,0.2);
            border-radius: 40px;
            transition: all 0.3s;
        }
        
        .login-link a:hover {
            background: rgba(255,255,255,0.3);
            transform: translateX(-5px);
        }
        
        @media (max-width: 768px) {
            .grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🔐 Admin Account Management</h1>
            <p>Create, manage, and reset admin accounts</p>
        </div>
        
        <div class="grid">
            <!-- Create New Admin -->
            <div class="card">
                <h2><i class="fas fa-user-plus"></i> Create New Admin</h2>
                
                <?php if($message): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i>
                        <?php echo $message; ?>
                    </div>
                <?php endif; ?>
                
                <?php if($error): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-circle"></i>
                        <?php echo $error; ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="">
                    <div class="form-group">
                        <label for="username">👤 Username</label>
                        <input type="text" id="username" name="username" required 
                               placeholder="Enter username (e.g., admin)">
                    </div>
                    
                    <div class="form-group">
                        <label for="email">📧 Email Address</label>
                        <input type="email" id="email" name="email" required 
                               placeholder="Enter email (e.g., admin@omshree.com)">
                    </div>
                    
                    <div class="form-group">
                        <label for="password">🔑 Password</label>
                        <input type="password" id="password" name="password" required 
                               placeholder="Enter password (min 6 characters)">
                    </div>
                    
                    <div class="form-group">
                        <label for="confirm_password">🔒 Confirm Password</label>
                        <input type="password" id="confirm_password" name="confirm_password" required 
                               placeholder="Re-enter password">
                    </div>
                    
                    <button type="submit" class="btn">
                        <i class="fas fa-save"></i> Create Admin Account
                    </button>
                </form>
                
                <div class="info-box">
                    <h3>📝 Password Requirements:</h3>
                    <p>• Minimum 6 characters</p>
                    <p>• Use mix of letters and numbers for security</p>
                    <p>• Default suggestion: admin123 (change after login)</p>
                </div>
            </div>
            
            <!-- Manage Existing Admins -->
            <div class="card">
                <h2><i class="fas fa-users-cog"></i> Manage Admins</h2>
                
                <?php if(mysqli_num_rows($admins_result) > 0): ?>
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Username</th>
                                <th>Email</th>
                                <th>Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($admin = mysqli_fetch_assoc($admins_result)): ?>
                                <tr>
                                    <td>#<?php echo $admin['id']; ?></td>
                                    <td>
                                        <strong><?php echo $admin['username']; ?></strong>
                                        <span class="badge">Admin</span>
                                    </td>
                                    <td><?php echo $admin['email']; ?></td>
                                    <td><?php echo date('Y-m-d', strtotime($admin['created_at'])); ?></td>
                                    <td>
                                        <button onclick="editAdmin(<?php echo $admin['id']; ?>, '<?php echo $admin['username']; ?>', '<?php echo $admin['email']; ?>')" 
                                                class="action-btn edit-btn">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button onclick="resetPassword(<?php echo $admin['id']; ?>)" 
                                                class="action-btn reset-btn">
                                            <i class="fas fa-key"></i>
                                        </button>
                                        <?php if($admin['id'] != 1): // Don't allow deleting main admin ?>
                                            <button onclick="deleteAdmin(<?php echo $admin['id']; ?>)" 
                                                    class="action-btn delete-btn">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p style="color: #7f8c8d; text-align: center; padding: 40px;">
                        <i class="fas fa-info-circle"></i> No admin accounts found. Create one above.
                    </p>
                <?php endif; ?>
                
                <hr style="margin: 30px 0; border: none; border-top: 1px solid #ecf0f1;">
                
                <h3><i class="fas fa-tools"></i> Quick Actions</h3>
                
                <button onclick="resetAllPasswords()" class="btn btn-secondary" style="margin-top: 15px;">
                    <i class="fas fa-sync-alt"></i> Reset All Admin Passwords to 'admin123'
                </button>
                
                <button onclick="showLoginInfo()" class="btn btn-secondary">
                    <i class="fas fa-info-circle"></i> Show Login Information
                </button>
            </div>
        </div>
        
        <!-- Login Information Modal (Hidden by default) -->
        <div id="loginModal" style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); align-items: center; justify-content: center; z-index: 1000;">
            <div style="background: white; padding: 40px; border-radius: 15px; max-width: 400px;">
                <h2 style="color: #2c3e50; margin-bottom: 20px;">🔑 Login Information</h2>
                <p><strong>Admin Login URL:</strong></p>
                <p style="background: #f8f9fa; padding: 10px; border-radius: 5px; margin-bottom: 15px;">
                    <a href="admin/login.php" target="_blank">http://localhost/furniture_website/admin/login.php</a>
                </p>
                <p><strong>Default Credentials:</strong></p>
                <p>Username: <strong id="modalUsername">admin</strong></p>
                <p>Password: <strong id="modalPassword">admin123</strong></p>
                <p style="color: #e74c3c; margin-top: 15px;">⚠️ Change password after first login!</p>
                <button onclick="closeModal()" style="margin-top: 20px; padding: 10px 20px; background: #3498db; color: white; border: none; border-radius: 5px; cursor: pointer;">Close</button>
            </div>
        </div>
        
        <div class="login-link">
            <a href="admin/login.php">
                <i class="fas fa-arrow-right"></i> Go to Admin Login Page
            </a>
        </div>
    </div>
    
    <script>
        function editAdmin(id, username, email) {
            // Fill the form with admin data
            document.getElementById('username').value = username;
            document.getElementById('email').value = email;
            
            // Change button to update mode
            alert('You can now edit the admin details above. Click Create Admin to update.');
        }
        
        function resetPassword(id) {
            if (confirm('Reset password to default (admin123) for this admin?')) {
                window.location.href = 'reset_single_admin.php?id=' + id;
            }
        }
        
        function deleteAdmin(id) {
            if (confirm('Are you sure you want to delete this admin? This action cannot be undone!')) {
                window.location.href = 'delete_admin.php?id=' + id;
            }
        }
        
        function resetAllPasswords() {
            if (confirm('Reset ALL admin passwords to admin123? This will affect all admin accounts!')) {
                window.location.href = 'reset_all_admins.php';
            }
        }
        
        function showLoginInfo() {
            document.getElementById('loginModal').style.display = 'flex';
        }
        
        function closeModal() {
            document.getElementById('loginModal').style.display = 'none';
        }
        
        // Password strength indicator
        document.getElementById('password')?.addEventListener('input', function(e) {
            const password = e.target.value;
            const strength = checkPasswordStrength(password);
            
            let indicator = document.getElementById('strength-indicator');
            if (!indicator) {
                indicator = document.createElement('div');
                indicator.id = 'strength-indicator';
                indicator.style.marginTop = '5px';
                indicator.style.padding = '5px';
                indicator.style.borderRadius = '3px';
                e.target.parentNode.appendChild(indicator);
            }
            
            if (password.length < 6) {
                indicator.style.background = '#f8d7da';
                indicator.style.color = '#721c24';
                indicator.textContent = '❌ Too short (min 6 characters)';
            } else if (strength < 2) {
                indicator.style.background = '#fff3cd';
                indicator.style.color = '#856404';
                indicator.textContent = '⚠️ Weak password';
            } else if (strength < 4) {
                indicator.style.background = '#d4edda';
                indicator.style.color = '#155724';
                indicator.textContent = '✓ Medium strength';
            } else {
                indicator.style.background = '#d4edda';
                indicator.style.color = '#155724';
                indicator.textContent = '✅ Strong password';
            }
        });
        
        function checkPasswordStrength(password) {
            let strength = 0;
            if (password.match(/[a-z]+/)) strength++;
            if (password.match(/[A-Z]+/)) strength++;
            if (password.match(/[0-9]+/)) strength++;
            if (password.match(/[$@#&!]+/)) strength++;
            return strength;
        }
    </script>
</body>
</html>