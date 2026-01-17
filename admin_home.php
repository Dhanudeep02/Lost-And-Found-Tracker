<?php
session_start();
require_once 'db_connect.php';
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('location: login.php');
    exit;
}
$current_user_id = $_SESSION['user_id'];
$sql_user_data = "SELECT name, email, phone, role FROM users WHERE id = ?";
if ($stmt_user = $conn->prepare($sql_user_data)) {
    $stmt_user->bind_param("i", $current_user_id);
    if ($stmt_user->execute()) {
        $stmt_user->bind_result($user_name, $user_email, $user_phone, $user_role);
        $stmt_user->fetch();
        $_SESSION['user_name'] = $user_name;
        $_SESSION['user_email'] = $user_email;
        $_SESSION['user_phone'] = $user_phone;
        $_SESSION['user_role'] = $user_role;
    }
    $stmt_user->close();
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Home - Lost & Found</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <div class="app-header">
            <h2>Welcome Admin, <?php echo htmlspecialchars($_SESSION['user_name']); ?>!</h2>
            <a href="logout.php" class="btn logout-btn btn-secondary">Logout</a>
        </div>
        
        <p>Please select an option to continue:</p>

        <div class="admin-main-menu">
            <a href="manage_users.php" class="btn btn-primary">Manage Users</a>
            <a href="manage_items.php" class="btn btn-primary">Manage Lost & Found Items</a>
            <a href="upload_found_item_admin.php" class="btn btn-info">Upload Found Item (Admin)</a>
            <a href="view_return_requests.php" class="btn btn-warning">View Return Requests</a>
        </div>
    </div>
    <script src="background_changer.js"></script>
</body>
</html>