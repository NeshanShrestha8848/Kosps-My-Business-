<?php
require_once 'includes/config.php';

$error = '';
$success = '';
$token = isset($_GET['token']) ? sanitize($_GET['token']) : '';

// Verify token
if (empty($token)) {
    header('Location: forgot-password.php');
    exit();
}

// Check if token is valid
$query = "SELECT * FROM password_resets WHERE token = '$token' AND used = 0 AND expires_at > NOW()";
$result = mysqli_query($conn, $query);

if (mysqli_num_rows($result) == 0) {
    header('Location: forgot-password.php?error=invalid');
    exit();
}

$reset = mysqli_fetch_assoc($result);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    if ($password != $confirm_password) {
        $error = "Passwords do not match.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters long.";
    } else {
        // Update password
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $update_query = "UPDATE users SET password = '$hashed_password' WHERE email = '{$reset['email']}'";
        
        if (mysqli_query($conn, $update_query)) {
            // Mark token as used
            $update_token = "UPDATE password_resets SET used = 1 WHERE token = '$token'";
            mysqli_query($conn, $update_token);
            
            $success = "Password has been reset successfully. You can now login with your new password.";
        } else {
            $error = "Error resetting password. Please try again.";
        }
    }
}

require_once 'includes/header.php';
?>

<div class="reset-password-page">
    <div class="container">
        <div class="reset-password-container">
            <h1>Reset Password</h1>
            
            <?php if($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
                <div class="back-to-login">
                    <a href="login.php" class="btn-login">Go to Login</a>
                </div>
            <?php else: ?>
                <form method="POST" action="" class="reset-form">
                    <div class="form-group">
                        <label for="password">New Password</label>
                        <input type="password" id="password" name="password" required>
                        <small>Minimum 6 characters</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="confirm_password">Confirm New Password</label>
                        <input type="password" id="confirm_password" name="confirm_password" required>
                    </div>
                    
                    <button type="submit" class="btn-reset">
                        <i class="fas fa-key"></i> Reset Password
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
.reset-password-page {
    padding: 80px 0;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    min-height: 80vh;
    display: flex;
    align-items: center;
}

.reset-password-container {
    max-width: 400px;
    margin: 0 auto;
    background: white;
    padding: 40px;
    border-radius: 10px;
    box-shadow: 0 10px 40px rgba(0,0,0,0.2);
}

.reset-password-container h1 {
    text-align: center;
    color: #2c3e50;
    margin-bottom: 30px;
}

.btn-reset {
    width: 100%;
    padding: 15px;
    background: #27ae60;
    color: white;
    border: none;
    border-radius: 5px;
    font-size: 1rem;
    cursor: pointer;
    transition: background 0.3s;
}

.btn-reset:hover {
    background: #229954;
}

.btn-login {
    display: inline-block;
    padding: 12px 30px;
    background: #3498db;
    color: white;
    text-decoration: none;
    border-radius: 5px;
}
</style>

<?php require_once 'includes/footer.php'; ?>