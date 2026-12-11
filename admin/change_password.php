<?php
session_start();

// Check admin login
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

include("../config/database.php");

$message = "";
$message_type = "";

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['change_password'])) {

    $csrf_token = $_POST['csrf_token'] ?? '';

    // Verify CSRF token
    if (
        !is_string($csrf_token) ||
        !hash_equals($_SESSION['csrf_token'], $csrf_token)
    ) {
        $message = "Invalid request. Please try again.";
        $message_type = "error";

    } else {

        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        $admin_id = (int) $_SESSION['admin_id'];

        if (
            $current_password === '' ||
            $new_password === '' ||
            $confirm_password === ''
        ) {
            $message = "Please fill in all password fields.";
            $message_type = "error";

        } else {

            // Get current password
            $sql = "SELECT password FROM admins WHERE id = ?";
            $stmt = mysqli_prepare($conn, $sql);

            if (!$stmt) {

                $message = "Database error. Please try again.";
                $message_type = "error";

            } else {

                mysqli_stmt_bind_param($stmt, "i", $admin_id);
                mysqli_stmt_execute($stmt);

                $result = mysqli_stmt_get_result($stmt);
                $admin = mysqli_fetch_assoc($result);

                mysqli_stmt_close($stmt);

                if (!$admin || !password_verify($current_password, $admin['password'])) {

                    $message = "Current password is incorrect!";
                    $message_type = "error";

                } elseif (strlen($new_password) < 8) {

                    $message = "New password must contain at least 8 characters!";
                    $message_type = "error";

                } elseif ($new_password !== $confirm_password) {

                    $message = "New password and confirmation do not match!";
                    $message_type = "error";

                } elseif ($new_password === $current_password) {

                    $message = "New password must be different from current password!";
                    $message_type = "error";

                } else {

                    // Hash new password
                    $hashed_password = password_hash(
                        $new_password,
                        PASSWORD_DEFAULT
                    );

                    // Update password
                    $update = "UPDATE admins SET password = ? WHERE id = ?";
                    $stmt = mysqli_prepare($conn, $update);

                    if (!$stmt) {

                        $message = "Database error. Please try again.";
                        $message_type = "error";

                    } else {

                        mysqli_stmt_bind_param(
                            $stmt,
                            "si",
                            $hashed_password,
                            $admin_id
                        );

                        if (mysqli_stmt_execute($stmt)) {

                            $message = "Password changed successfully!";
                            $message_type = "success";

                            // Regenerate session ID
                            session_regenerate_id(true);

                            // Generate a new CSRF token
                            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                        } else {

                            $message = "Something went wrong. Please try again.";
                            $message_type = "error";

                        }

                        mysqli_stmt_close($stmt);
                    }
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>

    <title>Change Admin Password</title>

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f1f5f9;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 15px;
        }

        .password-box {
            background: white;
            width: 100%;
            max-width: 380px;
            padding: 35px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            text-align: center;
        }

        h2 {
            color: #075985;
        }

        input {
            width: 100%;
            padding: 12px;
            margin: 12px 0;
            border: 1px solid #ccc;
            border-radius: 6px;
        }

        button {
            width: 100%;
            padding: 12px;
            background: #075985;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 15px;
        }

        button:hover {
            background: #0369a1;
        }

        .message {
            margin: 15px 0;
            padding: 12px;
            border-radius: 6px;
            font-size: 14px;
        }

        .message.success {
            color: #15803d !important;
            background: #dcfce7;
        }

        .message.error {
            color: #dc2626 !important;
            background: #fee2e2;
        }

        a {
            display: inline-block;
            margin-top: 20px;
            color: #075985;
            text-decoration: none;
        }

        a:hover {
            text-decoration: underline;
        }

    </style>

</head>

<body>

    <div class="password-box">

        <h2>Change Password</h2>

        <p>Udupi PowerConnect Admin</p>

        <?php if ($message !== "") { ?>

            <p class="message <?php echo $message_type; ?>">
                <?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>
            </p>

        <?php } ?>

        <form method="POST">
            
            <input
                type="hidden"
                name="csrf_token"
                value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>"
            >
            
            <input
                type="password"
                name="current_password"
                placeholder="Current Password"
                required
            >

            <input
                type="password"
                name="new_password"
                placeholder="New Password"
                minlength="8"
                required
            >

            <input
                type="password"
                name="confirm_password"
                placeholder="Confirm New Password"
                minlength="8"
                required
            >

            <button type="submit" name="change_password">
                Change Password
            </button>

        </form>

        <a href="dashboard.php">Back to Dashboard</a>

    </div>

</body>
</html>
