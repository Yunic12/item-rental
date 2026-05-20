<?php
require_once 'includes/db_connect.php';
session_start();

// Check if user is already logged in
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'admin') {
        header('Location: /mop_rental/admin/dashboard.php');
    } else {
        header('Location: /mop_rental/dashboard.php');
    }
    exit();
}

$active_form = 'register'; // Changed to 'register' as default
$error = '';
$success = '';

// Variables to store form data for repopulation
$form_name = '';
$form_email = '';

// Handle Login
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    
    if (!empty($email) && !empty($password)) {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if ($user) {
            $password_valid = false;
            
            if (str_starts_with($user['password'], '$2y$')) {
                $password_valid = password_verify($password, $user['password']);
            } else {
                $password_valid = ($password === $user['password']);
            }
            
            if ($password_valid) {
                if ($user['role'] !== 'admin' && isset($user['email_verified']) && $user['email_verified'] != 1) {
                    $error = 'Please verify your email address before logging in. Check your inbox for the verification link.';
                } else {
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_name'] = $user['name'];
                    $_SESSION['role'] = $user['role'];
                    $_SESSION['email'] = $user['email'];
                    
                    if ($user['role'] === 'admin') {
                        header('Location: /mop_rental/admin/dashboard.php');
                    } else {
                        header('Location: /mop_rental/dashboard.php');
                    }
                    exit();
                }
            } else {
                $error = 'Invalid email or password';
            }
        } else {
            $error = 'Invalid email or password';
        }
    } else {
        $error = 'Please fill in all fields';
    }
    $active_form = 'login';
}

// Handle Registration - NO REDIRECT, STAY ON REGISTER PAGE
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {
    $form_name = trim($_POST['name'] ?? '');
    $form_email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $role = 'student';
    
    // Track errors for each field
    $name_error = '';
    $email_error = '';
    $password_error = '';
    $confirm_error = '';
    
    // Name validation
    if (empty($form_name)) {
        $name_error = 'Full name is required';
    }
    
    // Email validation
    if (empty($form_email)) {
        $email_error = 'Email address is required';
    } elseif (!filter_var($form_email, FILTER_VALIDATE_EMAIL)) {
        $email_error = 'Please enter a valid email address (e.g., name@domain.com)';
    } else {
        $domain = substr(strrchr($form_email, "@"), 1);
        
        if (strpos($domain, '.') === false) {
            $email_error = 'Please enter a complete email address with a valid domain (e.g., name@gmail.com)';
        } elseif (in_array($domain, ['tempmail.com', '10minutemail.com', 'mailinator.com', 'guerrillamail.com', 'yopmail.com', 'throwawaymail.com'])) {
            $email_error = 'Please use a permanent email address. Temporary/disposable emails are not allowed.';
        } else {
            // Check if email already exists
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$form_email]);
            if ($stmt->fetch()) {
                $email_error = 'Email already registered. Please use a different email or login.';
            }
        }
    }
    
    // Password validation
    if (empty($password)) {
        $password_error = 'Password is required';
    } elseif (strlen($password) < 6) {
        $password_error = 'Password must be at least 6 characters';
    }
    
    // Confirm password validation
    if (empty($confirm_password)) {
        $confirm_error = 'Please confirm your password';
    } elseif ($password !== $confirm_password) {
        $confirm_error = 'Passwords do not match';
    }
    
    // If no errors, proceed with registration
    if (empty($name_error) && empty($email_error) && empty($password_error) && empty($confirm_error)) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
        if ($stmt->execute([$form_name, $form_email, $hashed_password, $role])) {
            $user_id = $pdo->lastInsertId();
            
            $verification_token = bin2hex(random_bytes(32));
            $token_expires = date('Y-m-d H:i:s', strtotime('+24 hours'));
            
            $update_stmt = $pdo->prepare("UPDATE users SET verification_token = ?, token_expires = ? WHERE id = ?");
            $update_stmt->execute([$verification_token, $token_expires, $user_id]);
            
            require_once 'includes/email_config.php';
            $verificationLink = "http://localhost/mop_rental/verify_email.php?token=" . urlencode($verification_token);
            $emailBody = getVerificationEmailTemplate($form_name, $verificationLink);
            
            $emailResult = sendEmail($form_email, "Verify Your Email - University Rental Services", $emailBody);

            if ($emailResult['success']) {
                $success = 'Registration successful! A verification link has been sent to your email. Please check your inbox (and spam folder) and click the link to activate your account.';
            } else {
                $success = 'Registration successful! However, we could not send the verification email. Please contact the administrator to activate your account.';
                error_log("Verification email failed: " . $emailResult['message']);
            }
            
            // Clear form data after successful registration
            $form_name = '';
            $form_email = '';
        } else {
            $error = 'Registration failed. Please try again.';
        }
    }
    
    // Stay on register page
    $active_form = 'register';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>University Rental Services - Login & Register</title>
    <link rel="stylesheet" href="/mop_rental/assets/css/auth.css">
    <style>
        .field-error {
            color: #DC2626;
            font-size: 12px;
            margin-top: 5px;
            display: block;
        }
        .field-success {
            color: #10B981;
            font-size: 12px;
            margin-top: 5px;
            display: block;
        }
        .input-error {
            border: 1px solid #DC2626 !important;
            background-color: #FEF2F2 !important;
        }
        .input-success {
            border: 1px solid #10B981 !important;
            background-color: #F0FDF4 !important;
        }
    </style>
