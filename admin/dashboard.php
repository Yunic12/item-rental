<?php
require_once '../includes/db_connect.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('../index.php');
}

// Get all statistics for admin dashboard
// Total items
$stmt = $pdo->query("SELECT COUNT(*) as count FROM items");
$total_items = $stmt->fetch()['count'];

// Available items
$stmt = $pdo->query("SELECT COUNT(*) as count FROM items WHERE status = 'available'");
$available_items = $stmt->fetch()['count'];

// Rented items
$stmt = $pdo->query("SELECT COUNT(*) as count FROM items WHERE status = 'rented'");
$rented_items = $stmt->fetch()['count'];

// Damaged items
$stmt = $pdo->query("SELECT COUNT(*) as count FROM items WHERE status = 'damaged'");
$damaged_items = $stmt->fetch()['count'];

// Pending approvals
$stmt = $pdo->query("SELECT COUNT(*) as count FROM rentals WHERE status = 'pending'");
$pending_approvals = $stmt->fetch()['count'];

// Pending returns
$stmt = $pdo->query("SELECT COUNT(*) as count FROM rentals WHERE status = 'pending_return'");
$pending_returns = $stmt->fetch()['count'];

// Active rentals
$stmt = $pdo->query("SELECT COUNT(*) as count FROM rentals WHERE status = 'approved' AND return_date IS NULL");
$active_rentals = $stmt->fetch()['count'];

// Total students
$stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE role = 'student'");
$total_students = $stmt->fetch()['count'];

// Unpaid penalties total amount
$stmt = $pdo->query("SELECT SUM(amount) as total FROM penalties WHERE paid = 'no'");
$unpaid_penalties_total = $stmt->fetch()['total'] ?: 0;

// Get counts by category
$stmt = $pdo->query("SELECT category, COUNT(*) as count FROM items GROUP BY category");
$category_counts = $stmt->fetchAll();

// Recent rentals (last 10)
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
    <title>Admin Dashboard - Item Rental</title>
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
                <li class="nav-item">
                    <a href="dashboard.php" class="nav-link active">
                        <span class="nav-icon">D</span>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="manage_items.php" class="nav-link">
                        <span class="nav-icon">M</span>
                        <span>Manage Items</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="manage_rentals.php" class="nav-link">
                        <span class="nav-icon">R</span>
                        <span>Manage Rentals</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="process_return.php" class="nav-link">
                        <span class="nav-icon">P</span>
                        <span>Process Returns</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="all_rentals.php" class="nav-link">
                        <span class="nav-icon">H</span>
                        <span>Rental History</span>
                    </a>
                </li>
            </ul>
        </aside>

        <main class="main-content">
            <div class="top-bar">
                <h1 class="page-title">Admin Dashboard</h1>
                <div class="user-info">
                    <span class="user-name">Admin: <?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
                    <a href="../logout.php" class="logout-btn">Logout</a>
                </div>
            </div>

            <!-- Stats Grid 1 -->
            <div class="stats-grid">
                <div class="stat-card blue">
                    <div class="stat-label">Total Items</div>
                    <div class="stat-value"><?php echo $total_items; ?></div>
                </div>
                <div class="stat-card green">
                    <div class="stat-label">Available</div>
                    <div class="stat-value"><?php echo $available_items; ?></div>
                </div>
                <div class="stat-card yellow">
                    <div class="stat-label">Rented</div>
                    <div class="stat-value"><?php echo $rented_items; ?></div>
                </div>
                <div class="stat-card red">
                    <div class="stat-label">Damaged</div>
                    <div class="stat-value"><?php echo $damaged_items; ?></div>
                </div>
            </div>

            <!-- Stats Grid 2 -->
            <div class="stats-grid">
                <div class="stat-card blue">
                    <div class="stat-label">Pending Approvals</div>
                    <div class="stat-value"><?php echo $pending_approvals; ?></div>
                    <div><a href="manage_rentals.php?tab=pending" style="font-size: 12px;">View Details</a></div>
                </div>
                <div class="stat-card yellow">
                    <div class="stat-label">Pending Returns</div>
                    <div class="stat-value"><?php echo $pending_returns; ?></div>
                    <div><a href="process_return.php" style="font-size: 12px;">Process Now</a></div>
                </div>
                <div class="stat-card green">
                    <div class="stat-label">Active Rentals</div>
                    <div class="stat-value"><?php echo $active_rentals; ?></div>
                </div>
                <div class="stat-card red">
                    <div class="stat-label">Unpaid Penalties</div>
                    <div class="stat-value">₱<?php echo number_format($unpaid_penalties_total, 2); ?></div>
                </div>
            </div>

            <!-- Stats Grid 3 -->
            <div class="stats-grid">
                <div class="stat-card blue">
                    <div class="stat-label">Total Students</div>
                    <div class="stat-value"><?php echo $total_students; ?></div>
                </div>
            </div>

            <!-- Category Breakdown -->
            <div class="table-container" style="margin-bottom: 30px;">
                <h3 style="padding: 16px; margin: 0; border-bottom: 1px solid #E5E7EB;">Items by Category</h3>
                <div style="padding: 16px; display: flex; flex-wrap: wrap; gap: 15px;">
                    <?php foreach ($category_counts as $cat): ?>
                        <div style="background: #F3F4F6; padding: 10px 20px; border-radius: 8px;">
                            <strong><?php echo htmlspecialchars($cat['category']); ?></strong>: <?php echo $cat['count']; ?> items
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Recent Rentals Table -->
            <div class="table-container">
                <h3 style="padding: 16px; margin: 0; border-bottom: 1px solid #E5E7EB;">Recent Rental Activity</h3>
                <?php if (count($recent_rentals) > 0): ?>
                    <table style="width: 100%;">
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
                    <p style="padding: 40px; text-align: center; color: #6B7280;">No rental activity yet.</p>
                <?php endif; ?>
            </div>
        </main>
    </div>
</body>
</html>