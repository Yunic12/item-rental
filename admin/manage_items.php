<?php
require_once '../includes/db_connect.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('../index.php');
}

$success = '';
$error = '';

// Category list
$categories = ['Apparel', 'Electronics', 'Board and Card Games', 'Sports Equipment', 'Others'];

// Handle add new item
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $item_code = trim($_POST['item_code']);
    $item_name = trim($_POST['item_name']);
    $category = $_POST['category'];
    $status = $_POST['status'];
    
    if (!empty($item_code) && !empty($item_name)) {
        $stmt = $pdo->prepare("INSERT INTO items (item_code, item_name, category, status) VALUES (?, ?, ?, ?)");
        if ($stmt->execute([$item_code, $item_name, $category, $status])) {
            $success = "Item added successfully.";
        } else {
            $error = "Failed to add item. Code may already exist.";
        }
    } else {
        $error = "Please enter item code and name.";
    }
}

// Handle delete item
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    
    // Check if item is currently rented
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM rentals WHERE item_id = ? AND status != 'returned'");
    $stmt->execute([$id]);
    $active_rentals = $stmt->fetch()['count'];
    
    if ($active_rentals == 0) {
        $stmt = $pdo->prepare("DELETE FROM items WHERE id = ?");
        if ($stmt->execute([$id])) {
            $success = "Item deleted successfully.";
        } else {
            $error = "Failed to delete item.";
        }
    } else {
        $error = "Cannot delete item that is currently rented or pending.";
    }
}

// Handle update item status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update') {
    $item_id = $_POST['item_id'];
    $status = $_POST['status'];
    
    $stmt = $pdo->prepare("UPDATE items SET status = ? WHERE id = ?");
    if ($stmt->execute([$status, $item_id])) {
        $success = "Item status updated.";
    } else {
        $error = "Failed to update status.";
    }
}

// Handle edit item details
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit') {
    $item_id = $_POST['item_id'];
    $item_code = trim($_POST['item_code']);
    $item_name = trim($_POST['item_name']);
    $category = $_POST['category'];
    
    $stmt = $pdo->prepare("UPDATE items SET item_code = ?, item_name = ?, category = ? WHERE id = ?");
    if ($stmt->execute([$item_code, $item_name, $category, $item_id])) {
        $success = "Item details updated.";
    } else {
        $error = "Failed to update item details.";
    }
}

// Get category filter
$category_filter = $_GET['category'] ?? 'all';

