<?php
session_start();

// Check lineman login
if (!isset($_SESSION['lineman_id'])) {
    header("Location: login.php");
    exit();
}

include("../config/database.php");

$lineman_id = filter_var(
    $_SESSION['lineman_id'],
    FILTER_VALIDATE_INT
);

if (!$lineman_id || $lineman_id <= 0) {
    session_unset();
    session_destroy();
    header("Location: login.php");
    exit();
}

$message = "";

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Show deletion message
if (isset($_GET['deleted']) && $_GET['deleted'] === 'success') {
    $message = "Announcement deleted successfully!";
}

// Delete announcement
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['delete_id'])) {

    // Verify CSRF token
    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        die("Invalid request. Please try again.");
    }

    // Validate announcement ID
    $delete_id = filter_var(
        $_POST['delete_id'],
        FILTER_VALIDATE_INT
    );

    if (!$delete_id || $delete_id <= 0) {

        $message = "Invalid announcement ID.";

    } else {

        // Delete only this lineman's announcement
        $sql = "DELETE FROM power_announcements
                WHERE id = ? AND lineman_id = ?";

        $stmt = mysqli_prepare($conn, $sql);

        if (!$stmt) {

            $message = "Database error. Please try again.";

        } else {

            mysqli_stmt_bind_param(
                $stmt,
                "ii",
                $delete_id,
                $lineman_id
            );

            if (mysqli_stmt_execute($stmt)) {

                if (mysqli_stmt_affected_rows($stmt) > 0) {

                    mysqli_stmt_close($stmt);

                    // Generate new CSRF token
                    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                    header("Location: manage_announcements.php?deleted=success");
                    exit();

                } else {

                    $message = "Announcement not found or could not be deleted.";

                }

            } else {

                $message = "Unable to delete announcement. Please try again.";

            }

            mysqli_stmt_close($stmt);
        }
    }
}

// Fetch this lineman's announcements
$sql = "SELECT id, lineman_id, taluk, reason, announcement,
               start_time, end_time
        FROM power_announcements
        WHERE lineman_id = ?
        ORDER BY start_time DESC";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    die("Unable to load announcements. Please try again.");
}

mysqli_stmt_bind_param($stmt, "i", $lineman_id);

if (!mysqli_stmt_execute($stmt)) {
    mysqli_stmt_close($stmt);
    die("Unable to load announcements. Please try again.");
}

$result = mysqli_stmt_get_result($stmt);

if (!$result) {
    mysqli_stmt_close($stmt);
    die("Unable to load announcements. Please try again.");
}
?>

<!DOCTYPE html>
<html>
<head>

    <title>Manage Announcements</title>

    <link rel="stylesheet" href="../css/style.css">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <style>

        .announcement-container {
            max-width: 900px;
            margin: 30px auto;
            padding: 20px;
        }

        .announcement-item {
            background: white;
            padding: 20px;
            margin-bottom: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }

        .delete-btn {
            background: #dc3545;
            color: white;
            padding: 10px 18px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }

        .back-btn {
            display: inline-block;
            background: #075aa5;
            color: white;
            padding: 10px 18px;
            text-decoration: none;
            border-radius: 5px;
        }

    </style>

</head>

<body>

<div class="announcement-container">

    <h1>Manage Power-Cut Announcements</h1>

    <div style="text-align: center; margin: 20px 0;">

        <a href="dashboard.php" class="back-btn">
            Back to Dashboard
        </a>

    </div>

    <?php if ($message !== "") { ?>

        <p>
            <?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>
        </p>

    <?php } ?>

    <hr>

    <?php if (mysqli_num_rows($result) > 0) { ?>

        <?php while ($row = mysqli_fetch_assoc($result)) { ?>

            <div class="announcement-item">

                <h2>
                    <?php echo htmlspecialchars($row['taluk'], ENT_QUOTES, 'UTF-8'); ?>
                </h2>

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
                    <strong>End Time:</strong>

                    <?php
                    echo !empty($row['end_time'])
                        ? htmlspecialchars($row['end_time'], ENT_QUOTES, 'UTF-8')
                        : "Not specified";
                    ?>
                </p>

                <a href="edit_announcement.php?id=<?php echo (int)$row['id']; ?>">
                    Edit Announcement
                </a>

                <form method="POST"
                      onsubmit="return confirm('Are you sure you want to delete this announcement?');">

                    <input
                        type="hidden"
                        name="delete_id"
                        value="<?php echo (int)$row['id']; ?>"
                    >

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>"
                    >

                    <button type="submit" class="delete-btn">
                        Delete Announcement
                    </button>

                </form>

            </div>

        <?php } ?>

    <?php } else { ?>

        <h3>No announcements found.</h3>

    <?php } ?>

</div>

</body>
</html>

<?php
mysqli_stmt_close($stmt);
?>