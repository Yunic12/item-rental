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

// Calculate total penalty
$total_penalty = 0;
foreach ($overdue_rentals_list as $rental) {
    $borrow_date = new DateTime($rental['borrow_date']);
    $today = new DateTime();
    $days_overdue = $today->diff($borrow_date)->days - 7;
    if ($days_overdue > 0) {
        $total_penalty += $days_overdue * 5; // ₱5 per day
    }
}

$active_page = 'overdue';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>University Rental Services - Overdue Rentals</title>
    <link rel="stylesheet" href="/mop_rental/assets/css/style.css">
    <link rel="stylesheet" href="/mop_rental/assets/css/student.css">
</head>
<body class="student-dashboard-body">
    <div class="dashboard-wrapper">
        <div class="dashboard-header">
            <div class="logo-area">
                <img src="/mop_rental/assets/images/logo.jpg" alt="University Rental Services" style="height: 40px;">
                <span>University Rental Services</span>
            </div>
            <div class="user-area">
                <div class="user-greeting">
                    <div class="user-name">Hello, <?php echo htmlspecialchars($user_name); ?></div>
                    <div class="user-role">Student</div>
                </div>
                <a href="/mop_rental/logout.php" class="logout-btn">Logout</a>
            </div>
        </div>

        <div class="tab-bar">
            <a href="/mop_rental/dashboard.php" class="tab-link">Dashboard</a>
            <a href="/mop_rental/borrow_item.php" class="tab-link">Rent Item</a>
            <a href="/mop_rental/my_rentals.php" class="tab-link">My Rentals</a>
            <a href="/mop_rental/overdue_rentals.php" class="tab-link active">Overdue</a>
        </div>

        <h1 class="page-title">Overdue Rentals</h1>

        <!-- Warning Card -->
        <?php if (count($overdue_rentals_list) > 0): ?>
            <div class="alert alert-warning" style="background: #FEE2E2; border-left: 4px solid #DC2626; margin-bottom: 20px;">
                <strong>Attention!</strong> You have <?php echo count($overdue_rentals_list); ?> overdue item(s). 
                Total penalty so far: <strong>₱<?php echo number_format($total_penalty, 2); ?></strong>
                (₱5 per day per item)
            </div>
        <?php endif; ?>

        <div class="table-container">
            <?php if (count($overdue_rentals_list) > 0): ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Item Code</th>
                            <th>Item Name</th>
                            <th>Category</th>
                            <th>Rent Date</th>
                            <th>Due Date</th>
                            <th>Days Overdue</th>
                            <th>Penalty</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($overdue_rentals_list as $rental): ?>
                            <?php
                            $borrow_date = new DateTime($rental['borrow_date']);
                            $due_date = clone $borrow_date;
                            $due_date->modify('+7 days');
                            $today = new DateTime();
                            $days_overdue = $today->diff($borrow_date)->days - 7;
                            $penalty_amount = $days_overdue * 5;
                            ?>
                            <tr style="background: #FEF2F2;">
                                <td><?php echo htmlspecialchars($rental['item_code']); ?></td>
                                <td><?php echo htmlspecialchars($rental['item_name']); ?></td>
                                <td><?php echo getCategoryBadge($rental['category']); ?></td>
                                <td><?php echo date('M d, Y', strtotime($rental['borrow_date'])); ?></td>
                                <td><?php echo $due_date->format('M d, Y'); ?></td>
                                <td><span style="color: #DC2626; font-weight: bold;"><?php echo $days_overdue; ?> days</span></td>
                                <td><span style="color: #DC2626; font-weight: bold;">₱<?php echo number_format($penalty_amount, 2); ?></span></td>
                                <td><?php echo getRentalStatusBadge($rental['status']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">No overdue rentals. Great job returning on time!</div>
            <?php endif; ?>
        </div>

        <!-- Penalty Info Card -->
        <div style="background: #DBEAFE; border-radius: 12px; padding: 16px; margin-top: 20px;">
            <h4 style="color: #1E40AF; margin-bottom: 8px;">Penalty Information</h4>
            <ul style="margin-left: 20px; color: #1E3A5F; font-size: 13px;">
                <li>Penalty rate: <strong>₱5 per day</strong> for each overdue item</li>
                <li>Penalties start accumulating after 7 days from borrow date</li>
                <li>Please return overdue items immediately to avoid additional penalties</li>
                <li>Pay penalties at the dorm office when returning items</li>
            </ul>
        </div>
    </div>
</body>
</html>