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
$overdueSent = 0;

function sendOverdueNotification($rental, $daysOverdue) {
    $dueDate = date('F d, Y', strtotime($rental['borrow_date'] . ' + 7 days'));
    $borrowDate = date('F d, Y', strtotime($rental['borrow_date']));
    
    $emailBody = getOverdueEmailTemplate(
        $rental['user_name'],
        $rental['item_name'],
        $rental['item_code'],
        $daysOverdue,
        $borrowDate,
        $dueDate,
        5  // 5 petot
    );
    
    return sendEmail($rental['email'], "URGENT: Overdue Item - {$rental['item_name']}", $emailBody);
}

// Handle manual trigger
if (isset($_POST['send_overdue'])) {
    $stmt = $pdo->prepare("
        SELECT r.*, u.name as user_name, u.email, i.item_name, i.item_code,
               DATEDIFF(CURDATE(), DATE_ADD(r.borrow_date, INTERVAL 7 DAY)) as days_overdue
        FROM rentals r 
        JOIN users u ON r.user_id = u.id 
        JOIN items i ON r.item_id = i.id 
        WHERE r.status = 'approved' 
        AND r.return_date IS NULL
        AND DATE_ADD(r.borrow_date, INTERVAL 7 DAY) < CURDATE()
        ORDER BY days_overdue DESC
    ");
    $stmt->execute();
    $overdue_rentals = $stmt->fetchAll();
    
    foreach ($overdue_rentals as $rental) {
        $daysOverdue = $rental['days_overdue'];
        $result = sendOverdueNotification($rental, $daysOverdue);
        if ($result['success']) {
            $overdueSent++;
        }
    }
    
    if ($overdueSent > 0) {
        $message = "Sent {$overdueSent} overdue notification(s) to students.";
        $messageType = 'success';
    } else {
        $message = "No overdue rentals found. All items are on time!";
        $messageType = 'warning';
    }
}

// Get overdue rentals for display
$stmt = $pdo->prepare("
    SELECT r.*, u.name as user_name, u.email, i.item_name, i.item_code,
           DATEDIFF(CURDATE(), DATE_ADD(r.borrow_date, INTERVAL 7 DAY)) as days_overdue,
           DATE_ADD(r.borrow_date, INTERVAL 7 DAY) as due_date
    FROM rentals r 
    JOIN users u ON r.user_id = u.id 
    JOIN items i ON r.item_id = i.id 
    WHERE r.status = 'approved' 
    AND r.return_date IS NULL
    AND DATE_ADD(r.borrow_date, INTERVAL 7 DAY) < CURDATE()
    ORDER BY days_overdue DESC
");
$stmt->execute();
$overdue_rentals_list = $stmt->fetchAll();

// Calculate total overdue amount
$total_overdue_penalty = 0;
foreach ($overdue_rentals_list as $rental) {
    $total_overdue_penalty += $rental['days_overdue'] * 5;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>University Rental Services - Overdue Notifications</title>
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
        .btn-danger {
            background: #DC2626;
            color: white;
            padding: 10px 24px;
            border-radius: 8px;
            border: none;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }
        .btn-danger:hover {
            background: #B91C1C;
            transform: translateY(-1px);
        }
        .info-card {
            background: #FEE2E2;
            border-radius: 12px;
            padding: 20px;
            margin-top: 20px;
        }
        .info-card h3 {
            color: #991B1B;
            margin-bottom: 12px;
            font-size: 16px;
        }
        .info-card ul {
            margin-left: 20px;
            line-height: 1.8;
            color: #7F1D1D;
        }
        .action-card {
            background: #FEE2E2;
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 30px;
            text-align: center;
            border: 1px solid #FECACA;
        }
        .action-card h3 {
            color: #991B1B;
            margin-bottom: 8px;
        }
        .action-card p {
            color: #7F1D1D;
            margin-bottom: 16px;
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
            <a href="send_reminders.php" class="tab-link-admin">Reminders</a>
            <a href="send_overdue_notifications.php" class="tab-link-admin active">Overdue</a>
            <a href="manage_penalties.php" class="tab-link-admin">Penalties</a>
            <a href="all_rentals.php" class="tab-link-admin">Rental History</a>
        </div>

        <div class="content-wrapper">
            <h1 class="page-title">Overdue Notifications</h1>

            <?php if ($message): ?>
                <div class="alert alert-<?php echo $messageType == 'success' ? 'success' : 'warning'; ?>">
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>

            <!-- Stats Grid - Single Full Width Card -->
            <div class="stats-grid" style="grid-template-columns: 1fr;">
                <div class="stat-card red">
                    <div class="stat-value"><?php echo count($overdue_rentals_list); ?></div>
                    <div class="stat-label">Overdue Rentals</div>
                    <div class="stat-link">₱<?php echo number_format($total_overdue_penalty, 2); ?> total penalties</div>
                </div>
            </div>

            <!-- Action Card -->
            <div class="action-card">
                <h3>Send Overdue Notifications</h3>
                <p>This will send URGENT emails to students with overdue items (8+ days).</p>
                <form method="POST">
                    <button type="submit" name="send_overdue" class="btn-danger">Send Overdue Notifications Now</button>
                </form>
            </div>

            <!-- Overdue Rentals Table -->
            <div class="table-container">
                <h3 style="background: #FEE2E2; color: #DC2626;">Overdue Rentals (<?php echo count($overdue_rentals_list); ?>)</h3>
                <?php if (count($overdue_rentals_list) > 0): ?>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Email</th>
                                <th>Item</th>
                                <th>Borrow Date</th>
                                <th>Due Date</th>
                                <th>Days Overdue</th>
                                <th>Est. Penalty</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($overdue_rentals_list as $rental): ?>
                                <?php 
                                $dueDate = date('M d, Y', strtotime($rental['due_date']));
                                $penalty = $rental['days_overdue'] * 5;
                                ?>
                                <tr style="background: #FEF2F2;">
                                    <td><strong><?php echo htmlspecialchars($rental['user_name']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($rental['email']); ?></td>
                                    <td><?php echo htmlspecialchars($rental['item_name']); ?> <small>(<?php echo htmlspecialchars($rental['item_code']); ?>)</small></td>
                                    <td><?php echo date('M d, Y', strtotime($rental['borrow_date'])); ?></td>
                                    <td><?php echo $dueDate; ?></td>
                                    <td><span style="color: #DC2626; font-weight: bold;"><?php echo $rental['days_overdue']; ?> days</span></td>
                                    <td><span style="color: #DC2626; font-weight: bold;">₱<?php echo number_format($penalty, 2); ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="empty-state">No overdue rentals! All items are on time.</div>
                <?php endif; ?>
            </div>

            <!-- Instructions Card -->
            <div class="info-card">
                <h3>How Overdue Notifications Work</h3>
                <ul>
                    <li>Items become <strong>"overdue"</strong> after 7 days from borrow date</li>
                    <li>Click <strong>"Send Overdue Notifications"</strong> to email students with overdue items</li>
                    <li>Emails include: days overdue, estimated penalty (₱5/day)</li>
                    <li>Run this daily to keep students informed</li>
                </ul>
                <p style="margin-top: 12px; color: #991B1B;"><strong>Note:</strong> Penalties continue to accumulate until the item is returned.</p>
            </div>

            <div class="footer-admin">
                <p>University Rental Services | Admin Panel</p>
            </div>
        </div>
    </div>
</body>
</html>