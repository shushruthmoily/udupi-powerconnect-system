<?php
session_start();

// Check lineman login
if (!isset($_SESSION['lineman_id'])) {
    header("Location: login.php");
    exit();
}

include("../config/database.php");

$lineman_id = $_SESSION['lineman_id'];
$message = "";

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Validate announcement ID
if (
    !isset($_GET['id']) ||
    !is_string($_GET['id']) ||
    !ctype_digit($_GET['id']) ||
    (int)$_GET['id'] <= 0
) {
    die("Invalid announcement ID.");
}

$id = (int)$_GET['id'];

// Allowed values
$allowed_taluks = [
    "Udupi",
    "Kundapura",
    "Karkala",
    "Byndoor",
    "Brahmavara",
    "Kapu",
    "Hebri"
];

$allowed_reasons = [
    "Maintenance Work",
    "Transformer Repair",
    "Emergency Repair",
    "Line Fault",
    "Other"
];

// Fetch announcement belonging to this lineman
$sql = "SELECT id, lineman_id, taluk, reason, announcement,
               start_time, end_time
        FROM power_announcements
        WHERE id = ? AND lineman_id = ?";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    die("Database error. Please try again.");
}

mysqli_stmt_bind_param($stmt, "ii", $id, $lineman_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$announcement = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$announcement) {
    die("Announcement not found.");
}

// Update announcement
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Verify CSRF token
    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        die("Invalid request. Please try again.");
    }

    $taluk = $_POST['taluk'] ?? '';
    $reason = $_POST['reason'] ?? '';
    $announcement_text = trim($_POST['announcement'] ?? '');
    $start_input = $_POST['start_time'] ?? '';
    $end_input = $_POST['end_time'] ?? '';

    // Validate input
    if (
        !in_array($taluk, $allowed_taluks, true) ||
        !in_array($reason, $allowed_reasons, true) ||
        $announcement_text === "" ||
        $start_input === ""
    ) {

        $message = "Please enter all required information correctly.";

    } elseif (strlen($announcement_text) > 5000) {

        $message = "Announcement message is too long.";

    } else {

        // Validate start time
        $start_date = DateTime::createFromFormat(
            '!Y-m-d\TH:i',
            $start_input
        );

        $start_errors = DateTime::getLastErrors();

        $valid_start = (
            $start_date !== false &&
            ($start_errors === false ||
            ($start_errors['warning_count'] == 0 &&
             $start_errors['error_count'] == 0)) &&
            $start_date->format('Y-m-d\TH:i') === $start_input
        );

        // Validate end time
        $end_date = null;
        $valid_end = true;

        if ($end_input !== "") {

            $end_date = DateTime::createFromFormat(
                '!Y-m-d\TH:i',
                $end_input
            );

            $end_errors = DateTime::getLastErrors();

            $valid_end = (
                $end_date !== false &&
                ($end_errors === false ||
                ($end_errors['warning_count'] == 0 &&
                 $end_errors['error_count'] == 0)) &&
                $end_date->format('Y-m-d\TH:i') === $end_input
            );
        }

        if (!$valid_start || !$valid_end) {

            $message = "Please enter valid date and time values.";

        } elseif (
            $end_date !== null &&
            $end_date <= $start_date
        ) {

            $message = "End time must be later than start time.";

        } else {

            // Convert date values to MySQL format
            $start_time = $start_date->format('Y-m-d H:i:s');

            $end_time = $end_date !== null
                ? $end_date->format('Y-m-d H:i:s')
                : '';

            // Update only this lineman's announcement
            $update = "UPDATE power_announcements
                       SET taluk = ?,
                           reason = ?,
                           announcement = ?,
                           start_time = ?,
                           end_time = NULLIF(?, '')
                       WHERE id = ? AND lineman_id = ?";

            $stmt = mysqli_prepare($conn, $update);

            if (!$stmt) {

                $message = "Database error. Please try again.";

            } else {

                mysqli_stmt_bind_param(
                    $stmt,
                    "sssssii",
                    $taluk,
                    $reason,
                    $announcement_text,
                    $start_time,
                    $end_time,
                    $id,
                    $lineman_id
                );

                if (mysqli_stmt_execute($stmt)) {

                    mysqli_stmt_close($stmt);

                    // Generate new CSRF token
                    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                    header("Location: manage_announcements.php?updated=success");
                    exit();

                } else {

                    $message = "Could not update announcement. Please try again.";

                    mysqli_stmt_close($stmt);
                }
            }
        }
    }

    // Preserve submitted values
    $announcement['taluk'] = $taluk;
    $announcement['reason'] = $reason;
    $announcement['announcement'] = $announcement_text;
    $announcement['start_time'] = $start_input;
    $announcement['end_time'] = $end_input;
}

// Prepare datetime values for form
$start_value = DateTime::createFromFormat(
    'Y-m-d H:i:s',
    $announcement['start_time']
);

$start_value = $start_value
    ? $start_value->format('Y-m-d\TH:i')
    : '';

if ($_SERVER["REQUEST_METHOD"] !== "POST") {

    $end_value = !empty($announcement['end_time'])
        ? DateTime::createFromFormat(
            'Y-m-d H:i:s',
            $announcement['end_time']
        )
        : false;

    $end_value = $end_value
        ? $end_value->format('Y-m-d\TH:i')
        : '';

} else {

    $end_value = $announcement['end_time'];
}
?>

<!DOCTYPE html>
<html>
<head>

    <title>Edit Announcement</title>

    <link rel="stylesheet" href="../css/style.css">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

</head>

<body>

<div class="register-box">

    <h1>Edit Announcement</h1>

    <?php if ($message !== "") { ?>

        <p style="color:red;">
            <?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>
        </p>

    <?php } ?>

    <form method="POST">

        <input
            type="hidden"
            name="csrf_token"
            value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>"
        >

        <label>Select Taluk</label>

        <select name="taluk" required>

            <?php foreach ($allowed_taluks as $t) { ?>

                <option
                    value="<?php echo htmlspecialchars($t, ENT_QUOTES, 'UTF-8'); ?>"
                    <?php echo ($announcement['taluk'] === $t) ? "selected" : ""; ?>
                >
                    <?php echo htmlspecialchars($t, ENT_QUOTES, 'UTF-8'); ?>
                </option>

            <?php } ?>

        </select>

        <label>Reason</label>

        <select name="reason" required>

            <?php foreach ($allowed_reasons as $r) { ?>

                <option
                    value="<?php echo htmlspecialchars($r, ENT_QUOTES, 'UTF-8'); ?>"
                    <?php echo ($announcement['reason'] === $r) ? "selected" : ""; ?>
                >
                    <?php echo htmlspecialchars($r, ENT_QUOTES, 'UTF-8'); ?>
                </option>

            <?php } ?>

        </select>

        <label>Announcement</label>

        <textarea
            name="announcement"
            rows="4"
            maxlength="5000"
            required><?php echo htmlspecialchars($announcement['announcement'], ENT_QUOTES, 'UTF-8'); ?></textarea>

        <label>Start Time</label>

        <input
            type="datetime-local"
            name="start_time"
            value="<?php echo htmlspecialchars($start_value, ENT_QUOTES, 'UTF-8'); ?>"
            required
        >

        <label>End Time</label>

        <input
            type="datetime-local"
            name="end_time"
            value="<?php echo htmlspecialchars($end_value, ENT_QUOTES, 'UTF-8'); ?>"
        >

        <button type="submit">
            Update Announcement
        </button>

    </form>

    <br>

    <a href="manage_announcements.php">Back</a>

</div>

</body>
</html>
