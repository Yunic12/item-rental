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
    
    $stmt = $pdo->prepare("SELECT status FROM items WHERE id = ?");
    $stmt->execute([$item_id]);
    $item = $stmt->fetch();
    
    if ($item && $item['status'] === 'available') {
        $stmt = $pdo->prepare("INSERT INTO rentals (user_id, item_id, borrow_date, status) VALUES (?, ?, ?, 'pending')");
        if ($stmt->execute([$user_id, $item_id, $borrow_date])) {
            $stmt = $pdo->prepare("UPDATE items SET status = 'rented' WHERE id = ?");
            $stmt->execute([$item_id]);
            $success = "Borrow request submitted. Wait for admin approval.";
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
    <title>Borrow Item - Dorm Item Rental</title>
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
            <a href="/mop_rental/borrow_item.php" class="tab-link active">📦 Borrow Item</a>
            <a href="/mop_rental/my_rentals.php" class="tab-link">📋 My Rentals</a>
            <a href="/mop_rental/overdue_rentals.php" class="tab-link">⚠️ Overdue Rentals</a>
        </div>

        <?php if ($success): ?>
            <div class="alert alert-success">✓ <?php echo $success; ?></div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-error">✗ <?php echo $error; ?></div>
        <?php endif; ?>

        <?php if ($active_count >= $max_rentals): ?>
            <div class="alert alert-warning">
                ⚠ You already have <?php echo $active_count; ?> active rental(s). Maximum is <?php echo $max_rentals; ?>.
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
            <h3 style="padding: 16px; margin: 0; border-bottom: 1px solid #E5E7EB;">
                Available Items (<?php echo count($available_items_list); ?>)
            </h3>
            <?php if (count($available_items_list) > 0): ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Item Code</th>
                            <th>Item Name</th>
                            <th>Category</th>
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
                                <td><?php echo getItemStatusBadge($item['status']); ?></td>
                                <td>
                                    <?php if ($active_count < $max_rentals): ?>
                                        <form method="POST">
                                            <input type="hidden" name="item_id" value="<?php echo $item['id']; ?>">
                                            <button type="submit" class="btn-primary">Borrow</button>
                                        </form>
                                    <?php else: ?>
                                        <button class="btn-disabled" disabled>Max Rentals</button>
                                    <?php endif; ?>
                                </td>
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