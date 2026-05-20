<?php
require_once '../includes/db_connect.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('../index.php');
}

$success = '';
$error = '';

// Mark penalty as paid
if (isset($_GET['mark_paid'])) {
    $penalty_id = $_GET['mark_paid'];
    $stmt = $pdo->prepare("UPDATE penalties SET paid = 'yes' WHERE id = ?");
    if ($stmt->execute([$penalty_id])) {
        $success = "Penalty marked as paid successfully!";
    } else {
        $error = "Failed to update penalty status.";
    }
}

// Get all unpaid penalties
$stmt = $pdo->query("
    SELECT p.*, u.name as student_name, u.email, i.item_name, i.item_code, r.borrow_date,
           DATE_ADD(r.borrow_date, INTERVAL 7 DAY) as due_date
    FROM penalties p
    JOIN rentals r ON p.rental_id = r.id
    JOIN users u ON r.user_id = u.id
    JOIN items i ON r.item_id = i.id
    WHERE p.paid = 'no'
    ORDER BY p.created_at DESC
");
$unpaid_penalties = $stmt->fetchAll();
$total_unpaid = array_sum(array_column($unpaid_penalties, 'amount'));

// Get recently paid penalties
$stmt = $pdo->query("
    SELECT p.*, u.name as student_name, i.item_name, p.amount, p.created_at, p.reason
    FROM penalties p
    JOIN rentals r ON p.rental_id = r.id
    JOIN users u ON r.user_id = u.id
    JOIN items i ON r.item_id = i.id
    WHERE p.paid = 'yes'
    ORDER BY p.created_at DESC
    LIMIT 10
");
$paid_penalties = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>University Rental Services - Manage Penalties</title>
    <link rel="stylesheet" href="../assets/css/admin.css">
    <style>
        .btn-success {
            background: #10B981;
            color: white;
            padding: 6px 12px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 12px;
            font-weight: 500;
            transition: all 0.3s;
            display: inline-block;
            border: none;
            cursor: pointer;
        }
        .btn-success:hover {
            background: #059669;
            transform: translateY(-1px);
        }
        .alert {
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
        }
        .alert-success {
            background: #D1FAE5;
            color: #065F46;
            border: 1px solid #A7F3D0;
        }
        .alert-error {
            background: #FEE2E2;
            color: #DC2626;
            border: 1px solid #FECACA;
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
            color: #334155;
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
            <a href="send_overdue_notifications.php" class="tab-link-admin">Overdue</a>
            <a href="manage_penalties.php" class="tab-link-admin active">Penalties</a>
            <a href="all_rentals.php" class="tab-link-admin">Rental History</a>
        </div>

        <div class="content-wrapper">
            <h1 class="page-title">Penalty Management</h1>

            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>

            <!-- Stats Grid -->
            <div class="stats-grid" style="grid-template-columns: 1fr;">
                <div class="stat-card red">
                    <div class="stat-value">₱<?php echo number_format($total_unpaid, 2); ?></div>
                    <div class="stat-label">Total Unpaid Penalties</div>
                    <div class="stat-link"><?php echo count($unpaid_penalties); ?> pending payment(s)</div>
                </div>
            </div>

            <!-- Unpaid Penalties Table -->
            <div class="table-container">
                <h3 style="background: #FEE2E2; color: #DC2626;">Unpaid Penalties (<?php echo count($unpaid_penalties); ?>)</h3>
                <?php if (count($unpaid_penalties) > 0): ?>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Email</th>
                                <th>Item</th>
                                <th>Reason</th>
                                <th>Amount</th>
                                <th>Date Issued</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($unpaid_penalties as $penalty): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($penalty['student_name']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($penalty['email']); ?></td>
                                    <td><?php echo htmlspecialchars($penalty['item_name']); ?> <small>(<?php echo htmlspecialchars($penalty['item_code']); ?>)</small></td>
                                    <td><?php echo htmlspecialchars($penalty['reason']); ?></td>
                                    <td><span style="color: #DC2626; font-weight: bold;">₱<?php echo number_format($penalty['amount'], 2); ?></span></td>
                                    <td><?php echo date('M d, Y', strtotime($penalty['created_at'])); ?></td>
                                    <td>
                                        <a href="?mark_paid=<?php echo $penalty['id']; ?>" 
                                           class="btn-success"
                                           onclick="return confirm('Mark this penalty as PAID?\n\nStudent: <?php echo addslashes($penalty['student_name']); ?>\nAmount: ₱<?php echo number_format($penalty['amount'], 2); ?>\nReason: <?php echo addslashes($penalty['reason']); ?>')">
                                            Mark as Paid
                                        </a>
                                     </div>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="empty-state">No unpaid penalties! All penalties are settled.</div>
                <?php endif; ?>
            </div>

            <!-- Recently Paid Penalties Table -->
            <div class="table-container">
                <h3 style="background: #D1FAE5; color: #065F46;">Recently Paid Penalties (<?php echo count($paid_penalties); ?>)</h3>
                <?php if (count($paid_penalties) > 0): ?>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Item</th>
                                <th>Reason</th>
                                <th>Amount</th>
                                <th>Date Issued</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($paid_penalties as $penalty): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($penalty['student_name']); ?></td>
                                    <td><?php echo htmlspecialchars($penalty['item_name']); ?></td>
                                    <td><?php echo htmlspecialchars($penalty['reason']); ?></small></td>
                                    <td><span style="color: #10B981; font-weight: bold;">₱<?php echo number_format($penalty['amount'], 2); ?></span></td>
                                    <td><?php echo date('M d, Y', strtotime($penalty['created_at'])); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="empty-state">No paid penalties recorded yet.</div>
                <?php endif; ?>
            </div>

            <!-- Instructions Card -->
            <div class="info-card">
                <h3>How Penalty Management Works</h3>
                <ul>
                    <li><strong>When student pays penalty:</strong> Find the penalty in the "Unpaid Penalties" table</li>
                    <li><strong>Click "Mark as Paid"</strong> after receiving cash payment</li>
                    <li><strong>The penalty will move</strong> to "Recently Paid Penalties" section</li>
                    <li><strong>Total unpaid amount</strong> updates automatically</li>
                </ul>
            </div>

            <div class="footer-admin">
                <p>University Rental Services | Admin Panel</p>
            </div>
        </div>
    </div>
</body>
</html>