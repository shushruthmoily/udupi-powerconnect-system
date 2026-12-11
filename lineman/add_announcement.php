<?php
session_start();

include '../config/database.php';

// Check lineman login
if (!isset($_SESSION['lineman_id'])) {
    header("Location: login.php");
    exit();
}

$message = "";
$message_type = "";

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Show success message after redirect
if (isset($_GET['published']) && $_GET['published'] === 'success') {
    $message = "Power cut announcement published successfully!";
    $message_type = "success";
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['publish'])) {

    // Errors are red by default
    $message_type = "error";

    // Verify CSRF token
    if (
        !isset($_POST['csrf_token']) ||
        !is_string($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {

        $message = "Invalid request. Please try again.";

    } else {

        $lineman_id = filter_var(
            $_SESSION['lineman_id'],
            FILTER_VALIDATE_INT
        );

        $taluk = $_POST['taluk'] ?? '';
        $reason = $_POST['reason'] ?? '';
        $announcement = trim($_POST['announcement'] ?? '');

        $start_input = $_POST['start_time'] ?? '';
        $end_input = $_POST['end_time'] ?? '';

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

        if (!$lineman_id || $lineman_id <= 0) {

            $message = "Invalid lineman account.";

        } elseif (!in_array($taluk, $allowed_taluks, true)) {

            $message = "Please select a valid taluk.";

        } elseif (!in_array($reason, $allowed_reasons, true)) {

            $message = "Please select a valid reason.";

        } elseif ($announcement === "" || $start_input === "") {

            $message = "Please fill all required fields.";

        } elseif (strlen($announcement) > 5000) {

            $message = "Announcement message is too long.";

        } else {

            // Validate starting time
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

            // Validate ending time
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

                $message = "Restoration time must be after the starting time.";

            } else {

                // Convert datetime-local to MySQL format
                $start_time = $start_date->format('Y-m-d H:i:s');

                $end_time = $end_date !== null
                    ? $end_date->format('Y-m-d H:i:s')
                    : null;

                // Insert announcement
                $sql = "INSERT INTO power_announcements
                        (lineman_id, taluk, reason, announcement,
                         start_time, end_time)
                        VALUES (?, ?, ?, ?, ?, ?)";

                $stmt = mysqli_prepare($conn, $sql);

                if (!$stmt) {

                    $message = "Database error. Please try again.";

                } else {

                    mysqli_stmt_bind_param(
                        $stmt,
                        "isssss",
                        $lineman_id,
                        $taluk,
                        $reason,
                        $announcement,
                        $start_time,
                        $end_time
                    );

                    if (mysqli_stmt_execute($stmt)) {

                        mysqli_stmt_close($stmt);

                        // Generate new CSRF token
                        $_SESSION['csrf_token'] =
                            bin2hex(random_bytes(32));

                        // Prevent duplicate submission
                        header("Location: add_announcement.php?published=success");
                        exit();

                    } else {

                        $message = "Unable to publish announcement. Please try again.";

                        mysqli_stmt_close($stmt);
                    }
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <title>Publish Power Cut News</title>

    <link rel="stylesheet" href="../css/style.css">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <style>

        .announcement-message {
            padding: 12px !important;
            margin: 15px 0 !important;
            border-radius: 6px !important;
            font-weight: bold !important;
            display: block !important;
        }

        .announcement-message.success {
            color: #15803d !important;
            background-color: #dcfce7 !important;
            border: 1px solid #86efac !important;
        }

        .announcement-message.error {
            color: #dc2626 !important;
            background-color: #fee2e2 !important;
            border: 1px solid #fca5a5 !important;
        }

    </style>

</head>

<body>

<header>

    <h1>⚡ Udupi Power Connect</h1>

    <p>KEB Power Cut Announcement</p>

</header>

<div class="register-box">

    <h2>Publish Power Cut News</h2>

    <!-- Success and Error Messages -->

    <?php if ($message !== "") { ?>

        <div class="announcement-message <?php echo htmlspecialchars($message_type, ENT_QUOTES, 'UTF-8'); ?>">

            <?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>

        </div>

    <?php } ?>

    <form method="POST">

        <input
            type="hidden"
            name="csrf_token"
            value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>"
        >

        <label>Select Taluk</label>

        <select name="taluk" required>

            <option value="">Select Taluk</option>

            <option value="Udupi">Udupi</option>
            <option value="Kundapura">Kundapura</option>
            <option value="Karkala">Karkala</option>
            <option value="Byndoor">Byndoor</option>
            <option value="Brahmavara">Brahmavara</option>
            <option value="Kapu">Kapu</option>
            <option value="Hebri">Hebri</option>

        </select>

        <label>Power Cut Reason</label>

        <select name="reason" required>

            <option value="">Select Reason</option>

            <option value="Maintenance Work">Maintenance Work</option>

            <option value="Transformer Repair">
                Transformer Repair
            </option>

            <option value="Emergency Repair">
                Emergency Repair
            </option>

            <option value="Line Fault">Line Fault</option>

            <option value="Other">Other</option>

        </select>

        <label>Announcement Message</label>

        <textarea
            name="announcement"
            rows="4"
            maxlength="5000"
            placeholder="Enter power cut details..."
            required
        ></textarea>

        <label>Power Cut Starting Time</label>

        <input
            type="datetime-local"
            name="start_time"
            required
        >

        <label>Expected Restoration Time</label>

        <input
            type="datetime-local"
            name="end_time"
        >

        <button type="submit" name="publish">
            Publish Announcement
        </button>

    </form>

    <br>

    <a href="dashboard.php">Back to Dashboard</a>

</div>

</body>
</html>
