<?php
session_start();

include '../config/database.php';

$message = "";
$message_type = "";

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['login'])) {

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {

        $message = "Please enter your email and password!";
        $message_type = "error";

    } else {

        $sql = "SELECT * FROM citizens WHERE email = ?";

        $stmt = mysqli_prepare($conn, $sql);

        if (!$stmt) {

            $message = "Something went wrong. Please try again.";
            $message_type = "error";

        } else {

            mysqli_stmt_bind_param($stmt, "s", $email);

            if (mysqli_stmt_execute($stmt)) {

                $result = mysqli_stmt_get_result($stmt);

                if ($row = mysqli_fetch_assoc($result)) {

                    if (password_verify($password, $row['password'])) {

                        session_regenerate_id(true);

                        $_SESSION['citizen_id'] = $row['id'];
                        $_SESSION['citizen_name'] = $row['full_name'];
                        $_SESSION['citizen_email'] = $row['email'];

                        mysqli_stmt_close($stmt);

                        header("Location: dashboard.php");
                        exit();

                    } else {

                        $message = "Incorrect email or password!";
                        $message_type = "error";
                    }

                } else {

                    $message = "Incorrect email or password!";
                    $message_type = "error";
                }

            } else {

                $message = "Unable to process login. Please try again.";
                $message_type = "error";
            }

            mysqli_stmt_close($stmt);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <title>Citizen Login - Udupi Power Connect</title>

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <link rel="stylesheet" href="../css/style.css">

    <style>

        .login-message {
            padding: 12px !important;
            margin: 15px 0 !important;
            border-radius: 6px !important;
            font-weight: bold !important;
            display: block !important;
        }

        .login-message.success {
            color: #15803d !important;
            background-color: #dcfce7 !important;
            border: 1px solid #86efac !important;
        }

        .login-message.error {
            color: #dc2626 !important;
            background-color: #fee2e2 !important;
            border: 1px solid #fca5a5 !important;
        }

    </style>

</head>

<body>

<div class="register-box">

    <h2>Citizen Login</h2>

    <p>Welcome Back!</p>

    <?php if ($message !== "") { ?>

        <div class="login-message <?php echo htmlspecialchars($message_type, ENT_QUOTES, 'UTF-8'); ?>">

            <?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>

        </div>

    <?php } ?>

    <form method="POST">
        <label>Email:</label>

        <input
            type="email"
            name="email"
            placeholder="Enter Email Address"
            required
        >
        <label>Password:</label>
        <input
            type="password"
            name="password"
            placeholder="Enter Password"
            required
        >

        <button type="submit" name="login">
            Login
        </button>

    </form>

    <p>Don't have an account?</p>

    <a href="register.php">Create New Account</a>

    <br><br>

    <a href="../index.php">Back to Home</a>

</div>

</body>

</html>
