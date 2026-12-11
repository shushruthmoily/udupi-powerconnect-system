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

// Fetch only required complaint details
$sql = "SELECT
            id,
            complaint_text,
            taluk,
            created_at,
            status,
            response
        FROM complaints
        WHERE citizen_id = ?
        ORDER BY created_at DESC";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    die("Unable to load complaints. Please try again later.");
}

mysqli_stmt_bind_param($stmt, "i", $citizen_id);

if (!mysqli_stmt_execute($stmt)) {
    mysqli_stmt_close($stmt);
    die("Unable to load complaints. Please try again later.");
}

$result = mysqli_stmt_get_result($stmt);

if (!$result) {
    mysqli_stmt_close($stmt);
    die("Unable to load complaints. Please try again later.");
}
?>

<!DOCTYPE html>
<html>
<head>

    <title>My Complaints</title>

    <link rel="stylesheet" href="../css/style.css">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

</head>

<body>

<header>

    <h1>⚡ Udupi Power Connect</h1>

    <p>Track Your Electricity Complaints</p>

</header>

<div class="register-box">

    <h2>My Complaints</h2>

    <?php if (mysqli_num_rows($result) > 0) { ?>

        <?php while ($row = mysqli_fetch_assoc($result)) { ?>

            <div class="news-card">

                <h3>
                    Complaint #<?php echo (int)$row['id']; ?>
                </h3>

                <p>
                    <strong>Complaint:</strong>
                    <?php echo nl2br(htmlspecialchars($row['complaint_text'], ENT_QUOTES, 'UTF-8')); ?>
                </p>

                <p>
                    <strong>Taluk:</strong>
                    <?php echo htmlspecialchars($row['taluk'], ENT_QUOTES, 'UTF-8'); ?>
                </p>

                <p>
                    <strong>Date:</strong>
                    <?php echo htmlspecialchars($row['created_at'], ENT_QUOTES, 'UTF-8'); ?>
                </p>

                <p>
                    <strong>Status:</strong>
                    <?php echo htmlspecialchars($row['status'], ENT_QUOTES, 'UTF-8'); ?>
                </p>

                <p>
                    <strong>KEB Response:</strong>

                    <?php
                    echo !empty($row['response'])
                        ? nl2br(htmlspecialchars($row['response'], ENT_QUOTES, 'UTF-8'))
                        : "No response yet.";
                    ?>

                </p>

            </div>

            <br>

        <?php } ?>

    <?php } else { ?>

        <p>You have not submitted any complaints yet.</p>

    <?php } ?>

    <br>

    <a href="dashboard.php">Back to Dashboard</a>

</div>

</body>
</html>

<?php
mysqli_stmt_close($stmt);
?>
