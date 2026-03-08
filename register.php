<?php
require_once 'includes/config.php';

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Check if all required fields exist
    if (!isset($_POST['username']) || !isset($_POST['email']) || !isset($_POST['password']) || 
        !isset($_POST['confirm_password']) || !isset($_POST['phone']) || !isset($_POST['address'])) {
        $error = "All fields are required!";
    } else {
        $username = sanitize($_POST['username']);
        $email = sanitize($_POST['email']);
        $password = $_POST['password'];
        $confirm_password = $_POST['confirm_password'];
        $phone = sanitize($_POST['phone']);
        $address = sanitize($_POST['address']);
        
        // Validate inputs
        if (empty($username) || empty($email) || empty($password) || empty($confirm_password) || empty($phone) || empty($address)) {
            $error = "All fields are required!";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Please enter a valid email address!";
        } elseif (!preg_match('/^[9][8][0-9]{8}$|^[9][7][0-9]{8}$/', $phone)) {
            $error = "Please enter a valid Nepali phone number (98XXXXXXXX or 97XXXXXXXX)";
        } elseif (strlen($password) < 6) {
            $error = "Password must be at least 6 characters long!";
        } elseif ($password != $confirm_password) {
            $error = "Passwords do not match!";
        } else {
            // Check if username already exists
            $check_username = "SELECT id FROM users WHERE username = '$username'";
            $username_result = mysqli_query($conn, $check_username);
            
            if (mysqli_num_rows($username_result) > 0) {
                $error = "Username '$username' is already taken. Please choose a different username.";
            } else {
                // Check if email already exists
                $check_email = "SELECT id FROM users WHERE email = '$email'";
                $email_result = mysqli_query($conn, $check_email);
                
                if (mysqli_num_rows($email_result) > 0) {
                    $error = "Email '$email' is already registered. Please use a different email or <a href='login.php'>login here</a>.";
                } else {
                    // Hash password and insert new user
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    
                    $query = "INSERT INTO users (username, email, password, phone, address, role, created_at) 
                              VALUES ('$username', '$email', '$hashed_password', '$phone', '$address', 'user', NOW())";
                    
                    if (mysqli_query($conn, $query)) {
                        $user_id = mysqli_insert_id($conn);
                        
                        // Auto login after registration
                        $_SESSION['user_id'] = $user_id;
                        $_SESSION['username'] = $username;
                        $_SESSION['role'] = 'user';
                        
                        $success = "Registration successful! Welcome, $username!";
                        
                        // Redirect to home page after 2 seconds
                        header("refresh:2;url=index.php");
                    } else {
                        $error = "Registration failed. Please try again.";
                    }
                }
            }
        }
    }
}

require_once 'includes/header.php';
?>

