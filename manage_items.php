<?php
session_start();
require_once 'db_connect.php';
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('location: login.php');
    exit;
}

$lost_item_message = '';
$found_item_message = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] == 'update_lost_item_status') {
        $item_id = intval($_POST['item_id']);
        $new_status = trim($_POST['new_status']);

        $sql_check_item = "SELECT status FROM lost_items WHERE item_id = ?";
        $stmt_check_item = $conn->prepare($sql_check_item);
        $stmt_check_item->bind_param("i", $item_id);
        $stmt_check_item->execute();
        $stmt_check_item->bind_result($current_status);
        $stmt_check_item->fetch();
        $stmt_check_item->close();

        if (empty($current_status) && $current_status !== 'pending') {
             $lost_item_message = '<div class="message error">Lost item not found.</div>';
        } elseif (!in_array($new_status, ['pending', 'approved', 'returned', 'rejected'])) {
            $lost_item_message = '<div class="message error">Invalid status value for lost item.</div>';
        } elseif ($new_status == $current_status) {
            $lost_item_message = '<div class="message info">Status not changed.</div>';
        } else {
            $sql_update = "UPDATE lost_items SET status = ? WHERE item_id = ?";
            if ($stmt_update = $conn->prepare($sql_update)) {
                $stmt_update->bind_param("si", $new_status, $item_id);
                if ($stmt_update->execute()) {
                    $lost_item_message = '<div class="message success">Lost item status updated successfully!</div>';
                } else {
                    $lost_item_message = '<div class="message error">Error updating lost item status: ' . $stmt_update->error . '</div>';
                }
                $stmt_update->close();
            }
        }
        header("Location: manage_items.php#lost-items-section");
        exit;

    } elseif ($_POST['action'] == 'update_found_item_status') {
        $found_item_id = intval($_POST['found_item_id']);
        $new_status = trim($_POST['new_status']);

        $sql_check_item = "SELECT user_id, status, description FROM found_items WHERE found_item_id = ?";
        $stmt_check_item = $conn->prepare($sql_check_item);
        $stmt_check_item->bind_param("i", $found_item_id);
        $stmt_check_item->execute();
        $stmt_check_item->bind_result($reporter_user_id, $current_status, $description);
        $stmt_check_item->fetch();
        $stmt_check_item->close();

        if (empty($current_status) && $current_status !== 'pending') {
             $found_item_message = '<div class="message error">Found item not found.</div>';
        } elseif (!in_array($new_status, ['pending', 'approved', 'claimed', 'rejected'])) {
            $found_item_message = '<div class="message error">Invalid status value for found item.</div>';
        } elseif ($new_status == $current_status) {
            $found_item_message = '<div class="message info">Status not changed.</div>';
        } else {
            $sql_update = "UPDATE found_items SET status = ? WHERE found_item_id = ?";
            if ($stmt_update = $conn->prepare($sql_update)) {
                $stmt_update->bind_param("si", $new_status, $found_item_id);
                if ($stmt_update->execute()) {
                    $found_item_message = '<div class="message success">Found item status updated successfully!</div>';
                } else {
                    $found_item_message = '<div class="message error">Error updating found item status: ' . $stmt_update->error . '</div>';
                }
                $stmt_update->close();
            }
        }
        header("Location: manage_items.php#found-items-section");
        exit;
    }
}
if (isset($_GET['action']) && $_GET['action'] == 'delete_lost_item' && isset($_GET['id'])) {
    $item_id_to_delete = intval($_GET['id']);

    $sql_get_path = "SELECT image_path FROM lost_items WHERE item_id = ?";
    $stmt_get_path = $conn->prepare($sql_get_path);
    $stmt_get_path->bind_param("i", $item_id_to_delete);
    $stmt_get_path->execute();
    $stmt_get_path->bind_result($image_file_path);
    $stmt_get_path->fetch();
    $stmt_get_path->close();

    if ($image_file_path) {
        $sql_delete = "DELETE FROM lost_items WHERE item_id = ?";
        if ($stmt_delete = $conn->prepare($sql_delete)) {
            $stmt_delete->bind_param("i", $item_id_to_delete);
            if ($stmt_delete->execute()) {
                if (file_exists($image_file_path)) {
                    unlink($image_file_path);
                }
                $lost_item_message = '<div class="message success">Lost item and image deleted successfully!</div>';
            } else {
                $lost_item_message = '<div class="message error">Error deleting lost item: ' . $stmt_delete->error . '</div>';
            }
            $stmt_delete->close();
        }
    } else {
        $lost_item_message = '<div class="message error">Lost item not found or image path missing.</div>';
    }
    header("Location: manage_items.php#lost-items-section");
    exit;
}

