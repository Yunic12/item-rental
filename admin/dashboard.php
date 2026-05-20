<?php
require_once '../includes/db_connect.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('../index.php');
}

// Get all statistics
$stmt = $pdo->query("SELECT COUNT(*) as count FROM items");
$total_items = $stmt->fetch()['count'];

$stmt = $pdo->query("SELECT COUNT(*) as count FROM items WHERE status = 'available'");
$available_items = $stmt->fetch()['count'];

$stmt = $pdo->query("SELECT COUNT(*) as count FROM items WHERE status = 'rented'");
$rented_items = $stmt->fetch()['count'];

$stmt = $pdo->query("SELECT COUNT(*) as count FROM items WHERE status = 'damaged'");
$damaged_items = $stmt->fetch()['count'];

$stmt = $pdo->query("SELECT COUNT(*) as count FROM rentals WHERE status = 'pending'");
$pending_approvals = $stmt->fetch()['count'];

$stmt = $pdo->query("SELECT COUNT(*) as count FROM rentals WHERE status = 'pending_return'");
$pending_returns = $stmt->fetch()['count'];

$stmt = $pdo->query("SELECT COUNT(*) as count FROM rentals WHERE status = 'approved' AND return_date IS NULL");
$active_rentals = $stmt->fetch()['count'];

$stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE role = 'student'");
$total_students = $stmt->fetch()['count'];

$stmt = $pdo->query("SELECT SUM(amount) as total FROM penalties WHERE paid = 'no'");
$unpaid_penalties_total = $stmt->fetch()['total'] ?: 0;

$stmt = $pdo->query("SELECT category, COUNT(*) as count FROM items GROUP BY category");
$category_counts = $stmt->fetchAll();

$stmt = $pdo->query("
    SELECT r.*, u.name as user_name, i.item_code, i.item_name, i.category 
    FROM rentals r 
    JOIN users u ON r.user_id = u.id 
    JOIN items i ON r.item_id = i.id 
    ORDER BY r.created_at DESC 
    LIMIT 10
");
$recent_rentals = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>University Rental Services - Admin Dashboard</title>
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body class="admin-body">
    <div class="admin-wrapper">
        <!-- TOP BAR -->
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

        <!-- TAB BAR -->
        <div class="tab-bar-admin">
            <a href="dashboard.php" class="tab-link-admin active">Dashboard</a>
            <a href="manage_items.php" class="tab-link-admin">Manage Items</a>
            <a href="manage_rentals.php" class="tab-link-admin">Manage Rentals</a>
            <a href="process_return.php" class="tab-link-admin">Process Returns</a>
            <a href="send_reminders.php" class="tab-link-admin">Reminders</a>
            <a href="send_overdue_notifications.php" class="tab-link-admin">Overdue</a>
            <a href="manage_penalties.php" class="tab-link-admin">Penalties</a>
            <a href="all_rentals.php" class="tab-link-admin">Rental History</a>
        </div>

        <!-- MAIN CONTENT -->
        <div class="content-wrapper">
            <h1 class="page-title">Dashboard</h1>

            <div class="stats-grid">
                <div class="stat-card blue">
                    <div class="stat-value"><?php echo $total_items; ?></div>
                    <div class="stat-label">Total Items</div>
                </div>
                <div class="stat-card green">
                    <div class="stat-value"><?php echo $available_items; ?></div>
                    <div class="stat-label">Available</div>
                </div>
                <div class="stat-card yellow">
                    <div class="stat-value"><?php echo $rented_items; ?></div>
                    <div class="stat-label">Rented</div>
                </div>
                <div class="stat-card red">
                    <div class="stat-value"><?php echo $damaged_items; ?></div>
                    <div class="stat-label">Damaged</div>
                </div>
            </div>

            <div class="stats-grid">
                <div class="stat-card blue">
                    <div class="stat-value"><?php echo $pending_approvals; ?></div>
                    <div class="stat-label">Pending Approvals</div>
                    <div class="stat-link"><a href="manage_rentals.php">View Details →</a></div>
                </div>
                <div class="stat-card yellow">
                    <div class="stat-value"><?php echo $pending_returns; ?></div>
                    <div class="stat-label">Pending Returns</div>
                    <div class="stat-link"><a href="process_return.php">Process Now →</a></div>
                </div>
                <div class="stat-card green">
                    <div class="stat-value"><?php echo $active_rentals; ?></div>
                    <div class="stat-label">Active Rentals</div>
                </div>
                <div class="stat-card red">
                    <div class="stat-value">₱<?php echo number_format($unpaid_penalties_total, 2); ?></div>
                    <div class="stat-label">Unpaid Penalties</div>
                    <div class="stat-link"><a href="manage_penalties.php">View Penalties →</a></div>
                </div>
            </div>

            <div class="stats-grid">
                <div class="stat-card blue">
                    <div class="stat-value"><?php echo $total_students; ?></div>
                    <div class="stat-label">Total Students</div>
                </div>
            </div>

            <div class="table-container">
                <h3>Items by Category</h3>
                <div class="category-list">
                    <?php foreach ($category_counts as $cat): ?>
                        <div class="category-tag">
                            <strong><?php echo htmlspecialchars($cat['category']); ?></strong>: <?php echo $cat['count']; ?> items
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="table-container">
                <h3>Recent Rental Activity</h3>
                <?php if (count($recent_rentals) > 0): ?>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Item Code</th>
                                <th>Item Name</th>
                                <th>Category</th>
                                <th>Borrow Date</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_rentals as $rental): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($rental['user_name']); ?></td>
                                    <td><?php echo htmlspecialchars($rental['item_code']); ?></td>
                                    <td><?php echo htmlspecialchars($rental['item_name']); ?></td>
                                    <td><?php echo getCategoryBadge($rental['category']); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($rental['borrow_date'])); ?></td>
                                    <td><?php echo getRentalStatusBadge($rental['status']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="empty-state">No rental activity yet.</div>
                <?php endif; ?>
            </div>

            <div class="footer-admin">
                <p>University Rental Services | Admin Dashboard</p>
            </div>
        </div>
    </div>
</body>
</html>