<div class="register-page">
    <div class="container">
        <div class="register-container">
            <div class="register-header">
                <h1><i class="fas fa-user-plus"></i> Create an Account</h1>
                <p>Join Kathmandu Om Shree to start shopping</p>
            </div>
            
            <?php if($success): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo $success; ?>
                </div>
            <?php endif; ?>
            
            <?php if($error): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="" class="register-form" id="registerForm">
                <div class="form-row">
                    <div class="form-group">
                        <label for="username">
                            <i class="fas fa-user"></i> Username <span class="required">*</span>
                        </label>
                        <input type="text" id="username" name="username" 
                               value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>"
                               placeholder="Choose a username" required
                               onkeyup="checkUsername(this.value)">
                        <small class="input-hint" id="username-hint"></small>
                    </div>
                    
                    <div class="form-group">
                        <label for="email">
                            <i class="fas fa-envelope"></i> Email Address <span class="required">*</span>
                        </label>
                        <input type="email" id="email" name="email" 
                               value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>"
                               placeholder="your@email.com" required
                               onkeyup="checkEmail(this.value)">
                        <small class="input-hint" id="email-hint"></small>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="password">
                            <i class="fas fa-lock"></i> Password <span class="required">*</span>
                        </label>
                        <div class="password-input">
                            <input type="password" id="password" name="password" 
                                   placeholder="Min. 6 characters" required
                                   onkeyup="checkPasswordStrength(this.value)">
                            <span class="password-toggle" onclick="togglePassword('password')">
                                <i class="fas fa-eye"></i>
                            </span>
                        </div>
                        <div class="password-strength" id="password-strength"></div>
                    </div>
                    
                    <div class="form-group">
                        <label for="confirm_password">
                            <i class="fas fa-lock"></i> Confirm Password <span class="required">*</span>
                        </label>
                        <div class="password-input">
                            <input type="password" id="confirm_password" name="confirm_password" 
                                   placeholder="Re-enter password" required
                                   onkeyup="checkPasswordMatch()">
                            <span class="password-toggle" onclick="togglePassword('confirm_password')">
                                <i class="fas fa-eye"></i>
                            </span>
                        </div>
                        <small class="input-hint" id="password-match-hint"></small>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="phone">
                        <i class="fas fa-phone"></i> Phone Number <span class="required">*</span>
                    </label>
                    <input type="tel" id="phone" name="phone" 
                           value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>"
                           placeholder="98XXXXXXXX" required
                           onkeyup="validatePhone(this.value)">
                    <small class="input-hint" id="phone-hint"></small>
                </div>
                
                <div class="form-group">
                    <label for="address">
                        <i class="fas fa-map-marker-alt"></i> Delivery Address <span class="required">*</span>
                    </label>
                    <textarea id="address" name="address" rows="3" 
                              placeholder="Enter your full address" required><?php echo isset($_POST['address']) ? htmlspecialchars($_POST['address']) : ''; ?></textarea>
                </div>
                
                <div class="form-group terms-group">
                    <label class="checkbox-container">
                        <input type="checkbox" id="terms" name="terms" required>
                        <span class="checkmark"></span>
                        I agree to the <a href="terms.php" target="_blank">Terms and Conditions</a> and 
                        <a href="privacy.php" target="_blank">Privacy Policy</a>
                    </label>
                </div>
                
                <button type="submit" name="register" class="btn-register" id="registerBtn">
                    <i class="fas fa-user-plus"></i> Create Account
                </button>
            </form>
            
            <div class="login-link">
                <p>Already have an account? <a href="login.php">Login here</a></p>
            </div>
        </div>
    </div>
</div>

<style>
.register-page {
    padding: 60px 0;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    min-height: calc(100vh - 200px);
    display: flex;
    align-items: center;
}

