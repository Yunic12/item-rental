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

// Get overdue rentals (rentals past 7 days)
$stmt = $pdo->prepare("
    SELECT r.*, i.item_code, i.item_name, i.category 
    FROM rentals r 
    JOIN items i ON r.item_id = i.id 
    WHERE r.user_id = ? 
    AND r.status = 'approved' 
    AND r.return_date IS NULL 
    AND r.borrow_date < DATE_SUB(CURDATE(), INTERVAL 7 DAY)
    ORDER BY r.borrow_date ASC
");
$stmt->execute([$user_id]);
$overdue_rentals_list = $stmt->fetchAll();

$active_page = 'overdue';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Overdue Rentals - Dorm Item Rental</title>
    <link rel="stylesheet" href="/mop_rental/assets/css/style.css">
    <link rel="stylesheet" href="/mop_rental/assets/css/student.css">
</head>
<body class="student-dashboard-body">
    <div class="dashboard-wrapper">
        <!-- Header -->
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
            <a href="/mop_rental/dashboard.php" class="tab-link">🏠 Dashboard</a>
            <a href="/mop_rental/borrow_item.php" class="tab-link">📦 Borrow Item</a>
            <a href="/mop_rental/my_rentals.php" class="tab-link">📋 My Rentals</a>
            <a href="/mop_rental/overdue_rentals.php" class="tab-link active">⚠️ Overdue Rentals</a>
        </div>

        <h1 class="page-title">⚠️ Overdue Rentals</h1>

        <div class="table-container">
            <?php if (count($overdue_rentals_list) > 0): ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Item Code</th>
                            <th>Item Name</th>
                            <th>Category</th>
                            <th>Borrow Date</th>
                            <th>Days Overdue</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($overdue_rentals_list as $rental): ?>
                            <?php
                            $borrow_date = new DateTime($rental['borrow_date']);
                            $today = new DateTime();
                            $days_overdue = $today->diff($borrow_date)->days - 7;
                            ?>
                            <tr>
                                <td><?php echo htmlspecialchars($rental['item_code']); ?></td>
                                <td><?php echo htmlspecialchars($rental['item_name']); ?></td>
                                <td><?php echo getCategoryBadge($rental['category']); ?></td>
                                <td><?php echo date('M d, Y', strtotime($rental['borrow_date'])); ?></td>
                                <td><span style="color: #EF4444; font-weight: bold;"><?php echo $days_overdue; ?> days</span></td>
                                <td><?php echo getRentalStatusBadge($rental['status']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">✅ No overdue rentals. Great job returning on time!</div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>