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

// Handle return request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['return_rental_id'])) {
    $rental_id = $_POST['return_rental_id'];
    
    $stmt = $pdo->prepare("SELECT * FROM rentals WHERE id = ? AND user_id = ? AND status = 'approved' AND return_date IS NULL");
    $stmt->execute([$rental_id, $user_id]);
    $rental = $stmt->fetch();
    
    if ($rental) {
        $stmt = $pdo->prepare("UPDATE rentals SET status = 'pending_return' WHERE id = ?");
        if ($stmt->execute([$rental_id])) {
            $success = "Return request submitted. Admin will verify the item condition.";
        } else {
            $error = "Failed to submit return request.";
        }
    } else {
        $error = "Invalid rental record.";
    }
}

// Get tab filter
$tab = $_GET['tab'] ?? 'all';

if ($tab == 'active') {
    $stmt = $pdo->prepare("
        SELECT r.*, i.item_code, i.item_name, i.category 
        FROM rentals r 
        JOIN items i ON r.item_id = i.id 
        WHERE r.user_id = ? AND r.status = 'approved' AND r.return_date IS NULL
        ORDER BY r.created_at DESC
    ");
} elseif ($tab == 'pending') {
    $stmt = $pdo->prepare("
        SELECT r.*, i.item_code, i.item_name, i.category 
        FROM rentals r 
        JOIN items i ON r.item_id = i.id 
        WHERE r.user_id = ? AND r.status = 'pending'
        ORDER BY r.created_at DESC
    ");
} else {
    $stmt = $pdo->prepare("
        SELECT r.*, i.item_code, i.item_name, i.category 
        FROM rentals r 
        JOIN items i ON r.item_id = i.id 
        WHERE r.user_id = ? 
        ORDER BY r.created_at DESC
    ");
}
$stmt->execute([$user_id]);
$rentals = $stmt->fetchAll();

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
    <title><?php echo $title; ?> - Dorm Item Rental</title>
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
            <a href="/mop_rental/my_rentals.php" class="tab-link active">📋 My Rentals</a>
            <a href="/mop_rental/overdue_rentals.php" class="tab-link">⚠️ Overdue Rentals</a>
        </div>

        <h1 class="page-title"><?php echo $title; ?></h1>

        <?php if ($success): ?>
            <div class="alert alert-success">✓ <?php echo $success; ?></div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-error">✗ <?php echo $error; ?></div>
        <?php endif; ?>

        <div class="table-container">
            <?php if (count($rentals) > 0): ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Item Code</th>
                            <th>Item Name</th>
                            <th>Category</th>
                            <th>Borrow Date</th>
                            <th>Status</th>
                            <?php if ($tab == 'active'): ?>
                                <th>Action</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rentals as $rental): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($rental['item_code']); ?></td>
                                <td><?php echo htmlspecialchars($rental['item_name']); ?></td>
                                <td><?php echo getCategoryBadge($rental['category']); ?></td>
                                <td><?php echo date('M d, Y', strtotime($rental['borrow_date'])); ?></td>
                                <td><?php echo getRentalStatusBadge($rental['status']); ?></td>
                                <?php if ($tab == 'active'): ?>
                                    <td>
                                        <form method="POST">
                                            <input type="hidden" name="return_rental_id" value="<?php echo $rental['id']; ?>">
                                            <button type="submit" class="btn-warning">Request Return</button>
                                        </form>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">📭 No <?php echo strtolower($title); ?> found.</div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>