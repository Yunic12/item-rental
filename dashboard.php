<?php
require_once 'includes/db_connect.php';
require_once 'includes/session.php';
require_once 'includes/functions.php';

if (!isLoggedIn()) {
    redirect('/mop_rental/index.php');
}

if (isAdmin()) {
    redirect('/mop_rental/admin/dashboard.php');
}

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];

// Get statistics
$stmt = $pdo->query("SELECT COUNT(*) as count FROM items WHERE status = 'available'");
$available_items = $stmt->fetch()['count'];

$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM rentals WHERE user_id = ? AND status = 'approved' AND return_date IS NULL");
$stmt->execute([$user_id]);
$active_rentals = $stmt->fetch()['count'];

$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM rentals WHERE user_id = ? AND status = 'pending'");
$stmt->execute([$user_id]);
$pending_requests = $stmt->fetch()['count'];

$stmt = $pdo->prepare("
    SELECT COUNT(*) as count FROM rentals 
    WHERE user_id = ? 
    AND status = 'approved' 
    AND return_date IS NULL 
    AND borrow_date < DATE_SUB(CURDATE(), INTERVAL 7 DAY)
");
$stmt->execute([$user_id]);
$overdue_rentals = $stmt->fetch()['count'];

// Get recent rentals (last 5)
$stmt = $pdo->prepare("
    SELECT r.*, i.item_code, i.item_name, i.category 
    FROM rentals r 
    JOIN items i ON r.item_id = i.id 
    WHERE r.user_id = ? 
    ORDER BY r.created_at DESC 
    LIMIT 5
");
$stmt->execute([$user_id]);
$recent_rentals = $stmt->fetchAll();

$active_page = 'dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>University Rental Services - Dashboard</title>
    <link rel="stylesheet" href="/mop_rental/assets/css/style.css">
    <link rel="stylesheet" href="/mop_rental/assets/css/student.css">
</head>
<body class="student-dashboard-body">
    <div class="dashboard-wrapper">
        <div class="header-container">
            <div class="dashboard-header">
                <div class="logo-area">
                    <img src="/mop_rental/assets/images/logo.jpg" alt="University Rental Services" style="height: 40px; vertical-align: middle;">
                    <span style="font-size: 20px; font-weight: 600; color: #004F9F; margin-left: 10px;">University Rental Services</span>
                </div>
                <div class="user-area">
                    <div class="user-greeting">
                        <div class="user-name"><?php echo htmlspecialchars($user_name); ?></div>
                        <div class="user-role">Student</div>
                    </div>
                    <a href="/mop_rental/logout.php" class="logout-btn">Logout</a>
                </div>
            </div>

            <div class="tab-bar">
                <a href="/mop_rental/dashboard.php" class="tab-link <?php echo $active_page == 'dashboard' ? 'active' : ''; ?>">Dashboard</a>
                <a href="/mop_rental/borrow_item.php" class="tab-link <?php echo $active_page == 'borrow' ? 'active' : ''; ?>">Rent Item</a>
                <a href="/mop_rental/my_rentals.php" class="tab-link <?php echo $active_page == 'myrentals' ? 'active' : ''; ?>">My Rentals</a>
                <a href="/mop_rental/overdue_rentals.php" class="tab-link <?php echo $active_page == 'overdue' ? 'active' : ''; ?>">Overdue</a>
            </div>
        </div>

        <div class="stats-grid-4">
            <div class="stat-card card-borrow">
                <div class="stat-value"><?php echo $available_items; ?></div>
                <div class="stat-label">Available Items</div>
            </div>

            <div class="stat-card card-active">
                <div class="stat-value"><?php echo $active_rentals; ?></div>
                <div class="stat-label">Active Rentals</div>
            </div>

            <div class="stat-card card-pending">
                <div class="stat-value"><?php echo $pending_requests; ?></div>
                <div class="stat-label">Pending Requests</div>
            </div>

            <div class="stat-card card-overdue">
                <div class="stat-value"><?php echo $overdue_rentals; ?></div>
                <div class="stat-label">Overdue</div>
            </div>
        </div>

        <div class="section-card">
            <div class="section-header">
                <h2>Recent Rentals</h2>
            </div>
            <div class="section-content">
                <?php if (count($recent_rentals) > 0): ?>
                    <table class="mini-table">
                        <thead>
                            <tr>
                                <th>Item</th>
                                <th>Category</th>
                                <th>Rent Date</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_rentals as $rental): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($rental['item_name']); ?> (<?php echo htmlspecialchars($rental['item_code']); ?>)</small></td>
                                    <td><?php echo getCategoryBadge($rental['category']); ?></small></td>
                                    <td><?php echo date('M d, Y', strtotime($rental['borrow_date'])); ?></small></td>
                                    <td><?php echo getRentalStatusBadge($rental['status']); ?></small></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="empty-state">No rentals yet.</div>
                <?php endif; ?>
            </div>
        </div>

        <div class="dashboard-footer">
            <p>University Rental Services</p>
        </div>
    </div>
</body>
</html>