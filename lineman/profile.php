<?php
session_start();

// Check lineman login
if (!isset($_SESSION['lineman_id']) || !is_numeric($_SESSION['lineman_id']) || (int)$_SESSION['lineman_id'] <= 0) {
    header("Location: login.php");
    exit();
}

include '../config/database.php';

$lineman_id = (int) $_SESSION['lineman_id'];

$sql = "SELECT id, full_name, email, phone, employee_code
        FROM linemen
        WHERE id = ?";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    die("Unable to load profile. Please try again later.");
}

mysqli_stmt_bind_param($stmt, "i", $lineman_id);

if (!mysqli_stmt_execute($stmt)) {
    mysqli_stmt_close($stmt);
    die("Unable to load profile. Please try again later.");
}

$result = mysqli_stmt_get_result($stmt);

$lineman = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$lineman) {
    session_unset();

    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();

        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    session_destroy();

    header("Location: login.php");
    exit();
}
?>

<!DOCTYPE html>
<html>
<head>

    <title>My Lineman Profile</title>

    <link rel="stylesheet" href="../css/style.css">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

</head>

<body>

<header>

    <h1>⚡ Udupi Power Connect</h1>

    <p>KEB Lineman Profile</p>

</header>

<div class="register-box">

    <h2>My Profile</h2>

    <div class="news-card">

        <h3>👤 Employee Information</h3>

        <p>
            <strong>Employee ID:</strong>
            <?php echo htmlspecialchars((string)$lineman['id'], ENT_QUOTES, 'UTF-8'); ?>
        </p>

        <p>
            <strong>Full Name:</strong>
            <?php echo htmlspecialchars($lineman['full_name'], ENT_QUOTES, 'UTF-8'); ?>
        </p>

        <p>
            <strong>Email:</strong>
            <?php echo htmlspecialchars($lineman['email'], ENT_QUOTES, 'UTF-8'); ?>
        </p>

        <p>
            <strong>Phone:</strong>
            <?php echo htmlspecialchars($lineman['phone'], ENT_QUOTES, 'UTF-8'); ?>
        </p>

        <p>
            <strong>Employee Code:</strong>
            <?php echo htmlspecialchars($lineman['employee_code'], ENT_QUOTES, 'UTF-8'); ?>
        </p>

        <p>
            <strong>Account:</strong> Active
        </p>

    </div>

    <br>

    <a href="dashboard.php">Back to Dashboard</a>

</div>

</body>
</html>
