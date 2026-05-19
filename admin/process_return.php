<?php
require_once '../includes/db_connect.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('../index.php');
}

$success = '';
$error = '';

// Process return with condition
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['process_return'])) {
    $rental_id = $_POST['rental_id'];
    $condition = $_POST['condition'];
    $penalty_amount = $_POST['penalty_amount'] ?? 0;
    
    $stmt = $pdo->prepare("SELECT * FROM rentals WHERE id = ? AND status = 'pending_return'");
    $stmt->execute([$rental_id]);
    $rental = $stmt->fetch();
    
    if ($rental) {
        $stmt = $pdo->prepare("UPDATE rentals SET status = 'returned', return_date = CURDATE() WHERE id = ?");
        $stmt->execute([$rental_id]);
        
        if ($condition == 'good') {
            $stmt = $pdo->prepare("UPDATE items SET status = 'available' WHERE id = ?");
            $stmt->execute([$rental['item_id']]);
            $success = "Item returned successfully. Status: Good.";
        } elseif ($condition == 'dirty') {
            $stmt = $pdo->prepare("UPDATE items SET status = 'available' WHERE id = ?");
            $stmt->execute([$rental['item_id']]);
            $success = "Item returned successfully. Status: Dirty (will be cleaned).";
        } elseif ($condition == 'damaged') {
            $stmt = $pdo->prepare("UPDATE items SET status = 'damaged' WHERE id = ?");
            $stmt->execute([$rental['item_id']]);
            
            if ($penalty_amount > 0) {
                $stmt = $pdo->prepare("INSERT INTO penalties (rental_id, amount, reason, paid) VALUES (?, ?, ?, 'no')");
                $stmt->execute([$rental_id, $penalty_amount, 'Damaged item']);
                $success = "Item marked as damaged. Penalty of ₱" . number_format($penalty_amount, 2) . " added.";
            } else {
                $success = "Item marked as damaged. No penalty added.";
            }
        }
    } else {
        $error = "Rental not found or already processed.";
    }
}

