<?php
session_start();
require_once 'db_connect.php';
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$message = '';
$found_item_id = null;
$item_description = '';
$request_letter = '';
$evidence_image_path = '';
$upload_dir = 'images/uploads/return_evidence/';
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}
if (isset($_GET['found_item_id']) && !empty(trim($_GET['found_item_id']))) {
    $found_item_id = intval(trim($_GET['found_item_id']));
    $sql_select_item = "SELECT description, status FROM found_items WHERE found_item_id = ?";
    if ($stmt_item = $conn->prepare($sql_select_item)) {
        $stmt_item->bind_param("i", $found_item_id);
        if ($stmt_item->execute()) {
            $stmt_item->store_result();
            if ($stmt_item->num_rows == 1) {
                $stmt_item->bind_result($item_description, $item_status);
                $stmt_item->fetch();
                if ($item_status === 'claimed' || $item_status === 'returned') {
                    $message = '<div class="message warning">This item has already been claimed or returned.</div>';
                    $found_item_id = null;
                }
            } else {
                $message = '<div class="message error">Found item not found.</div>';
                $found_item_id = null;
            }
        } else {
            $message = '<div class="message error">Error fetching item details.</div>';
        }
        $stmt_item->close();
    }
} elseif ($_SERVER['REQUEST_METHOD'] != 'POST') {
    header('location: view_found_items.php');
    exit;
}
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['found_item_id']) && empty($message)) {
    $found_item_id = intval($_POST['found_item_id']);
    $requester_user_id = $_SESSION['user_id'];
    $request_letter = trim($_POST['request_letter']);

    if (empty($request_letter)) {
        $message = '<div class="message error">Please provide a letter explaining why the item belongs to you.</div>';
    } elseif (!isset($_FILES['evidence_image']) || $_FILES['evidence_image']['error'] != UPLOAD_ERR_OK) {
        $message = '<div class="message error">Please upload evidence image, or there was an upload error.</div>';
    } else {
        $file_tmp_name = $_FILES['evidence_image']['tmp_name'];
        $file_name = basename($_FILES['evidence_image']['name']);
        $file_type = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        $unique_file_name = 'evidence_' . uniqid() . '.' . $file_type;
        $target_file = $upload_dir . $unique_file_name;
        $allowed_types = ['jpg', 'jpeg', 'png', 'gif'];
        if (!in_array($file_type, $allowed_types)) {
            $message = '<div class="message error">Sorry, only JPG, JPEG, PNG & GIF files are allowed for evidence.</div>';
        } elseif ($_FILES['evidence_image']['size'] > 5000000) {
            $message = '<div class="message error">Sorry, your evidence file is too large (max 5MB).</div>';
        } else {
            $sql_check_request_exists = "SELECT request_id FROM return_requests WHERE found_item_id = ? AND requester_user_id = ? AND (request_status = 'pending' OR request_status = 'approved')";
            if ($stmt_check_req = $conn->prepare($sql_check_request_exists)) {
                $stmt_check_req->bind_param("ii", $found_item_id, $requester_user_id);
                $stmt_check_req->execute();
                $stmt_check_req->store_result();
                if ($stmt_check_req->num_rows > 0) {
                    $message = '<div class="message warning">You already have a pending or approved return request for this item.</div>';
                }
                $stmt_check_req->close();
            }

            if (empty($message)) {
                if (move_uploaded_file($file_tmp_name, $target_file)) {
                    $sql_insert_request = "INSERT INTO return_requests (found_item_id, requester_user_id, request_letter, evidence_image_path) VALUES (?, ?, ?, ?)";
                    if ($stmt_insert = $conn->prepare($sql_insert_request)) {
                        $stmt_insert->bind_param("iiss", $found_item_id, $requester_user_id, $request_letter, $target_file);
                        if ($stmt_insert->execute()) {
                            $message = '<div class="message success">Return request submitted successfully! It will be reviewed by an admin.</div>';
                            $request_letter = '';
                        } else {
                            $message = '<div class="message error">Error submitting request: ' . $stmt_insert->error . '</div>';
                        }
                        $stmt_insert->close();
                    }
                } else {
                    $message = '<div class="message error">Sorry, there was an error uploading your evidence file.</div>';
                }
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
    <title>Request Return - Lost & Found</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <div class="app-header">
            <h2>Request Return for Found Item</h2>
            <a href="view_found_items.php" class="btn logout-btn btn-info">Back to Found Items</a>
            <a href="logout.php" class="btn logout-btn btn-secondary">Logout</a>
        </div>
        
        <?php echo $message; ?>

        <?php if ($found_item_id): ?>
            <p>You are requesting the return of item: <strong><?php echo htmlspecialchars($item_description); ?></strong> (ID: <?php echo htmlspecialchars($found_item_id); ?>)</p>
            <form action="<?php echo htmlspecialchars($_SERVER['PHP_SELF'] . '?found_item_id=' . $found_item_id); ?>" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="found_item_id" value="<?php echo htmlspecialchars($found_item_id); ?>">
                <div class="form-group">
                    <label for="request_letter">Your Letter / Explanation:</label>
                    <textarea id="request_letter" name="request_letter" rows="8" required><?php echo htmlspecialchars($request_letter); ?></textarea>
                    <small>Please explain why this item belongs to you and provide any identifying details.</small>
                </div>
                <div class="form-group">
                    <label for="evidence_image">Upload Evidence Image:</label>
                    <input type="file" id="evidence_image" name="evidence_image" accept="image/*" required>
                    <small>Upload an image that serves as evidence (e.g., a photo of you with the item, a receipt, a unique mark).</small>
                </div>
                <button type="submit" class="btn btn-primary">Submit Return Request</button>
            </form>
        <?php else: ?>
            <p>Invalid item selected for return request.</p>
        <?php endif; ?>
    </div>
    <script src="background_changer.js"></script>
</body>
</html>