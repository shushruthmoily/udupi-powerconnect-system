<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

include("../config/database.php");

$message = "";

$lineman_id = "";
$taluk = "";
$reason = "";
$announcement = "";
$start_time = "";
$end_time = "";

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_announcement'])) {

    // Verify CSRF token
    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        die("Invalid request. Please try again.");
    }

    $lineman_id = filter_var($_POST['lineman_id'], FILTER_VALIDATE_INT);
    $taluk = trim($_POST['taluk']);
    $reason = trim($_POST['reason']);
    $announcement = trim($_POST['announcement']);
    $start_time = trim($_POST['start_time']);
    $end_time = trim($_POST['end_time']);

    $allowed_taluks = ['Udupi', 'Kundapura', 'Karkala', 'Byndoor'];

    $allowed_reasons = [
        'Maintenance Work',
        'Transformer Repair',
        'Emergency Repair',
        'Line Fault',
        'Other'
    ];

    if (
        !$lineman_id || $lineman_id <= 0 ||
        empty($taluk) ||
        empty($reason) ||
        empty($announcement) ||
        empty($start_time) ||
        empty($end_time)
    ) {

        $message = "Please fill all fields.";

    } elseif (
        !in_array($taluk, $allowed_taluks, true) ||
        !in_array($reason, $allowed_reasons, true)
    ) {

        $message = "Invalid taluk or reason selected.";

    } else {

        // Validate date and time
        $start = DateTime::createFromFormat('!Y-m-d\TH:i', $start_time);
        $end = DateTime::createFromFormat('!Y-m-d\TH:i', $end_time);

        if (
            !$start || $start->format('Y-m-d\TH:i') !== $start_time ||
            !$end || $end->format('Y-m-d\TH:i') !== $end_time
        ) {

            $message = "Please enter valid date and time values.";

        } elseif ($end <= $start) {

            $message = "End time must be after start time.";

        } else {

            // Check whether lineman exists
            $check = mysqli_prepare(
                $conn,
                "SELECT id FROM linemen WHERE id = ?"
            );

            if (!$check) {

                $message = "Database error. Please try again.";

            } else {

                mysqli_stmt_bind_param($check, "i", $lineman_id);
                mysqli_stmt_execute($check);

                $check_result = mysqli_stmt_get_result($check);
                $lineman_exists = mysqli_num_rows($check_result) > 0;

                mysqli_stmt_close($check);

                if (!$lineman_exists) {

                    $message = "Selected lineman does not exist.";

                } else {

                    $start_db = $start->format('Y-m-d H:i:s');
                    $end_db = $end->format('Y-m-d H:i:s');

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
                            $start_db,
                            $end_db
                        );

                        if (mysqli_stmt_execute($stmt)) {

                            $message = "Announcement added successfully!";

                            $lineman_id = "";
                            $taluk = "";
                            $reason = "";
                            $announcement = "";
                            $start_time = "";
                            $end_time = "";

                        } else {

                            $message = "Error adding announcement.";
                        }

                        mysqli_stmt_close($stmt);
                    }
                }
            }
        }
    }
}

// Load linemen
$linemen = mysqli_query(
    $conn,
    "SELECT id, full_name FROM linemen ORDER BY full_name"
);

if (!$linemen) {
    die("Unable to load linemen.");
}
?>

<!DOCTYPE html>
<html>
<head>

    <title>Add Announcement</title>

    <style>
        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f1f5f9;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }

        .form-box {
            background: white;
            width: 420px;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        h2 {
            text-align: center;
            color: #075985;
        }

        input, select, textarea {
            width: 100%;
            padding: 12px;
            margin: 10px 0;
            box-sizing: border-box;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-family: Arial;
        }

        button {
            width: 100%;
            padding: 12px;
            background: #075985;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
        }

        button:hover {
            background: #0369a1;
        }

        .message {
            text-align: center;
            color: green;
        }

        a {
            display: block;
            text-align: center;
            margin-top: 20px;
            color: #075985;
            text-decoration: none;
        }
    </style>

</head>

<body>

<div class="form-box">

    <h2>Add Power Cut Announcement</h2>

    <p class="message">
        <?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>
    </p>

    <form method="POST">

        <input type="hidden" name="csrf_token"
               value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">

        <label>Select Lineman</label>

        <select name="lineman_id" required>

            <option value="">Select Lineman</option>

            <?php while ($row = mysqli_fetch_assoc($linemen)) { ?>

                <option value="<?php echo (int)$row['id']; ?>"
                    <?php if ($lineman_id == $row['id']) echo 'selected'; ?>>

                    <?php echo htmlspecialchars($row['full_name'], ENT_QUOTES, 'UTF-8'); ?>

                </option>

            <?php } ?>

        </select>

        <label>Select Taluk</label>

        <select name="taluk" required>

            <option value="">Select Taluk</option>

            <option value="Udupi" <?php if ($taluk == 'Udupi') echo 'selected'; ?>>Udupi</option>

            <option value="Kundapura" <?php if ($taluk == 'Kundapura') echo 'selected'; ?>>Kundapura</option>

            <option value="Karkala" <?php if ($taluk == 'Karkala') echo 'selected'; ?>>Karkala</option>

            <option value="Byndoor" <?php if ($taluk == 'Byndoor') echo 'selected'; ?>>Byndoor</option>

        </select>

        <label>Power Cut Reason</label>

        <select name="reason" required>

            <option value="">Select Reason</option>

            <option value="Maintenance Work" <?php if ($reason == 'Maintenance Work') echo 'selected'; ?>>Maintenance Work</option>

            <option value="Transformer Repair" <?php if ($reason == 'Transformer Repair') echo 'selected'; ?>>Transformer Repair</option>

            <option value="Emergency Repair" <?php if ($reason == 'Emergency Repair') echo 'selected'; ?>>Emergency Repair</option>

            <option value="Line Fault" <?php if ($reason == 'Line Fault') echo 'selected'; ?>>Line Fault</option>

            <option value="Other" <?php if ($reason == 'Other') echo 'selected'; ?>>Other</option>

        </select>

        <label>Announcement Message</label>

        <textarea name="announcement"
                  placeholder="Enter Announcement Details"
                  rows="4" required><?php echo htmlspecialchars($announcement, ENT_QUOTES, 'UTF-8'); ?></textarea>

        <label>Power Cut Start Time</label>

        <input type="datetime-local" name="start_time"
               value="<?php echo htmlspecialchars($start_time, ENT_QUOTES, 'UTF-8'); ?>"
               required>

        <label>Power Restoration Time</label>

        <input type="datetime-local" name="end_time"
               value="<?php echo htmlspecialchars($end_time, ENT_QUOTES, 'UTF-8'); ?>"
               required>

        <button type="submit" name="add_announcement">
            Publish Announcement
        </button>

    </form>

    <a href="manage_announcements.php">Back to Announcements</a>

</div>

</body>
</html>
