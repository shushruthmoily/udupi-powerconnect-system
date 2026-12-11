<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

include("../config/database.php");

$message = "";
$announcement_data = null;

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Load announcement details
if ($_SERVER["REQUEST_METHOD"] == "GET" && isset($_GET['id'])) {

    $id = filter_var($_GET['id'], FILTER_VALIDATE_INT);

    if (!$id || $id <= 0) {
        die("Invalid announcement ID!");
    }

    $stmt = mysqli_prepare(
        $conn,
        "SELECT id, lineman_id, taluk, reason, announcement,
                start_time, end_time
         FROM power_announcements WHERE id = ?"
    );

    if (!$stmt) {
        die("Database error. Please try again.");
    }

    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $announcement_data = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    if (!$announcement_data) {
        die("Announcement not found!");
    }

} elseif ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Verify CSRF token
    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        die("Invalid request. Please try again.");
    }

    $id = filter_var($_POST['id'], FILTER_VALIDATE_INT);
    $lineman_id = filter_var($_POST['lineman_id'], FILTER_VALIDATE_INT);

    $taluk = trim($_POST['taluk']);
    $reason = trim($_POST['reason']);
    $announcement = trim($_POST['announcement']);

    $start_time = $_POST['start_time'];
    $end_time = $_POST['end_time'];

    $announcement_data = [
        'id' => $id,
        'lineman_id' => $lineman_id,
        'taluk' => $taluk,
        'reason' => $reason,
        'announcement' => $announcement,
        'start_time' => $start_time,
        'end_time' => $end_time
    ];

    if (!$id || $id <= 0 || !$lineman_id || $lineman_id <= 0) {

        $message = "Invalid announcement or lineman ID.";

    } elseif (
        empty($taluk) ||
        empty($reason) ||
        empty($announcement) ||
        empty($start_time) ||
        empty($end_time)
    ) {

        $message = "Please fill all fields.";

    } else {

        // Validate datetime values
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

            // Check whether the lineman exists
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

                    $sql = "UPDATE power_announcements
                            SET lineman_id = ?, taluk = ?, reason = ?,
                                announcement = ?, start_time = ?, end_time = ?
                            WHERE id = ?";

                    $stmt = mysqli_prepare($conn, $sql);

                    if (!$stmt) {

                        $message = "Database error. Please try again.";

                    } else {

                        mysqli_stmt_bind_param(
                            $stmt,
                            "isssssi",
                            $lineman_id,
                            $taluk,
                            $reason,
                            $announcement,
                            $start_db,
                            $end_db,
                            $id
                        );

                        if (mysqli_stmt_execute($stmt)) {

                            header("Location: manage_announcements.php");
                            exit();

                        } else {

                            $message = "Unable to update announcement.";
                        }

                        mysqli_stmt_close($stmt);
                    }
                }
            }
        }
    }

} else {

    die("Invalid request!");
}

// Load linemen
$linemen = mysqli_query(
    $conn,
    "SELECT id, full_name FROM linemen ORDER BY full_name"
);

if (!$linemen) {
    die("Unable to load linemen.");
}

// Format datetime for HTML input
function datetimeLocalValue($value) {

    if (empty($value)) {
        return "";
    }

    return date('Y-m-d\TH:i', strtotime($value));
}
?>

<!DOCTYPE html>
<html>
<head>

    <title>Edit Announcement</title>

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

        .message {
            color: red;
            text-align: center;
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

    <h2>Edit Announcement</h2>

    <p class="message">
        <?php echo htmlspecialchars($message); ?>
    </p>

    <form method="POST">

        <input type="hidden" name="csrf_token"
               value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

        <input type="hidden" name="id"
               value="<?php echo htmlspecialchars($announcement_data['id']); ?>">

        <select name="lineman_id" required>

            <option value="">Select Lineman</option>

            <?php while ($row = mysqli_fetch_assoc($linemen)) { ?>

                <option value="<?php echo htmlspecialchars($row['id']); ?>"
                    <?php if ($row['id'] == $announcement_data['lineman_id']) echo 'selected'; ?>>

                    <?php echo htmlspecialchars($row['full_name']); ?>

                </option>

            <?php } ?>

        </select>

        <select name="taluk" required>

            <option value="Udupi" <?php if ($announcement_data['taluk'] == 'Udupi') echo 'selected'; ?>>Udupi</option>

            <option value="Kundapura" <?php if ($announcement_data['taluk'] == 'Kundapura') echo 'selected'; ?>>Kundapura</option>

            <option value="Karkala" <?php if ($announcement_data['taluk'] == 'Karkala') echo 'selected'; ?>>Karkala</option>

            <option value="Byndoor" <?php if ($announcement_data['taluk'] == 'Byndoor') echo 'selected'; ?>>Byndoor</option>

        </select>

        <input type="text" name="reason"
               value="<?php echo htmlspecialchars($announcement_data['reason']); ?>"
               placeholder="Reason" required>

        <textarea name="announcement" rows="4" required><?php echo htmlspecialchars($announcement_data['announcement']); ?></textarea>

        <label>Start Time</label>

        <input type="datetime-local" name="start_time"
               value="<?php echo htmlspecialchars(datetimeLocalValue($announcement_data['start_time'])); ?>"
               required>

        <label>End Time</label>

        <input type="datetime-local" name="end_time"
               value="<?php echo htmlspecialchars(datetimeLocalValue($announcement_data['end_time'])); ?>"
               required>

        <button type="submit">Update Announcement</button>

    </form>

    <a href="manage_announcements.php">Back to Announcements</a>

</div>

</body>
</html>