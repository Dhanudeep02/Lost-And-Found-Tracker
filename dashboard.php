<?php
session_start();
require_once 'db_connect.php';
if (!isset($_SESSION['user_id'])) {
    header('location: login.php');
    exit;
}
if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin') {
    header("Location: admin_home.php");
    exit();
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
    <title>Dashboard - Lost & Found</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <div class="app-header">
            <h2>Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?>!</h2>
            <a href="logout.php" class="btn logout-btn btn-secondary">Logout</a>
        </div>
        <p>This is your personal user dashboard.</p>
        <p>You are logged in as a <strong><?php echo htmlspecialchars($_SESSION['user_role']); ?></strong>.</p>
        <p>Your Email: <?php echo htmlspecialchars($_SESSION['user_email']); ?></p>
        <p>Your Phone: <?php echo htmlspecialchars($_SESSION['user_phone']); ?></p>
            Current Credits: <?php echo htmlspecialchars($_SESSION['user_credits']); ?>
        </div>

        <div class="dashboard-nav">
            <a href="upload_item.php" class="btn">Report Lost Item</a>
            <a href="report_found_item.php" class="btn">Report Found Item</a>
            <a href="view_found_items.php" class="btn btn-info">View Found Items</a>
        </div>
    </div>
    <script src="background_changer.js"></script>
</body>
</html>