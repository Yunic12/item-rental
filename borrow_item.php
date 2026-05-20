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

// Handle borrow request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['item_id'])) {
    $item_id = $_POST['item_id'];
    $borrow_date = date('Y-m-d');
    $payment_deadline = date('Y-m-d H:i:s', strtotime('+24 hours'));
    
    // Get item details including rental price
    $stmt = $pdo->prepare("SELECT * FROM items WHERE id = ?");
    $stmt->execute([$item_id]);
    $item = $stmt->fetch();
    
    if ($item && $item['status'] === 'available') {
        $stmt = $pdo->prepare("
            INSERT INTO rentals (user_id, item_id, borrow_date, status, rental_fee, payment_status, payment_deadline) 
            VALUES (?, ?, ?, 'pending', ?, 'unpaid', ?)
        ");
        if ($stmt->execute([$user_id, $item_id, $borrow_date, $item['rental_price'], $payment_deadline])) {
            $stmt = $pdo->prepare("UPDATE items SET status = 'rented' WHERE id = ?");
            $stmt->execute([$item_id]);
            $success = "Rental request submitted! Please go to the office to pay ₱" . number_format($item['rental_price'], 2) . " within 24 hours.";
        } else {
            $error = "Failed to submit request.";
        }
    } else {
        $error = "Item is no longer available.";
    }
}

// Get category filter
$category_filter = $_GET['category'] ?? 'all';

if ($category_filter != 'all') {
    $stmt = $pdo->prepare("SELECT * FROM items WHERE status = 'available' AND category = ? ORDER BY category, item_code");
    $stmt->execute([$category_filter]);
} else {
    $stmt = $pdo->query("SELECT * FROM items WHERE status = 'available' ORDER BY category, item_code");
}
$available_items_list = $stmt->fetchAll();

$stmt = $pdo->query("SELECT DISTINCT category FROM items ORDER BY category");
$categories = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM rentals WHERE user_id = ? AND status = 'approved' AND return_date IS NULL");
$stmt->execute([$user_id]);
$active_count = $stmt->fetch()['count'];
$max_rentals = 3;

$active_page = 'borrow';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>University Rental Services - Rent Item</title>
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
            <a href="/mop_rental/borrow_item.php" class="tab-link active">Rent Item</a>
            <a href="/mop_rental/my_rentals.php" class="tab-link">My Rentals</a>
            <a href="/mop_rental/overdue_rentals.php" class="tab-link">Overdue</a>
        </div>

        <!-- How to Rent Instructions -->
        <div class="alert alert-info" style="background: #DBEAFE; border-left: 4px solid #004F9F; margin-bottom: 20px;">
            <strong>How to Rent:</strong>
            <ol style="margin-left: 20px; margin-top: 8px; margin-bottom: 0;">
                <li>Click <strong>"Rent"</strong> on your chosen item below</li>
                <li>Go to the <strong>University Office</strong> to pay the rental fee</li>
                <li>Admin will approve your request after payment</li>
                <li>Receive your item from the office</li>
                <li>Return the item within <strong>7 days</strong> to avoid penalties</li>
            </ol>
        </div>

        <?php if ($success): ?>
            <div class="alert alert-success" style="background: #D1FAE5; padding: 16px; border-radius: 8px; margin-bottom: 20px;">
                <strong><?php echo $success; ?></strong>
                <div style="margin-top: 10px; font-size: 13px;">
                    Next steps:
                    <ol style="margin-left: 20px; margin-top: 5px;">
                        <li>Go to the <strong>University Office</strong></li>
                        <li>Pay the rental fee to the staff</li>
                        <li>Admin will approve your request after payment</li>
                        <li>Receive your item</li>
                    </ol>
                    Your request will expire in <strong>24 hours</strong> if unpaid.
                </div>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>

        <?php if ($active_count >= $max_rentals): ?>
            <div class="alert alert-warning">
                You have <?php echo $active_count; ?> active rental(s). Maximum is <?php echo $max_rentals; ?>.
            </div>
        <?php endif; ?>

        <!-- Category Filter -->
        <div class="category-filter">
            <a href="?category=all" class="filter-btn <?php echo $category_filter == 'all' ? 'active' : ''; ?>">All Categories</a>
            <?php foreach ($categories as $cat): ?>
                <a href="?category=<?php echo urlencode($cat['category']); ?>" class="filter-btn <?php echo $category_filter == $cat['category'] ? 'active' : ''; ?>">
                    <?php echo htmlspecialchars($cat['category']); ?>
                </a>
            <?php endforeach; ?>
        </div>

        <!-- Available Items Table -->
        <div class="table-container">
            <h3>Available Items (<?php echo count($available_items_list); ?>)</h3>
            <?php if (count($available_items_list) > 0): ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Item Code</th>
                            <th>Item Name</th>
                            <th>Category</th>
                            <th>Rental Fee (7 days)</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($available_items_list as $item): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($item['item_code']); ?></strong></td>
                                <td><?php echo htmlspecialchars($item['item_name']); ?></td>
                                <td><?php echo getCategoryBadge($item['category']); ?></td>
                                <td><span style="color: #004F9F; font-weight: bold;">₱<?php echo number_format($item['rental_price'], 2); ?></span></td>
                                <td><?php echo getItemStatusBadge($item['status']); ?></td>
                                <td>
                                    <?php if ($active_count < $max_rentals): ?>
                                        <form method="POST">
                                            <input type="hidden" name="item_id" value="<?php echo $item['id']; ?>">
                                            <button type="submit" class="btn-primary">Rent</button>
                                        </form>
                                    <?php else: ?>
                                        <button class="btn-disabled" disabled>Max Rentals</button>
                                    <?php endif; ?>
                                 </div>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">No available items in this category.</div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>