// Get pending returns
$stmt = $pdo->query("
    SELECT r.*, u.name as user_name, u.email, i.item_code, i.item_name, i.category 
    FROM rentals r 
    JOIN users u ON r.user_id = u.id 
    JOIN items i ON r.item_id = i.id 
    WHERE r.status = 'pending_return'
    ORDER BY r.created_at ASC
");
$pending_returns = $stmt->fetchAll();

// Get recently processed returns
$stmt = $pdo->query("
    SELECT r.*, u.name as user_name, i.item_code, i.item_name, i.category, p.amount as penalty_amount, p.paid 
    FROM rentals r 
    JOIN users u ON r.user_id = u.id 
    JOIN items i ON r.item_id = i.id 
    LEFT JOIN penalties p ON r.id = p.rental_id
    WHERE r.status = 'returned' 
    ORDER BY r.return_date DESC 
    LIMIT 10
");
$recent_returns = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Process Returns - Admin</title>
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
                <li class="nav-item"><a href="process_return.php" class="nav-link active">Process Returns</a></li>
                <li class="nav-item"><a href="all_rentals.php" class="nav-link">Rental History</a></li>
            </ul>
        </aside>

        <main class="main-content">
            <div class="top-bar">
                <h1 class="page-title">Process Returns</h1>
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

            <!-- Pending Returns Section -->
            <div class="table-container" style="margin-bottom: 30px;">
                <h3 style="padding: 16px; margin: 0; border-bottom: 1px solid #E5E7EB; background: #FEF3C7; color: #92400E;">
                    Pending Returns - Waiting for Verification
                    <span style="float: right; font-size: 14px;">Count: <?php echo count($pending_returns); ?></span>
                </h3>
                <?php if (count($pending_returns) > 0): ?>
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
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($pending_returns as $rental): ?>
                                    <tr>
                                        <td><strong><?php echo htmlspecialchars($rental['user_name']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($rental['email']); ?></td>
                                        <td><?php echo htmlspecialchars($rental['item_code']); ?></td>
                                        <td><?php echo htmlspecialchars($rental['item_name']); ?></td>
                                        <td><?php echo getCategoryBadge($rental['category']); ?></td>
                                        <td><?php echo date('M d, Y', strtotime($rental['borrow_date'])); ?></td>
                                        <td>
                                            <form method="POST" style="display: flex; gap: 8px; flex-wrap: wrap;">
                                                <input type="hidden" name="rental_id" value="<?php echo $rental['id']; ?>">
                                                <select name="condition" required style="padding: 6px 10px; border-radius: 6px; border: 1px solid #D1D5DB;">
                                                    <option value="">Select Condition</option>
                                                    <option value="good">Good</option>
                                                    <option value="dirty">Dirty</option>
                                                    <option value="damaged">Damaged</option>
                                                </select>
                                                <input type="number" name="penalty_amount" placeholder="Penalty (₱)" step="0.01" style="width: 110px; padding: 6px 10px; border-radius: 6px; border: 1px solid #D1D5DB;">
                                                <button type="submit" name="process_return" class="btn btn-primary" style="padding: 6px 16px; font-size: 13px;">
                                                    Process
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p style="padding: 40px; text-align: center; color: #6B7280;">No pending returns. All good!</p>
                <?php endif; ?>
            </div>

            <!-- Recently Processed Returns -->
            <div class="table-container">
                <h3 style="padding: 16px; margin: 0; border-bottom: 1px solid #E5E7EB; background: #D1FAE5; color: #065F46;">
                    Recently Processed Returns
                </h3>
                <?php if (count($recent_returns) > 0): ?>
                    <div style="overflow-x: auto;">
                        <table style="width: 100%;">
                            <thead>
                                <tr>
                                    <th>Student</th>
                                    <th>Item Code</th>
                                    <th>Item Name</th>
                                    <th>Category</th>
                                    <th>Borrow Date</th>
                                    <th>Return Date</th>
                                    <th>Penalty</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_returns as $rental): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($rental['user_name']); ?></td>
                                        <td><?php echo htmlspecialchars($rental['item_code']); ?></td>
                                        <td><?php echo htmlspecialchars($rental['item_name']); ?></td>
                                        <td><?php echo getCategoryBadge($rental['category']); ?></td>
                                        <td><?php echo date('M d, Y', strtotime($rental['borrow_date'])); ?></td>
                                        <td><?php echo date('M d, Y', strtotime($rental['return_date'])); ?></td>
                                        <td>
                                            <?php if ($rental['penalty_amount'] > 0): ?>
                                                <span style="color: #DC2626; font-weight: bold;">₱<?php echo number_format($rental['penalty_amount'], 2); ?></span>
                                                <span class="badge <?php echo $rental['paid'] == 'yes' ? 'badge-approved' : 'badge-damaged'; ?>" style="margin-left: 5px;">
                                                    <?php echo $rental['paid'] == 'yes' ? 'Paid' : 'Unpaid'; ?>
                                                </span>
                                            <?php else: ?>
                                                <span style="color: #10B981;">No penalty</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo getRentalStatusBadge($rental['status']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p style="padding: 40px; text-align: center; color: #6B7280;">No processed returns yet.</p>
                <?php endif; ?>
            </div>

            <!-- Instructions Card -->
            <div style="margin-top: 30px; padding: 20px; background: #DBEAFE; border-radius: 12px; border-left: 4px solid #1E3A5F;">
                <h4 style="color: #1E3A5F; margin-bottom: 12px;">How to Process Returns</h4>
                <ul style="margin-left: 20px; color: #334155; line-height: 1.6;">
                    <li><strong>Good:</strong> Item is clean and undamaged → Back to inventory, no penalty</li>
                    <li><strong>Dirty:</strong> Item needs cleaning → Back to inventory after cleaning, no penalty</li>
                    <li><strong>Damaged:</strong> Item is broken/damaged → Mark as damaged, add penalty amount</li>
                </ul>
                <p style="margin-top: 12px; color: #1E40AF; font-size: 13px;">
                    Note: Penalty amounts are set by the dormitory officer based on damage severity.
                </p>
            </div>
        </main>
    </div>
</body>
</html>