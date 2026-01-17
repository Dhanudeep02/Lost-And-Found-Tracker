<?php
session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('location: login.php');
    exit;
}

$message = '';
$description = '';
$location_found = '';

$upload_dir = 'images/uploads/found_items/';

if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $user_id = $_SESSION['user_id'];
    $description = trim($_POST['description']);
    $location_found = trim($_POST['location_found']);
    if (empty($description) || empty($location_found)) {
        $message = '<div class="message error">Description and Location Found are required.</div>';
    } elseif (!isset($_FILES['item_image']) || $_FILES['item_image']['error'] != UPLOAD_ERR_OK) {
        $message = '<div class="message error">Please select an image to upload, or there was an upload error.</div>';
    } else {
        $file_tmp_name = $_FILES['item_image']['tmp_name'];
        $file_name = basename($_FILES['item_image']['name']);
        $file_type = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        $unique_file_name = 'admin_found_' . uniqid() . '.' . $file_type;
        $target_file = $upload_dir . $unique_file_name;
        $allowed_types = ['jpg', 'jpeg', 'png', 'gif'];
        if (!in_array($file_type, $allowed_types)) {
            $message = '<div class="message error">Sorry, only JPG, JPEG, PNG & GIF files are allowed.</div>';
        } elseif ($_FILES['item_image']['size'] > 5000000) {
            $message = '<div class="message error">Sorry, your file is too large (max 5MB).</div>';
        } else {
            
            if (move_uploaded_file($file_tmp_name, $target_file)) {
                $sql_insert = "INSERT INTO found_items (user_id, description, location_found, image_path, status) VALUES (?, ?, ?, ?, 'approved')";
                if ($stmt_insert = $conn->prepare($sql_insert)) {
                    $stmt_insert->bind_param("isss", $user_id, $description, $location_found, $target_file);
                    if ($stmt_insert->execute()) {
                        $message = '<div class="message success">Found item uploaded by Admin successfully! Status set to Approved.</div>';
                        $description = '';
                        $location_found = '';
                    } else {
                        $message = '<div class="message error">Error saving item details: ' . $stmt_insert->error . '</div>';
                    }
                    $stmt_insert->close();
                }
            } else {
                $message = '<div class="message error">Sorry, there was an error uploading your file.</div>';
            }
        }
    }
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Upload Found Item - Lost & Found</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <div class="app-header">
            <h2>Admin Upload Found Item</h2>
            <a href="admin_home.php" class="btn logout-btn btn-info">Back to Admin Home</a>
            <a href="logout.php" class="btn logout-btn btn-secondary">Logout</a>
        </div>
        
        <?php echo $message; ?>

        <form action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" method="POST" enctype="multipart/form-data">
            <div class="form-group">
                <label for="description">Item Description:</label>
                <textarea id="description" name="description" rows="5" required><?php echo htmlspecialchars($description); ?></textarea>
            </div>
            <div class="form-group">
                <label for="location_found">Location Where Found:</label>
                <input type="text" id="location_found" name="location_found" required value="<?php echo htmlspecialchars($location_found); ?>">
            </div>
            <div class="form-group">
                <label for="item_image">Upload Image:</label>
                <input type="file" id="item_image" name="item_image" accept="image/*" required>
            </div>
            <button type="submit" class="btn btn-primary">Submit Found Item</button>
        </form>
    </div>
    <script src="background_changer.js"></script>
</body>
</html>