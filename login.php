<?php
session_start();
require_once 'db_connect.php';
if (isset($_SESSION['user_id'])) {
    header('location: index.php');
    exit;
}

$login_credential = $password = '';
$login_credential_err = $password_err = '';
$message = '';
if ($conn->connect_error) {
    $message = '<div class="message error">Database connection failed: ' . $conn->connect_error . '</div>';
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && empty($message)) {
    if (empty(trim($_POST['login_credential']))) {
        $login_credential_err = 'Please enter your email or phone number.';
    } else {
        $login_credential = trim($_POST['login_credential']);
    }
    if (empty(trim($_POST['password']))) {
        $password_err = 'Please enter your password.';
    } else {
        $password = trim($_POST['password']);
    }
    if (empty($login_credential_err) && empty($password_err)) {
        $sql = "SELECT id, name, email, phone, password, role FROM users WHERE email = ? OR phone = ?";

        if ($stmt = $conn->prepare($sql)) {
            $stmt->bind_param("ss", $param_credential, $param_credential);
            $param_credential = $login_credential;

            if ($stmt->execute()) {
                $stmt->store_result();

                if ($stmt->num_rows == 1) {
                    $stmt->bind_result($id, $name, $email, $phone, $hashed_password, $role);
                    if ($stmt->fetch()) {
                        if (password_verify($password, $hashed_password)) {
                            $_SESSION['user_id'] = $id;
                            $_SESSION['user_name'] = $name;
                            $_SESSION['user_email'] = $email;
                            $_SESSION['user_phone'] = $phone;
                            $_SESSION['user_role'] = $role;
                            
                            header('location: index.php');
                            exit;
                        } else {
                            $password_err = 'The password you entered was not valid.';
                            $message = '<div class="message error">' . $password_err . '</div>';
                        }
                    }
                } else {
                    $login_credential_err = 'No account found with that email or phone number.';
                    $message = '<div class="message error">' . $login_credential_err . '</div>';
                }
            } else {
                $message = '<div class="message error">Oops! Something went wrong. Please try again later.</div>';
            }
            $stmt->close();
        }
    } else {
        $error_msgs = [];
        if (!empty($login_credential_err)) $error_msgs[] = $login_credential_err;
        if (!empty($password_err)) $error_msgs[] = $password_err;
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
    <title>Login - Lost & Found</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <h2>Login</h2>
        <?php echo $message; ?>
        <form action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" method="post">
            <div class="form-group">
                <label for="login_credential">Email/Phone Number</label>
                <input type="text" id="login_credential" name="login_credential" value="<?php echo htmlspecialchars($login_credential); ?>" required>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required>
            </div>
            <div class="form-group">
                <input type="submit" value="Login" class="btn btn-primary">
            </div>
        </form>
        <p class="link-text">Don't have an account? <a href="register.php">Register here</a>.</p>
    </div>
    <script src="background_changer.js"></script>
</body>
</html>