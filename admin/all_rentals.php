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
    <title>Rental History - Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="app-container">
        <aside class="sidebar">
            <div class="sidebar-header">
                <div class="logo">R</div>
                <h3>Admin Panel</h3>
            </div>
            <ul class="nav-menu">
                <li class="nav-item"><a href="dashboard.php" class="nav-link">Dashboard</a></li>
                <li class="nav-item"><a href="manage_items.php" class="nav-link">Manage Items</a></li>
                <li class="nav-item"><a href="manage_rentals.php" class="nav-link">Manage Rentals</a></li>
                <li class="nav-item"><a href="process_return.php" class="nav-link">Process Returns</a></li>
                <li class="nav-item"><a href="all_rentals.php" class="nav-link active">Rental History</a></li>
            </ul>
        </aside>

        <main class="main-content">
            <div class="top-bar">
                <h1 class="page-title">Rental History</h1>
                <div class="user-info">
                    <span class="user-name">Admin: <?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
                    <a href="../logout.php" class="logout-btn">Logout</a>
                </div>
            </div>

            <!-- Filter Tabs -->
            <div style="margin-bottom: 20px; display: flex; gap: 10px; flex-wrap: wrap;">
                <a href="?status=all" class="btn <?php echo $status_filter == 'all' ? 'btn-primary' : ''; ?>" style="padding: 6px 16px;">All</a>
                <a href="?status=pending" class="btn <?php echo $status_filter == 'pending' ? 'btn-primary' : ''; ?>" style="padding: 6px 16px;">Pending</a>
                <a href="?status=approved" class="btn <?php echo $status_filter == 'approved' ? 'btn-primary' : ''; ?>" style="padding: 6px 16px;">Approved</a>
                <a href="?status=returned" class="btn <?php echo $status_filter == 'returned' ? 'btn-primary' : ''; ?>" style="padding: 6px 16px;">Returned</a>
                <a href="?status=pending_return" class="btn <?php echo $status_filter == 'pending_return' ? 'btn-primary' : ''; ?>" style="padding: 6px 16px;">Pending Return</a>
            </div>

            <div class="table-container">
                <h3 style="padding: 16px; margin: 0; border-bottom: 1px solid #E5E7EB;">
                    All Rentals (<?php echo count($rentals); ?>)
                </h3>
                <?php if (count($rentals) > 0): ?>
                    <div style="overflow-x: auto;">
                        <table style="width: 100%;">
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
                                        <td><?php echo htmlspecialchars($rental['user_name']); ?></td>
                                        <td><?php echo htmlspecialchars($rental['email']); ?></td>
                                        <td><?php echo htmlspecialchars($rental['item_code']); ?></td>
                                        <td><?php echo htmlspecialchars($rental['item_name']); ?></td>
                                        <td><?php echo getCategoryBadge($rental['category']); ?>
                                        <td><?php echo date('M d, Y', strtotime($rental['borrow_date'])); ?></td>
                                        <td>
                                            <?php 
                                            echo $rental['return_date'] ? date('M d, Y', strtotime($rental['return_date'])) : '—';
                                            ?>
                                         </td>
                                        <td><?php echo getRentalStatusBadge($rental['status']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p style="padding: 40px; text-align: center; color: #6B7280;">No rentals found.</p>
                <?php endif; ?>
            </div>
        </main>
    </div>
</body>
</html>