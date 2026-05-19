<?php
require_once '../includes/db_connect.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('../index.php');
}

$success = '';
$error = '';

// Handle approve rental
if (isset($_GET['approve'])) {
    $rental_id = $_GET['approve'];
    
    $stmt = $pdo->prepare("UPDATE rentals SET status = 'approved' WHERE id = ? AND status = 'pending'");
    if ($stmt->execute([$rental_id])) {
        $success = "Rental request approved.";
    } else {
        $error = "Failed to approve.";
    }
}

// Handle reject rental
if (isset($_GET['reject'])) {
    $rental_id = $_GET['reject'];
    
    $stmt = $pdo->prepare("SELECT item_id FROM rentals WHERE id = ?");
    $stmt->execute([$rental_id]);
    $rental = $stmt->fetch();
    
    if ($rental) {
        $stmt = $pdo->prepare("UPDATE items SET status = 'available' WHERE id = ?");
        $stmt->execute([$rental['item_id']]);
        
        $stmt = $pdo->prepare("DELETE FROM rentals WHERE id = ?");
        $stmt->execute([$rental_id]);
        
        $success = "Rental request rejected.";
    } else {
        $error = "Rental not found.";
    }
}

// Get pending rentals
$stmt = $pdo->query("
    SELECT r.*, u.name as user_name, u.email, i.item_code, i.item_name, i.category 
    FROM rentals r 
    JOIN users u ON r.user_id = u.id 
    JOIN items i ON r.item_id = i.id 
    WHERE r.status = 'pending' 
    ORDER BY r.created_at ASC
");
$pending_rentals = $stmt->fetchAll();

// Get active rentals
$stmt = $pdo->query("
    SELECT r.*, u.name as user_name, u.email, i.item_code, i.item_name, i.category 
    FROM rentals r 
    JOIN users u ON r.user_id = u.id 
    JOIN items i ON r.item_id = i.id 
    WHERE r.status = 'approved' AND r.return_date IS NULL
    ORDER BY r.borrow_date ASC
");
$active_rentals = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Rentals - Admin</title>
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
                <li class="nav-item"><a href="manage_rentals.php" class="nav-link active">Manage Rentals</a></li>
                <li class="nav-item"><a href="process_return.php" class="nav-link">Process Returns</a></li>
                <li class="nav-item"><a href="all_rentals.php" class="nav-link">Rental History</a></li>
            </ul>
        </aside>

        <main class="main-content">
            <div class="top-bar">
                <h1 class="page-title">Manage Rentals</h1>
                <div class="user-info">
                    <span class="user-name">Admin: <?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
                    <a href="../logout.php" class="logout-btn">Logout</a>
                </div>
            </div>

            <?php if ($success): ?>
                <div class="alert alert-success" style="background: #D1FAE5; color: #065F46; padding: 12px; border-radius: 8px; margin-bottom: 20px;">
                    ✓ <?php echo $success; ?>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-error" style="background: #FEE2E2; color: #DC2626; padding: 12px; border-radius: 8px; margin-bottom: 20px;">
                    ✗ <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <!-- Pending Approvals -->
            <div class="table-container" style="margin-bottom: 30px;">
                <h3 style="padding: 16px; margin: 0; border-bottom: 1px solid #E5E7EB; background: #FEF3C7;">
                    Pending Approvals (<?php echo count($pending_rentals); ?>)
                </h3>
                <?php if (count($pending_rentals) > 0): ?>
                    <div style="overflow-x: auto;">
                        <table style="width: 100%;">
                            <thead>
                                <tr>
                                    <th>Student</th>
                                    <th>Email</th>
                                    <th>Item Code</th>
                                    <th>Item Name</th>
                                    <th>Category</th>
                                    <th>Request Date</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($pending_rentals as $rental): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($rental['user_name']); ?></td>
                                        <td><?php echo htmlspecialchars($rental['email']); ?></td>
                                        <td><strong><?php echo htmlspecialchars($rental['item_code']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($rental['item_name']); ?></td>
                                        <td><?php echo getCategoryBadge($rental['category']); ?></td>
                                        <td><?php echo date('M d, Y', strtotime($rental['borrow_date'])); ?></td>
                                        <td>
                                            <a href="?approve=<?php echo $rental['id']; ?>" class="btn btn-primary" style="padding: 4px 12px; font-size: 12px; display: inline-block; margin-right: 5px;">Approve</a>
                                            <a href="?reject=<?php echo $rental['id']; ?>" class="btn" style="padding: 4px 12px; font-size: 12px; background: #DC2626; color: white; display: inline-block;" onclick="return confirm('Reject this request?')">Reject</a>
                                         </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p style="padding: 40px; text-align: center; color: #6B7280;">No pending approvals.</p>
                <?php endif; ?>
            </div>

            <!-- Active Rentals -->
            <div class="table-container">
                <h3 style="padding: 16px; margin: 0; border-bottom: 1px solid #E5E7EB; background: #DBEAFE;">
                    Active Rentals (<?php echo count($active_rentals); ?>)
                </h3>
                <?php if (count($active_rentals) > 0): ?>
                    <div style="overflow-x: auto;">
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
                                <?php foreach ($active_rentals as $rental): ?>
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
                    </div>
                <?php else: ?>
                    <p style="padding: 40px; text-align: center; color: #6B7280;">No active rentals.</p>
                <?php endif; ?>
            </div>
        </main>
    </div>
</body>
</html>