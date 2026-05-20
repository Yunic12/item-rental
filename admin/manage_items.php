<?php
require_once '../includes/db_connect.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('../index.php');
}

$success = '';
$error = '';
$categories = ['Apparel', 'Electronics', 'Board and Card Games', 'Sports Equipment', 'Others'];

// Handle add new item
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $item_code = trim($_POST['item_code']);
    $item_name = trim($_POST['item_name']);
    $category = $_POST['category'];
    $status = $_POST['status'];
    $rental_price = $_POST['rental_price'];
    
    if (!empty($item_code) && !empty($item_name)) {
        $stmt = $pdo->prepare("INSERT INTO items (item_code, item_name, category, status, rental_price) VALUES (?, ?, ?, ?, ?)");
        if ($stmt->execute([$item_code, $item_name, $category, $status, $rental_price])) {
            $success = "Item added successfully.";
        } else {
            $error = "Failed to add item. Code may already exist.";
        }
    } else {
        $error = "Please enter item code and name.";
    }
}

// Handle edit item
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit_item') {
    $item_id = $_POST['item_id'];
    $item_code = trim($_POST['item_code']);
    $item_name = trim($_POST['item_name']);
    $category = $_POST['category'];
    $status = $_POST['status'];
    $rental_price = $_POST['rental_price'];
    
    $stmt = $pdo->prepare("UPDATE items SET item_code = ?, item_name = ?, category = ?, status = ?, rental_price = ? WHERE id = ?");
    if ($stmt->execute([$item_code, $item_name, $category, $status, $rental_price, $item_id])) {
        $success = "Item updated successfully.";
    } else {
        $error = "Failed to update item.";
    }
}

// Handle delete item
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM rentals WHERE item_id = ? AND status != 'returned'");
    $stmt->execute([$id]);
    $active_rentals = $stmt->fetch()['count'];
    
    if ($active_rentals == 0) {
        $stmt = $pdo->prepare("DELETE FROM items WHERE id = ?");
        if ($stmt->execute([$id])) {
            $success = "Item deleted successfully.";
            header('Location: manage_items.php');
            exit();
        } else {
            $error = "Failed to delete item.";
        }
    } else {
        $error = "Cannot delete item that is currently rented or pending.";
    }
}

// Get category filter
$category_filter = $_GET['category'] ?? 'all';

if ($category_filter != 'all') {
    $stmt = $pdo->prepare("SELECT * FROM items WHERE category = ? ORDER BY category, item_code");
    $stmt->execute([$category_filter]);
} else {
    $stmt = $pdo->query("SELECT * FROM items ORDER BY category, item_code");
}
$items = $stmt->fetchAll();