// Get all items with optional category filter
if ($category_filter != 'all') {
    $stmt = $pdo->prepare("SELECT * FROM items WHERE category = ? ORDER BY category, item_code");
    $stmt->execute([$category_filter]);
} else {
    $stmt = $pdo->query("SELECT * FROM items ORDER BY category, item_code");
}
$items = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Items - Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .category-filter {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-bottom: 20px;
            padding: 12px;
            background: #F9FAFB;
            border-radius: 12px;
        }
        .filter-link {
            padding: 6px 16px;
            border-radius: 20px;
            text-decoration: none;
            font-size: 13px;
            background: #E5E7EB;
            color: #374151;
        }
        .filter-link.active {
            background: #1E3A5F;
            color: white;
        }
        .edit-form {
            display: inline-flex;
            gap: 5px;
            align-items: center;
            flex-wrap: wrap;
        }
        .edit-input {
            padding: 4px 8px;
            font-size: 12px;
            border: 1px solid #D1D5DB;
            border-radius: 4px;
            width: 100px;
        }
    </style>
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
                <li class="nav-item"><a href="manage_items.php" class="nav-link active">Manage Items</a></li>
                <li class="nav-item"><a href="manage_rentals.php" class="nav-link">Manage Rentals</a></li>
                <li class="nav-item"><a href="process_return.php" class="nav-link">Process Returns</a></li>
                <li class="nav-item"><a href="all_rentals.php" class="nav-link">Rental History</a></li>
            </ul>
        </aside>

        <main class="main-content">
            <div class="top-bar">
                <h1 class="page-title">Manage Items</h1>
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

            <!-- Add New Item Form -->
            <div class="table-container" style="margin-bottom: 30px;">
                <h3 style="padding: 16px; margin: 0; border-bottom: 1px solid #E5E7EB;">Add New Item</h3>
                <form method="POST" style="padding: 16px;">
                    <input type="hidden" name="action" value="add">
                    <div style="display: flex; gap: 10px; align-items: flex-end; flex-wrap: wrap;">
                        <div style="flex: 1; min-width: 120px;">
                            <label style="display: block; margin-bottom: 5px;">Item Code</label>
                            <input type="text" name="item_code" required placeholder="CAT-001" style="width: 100%; padding: 8px; border: 1px solid #D1D5DB; border-radius: 6px;">
                        </div>
                        <div style="flex: 1; min-width: 120px;">
                            <label style="display: block; margin-bottom: 5px;">Item Name</label>
                            <input type="text" name="item_name" required placeholder="Item name" style="width: 100%; padding: 8px; border: 1px solid #D1D5DB; border-radius: 6px;">
                        </div>
                        <div style="flex: 1; min-width: 150px;">
                            <label style="display: block; margin-bottom: 5px;">Category</label>
                            <select name="category" style="width: 100%; padding: 8px; border: 1px solid #D1D5DB; border-radius: 6px;">
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo $cat; ?>"><?php echo $cat; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div style="flex: 1; min-width: 120px;">
                            <label style="display: block; margin-bottom: 5px;">Initial Status</label>
                            <select name="status" style="width: 100%; padding: 8px; border: 1px solid #D1D5DB; border-radius: 6px;">
                                <option value="available">Available</option>
                                <option value="damaged">Damaged</option>
                            </select>
                        </div>
                        <div>
                            <button type="submit" class="btn btn-primary">Add Item</button>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Category Filter -->
            <div class="category-filter">
                <a href="?category=all" class="filter-link <?php echo $category_filter == 'all' ? 'active' : ''; ?>">All Categories</a>
                <?php foreach ($categories as $cat): ?>
                    <a href="?category=<?php echo urlencode($cat); ?>" class="filter-link <?php echo $category_filter == $cat ? 'active' : ''; ?>">
                        <?php echo $cat; ?>
                    </a>
                <?php endforeach; ?>
            </div>

            <!-- Items List -->
            <div class="table-container">
                <h3 style="padding: 16px; margin: 0; border-bottom: 1px solid #E5E7EB;">
                    All Items 
                    <?php if ($category_filter != 'all'): ?>
                        - <?php echo htmlspecialchars($category_filter); ?>
                    <?php endif; ?>
                    (<?php echo count($items); ?>)
                </h3>
                <?php if (count($items) > 0): ?>
                    <div style="overflow-x: auto;">
                        <table style="width: 100%;">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Item Code</th>
                                    <th>Item Name</th>
                                    <th>Category</th>
                                    <th>Status</th>
                                    <th>Date Added</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($items as $item): ?>
                                    <tr>
                                        <td><?php echo $item['id']; ?></td>
                                        <td>
                                            <form method="POST" class="edit-form">
                                                <input type="hidden" name="action" value="edit">
                                                <input type="hidden" name="item_id" value="<?php echo $item['id']; ?>">
                                                <input type="text" name="item_code" value="<?php echo htmlspecialchars($item['item_code']); ?>" class="edit-input" required>
                                         </td>
                                         <td>
                                                <input type="text" name="item_name" value="<?php echo htmlspecialchars($item['item_name']); ?>" class="edit-input" required>
                                         </td>
                                         <td>
                                                <select name="category" style="padding: 4px 8px; border-radius: 4px;">
                                                    <?php foreach ($categories as $cat): ?>
                                                        <option value="<?php echo $cat; ?>" <?php echo $item['category'] == $cat ? 'selected' : ''; ?>><?php echo $cat; ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                         </td>
                                         <td>
                                                <select name="status" onchange="this.form.submit()" style="padding: 4px 8px;">
                                                    <option value="available" <?php echo $item['status'] == 'available' ? 'selected' : ''; ?>>Available</option>
                                                    <option value="rented" <?php echo $item['status'] == 'rented' ? 'selected' : ''; ?>>Rented</option>
                                                    <option value="damaged" <?php echo $item['status'] == 'damaged' ? 'selected' : ''; ?>>Damaged</option>
                                                </select>
                                                <button type="submit" style="margin-left: 5px; padding: 4px 8px; background: #3B82F6; color: white; border: none; border-radius: 4px; cursor: pointer;">Save</button>
                                            </form>
                                         </td>
                                         <td><?php echo date('M d, Y', strtotime($item['created_at'])); ?></td>
                                         <td>
                                            <a href="?delete=<?php echo $item['id']; ?>" onclick="return confirm('Delete this item?')" style="color: #DC2626;">Delete</a>
                                         </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p style="padding: 40px; text-align: center; color: #6B7280;">No items found. Add your first item above.</p>
                <?php endif; ?>
            </div>
        </main>
    </div>
</body>
</html>