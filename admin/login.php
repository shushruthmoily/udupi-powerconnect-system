<?php
session_start();

include("../config/database.php");

// Redirect if admin is already logged in
if (isset($_SESSION['admin_id'])) {
    header("Location: dashboard.php");
    exit();
}

$error = "";

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['login'])) {

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $csrf_token = $_POST['csrf_token'] ?? '';

    // CSRF validation
    if (!hash_equals($_SESSION['csrf_token'], $csrf_token)) {

        $error = "Invalid request. Please refresh the page and try again.";

    } elseif (empty($email) || empty($password)) {

        $error = "Please enter email and password.";

    } else {

        $sql = "SELECT id, email, password FROM admins WHERE email = ?";

        $stmt = mysqli_prepare($conn, $sql);

        if ($stmt) {

            mysqli_stmt_bind_param($stmt, "s", $email);
            mysqli_stmt_execute($stmt);

            $result = mysqli_stmt_get_result($stmt);

            if ($admin = mysqli_fetch_assoc($result)) {

                if (password_verify($password, $admin['password'])) {

                    session_regenerate_id(true);

                    $_SESSION['admin_id'] = $admin['id'];
                    $_SESSION['admin_email'] = $admin['email'];

                    // Generate a new CSRF token
                    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                    header("Location: dashboard.php");
                    exit();

                } else {

                    $error = "Invalid email or password!";

                }

            } else {

                $error = "Invalid email or password!";

            }

            mysqli_stmt_close($stmt);

        } else {

            $error = "Unable to process login. Please try again.";

        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>

    <title>Admin Login</title>

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #eef2f7;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
            padding: 15px;
        }

        .login-box {
            background: white;
            padding: 35px;
            width: 100%;
            max-width: 350px;
            border-radius: 12px;
            box-shadow: 0 0 15px #ccc;
            text-align: center;
        }

        input {
            width: 100%;
            padding: 12px;
            margin: 10px 0;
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
            font-size: 16px;
        }

        button:hover {
            background: #06466b;
        }

        .error {
            color: #dc2626 !important;
            background: #fee2e2;
            padding: 10px;
            border-radius: 6px;
            font-size: 14px;
        }

    </style>

</head>

<body>

<div class="login-box">

    <h2>Admin Login</h2>

    <p>Udupi PowerConnect</p>

    <?php if (!empty($error)) { ?>

        <p class="error">
            <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
        </p>

    <?php } ?>

    <form method="POST">

        <input type="hidden" name="csrf_token"
        value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
    <label>Email:</label>
        <input
            type="email"
            name="email"
            placeholder="Enter Admin Email"
            required
        >
    <label>Password:</label>
        <input
            type="password"
            name="password"
            placeholder="Admin Password"
            required
        >

        <button type="submit" name="login">Login</button>

    </form>

</div>

</body>
</html>