if (isset($_GET['action']) && $_GET['action'] == 'delete_found_item' && isset($_GET['id'])) {
    $found_item_id_to_delete = intval($_GET['id']);

    $sql_get_path = "SELECT image_path FROM found_items WHERE found_item_id = ?";
    $stmt_get_path = $conn->prepare($sql_get_path);
    $stmt_get_path->bind_param("i", $found_item_id_to_delete);
    $stmt_get_path->execute();
    $stmt_get_path->bind_result($image_file_path);
    $stmt_get_path->fetch();
    $stmt_get_path->close();

    if ($image_file_path) {
        $sql_delete = "DELETE FROM found_items WHERE found_item_id = ?";
        if ($stmt_delete = $conn->prepare($sql_delete)) {
            $stmt_delete->bind_param("i", $found_item_id_to_delete);
            if ($stmt_delete->execute()) {
                if (file_exists($image_file_path)) {
                    unlink($image_file_path);
                }
                $found_item_message = '<div class="message success">Found item and image deleted successfully!</div>';
            } else {
                $found_item_message = '<div class="message error">Error deleting found item: ' . $stmt_delete->error . '</div>';
            }
            $stmt_delete->close();
        }
    } else {
        $found_item_message = '<div class="message error">Found item not found or image path missing.</div>';
    }
    header("Location: manage_items.php#found-items-section");
    exit;
}
$lost_items = [];
$sql_select_lost = "SELECT li.*, u.name as uploader_name FROM lost_items li JOIN users u ON li.user_id = u.id ORDER BY li.uploaded_at DESC";
if ($result_lost = $conn->query($sql_select_lost)) {
    if ($result_lost->num_rows > 0) {
        while ($row = $result_lost->fetch_assoc()) {
            $lost_items[] = $row;
        }
    }
    $result_lost->free();
} else {
    $lost_item_message .= '<div class="message error">Error fetching lost items: ' . $conn->error . '</div>';
}
$found_items = [];
$sql_select_found = "SELECT fi.*, u.name as reporter_name FROM found_items fi JOIN users u ON fi.user_id = u.id ORDER BY fi.uploaded_at DESC";
if ($result_found = $conn->query($sql_select_found)) {
    if ($result_found->num_rows > 0) {
        while ($row = $result_found->fetch_assoc()) {
            $found_items[] = $row;
        }
    }
    $result_found->free();
} else {
    $found_item_message .= '<div class="message error">Error fetching found items: ' . $conn->error . '</div>';
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Lost & Found Items - Admin Panel</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container admin-wide">
        <div class="app-header">
            <h2>Manage Lost & Found Items</h2>
            <a href="admin_home.php" class="btn logout-btn btn-info">Back to Admin Home</a>
            <a href="logout.php" class="btn logout-btn btn-secondary">Logout</a>
        </div>

        <div class="admin-page-nav">
            <a href="manage_users.php" class="btn btn-secondary">Manage Users</a>
            <a href="manage_items.php" class="btn btn-primary">Manage Lost & Found Items</a>
            <a href="view_return_requests.php" class="btn btn-secondary">View Return Requests</a>
        </div>
        <hr style="margin: 30px 0;">
        
        <?php echo $lost_item_message; ?>
        <h3>Manage Lost Items</h3>
        <?php if (!empty($lost_items)): ?>
            <div class="table-responsive">
                <table class="item-table lost-items">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Description</th>
                            <th>Image Link</th>
                            <th>Reported By</th>
                            <th>Reported At</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($lost_items as $item): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($item['item_id']); ?></td>
                                <td><?php echo nl2br(htmlspecialchars($item['description'])); ?></td>
                                <td>
                                    <a href="<?php echo htmlspecialchars($item['image_path']); ?>" target="_blank" class="image-link">
                                        View Image (<?php echo htmlspecialchars(basename($item['image_path'])); ?>)
                                    </a>
                                </td>
                                <td><?php echo htmlspecialchars($item['uploader_name']); ?></td>
                                <td><?php echo htmlspecialchars($item['uploaded_at']); ?></td>
                                <td>
                                    <form action="manage_items.php" method="POST" style="margin-bottom:0;">
                                        <input type="hidden" name="action" value="update_lost_item_status">
                                        <input type="hidden" name="item_id" value="<?php echo htmlspecialchars($item['item_id']); ?>">
                                        <select name="new_status" onchange="this.form.submit()">
                                            <option value="pending" <?php echo ($item['status'] == 'pending') ? 'selected' : ''; ?>>Pending</option>
                                            <option value="approved" <?php echo ($item['status'] == 'approved') ? 'selected' : ''; ?>>Approved</option>
                                            <option value="returned" <?php echo ($item['status'] == 'returned') ? 'selected' : ''; ?>>Returned</option>
                                            <option value="rejected" <?php echo ($item['status'] == 'rejected') ? 'selected' : ''; ?>>Rejected</option>
                                        </select>
                                        <noscript><button type="submit" class="btn btn-primary" style="display: block; margin-top: 5px; width: auto; padding: 5px 10px; font-size: 0.9em;">Update</button></noscript>
                                        <span>
                                            <span class="status-<?php echo htmlspecialchars($item['status']); ?>"><?php echo htmlspecialchars(ucfirst($item['status'])); ?></span>
                                        </span>
                                    </form>
                                </td>
                                <td class="action-buttons">
                                    <form action="manage_items.php" method="GET" style="margin-bottom:0;">
                                        <input type="hidden" name="action" value="delete_lost_item">
                                        <input type="hidden" name="id" value="<?php echo htmlspecialchars($item['item_id']); ?>">
                                        <button type="submit" class="btn btn-delete" onclick="return confirm('Are you sure you want to delete this lost item and its image?');">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p>No lost items reported yet.</p>
        <?php endif; ?>

        <hr style="margin: 40px 0;">
        
        <?php echo $found_item_message; ?>
        <h3>Manage Found Items</h3>
        <?php if (!empty($found_items)): ?>
            <div class="table-responsive">
                <table class="item-table found-items">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Description</th>
                            <th>Location Found</th>
                            <th>Image Link</th>
                            <th>Reported By</th>
                            <th>Reported At</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($found_items as $item): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($item['found_item_id']); ?></td>
                                <td><?php echo nl2br(htmlspecialchars($item['description'])); ?></td>
                                <td><?php echo htmlspecialchars($item['location_found']); ?></td>
                                <td>
                                    <a href="<?php echo htmlspecialchars($item['image_path']); ?>" target="_blank" class="image-link">
                                        View Image (<?php echo htmlspecialchars(basename($item['image_path'])); ?>)
                                    </a>
                                </td>
                                <td><?php echo htmlspecialchars($item['reporter_name']); ?></td>
                                <td><?php echo htmlspecialchars($item['uploaded_at']); ?></td>
                                <td>
                                    <form action="manage_items.php" method="POST" style="margin-bottom:0;">
                                        <input type="hidden" name="action" value="update_found_item_status">
                                        <input type="hidden" name="found_item_id" value="<?php echo htmlspecialchars($item['found_item_id']); ?>">
                                        <select name="new_status" onchange="this.form.submit()">
                                            <option value="pending" <?php echo ($item['status'] == 'pending') ? 'selected' : ''; ?>>Pending</option>
                                            <option value="approved" <?php echo ($item['status'] == 'approved') ? 'selected' : ''; ?>>Approved</option>
                                            <option value="claimed" <?php echo ($item['status'] == 'claimed') ? 'selected' : ''; ?>>Claimed</option>
                                            <option value="rejected" <?php echo ($item['status'] == 'rejected') ? 'selected' : ''; ?>>Rejected</option>
                                        </select>
                                        <noscript><button type="submit" class="btn btn-primary" style="display: block; margin-top: 5px; width: auto; padding: 5px 10px; font-size: 0.9em;">Update</button></noscript>
                                        <span>
                                            <span class="status-<?php echo htmlspecialchars($item['status']); ?>"><?php echo htmlspecialchars(ucfirst($item['status'])); ?></span>
                                        </span>
                                    </form>
                                </td>
                                <td class="action-buttons">
                                    <form action="manage_items.php" method="GET" style="margin-bottom:0;">
                                        <input type="hidden" name="action" value="delete_found_item">
                                        <input type="hidden" name="id" value="<?php echo htmlspecialchars($item['found_item_id']); ?>">
                                        <button type="submit" class="btn btn-delete" onclick="return confirm('Are you sure you want to delete this found item and its image?');">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p>No found items reported yet.</p>
        <?php endif; ?>
    </div>
    <script src="background_changer.js"></script>
</body>
</html>