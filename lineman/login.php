<?php
session_start();

include '../config/database.php';

$message = "";
$message_type = "";

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['login'])) {

    $employee_code = trim($_POST['employee_code'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($employee_code === '' || $password === '') {

        $message = "Please enter Employee Code and Password.";
        $message_type = "error";

    } else {

        $sql = "SELECT * FROM linemen WHERE employee_code = ?";

        $stmt = mysqli_prepare($conn, $sql);

        if (!$stmt) {

            $message = "Something went wrong. Please try again.";
            $message_type = "error";

        } else {

            mysqli_stmt_bind_param($stmt, "s", $employee_code);

            if (mysqli_stmt_execute($stmt)) {

                $result = mysqli_stmt_get_result($stmt);

                if (mysqli_num_rows($result) === 1) {

                    $lineman = mysqli_fetch_assoc($result);

                    if (password_verify($password, $lineman['password'])) {

                        session_regenerate_id(true);

                        $_SESSION['lineman_id'] = $lineman['id'];

                        $_SESSION['lineman_name'] = $lineman['full_name'];

                        $_SESSION['employee_code'] = $lineman['employee_code'];

                        mysqli_stmt_close($stmt);

                        header("Location: dashboard.php");
                        exit();

                    } else {

                        $message = "Invalid Employee Code or Password.";
                        $message_type = "error";
                    }

                } else {

                    $message = "Invalid Employee Code or Password.";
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

    <title>KEB Lineman Login</title>

    <link rel="stylesheet" href="../css/style.css">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <style>

        .lineman-message {
            padding: 12px !important;
            margin: 15px 0 !important;
            border-radius: 6px !important;
            font-weight: bold !important;
            display: block !important;
        }

        .lineman-message.success {
            color: #15803d !important;
            background-color: #dcfce7 !important;
            border: 1px solid #86efac !important;
        }

        .lineman-message.error {
            color: #dc2626 !important;
            background-color: #fee2e2 !important;
            border: 1px solid #fca5a5 !important;
        }

    </style>

</head>

<body>

<header>

    <h1>⚡ Udupi Power Connect</h1>

    <p>KEB Lineman Portal</p>

</header>

<div class="register-box">

    <h2>Lineman Login</h2>

    <?php if ($message !== "") { ?>

        <div class="lineman-message <?php echo htmlspecialchars($message_type, ENT_QUOTES, 'UTF-8'); ?>">

            <?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>

        </div>

    <?php } ?>

    <form method="POST">

        <label>Employee Code:</label>

        <input
            type="text"
            name="employee_code"
            placeholder="Enter Employee Code"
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

    <br>

    <a href="../index.php">Back to Home</a>

</div>

</body>
</html>
