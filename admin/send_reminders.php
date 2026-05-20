<?php
require_once '../includes/db_connect.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';
require_once '../includes/email_config.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('../index.php');
}

$message = '';
$messageType = '';
$remindersSent = 0;

function sendReturnReminder($rental, $daysRemaining) {
    $returnDate = date('F d, Y', strtotime($rental['borrow_date'] . ' + 7 days'));
    $subject = $daysRemaining <= 1 ? "URGENT: Return Due Tomorrow!" : "Return Reminder: Due in {$daysRemaining} days";
    
    $emailBody = getReturnReminderTemplate(
        $rental['user_name'],
        $rental['item_name'],
        $rental['item_code'],
        $daysRemaining,
        $returnDate
    );
    
    return sendEmail($rental['email'], $subject, $emailBody);
}

// Handle manual trigger
if (isset($_POST['send_reminders'])) {
    $stmt = $pdo->prepare("
        SELECT r.*, u.name as user_name, u.email, i.item_name, i.item_code 
        FROM rentals r 
        JOIN users u ON r.user_id = u.id 
        JOIN items i ON r.item_id = i.id 
        WHERE r.status = 'approved' 
        AND r.return_date IS NULL
        AND r.borrow_date <= DATE_SUB(CURDATE(), INTERVAL 5 DAY)
        AND r.borrow_date >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
    ");
    $stmt->execute();
    $rentals = $stmt->fetchAll();
    
    foreach ($rentals as $rental) {
        $borrowDate = new DateTime($rental['borrow_date']);
        $today = new DateTime();
        $daysPassed = $today->diff($borrowDate)->days;
        $daysRemaining = 7 - $daysPassed;
        
        if ($daysRemaining <= 2 && $daysRemaining > 0) {
            $result = sendReturnReminder($rental, $daysRemaining);
            if ($result['success']) {
                $remindersSent++;
            }
        }
    }
    
    if ($remindersSent > 0) {
        $message = "Sent {$remindersSent} reminder(s) to students.";
        $messageType = 'success';
    } else {
        $message = "No upcoming due dates found. No reminders sent.";
        $messageType = 'warning';
    }
}

// Get rentals that are due soon
$stmt = $pdo->prepare("
    SELECT r.*, u.name as user_name, u.email, i.item_name, i.item_code,
           DATEDIFF(DATE_ADD(r.borrow_date, INTERVAL 7 DAY), CURDATE()) as days_remaining
    FROM rentals r 
    JOIN users u ON r.user_id = u.id 
    JOIN items i ON r.item_id = i.id 
    WHERE r.status = 'approved' 
    AND r.return_date IS NULL
    AND r.borrow_date <= DATE_SUB(CURDATE(), INTERVAL 5 DAY)
    ORDER BY days_remaining ASC
");
$stmt->execute();
$upcoming_rentals = $stmt->fetchAll();

// Calculate statistics
$urgent_count = 0;
$regular_count = 0;
foreach ($upcoming_rentals as $rental) {
    if ($rental['days_remaining'] == 1) {
        $urgent_count++;
    } elseif ($rental['days_remaining'] == 2) {
        $regular_count++;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>University Rental Services - Send Reminders</title>
    <link rel="stylesheet" href="../assets/css/admin.css">
    <style>
        .alert-warning {
            background: #FEF3C7;
            color: #92400E;
            border: 1px solid #FDE68A;
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .btn-warning-custom {
            background: #F59E0B;
            color: white;
            padding: 10px 24px;
            border-radius: 8px;
            border: none;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }
        .btn-warning-custom:hover {
            background: #D97706;
            transform: translateY(-1px);
        }
        .action-card {
            background: #FEF3C7;
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 30px;
            text-align: center;
            border: 1px solid #FDE68A;
        }
        .action-card h3 {
            color: #92400E;
            margin-bottom: 8px;
        }
        .action-card p {
            color: #78350F;
            margin-bottom: 16px;
        }
        .info-card {
            background: #DBEAFE;
            border-radius: 12px;
            padding: 20px;
            margin-top: 20px;
        }
        .info-card h3 {
            color: #1E40AF;
            margin-bottom: 12px;
            font-size: 16px;
        }
        .info-card ul {
            margin-left: 20px;
            line-height: 1.8;
            color: #1E3A5F;
        }
    </style>
</head>
<body class="admin-body">
    <div class="admin-wrapper">
        <div class="top-bar-admin">
            <div class="logo-area-admin">
                <img src="../assets/images/logo.jpg" alt="University Rental Services">
                <h1>University Rental Services</h1>
            </div>
            <div class="user-area-admin">
                <div class="user-greeting-admin">
                    <div class="user-name-admin"><?php echo htmlspecialchars($_SESSION['user_name']); ?></div>
                    <div class="user-role-admin">Administrator</div>
                </div>
                <a href="../logout.php" class="logout-btn-admin">Logout</a>
            </div>
        </div>

        <div class="tab-bar-admin">
            <a href="dashboard.php" class="tab-link-admin">Dashboard</a>
            <a href="manage_items.php" class="tab-link-admin">Manage Items</a>
            <a href="manage_rentals.php" class="tab-link-admin">Manage Rentals</a>
            <a href="process_return.php" class="tab-link-admin">Process Returns</a>
            <a href="send_reminders.php" class="tab-link-admin active">Reminders</a>
            <a href="send_overdue_notifications.php" class="tab-link-admin">Overdue</a>
            <a href="manage_penalties.php" class="tab-link-admin">Penalties</a>
            <a href="all_rentals.php" class="tab-link-admin">Rental History</a>
        </div>

        <div class="content-wrapper">
            <h1 class="page-title">Send Return Reminders</h1>

            <?php if ($message): ?>
                <div class="alert alert-<?php echo $messageType == 'success' ? 'success' : 'warning'; ?>">
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>

            <!-- Stats Grid - Two Cards -->
            <div class="stats-grid" style="grid-template-columns: repeat(2, 1fr);">
                <div class="stat-card yellow">
                    <div class="stat-value"><?php echo $urgent_count; ?></div>
                    <div class="stat-label">Urgent (Due Tomorrow)</div>
                    <div class="stat-link">Need immediate action</div>
                </div>
                <div class="stat-card blue">
                    <div class="stat-value"><?php echo $regular_count; ?></div>
                    <div class="stat-label">Regular (Due in 2 days)</div>
                    <div class="stat-link">Send reminder today</div>
                </div>
            </div>

            <!-- Action Card -->
            <div class="action-card">
                <h3>Send Return Reminders</h3>
                <p>This will send email reminders to students whose items are due in 1-2 days.</p>
                <form method="POST">
                    <button type="submit" name="send_reminders" class="btn-warning-custom">Send Reminders Now</button>
                </form>
            </div>

            <!-- Upcoming Rentals Table -->
            <div class="table-container">
                <h3>Rentals Due Soon (<?php echo count($upcoming_rentals); ?>)</h3>
                <?php if (count($upcoming_rentals) > 0): ?>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Item</th>
                                <th>Borrow Date</th>
                                <th>Due Date</th>
                                <th>Days Remaining</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($upcoming_rentals as $rental): ?>
                                <?php 
                                $dueDate = date('M d, Y', strtotime($rental['borrow_date'] . ' + 7 days'));
                                $daysRemaining = $rental['days_remaining'];
                                $rowClass = $daysRemaining <= 1 ? 'style="background: #FEF2F2;"' : '';
                                ?>
                                <tr <?php echo $rowClass; ?>>
                                    <td><strong><?php echo htmlspecialchars($rental['user_name']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($rental['item_name']); ?> <small>(<?php echo htmlspecialchars($rental['item_code']); ?>)</small></td>
                                    <td><?php echo date('M d, Y', strtotime($rental['borrow_date'])); ?></td>
                                    <td><?php echo $dueDate; ?></td>
                                    <td>
                                        <?php if ($daysRemaining <= 0): ?>
                                            <span style="color: #DC2626; font-weight: bold;">OVERDUE!</span>
                                        <?php elseif ($daysRemaining == 1): ?>
                                            <span style="color: #E76F51; font-weight: bold;">Tomorrow!</span>
                                        <?php else: ?>
                                            <span style="color: #10B981;"><?php echo $daysRemaining; ?> days</span>
                                        <?php endif; ?>
                                     </div>
                                    <td><?php echo getRentalStatusBadge($rental['status']); ?></div>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="empty-state">No upcoming due dates. All rentals are on track!</div>
                <?php endif; ?>
            </div>

            <!-- Instructions Card -->
            <div class="info-card">
                <h3>How It Works</h3>
                <ul>
                    <li>Click <strong>"Send Reminders Now"</strong> to email students whose items are due in 1-2 days</li>
                    <li>Students with <strong>1 day remaining</strong> get an URGENT email</li>
                    <li>Students with <strong>2 days remaining</strong> get a regular reminder</li>
                    <li>Run this daily to keep students notified</li>
                </ul>
            </div>

            <div class="footer-admin">
                <p>University Rental Services | Admin Panel</p>
            </div>
        </div>
    </div>
</body>
</html>