// Get item for editing
$edit_item = null;
if (isset($_GET['edit'])) {
    $edit_id = $_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM items WHERE id = ?");
    $stmt->execute([$edit_id]);
    $edit_item = $stmt->fetch();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>University Rental Services - Manage Items</title>
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body class="admin-body">
    <div class="admin-wrapper">
        <!-- TOP BAR -->
        <div class="top-bar-admin">
            <div class="logo-area-admin">
                <img src="../assets/images/logo.jpg" alt="University Rental Services">
                <h1>University Rental Services</h1>
            </div>
            <div class="user-area-admin">
                <div class="user-greeting-admin">
                    <div class="user-name-admin"><?php echo htmlspecialchars($_SESSION['user_name']); ?></div>
                    <div class="user-role-admin">Administrator</div>
                </div>
                <a href="../logout.php" class="logout-btn-admin">Logout</a>
            </div>
        </div>

        <!-- TAB BAR -->
        <div class="tab-bar-admin">
            <a href="dashboard.php" class="tab-link-admin">Dashboard</a>
            <a href="manage_items.php" class="tab-link-admin active">Manage Items</a>
            <a href="manage_rentals.php" class="tab-link-admin">Manage Rentals</a>
            <a href="process_return.php" class="tab-link-admin">Process Returns</a>
            <a href="send_reminders.php" class="tab-link-admin">Reminders</a>
            <a href="send_overdue_notifications.php" class="tab-link-admin">Overdue</a>
            <a href="manage_penalties.php" class="tab-link-admin">Penalties</a>
            <a href="all_rentals.php" class="tab-link-admin">Rental History</a>
        </div>

        <!-- MAIN CONTENT -->
        <div class="content-wrapper">
            <h1 class="page-title">Manage Items</h1>

            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>

            <!-- Info Card - Rental Duration -->
            <div class="info-card">
                <p style="color: #6B7280; ">Rental Information: Default rental period is 7 days. Price shown is for the full 7-day rental. Overdue penalty: ₱5/day.</p>
            </div>

            <!-- Add New Item Form -->
            <div class="add-item-form">
                <div class="form-title">Add New Item</div>
                <form method="POST">
                    <input type="hidden" name="action" value="add">
                    <div class="form-grid">
                        <div class="form-field">
                            <label>Item Code</label>
                            <input type="text" name="item_code" required placeholder="CAT-001">
                        </div>
                        <div class="form-field">
                            <label>Item Name</label>
                            <input type="text" name="item_name" required placeholder="Item name">
                        </div>
                        <div class="form-field">
                            <label>Category</label>
                            <select name="category">
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo $cat; ?>"><?php echo $cat; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-field">
                            <label>Price (₱/7 days)</label>
                            <input type="number" name="rental_price" required step="0.01" placeholder="0.00" value="50.00">
                        </div>
                        <div class="form-field">
                            <label>Initial Status</label>
                            <select name="status">
                                <option value="available">Available</option>
                                <option value="damaged">Damaged</option>
                            </select>
                        </div>
                        <div>
                            <button type="submit" class="btn-add">Add Item</button>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Edit Item Form (shown when editing) -->
            <?php if ($edit_item): ?>
            <div class="edit-item-form">
                <div class="form-title">Edit Item</div>
                <form method="POST">
                    <input type="hidden" name="action" value="edit_item">
                    <input type="hidden" name="item_id" value="<?php echo $edit_item['id']; ?>">
                    <div class="form-grid">
                        <div class="form-field">
                            <label>Item Code</label>
                            <input type="text" name="item_code" value="<?php echo htmlspecialchars($edit_item['item_code']); ?>" required>
                        </div>
                        <div class="form-field">
                            <label>Item Name</label>
                            <input type="text" name="item_name" value="<?php echo htmlspecialchars($edit_item['item_name']); ?>" required>
                        </div>
                        <div class="form-field">
                            <label>Category</label>
                            <select name="category">
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo $cat; ?>" <?php echo $edit_item['category'] == $cat ? 'selected' : ''; ?>><?php echo $cat; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-field">
                            <label>Price (₱/7 days)</label>
                            <input type="number" name="rental_price" required step="0.01" value="<?php echo $edit_item['rental_price']; ?>">
                        </div>
                        <div class="form-field">
                            <label>Status</label>
                            <select name="status">
                                <option value="available" <?php echo $edit_item['status'] == 'available' ? 'selected' : ''; ?>>Available</option>
                                <option value="rented" <?php echo $edit_item['status'] == 'rented' ? 'selected' : ''; ?>>Rented</option>
                                <option value="damaged" <?php echo $edit_item['status'] == 'damaged' ? 'selected' : ''; ?>>Damaged</option>
                            </select>
                        </div>
                        <div class="form-buttons">
                            <button type="submit" class="btn-update">Update Item</button>
                            <a href="manage_items.php?category=<?php echo $category_filter; ?>" class="btn-cancel">Cancel</a>
                        </div>
                    </div>
                </form>
            </div>
            <?php endif; ?>

            <!-- Category Filter -->
            <div class="filter-bar">
                <a href="?category=all" class="filter-btn <?php echo $category_filter == 'all' ? 'active' : ''; ?>">All Categories</a>
                <?php foreach ($categories as $cat): ?>
                    <a href="?category=<?php echo urlencode($cat); ?>" class="filter-btn <?php echo $category_filter == $cat ? 'active' : ''; ?>">
                        <?php echo $cat; ?>
                    </a>
                <?php endforeach; ?>
            </div>

            <!-- Items List -->
            <div class="items-table">
                <div class="table-header">
                    <h3>All Items <?php if ($category_filter != 'all'): ?>- <?php echo htmlspecialchars($category_filter); ?><?php endif; ?> (<?php echo count($items); ?>)</h3>
                </div>
                <?php if (count($items) > 0): ?>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Item Code</th>
                                <th>Item Name</th>
                                <th>Category</th>
                                <th>Price</th>
                                <th>Status</th>
                                <th>Date Added</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items as $item): ?>
                                <tr>
                                    <td><?php echo $item['id']; ?></td>
                                    <td><?php echo htmlspecialchars($item['item_code']); ?></td>
                                    <td><?php echo htmlspecialchars($item['item_name']); ?></td>
                                    <td><?php echo htmlspecialchars($item['category']); ?></td>
                                    <td>
                                        <span class="price-badge">₱<?php echo number_format($item['rental_price'], 2); ?></span>
                                     </div>
                                    <td>
                                        <?php if ($item['status'] == 'available'): ?>
                                            <span class="status-badge status-available">Available</span>
                                        <?php elseif ($item['status'] == 'rented'): ?>
                                            <span class="status-badge status-rented">Rented</span>
                                        <?php else: ?>
                                            <span class="status-badge status-damaged">Damaged</span>
                                        <?php endif; ?>
                                     </div>
                                    <td><?php echo date('M d, Y', strtotime($item['created_at'])); ?></div>
                                    <td class="action-buttons">
                                        <a href="?edit=<?php echo $item['id']; ?>&category=<?php echo $category_filter; ?>" class="btn-edit">Edit</a>
                                        <a href="?delete=<?php echo $item['id']; ?>&category=<?php echo $category_filter; ?>" class="btn-delete" onclick="return confirm('Delete this item? This action cannot be undone.')">Delete</a>
                                    </div>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="empty-state">No items found. Add your first item above.</div>
                <?php endif; ?>
            </div>

            <div class="footer">
                <p>University Rental Services | Admin Panel | Rental period: 7 days</p>
            </div>
        </div>
    </div>
</body>
</html>