.register-container {
    max-width: 700px;
    margin: 0 auto;
    background: white;
    padding: 40px;
    border-radius: 15px;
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

.register-header {
    text-align: center;
    margin-bottom: 30px;
}

.register-header h1 {
    color: #2c3e50;
    font-size: 2rem;
    margin-bottom: 10px;
}

.register-header h1 i {
    color: #c9a96b;
}

.register-header p {
    color: #7f8c8d;
    font-size: 1rem;
}

.alert {
    padding: 15px 20px;
    border-radius: 8px;
    margin-bottom: 25px;
    display: flex;
    align-items: center;
    gap: 10px;
    animation: shake 0.5s ease;
}

@keyframes shake {
    0%, 100% { transform: translateX(0); }
    10%, 30%, 50%, 70%, 90% { transform: translateX(-5px); }
    20%, 40%, 60%, 80% { transform: translateX(5px); }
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

.alert-error a {
    color: #721c24;
    font-weight: 600;
    text-decoration: underline;
}

.register-form {
    margin-bottom: 20px;
}

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
    margin-bottom: 20px;
}

.form-group {
    margin-bottom: 20px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    color: #2c3e50;
    font-weight: 600;
    font-size: 0.95rem;
}

.form-group label i {
    color: #c9a96b;
    margin-right: 5px;
}

.required {
    color: #e74c3c;
}

.form-group input,
.form-group textarea {
    width: 100%;
    padding: 12px 15px;
    border: 2px solid #e0e0e0;
    border-radius: 8px;
    font-size: 1rem;
    transition: all 0.3s;
}

.form-group input:focus,
.form-group textarea:focus {
    outline: none;
    border-color: #c9a96b;
    box-shadow: 0 0 0 3px rgba(201, 169, 107, 0.1);
}

.form-group input.error {
    border-color: #e74c3c;
}

.form-group input.valid {
    border-color: #27ae60;
}

.password-input {
    position: relative;
}

.password-toggle {
    position: absolute;
    right: 15px;
    top: 50%;
    transform: translateY(-50%);
    cursor: pointer;
    color: #7f8c8d;
    transition: color 0.3s;
}

.password-toggle:hover {
    color: #c9a96b;
}

.input-hint {
    display: block;
    margin-top: 5px;
    font-size: 0.85rem;
}

.input-hint.success {
    color: #27ae60;
}

.input-hint.error {
    color: #e74c3c;
}

.password-strength {
    height: 5px;
    margin-top: 5px;
    border-radius: 5px;
    background: #ecf0f1;
    overflow: hidden;
    position: relative;
}

.password-strength::before {
    content: '';
    position: absolute;
    left: 0;
    top: 0;
    height: 100%;
    width: 0;
    transition: width 0.3s, background 0.3s;
}

.password-strength.weak::before {
    width: 33.33%;
    background: #e74c3c;
}

.password-strength.medium::before {
    width: 66.66%;
    background: #f39c12;
}

.password-strength.strong::before {
    width: 100%;
    background: #27ae60;
}

.terms-group {
    margin: 25px 0;
}

.checkbox-container {
    display: flex;
    align-items: center;
    gap: 10px;
    cursor: pointer;
    font-size: 0.95rem;
    color: #7f8c8d;
}

.checkbox-container a {
    color: #c9a96b;
    text-decoration: none;
}

.checkbox-container a:hover {
    text-decoration: underline;
}

.checkbox-container input[type="checkbox"] {
    width: 20px;
    height: 20px;
    cursor: pointer;
    accent-color: #c9a96b;
}

.btn-register {
    width: 100%;
    padding: 15px;
    background: #c9a96b;
    color: white;
    border: none;
    border-radius: 8px;
    font-size: 1.1rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
}

.btn-register:hover {
    background: #b89456;
    transform: translateY(-2px);
    box-shadow: 0 5px 20px rgba(201, 169, 107, 0.3);
}

.btn-register:disabled {
    background: #bdc3c7;
    cursor: not-allowed;
    transform: none;
}

.login-link {
    text-align: center;
    margin: 20px 0 0;
    padding-top: 20px;
    border-top: 1px solid #ecf0f1;
}

.login-link p {
    color: #7f8c8d;
}

.login-link a {
    color: #c9a96b;
    text-decoration: none;
    font-weight: 600;
}

.login-link a:hover {
    text-decoration: underline;
}

@media (max-width: 768px) {
    .register-container {
        padding: 30px 20px;
        margin: 0 15px;
    }
    
    .form-row {
        grid-template-columns: 1fr;
        gap: 0;
    }
}
</style>

<script>
// Check username availability
function checkUsername(username) {
    const hint = document.getElementById('username-hint');
    const input = document.getElementById('username');
    
    if (username.length < 3) {
        hint.innerHTML = 'Username must be at least 3 characters';
        hint.className = 'input-hint error';
        input.classList.add('error');
        input.classList.remove('valid');
        return;
    }
    
    // AJAX call to check username
    fetch('check_username.php?username=' + encodeURIComponent(username))
        .then(response => response.json())
        .then(data => {
            if (data.available) {
                hint.innerHTML = '✓ Username available';
                hint.className = 'input-hint success';
                input.classList.add('valid');
                input.classList.remove('error');
            } else {
                hint.innerHTML = '✗ Username already taken';
                hint.className = 'input-hint error';
                input.classList.add('error');
                input.classList.remove('valid');
            }
        })
        .catch(error => {
            console.error('Error:', error);
        });
}

// Check email availability
function checkEmail(email) {
    const hint = document.getElementById('email-hint');
    const input = document.getElementById('email');
    
    if (!email.includes('@') || !email.includes('.')) {
        hint.innerHTML = 'Please enter a valid email';
        hint.className = 'input-hint error';
        input.classList.add('error');
        input.classList.remove('valid');
        return;
    }
    
    // AJAX call to check email
    fetch('check_email.php?email=' + encodeURIComponent(email))
        .then(response => response.json())
        .then(data => {
            if (data.available) {
                hint.innerHTML = '✓ Email available';
                hint.className = 'input-hint success';
                input.classList.add('valid');
                input.classList.remove('error');
            } else {
                hint.innerHTML = '✗ Email already registered';
                hint.className = 'input-hint error';
                input.classList.add('error');
                input.classList.remove('valid');
            }
        })
        .catch(error => {
            console.error('Error:', error);
        });
}

// Check password strength
function checkPasswordStrength(password) {
    const strengthBar = document.getElementById('password-strength');
    
    let strength = 0;
    
    if (password.length >= 6) strength++;
    if (password.match(/[a-z]+/)) strength++;
    if (password.match(/[A-Z]+/)) strength++;
    if (password.match(/[0-9]+/)) strength++;
    if (password.match(/[$@#&!]+/)) strength++;
    
    strengthBar.className = 'password-strength';
    
    if (password.length === 0) {
        strengthBar.className = 'password-strength';
    } else if (strength <= 2) {
        strengthBar.classList.add('weak');
    } else if (strength <= 4) {
        strengthBar.classList.add('medium');
    } else {
        strengthBar.classList.add('strong');
    }
    
    checkPasswordMatch();
}

// Check if passwords match
function checkPasswordMatch() {
    const password = document.getElementById('password').value;
    const confirm = document.getElementById('confirm_password').value;
    const hint = document.getElementById('password-match-hint');
    const confirmInput = document.getElementById('confirm_password');
    
    if (confirm.length === 0) {
        hint.innerHTML = '';
        confirmInput.classList.remove('error', 'valid');
    } else if (password === confirm) {
        hint.innerHTML = '✓ Passwords match';
        hint.className = 'input-hint success';
        confirmInput.classList.add('valid');
        confirmInput.classList.remove('error');
    } else {
        hint.innerHTML = '✗ Passwords do not match';
        hint.className = 'input-hint error';
        confirmInput.classList.add('error');
        confirmInput.classList.remove('valid');
    }
}

// Validate phone number
function validatePhone(phone) {
    const hint = document.getElementById('phone-hint');
    const input = document.getElementById('phone');
    const pattern = /^[9][8][0-9]{8}$|^[9][7][0-9]{8}$/;
    
    if (phone.length === 0) {
        hint.innerHTML = '';
        input.classList.remove('error', 'valid');
    } else if (pattern.test(phone)) {
        hint.innerHTML = '✓ Valid phone number';
        hint.className = 'input-hint success';
        input.classList.add('valid');
        input.classList.remove('error');
    } else {
        hint.innerHTML = '✗ Please enter a valid Nepali phone number (98XXXXXXXX or 97XXXXXXXX)';
        hint.className = 'input-hint error';
        input.classList.add('error');
        input.classList.remove('valid');
    }
}

// Toggle password visibility
function togglePassword(fieldId) {
    const field = document.getElementById(fieldId);
    const icon = event.currentTarget.querySelector('i');
    
    if (field.type === 'password') {
        field.type = 'text';
        icon.className = 'fas fa-eye-slash';
    } else {
        field.type = 'password';
        icon.className = 'fas fa-eye';
    }
}

// Form validation before submit
document.getElementById('registerForm').addEventListener('submit', function(e) {
    const username = document.getElementById('username').value;
    const email = document.getElementById('email').value;
    const password = document.getElementById('password').value;
    const confirm = document.getElementById('confirm_password').value;
    const phone = document.getElementById('phone').value;
    const address = document.getElementById('address').value;
    const terms = document.getElementById('terms').checked;
    
    let errors = [];
    
    if (!username) errors.push('Username is required');
    if (!email) errors.push('Email is required');
    if (!password) errors.push('Password is required');
    if (!confirm) errors.push('Please confirm your password');
    if (!phone) errors.push('Phone number is required');
    if (!address) errors.push('Address is required');
    if (!terms) errors.push('You must agree to the Terms and Conditions');
    
    if (password !== confirm) {
        errors.push('Passwords do not match');
    }
    
    if (password.length < 6) {
        errors.push('Password must be at least 6 characters');
    }
    
    const phonePattern = /^[9][8][0-9]{8}$|^[9][7][0-9]{8}$/;
    if (phone && !phonePattern.test(phone)) {
        errors.push('Please enter a valid Nepali phone number');
    }
    
    if (errors.length > 0) {
        e.preventDefault();
        alert(errors.join('\n'));
        return;
    }
    
    // Disable button to prevent double submission
    document.getElementById('registerBtn').disabled = true;
    document.getElementById('registerBtn').innerHTML = '<i class="fas fa-spinner fa-spin"></i> Creating Account...';
});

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

<?php require_once 'includes/footer.php'; ?>