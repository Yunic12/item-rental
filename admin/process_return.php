<?php
require_once '../includes/db_connect.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';
require_once '../includes/email_config.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('../index.php');
}

$success = '';
$error = '';

// Process return with condition
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['process_return'])) {
    $rental_id = $_POST['rental_id'];
    $condition = $_POST['condition'];
    $penalty_amount = $_POST['penalty_amount'] ?? 0;
    
    $stmt = $pdo->prepare("SELECT * FROM rentals WHERE id = ? AND status = 'approved' AND return_date IS NULL");
    $stmt->execute([$rental_id]);
    $rental = $stmt->fetch();
    
    if ($rental) {
        $stmt = $pdo->prepare("UPDATE rentals SET status = 'returned', return_date = CURDATE() WHERE id = ?");
        $stmt->execute([$rental_id]);
        
        if ($condition == 'good') {
            $stmt = $pdo->prepare("UPDATE items SET status = 'available' WHERE id = ?");
            $stmt->execute([$rental['item_id']]);
            $success = "Item returned successfully. Status: Good.";
        } elseif ($condition == 'dirty') {
            $stmt = $pdo->prepare("UPDATE items SET status = 'available' WHERE id = ?");
            $stmt->execute([$rental['item_id']]);
            $success = "Item returned successfully. Status: Dirty (will be cleaned).";
        } elseif ($condition == 'damaged') {
            $stmt = $pdo->prepare("UPDATE items SET status = 'damaged' WHERE id = ?");
            $stmt->execute([$rental['item_id']]);
            
            if ($penalty_amount > 0) {
                $stmt = $pdo->prepare("INSERT INTO penalties (rental_id, amount, reason, paid) VALUES (?, ?, ?, 'no')");
                $stmt->execute([$rental_id, $penalty_amount, 'Damaged item']);
                $success = "Item marked as damaged. Penalty of ₱" . number_format($penalty_amount, 2) . " added.";
            } else {
                $success = "Item marked as damaged. No penalty added.";
            }
        }
        
        // Send return confirmation email
        $stmt = $pdo->prepare("
            SELECT r.*, u.name as user_name, u.email, i.item_name, i.item_code 
            FROM rentals r 
            JOIN users u ON r.user_id = u.id 
            JOIN items i ON r.item_id = i.id 
            WHERE r.id = ?
        ");
        $stmt->execute([$rental_id]);
        $rental_info = $stmt->fetch();
        
        $returnDate = date('F d, Y');
        $emailBody = getReturnConfirmationTemplate(
            $rental_info['user_name'],
            $rental_info['item_name'],
            $rental_info['item_code'],
            $returnDate,
            $condition,
            $penalty_amount
        );
        
        sendEmail($rental_info['email'], "Return Confirmation - {$rental_info['item_name']}", $emailBody);
        
    } else {
        $error = "Rental not found or already processed.";
    }
}

// Get pending returns
$stmt = $pdo->query("
    SELECT r.*, u.name as user_name, u.email, i.item_code, i.item_name, i.category 
    FROM rentals r 
    JOIN users u ON r.user_id = u.id 
    JOIN items i ON r.item_id = i.id 
    WHERE r.status = 'approved' 
    AND r.return_date IS NULL
    ORDER BY r.borrow_date ASC
");
$pending_returns = $stmt->fetchAll();

// Calculate statistics
$total_pending = count($pending_returns);

// Get recently processed returns
$stmt = $pdo->query("
    SELECT r.*, u.name as user_name, i.item_code, i.item_name, i.category, p.amount as penalty_amount, p.paid 
    FROM rentals r 
    JOIN users u ON r.user_id = u.id 
    JOIN items i ON r.item_id = i.id 
    LEFT JOIN penalties p ON r.id = p.rental_id
    WHERE r.status = 'returned' 
    ORDER BY r.return_date DESC 
    LIMIT 10
");
$recent_returns = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>University Rental Services - Process Returns</title>
    <link rel="stylesheet" href="../assets/css/admin.css">
    <style>
        .alert-success {
            background: #D1FAE5;
            color: #065F46;
            border: 1px solid #A7F3D0;
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .alert-error {
            background: #FEE2E2;
            color: #DC2626;
            border: 1px solid #FECACA;
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .btn-sm {
            padding: 6px 12px;
            font-size: 12px;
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
        .condition-select {
            padding: 6px 10px;
            border-radius: 6px;
            border: 1px solid var(--light-silver);
            background: white;
        }
        .penalty-input {
            width: 110px;
            padding: 6px 10px;
            border-radius: 6px;
            border: 1px solid var(--light-silver);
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
            <a href="process_return.php" class="tab-link-admin active">Process Returns</a>
            <a href="send_reminders.php" class="tab-link-admin">Reminders</a>
            <a href="send_overdue_notifications.php" class="tab-link-admin">Overdue</a>
            <a href="manage_penalties.php" class="tab-link-admin">Penalties</a>
            <a href="all_rentals.php" class="tab-link-admin">Rental History</a>
        </div>

        <div class="content-wrapper">
            <h1 class="page-title">Process Returns</h1>

            <?php if ($success): ?>
                <div class="alert-success"><?php echo $success; ?></div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert-error"><?php echo $error; ?></div>
            <?php endif; ?>

            <!-- Stats Grid - Single Full Width Card -->
            <div class="stats-grid" style="grid-template-columns: 1fr;">
                <div class="stat-card yellow">
                    <div class="stat-value"><?php echo $total_pending; ?></div>
                    <div class="stat-label">Ready for Return</div>
                    <div class="stat-link">Active rentals awaiting return</div>
                </div>
            </div>

            <!-- Active Rentals Table -->
            <div class="table-container">
                <h3 style="background: #FEF3C7; color: #92400E;">Active Rentals - Ready for Return (<?php echo count($pending_returns); ?>)</h3>
                <?php if (count($pending_returns) > 0): ?>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Email</th>
                                <th>Item Code</th>
                                <th>Item Name</th>
                                <th>Category</th>
                                <th>Borrow Date</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($pending_returns as $rental): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($rental['user_name']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($rental['email']); ?></td>
                                    <td><?php echo htmlspecialchars($rental['item_code']); ?></td>
                                    <td><?php echo htmlspecialchars($rental['item_name']); ?></td>
                                    <td><?php echo getCategoryBadge($rental['category']); ?></small></td>
                                    <td><?php echo date('M d, Y', strtotime($rental['borrow_date'])); ?></td>
                                    <td>
                                        <form method="POST" style="display: flex; gap: 8px; flex-wrap: wrap; align-items: center;">
                                            <input type="hidden" name="rental_id" value="<?php echo $rental['id']; ?>">
                                            <select name="condition" class="condition-select" required>
                                                <option value="">Select</option>
                                                <option value="good">Good</option>
                                                <option value="dirty">Dirty</option>
                                                <option value="damaged">Damaged</option>
                                            </select>
                                            <input type="number" name="penalty_amount" placeholder="Penalty ₱" step="0.01" class="penalty-input">
                                            <button type="submit" name="process_return" class="btn btn-primary btn-sm">Process</button>
                                        </form>
                                     </div>
                                <tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="empty-state">No pending returns. All items are on time!</div>
                <?php endif; ?>
            </div>

            <!-- Recently Processed Returns Table -->
            <div class="table-container">
                <h3 style="background: #D1FAE5; color: #065F46;">Recently Processed Returns (<?php echo count($recent_returns); ?>)</h3>
                <?php if (count($recent_returns) > 0): ?>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Item Code</th>
                                <th>Item Name</th>
                                <th>Category</th>
                                <th>Borrow Date</th>
                                <th>Return Date</th>
                                <th>Penalty</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_returns as $rental): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($rental['user_name']); ?></td>
                                    <td><?php echo htmlspecialchars($rental['item_code']); ?></td>
                                    <td><?php echo htmlspecialchars($rental['item_name']); ?></td>
                                    <td><?php echo getCategoryBadge($rental['category']); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($rental['borrow_date'])); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($rental['return_date'])); ?></td>
                                    <td>
                                        <?php if ($rental['penalty_amount'] > 0): ?>
                                            <span style="color: #DC2626; font-weight: bold;">₱<?php echo number_format($rental['penalty_amount'], 2); ?></span>
                                            <span class="badge <?php echo $rental['paid'] == 'yes' ? 'badge-approved' : 'badge-damaged'; ?>" style="margin-left: 5px;">
                                                <?php echo $rental['paid'] == 'yes' ? 'Paid' : 'Unpaid'; ?>
                                            </span>
                                        <?php else: ?>
                                            <span style="color: #10B981;">—</span>
                                        <?php endif; ?>
                                     </div>
                                    <td><?php echo getRentalStatusBadge($rental['status']); ?></div>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="empty-state">No processed returns yet.</div>
                <?php endif; ?>
            </div>

            <!-- Instructions Card -->
            <div class="info-card">
                <h3>How to Process Returns</h3>
                <ul>
                    <li><strong>Good:</strong> Item is clean and undamaged → Back to inventory, no penalty</li>
                    <li><strong>Dirty:</strong> Item needs cleaning → Back to inventory after cleaning, no penalty</li>
                    <li><strong>Damaged:</strong> Item is broken/damaged → Mark as damaged, add penalty amount</li>
                </ul>
                <p style="margin-top: 12px; font-size: 13px; color: #1E40AF;"><strong>Note:</strong> Penalty amounts are set by the dormitory officer based on damage severity.</p>
            </div>

            <div class="footer-admin">
                <p>University Rental Services | Admin Panel</p>
            </div>
        </div>
    </div>
</body>
</html>