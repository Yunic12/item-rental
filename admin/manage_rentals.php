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

// Handle approve rental
if (isset($_GET['approve'])) {
    $rental_id = $_GET['approve'];
    
    $stmt = $pdo->prepare("
        SELECT r.*, u.name as user_name, u.email, i.item_name, i.item_code, i.rental_price
        FROM rentals r 
        JOIN users u ON r.user_id = u.id 
        JOIN items i ON r.item_id = i.id 
        WHERE r.id = ?
    ");
    $stmt->execute([$rental_id]);
    $rental = $stmt->fetch();
    
    if ($rental && $rental['status'] == 'pending') {
        $stmt = $pdo->prepare("UPDATE rentals SET status = 'approved' WHERE id = ?");
        if ($stmt->execute([$rental_id])) {
            $returnDueDate = date('F d, Y', strtotime($rental['borrow_date'] . ' + 7 days'));
            $borrowDate = date('F d, Y', strtotime($rental['borrow_date']));
            
            $emailBody = getApprovalEmailTemplate(
                $rental['user_name'],
                $rental['item_name'],
                $rental['item_code'],
                $borrowDate,
                $returnDueDate,
                $rental['rental_price']
            );
            
            sendEmail($rental['email'], "Rent Request Approved - {$rental['item_name']}", $emailBody);
            $success = "Rental request approved. Email sent to student.";
        } else {
            $error = "Failed to approve.";
        }
    } else {
        $error = "Rental not found or already processed.";
    }
}

// Handle reject rental
if (isset($_GET['reject'])) {
    $rental_id = $_GET['reject'];
    
    $stmt = $pdo->prepare("
        SELECT r.*, u.name as user_name, u.email, i.item_name, i.item_code, i.id as item_id
        FROM rentals r 
        JOIN users u ON r.user_id = u.id 
        JOIN items i ON r.item_id = i.id 
        WHERE r.id = ?
    ");
    $stmt->execute([$rental_id]);
    $rental = $stmt->fetch();
    
    if ($rental) {
        $stmt = $pdo->prepare("UPDATE items SET status = 'available' WHERE id = ?");
        $stmt->execute([$rental['item_id']]);
        
        $stmt = $pdo->prepare("DELETE FROM rentals WHERE id = ?");
        $stmt->execute([$rental_id]);
        
        $emailBody = getRejectionEmailTemplate(
            $rental['user_name'],
            $rental['item_name'],
            $rental['item_code'],
            "Request was rejected by administrator."
        );
        
        sendEmail($rental['email'], "Rent Request Update - {$rental['item_name']}", $emailBody);
        $success = "Rental request rejected. Email sent to student.";
    } else {
        $error = "Rental not found.";
    }
}

// Get pending rentals
$stmt = $pdo->query("
    SELECT r.*, u.name as user_name, u.email, i.item_code, i.item_name, i.category, i.rental_price
    FROM rentals r 
    JOIN users u ON r.user_id = u.id 
    JOIN items i ON r.item_id = i.id 
    WHERE r.status = 'pending' 
    ORDER BY r.created_at ASC
");
$pending_rentals = $stmt->fetchAll();

// Get active rentals
$stmt = $pdo->query("
    SELECT r.*, u.name as user_name, u.email, i.item_code, i.item_name, i.category, i.rental_price
    FROM rentals r 
    JOIN users u ON r.user_id = u.id 
    JOIN items i ON r.item_id = i.id 
    WHERE r.status = 'approved' AND r.return_date IS NULL
    ORDER BY r.borrow_date ASC
");
$active_rentals = $stmt->fetchAll();

$active_tab = 'manage_rentals';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>University Rental Services - Manage Rentals</title>
    <link rel="stylesheet" href="../assets/css/admin.css">
    <style>
        .price-cell {
            color: #10B981;
            font-weight: 600;
            white-space: nowrap;
        }
        .info-card {
            background: #F3F4F6;
            border-radius: 12px;
            padding: 12px 20px;
            margin-bottom: 20px;
            border-left: 4px solid #004F9F;
        }
        .info-card p {
            margin: 0;
            font-size: 13px;
            color: #6B7280;
        }
        .info-card p strong {
            color: #374151;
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
            <a href="manage_rentals.php" class="tab-link-admin active">Manage Rentals</a>
            <a href="process_return.php" class="tab-link-admin">Process Returns</a>
            <a href="send_reminders.php" class="tab-link-admin">Reminders</a>
            <a href="send_overdue_notifications.php" class="tab-link-admin">Overdue</a>
            <a href="manage_penalties.php" class="tab-link-admin">Penalties</a>
            <a href="all_rentals.php" class="tab-link-admin">Rental History</a>
        </div>

        <div class="content-wrapper">
            <h1 class="page-title">Manage Rentals</h1>

            <!-- Info Card -->
            <div class="info-card">
                <p style="color: #6B7280; ">Rental Information: Default rental period is 7 days. Price shown is for the full 7-day rental. Overdue penalty: ₱5/day.</p>
            </div>

            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>

            <!-- Pending Approvals -->
            <div class="table-container">
                <h3 style="background: #FEF3C7; color: #92400E;">Pending Approvals (<?php echo count($pending_rentals); ?>)</h3>
                <?php if (count($pending_rentals) > 0): ?>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Email</th>
                                <th>Item Code</th>
                                <th>Item Name</th>
                                <th>Category</th>
                                <th>Price (7 days)</th>
                                <th>Request Date</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($pending_rentals as $rental): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($rental['user_name']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($rental['email']); ?></td>
                                    <td><?php echo htmlspecialchars($rental['item_code']); ?></td>
                                    <td><?php echo htmlspecialchars($rental['item_name']); ?></td>
                                    <td><?php echo getCategoryBadge($rental['category']); ?></td>
                                    <td class="price-cell">₱<?php echo number_format($rental['rental_price'], 2); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($rental['borrow_date'])); ?></td>
                                    <td>
                                        <a href="?approve=<?php echo $rental['id']; ?>" class="btn btn-success btn-sm">Approve</a>
                                        <a href="?reject=<?php echo $rental['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Reject this request?')">Reject</a>
                                     </div>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="empty-state">No pending approvals.</div>
                <?php endif; ?>
            </div>

            <!-- Active Rentals -->
            <div class="table-container">
                <h3 style="background: #DBEAFE; color: #1E40AF;">Active Rentals (<?php echo count($active_rentals); ?>)</h3>
                <?php if (count($active_rentals) > 0): ?>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Item Code</th>
                                <th>Item Name</th>
                                <th>Category</th>
                                <th>Price (7 days)</th>
                                <th>Rent Date</th>
                                <th>Due Date</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($active_rentals as $rental): 
                                $due_date = date('M d, Y', strtotime($rental['borrow_date'] . ' + 7 days'));
                            ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($rental['user_name']); ?></td>
                                    <td><?php echo htmlspecialchars($rental['item_code']); ?></td>
                                    <td><?php echo htmlspecialchars($rental['item_name']); ?></td>
                                    <td><?php echo getCategoryBadge($rental['category']); ?></td>
                                    <td class="price-cell">₱<?php echo number_format($rental['rental_price'], 2); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($rental['borrow_date'])); ?></td>
                                    <td><?php echo $due_date; ?></td>
                                    <td><?php echo getRentalStatusBadge($rental['status']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="empty-state">No active rentals.</div>
                <?php endif; ?>
            </div>

            <div class="footer-admin">
                <p>University Rental Services | Admin Panel | Rental period: 7 days</p>
            </div>
        </div>
    </div>
</body>
</html>