<?php
require_once 'includes/db_connect.php';
require_once 'includes/session.php';

$message = '';
$messageType = '';

$token = $_GET['token'] ?? '';

if (empty($token)) {
    $message = 'Invalid verification link.';
    $messageType = 'error';
} else {
    $stmt = $pdo->prepare("SELECT id, name, email FROM users WHERE verification_token = ? AND token_expires > NOW() AND email_verified = 0");
    $stmt->execute([$token]);
    $user = $stmt->fetch();
    
    if ($user) {
        $update = $pdo->prepare("UPDATE users SET email_verified = 1, verification_token = NULL, token_expires = NULL WHERE id = ?");
        if ($update->execute([$user['id']])) {
            $message = "Email verified successfully! You can now login.";
            $messageType = 'success';
        } else {
            $message = "Verification failed. Please try again.";
            $messageType = 'error';
        }
    } else {
        $message = "Invalid or expired verification link. Please register again or contact support.";
        $messageType = 'error';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Email Verification - University Rental Services</title>
    <link rel="stylesheet" href="/mop_rental/assets/css/auth.css">
    <style>
        /* Override for full-width centered container */
        .verify-container {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 12px;
            padding: 40px;
            text-align: center;
            max-width: 500px;
            width: 90%;
            margin: 0 auto;
        }
        .verify-container img {
            height: 60px;
            margin-bottom: 20px;
        }
        .verify-container h1 {
            color: #004F9F;
            margin-bottom: 20px;
        }
        .verify-container .btn {
            display: inline-block;
            width: auto;
            margin-top: 20px;
            text-decoration: none;
        }
    </style>
</head>
<body class="auth-page">
    <div class="verify-container">
        <img src="/mop_rental/assets/images/logo.jpg" alt="University Rental Services">
        <h1>Email Verification</h1>
        <div class="alert alert-<?php echo $messageType == 'success' ? 'success' : 'error'; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
        <a href="/mop_rental/index.php" class="btn btn-primary">Go to Login</a>
    </div>
</body>
</html>