</head>
<body class="auth-page">
    <div class="auth-container">
        <div class="auth-left">
            <div class="brand-content">
                <div class="brand-icon">
                    <img src="/mop_rental/assets/images/logo.jpg" alt="University Rental Services">
                </div>
                <h1 class="brand-title">University Rental Services</h1>
                <p class="brand-description">Efficient university item management for students and staff.</p>
                
                <div class="feature-list">
                    <div class="feature-item">
                        <div class="feature-check">✓</div>
                        <span>Easy item borrowing</span>
                    </div>
                    <div class="feature-item">
                        <div class="feature-check">✓</div>
                        <span>Track your rentals</span>
                    </div>
                    <div class="feature-item">
                        <div class="feature-check">✓</div>
                        <span>Multiple categories</span>
                    </div>
                    <div class="feature-item">
                        <div class="feature-check">✓</div>
                        <span>Penalty management</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="auth-right">
            <div class="form-container">
                <div class="form-toggles">
                    <button class="toggle-btn <?php echo $active_form == 'login' ? 'active' : ''; ?>" onclick="showForm('login')">Login</button>
                    <button class="toggle-btn <?php echo $active_form == 'register' ? 'active' : ''; ?>" onclick="showForm('register')">Register</button>
                </div>

                <div id="login-form" class="auth-form" style="display: <?php echo $active_form == 'login' ? 'block' : 'none'; ?>">
                    <h2>Welcome Back</h2>
                    <p class="form-subtitle">Login to manage your item rentals</p>

                    <?php if ($error && $active_form == 'login'): ?>
                        <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
                    <?php endif; ?>

                    <form method="POST">
                        <div class="form-group">
                            <label>Email Address</label>
                            <input type="email" name="email" required placeholder="your@email.com">
                        </div>

                        <div class="form-group">
                            <label>Password</label>
                            <input type="password" name="password" required placeholder="••••••••">
                        </div>

                        <button type="submit" name="login" class="btn btn-primary">Login</button>
                    </form>
                </div>

                <div id="register-form" class="auth-form" style="display: <?php echo $active_form == 'register' ? 'block' : 'none'; ?>">
                    <h2>Create Account</h2>
                    <p class="form-subtitle">Join us to start borrowing items</p>

                    <?php if ($success): ?>
                        <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
                    <?php endif; ?>

                    <?php if ($error && $active_form == 'register'): ?>
                        <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
                    <?php endif; ?>

                    <form method="POST" id="registerForm">
                        <div class="form-group">
                            <label>Full Name</label>
                            <input type="text" name="name" id="name" required placeholder="Juan Dela Cruz" value="<?php echo htmlspecialchars($form_name); ?>" onkeyup="validateName()">
                            <small id="nameError" class="field-error" style="display: none;">Full name is required</small>
                            <small id="nameValid" class="field-success" style="display: none;">✓ Looks good</small>
                        </div>

                        <div class="form-group">
                            <label>Email Address</label>
                            <input type="email" name="email" id="email" required placeholder="juan@student.com" value="<?php echo htmlspecialchars($form_email); ?>" onkeyup="validateEmail()">
                            <small id="emailError" class="field-error" style="display: none;">Please enter a valid email address</small>
                            <small id="emailValid" class="field-success" style="display: none;">✓ Email format looks good</small>
                        </div>

                        <div class="form-group">
                            <label>Password</label>
                            <input type="password" name="password" id="password" required placeholder="Minimum 6 characters" onkeyup="validatePassword()">
                            <small id="passwordError" class="field-error" style="display: none;">Password must be at least 6 characters</small>
                            <small id="passwordValid" class="field-success" style="display: none;">✓ Password strength OK</small>
                        </div>

                        <div class="form-group">
                            <label>Confirm Password</label>
                            <input type="password" name="confirm_password" id="confirm_password" required placeholder="Re-enter password" onkeyup="validateConfirmPassword()">
                            <small id="confirmError" class="field-error" style="display: none;">Passwords do not match</small>
                            <small id="confirmValid" class="field-success" style="display: none;">✓ Passwords match</small>
                        </div>

                        <input type="hidden" name="role" value="student">

                        <button type="submit" name="register" class="btn btn-primary">Register Now</button>
                    </form>

                    <p class="form-footer">Already have an account? <a href="#" onclick="showForm('login'); return false;">Login here</a></p>
                </div>
            </div>
        </div>
    </div>

    <script>
        function showForm(form) {
            if (form === 'login') {
                document.getElementById('login-form').style.display = 'block';
                document.getElementById('register-form').style.display = 'none';
            } else {
                document.getElementById('login-form').style.display = 'none';
                document.getElementById('register-form').style.display = 'block';
            }
            
            const toggles = document.querySelectorAll('.toggle-btn');
            toggles.forEach(btn => {
                btn.classList.remove('active');
            });
            event.target.classList.add('active');
        }

        function validateName() {
            var name = document.getElementById('name').value;
            var errorSpan = document.getElementById('nameError');
            var validSpan = document.getElementById('nameValid');
            
            if (name.length > 0) {
                errorSpan.style.display = 'none';
                validSpan.style.display = 'inline';
                return true;
            } else {
                errorSpan.style.display = 'inline';
                validSpan.style.display = 'none';
                return false;
            }
        }

        function validateEmail() {
            var email = document.getElementById('email').value;
            var errorSpan = document.getElementById('emailError');
            var validSpan = document.getElementById('emailValid');
            var emailPattern = /^[^\s@]+@([^\s@]+\.)+[^\s@]+$/;
            
            if (email.length > 0) {
                if (emailPattern.test(email)) {
                    errorSpan.style.display = 'none';
                    validSpan.style.display = 'inline';
                    return true;
                } else {
                    errorSpan.style.display = 'inline';
                    validSpan.style.display = 'none';
                    return false;
                }
            } else {
                errorSpan.style.display = 'none';
                validSpan.style.display = 'none';
                return false;
            }
        }

        function validatePassword() {
            var password = document.getElementById('password').value;
            var errorSpan = document.getElementById('passwordError');
            var validSpan = document.getElementById('passwordValid');
            
            if (password.length >= 6) {
                errorSpan.style.display = 'none';
                validSpan.style.display = 'inline';
                return true;
            } else if (password.length > 0) {
                errorSpan.style.display = 'inline';
                validSpan.style.display = 'none';
                return false;
            } else {
                errorSpan.style.display = 'none';
                validSpan.style.display = 'none';
                return false;
            }
        }

        function validateConfirmPassword() {
            var password = document.getElementById('password').value;
            var confirm = document.getElementById('confirm_password').value;
            var errorSpan = document.getElementById('confirmError');
            var validSpan = document.getElementById('confirmValid');
            
            if (confirm.length > 0) {
                if (password === confirm) {
                    errorSpan.style.display = 'none';
                    validSpan.style.display = 'inline';
                    return true;
                } else {
                    errorSpan.style.display = 'inline';
                    validSpan.style.display = 'none';
                    return false;
                }
            } else {
                errorSpan.style.display = 'none';
                validSpan.style.display = 'none';
                return false;
            }
        }

        // Validate all fields on form submit
        var registerForm = document.getElementById('registerForm');
        if (registerForm) {
            registerForm.addEventListener('submit', function(e) {
                var isValid = true;
                
                if (!validateName()) isValid = false;
                if (!validateEmail()) isValid = false;
                if (!validatePassword()) isValid = false;
                if (!validateConfirmPassword()) isValid = false;
                
                if (!isValid) {
                    e.preventDefault();
                    alert('Please fix the errors above before submitting.');
                }
            });
        }
    </script>
</body>
</html>