<?php
session_start();
require_once 'db_connect.php';
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('location: login.php');
    exit;
}

$message = '';
$current_password_err = $new_password_err = $confirm_new_password_err = '';

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $current_password = trim($_POST['current_password']);
    $new_password = trim($_POST['new_password']);
    $confirm_new_password = trim($_POST['confirm_new_password']);
    $sql_select_pass = "SELECT password FROM users WHERE id = ?";
    if ($stmt_select_pass = $conn->prepare($sql_select_pass)) {
        $stmt_select_pass->bind_param("i", $user_id);
        if ($stmt_select_pass->execute()) {
            $stmt_select_pass->bind_result($hashed_current_db_password);
            $stmt_select_pass->fetch();
        }
        $stmt_select_pass->close();
    }
    if (empty($current_password)) {
        $current_password_err = 'Please enter your current password.';
    } elseif (!password_verify($current_password, $hashed_current_db_password)) {
        $current_password_err = 'The current password you entered is incorrect.';
    }
    if (empty($new_password)) {
        $new_password_err = 'Please enter a new password.';
    } elseif (strlen($new_password) < 6) {
        $new_password_err = 'New password must have at least 6 characters.';
    }
    if (empty($confirm_new_password)) {
        $confirm_new_password_err = 'Please confirm your new password.';
    } elseif ($new_password != $confirm_new_password) {
        $confirm_new_password_err = 'New password and confirm password do not match.';
    }
    if (empty($current_password_err) && empty($new_password_err) && empty($confirm_new_password_err)) {
        $sql_update_pass = "UPDATE users SET password = ? WHERE id = ?";
        if ($stmt_update_pass = $conn->prepare($sql_update_pass)) {
            $param_new_password = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt_update_pass->bind_param("si", $param_new_password, $user_id);

            if ($stmt_update_pass->execute()) {
                $message = '<div class="message success">Your password has been updated successfully! You will be logged out.</div>';
                session_destroy();
                header('refresh:3;url=login.php');
                exit;
            } else {
                $message = '<div class="message error">Error updating password: ' . $stmt_update_pass->error . '</div>';
            }
            $stmt_update_pass->close();
        }
    } else {
        $error_msgs = [];
        if (!empty($current_password_err)) $error_msgs[] = $current_password_err;
        if (!empty($new_password_err)) $error_msgs[] = $new_password_err;
        if (!empty($confirm_new_password_err)) $error_msgs[] = $confirm_new_password_err;
        $message = '<div class="message error">' . implode('<br>', $error_msgs) . '</div>';
    }
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Credentials - Admin Panel</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <div class="app-header">
            <h2>Manage Your Credentials</h2>
            <a href="manage_users.php" class="btn logout-btn btn-info">Back to Manage Users</a>
            <a href="logout.php" class="btn logout-btn btn-secondary">Logout</a>
        </div>

        <div class="admin-page-nav">
            <a href="manage_users.php" class="btn btn-primary">Manage Users</a>
            <a href="manage_items.php" class="btn btn-secondary">Manage Lost & Found Items</a>
            <a href="view_return_requests.php" class="btn btn-secondary">View Return Requests</a>
        </div>
        <hr style="margin: 30px 0;">
        
        <?php echo $message; ?>

        <p>Changing password for: <strong><?php echo htmlspecialchars($user_name); ?></strong> (ID: <?php echo htmlspecialchars($user_id); ?>)</p>

        <form action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" method="post">
            <div class="form-group">
                <label for="current_password">Current Password:</label>
                <input type="password" id="current_password" name="current_password" required>
                <span class="error"><?php echo $current_password_err; ?></span>
            </div>
            <div class="form-group">
                <label for="new_password">New Password:</label>
                <input type="password" id="new_password" name="new_password" required>
                <span class="error"><?php echo $new_password_err; ?></span>
            </div>
            <div class="form-group">
                <label for="confirm_new_password">Confirm New Password:</label>
                <input type="password" id="confirm_new_password" name="confirm_new_password" required>
                <span class="error"><?php echo $confirm_new_password_err; ?></span>
            </div>
            <button type="submit" class="btn btn-primary">Update Password</button>
        </form>
    </div>
    <script src="background_changer.js"></script>
</body>
</html>