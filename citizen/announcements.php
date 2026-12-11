<?php
session_start();

// Check citizen login
if (
    !isset($_SESSION['citizen_id']) ||
    !is_numeric($_SESSION['citizen_id']) ||
    (int)$_SESSION['citizen_id'] <= 0
) {
    header("Location: login.php");
    exit();
}

include '../config/database.php';

$citizen_id = (int)$_SESSION['citizen_id'];

// Get citizen's taluk
$sql = "SELECT taluk FROM citizens WHERE id = ?";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    die("Unable to load announcements. Please try again later.");
}

mysqli_stmt_bind_param($stmt, "i", $citizen_id);

if (!mysqli_stmt_execute($stmt)) {
    mysqli_stmt_close($stmt);
    die("Unable to load announcements. Please try again later.");
}

$result = mysqli_stmt_get_result($stmt);

$citizen = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

// Check citizen account
if (!$citizen) {
    session_unset();
    session_destroy();

    header("Location: login.php");
    exit();
}

$taluk = $citizen['taluk'];

// Get announcements for citizen's taluk
$sql = "SELECT
            id,
            taluk,
            reason,
            announcement,
            start_time,
            end_time
        FROM power_announcements
        WHERE taluk = ?
        ORDER BY start_time DESC";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    die("Unable to load announcements. Please try again later.");
}

mysqli_stmt_bind_param($stmt, "s", $taluk);

if (!mysqli_stmt_execute($stmt)) {
    mysqli_stmt_close($stmt);
    die("Unable to load announcements. Please try again later.");
}

$announcements = mysqli_stmt_get_result($stmt);

if (!$announcements) {
    mysqli_stmt_close($stmt);
    die("Unable to load announcements. Please try again later.");
}
?>

<!DOCTYPE html>
<html>

<head>

    <title>Power Cut News</title>

    <link rel="stylesheet" href="../css/style.css">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

</head>

<body>

<header>

    <h1>⚡ Udupi Power Connect</h1>

    <p>Power Cut Announcements</p>

</header>

<section class="welcome">

    <h2>Electricity Shutdown News</h2>

    <p>
        Your Taluk:
        <?php echo htmlspecialchars($taluk, ENT_QUOTES, 'UTF-8'); ?>
    </p>

</section>

<div class="news-container">

    <?php if (mysqli_num_rows($announcements) > 0) { ?>

        <?php while ($row = mysqli_fetch_assoc($announcements)) { ?>

            <div class="news-card">

                <h2>⚡ Power Cut Announcement</h2>

                <h3>
                    <?php echo htmlspecialchars($row['taluk'], ENT_QUOTES, 'UTF-8'); ?>
                </h3>

                <p>
                    <strong>Reason:</strong>
                    <?php echo htmlspecialchars($row['reason'], ENT_QUOTES, 'UTF-8'); ?>
                </p>

                <p>
                    <strong>Announcement:</strong>
                    <?php echo nl2br(htmlspecialchars($row['announcement'], ENT_QUOTES, 'UTF-8')); ?>
                </p>

                <p>
                    <strong>Start Time:</strong>
                    <?php echo htmlspecialchars($row['start_time'], ENT_QUOTES, 'UTF-8'); ?>
                </p>

                <p>
                    <strong>Expected End Time:</strong>

                    <?php
                    echo !empty($row['end_time'])
                        ? htmlspecialchars($row['end_time'], ENT_QUOTES, 'UTF-8')
                        : "Not announced";
                    ?>

                </p>

            </div>

        <?php } ?>

    <?php } else { ?>

        <div class="news-card">

            <h2>No Power Cut Announcements</h2>

            <p>
                There are currently no announcements
                for your taluk.
            </p>

        </div>

    <?php } ?>

</div>

<br>

<center>

    <a href="dashboard.php">Back to Dashboard</a>

</center>

</body>

</html>

<?php
mysqli_stmt_close($stmt);
?>