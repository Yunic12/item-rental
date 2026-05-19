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
    <title>Dashboard - Dorm Item Rental</title>
    <link rel="stylesheet" href="/mop_rental/assets/css/style.css">
    <link rel="stylesheet" href="/mop_rental/assets/css/student.css">
</head>
<body class="student-dashboard-body">
    <div class="dashboard-wrapper">
        <!-- HEADER WITH BACKGROUND COLOR -->
        <div class="header-container">
            <div class="dashboard-header">
                <div class="logo-area">
                    <h1>🏠 Dorm Item Rental</h1>
                    <p>Borrow what you need, return when you're done</p>
                </div>
                <div class="user-area">
                    <div class="user-greeting">
                        <div class="user-name">Hello, <?php echo htmlspecialchars($user_name); ?>!</div>
                        <div class="user-role">Student</div>
                    </div>
                    <a href="/mop_rental/logout.php" class="logout-btn">Logout</a>
                </div>
            </div>

            <!-- TOP BAR TABS -->
            <div class="tab-bar">
                <a href="/mop_rental/dashboard.php" class="tab-link <?php echo $active_page == 'dashboard' ? 'active' : ''; ?>">🏠 Dashboard</a>
                <a href="/mop_rental/borrow_item.php" class="tab-link <?php echo $active_page == 'borrow' ? 'active' : ''; ?>">📦 Borrow Item</a>
                <a href="/mop_rental/my_rentals.php" class="tab-link <?php echo $active_page == 'myrentals' ? 'active' : ''; ?>">📋 My Rentals</a>
                <a href="/mop_rental/overdue_rentals.php" class="tab-link <?php echo $active_page == 'overdue' ? 'active' : ''; ?>">⚠️ Overdue Rentals</a>
            </div>
        </div>

        <!-- 4 Clickable Boxes -->
        <div class="stats-grid-4">
            <a href="/mop_rental/borrow_item.php" class="stat-card card-borrow">
                <div class="stat-icon">📦</div>
                <div class="stat-value"><?php echo $available_items; ?></div>
                <div class="stat-label">Borrow Item</div>
                <div class="stat-sub">Click to borrow →</div>
            </a>

            <a href="/mop_rental/my_rentals.php?tab=active" class="stat-card card-active">
                <div class="stat-icon">🔄</div>
                <div class="stat-value"><?php echo $active_rentals; ?></div>
                <div class="stat-label">Active Rentals</div>
                <div class="stat-sub">Click to view →</div>
            </a>

            <a href="/mop_rental/my_rentals.php?tab=pending" class="stat-card card-pending">
                <div class="stat-icon">⏳</div>
                <div class="stat-value"><?php echo $pending_requests; ?></div>
                <div class="stat-label">Pending Requests</div>
                <div class="stat-sub">Click to track →</div>
            </a>

            <a href="/mop_rental/overdue_rentals.php" class="stat-card card-overdue">
                <div class="stat-icon">⚠️</div>
                <div class="stat-value"><?php echo $overdue_rentals; ?></div>
                <div class="stat-label">Overdue Rentals</div>
                <div class="stat-sub">Click to view →</div>
            </a>
        </div>

        <!-- Recent Rentals Section -->
        <div class="section-card">
            <div class="section-header">
                <h2>📋 Recent Rentals</h2>
                <a href="/mop_rental/my_rentals.php">View All →</a>
            </div>
            <div class="section-content">
                <?php if (count($recent_rentals) > 0): ?>
                    <table class="mini-table">
                        <thead>
                            <tr>
                                <th>Item</th>
                                <th>Category</th>
                                <th>Borrow Date</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_rentals as $rental): ?>
                                <tr class="clickable-row" data-href="/mop_rental/my_rentals.php">
                                    <td><?php echo htmlspecialchars($rental['item_name']); ?> <small>(<?php echo htmlspecialchars($rental['item_code']); ?>)</small></td>
                                    <td><?php echo getCategoryBadge($rental['category']); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($rental['borrow_date'])); ?></td>
                                    <td><?php echo getRentalStatusBadge($rental['status']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="empty-state">📭 No rentals yet. Start borrowing!</div>
                <?php endif; ?>
            </div>
        </div>

        <div class="dashboard-footer">
            <p>Dormitory Item Rental System | Borrow responsibly, return on time</p>
        </div>
    </div>

    <script>
        document.querySelectorAll('.clickable-row').forEach(row => {
            row.addEventListener('click', function() {
                window.location.href = this.dataset.href;
            });
        });
    </script>
</body>
</html>