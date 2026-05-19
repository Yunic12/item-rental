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

$active_form = 'login'; // login or register
$error = '';
$success = '';

// Handle Login
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    
    if (!empty($email) && !empty($password)) {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        // FIXED: Proper password verification for all cases
        if ($user) {
            // Check if password matches (handles both hashed and plain text for existing users)
            $password_valid = false;
            
            // If password is hashed (starts with $2y$)
            if (str_starts_with($user['password'], '$2y$')) {
                $password_valid = password_verify($password, $user['password']);
            } else {
                // For plain text passwords (existing users like juan@gmail.com, admin@gmail.com)
                $password_valid = ($password === $user['password']);
            }
            
            if ($password_valid) {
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
            } else {
                $error = 'Invalid email or password';
            }
        } else {
            $error = 'Invalid email or password';
        }
    } else {
        $error = 'Please fill in all fields';
    }
}

// Handle Registration
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $role = 'student'; // Force role to student for security
    
    // Validation
    if (empty($name) || empty($email) || empty($password)) {
        $error = 'Please fill in all fields';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters';
    } else {
        // Check if email already exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $error = 'Email already registered';
        } else {
            // FIXED: Properly hash passwords for new users
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
            if ($stmt->execute([$name, $email, $hashed_password, $role])) {
                $success = 'Registration successful! Please login.';
                $active_form = 'login';
            } else {
                $error = 'Registration failed. Please try again.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Item Rental System - Login & Register</title>
    <link rel="stylesheet" href="/mop_rental/assets/css/style.css">
</head>
<body class="auth-page">
    <div class="auth-container">
        <!-- Left Panel - Branding Section -->
        <div class="auth-left">
            <div class="brand-content">
                <div class="brand-icon">
                    <span class="brand-logo">R</span>
                </div>
                <h1 class="brand-title">Dorm Item Rental</h1>
                <p class="brand-description">Efficient dormitory item management for students and staff.</p>
                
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

        <!-- Right Panel - Form Section -->
        <div class="auth-right">
            <div class="form-container">
                <!-- Toggle Buttons -->
                <div class="form-toggles">
                    <button class="toggle-btn <?php echo $active_form == 'login' ? 'active' : ''; ?>" onclick="showForm('login')">Login</button>
                    <button class="toggle-btn <?php echo $active_form == 'register' ? 'active' : ''; ?>" onclick="showForm('register')">Register</button>
                </div>

                <!-- Login Form -->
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

                        <button type="submit" name="login" class="btn btn-primary btn-block">Login</button>
                    </form>

                    <div class="demo-credentials">
                        <p><strong>Demo Accounts:</strong></p>
                        <p>Student: juan@student.com / password123</p>
                        <p>Admin: admin@dorm.com / password123</p>
                    </div>
                </div>

                <!-- Register Form -->
                <div id="register-form" class="auth-form" style="display: <?php echo $active_form == 'register' ? 'block' : 'none'; ?>">
                    <h2>Create Account</h2>
                    <p class="form-subtitle">Join us to start borrowing items</p>

                    <?php if ($error && $active_form == 'register'): ?>
                        <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
                    <?php endif; ?>

                    <?php if ($success): ?>
                        <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
                    <?php endif; ?>

                    <form method="POST">
                        <div class="form-group">
                            <label>Full Name</label>
                            <input type="text" name="name" required placeholder="Juan Dela Cruz">
                        </div>

                        <div class="form-group">
                            <label>Email Address</label>
                            <input type="email" name="email" required placeholder="juan@student.com">
                        </div>

                        <div class="form-group">
                            <label>Password</label>
                            <input type="password" name="password" required placeholder="Minimum 6 characters">
                        </div>

                        <div class="form-group">
                            <label>Confirm Password</label>
                            <input type="password" name="confirm_password" required placeholder="Re-enter password">
                        </div>

                        <input type="hidden" name="role" value="student">

                        <button type="submit" name="register" class="btn btn-primary btn-block">Register Now</button>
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
    </script>
</body>
</html>