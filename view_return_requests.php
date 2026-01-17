<?php
session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('location: login.php');
    exit;
}

$message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'update_request_status') {
    $request_id = intval($_POST['request_id']);
    $new_status = trim($_POST['new_status']);

    $sql_check_request = "SELECT request_status FROM return_requests WHERE request_id = ?";
    $stmt_check_request = $conn->prepare($sql_check_request);
    $stmt_check_request->bind_param("i", $request_id);
    $stmt_check_request->execute();
    $stmt_check_request->bind_result($current_status);
    $stmt_check_request->fetch();
    $stmt_check_request->close();

    if (empty($current_status) && $current_status !== 'pending') {
         $message = '<div class="message error">Return request not found.</div>';
    } elseif (!in_array($new_status, ['pending', 'approved', 'rejected', 'completed'])) {
        $message = '<div class="message error">Invalid status value.</div>';
    } elseif ($new_status == $current_status) {
        $message = '<div class="message info">Status not changed.</div>';
    } else {
        $sql_update = "UPDATE return_requests SET request_status = ? WHERE request_id = ?";
        if ($stmt_update = $conn->prepare($sql_update)) {
            $stmt_update->bind_param("si", $new_status, $request_id);
            if ($stmt_update->execute()) {
                $message = '<div class="message success">Request status updated successfully!</div>';
            } else {
                $message = '<div class="message error">Error updating request status: ' . $stmt_update->error . '</div>';
            }
            $stmt_update->close();
        }
    }
    header("Location: view_return_requests.php");
    exit;
}


if (isset($_GET['action']) && $_GET['action'] == 'delete_request' && isset($_GET['id'])) {
    $request_id_to_delete = intval($_GET['id']);

    $sql_get_evidence_path = "SELECT evidence_image_path FROM return_requests WHERE request_id = ?";
    $stmt_get_path = $conn->prepare($sql_get_evidence_path);
    $stmt_get_path->bind_param("i", $request_id_to_delete);
    $stmt_get_path->execute();
    $stmt_get_path->bind_result($evidence_image_path);
    $stmt_get_path->fetch();
    $stmt_get_path->close();

    if ($evidence_image_path) {
        $sql_delete = "DELETE FROM return_requests WHERE request_id = ?";
        if ($stmt_delete = $conn->prepare($sql_delete)) {
            $stmt_delete->bind_param("i", $request_id_to_delete);
            if ($stmt_delete->execute()) {
                
                if (file_exists($evidence_image_path)) {
                    unlink($evidence_image_path);
                }
                $message = '<div class="message success">Return request and evidence deleted successfully!</div>';
            } else {
                $message = '<div class="message error">Error deleting request: ' . $stmt_delete->error . '</div>';
            }
            $stmt_delete->close();
        }
    } else {
        $message = '<div class="message error">Return request not found or evidence path missing.</div>';
    }
    header("Location: view_return_requests.php");
    exit;
}

$return_requests = [];
$sql_select_requests = "
    SELECT rr.*, u.name as requester_name, u.email as requester_email, fi.description as item_description, fi.image_path as item_image
    FROM return_requests rr
    JOIN users u ON rr.requester_user_id = u.id
    JOIN found_items fi ON rr.found_item_id = fi.found_item_id
    ORDER BY rr.request_date DESC";

if ($result_requests = $conn->query($sql_select_requests)) {
    if ($result_requests->num_rows > 0) {
        while ($row = $result_requests->fetch_assoc()) {
            $return_requests[] = $row;
        }
    } else {
        $message .= '<div class="message info">No return requests found.</div>';
    }
    $result_requests->free();
} else {
    $message .= '<div class="message error">Error fetching return requests: ' . $conn->error . '</div>';
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Return Requests - Admin Panel</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container admin-wide">
        <div class="app-header">
            <h2>View Return Requests</h2>
            <a href="admin_home.php" class="btn logout-btn btn-info">Back to Admin Home</a>
            <a href="logout.php" class="btn logout-btn btn-secondary">Logout</a>
        </div>

        <div class="admin-page-nav">
            <a href="manage_users.php" class="btn btn-secondary">Manage Users</a>
            <a href="manage_items.php" class="btn btn-secondary">Manage Lost & Found Items</a>
            <a href="view_return_requests.php" class="btn btn-primary">View Return Requests</a>
        </div>
        <hr style="margin: 30px 0;">
        
        <?php echo $message; ?>

        <?php if (!empty($return_requests)): ?>
            <div class="table-responsive">
                <table class="admin-table return-requests-table">
                    <thead>
                        <tr>
                            <th>Req ID</th>
                            <th>Item ID</th>
                            <th>Item Desc</th>
                            <th>Requester Name</th>
                            <th>Requester Email</th>
                            <th>Request Letter</th>
                            <th>Evidence</th>
                            <th>Status</th>
                            <th>Request Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($return_requests as $request): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($request['request_id']); ?></td>
                                <td><a href="manage_items.php#found-items-section" class="image-link" style="text-decoration: underline;">#<?php echo htmlspecialchars($request['found_item_id']); ?></a></td>
                                <td><?php echo nl2br(htmlspecialchars($request['item_description'])); ?></td>
                                <td><?php echo htmlspecialchars($request['requester_name']); ?></td>
                                <td><?php echo htmlspecialchars($request['requester_email']); ?></td>
                                <td><?php echo nl2br(htmlspecialchars($request['request_letter'])); ?></td>
                                <td>
                                    <?php if ($request['evidence_image_path'] && file_exists($request['evidence_image_path'])): ?>
                                        <a href="<?php echo htmlspecialchars($request['evidence_image_path']); ?>" target="_blank" class="image-link">View Evidence</a>
                                    <?php else: ?>
                                        No Image
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <form action="view_return_requests.php" method="POST" style="margin-bottom:0;">
                                        <input type="hidden" name="action" value="update_request_status">
                                        <input type="hidden" name="request_id" value="<?php echo htmlspecialchars($request['request_id']); ?>">
                                        <select name="new_status" onchange="this.form.submit()">
                                            <option value="pending" <?php echo ($request['request_status'] == 'pending') ? 'selected' : ''; ?>>Pending</option>
                                            <option value="approved" <?php echo ($request['request_status'] == 'approved') ? 'selected' : ''; ?>>Approved</option>
                                            <option value="rejected" <?php echo ($request['request_status'] == 'rejected') ? 'selected' : ''; ?>>Rejected</option>
                                            <option value="completed" <?php echo ($request['request_status'] == 'completed') ? 'selected' : ''; ?>>Completed</option>
                                        </select>
                                        <noscript><button type="submit" class="btn btn-primary" style="display: block; margin-top: 5px; width: auto; padding: 5px 10px; font-size: 0.9em;">Update</button></noscript>
                                        <span>
                                            <span class="status-<?php echo htmlspecialchars($request['request_status']); ?>"><?php echo htmlspecialchars(ucfirst($request['request_status'])); ?></span>
                                        </span>
                                    </form>
                                </td>
                                <td class="action-buttons">
                                    <form action="view_return_requests.php" method="GET" style="margin-bottom:0;">
                                        <input type="hidden" name="action" value="delete_request">
                                        <input type="hidden" name="id" value="<?php echo htmlspecialchars($request['request_id']); ?>">
                                        <button type="submit" class="btn btn-delete" onclick="return confirm('Are you sure you want to delete this return request and its evidence?');">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p>No return requests found.</p>
        <?php endif; ?>
    </div>
    <script src="background_changer.js"></script>
</body>
</html>