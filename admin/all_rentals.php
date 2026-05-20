<?php
require_once '../includes/db_connect.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('../index.php');
}

// Get filter
$status_filter = $_GET['status'] ?? 'all';

$sql = "
    SELECT r.*, u.name as user_name, u.email, i.item_code, i.item_name, i.category 
    FROM rentals r 
    JOIN users u ON r.user_id = u.id 
    JOIN items i ON r.item_id = i.id 
";

if ($status_filter != 'all') {
    $sql .= " WHERE r.status = '" . $status_filter . "'";
}

$sql .= " ORDER BY r.created_at DESC";

$stmt = $pdo->query($sql);
$rentals = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>University Rental Services - Rental History</title>
    <link rel="stylesheet" href="../assets/css/admin.css">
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
            <a href="manage_penalties.php" class="tab-link-admin">Penalties</a>
            <a href="all_rentals.php" class="tab-link-admin active">Rental History</a>
        </div>

        <div class="content-wrapper">
            <h1 class="page-title">Rental History</h1>

            <!-- Filter Tabs -->
            <div class="filter-bar" style="display: flex; gap: 10px; flex-wrap: wrap; margin-bottom: 20px;">
                <a href="?status=all" class="filter-btn" style="padding: 8px 16px; background: <?php echo $status_filter == 'all' ? 'var(--primary-blue)' : 'var(--bg-light)'; ?>; color: <?php echo $status_filter == 'all' ? 'white' : 'var(--text-dark)'; ?>; border-radius: 8px; text-decoration: none; font-size: 13px; font-weight: 500;">All</a>
                <a href="?status=pending" class="filter-btn" style="padding: 8px 16px; background: <?php echo $status_filter == 'pending' ? 'var(--primary-blue)' : 'var(--bg-light)'; ?>; color: <?php echo $status_filter == 'pending' ? 'white' : 'var(--text-dark)'; ?>; border-radius: 8px; text-decoration: none; font-size: 13px; font-weight: 500;">Pending</a>
                <a href="?status=approved" class="filter-btn" style="padding: 8px 16px; background: <?php echo $status_filter == 'approved' ? 'var(--primary-blue)' : 'var(--bg-light)'; ?>; color: <?php echo $status_filter == 'approved' ? 'white' : 'var(--text-dark)'; ?>; border-radius: 8px; text-decoration: none; font-size: 13px; font-weight: 500;">Approved</a>
                <a href="?status=returned" class="filter-btn" style="padding: 8px 16px; background: <?php echo $status_filter == 'returned' ? 'var(--primary-blue)' : 'var(--bg-light)'; ?>; color: <?php echo $status_filter == 'returned' ? 'white' : 'var(--text-dark)'; ?>; border-radius: 8px; text-decoration: none; font-size: 13px; font-weight: 500;">Returned</a>
                <a href="?status=pending_return" class="filter-btn" style="padding: 8px 16px; background: <?php echo $status_filter == 'pending_return' ? 'var(--primary-blue)' : 'var(--bg-light)'; ?>; color: <?php echo $status_filter == 'pending_return' ? 'white' : 'var(--text-dark)'; ?>; border-radius: 8px; text-decoration: none; font-size: 13px; font-weight: 500;">Pending Return</a>
            </div>

            <div class="table-container">
                <h3>All Rentals <span style="font-weight: normal;">(<?php echo count($rentals); ?>)</span></h3>
                <?php if (count($rentals) > 0): ?>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Email</th>
                                <th>Item Code</th>
                                <th>Item Name</th>
                                <th>Category</th>
                                <th>Borrow Date</th>
                                <th>Return Date</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rentals as $rental): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($rental['user_name']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($rental['email']); ?></td>
                                    <td><?php echo htmlspecialchars($rental['item_code']); ?></td>
                                    <td><?php echo htmlspecialchars($rental['item_name']); ?></td>
                                    <td><?php echo getCategoryBadge($rental['category']); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($rental['borrow_date'])); ?></td>
                                    <td>
                                        <?php 
                                        echo $rental['return_date'] ? date('M d, Y', strtotime($rental['return_date'])) : '—';
                                        ?>
                                     </div>
                                    <td><?php echo getRentalStatusBadge($rental['status']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="empty-state">No rentals found.</div>
                <?php endif; ?>
            </div> <!-- END of table-container -->

            <div class="footer-admin">
                <p>University Rental Services | Admin Panel</p>
            </div>
        </div>
    </div>
</body>
</html>