<?php
session_start();
require_once 'db_connect.php';
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('location: login.php');
    exit;
}

$message = '';

if (isset($_GET['action']) && $_GET['action'] == 'delete_user' && isset($_GET['id'])) {
    $user_id_to_delete = intval($_GET['id']);

    if ($user_id_to_delete == $_SESSION['user_id']) {
        $message = '<div class="message error">You cannot delete your own admin account!</div>';
    } else {
        $sql_delete = "DELETE FROM users WHERE id = ?";
        if ($stmt_delete = $conn->prepare($sql_delete)) {
            $stmt_delete->bind_param("i", $user_id_to_delete);
            if ($stmt_delete->execute()) {
                $message = '<div class="message success">User deleted successfully! (Associated lost/found items also deleted due to CASCADE)</div>';
            } else {
                $message = '<div class="message error">Error deleting user: ' . $stmt_delete->error . '</div>';
            }
            $stmt_delete->close();
        }
    }
}

$users = [];
$sql_select_users = "SELECT id, name, email, phone, role, created_at FROM users ORDER BY created_at DESC";
if ($result = $conn->query($sql_select_users)) {
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $users[] = $row;
        }
    } else {
        $message .= '<div class="message info">No users found.</div>';
    }
    $result->free();
} else {
    $message .= '<div class="message error">Error fetching users: ' . $conn->error . '</div>';
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - Admin Panel</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container admin-wide">
        <div class="app-header">
            <h2>Manage Users</h2>
            <a href="admin_home.php" class="btn logout-btn btn-info">Back to Admin Home</a>
            <a href="logout.php" class="btn logout-btn btn-secondary">Logout</a>
        </div>

        <div class="admin-page-nav">
            <a href="manage_users.php" class="btn btn-primary">Manage Users</a>
            <a href="manage_items.php" class="btn btn-secondary">Manage Lost & Found Items</a>
            <a href="view_return_requests.php" class="btn btn-secondary">View Return Requests</a>
        </div>
        <hr style="margin: 30px 0;">

        <?php echo $message; ?>

        <?php if (!empty($users)): ?>
            <div class="table-responsive">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Role</th>
                            <!-- REMOVED: Credits Header -->
                            <th>Registered On</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($user['id']); ?></td>
                                <td><?php echo htmlspecialchars($user['name']); ?></td>
                                <td><?php echo htmlspecialchars($user['email']); ?></td>
                                <td><?php echo htmlspecialchars($user['phone']); ?></td>
                                <td><?php echo htmlspecialchars($user['role']); ?></td>
                                <!-- REMOVED: Credits Display -->
                                <td><?php echo htmlspecialchars($user['created_at']); ?></td>
                                <td class="action-buttons">
                                    <?php if ($user['id'] == $_SESSION['user_id']): ?>
                                        <span class="account-message">(Your account)</span>
                                        <a href="manage_credentials.php" class="btn btn-info">Manage Credentials</a>
                                    <?php else: ?>
                                        <a href="edit_user.php?id=<?php echo $user['id']; ?>" class="btn btn-edit">Edit</a>
                                        <form action="manage_users.php" method="GET" style="margin-bottom:0;">
                                            <input type="hidden" name="action" value="delete_user">
                                            <input type="hidden" name="id" value="<?php echo $user['id']; ?>">
                                            <button type="submit" class="btn btn-delete" onclick="return confirm('Are you sure you want to delete this user and all their associated lost/found items?');">Delete</button>
                                        </form>
                                        <!-- REMOVED: Adjust Credits Link -->
                                        <!-- <a href="adjust_credits.php?id=<?php echo $user['id']; ?>" class="btn btn-adjust">Adjust Credits</a> -->
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p>No users registered yet.</p>
        <?php endif; ?>
    </div>
    <script src="background_changer.js"></script>
</body>
</html>