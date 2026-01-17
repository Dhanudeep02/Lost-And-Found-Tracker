<?php
session_start();
require_once 'db_connect.php';
if (isset($_SESSION['user_id'])) {
    header('location: index.php');
    exit;
}

$name = $email = $phone = $password = $confirm_password = '';
$name_err = $email_err = $phone_err = $password_err = $confirm_password_err = '';
$message = '';
if ($conn->connect_error) {
    $message = '<div class="message error">Database connection failed: ' . $conn->connect_error . '</div>';
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && empty($message)) {
    if (empty(trim($_POST['name']))) {
        $name_err = 'Please enter your name.';
    } else {
        $name = trim($_POST['name']);
    }
    if (empty(trim($_POST['email']))) {
        $email_err = 'Please enter your email.';
    } elseif (!filter_var(trim($_POST['email']), FILTER_VALIDATE_EMAIL)) {
        $email_err = 'Please enter a valid email address.';
    } else {
        $email = trim($_POST['email']);
        $sql = "SELECT id FROM users WHERE email = ?";
        if ($stmt = $conn->prepare($sql)) {
            $stmt->bind_param("s", $param_email);
            $param_email = $email;
            if ($stmt->execute()) {
                $stmt->store_result();
                if ($stmt->num_rows == 1) {
                    $email_err = 'This email is already registered.';
                }
            } else {
                $message = '<div class="message error">Oops! Something went wrong checking email.</div>';
            }
            $stmt->close();
        }
    }
    if (empty(trim($_POST['phone']))) {
        $phone_err = 'Please enter your phone number.';
    } elseif (!preg_match("/^[0-9]{10,15}$/", trim($_POST['phone']))) {
        $phone_err = 'Please enter a valid phone number (10-15 digits).';
    } else {
        $phone = trim($_POST['phone']);
        $sql = "SELECT id FROM users WHERE phone = ?";
        if ($stmt = $conn->prepare($sql)) {
            $stmt->bind_param("s", $param_phone);
            $param_phone = $phone;
            if ($stmt->execute()) {
                $stmt->store_result();
                if ($stmt->num_rows == 1) {
                    $phone_err = 'This phone number is already registered.';
                }
            } else {
                $message = '<div class="message error">Oops! Something went wrong checking phone.</div>';
            }
            $stmt->close();
        }
    }
    if (empty(trim($_POST['password']))) {
        $password_err = 'Please enter a password.';
    } elseif (strlen(trim($_POST['password'])) < 6) {
        $password_err = 'Password must have at least 6 characters.';
    } else {
        $password = trim($_POST['password']);
    }
    if (empty(trim($_POST['confirm_password']))) {
        $confirm_password_err = 'Please confirm your password.';
    } else {
        $confirm_password = trim($_POST['confirm_password']);
        if ($password != $confirm_password) {
            $confirm_password_err = 'Passwords do not match.';
        }
    }
    if (empty($name_err) && empty($email_err) && empty($phone_err) && empty($password_err) && empty($confirm_password_err)) {
        $sql = "INSERT INTO users (name, email, phone, password, role) VALUES (?, ?, ?, ?, ?)";

        if ($stmt = $conn->prepare($sql)) {
            $stmt->bind_param("sssss", $param_name, $param_email, $param_phone, $param_password, $param_role);

            $param_name = $name;
            $param_email = $email;
            $param_phone = $phone;
            $param_password = password_hash($password, PASSWORD_DEFAULT);
            $param_role = 'user';
            if ($stmt->execute()) {
                $message = '<div class="message success">Registration successful! You can now <a href="login.php">Login</a>.</div>';
                $name = $email = $phone = $password = $confirm_password = '';
            } else {
                $message = '<div class="message error">Something went wrong. Please try again later: ' . $stmt->error . '</div>';
            }
            $stmt->close();
        }
    } else {
        $error_msgs = [];
        if (!empty($name_err)) $error_msgs[] = $name_err;
        if (!empty($email_err)) $error_msgs[] = $email_err;
        if (!empty($phone_err)) $error_msgs[] = $phone_err;
        if (!empty($password_err)) $error_msgs[] = $password_err;
        if (!empty($confirm_password_err)) $error_msgs[] = $confirm_password_err;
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
    <title>Register - Lost & Found</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <h2>Register</h2>
        <?php echo $message; ?>
        <form action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" method="post">
            <div class="form-group">
                <label for="name">Name</label>
                <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($name); ?>" required>
            </div>
            <div class="form-group">
                <label for="email">Email ID</label>
                <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($email); ?>" required>
            </div>
            <div class="form-group">
                <label for="phone">Phone Number</label>
                <input type="tel" id="phone" name="phone" value="<?php echo htmlspecialchars($phone); ?>" required>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required>
            </div>
            <div class="form-group">
                <label for="confirm_password">Confirm Password</label>
                <input type="password" id="confirm_password" name="confirm_password" required>
            </div>
            <div class="form-group">
                <input type="submit" value="Register" class="btn btn-primary">
            </div>
        </form>
        <p class="link-text">Already registered? <a href="login.php">Login here</a>.</p>
    </div>
    <script src="background_changer.js"></script>
</body>
</html>