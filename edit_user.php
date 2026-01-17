<?php
session_start();
require_once 'db_connect.php';
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('location: login.php');
    exit;
}

$user_id = null;
$name = $email = $phone = $role = '';
$name_err = $email_err = $phone_err = '';
$message = '';
if (isset($_GET['id']) && !empty(trim($_GET['id']))) {
    $user_id = intval(trim($_GET['id']));
    $sql_select = "SELECT id, name, email, phone, role FROM users WHERE id = ?";
    if ($stmt_select = $conn->prepare($sql_select)) {
        $stmt_select->bind_param("i", $user_id);
        if ($stmt_select->execute()) {
            $stmt_select->store_result();
            if ($stmt_select->num_rows == 1) {
                $stmt_select->bind_result($id, $name, $email, $phone, $role);
                $stmt_select->fetch();
            } else {
                $message = '<div class="message error">User not found.</div>';
                $user_id = null;
            }
        } else {
            $message = '<div class="message error">Error fetching user data.</div>';
        }
        $stmt_select->close();
    }
} elseif ($_SERVER['REQUEST_METHOD'] != 'POST') {
    header('location: manage_users.php');
    exit;
}
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['user_id'])) {
    $user_id = intval($_POST['user_id']);
    if (empty(trim($_POST['name']))) {
        $name_err = 'Please enter user name.';
    } else {
        $name = trim($_POST['name']);
    }
    if (empty(trim($_POST['email']))) {
        $email_err = 'Please enter user email.';
    } elseif (!filter_var(trim($_POST['email']), FILTER_VALIDATE_EMAIL)) {
        $email_err = 'Please enter a valid email address.';
    } else {
        $email = trim($_POST['email']);
        $sql = "SELECT id FROM users WHERE email = ? AND id != ?";
        if ($stmt = $conn->prepare($sql)) {
            $stmt->bind_param("si", $param_email, $user_id);
            $param_email = $email;
            if ($stmt->execute()) {
                $stmt->store_result();
                if ($stmt->num_rows == 1) {
                    $email_err = 'This email is already registered by another user.';
                }
            } else {
                $message = '<div class="message error">Oops! Something went wrong checking email.</div>';
            }
            $stmt->close();
        }
    }
    if (empty(trim($_POST['phone']))) {
        $phone_err = 'Please enter user phone number.';
    } elseif (!preg_match("/^[0-9]{10,15}$/", trim($_POST['phone']))) {
        $phone_err = 'Please enter a valid phone number (10-15 digits).';
    } else {
        $phone = trim($_POST['phone']);
        $sql = "SELECT id FROM users WHERE phone = ? AND id != ?";
        if ($stmt = $conn->prepare($sql)) {
            $stmt->bind_param("si", $param_phone, $user_id);
            $param_phone = $phone;
            if ($stmt->execute()) {
                $stmt->store_result();
                if ($stmt->num_rows == 1) {
                    $phone_err = 'This phone number is already registered by another user.';
                }
            } else {
                $message = '<div class="message error">Oops! Something went wrong checking phone.</div>';
            }
            $stmt->close();
        }
    }
    $sql_get_role = "SELECT role FROM users WHERE id = ?";
    if ($stmt_get_role = $conn->prepare($sql_get_role)) {
        $stmt_get_role->bind_param("i", $user_id);
        $stmt_get_role->execute();
        $stmt_get_role->bind_result($role);
        $stmt_get_role->fetch();
        $stmt_get_role->close();
    }
    if (empty($name_err) && empty($email_err) && empty($phone_err)) {
        $sql_update = "UPDATE users SET name = ?, email = ?, phone = ? WHERE id = ?";

        if ($stmt_update = $conn->prepare($sql_update)) {
            $stmt_update->bind_param("sssi", $param_name, $param_email, $param_phone, $param_id);

            $param_name = $name;
            $param_email = $email;
            $param_phone = $phone;
            $param_id = $user_id;

            if ($stmt_update->execute()) {
                $message = '<div class="message success">User updated successfully!</div>';
                if ($user_id == $_SESSION['user_id']) {
                    $_SESSION['user_name'] = $name;
                    $_SESSION['user_email'] = $email;
                    $_SESSION['user_phone'] = $phone;
                }
                $sql_select_refreshed = "SELECT name, email, phone, role FROM users WHERE id = ?";
                if ($stmt_refreshed = $conn->prepare($sql_select_refreshed)) {
                    $stmt_refreshed->bind_param("i", $user_id);
                    $stmt_refreshed->execute();
                    $stmt_refreshed->bind_result($name, $email, $phone, $role);
                    $stmt_refreshed->fetch();
                    $stmt_refreshed->close();
                }
            } else {
                $message = '<div class="message error">Error updating user: ' . $stmt_update->error . '</div>';
            }
            $stmt_update->close();
        }
    } else {
        $error_msgs = [];
        if (!empty($name_err)) $error_msgs[] = $name_err;
        if (!empty($email_err)) $error_msgs[] = $email_err;
        if (!empty($phone_err)) $error_msgs[] = $phone_err;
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
    <title>Edit User - Admin Panel</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container admin-wide">
        <div class="app-header">
            <h2>Edit User</h2>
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

        <?php if ($user_id):  ?>
            <form action="<?php echo htmlspecialchars($_SERVER['PHP_SELF'] . '?id=' . $user_id); ?>" method="post">
                <input type="hidden" name="user_id" value="<?php echo htmlspecialchars($user_id); ?>">
                <div class="form-group">
                    <label for="name">Name</label>
                    <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($name); ?>" required>
                    <span class="error"><?php echo $name_err; ?></span>
                </div>
                <div class="form-group">
                    <label for="email">Email ID</label>
                    <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($email); ?>" required>
                    <span class="error"><?php echo $email_err; ?></span>
                </div>
                <div class="form-group">
                    <label for="phone">Phone Number</label>
                    <input type="tel" id="phone" name="phone" value="<?php echo htmlspecialchars($phone); ?>" required>
                    <span class="error"><?php echo $phone_err; ?></span>
                </div>
                <div class="form-group">
                    <label>Role</label>
                    <input type="text" value="<?php echo htmlspecialchars($role); ?>" disabled style="background-color: #f0f0f0;">
                </div>
                <div class="form-group">
                    <input type="submit" value="Update User" class="btn btn-primary">
                </div>
            </form>
        <?php endif; ?>
    </div>
    <script src="background_changer.js"></script>
</body>
</html>