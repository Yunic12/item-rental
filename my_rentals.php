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
$success = '';
$error = '';

// Get tab filter
$tab = $_GET['tab'] ?? 'all';

if ($tab == 'active') {
    $stmt = $pdo->prepare("
        SELECT r.*, i.item_code, i.item_name, i.category, i.rental_price
        FROM rentals r 
        JOIN items i ON r.item_id = i.id 
        WHERE r.user_id = ? AND r.status = 'approved' AND r.return_date IS NULL
        ORDER BY r.created_at DESC
    ");
} elseif ($tab == 'pending') {
    $stmt = $pdo->prepare("
        SELECT r.*, i.item_code, i.item_name, i.category, i.rental_price
        FROM rentals r 
        JOIN items i ON r.item_id = i.id 
        WHERE r.user_id = ? AND r.status = 'pending'
        ORDER BY r.created_at DESC
    ");
} else {
    $stmt = $pdo->prepare("
        SELECT r.*, i.item_code, i.item_name, i.category, i.rental_price, p.amount as penalty_amount, p.paid as penalty_paid
        FROM rentals r 
        JOIN items i ON r.item_id = i.id 
        LEFT JOIN penalties p ON r.id = p.rental_id
        WHERE r.user_id = ? 
        ORDER BY r.created_at DESC
    ");
}
$stmt->execute([$user_id]);
$rentals = $stmt->fetchAll();

// Calculate totals
$total_rental_fees = 0;
$total_penalties = 0;
$total_overall = 0;
$overdue_count = 0;

foreach ($rentals as $rental) {
    // Calculate overdue days if approved and not returned
    $days_overdue = 0;
    if ($rental['status'] == 'approved' && $rental['return_date'] == NULL) {
        $borrow_date = new DateTime($rental['borrow_date']);
        $today = new DateTime();
        $days_passed = $today->diff($borrow_date)->days;
        $days_overdue = $days_passed > 7 ? $days_passed - 7 : 0;
        if ($days_overdue > 0) {
            $overdue_count++;
        }
    }
    
    // Calculate penalty (₱5 per day overdue)
    $penalty_amount = $days_overdue * 5;
    $rental_fee = $rental['rental_price'];
    
    $total_rental_fees += $rental_fee;
    $total_penalties += $penalty_amount;
}

$total_overall = $total_rental_fees + $total_penalties;

$title = 'My Rentals';
if ($tab == 'active') $title = 'Active Rentals';
if ($tab == 'pending') $title = 'Pending Requests';

$active_page = 'myrentals';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>University Rental Services - <?php echo $title; ?></title>
    <link rel="stylesheet" href="/mop_rental/assets/css/style.css">
    <link rel="stylesheet" href="/mop_rental/assets/css/student.css">
    <style>
        .price-amount {
            color: #004F9F;
            font-weight: 600;
            font-size: 14px;
        }
        .penalty-amount {
            color: #DC2626;
            font-weight: 600;
            font-size: 14px;
        }
        .total-amount {
            color: #10B981;
            font-weight: 700;
            font-size: 16px;
        }
        .payment-status {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
        }
        .payment-paid {
            background: #D1FAE5;
            color: #065F46;
        }
        .payment-unpaid {
            background: #FEE2E2;
            color: #991B1B;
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
        .summary-card {
            background: white;
            border-radius: 12px;
            padding: 16px 20px;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        .summary-item {
            text-align: center;
            flex: 1;
        }
        .summary-label {
            font-size: 12px;
            color: #8A95A5;
            margin-bottom: 5px;
        }
        .summary-value {
            font-size: 20px;
            font-weight: bold;
        }
        .summary-value.rental { color: #004F9F; }
        .summary-value.penalty { color: #DC2626; }
        .summary-value.total { color: #10B981; }
        .divider {
            width: 1px;
            height: 40px;
            background: #E5E7EB;
        }
        @media (max-width: 768px) {
            .summary-card {
                flex-direction: column;
            }
            .divider {
                width: 100%;
                height: 1px;
            }
        }
    </style>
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
            <a href="/mop_rental/my_rentals.php" class="tab-link active">My Rentals</a>
            <a href="/mop_rental/overdue_rentals.php" class="tab-link">Overdue</a>
        </div>

        <!-- Info Card -->
        <div class="info-card">
            <p><strong> Rental Information:</strong> Items are rented for <strong>7 days</strong>. Overdue penalty: ₱5/day. Payment must be made at the office.</p>
        </div>

        <!-- Summary Card -->
        <div class="summary-card">
            <div class="summary-item">
                <div class="summary-label">Total Rental Fees</div>
                <div class="summary-value rental">₱<?php echo number_format($total_rental_fees, 2); ?></div>
            </div>
            <div class="divider"></div>
            <div class="summary-item">
                <div class="summary-label">Overdue Penalties</div>
                <div class="summary-value penalty">₱<?php echo number_format($total_penalties, 2); ?></div>
            </div>
            <div class="divider"></div>
            <div class="summary-item">
                <div class="summary-label">Total Amount</div>
                <div class="summary-value total">₱<?php echo number_format($total_overall, 2); ?></div>
            </div>
            <div class="divider"></div>
            <div class="summary-item">
                <div class="summary-label">Overdue Items</div>
                <div class="summary-value" style="color: <?php echo $overdue_count > 0 ? '#DC2626' : '#10B981'; ?>"><?php echo $overdue_count; ?></div>
            </div>
        </div>

        <h1 class="page-title"><?php echo $title; ?></h1>

        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>

        <div class="table-container">
            <?php if (count($rentals) > 0): ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Item Code</th>
                            <th>Item Name</th>
                            <th>Category</th>
                            <th>Rental Fee</th>
                            <th>Rent Date</th>
                            <th>Due Date</th>
                            <th>Days Overdue</th>
                            <th>Penalty</th>
                            <th>Total</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rentals as $rental): 
                            // Calculate due date (borrow_date + 7 days)
                            $due_date = date('M d, Y', strtotime($rental['borrow_date'] . ' + 7 days'));
                            
                            // Calculate overdue days
                            $days_overdue = 0;
                            $penalty_amount = 0;
                            $total_amount = $rental['rental_price'];
                            
                            if ($rental['status'] == 'approved' && $rental['return_date'] == NULL) {
                                $borrow_date_obj = new DateTime($rental['borrow_date']);
                                $today = new DateTime();
                                $days_passed = $today->diff($borrow_date_obj)->days;
                                $days_overdue = $days_passed > 7 ? $days_passed - 7 : 0;
                                $penalty_amount = $days_overdue * 5;
                                $total_amount = $rental['rental_price'] + $penalty_amount;
                            }
                            
                            $row_class = $days_overdue > 0 ? 'style="background: #FEF2F2;"' : '';
                        ?>
                            <tr <?php echo $row_class; ?>>
                                <td><strong><?php echo htmlspecialchars($rental['item_code']); ?></strong></td>
                                <td><?php echo htmlspecialchars($rental['item_name']); ?></td>
                                <td><?php echo getCategoryBadge($rental['category']); ?></td>
                                <td class="price-amount">₱<?php echo number_format($rental['rental_price'], 2); ?></td>
                                <td><?php echo date('M d, Y', strtotime($rental['borrow_date'])); ?></td>
                                <td><?php echo $due_date; ?></td>
                                <td>
                                    <?php if ($days_overdue > 0): ?>
                                        <span style="color: #DC2626; font-weight: bold;"><?php echo $days_overdue; ?> days</span>
                                    <?php else: ?>
                                        <span style="color: #10B981;">0 days</span>
                                    <?php endif; ?>
                                 </div>
                                <td class="penalty-amount">₱<?php echo number_format($penalty_amount, 2); ?></td>
                                <td>
                                    <span class="total-amount">₱<?php echo number_format($total_amount, 2); ?></span>
                                 </div>
                                <td>
                                    <?php 
                                    if ($rental['status'] == 'pending') {
                                        echo '<span class="status-badge status-pending">Pending</span>';
                                        if ($rental['payment_status'] ?? '') {
                                            echo '<br><span class="payment-status payment-unpaid">Unpaid</span>';
                                        }
                                    } elseif ($rental['status'] == 'approved') {
                                        echo '<span class="status-badge status-approved">Approved</span>';
                                        if ($days_overdue > 0) {
                                            echo '<br><span style="font-size: 11px; color: #DC2626;">Overdue</span>';
                                        }
                                    } elseif ($rental['status'] == 'returned') {
                                        echo '<span class="status-badge status-returned">Returned</span>';
                                    } else {
                                        echo getRentalStatusBadge($rental['status']);
                                    }
                                    ?>
                                 </div>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">No <?php echo strtolower($title); ?> found.</div>
            <?php endif; ?>
        </div>

        <!-- Payment Instructions -->
        <div class="info-card" style="margin-top: 10px;">
            <p><strong> Payment Instructions:</strong> Pay rental fees at the University Office. For overdue items, penalties will be added to your total amount.</p>
        </div>
    </div>
</body>
</html>