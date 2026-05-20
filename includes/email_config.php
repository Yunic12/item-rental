<?php
// ============================================
// EMAIL CONFIGURATION - PRODUCTION READY
// ============================================

// Load PHPMailer classes
require_once __DIR__ . '/PHPMailer/Exception.php';
require_once __DIR__ . '/PHPMailer/PHPMailer.php';
require_once __DIR__ . '/PHPMailer/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

// ============================================
// SMTP SETTINGS - UPDATE WITH YOUR CREDENTIALS
// ============================================

define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 465);
define('SMTP_SECURE', PHPMailer::ENCRYPTION_SMTPS);
define('SMTP_AUTH', true);
define('SMTP_USERNAME', 'awiten.chosengrace@gmail.com');
define('SMTP_PASSWORD', 'bmuy dons cvab hqqr');
define('SMTP_FROM_EMAIL', 'awiten.chosengrace@gmail.com');
define('SMTP_FROM_NAME', 'University Rental Services');

// ============================================
// EMAIL SENDING FUNCTION
// ============================================

function sendEmail($to, $subject, $htmlBody, $altBody = '') {
    try {
        $mail = new PHPMailer(true);
        
        // Server settings - DEBUG OFF for production
        $mail->SMTPDebug = SMTP::DEBUG_OFF;
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = SMTP_AUTH;
        $mail->Username   = SMTP_USERNAME;
        $mail->Password   = SMTP_PASSWORD;
        $mail->SMTPSecure = SMTP_SECURE;
        $mail->Port       = SMTP_PORT;
        
        // Timeout settings
        $mail->Timeout = 30;
        
        // Recipients
        $mail->setFrom(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
        $mail->addAddress($to);
        
        // Content
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $htmlBody;
        $mail->AltBody = $altBody ?: strip_tags($htmlBody);
        
        $mail->send();
        
        // Log success (optional - remove if not needed)
        error_log("Email sent successfully to: $to - Subject: $subject");
        
        return ['success' => true, 'message' => 'Email sent'];
        
    } catch (Exception $e) {
        // Log error (optional - remove if not needed)
        error_log("Email failed to: $to - Error: {$mail->ErrorInfo}");
        
        return ['success' => false, 'message' => $mail->ErrorInfo];
    }
}

// ============================================
// EMAIL TEMPLATES
// ============================================

function getVerificationEmailTemplate($name, $verificationLink) {
    return "
    <!DOCTYPE html>
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: #1E3A5F; color: white; padding: 20px; text-align: center; border-radius: 10px 10px 0 0; }
            .content { padding: 20px; background: #f9f9f9; }
            .button { display: inline-block; padding: 12px 24px; background: #2A9D8F; color: white; text-decoration: none; border-radius: 5px; margin: 20px 0; }
            .footer { text-align: center; padding: 20px; font-size: 12px; color: #666; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h2>University Rental Services</h2>
            </div>
            <div class='content'>
                <h3>Welcome, {$name}!</h3>
                <p>Thank you for registering with the University Rental Services.</p>
                <p>Please verify your email address by clicking the button below:</p>
                <p style='text-align: center;'>
                    <a href='{$verificationLink}' class='button'>Verify Email Address</a>
                </p>
                <p>If the button doesn't work, copy and paste this link:</p>
                <p><small>{$verificationLink}</small></p>
                <p>If you didn't create this account, please ignore this email.</p>
                <p><strong>Note:</strong> This verification link expires in 24 hours.</p>
            </div>
            <div class='footer'>
                <p>&copy; " . date('Y') . " University Rental Services. All rights reserved.</p>
            </div>
        </div>
    </body>
    </html>
    ";
}

function getApprovalEmailTemplate($name, $itemName, $itemCode, $borrowDate, $returnDueDate, $price = 0) {
    $priceText = "";
    if ($price > 0) {
        $priceText = "<li><strong>Rental Price:</strong> ₱" . number_format($price, 2) . " (for 7 days)</li>";
    }
    
    return "
    <!DOCTYPE html>
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: #2A9D8F; color: white; padding: 20px; text-align: center; border-radius: 10px 10px 0 0; }
            .content { padding: 20px; background: #f9f9f9; }
            .info-box { background: #e8f4f2; padding: 15px; border-radius: 8px; margin: 15px 0; }
            .button { display: inline-block; padding: 12px 24px; background: #2A9D8F; color: white; text-decoration: none; border-radius: 5px; }
            .footer { text-align: center; padding: 20px; font-size: 12px; color: #666; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h2>Rent Request Approved!</h2>
            </div>
            <div class='content'>
                <h3>Dear {$name},</h3>
                <p>Good news! Your rent request has been <strong style='color: #2A9D8F;'>APPROVED</strong>.</p>
                
                <div class='info-box'>
                    <p><strong>Item Details:</strong></p>
                    <ul>
                        <li><strong>Item:</strong> {$itemName} ({$itemCode})</li>
                        <li><strong>Rent Date:</strong> {$borrowDate}</li>
                        <li><strong>Return Deadline:</strong> {$returnDueDate} <em>(within 7 days)</em></li>
                        {$priceText}
                    </ul>
                </div>
                
                <p><strong>Important Reminders:</strong></p>
                <ul>
                    <li>Thank you For Renting</li>
                    <li>Return the item on time to avoid penalties (₱5/day late fee)</li>
                    <li>Keep the item in good condition</li>
                </ul>
                
                <p style='text-align: center;'>
                    <a href='http://localhost/mop_rental/my_rentals.php' class='button'>View My Rentals</a>
                </p>
            </div>
            <div class='footer'>
                <p>University Rental Services | Rent responsibly, return on time</p>
            </div>
        </div>
    </body>
    </html>
    ";
}

function getRejectionEmailTemplate($name, $itemName, $itemCode, $reason = null) {
    $reasonText = $reason ? "<p><strong>Reason:</strong> {$reason}</p>" : "<p>The item may no longer be available or the request did not meet the requirements.</p>";
    
    return "
    <!DOCTYPE html>
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: #E76F51; color: white; padding: 20px; text-align: center; border-radius: 10px 10px 0 0; }
            .content { padding: 20px; background: #f9f9f9; }
            .button { display: inline-block; padding: 12px 24px; background: #1E3A5F; color: white; text-decoration: none; border-radius: 5px; }
            .footer { text-align: center; padding: 20px; font-size: 12px; color: #666; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h2>Rent Request Update</h2>
            </div>
            <div class='content'>
                <h3>Dear {$name},</h3>
                <p>We regret to inform you that your request to rent <strong>{$itemName} ({$itemCode})</strong> has been <strong style='color: #E76F51;'>REJECTED</strong>.</p>
                {$reasonText}
                <p>You can try renting another available item from our catalog.</p>
                
                <p style='text-align: center;'>
                    <a href='http://localhost/mop_rental/rent_item.php' class='button'>Browse Available Items</a>
                </p>
            </div>
            <div class='footer'>
                <p>University Rental Services | Questions? Contact the administrator</p>
            </div>
        </div>
    </body>
    </html>
    ";
}


function getReturnReminderTemplate($name, $itemName, $itemCode, $daysRemaining, $returnDate) {
    $urgency = $daysRemaining <= 1 ? "URGENT: " : "";
    $color = $daysRemaining <= 1 ? "#E76F51" : "#F4A261";
    
    return "
    <!DOCTYPE html>
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: {$color}; color: white; padding: 20px; text-align: center; border-radius: 10px 10px 0 0; }
            .content { padding: 20px; background: #f9f9f9; }
            .warning-box { background: #fff3e0; padding: 15px; border-left: 4px solid {$color}; margin: 15px 0; }
            .button { display: inline-block; padding: 12px 24px; background: {$color}; color: white; text-decoration: none; border-radius: 5px; }
            .footer { text-align: center; padding: 20px; font-size: 12px; color: #666; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h2>{$urgency}Return Reminder</h2>
            </div>
            <div class='content'>
                <h3>Dear {$name},</h3>
                <p>This is a reminder that your rented item is due for return soon.</p>
                
                <div class='warning-box'>
                    <p><strong>Item:</strong> {$itemName} ({$itemCode})</p>
                    <p><strong>Return Deadline:</strong> {$returnDate}</p>
                    <p><strong>Days Remaining:</strong> {$daysRemaining} day(s)</p>
                </div>
                
                <p><strong>Late Penalty:</strong> ₱5 per day after the deadline.</p>
                <p>Please return the item on time to avoid additional fees.</p>
                
                <p style='text-align: center;'>
                    <a href='http://localhost/mop_rental/my_rentals.php' class='button'>Request Return Now</a>
                </p>
            </div>
            <div class='footer'>
                <p>University Rental Services | Return items on time to avoid penalties</p>
            </div>
        </div>
    </body>
    </html>
    ";
}

function getOverdueEmailTemplate($name, $itemName, $itemCode, $daysOverdue, $borrowDate, $dueDate, $penaltyPerDay = 5) {
    $totalPenalty = $daysOverdue * $penaltyPerDay;
    
    return "
    <!DOCTYPE html>
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: #DC2626; color: white; padding: 20px; text-align: center; border-radius: 10px 10px 0 0; }
            .content { padding: 20px; background: #f9f9f9; }
            .warning-box { background: #FEE2E2; padding: 15px; border-left: 4px solid #DC2626; margin: 15px 0; }
            .penalty-box { background: #FFF3E0; padding: 15px; border-radius: 8px; margin: 15px 0; }
            .button { display: inline-block; padding: 12px 24px; background: #DC2626; color: white; text-decoration: none; border-radius: 5px; }
            .footer { text-align: center; padding: 20px; font-size: 12px; color: #666; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h2>OVERDUE NOTICE</h2>
            </div>
            <div class='content'>
                <h3>Dear {$name},</h3>
                <p>Your rented item is <strong style='color: #DC2626;'>{$daysOverdue} day(s) OVERDUE</strong>. Please return it immediately.</p>
                
                <div class='warning-box'>
                    <p><strong>Item:</strong> {$itemName} ({$itemCode})</p>
                    <p><strong>Rent Date:</strong> {$borrowDate}</p>
                    <p><strong>Due Date:</strong> {$dueDate}</p>
                    <p><strong>Days Overdue:</strong> {$daysOverdue} days</p>
                </div>
                
                <div class='penalty-box'>
                    <p><strong>Penalty Calculation:</strong></p>
                    <ul>
                        <li>Penalty Rate: ₱{$penaltyPerDay}/day</li>
                        <li>Days Overdue: {$daysOverdue}</li>
                        <li><strong>Total Penalty So Far: ₱" . number_format($totalPenalty, 2) . "</strong></li>
                    </ul>
                    <p><em>Penalty continues to increase until item is returned.</em></p>
                </div>
                
                <p><strong>Action Required:</strong></p>
                <p>Please return the item to the office immediately to avoid additional penalties.</p>
                
                <p style='text-align: center;'>
                    <a href='http://localhost/mop_rental/my_rentals.php' class='button'>Request Return Now</a>
                </p>
            </div>
            <div class='footer'>
                <p>University Rental Services | Return overdue items immediately</p>
                <p>Contact the administrator if you have any concerns.</p>
            </div>
        </div>
    </body>
    </html>
    ";
}


function getReturnConfirmationTemplate($name, $itemName, $itemCode, $returnDate, $condition, $penaltyAmount = 0) {
    $penaltySection = "";
    if ($penaltyAmount > 0) {
        $penaltySection = "
        <div class='penalty-box' style='background: #FEE2E2; padding: 15px; border-radius: 8px; margin: 15px 0;'>
            <p><strong>Penalty Information:</strong></p>
            <ul>
                <li>Penalty Amount: ₱" . number_format($penaltyAmount, 2) . "</li>
                <li>Status: <strong style='color: #E76F51;'>UNPAID</strong></li>
            </ul>
            <p>Please pay the penalty at the office.</p>
        </div>
        ";
    }
    
    $conditionMessage = "";
    if ($condition == 'good') {
        $conditionMessage = "Item was returned in GOOD condition. No penalty applied.";
    } elseif ($condition == 'dirty') {
        $conditionMessage = "Item was returned DIRTY. It will be cleaned before next use. No penalty applied.";
    } elseif ($condition == 'damaged') {
        $conditionMessage = "Item was returned DAMAGED. A penalty has been applied.";
    }
    
    return "
    <!DOCTYPE html>
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: #2A9D8F; color: white; padding: 20px; text-align: center; border-radius: 10px 10px 0 0; }
            .content { padding: 20px; background: #f9f9f9; }
            .info-box { background: #e8f4f2; padding: 15px; border-radius: 8px; margin: 15px 0; }
            .footer { text-align: center; padding: 20px; font-size: 12px; color: #666; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h2>Return Confirmation</h2>
            </div>
            <div class='content'>
                <h3>Dear {$name},</h3>
                <p>Your returned item has been <strong>processed by the administrator</strong>.</p>
                
                <div class='info-box'>
                    <p><strong>Item:</strong> {$itemName} ({$itemCode})</p>
                    <p><strong>Return Date:</strong> {$returnDate}</p>
                    <p><strong>Condition:</strong> " . ucfirst($condition) . "</p>
                </div>
                
                <p>{$conditionMessage}</p>
                {$penaltySection}
                
                <p>Thank you for using University Rental Services!</p>
                
                <p style='text-align: center;'>
                    <a href='http://localhost/mop_rental/my_rentals.php' class='button' style='display: inline-block; padding: 12px 24px; background: #2A9D8F; color: white; text-decoration: none; border-radius: 5px;'>View Rental History</a>
                </p>
            </div>
            <div class='footer'>
                <p>University Rental Services | Rent responsibly, return on time</p>
            </div>
        </div>
    </body>
    </html>
    ";
}


?>