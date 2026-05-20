<?php
require_once 'includes/email_config.php';

echo "<h1>Email Test</h1>";

// Replace with your email to test
$testEmail = 'awiten.chosengrace@gmail.com';  // CHANGE THIS to your email

echo "<p>Sending test email to: {$testEmail}</p>";

$result = sendEmail(
    $testEmail,
    'SMTP Test - Dorm Rental System',
    '<h1>✅ Test Successful!</h1>
     <p>Your SMTP configuration is working correctly.</p>
     <p>You can now use email notifications in the Dorm Item Rental System.</p>
     <hr>
     <p><small>Sent from: ' . SMTP_USERNAME . '</small></p>'
);

if ($result['success']) {
    echo "<p style='color: green;'>✅ Email sent successfully! Check your inbox.</p>";
} else {
    echo "<p style='color: red;'>❌ Failed: " . htmlspecialchars($result['message']) . "</p>";
    echo "<h3>Troubleshooting Tips:</h3>";
    echo "<ul>";
    echo "<li>Check SMTP_USERNAME and SMTP_PASSWORD in email_config.php</li>";
    echo "<li>For Gmail, make sure you're using an <strong>App Password</strong>, not your regular password</li>";
    echo "<li>Enable 2-Step Verification on your Google account first</li>";
    echo "<li>Check if your hosting provider allows outbound SMTP connections</li>";
    echo "</ul>";
}
?>