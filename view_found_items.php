<?php
session_start();
require_once 'db_connect.php';
if (!isset($_SESSION['user_id'])) {
    header('location: login.php');
    exit;
}

$message = '';
$found_items = [];
$sql_select_found = "
    SELECT fi.found_item_id, fi.description, fi.location_found, fi.image_path, fi.uploaded_at, u.name as reporter_name
    FROM found_items fi
    JOIN users u ON fi.user_id = u.id
    WHERE fi.status = 'approved' OR fi.status = 'claimed' -- Users can see approved or already claimed items
    ORDER BY fi.uploaded_at DESC";

if ($result_found = $conn->query($sql_select_found)) {
    if ($result_found->num_rows > 0) {
        while ($row = $result_found->fetch_assoc()) {
            $found_items[] = $row;
        }
    } else {
        $message .= '<div class="message info">No approved found items to display.</div>';
    }
    $result_found->free();
} else {
    $message .= '<div class="message error">Error fetching found items: ' . $conn->error . '</div>';
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Found Items - Lost & Found</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container admin-wide">
        <div class="app-header">
            <h2>All Found Items</h2>
            <a href="dashboard.php" class="btn logout-btn btn-info">Back to Dashboard</a>
            <a href="logout.php" class="btn logout-btn btn-secondary">Logout</a>
        </div>

        <hr style="margin: 30px 0;">
        
        <?php echo $message; ?>

        <?php if (!empty($found_items)): ?>
            <div class="found-items-grid">
                <?php foreach ($found_items as $item): ?>
                    <div class="found-item-card">
                        <h3>Item ID: <?php echo htmlspecialchars($item['found_item_id']); ?></h3>
                        <p><strong>Description:</strong> <?php echo nl2br(htmlspecialchars($item['description'])); ?></p>
                        <p><strong>Location Found:</strong> <?php echo htmlspecialchars($item['location_found']); ?></p>
                        <p><strong>Reported By:</strong> <?php echo htmlspecialchars($item['reporter_name']); ?></p>
                        <p><strong>Reported At:</strong> <?php echo htmlspecialchars($item['uploaded_at']); ?></p>
                        
                        <?php if ($item['image_path'] && file_exists($item['image_path'])): ?>
                            <div class="image-wrapper">
                                <img id="itemImage_<?php echo $item['found_item_id']; ?>" 
                                     src="<?php echo htmlspecialchars($item['image_path']); ?>" 
                                     alt="Found Item Image" 
                                     class="item-image hidden"> <!-- Image is hidden by default -->
                                <button id="toggleBtn_<?php echo $item['found_item_id']; ?>" 
                                        onclick="toggleImage(<?php echo $item['found_item_id']; ?>)" 
                                        class="toggle-image-btn btn-secondary">Show Image</button>
                            </div>
                        <?php else: ?>
                            <p class="image-wrapper">No image available.</p>
                        <?php endif; ?>
                        
                        <a href="request_return.php?found_item_id=<?php echo $item['found_item_id']; ?>" class="btn btn-primary">Request Return</a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p>No found items to display.</p>
        <?php endif; ?>
    </div>
    <script>
        function toggleImage(itemId) {
            const imageElement = document.getElementById('itemImage_' + itemId);
            const buttonElement = document.getElementById('toggleBtn_' + itemId);
            if (imageElement.classList.contains('hidden')) {
                imageElement.classList.remove('hidden');
                buttonElement.textContent = 'Hide Image';
            } else {
                imageElement.classList.add('hidden');
                buttonElement.textContent = 'Show Image';
            }
        }
    </script>
    <script src="background_changer.js"></script>
</body>
</html>